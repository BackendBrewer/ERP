<?php

namespace Tests\Feature;

use App\Models\Academy;
use App\Models\AcademicClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\SubjectGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class WhatsAppWebBridgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_academy_settings_control_pairing_for_the_shared_sender(): void
    {
        $this->withoutVite();
        $token = str_repeat('a', 64);
        config(['services.whatsapp_bridge' => ['port' => 3091, 'token' => $token]]);
        Http::preventStrayRequests();

        $academy = Academy::create(['name' => 'Test Academy', 'is_enabled' => true]);
        $manager = User::factory()->create(['academy_id' => $academy->id]);
        $manager->givePermissionTo(Permission::findOrCreate('manage settings'));
        $sender = User::factory()->create(['academy_id' => $academy->id]);
        $sender->givePermissionTo(Permission::findOrCreate('send sms'));
        $viewer = User::factory()->create(['academy_id' => $academy->id]);
        $base = "http://127.0.0.1:3091/sessions/academy-{$academy->id}";
        $link = (string) Str::uuid();
        $qr = 'data:image/png;base64,ZmFrZV9xcl9jb2Rl';
        Http::fake([
            $base.'/connect' => Http::response(['state' => 'starting']),
            $base.'/status' => Http::sequence()
                ->push(['state' => 'scan', 'qr' => $qr])
                ->push(['state' => 'scan', 'qr' => $qr])
                ->push(['state' => 'ready', 'link' => $link, 'number' => '+15550100123']),
            $base.'/disconnect' => Http::response(['state' => 'idle']),
        ]);

        $this->get(route('communication.whatsapp.web.index'))->assertRedirect(route('login'));
        $this->actingAs($viewer)->getJson(route('communication.whatsapp.web.status'))->assertForbidden();
        $this->post(route('communication.whatsapp.web.send'))->assertForbidden();
        $this->actingAs($sender)->get(route('communication.whatsapp.web.index'))->assertOk()->assertDontSee('Link WhatsApp');
        $this->getJson(route('settings.academy.whatsapp.status'))->assertForbidden();
        $this->post(route('settings.academy.whatsapp.connect'))->assertForbidden();
        $this->post(route('settings.academy.whatsapp.disconnect'))->assertForbidden();
        $this->post(route('communication.whatsapp.web.send'), ['to' => '123', 'message' => 'Private draft'])
            ->assertSessionHasErrors('student_id')->assertSessionMissing('_old_input');
        Http::assertNothingSent();

        $this->actingAs($manager)->get(route('settings.academy'))->assertOk()->assertSee('Academy WhatsApp')->assertSee('Link WhatsApp');
        $this->post(route('settings.academy.whatsapp.connect'))->assertStatus(303)->assertRedirect(route('settings.academy').'#whatsapp');
        $this->getJson(route('settings.academy.whatsapp.status'))
            ->assertOk()->assertJsonPath('qr', $qr)->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($sender)->getJson(route('communication.whatsapp.web.status'))
            ->assertOk()->assertExactJson(['state' => 'unlinked']);
        $this->getJson(route('communication.whatsapp.web.status'))
            ->assertOk()->assertJsonPath('link', $link)->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($manager)->post(route('settings.academy.whatsapp.disconnect'))->assertStatus(303);

        Http::assertSentCount(5);
    }

    public function test_student_whatsapp_uses_the_current_saved_number_in_the_senders_academy(): void
    {
        $this->withoutVite();
        $token = str_repeat('a', 64);
        config(['services.whatsapp_bridge' => ['port' => 3091, 'token' => $token]]);
        Http::preventStrayRequests();
        $academy = Academy::create(['name' => 'Local Academy', 'is_enabled' => true]);
        $foreign = Academy::create(['name' => 'Other Academy', 'is_enabled' => true]);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $otherStaff = User::factory()->create(['academy_id' => $academy->id]);
        $otherStaff->givePermissionTo(Permission::findOrCreate('send sms'));
        $student = $this->student($academy, 'Local student', '0300-1234567');
        $outside = $this->student($foreign, 'Outside student', '03011234567');
        $link = (string) Str::uuid();
        $requestId = (string) Str::uuid();
        $sendUrl = "http://127.0.0.1:3091/sessions/academy-{$academy->id}/send";
        Http::fake([$sendUrl => Http::sequence()->push(['state' => 'submitted'])->push(['state' => 'unregistered'])]);

        $this->actingAs($otherStaff)->get(route('communication.whatsapp.web.index', ['student' => $student->id]))->assertNotFound();
        $this->actingAs($principal)->get(route('communication.whatsapp.web.index', ['q' => $student->roll_number]))
            ->assertOk()->assertSee('Local student')->assertDontSee('Outside student');
        $this->get(route('communication.whatsapp.web.index', ['student' => $outside->id]))->assertNotFound();
        $pick = fn () => $this->get(route('communication.whatsapp.web.index', ['student' => $student->id]));
        $selected = $pick()->assertOk()->assertSee('4567')->assertDontSee('0300-1234567');
        $payload = [
            'student_id' => $student->id, 'recipient' => $selected->viewData('recipient'),
            'message' => 'Offline test', 'link' => $link, 'request_id' => $requestId,
            'to' => '+15550100456', 'academy_id' => $foreign->id,
        ];

        $this->post(route('communication.whatsapp.web.send'), [...$payload, 'student_id' => $outside->id])->assertNotFound();
        $student->update(['mobile' => 'invalid']);
        $pick()->assertSee('no valid saved mobile number')->assertDontSee('Send message');
        $this->post(route('communication.whatsapp.web.send'), $payload)->assertSessionHasErrors('student_id');
        $student->update(['mobile' => '03001234568']);
        $this->post(route('communication.whatsapp.web.send'), $payload)->assertSessionHasErrors('student_id');
        Http::assertNothingSent();

        $selected = $pick()->assertSee('4568');
        $payload['recipient'] = $selected->viewData('recipient');
        $this->post(route('communication.whatsapp.web.send'), $payload)
            ->assertStatus(303)->assertSessionHas('whatsapp_notice', 'Message submitted to WhatsApp. Check the chat for delivery status.');
        $this->post(route('communication.whatsapp.web.send'), [...$payload, 'request_id' => (string) Str::uuid()])
            ->assertSessionHas('whatsapp_notice', 'The student’s saved number is not registered on WhatsApp. Check the student record.');
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->url() === $sendUrl
            && $request->hasHeader('Authorization', 'Bearer '.$token)
            && $request->data() === [
                'to' => '923001234568', 'message' => 'Offline test', 'link' => $link, 'request_id' => $requestId,
            ]);
    }

    private function student(Academy $academy, string $name, string $mobile): Student
    {
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Grade 9']);
        $section = Section::create(['academic_class_id' => $class->id, 'name' => '9-A']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);

        return Student::create([
            'academy_id' => $academy->id, 'academic_class_id' => $class->id, 'section_id' => $section->id,
            'subject_group_id' => $group->id, 'roll_number' => '123456', 'name' => $name,
            'father_name' => 'Demo Parent', 'dob' => '2011-01-01', 'gender' => 'Male',
            'mobile' => $mobile, 'status' => 'Active', 'admission_date' => '2026-01-01', 'attendance_start_date' => '2026-01-01',
        ]);
    }

    public function test_whatsapp_rejects_direct_remote_and_forwarded_requests_even_for_a_principal(): void
    {
        Http::fake();
        $academy = Academy::create(['name' => 'Local Academy', 'is_enabled' => true]);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $this->actingAs($principal);

        $this->getJson(route('settings.academy.whatsapp.status'), ['X-Forwarded-Proto' => 'https'])->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->getJson(route('communication.whatsapp.web.status'))->assertForbidden();

        Http::assertNothingSent();
    }
}
