<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Academy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AcademyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_register_and_update_branding_used_on_both_print_reports(): void
    {
        $this->withoutVite();
        $disk = Storage::fake('public');
        $admin = $this->superadmin();
        Role::findOrCreate('Principal');
        $directory = route('superadmin.academies.index');

        $this->actingAs($admin)->from($directory)->post($directory, [
            'academy_name' => 'North Academy',
            'address' => 'Academy Road',
            'contact' => '1234',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'letterhead' => UploadedFile::fake()->image('header.png'),
            'principal_name' => 'North Principal',
            'principal_email' => 'principal@example.com',
            'principal_password' => 'principal-password',
        ])->assertRedirect($directory)->assertSessionHasNoErrors();

        $academy = Academy::sole();
        $principal = $academy->principals()->sole();
        $this->assertTrue($academy->is_enabled);
        $this->assertSame('principal@example.com', $principal->email);
        $disk->assertExists([$academy->logo, $academy->letterhead]);

        $details = route('superadmin.academies.show', $academy);
        $edit = route('superadmin.academies.edit', $academy);
        $originalLetterhead = $academy->letterhead;

        $this->get($directory)->assertOk()->assertSee($details)->assertSee($edit)
            ->assertSee(route('superadmin.academies.status', $academy))->assertSee('Delete')->assertSee('Enabled');
        $this->get($details)->assertOk()->assertSee('North Principal')
            ->assertSee('Academy Road')->assertSee(asset('storage/'.$academy->letterhead));
        $this->get($edit)->assertOk()->assertSee('value="North Academy"', false)->assertSee('Remove current letterhead');

        $this->put(route('superadmin.academies.update', $academy), [
            'academy_name' => 'North Campus',
            'address' => 'Academy Road',
            'contact' => '1234',
            'letterhead' => UploadedFile::fake()->image('replacement.png'),
        ])->assertRedirect($details)->assertSessionHasNoErrors();

        $updated = $academy->fresh();
        $this->assertSame('North Campus', $updated->name);
        $this->assertSame($academy->logo, $updated->logo);
        $disk->assertMissing($originalLetterhead);
        $disk->assertExists($updated->letterhead);

        $principal->givePermissionTo([
            Permission::findOrCreate('view students'),
            Permission::findOrCreate('view inquiries'),
        ]);
        $this->flushSession()->actingAs($principal);
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => '9th']);
        $inquiry = \App\Models\AdmissionInquiry::create([
            'academy_id' => $academy->id, 'name' => 'Preview Inquiry', 'phone' => '0300 1234567',
            'father_name' => 'Inquiry Parent', 'academic_class_id' => $class->id,
            'remarks' => "Prefers evening classes.\nCall after <6 pm>.",
        ]);
        $viewer = User::factory()->create(['academy_id' => $academy->id]);
        $viewer->givePermissionTo(Permission::findOrCreate('view inquiries'));
        $this->flushSession()->actingAs($viewer)->get(route('inquiries.index'))->assertOk()->assertDontSee('id="delete-selected"', false);
        $this->flushSession()->actingAs($principal);
        $this->get(route('students.print'))->assertOk()->assertSee(asset('storage/'.$updated->letterhead))
            ->assertDontSee(asset('storage/'.$updated->logo));
        $this->post(route('inquiries.print'), ['ids' => (string) $inquiry->id])
            ->assertOk()->assertSee('src="'.asset('storage/'.$updated->logo).'"', false)
            ->assertDontSee(asset('storage/'.$updated->letterhead))
            ->assertSeeText('North Campus')->assertSeeText('Academy Road')->assertSeeText('1234')
            ->assertSeeText('1 inquiry')
            ->assertSeeText('Inquiry Parent')->assertSeeText('0300 1234567')->assertSeeText('9th')
            ->assertSeeText('Remarks / Details')->assertSee('Prefers evening classes.<br>', false)
            ->assertSee('Call after <6 pm>.');
        $this->post(route('inquiries.print', ['pdf' => 1]), ['ids' => (string) $inquiry->id])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('inquiries.index'))->assertOk()->assertSee('id="bulk-actions" hidden', false)
            ->assertSeeInOrder(['<th scope="col"', '<span>Actions</span>', 'id="bulk-actions" hidden', 'Delete Selected'], false);

        $this->flushSession()->actingAs($admin)->put(route('superadmin.academies.update', $academy), [
            'academy_name' => 'North Campus',
            'address' => 'Academy Road',
            'contact' => '1234',
            'remove_letterhead' => '1',
        ])->assertRedirect($details)->assertSessionHasNoErrors();
        $this->assertNull($academy->fresh()->letterhead);
        $disk->assertMissing($updated->letterhead);
        $this->flushSession()->actingAs($principal->fresh())->post(route('inquiries.print'), ['ids' => (string) $inquiry->id])->assertOk()
            ->assertSee('src="'.asset('storage/'.$academy->logo).'"', false)
            ->assertSee($updated->name)->assertSee($updated->address)->assertSee($updated->contact)
            ->assertDontSee(asset('storage/'.$updated->letterhead));
        $this->get(route('students.print', ['pdf' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_disabling_and_deleting_an_academy_block_access_without_erasing_academy_records(): void
    {
        $this->withoutVite();
        $admin = $this->superadmin();
        $academy = Academy::create(['name' => 'North Academy']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $otherPrincipal = User::factory()->create(['academy_id' => Academy::create(['name' => 'South Academy'])->id]);
        $otherPrincipal->assignRole('Principal');
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Year 8']);
        $login = ['email' => $principal->email, 'password' => 'password'];
        $directory = route('superadmin.academies.index');
        $status = route('superadmin.academies.status', $academy);

        $this->actingAs($admin)->from($directory)->patch($status, ['is_enabled' => '0'])->assertRedirect($directory);
        $this->patch($status, ['is_enabled' => '0'])->assertRedirect($directory);
        $this->get($directory)->assertOk()->assertSee('Disabled')->assertSee('Enable');
        $this->assertFalse($academy->fresh()->is_enabled);

        $this->actingAs($principal)->get(route('principal.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login'), $login)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($otherPrincipal)->get(route('principal.dashboard'))->assertOk();

        $this->actingAs($admin)->patch($status, ['is_enabled' => '1'])->assertRedirect($directory);
        $this->post(route('logout'));
        $this->post(route('login'), $login)->assertRedirect(route('principal.dashboard'));
        $this->assertAuthenticatedAs($principal);

        $this->actingAs($admin)->delete(route('superadmin.academies.destroy', $academy))->assertRedirect($directory);
        $this->assertSoftDeleted($academy);
        $this->assertModelExists($principal);
        $this->assertModelExists($class);
        $this->get($directory)->assertOk()->assertDontSee('North Academy')->assertSee('South Academy');
        $this->get(route('superadmin.academies.show', $academy))->assertNotFound();
        $this->actingAs($principal)->get(route('principal.dashboard'))->assertRedirect(route('login'));
        $this->post(route('login'), $login)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_academy_actions_are_restricted_and_failed_registration_does_not_flash_the_password(): void
    {
        $admin = $this->superadmin();
        $academy = Academy::create(['name' => 'North Academy']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));

        $this->actingAs($principal);
        $this->get(route('superadmin.academies.show', $academy))->assertForbidden();
        $this->get(route('superadmin.academies.edit', $academy))->assertForbidden();
        $this->put(route('superadmin.academies.update', $academy), ['academy_name' => 'New name'])->assertForbidden();
        $this->patch(route('superadmin.academies.status', $academy), ['is_enabled' => '0'])->assertForbidden();
        $this->delete(route('superadmin.academies.destroy', $academy))->assertForbidden();

        $directory = route('superadmin.academies.index');
        $this->actingAs($admin)->from($directory)->post($directory, [
            'academy_name' => 'Invalid branding',
            'letterhead' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
            'principal_name' => 'New Principal',
            'principal_email' => 'new@example.com',
            'principal_password' => 'secret-password',
        ])->assertRedirect($directory)->assertSessionHasErrors('letterhead')
            ->assertSessionMissing('_old_input.principal_password');
        $this->assertDatabaseMissing('academies', ['name' => 'Invalid branding']);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    private function superadmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Superadmin'));

        return $user;
    }
}
