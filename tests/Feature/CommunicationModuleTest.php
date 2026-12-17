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
        $this->get(route('communication.history', ['q' => 'Welcome']))->assertOk()->assertSee('Welcome SMS');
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
            'title' => 'Preview only', 'channel' => 'sms', 'audience' => 'section',
            'section_id' => $section->id, 'body' => 'Hello {{name}}',
        ])->assertSee('SMS gateway is not configured')->assertDontSee('Confirm and queue SMS');
        $this->get(route('communication.preview.show'))->assertOk()->assertSee('Preview only');
        $this->from(route('communication.preview.show'))->post(route('communication.confirm'), ['token' => $preview->viewData('token')])
            ->assertRedirect(route('communication.preview.show'))->assertSessionHasErrors('channel');
        $this->get(route('communication.preview.show'))->assertOk()->assertSee('SMS gateway is not configured');

        Queue::assertNothingPushed();
        Http::assertNothingSent();
        $this->assertDatabaseCount('communication_campaigns', 0);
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
