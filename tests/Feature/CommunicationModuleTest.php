<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Academy;
use App\Models\Section;
use App\Models\Student;
use App\Models\SubjectGroup;
use App\Models\User;
use App\Services\CommunicationDelivery;
use App\Services\CommunicationSmsJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommunicationModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_sandbox_uses_only_dummy_contacts_and_is_not_available_in_production(): void
    {
        $this->withoutVite();
        Http::fake();
        [$principal] = $this->fixture();
        $this->get(route('communication.whatsapp.sandbox'))->assertRedirect(route('login'));
        $this->actingAs($principal)->get(route('communication.index'))->assertOk()->assertSee('WhatsApp sandbox');
        $this->get(route('communication.whatsapp.sandbox'))->assertOk()->assertSee('Demo guardian');
        foreach (['accepted' => 'provider accepted', 'rejected' => 'provider rejected', 'unknown' => 'timed out'] as $scenario => $label) {
            $this->post(route('communication.whatsapp.sandbox.run'), ['scenario' => $scenario, 'recipient' => '+923001234567'])
                ->assertOk()->assertSee($label)->assertSee('No message was sent.')->assertDontSee('+923001234567');
        }
        $this->post(route('communication.whatsapp.sandbox.run'), ['scenario' => 'invalid'])->assertSessionHasErrors('scenario');
        $viewer = User::factory()->create(['academy_id' => $principal->academy_id, 'email_verified_at' => now()]);
        $this->actingAs($viewer)->get(route('communication.whatsapp.sandbox'))->assertForbidden();
        $this->app->detectEnvironment(fn () => 'production');
        $this->actingAs($principal)->get(route('communication.whatsapp.sandbox'))->assertNotFound();
        Http::assertNothingSent();
        $this->assertDatabaseCount('communication_campaigns', 0);
    }

    public function test_sms_is_previewed_then_queued_only_once_and_delivery_is_verified_by_signed_receipt(): void
    {
        $this->withoutVite();
        config(['services.communication.url' => 'https://gateway.invalid/sms', 'services.communication.token' => 'fake-token',
            'services.communication.queue_connection' => 'sync', 'services.communication.webhook_secret' => str_repeat('fake-secret-', 4)]);
        Http::preventStrayRequests();
        Http::fake(['https://gateway.invalid/*' => Http::response(['id' => 'provider-test-id'], 202)]);
        [$principal, $section, $student] = $this->fixture();
        [$foreign] = $this->fixture();
        $duplicate = $student->replicate();
        $duplicate->name = 'Duplicate same phone';
        $duplicate->roll_number = '567890';
        $duplicate->mobile = '+923001234567';
        $duplicate->save();

        $this->actingAs($principal)->get(route('communication.index'))->assertOk()
            ->assertSee('Campaign history')->assertSee('Result SMS')->assertSee('Existing class announcements');
        $this->post(route('communication.templates.store'), [
            'name' => 'Welcome contact', 'body' => 'Hello {{name}} from {{academy}}', 'enabled' => 1,
        ])->assertSessionHasNoErrors();
        $template = DB::table('communication_templates')->sole();
        $input = ['title' => 'Welcome SMS', 'audience' => 'section', 'channel' => 'sms', 'section_id' => $section->id, 'template_id' => $template->id];
        $this->post(route('communication.preview'), [...$input, 'body' => 'Hello {{unknown}}'])->assertSessionHasErrors('body');
        $preview = $this->openPreview($input)
            ->assertSee('Hello Demo Student from Test Academy')->assertSee('1 duplicate')->assertDontSee('03001234567');
        Http::assertNothingSent();
        $this->assertDatabaseCount('communication_campaigns', 0);
        $token = $preview->viewData('token');
        $this->post(route('communication.confirm'), ['token' => $token])->assertRedirect();
        $this->post(route('communication.confirm'), ['token' => $token])->assertRedirect();
        Http::assertSentCount(1);
        $this->assertDatabaseCount('communication_campaigns', 1);
        $row = DB::table('communication_recipients')->sole();
        $this->assertSame('accepted', $row->status);
        $this->assertNull($row->delivered_at);
        $this->assertSame('4567', $row->last_four);
        $this->assertNotSame('+923001234567', $row->contact_encrypted);
        $this->assertSame('Hello Demo Student from Test Academy', Crypt::decryptString($row->body_encrypted));
        Http::assertSent(fn ($request) => $request['to'] === '+923001234567'
            && $request['client_reference'] === $row->reference && $request->header('Idempotency-Key') === [$row->reference]);
        $this->get(route('communication.history', ['q' => 'Welcome']))->assertOk()->assertSee('Welcome SMS')
            ->assertSee('SMS delivery summary')->assertViewHas('totals', fn ($rows) => (int) $rows['accepted'] === 1);
        $this->get(route('communication.history', ['from' => '2000-01-01', 'to' => '2000-01-02']))
            ->assertOk()->assertDontSee('Welcome SMS')->assertViewHas('totals', fn ($rows) => $rows->isEmpty());
        $this->get(route('communication.show', [$row->campaign_id, 'audit' => $row->id]))->assertOk()->assertSee('Accepted by gateway');
        $event = ['client_reference' => $row->reference, 'id' => 'provider-test-id', 'status' => 'delivered'];
        $this->receipt($event, signature: 'invalid')->assertUnauthorized();
        $this->receipt($event, secondsOld: 600)->assertUnauthorized();
        $this->receipt([...$event, 'id' => 'wrong'])->assertConflict();
        $this->receipt($event)->assertNoContent();
        $this->receipt($event)->assertNoContent();
        $this->assertDatabaseHas('communication_recipients', ['id' => $row->id, 'status' => 'delivered']);
        $this->assertSame(1, DB::table('communication_events')->where('status', 'delivered')->count());
        $this->actingAs($foreign)->get(route('communication.show', $row->campaign_id))->assertNotFound();
        $this->post(route('communication.retry', [$row->campaign_id, $row->id]))->assertNotFound();
    }

    public function test_staff_notices_are_section_scoped_and_only_recipients_can_read_them(): void
    {
        $this->withoutVite();
        [$principal, $section] = $this->fixture();
        [$other, $otherSection] = $this->fixture();
        $recipient = User::factory()->create(['academy_id' => $principal->academy_id]);
        $recipient->assignedSections()->attach($section->id, ['academic_class_id' => $section->academic_class_id, 'can_view_students' => true]);
        $sender = User::factory()->create(['academy_id' => $principal->academy_id]);
        $sender->assignedSections()->attach($section->id, ['academic_class_id' => $section->academic_class_id, 'can_view_students' => true]);
        $sender->givePermissionTo(Permission::findOrCreate('publish communication notices'));
        $draft = ['title' => 'Section notice', 'channel' => 'notice', 'audience' => 'section',
            'section_id' => $section->id, 'body' => 'Hello {{name}}'];
        $this->actingAs($recipient)->post(route('communication.preview'), $draft)->assertForbidden();
        $this->actingAs($sender)->post(route('communication.preview'), [...$draft, 'audience' => 'staff'])->assertSessionHasErrors('audience');
        $this->post(route('communication.preview'), [...$draft, 'section_id' => $otherSection->id])->assertSessionHasErrors('section_id');
        $preview = $this->openPreview($draft)->assertSee($recipient->name)->assertSee($sender->name);
        $this->post(route('communication.confirm'), ['token' => $preview->viewData('token')])->assertRedirect();
        $notice = DB::table('communication_recipients')->where('source_id', $recipient->id)->sole();
        $this->actingAs($other)->post(route('communication.read', $notice->id))->assertNotFound();
        $this->actingAs($principal)->post(route('communication.read', $notice->id))->assertNotFound();
        $this->actingAs($recipient)->get(route('communication.index'))->assertOk()->assertSee('Section notice')->assertSee('Mark as read');
        $this->post(route('communication.read', $notice->id))->assertRedirect();
        $this->assertNotNull(DB::table('communication_recipients')->where('id', $notice->id)->value('read_at'));
        $this->get(route('communication.history'))->assertForbidden();
    }

    public function test_changed_previews_are_refused_and_jobs_safely_retry_explicit_rejections(): void
    {
        $this->withoutVite();
        config(['services.communication.url' => 'https://gateway.invalid/sms', 'services.communication.token' => 'fake-token',
            'services.communication.queue_connection' => 'sync']);
        Http::preventStrayRequests();
        Http::fake(['https://gateway.invalid/*' => Http::sequence()->pushStatus(429)->pushStatus(500)]);
        Queue::fake([CommunicationSmsJob::class]);
        [$principal, $section, $student] = $this->fixture();
        $draft = ['title' => 'Changed contact', 'channel' => 'sms', 'audience' => 'section',
            'section_id' => $section->id, 'body' => 'Hello {{name}}'];
        $this->actingAs($principal);
        $preview = $this->openPreview($draft);
        $student->update(['mobile' => '03011234567']);
        $this->post(route('communication.confirm'), ['token' => $preview->viewData('token')])->assertSessionHasErrors('audience');
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('communication_campaigns', 0);
        $preview = $this->openPreview($draft);
        $this->post(route('communication.confirm'), ['token' => $preview->viewData('token')])->assertRedirect();
        Queue::assertPushed(CommunicationSmsJob::class, 1);
        $row = DB::table('communication_recipients')->sole();
        $service = app(CommunicationDelivery::class);
        $service->deliver($row->id);
        $this->assertDatabaseHas('communication_recipients', ['id' => $row->id, 'status' => 'rejected', 'attempts' => 1]);
        $this->post(route('communication.retry', [$row->campaign_id, $row->id]))->assertRedirect();
        $service->deliver($row->id);
        $this->assertDatabaseHas('communication_recipients', ['id' => $row->id, 'status' => 'unknown', 'attempts' => 2]);
        $this->post(route('communication.retry', [$row->campaign_id, $row->id]))->assertRedirect();
        $service->deliver($row->id);
        Http::assertSentCount(2);
        $this->assertCount(1, Http::recorded()->map(fn ($pair) => $pair[0]->header('Idempotency-Key')[0])->unique());
    }

    public function test_unconfigured_sms_displays_a_helpful_preview_without_a_get_405_or_queueing(): void
    {
        $this->withoutVite();
        config(['services.communication.url' => null, 'services.communication.token' => null]);
        Http::preventStrayRequests();
        Queue::fake();
        [$principal, $section] = $this->fixture();

        $this->actingAs($principal);
        $this->get(route('communication.preview.show'))->assertRedirect(route('communication.index'));
        $preview = $this->openPreview([
            'channel' => 'sms', 'audience' => 'section',
            'section_id' => $section->id, 'body' => 'Hello {{name}}',
        ])->assertSee('SMS gateway is not configured')->assertDontSee('>Send SMS</button>', false);
        $this->get(route('communication.preview.show'))->assertOk()->assertSee('Review SMS')->assertViewHas('draft', fn ($draft) => str_starts_with($draft['title'], 'SMS - '));
        $this->from(route('communication.preview.show'))->post(route('communication.confirm'), ['token' => $preview->viewData('token')])
            ->assertRedirect(route('communication.preview.show'))->assertSessionHasErrors('channel');
        $this->get(route('communication.preview.show'))->assertOk()->assertSee('SMS gateway is not configured');

        Queue::assertNothingPushed();
        Http::assertNothingSent();
        $this->assertDatabaseCount('communication_campaigns', 0);
    }

    public function test_check_in_template_uses_recorded_attendance_and_never_targets_absent_or_unrecorded_students(): void
    {
        $this->withoutVite();
        Http::fake();
        Queue::fake();
        [$principal, $section, $present] = $this->fixture();
        [, , $foreign] = $this->fixture();
        $absent = $present->replicate()->fill(['name' => 'Absent child', 'roll_number' => '818181', 'mobile' => '03011230001']);
        $absent->save();
        $unrecorded = $present->replicate()->fill(['name' => 'Unrecorded child', 'roll_number' => '818182', 'mobile' => '03011230002']);
        $unrecorded->save();
        $date = '2026-12-17';
        foreach ([[$present, 'Late', '08:45:20'], [$absent, 'Absent', '08:45:20'], [$foreign, 'Present', '08:30:00']] as [$student, $status, $time]) {
            \App\Models\Attendance::create([
                'academy_id' => $student->academy_id, 'student_id' => $student->id,
                'academic_class_id' => $student->academic_class_id, 'section_id' => $student->section_id,
                'date' => $date, 'status' => $status, 'time_in' => $time,
            ]);
        }
        $this->actingAs($principal);
        $body = "Dear *{{father_name}}*,\nYour child mark the attendance at {{time}} on {{date}}.";
        $this->from(route('communication.index'))->post(route('communication.templates.store'), [
            'name' => 'Check-in SMS', 'body' => $body, 'enabled' => 1,
        ])->assertRedirect(route('communication.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('communication_templates', ['body' => $body, 'academy_id' => $principal->academy_id]);
        $template = DB::table('communication_templates')->sole();
        $draft = ['title' => 'Check-in SMS', 'channel' => 'sms', 'audience' => 'section',
            'section_id' => $section->id, 'template_id' => $template->id];

        $this->post(route('communication.preview'), $draft)->assertSessionHasErrors('attendance_date');
        $this->post(route('communication.preview'), [...$draft, 'attendance_date' => '2026-12-16'])->assertSessionHasErrors('attendance_date');
        $this->post(route('communication.preview'), [...$draft, 'channel' => 'notice', 'attendance_date' => $date])->assertSessionHasErrors('body');
        $preview = $this->openPreview([...$draft, 'attendance_date' => $date])->assertSee('*Demo Parent*')
            ->assertSee('at 08:45 on 2026-12-17.')->assertDontSee('Absent child')->assertDontSee('Unrecorded child');
        $this->assertCount(1, $preview->viewData('recipients'));
        Http::assertNothingSent();
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('communication_campaigns', 0);
    }

    public function test_excel_and_csv_use_active_student_contacts_in_the_own_academy_and_only_preview(): void
    {
        $this->withoutVite();
        Http::fake();
        Queue::fake();
        [$principal, , $student] = $this->fixture();
        [, , $foreign] = $this->fixture();
        $foreign->update(['roll_number' => '900011', 'name' => 'Other campus pupil']);
        $this->actingAs($principal)->get(route('communication.index'))->assertOk()->assertSee('Excel / CSV student list');
        $this->get(route('communication.sheet.sample'))->assertOk()->assertSee('student_id');

        $draft = ['title' => 'Sheet SMS', 'channel' => 'sms', 'audience' => 'sheet', 'body' => 'Hello {{father_name}}'];
        $csv = \Illuminate\Http\UploadedFile::fake()->createWithContent('recipients.csv', "student_id\n{$student->roll_number}\n{$student->roll_number}\n{$foreign->roll_number}\n");
        $preview = $this->openPreview([...$draft, 'sheet' => $csv])->assertSee('Hello Demo Parent')
            ->assertSee('1 sheet ID')->assertDontSee('Other campus pupil');
        $this->assertCount(1, $preview->viewData('recipients'));

        $file = tempnam(sys_get_temp_dir(), 'comm_sheet_');
        try {
            $writer = new \OpenSpout\Writer\XLSX\Writer();
            $writer->openToFile($file);
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['student_id']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([$student->roll_number]));
            $writer->close();
            $xlsx = \Illuminate\Http\UploadedFile::fake()->createWithContent('recipients.xlsx', file_get_contents($file));
            $this->openPreview([...$draft, 'sheet' => $xlsx])->assertSee('Hello Demo Parent');
        } finally {
            unlink($file);
        }
        $bad = \Illuminate\Http\UploadedFile::fake()->createWithContent('recipients.csv', "phone\n03001234567\n");
        $this->post(route('communication.preview'), [...$draft, 'sheet' => $bad])->assertSessionHasErrors('sheet');

        $staff = User::factory()->create(['academy_id' => $principal->academy_id]);
        $staff->givePermissionTo(Permission::findOrCreate('send communication sms'));
        $this->actingAs($staff)->post(route('communication.preview'), [...$draft, 'sheet' => $csv])->assertForbidden();
        $this->get(route('communication.sheet.sample'))->assertForbidden();
        Http::assertNothingSent();
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('communication_campaigns', 0);
    }

    public function test_inquiry_sms_previews_only_pending_local_inquiries_and_rechecks_before_confirmation(): void
    {
        $this->withoutVite();
        Http::fake();
        Queue::fake();
        [$principal] = $this->fixture();
        [$other] = $this->fixture();
        foreach ([[$principal, 'Pending lead', 'Pending'], [$principal, 'Closed lead', 'Closed'], [$other, 'Other academy lead', 'Pending']] as [$actor, $name, $status]) {
            \App\Models\AdmissionInquiry::create(['academy_id' => $actor->academy_id, 'name' => $name,
                'phone' => '03001234567', 'father_name' => 'Lead guardian', 'status' => $status]);
        }
        $this->actingAs($principal)->get(route('communication.index', ['audience' => 'inquiries']))->assertOk()
            ->assertSee('Pending admission inquiries');
        $draft = ['title' => 'Inquiry contact', 'channel' => 'sms', 'audience' => 'inquiries', 'body' => 'Hello {{father_name}}'];
        $preview = $this->openPreview($draft)->assertSee('Pending lead')->assertSee('Hello Lead guardian')
            ->assertDontSee('Closed lead')->assertDontSee('Other academy lead');
        \App\Models\AdmissionInquiry::where('name', 'Pending lead')->update(['status' => 'Closed']);
        $this->post(route('communication.confirm'), ['token' => $preview->viewData('token')])->assertSessionHasErrors('audience');
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_sms_balance_is_live_only_for_configured_academy_and_never_defaults_to_zero(): void
    {
        $this->withoutVite();
        [$principal] = $this->fixture();
        [$other] = $this->fixture();
        config(['services.communication.url' => 'https://gateway.invalid/send', 'services.communication.token' => 'fake-token',
            'services.communication.balance_url' => 'https://gateway.invalid/balance', 'services.communication.balance_academy_id' => $principal->academy_id]);
        Http::preventStrayRequests();
        Http::fake(['https://gateway.invalid/balance' => Http::sequence()->push(['available_credits' => 725])->pushStatus(503)]);
        $this->actingAs($other)->get(route('communication.sms.balance'))->assertOk()->assertSee('not configured for this academy');
        Http::assertNothingSent();
        $this->actingAs($principal)->get(route('communication.sms.balance'))->assertOk()->assertSee('725');
        $this->get(route('communication.sms.balance'))->assertOk()->assertSee('did not return a balance');
        config(['services.communication.balance_url' => 'https://other.invalid/balance']);
        $this->get(route('communication.sms.balance'))->assertOk()->assertSee('not configured');
        Http::assertSentCount(2);
    }

    public function test_rosters_filter_by_status_month_class_and_group_and_recheck_selected_ids(): void
    {
        $this->withoutVite();
        Http::fake();
        Queue::fake();
        [$principal, $section, $student] = $this->fixture();
        [$other, , $foreign] = $this->fixture();
        $this->travelTo(\Carbon\Carbon::parse('2026-12-05 11:00:00'));
        $student->update(['status' => 'Pass out']);
        $this->assertNotNull($student->refresh()->status_changed_at);
        $this->actingAs($principal)->getJson(route('communication.sms.roster', [
            'audience' => 'pass_out', 'q' => $student->roll_number, 'status_month' => '2026-12',
            'class_id' => $section->academic_class_id, 'section_id' => $section->id, 'group_id' => $student->subject_group_id,
        ]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $student->id)->assertJsonMissingPath('data.0.phone');
        $this->getJson(route('communication.sms.roster', ['audience' => 'pass_out', 'status_month' => '2026-11']))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('communication.sms.roster', ['audience' => 'pass_out', 'all' => 1]))->assertOk()->assertExactJson(['ids' => [$student->id]]);
        $this->getJson(route('communication.sms.roster', ['audience' => 'active_roster']))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('communication.sms.roster', ['audience' => 'struck_off']))->assertOk()->assertJsonCount(0, 'data');
        $draft = ['title' => 'Alumni', 'channel' => 'sms', 'audience' => 'pass_out', 'body' => 'Hello {{name}}'];
        $this->postJson(route('communication.preview'), [...$draft, 'roster_ids' => [$foreign->id]])->assertUnprocessable()->assertJsonValidationErrors('roster_ids');
        $preview = $this->openPreview([...$draft, 'roster_ids' => [$student->id]])
            ->assertSee('Hello Demo Student')->assertSee('Estimated SMS parts: 1')
            ->assertDontSee($student->mobile);
        $this->get(route('communication.index', ['edit' => 1]))->assertOk()->assertSee('Hello {{name}}');
        $student->update(['status' => 'Active']);
        $this->assertNull($student->refresh()->status_changed_at);
        $this->postJson(route('communication.confirm'), ['token' => $preview->viewData('token')])->assertUnprocessable()->assertJsonValidationErrors('roster_ids');
        $staff = User::factory()->create(['academy_id' => $principal->academy_id]);
        $staff->givePermissionTo(Permission::findOrCreate('send communication sms'));
        $this->actingAs($staff)->getJson(route('communication.sms.roster', ['audience' => 'pass_out']))->assertForbidden();
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_daily_reports_use_local_acceptance_date_and_do_not_expose_other_academies_or_full_phone_numbers(): void
    {
        $this->withoutVite();
        config(['app.report_timezone' => 'Asia/Karachi', 'app.timezone' => 'UTC']);
        [$principal, $section, $student] = $this->fixture();
        [$other, , $foreign] = $this->fixture();
        foreach ([[$principal, $student, 'Local report-only SMS'], [$other, $foreign, 'Foreign hidden SMS']] as [$sender, $recipient, $text]) {
            $campaign = DB::table('communication_campaigns')->insertGetId([
                'academy_id' => $sender->academy_id, 'created_by' => $sender->id, 'request_key' => (string) \Illuminate\Support\Str::uuid(),
                'title' => $text, 'channel' => 'sms', 'audience' => 'active_roster', 'created_at' => '2026-12-04 19:05:00',
            ]);
            DB::table('communication_recipients')->insert([
                'campaign_id' => $campaign, 'reference' => (string) \Illuminate\Support\Str::uuid(), 'source_kind' => 'student',
                'source_id' => $recipient->id, 'last_four' => '4567', 'contact_encrypted' => Crypt::encryptString($recipient->mobile),
                'body_encrypted' => Crypt::encryptString($text), 'status' => 'delivered', 'accepted_at' => '2026-12-04 19:06:00',
            ]);
        }
        $filters = ['from' => '2026-12-05', 'to' => '2026-12-05'];
        $this->actingAs($principal)->get(route('communication.sms.report', ['mode' => 'summary', ...$filters]))
            ->assertOk()->assertViewHas('days', ['2026-12-05' => ['accepted' => 1, 'delivered' => 1, 'undelivered' => 0]]);
        $this->get(route('communication.sms.report', ['mode' => 'details', ...$filters, 'q' => $student->roll_number]))
            ->assertOk()->assertSee('Local report-only SMS')->assertSee('00:06')->assertDontSee('Foreign hidden SMS')
            ->assertDontSee($student->mobile)->assertSee('4567');
        $this->get(route('communication.sms.report', ['mode' => 'details', 'from' => '2026-12-04', 'to' => '2026-12-04']))
            ->assertOk()->assertDontSee('Local report-only SMS');
        $this->get(route('communication.sms.report', ['mode' => 'summary', 'from' => '2026-10-01', 'to' => '2026-12-05']))
            ->assertSessionHasErrors('to');
    }

    public function test_sms_segment_estimates_account_for_gsm_extensions_and_unicode(): void
    {
        $this->assertSame(['encoding' => 'GSM-7', 'units' => 160, 'segments' => 1, 'remaining' => 0],
            \App\Services\SmsLength::measure(str_repeat('^', 80)));
        $this->assertSame(2, \App\Services\SmsLength::measure(str_repeat('س', 71))['segments']);
        $this->assertSame(70, \App\Services\SmsLength::measure(str_repeat('🙂', 35))['units']);
        $this->assertSame(3, \App\Services\SmsLength::measure(str_repeat('^', 153))['segments']);
    }

    private function openPreview(array $input)
    {
        $this->post(route('communication.preview'), $input)
            ->assertStatus(303)->assertRedirect(route('communication.preview.show'));

        return $this->get(route('communication.preview.show'))->assertOk();
    }

    private function receipt(array $event, ?string $signature = null, int $secondsOld = 0)
    {
        $body = json_encode($event, JSON_THROW_ON_ERROR);
        $stamp = (string) (now()->timestamp - $secondsOld);
        return $this->call('POST', route('communication.receipt'), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_COMMUNICATION_TIMESTAMP' => $stamp,
            'HTTP_X_COMMUNICATION_SIGNATURE' => $signature ?? hash_hmac('sha256', $stamp.'.'.$body, config('services.communication.webhook_secret')),
        ], $body);
    }

    private function fixture(): array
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
            'mobile' => '03001234567', 'status' => 'Active', 'admission_date' => '2026-01-01', 'attendance_start_date' => '2026-01-01',
        ]);
        return [$principal, $section, $student];
    }
}
