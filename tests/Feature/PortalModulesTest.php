<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Academy;
use App\Models\AdmissionInquiry;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PortalModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_principal_module_pages_use_the_dashboard_shell(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $staff = User::factory()->create(['academy_id' => $academy->id]);
        $staff->assignRole(Role::findOrCreate('Teacher'));
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Year 8']);
        $inquiry = AdmissionInquiry::create(['academy_id' => $academy->id, 'name' => 'Pending Student', 'phone' => '123']);
        $this->actingAs($principal);

        foreach ([
            'hr.index', 'classes.index', 'subjects.index', 'admission.create', 'inquiries.index',
            'inquiries.create', 'students.find', 'students.index', 'attendance.students',
            'attendance.proofread', 'leaves.index', 'settings.academy', 'profile.edit',
        ] as $route) {
            $this->get(route($route))->assertOk()->assertSee('erp-module-page')
                ->assertSee('dashboard-drawer')->assertSee('portal-heading');
        }

        foreach ([
            ['hr.show', $staff], ['hr.edit', $staff], ['hr.staff.rights', $staff],
            ['classes.edit', $class], ['inquiries.edit', $inquiry],
        ] as [$route, $record]) {
            $this->get(route($route, $record))->assertOk()
                ->assertSee('erp-module-page')->assertSee('aria-current="page"', false);
        }

        $this->get(route('hr.permissions', $staff))->assertRedirect(route('hr.staff.rights', $staff));
    }

    public function test_superadmin_can_view_the_academy_directory_and_registration_form(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Superadmin'));
        Academy::create(['name' => 'North Academy']);

        $this->actingAs($admin)->get(route('superadmin.academies.index'))
            ->assertOk()->assertSee('Registered Academies')->assertSee('North Academy')
            ->assertSee('Register an Academy')->assertSee('erp-module-page')
            ->assertDontSee(route('settings.academy'));
    }

    public function test_nested_rights_round_trip_for_teachers_and_class_coordinators(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Year 8']);
        $section = Section::create(['academic_class_id' => $class->id, 'name' => 'A']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'General']);
        $subject = Subject::create(['academy_id' => $academy->id, 'name' => 'Math']);
        $group->subjects()->attach($subject);
        $teacher = User::factory()->create(['academy_id' => $academy->id]);
        $teacher->assignRole(Role::findOrCreate('Teacher'));
        $coordinator = User::factory()->create(['academy_id' => $academy->id]);
        $coordinator->assignRole(Role::findOrCreate('Class Coordinator'));
        $this->actingAs($principal);

        $teacherRights = route('hr.staff.rights', $teacher);
        $this->get($teacherRights)->assertOk()->assertSee('data-rights-options disabled', false);
        $this->from($teacherRights)->post(route('hr.staff.rights.update', $teacher), [
            'allocations' => [$section->id => [$subject->id => ['assigned' => '1', 'mark_attendance' => '1']]],
        ])->assertRedirect($teacherRights)->assertSessionHasNoErrors();
        $teacherAssignment = $teacher->assignedSubjects()->sole()->pivot;
        $this->assertTrue((bool) $teacherAssignment->can_mark_attendance);
        $this->assertFalse((bool) $teacherAssignment->can_send_announcements);
        $this->get($teacherRights)->assertOk()->assertDontSee('data-rights-options disabled', false)
            ->assertSee('checked data-rights-toggle', false);

        $coordinatorRights = route('hr.staff.rights', $coordinator);
        $this->get($coordinatorRights)->assertOk()->assertSee('data-rights-options disabled', false);
        $this->from($coordinatorRights)->post(route('hr.staff.rights.update', $coordinator), [
            'sections' => [$section->id => ['assigned' => '1', 'manage_results' => '1']],
        ])->assertRedirect($coordinatorRights)->assertSessionHasNoErrors();
        $coordinatorAssignment = $coordinator->assignedSections()->sole()->pivot;
        $this->assertTrue((bool) $coordinatorAssignment->can_manage_results);
        $this->assertFalse((bool) $coordinatorAssignment->can_view_students);
        $this->get($coordinatorRights)->assertOk()->assertDontSee('data-rights-options disabled', false)
            ->assertSee('checked data-rights-toggle', false);

        $this->post(route('hr.staff.rights.update', $teacher))->assertSessionHasNoErrors();
        $this->assertFalse($teacher->assignedSubjects()->exists());
    }

    public function test_admissions_work_for_reception_without_student_directory_access(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        $otherAcademy = Academy::create(['name' => 'South Academy']);
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Year 8']);
        $foreignClass = AcademicClass::create(['academy_id' => $otherAcademy->id, 'name' => 'Outside Year 8']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);
        Section::create(['academic_class_id' => $class->id, 'name' => 'Local Section']);
        Section::create(['academic_class_id' => $foreignClass->id, 'name' => 'Outside Section']);
        SubjectGroup::create(['academy_id' => $otherAcademy->id, 'academic_class_id' => $class->id, 'name' => 'Mismatched Academy Group']);
        $reception = User::factory()->create(['academy_id' => $academy->id]);
        $reception->assignRole(Role::findOrCreate('Reception Coordinator'));
        $reception->givePermissionTo(Permission::findOrCreate('manage admissions'));
        $inquiry = AdmissionInquiry::create(['academy_id' => $academy->id, 'name' => 'Pending Student', 'phone' => '123']);
        $admissions = route('admission.create', ['inquiry_id' => $inquiry->id]);

        $this->actingAs($reception)->get($admissions)->assertOk()
            ->assertSee('Local Section')->assertSee('Science')
            ->assertDontSee('Outside Section')->assertDontSee('Outside Year 8')
            ->assertDontSee('Mismatched Academy Group')
            ->assertSee('action="'.route('admission.store').'"', false)
            ->assertDontSee('name="roll_number"', false)
            ->assertDontSee('Back to Directory');
        $this->get(route('students.index'))->assertForbidden();
        $this->getJson(route('admission.class-data', $class))->assertOk()->assertJsonPath('groups.0.id', $group->id)
            ->assertJsonPath('defaultFee', 4000);
        foreach (['Pre-9th' => 4000, '9th Science' => 6000, 'Grade 10' => 6000, '1st Year' => 7000, 'Grade 12' => 7000] as $name => $fee) {
            $feeClass = AcademicClass::create(['academy_id' => $academy->id, 'name' => $name]);
            $this->getJson(route('admission.class-data', $feeClass))->assertOk()->assertJsonPath('defaultFee', $fee);
        }
        $this->getJson(route('admission.class-data', $foreignClass))->assertNotFound();

        $payload = [
            'roll_number' => 'REC2026',
            'academic_class_id' => $class->id,
            'subject_group_id' => $group->id,
            'inquiry_id' => $inquiry->id,
            'name' => $inquiry->name,
            'father_name' => 'Parent',
            'dob' => '2012-08-01',
            'gender' => 'Male',
            'mobile' => $inquiry->phone,
            'admission_date' => today()->toDateString(),
            'attendance_start_date' => today()->toDateString(),
        ];

        $this->from($admissions)->post(route('admission.store'), [
            ...$payload, 'tuition_fee' => '2500.50', 'admission_fee' => '1000', 'fee_adjustment' => '500',
            'net_charges' => '1',
        ])->assertRedirect($admissions)->assertSessionHas('success_roll');

        $stored = Student::where('academy_id', $academy->id)->sole();
        $this->assertEquals(4000, $stored->tuition_fee);
        $this->assertEquals(4500, $stored->net_charges);
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $stored->roll_number);
        $this->assertSame($inquiry->name, $stored->name);
        $this->assertSame('Admitted', $inquiry->fresh()->status);
        $this->get($admissions)->assertOk()->assertSee('Admission saved')->assertSee($stored->roll_number);

        $reception->givePermissionTo(Permission::findOrCreate('view students'));
        $this->get(route('students.show', $stored))->assertOk()->assertSee('Std. ID')->assertSee($stored->roll_number);
        $this->get(route('students.edit', $stored))->assertForbidden();
        $reception->givePermissionTo(Permission::findOrCreate('edit students'));
        $this->get(route('students.edit', $stored))->assertOk()->assertSee(route('students.update', $stored))
            ->assertDontSee('name="roll_number"', false);
        $this->patch(route('students.update', $stored), ['roll_number' => '999999'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($stored->roll_number, $stored->fresh()->roll_number);
        $this->assertEquals(4000, $stored->fresh()->tuition_fee);
        $this->patch(route('students.update', $stored), ['tuition_fee' => '0', 'fee_adjustment' => '750'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(4000, $stored->fresh()->tuition_fee);
        $this->assertEquals(4250, $stored->fresh()->net_charges);
        $this->getJson(route('students.liveSearch', ['query' => $stored->roll_number]))
            ->assertOk()->assertJsonPath('0.name', $stored->name)->assertJsonPath('0.roll_number', $stored->roll_number);
        $this->get(route('students.index', ['search' => $stored->roll_number]))->assertOk()->assertSee($stored->name);

        $scan = route('attendance.scan');
        $register = route('attendance.students');
        $this->post($scan, ['std_id' => $stored->roll_number])->assertForbidden();
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $class->update(['start_time' => '09:00:00', 'late_margin_minutes' => 10]);
        $checkIn = now(config('app.report_timezone'))->addDay()->setTime(9, 5);
        $this->travelTo($checkIn);
        $this->actingAs($principal)->get($register)->assertOk()->assertSee('Scanner Attendance');
        $this->from($register)->post($scan, ['std_id' => $stored->roll_number])
            ->assertRedirect($register)->assertSessionHas('scan_success');
        $this->travelTo($checkIn->copy()->addHour());
        $this->from($register)->post($scan, ['std_id' => $stored->roll_number])
            ->assertRedirect($register)->assertSessionHas('scan_success');
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $stored->id, 'time_in' => '09:05:00',
            'status' => 'Present', 'is_biometric' => true, 'marked_by' => $principal->id,
        ]);
        $this->assertTrue(\App\Models\Attendance::where('student_id', $stored->id)->whereDate('date', $checkIn->toDateString())->exists());
        $foreignPrincipal = User::factory()->create(['academy_id' => $otherAcademy->id]);
        $foreignPrincipal->assignRole(Role::findOrCreate('Principal'));
        $this->actingAs($foreignPrincipal)->from($register)->post($scan, ['std_id' => $stored->roll_number])
            ->assertRedirect($register)->assertSessionHasErrors('std_id');
    }
}
