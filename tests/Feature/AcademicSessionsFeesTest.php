<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Academy;
use App\Models\Section;
use App\Models\Student;
use App\Models\SubjectGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AcademicSessionsFeesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_monthly_roster_is_billed_once_and_payments_and_credits_reconcile(): void
    {
        $this->withoutVite();
        [$principal, $class, $section, $student] = $this->academyFixture();
        $other = $this->academyFixture();
        $this->actingAs($principal)
            ->get(route('academic-sessions.index'))->assertOk()->assertSee('Open a session');
        $this->post(route('academic-sessions.store'), $this->sessionInput())->assertRedirect()->assertSessionHasNoErrors();

        $issue = ['academic_class_id' => $class->id, 'section_id' => $section->id, 'month' => '2026-12', 'due_on' => '2026-12-10'];
        $this->post(route('fees.issue'), [...$issue, 'section_id' => $other[2]->id])->assertSessionHasErrors('section_id');
        $this->post(route('fees.issue'), [...$issue, 'month' => '2027-01'])->assertSessionHasErrors('month');
        $this->post(route('fees.issue'), $issue)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('fees.issue'), $issue)->assertRedirect()->assertSessionHasNoErrors();
        $invoice = DB::table('fee_invoices')->sole();
        $this->assertEquals(245050, $invoice->amount_minor);
        $this->assertEquals($student->id, $invoice->student_id);

        $payment = ['request_id' => (string) Str::uuid(), 'amount' => '450.25', 'method' => 'cash'];
        $this->post(route('fees.pay', $invoice->id), $payment)->assertRedirect()->assertSessionHasNoErrors();
        $receipt = DB::table('fee_payments')->sole();
        $this->post(route('fees.pay', $invoice->id), $payment)->assertRedirect(route('fees.receipt', [$invoice->id, $receipt->id]));
        $this->post(route('fees.pay', $invoice->id), [...$payment, 'amount' => '450.26'])->assertSessionHasErrors('amount');
        $this->post(route('fees.pay', $invoice->id), [...$payment, 'request_id' => (string) Str::uuid(), 'amount' => '2000.26'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('fee_payments', 1);
        $this->get(route('fees.receipt', [$invoice->id, $receipt->id]))->assertOk()->assertSee('PKR 450.25');
        $this->get(route('fees.print', $invoice->id))->assertOk()->assertSee('PKR 2,000.25');
        $this->get(route('fees.show', $invoice->id))->assertOk()->assertSee('PKR 2,000.25');
        $this->get(route('fees.index', ['month' => '2026-12', 'dues' => 1]))->assertOk()->assertSee('PKR 2,000.25')
            ->assertSee('Total received: PKR 450.25');
        $this->get(route('principal.dashboard'))->assertOk()
            ->assertViewHas('metrics', fn (array $metrics) => array_column($metrics, 1, 0)["Today's fee collections"] === 'PKR 450.25');
        $this->actingAs($other[0])->get(route('principal.dashboard'))->assertOk()
            ->assertViewHas('metrics', fn (array $metrics) => array_column($metrics, 1, 0)["Today's fee collections"] === 'PKR 0.00');
        $this->actingAs($principal);

        $this->post(route('fees.credits.store', $invoice->id), ['amount' => '100.00', 'reason' => 'Approved concession request'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $credit = DB::table('fee_credit_adjustments')->sole();
        $this->post(route('fees.credits.approve', [$invoice->id, $credit->id]))->assertSessionHasErrors('credit');
        $approver = User::factory()->create(['academy_id' => $principal->academy_id])->assignRole('Principal');
        $this->actingAs($approver)->post(route('fees.credits.approve', [$invoice->id, $credit->id]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('fees.show', $invoice->id))->assertOk()->assertSee('PKR 1,900.25');
        $this->assertEquals(245050, DB::table('fee_invoices')->value('amount_minor'));

        $this->actingAs($other[0])->get(route('fees.show', $invoice->id))->assertNotFound();
        $this->get(route('fees.receipt', [$invoice->id, $receipt->id]))->assertNotFound();
        $this->post(route('fees.pay', $invoice->id), $payment)->assertNotFound();
        $unprivileged = User::factory()->create(['academy_id' => $principal->academy_id]);
        $this->actingAs($unprivileged)->get(route('fees.index'))->assertForbidden();
        $this->post(route('fees.pay', $invoice->id), $payment)->assertForbidden();
        $this->actingAs($principal)->delete(route('students.forceDestroy', $student->id))->assertSessionHasErrors('student');
        $this->assertDatabaseHas('students', ['id' => $student->id, 'deleted_at' => null]);
    }

    public function test_promotion_and_opening_a_new_session_preserve_placement_history(): void
    {
        [$principal, , , $student] = $this->academyFixture();
        $this->actingAs($principal)->post(route('academic-sessions.store'), $this->sessionInput())->assertSessionHasNoErrors();
        $nextClass = AcademicClass::create(['academy_id' => $principal->academy_id, 'name' => 'Grade 10']);
        $nextSection = Section::create(['academic_class_id' => $nextClass->id, 'name' => '10-A']);
        $nextGroup = SubjectGroup::create(['academy_id' => $principal->academy_id, 'academic_class_id' => $nextClass->id, 'name' => 'Next']);
        $this->post(route('students.bulkActions'), [
            'student_ids' => [$student->id], 'action' => 'promote', 'new_class_id' => $nextClass->id,
            'new_section_id' => $nextSection->id, 'new_subject_group_id' => $nextGroup->id,
        ])->assertSessionHasNoErrors();

        $first = DB::table('academic_sessions')->sole();
        $this->assertDatabaseHas('student_enrollments', ['student_id' => $student->id, 'class_name' => 'Grade 9', 'active_slot' => null]);
        $this->assertDatabaseHas('student_enrollments', ['student_id' => $student->id, 'class_name' => 'Grade 10', 'active_slot' => 1]);
        $this->post(route('academic-sessions.store'), ['name' => 'Overlap', 'starts_on' => '2026-12-01', 'ends_on' => '2027-02-01'])->assertSessionHasErrors('starts_on');
        $this->post(route('academic-sessions.store'), ['name' => '2027', 'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('student_enrollments', ['academic_session_id' => $first->id, 'active_slot' => 1]);
        $this->assertDatabaseCount('student_enrollments', 3);
        $this->assertEquals(1, DB::table('student_enrollments')->where('active_slot', 1)->count());

        $this->post(route('students.updateStatus', $student->id), ['status' => 'Struck off'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('student_enrollments', ['student_id' => $student->id, 'active_slot' => 1]);
        $this->post(route('students.updateStatus', $student->id), ['status' => 'Active'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('student_enrollments', ['student_id' => $student->id, 'class_name' => 'Grade 10', 'active_slot' => 1]);
    }

    public function test_fee_heads_are_snapshotted_and_section_printing_does_not_issue_bills(): void
    {
        $this->withoutVite();
        [$principal, $class, $section] = $this->academyFixture();
        [$other, $otherClass, $otherSection] = $this->academyFixture();

        $this->actingAs($other)->post(route('fees.heads.store'), ['head_name' => 'Other charge', 'head_amount' => '50', 'enabled' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $foreignHead = DB::table('fee_heads')->where('academy_id', $other->academy_id)->value('id');
        $issue = ['academic_class_id' => $class->id, 'section_id' => $section->id, 'month' => '2026-12', 'due_on' => '2026-12-05'];
        $batchUrl = route('fees.bulk-print', array_intersect_key($issue, array_flip(['academic_class_id', 'section_id', 'month'])));

        $this->actingAs($principal)->post(route('academic-sessions.store'), $this->sessionInput())->assertSessionHasNoErrors();
        $this->get($batchUrl)->assertOk()->assertSee('No issued bills');
        $this->assertDatabaseCount('fee_invoices', 0);
        $this->post(route('fees.issue'), [...$issue, 'fee_heads' => [$foreignHead]])->assertSessionHasErrors('fee_heads');
        $this->put(route('fees.heads.update', $foreignHead), ['head_name' => 'Foreign update', 'head_amount' => '50', 'enabled' => 1])->assertNotFound();

        $this->post(route('fees.heads.store'), ['head_name' => 'Lab fee', 'head_amount' => '700.50', 'enabled' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $head = DB::table('fee_heads')->where('academy_id', $principal->academy_id)->sole();
        $this->post(route('fees.issue'), [...$issue, 'fee_heads' => [$head->id]])->assertSessionHasNoErrors();
        $bill = DB::table('fee_invoices')->sole();
        $this->assertEquals(315100, $bill->amount_minor);
        $this->assertDatabaseHas('fee_invoice_lines', ['fee_invoice_id' => $bill->id, 'name' => 'Lab fee', 'amount_minor' => 70050]);
        $this->put(route('fees.heads.update', $head->id), ['head_name' => 'Lab charge v2', 'head_amount' => '12', 'enabled' => 0])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get($batchUrl)->assertOk()->assertSee('Print 1 challans')->assertSee('Lab fee')->assertSee('PKR 3,151.00')->assertDontSee('Lab charge v2');
        $this->get(route('fees.print', $bill->id))->assertOk()->assertSee('Lab fee')->assertSee('PKR 700.50');
        $this->assertDatabaseCount('fee_invoices', 1);
        $this->assertDatabaseCount('fee_invoice_lines', 2);
        $this->get(route('fees.bulk-print', ['month' => '2026-12', 'academic_class_id' => $otherClass->id, 'section_id' => $otherSection->id]))
            ->assertSessionHasErrors('academic_class_id');
    }

    public function test_cashier_can_print_payments_and_sees_earlier_balances_with_matching_daily_closing(): void
    {
        $this->withoutVite();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-17 12:00:00', config('app.report_timezone')));
        [$principal, $class, $section, $student] = $this->academyFixture();
        $student->update(['tuition_fee' => '2000']);
        foreach (['234567', '345678'] as $roll) {
            $clone = $student->replicate();
            $clone->roll_number = $roll;
            $clone->save();
        }
        $this->actingAs($principal)->post(route('academic-sessions.store'), $this->sessionInput())->assertSessionHasNoErrors();
        $issue = ['academic_class_id' => $class->id, 'section_id' => $section->id, 'month' => '2026-12', 'due_on' => '2026-12-05'];
        $this->post(route('fees.issue'), $issue)->assertSessionHasNoErrors();
        $bills = DB::table('fee_invoices')->orderBy('id')->get();
        $this->assertCount(3, $bills);
        $this->assertEquals(600000, $bills->sum('amount_minor'));
        $payment = ['request_id' => (string) Str::uuid(), 'method' => 'cash', 'amount' => '2000.00', 'print_now' => '1'];
        $this->post(route('fees.pay', $bills[0]->id), $payment)->assertRedirect()->assertSessionHas('print_now', true);
        $this->post(route('fees.pay', $bills[0]->id), $payment)->assertRedirect();
        $this->post(route('fees.pay', $bills[1]->id), [...$payment, 'request_id' => (string) Str::uuid(), 'amount' => '750', 'print_now' => '0'])
            ->assertRedirect()->assertSessionHas('print_now', false);
        $receipts = DB::table('fee_payments')->orderBy('id')->get();
        $this->assertCount(2, $receipts);
        $this->get(route('fees.receipt', [$bills[0]->id, $receipts[0]->id]))->assertOk()->assertSee('PKR 2,000.00');
        $this->get(route('fees.index', ['month' => '2026-12', 'section_id' => $section->id, 'closing_on' => '2026-12-17']))
            ->assertOk()->assertSee('PKR 3,250.00')->assertSee('Total received: PKR 2,750.00');
        $this->get(route('principal.dashboard'))->assertOk()
            ->assertViewHas('metrics', fn (array $metrics) => array_column($metrics, 1, 0)['Overdue fee bills'] === 2);
        $this->post(route('fees.issue'), [...$issue, 'month' => '2026-11', 'due_on' => '2026-11-10'])->assertSessionHasNoErrors();
        $this->get(route('fees.show', $bills[1]->id))->assertOk()
            ->assertSee('This bill outstanding')->assertSee('PKR 1,250.00')
            ->assertSee('Earlier months outstanding')->assertSee('PKR 2,000.00');
    }

    public function test_fee_reminders_require_preview_permission_and_deduplicate_gateway_acceptance(): void
    {
        $this->withoutVite();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-17 12:00:00', config('app.report_timezone')));
        config(['services.fee_sms.url' => 'https://fee-sms.invalid/send', 'services.fee_sms.token' => 'never-live-test-token', 'services.fee_sms.queue_connection' => 'sync']);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fake(['https://fee-sms.invalid/*' => \Illuminate\Support\Facades\Http::sequence()->pushStatus(422)->pushStatus(202)]);
        [$principal, $class, $section] = $this->academyFixture();
        [$foreign] = $this->academyFixture();
        $clerk = User::factory()->create(['academy_id' => $principal->academy_id]);
        $permission = \Spatie\Permission\Models\Permission::findOrCreate('view fee');
        $clerk->givePermissionTo($permission);
        $this->actingAs($principal)->post(route('academic-sessions.store'), $this->sessionInput())->assertSessionHasNoErrors();
        $this->post(route('fees.issue'), ['academic_class_id' => $class->id, 'section_id' => $section->id, 'month' => '2026-12', 'due_on' => '2026-12-05'])
            ->assertSessionHasNoErrors();
        $bill = DB::table('fee_invoices')->sole();
        $selection = ['invoice_ids' => [$bill->id]];
        $this->actingAs($clerk)->post(route('fees.reminders.preview'), $selection)->assertForbidden();
        $this->actingAs($foreign)->post(route('fees.reminders.preview'), $selection)->assertNotFound();
        $this->actingAs($principal)->post(route('fees.reminders.send'), ['preview' => (string) Str::uuid()])->assertSessionHasErrors('preview');
        $preview = $this->post(route('fees.reminders.preview'), $selection)->assertOk()->assertSee('No SMS has been sent');
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $payload = ['preview' => $preview->viewData('token')];
        $this->post(route('fees.reminders.send'), $payload)->assertRedirect(route('fees.reminders.history'));
        $notice = DB::table('fee_reminders')->sole();
        $this->assertSame('failed', $notice->status);
        $this->post(route('fees.reminders.retry', $notice->id))->assertRedirect();
        $this->get(route('fees.reminders.history'))->assertOk()->assertSee('Accepted by gateway')->assertSee('not that a handset received it');
        $this->assertDatabaseHas('fee_reminders', ['id' => $notice->id, 'status' => 'accepted', 'attempts' => 2]);
        $this->post(route('fees.reminders.retry', $notice->id))->assertRedirect();
        $next = $this->post(route('fees.reminders.preview'), $selection)->assertOk();
        $this->post(route('fees.reminders.send'), ['preview' => $next->viewData('token')])->assertRedirect();
        $this->assertDatabaseCount('fee_reminders', 1);
        \Illuminate\Support\Facades\Http::assertSentCount(2);
        $keys = \Illuminate\Support\Facades\Http::recorded()->map(fn ($row) => $row[0]->header('Idempotency-Key')[0]);
        $this->assertCount(1, $keys->unique());
    }

    public function test_whatsapp_fee_drafts_open_manually_without_sending_and_recheck_permissions_and_balance(): void
    {
        $this->withoutVite();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-17 12:00:00', config('app.report_timezone')));
        \Illuminate\Support\Facades\Http::fake();
        \Illuminate\Support\Facades\Queue::fake();

        [$principal, $class, $section, $student] = $this->academyFixture();
        [$other] = $this->academyFixture();
        $student->update(['mobile' => '0300-1234567']);
        $clerk = User::factory()->create(['academy_id' => $principal->academy_id]);
        $clerk->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('view fee'));

        $this->actingAs($principal)->post(route('academic-sessions.store'), $this->sessionInput())->assertSessionHasNoErrors();
        $this->post(route('fees.issue'), ['academic_class_id' => $class->id, 'section_id' => $section->id, 'month' => '2026-12', 'due_on' => '2026-12-05'])
            ->assertSessionHasNoErrors();
        $bill = DB::table('fee_invoices')->sole();
        $input = ['invoice_ids' => [$bill->id]];
        $previewRoute = route('fees.reminders.whatsapp.preview');

        $this->actingAs($clerk)->post($previewRoute, $input)->assertForbidden();
        $this->actingAs($other)->post($previewRoute, $input)->assertNotFound();
        $this->actingAs($principal)->get(route('fees.index', ['overdue' => 1]))->assertOk()->assertSee('Preview WhatsApp drafts');
        $preview = $this->post($previewRoute, $input)->assertOk()->assertSee('Open in WhatsApp')
            ->assertSee('Number ending in 4567')->assertDontSee('0300-1234567')->assertDontSee('https://wa.me/');
        $row = $preview->viewData('rows')->sole();
        $link = $row['open_url'];
        $this->get(route('fees.reminders.whatsapp.open', $bill->id))->assertForbidden();
        $this->actingAs($other)->get($link)->assertForbidden();
        $this->actingAs($principal)->get($link)->assertRedirect('https://wa.me/923001234567?text='.rawurlencode($row['draft']))
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringNotContainsString($student->name, $row['draft']);
        $this->assertStringNotContainsString('PKR', $row['draft']);

        $student->update(['mobile' => '1234567890']);
        $this->post($previewRoute, $input)->assertOk()->assertSee('No draft link')->assertDontSee('Open in WhatsApp');
        $this->get($link)->assertRedirect(route('fees.index', ['overdue' => 1]));
        $student->update(['mobile' => '0300-1234567']);
        $this->post(route('fees.pay', $bill->id), ['request_id' => (string) Str::uuid(), 'method' => 'cash', 'amount' => '2450.50'])
            ->assertSessionHasNoErrors();
        $this->get($link)->assertRedirect(route('fees.index', ['overdue' => 1]));
        $this->post($previewRoute, $input)->assertOk()->assertSee('Paid')->assertDontSee('Open in WhatsApp');
        $this->travel(16)->minutes();
        $this->get($link)->assertForbidden();

        $this->assertDatabaseCount('fee_reminders', 0);
        \Illuminate\Support\Facades\Http::assertNothingSent();
        \Illuminate\Support\Facades\Queue::assertNothingPushed();
    }

    public function test_student_office_reports_filter_dates_and_do_not_cross_academies(): void
    {
        $this->withoutVite();
        [$principal, , $section, $student] = $this->academyFixture();
        [, $otherClass, $foreignSection, $foreignStudent] = $this->academyFixture();
        $foreignStudent->update(['name' => 'Other Academy Student']);
        $student->update(['admission_date' => '2026-03-02', 'name' => 'Visible Academy Student']);
        $later = $student->replicate();
        $later->name = 'Late Intake Student';
        $later->roll_number = '456789';
        $later->admission_date = '2026-04-05';
        $later->save();

        $this->actingAs($principal)
            ->get(route('students.admissions-report', ['from' => '2026-03-01', 'to' => '2026-03-31']))
            ->assertOk()->assertSee('Visible Academy Student')->assertDontSee('Other Academy Student')
            ->assertDontSee('Late Intake Student')->assertDontSee('03000000000');
        $this->get(route('students.admissions-report', ['from' => '2026-03-01', 'to' => '2026-03-31', 'pdf' => 1]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('students.admissions-report', ['class_id' => $otherClass->id]))->assertSessionHasErrors('class_id');
        $archived = $student->replicate();
        $archived->name = 'Former Student';
        $archived->roll_number = '454545';
        $archived->status = 'Pass out';
        $archived->save();
        $student->update(['photo' => 'student_photos/IdCardTest.png']);
        $this->get(route('students.id-cards', ['section_id' => $section->id]))->assertOk()
            ->assertSee('dashboard-sidebar')->assertSee('aria-current="page"', false)
            ->assertSee('id-sheets')->assertSee('Visible Academy Student')->assertSee('Late Intake Student')->assertDontSee('Other Academy Student')
            ->assertDontSee('03000000000')->assertDontSee('Former Student')
            ->assertSee(route('photos.students', $student->id))
            ->assertDontSee('student_photos/IdCardTest.png', false)
            ->assertSee('Print / Save PDF');
        $this->get(route('students.id-cards', $student->id))->assertOk()
            ->assertSee('Visible Academy Student')->assertDontSee('Late Intake Student')
            ->assertSee(route('students.show', $student->id));
        $this->get(route('students.id-cards', $archived->id))->assertNotFound();
        $this->get(route('students.id-cards', $foreignStudent->id))->assertNotFound();
        $this->get(route('students.id-cards', ['section_id' => $foreignSection->id]))->assertSessionHasErrors('section_id');
    }

    public function test_student_id_verification_is_individual_and_does_not_expose_private_records(): void
    {
        $this->withoutVite();
        config(['app.url' => 'https://academy.example.test']);
        [$principal, , $section, $student] = $this->academyFixture();
        [, , , $otherStudent] = $this->academyFixture();
        $second = $student->replicate();
        $second->name = 'Second Example';
        $second->roll_number = '876543';
        $second->save();

        $this->actingAs($principal);
        $card = $this->get(route('students.id-cards', $student->id))->assertOk()
            ->assertSee('Scan to verify')->assertSee('Science')->assertSee('2026-01-01')
            ->assertDontSee('03000000000')->assertDontSee('Demo Parent');
        $batch = $this->get(route('students.id-cards', ['section_id' => $section->id]))->assertOk();
        $code = $card->viewData('codes')[$student->id];
        $this->assertSame($code, $batch->viewData('codes')[$student->id]);
        $this->assertNotSame($code['url'], $batch->viewData('codes')[$second->id]['url']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $code['image']);
        $this->assertStringStartsWith('https://academy.example.test/v/', $code['url']);

        $this->app['auth']->guard()->logout();
        $verify = parse_url($code['url'], PHP_URL_PATH);
        $this->get($verify)->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Student ID verified')->assertSee('Test Academy')->assertSee('DS')
            ->assertDontSee('Demo Student')->assertDontSee('123456')->assertDontSee('03000000000');
        $this->get(substr($verify, 0, -1).($verify[-1] === 'A' ? 'B' : 'A'))
            ->assertNotFound()->assertDontSee('Test Academy');
        $proof = basename($verify);
        $this->get(route('students.cards.verify', [$otherStudent->academy_id, $otherStudent->id, $proof], absolute: false))
            ->assertNotFound();
        $this->get(route('students.cards.verify', [$student->academy_id, $second->id, $proof], absolute: false))
            ->assertNotFound();

        $student->update(['status' => 'Pass out']);
        $this->get($verify)->assertNotFound()->assertDontSee('Test Academy');
        $student->update(['status' => 'Active']);
        $principal->academy->update(['is_enabled' => false]);
        $this->get($verify)->assertNotFound()->assertDontSee('Test Academy');
    }

    public function test_staff_can_check_in_with_the_qr_on_a_printable_student_card(): void
    {
        $this->withoutVite();
        $this->travelTo(now(config('app.report_timezone'))->setDate(2026, 12, 18)->setTime(9, 11));
        [$principal, $class, , $student] = $this->academyFixture();
        $class->update(['start_time' => '09:00:00', 'late_margin_minutes' => 10]);

        $register = route('attendance.students');
        $endpoint = route('attendance.scan-card');
        $this->actingAs($principal)->get($register)
            ->assertOk()->assertSee('Student ID card QR check-in')->assertSee('Start camera')->assertSee($endpoint)
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $this->get(route('attendance.students', ['class_id' => $class->id]))
            ->assertOk()->assertSee('Open QR check-in')->assertDontSee('Start camera')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $print = $this->get(route('students.id-cards', $student->id))->assertOk();
        $card = ['card_qr' => $print->viewData('codes')[$student->id]['url']];

        $this->postJson($endpoint, $card)->assertOk()
            ->assertJsonPath('message', 'Demo Student (Std. ID 123456) marked Late at 09:11:00.');
        $this->travel(15)->minutes();
        $this->from($register)->post($endpoint, $card)
            ->assertRedirect($register)->assertSessionHas('qr_success', 'Demo Student (Std. ID 123456) was already marked Late today.');
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id, 'academy_id' => $principal->academy_id,
            'status' => 'Late', 'time_in' => '09:11:00', 'marked_by' => $principal->id,
        ]);
    }

    public function test_qr_check_in_rejects_public_unauthorized_foreign_and_ineligible_cards(): void
    {
        $this->travelTo(now(config('app.report_timezone'))->setDate(2026, 12, 18)->setTime(9, 0));
        [$principal, , , $student] = $this->academyFixture();
        [, , , $foreign] = $this->academyFixture();
        $cards = app(\App\Support\StudentCardVerification::class);
        $valid = $cards->url($student->academy_id, $student->id);
        $endpoint = route('attendance.scan-card');

        $this->get(parse_url($valid, PHP_URL_PATH))->assertOk();
        $this->postJson($endpoint, ['card_qr' => $valid])->assertUnauthorized();
        $teacher = User::factory()->create(['academy_id' => $principal->academy_id]);
        $teacher->assignRole(Role::findOrCreate('Teacher'));
        $this->actingAs($teacher)->postJson($endpoint, ['card_qr' => $valid])->assertForbidden();

        $this->actingAs($principal);
        foreach ([
            $cards->url($foreign->academy_id, $foreign->id),
            substr($valid, 0, -1).($valid[-1] === 'A' ? 'B' : 'A'),
            'https://example.test/?student=123456',
            $valid.'?mark=yes',
            '123456',
        ] as $invalid) {
            $this->postJson($endpoint, ['card_qr' => $invalid])->assertUnprocessable()->assertJsonValidationErrors('card_qr');
        }
        $student->update(['attendance_start_date' => now()->addDays(2)->toDateString()]);
        $this->postJson($endpoint, ['card_qr' => $valid])->assertUnprocessable()->assertJsonValidationErrors('card_qr');
        $student->update(['status' => 'Pass out', 'attendance_start_date' => '2026-01-01']);
        $this->postJson($endpoint, ['card_qr' => $valid])->assertUnprocessable()->assertJsonValidationErrors('card_qr');
        $this->assertDatabaseCount('attendances', 0);
    }

    private function sessionInput(): array
    {
        return ['name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31'];
    }

    private function academyFixture(): array
    {
        $academy = Academy::create(['name' => 'Test Academy', 'is_enabled' => true]);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Grade 9']);
        $section = Section::create(['academic_class_id' => $class->id, 'name' => '9-A']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);
        $student = Student::create([
            'academy_id' => $academy->id, 'academic_class_id' => $class->id, 'section_id' => $section->id,
            'subject_group_id' => $group->id, 'roll_number' => '123456', 'name' => 'Demo Student',
            'father_name' => 'Demo Parent', 'dob' => '2011-01-01', 'gender' => 'Male',
            'mobile' => '03000000000', 'status' => 'Active', 'admission_date' => '2026-01-01',
            'attendance_start_date' => '2026-01-01', 'tuition_fee' => '2450.50',
        ]);
        return [$principal, $class, $section, $student];
    }
}
