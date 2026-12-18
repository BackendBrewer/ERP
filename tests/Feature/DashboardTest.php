<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Academy;
use App\Models\AdmissionInquiry;
use App\Models\Attendance;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [
            ['Superadmin', 'superadmin.dashboard', 'Platform overview'],
            ['Principal', 'principal.dashboard', 'Academy overview'],
            ['Vice Principal', 'vc.dashboard', 'Academic operations'],
            ['Reception Coordinator', 'coordinator.reception_dashboard', 'Reception overview'],
            ['Class Coordinator', 'coordinator.class_dashboard', 'My classes'],
            ['Teacher', 'teacher.dashboard', 'Teaching overview'],
        ];
    }

    #[DataProvider('roles')]
    public function test_each_role_reaches_its_dashboard_through_the_login_form(string $role, string $route, string $title): void
    {
        $this->withoutVite();
        $academy = $role === 'Superadmin' ? null : Academy::create(['name' => 'North Academy']);
        $user = User::factory()->create(['academy_id' => $academy?->id]);
        $user->assignRole(Role::findOrCreate($role));

        $this->get(route('login'))->assertOk();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route($route));

        $dashboard = $this->get(route($route))
            ->assertOk()
            ->assertSee($title)
            ->assertSee($user->name)
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('profile.edit'))
            ->assertSee(route('logout'));

        if ($role === 'Superadmin') {
            $dashboard->assertSee(route('superadmin.academies.index'))
                ->assertSee('No academies were registered in this period.');
        } else {
            $dashboard->assertSee($academy->name)->assertDontSee(route('superadmin.academies.index'));
        }

        $this->get(route('dashboard'))->assertRedirect(route($route));
        $this->get(route('profile.edit'))->assertOk();
        $this->post(route('logout'))->assertRedirect('/');
        $this->get(route($route))->assertRedirect(route('login'));
    }

    public function test_workflow_sidebar_and_dashboard_only_show_actions_the_role_can_open(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'Navigation Academy']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $principal->givePermissionTo(Permission::findOrCreate('manage admissions'), Permission::findOrCreate('view fee'));

        $this->actingAs($principal)->get(route('principal.dashboard'))
            ->assertOk()->assertSee('Quick actions')->assertSee('Admissions')->assertSee('Fees &amp; Cash Closing', false)
            ->assertSee(route('fees.index'))->assertSee(route('fees.reminders.history'));
        $fees = $this->get(route('fees.index'))->assertOk()->assertSee('aria-current="page"', false);
        $html = new \DOMDocument;
        $html->loadHTML($fees->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($html);
        $this->assertGreaterThan(0, $xpath->query('//details[@open and contains(@class, "is-current")]//a[@aria-current="page"]')->length);

        $reception = User::factory()->create(['academy_id' => $academy->id]);
        $reception->assignRole(Role::findOrCreate('Reception Coordinator'));
        $reception->givePermissionTo(Permission::findOrCreate('view inquiries'));
        $this->actingAs($reception)->get(route('coordinator.reception_dashboard'))
            ->assertOk()->assertSee(route('inquiries.index'))
            ->assertDontSee(route('fees.index'))->assertDontSee(route('admission.create'))->assertDontSee(route('hr.index'));

        $reception->givePermissionTo(Permission::findOrCreate('view fee'));
        $this->get(route('coordinator.reception_dashboard'))->assertOk()
            ->assertSee(route('fees.index'))->assertDontSee(route('fees.reminders.history'));
    }

    public function test_platform_registrations_and_academy_widgets_use_their_own_scope(): void
    {
        $this->withoutVite();
        $north = Academy::create(['name' => 'North Academy']);
        $south = Academy::create(['name' => 'South Academy']);
        [$class, $section, $group] = $this->classroom($north, 'North class');
        [$otherClass, $otherSection, $otherGroup] = $this->classroom($south, 'South class');
        $student = $this->student($north, $class, $section, $group, '001');
        $other = $this->student($south, $otherClass, $otherSection, $otherGroup, '001');
        $this->mark($student, 'Absent');
        $this->mark($other, 'Present');

        $principal = User::factory()->create(['academy_id' => $north->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Superadmin'));
        $reception = User::factory()->create(['academy_id' => $north->id]);
        $reception->assignRole(Role::findOrCreate('Reception Coordinator'));
        $reception->givePermissionTo(Permission::findOrCreate('view inquiries'));

        foreach ([$north, $south] as $academy) {
            AdmissionInquiry::create(['academy_id' => $academy->id, 'name' => $academy->name.' Inquiry', 'phone' => '123']);
        }

        $this->actingAs($admin)->get(route('superadmin.dashboard'))
            ->assertOk()->assertSee('North Academy')->assertSee('South Academy')
            ->assertViewHas('metrics', fn ($metrics) => $this->metric($metrics, 'Total academies') === 2)
            ->assertViewHas('trend', fn ($trend) => ($trend[3][5][1] ?? null) === 2);

        $this->actingAs($principal)->get(route('principal.dashboard', ['academy_id' => $south->id]))
            ->assertOk()->assertDontSee('South Academy')
            ->assertViewHas('metrics', fn ($metrics) => $this->metric($metrics, 'Active students') === 1
                && $this->metric($metrics, 'Classes') === 1 && $this->metric($metrics, 'Pending inquiries') === 1)
            ->assertViewHas('trend', fn ($trend) => ($trend[3][6][1] ?? null) === 0)
            ->assertSee('View data')
            ->assertSee(route('settings.academy'));

        $vice = User::factory()->create(['academy_id' => $north->id]);
        $vice->assignRole(Role::findOrCreate('Vice Principal'));
        $this->actingAs($vice)->get(route('vc.dashboard'))
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary[1] === '0%')
            ->assertDontSee(route('admission.create'));

        $this->actingAs($reception)->get(route('coordinator.reception_dashboard'))
            ->assertOk()->assertSee('North Academy Inquiry')->assertDontSee('South Academy Inquiry')
            ->assertViewHas('trend', fn ($trend) => ($trend[3][6][1] ?? null) === 1)
            ->assertDontSee(route('hr.index'))
            ->assertSee(route('inquiries.index'));
    }

    public function test_teacher_and_coordinator_metrics_require_matching_assignments_and_pivot_rights(): void
    {
        $this->withoutVite();
        $north = Academy::create(['name' => 'North Academy']);
        $south = Academy::create(['name' => 'South Academy']);
        [$class, $section, $group] = $this->classroom($north, 'Local class');
        [$otherClass, $otherSection, $otherGroup] = $this->classroom($south, 'Foreign class');
        $unassigned = Section::create(['academic_class_id' => $class->id, 'name' => 'Unassigned section']);
        $viewOnly = Section::create(['academic_class_id' => $class->id, 'name' => 'View only']);
        $restricted = Section::create(['academic_class_id' => $class->id, 'name' => 'No pivot rights']);
        $otherSubjectGroup = SubjectGroup::create(['academy_id' => $north->id, 'academic_class_id' => $class->id, 'name' => 'Other subject group']);
        $subject = Subject::create(['academy_id' => $north->id, 'name' => 'Mathematics']);
        $foreignSubject = Subject::create(['academy_id' => $south->id, 'name' => 'Foreign subject']);
        $group->subjects()->attach($subject);
        $otherGroup->subjects()->attach($foreignSubject);

        $this->mark($this->student($north, $class, $section, $group, '001'), 'Present');
        $this->mark($this->student($north, $class, $section, $otherSubjectGroup, '002'), 'Absent');
        $this->mark($this->student($north, $class, $unassigned, $group, '003'), 'Absent');
        $this->mark($this->student($north, $class, $viewOnly, $group, '004'), 'Absent');
        $this->mark($this->student($north, $class, $restricted, $group, '005'), 'Absent');
        $this->mark($this->student($south, $otherClass, $otherSection, $otherGroup, '001'), 'Absent');

        $teacher = User::factory()->create(['academy_id' => $north->id]);
        $teacher->assignRole(Role::findOrCreate('Teacher'));
        $teacher->assignedSubjects()->attach($subject, [
            'section_id' => $section->id, 'can_view_students' => true, 'can_mark_attendance' => true,
        ]);
        $teacher->assignedSubjects()->attach($foreignSubject, [
            'section_id' => $otherSection->id, 'can_view_students' => true, 'can_mark_attendance' => true,
        ]);
        $teacher->assignedSubjects()->attach($foreignSubject, [
            'section_id' => $section->id, 'can_view_students' => true, 'can_mark_attendance' => true,
        ]);

        $coordinator = User::factory()->create(['academy_id' => $north->id]);
        $coordinator->assignRole(Role::findOrCreate('Class Coordinator'));
        foreach ([$section, $viewOnly, $restricted, $otherSection] as $assigned) {
            $coordinator->assignedSections()->attach($assigned, [
                'academic_class_id' => $assigned->academic_class_id,
                'can_view_students' => $assigned->id !== $restricted->id,
                'can_mark_attendance' => $assigned->id !== $viewOnly->id && $assigned->id !== $restricted->id,
            ]);
        }

        $this->actingAs($teacher)->get(route('teacher.dashboard'))
            ->assertOk()->assertSee('Mathematics')->assertDontSee('Foreign subject')
            ->assertDontSee('Unassigned section')
            ->assertViewHas('metrics', fn ($metrics) => $this->metric($metrics, 'Active assigned students') === 1)
            ->assertViewHas('summary', fn ($summary) => $summary[1] === '100%');

        $this->get(route('coordinator.class_dashboard'))->assertForbidden();
        $this->get(route('coordinator.reception_dashboard'))->assertForbidden();
        $this->get(route('principal.dashboard'))->assertForbidden();
        $this->get(route('superadmin.dashboard'))->assertForbidden();

        $this->actingAs($coordinator)->get(route('coordinator.class_dashboard'))
            ->assertOk()->assertSee('View only')->assertDontSee('Foreign class')->assertDontSee('Unassigned section')
            ->assertViewHas('metrics', fn ($metrics) => $this->metric($metrics, 'Active assigned students') === 3)
            ->assertViewHas('summary', fn ($summary) => $summary[1] === '50%');

        $teacher->update(['academy_id' => null]);
        $this->actingAs($teacher->fresh())->get(route('teacher.dashboard'))
            ->assertOk()->assertSee('No academy is linked')->assertDontSee('Mathematics');
    }

    public function test_teacher_can_perform_only_the_actions_granted_for_each_assignment(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        [$class, $section, $group] = $this->classroom($academy, 'Year 8');
        $subject = Subject::create(['academy_id' => $academy->id, 'name' => 'Math']);
        $otherSubject = Subject::create(['academy_id' => $academy->id, 'name' => 'English']);
        $group->subjects()->attach($subject);
        $otherGroup = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Languages']);
        $otherGroup->subjects()->attach($otherSubject);
        $student = $this->student($academy, $class, $section, $group, '101');
        $otherStudent = $this->student($academy, $class, $section, $otherGroup, '102');
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $teacher = User::factory()->create(['academy_id' => $academy->id]);
        $teacher->assignRole(Role::findOrCreate('Teacher'));
        $attendance = route('teacher.attendance.index');
        $publish = route('teacher.announcements.index');

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()
            ->assertDontSee($attendance)->assertDontSee($publish);
        $this->get($attendance)->assertForbidden();
        $this->get($publish)->assertForbidden();

        $this->actingAs($principal)->post(route('hr.staff.rights.update', $teacher), [
            'allocations' => [$section->id => [
                $subject->id => ['assigned' => '1', 'mark_attendance' => '1'],
                $otherSubject->id => ['assigned' => '1', 'send_announcements' => '1'],
            ]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $allocation = fn (Subject $subject) => DB::table('teacher_subject_allocations')
            ->where('user_id', $teacher->id)->where('subject_id', $subject->id)->value('id');
        $math = $allocation($subject);
        $english = $allocation($otherSubject);
        $date = today()->toDateString();

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertSee('Quick actions')
            ->assertSee($attendance)->assertSee($publish);
        $this->get($attendance)->assertOk()->assertSee($student->name)->assertDontSee($otherStudent->name);
        $this->get(route('teacher.attendance.index', ['assignment' => $english]))->assertForbidden();
        $this->post(route('attendance.store'))->assertForbidden();
        $this->post(route('teacher.attendance.store'), [
            'assignment' => $math, 'date' => $date,
            'attendance' => [$student->id => 'Present', $otherStudent->id => 'Present'],
        ])->assertForbidden();
        $this->assertDatabaseCount('attendances', 0);
        $this->post(route('teacher.attendance.store'), [
            'assignment' => $math, 'date' => $date, 'attendance' => [$student->id => 'Present'],
        ])->assertRedirect(route('teacher.attendance.index', ['assignment' => $math, 'date' => $date]));
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id, 'section_id' => $section->id,
            'status' => 'Present', 'marked_by' => $teacher->id,
        ]);

        $announcement = ['title' => 'English homework', 'body' => 'Read chapter two.'];
        $this->get($publish)->assertOk()->assertSee('English')->assertDontSee('Math');
        $this->post(route('teacher.announcements.store'), ['assignment' => $math, ...$announcement])->assertForbidden();
        $this->post(route('teacher.announcements.store'), ['assignment' => $english, ...$announcement])
            ->assertRedirect(route('announcements.index'));
        $this->get(route('announcements.index'))->assertOk()->assertSee($announcement['title']);

        $colleague = User::factory()->create(['academy_id' => $academy->id]);
        $colleague->assignRole('Teacher');
        $colleague->assignedSubjects()->attach($subject, ['section_id' => $section->id]);
        $this->actingAs($colleague)->get(route('announcements.index'))->assertOk()->assertDontSee($announcement['title']);
        $this->actingAs($principal)->get(route('announcements.index'))->assertOk()->assertSee($announcement['title']);

        $this->post(route('hr.staff.rights.update', $teacher), [
            'allocations' => [$section->id => [$subject->id => ['assigned' => '1']]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertDontSee($attendance)->assertDontSee($publish);
        $this->post(route('teacher.attendance.store'), [
            'assignment' => $math, 'date' => $date, 'attendance' => [$student->id => 'Absent'],
        ])->assertForbidden();
        $this->post(route('teacher.announcements.store'), ['assignment' => $english, ...$announcement])->assertForbidden();
    }

    public function test_coordinator_roster_and_attendance_follow_separate_section_grants(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        [$class, $viewSection, $group] = $this->classroom($academy, 'Year 8');
        $markSection = Section::create(['academic_class_id' => $class->id, 'name' => 'Section B']);
        $viewerStudent = $this->student($academy, $class, $viewSection, $group, '201');
        $attendanceStudent = $this->student($academy, $class, $markSection, $group, '202');
        $coordinator = User::factory()->create(['academy_id' => $academy->id]);
        $coordinator->assignRole(Role::findOrCreate('Class Coordinator'));
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $rights = route('hr.staff.rights.update', $coordinator);
        $roster = route('coordinator.students.index');
        $attendance = route('coordinator.attendance.index');

        $this->actingAs($coordinator)->get(route('coordinator.class_dashboard'))->assertOk()
            ->assertDontSee($roster)->assertDontSee($attendance);
        $this->get($roster)->assertForbidden();
        $this->get($attendance)->assertForbidden();

        $this->actingAs($principal)->post($rights, ['sections' => [
            $viewSection->id => ['assigned' => '1', 'view_students' => '1'],
            $markSection->id => ['assigned' => '1', 'mark_attendance' => '1'],
        ]])->assertSessionHasNoErrors();
        $assignments = DB::table('section_user')->where('user_id', $coordinator->id)->pluck('id', 'section_id');
        $date = today()->toDateString();

        $this->actingAs($coordinator)->get(route('coordinator.class_dashboard'))->assertOk()
            ->assertSee('Quick actions')->assertSee($roster)->assertSee($attendance);
        $this->get($roster)->assertOk()->assertSee($viewerStudent->name)->assertDontSee($attendanceStudent->name);
        $this->get($attendance)->assertOk()->assertSee($attendanceStudent->name)->assertDontSee($viewerStudent->name);
        $this->get($roster.'?assignment='.$assignments[$markSection->id])->assertForbidden();
        $this->get($attendance.'?assignment='.$assignments[$viewSection->id])->assertForbidden();
        $this->post(route('coordinator.attendance.store'), [
            'assignment' => $assignments[$viewSection->id], 'date' => $date, 'attendance' => [$viewerStudent->id => 'Present'],
        ])->assertForbidden();
        $this->post(route('coordinator.attendance.store'), [
            'assignment' => $assignments[$markSection->id], 'date' => $date, 'attendance' => [$viewerStudent->id => 'Present'],
        ])->assertForbidden();

        foreach (['Present', 'Late'] as $status) {
            $this->post(route('coordinator.attendance.store'), [
                'assignment' => $assignments[$markSection->id], 'date' => $date, 'attendance' => [$attendanceStudent->id => $status],
            ])->assertRedirect(route('coordinator.attendance.index', ['assignment' => $assignments[$markSection->id], 'date' => $date]));
        }
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $attendanceStudent->id, 'section_id' => $markSection->id,
            'status' => 'Late', 'marked_by' => $coordinator->id,
        ]);

        $this->actingAs($principal)->post($rights)->assertSessionHasNoErrors();
        $this->actingAs($coordinator)->get(route('coordinator.class_dashboard'))->assertOk()
            ->assertDontSee($roster)->assertDontSee($attendance);
        $this->post(route('coordinator.attendance.store'), [
            'assignment' => $assignments[$markSection->id], 'date' => $date, 'attendance' => [$attendanceStudent->id => 'Absent'],
        ])->assertForbidden();
    }

    public function test_face_pilot_is_disabled_by_default_and_limited_to_assigned_coordinators(): void
    {
        $this->withoutVite();
        config(['attendance.face_pilot' => false]);
        $this->travelTo(now(config('app.report_timezone'))->setTime(9, 11));
        $academy = Academy::create(['name' => 'Face pilot test academy']);
        [$class, $section, $group] = $this->classroom($academy, 'Year 8');
        $class->update(['start_time' => '09:00:00', 'late_margin_minutes' => 10]);
        $student = $this->student($academy, $class, $section, $group, '300001');
        $other = Section::create(['academic_class_id' => $class->id, 'name' => 'Hidden section']);
        $outOfSection = $this->student($academy, $class, $other, $group, '300002');
        $coordinator = User::factory()->create(['academy_id' => $academy->id]);
        $coordinator->assignRole(Role::findOrCreate('Class Coordinator'));
        $coordinator->assignedSections()->attach($section->id, ['academic_class_id' => $class->id, 'can_mark_attendance' => true]);
        $coordinator->assignedSections()->attach($other->id, ['academic_class_id' => $class->id, 'can_mark_attendance' => false]);
        $assignments = DB::table('section_user')->where('user_id', $coordinator->id)->pluck('id', 'section_id');
        $face = route('coordinator.attendance.face', $assignments[$section->id]);
        $post = route('coordinator.attendance.face.store', $assignments[$section->id]);

        $this->get($face)->assertRedirect(route('login'));
        $this->actingAs($coordinator)->get($face)->assertNotFound();
        $this->postJson($post, ['student_id' => $student->id, 'confirmed' => '1'])->assertNotFound();
        config(['attendance.face_pilot' => true]);

        $name = \App\Support\FaceAttendanceAccess::PERMISSION;
        $roleOnly = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        Role::findByName('Class Coordinator')->givePermissionTo($roleOnly);
        $grantRoute = route('hr.staff.rights.face-attendance', $coordinator->id);
        $staffRights = route('hr.staff.rights', $coordinator->id);
        $accessPage = route('hr.face-attendance.index');
        $accessUpdate = route('hr.face-attendance.update', $coordinator->id);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $manager = User::factory()->create(['academy_id' => $academy->id]);
        $manager->assignRole(Role::findOrCreate('Vice Principal'));
        $manager->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('view staff'));
        $manager->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('manage permissions'));

        $this->get($face)->assertForbidden();
        $this->get(route('coordinator.attendance.index'))->assertOk()->assertDontSee('Open face check-in');
        $this->patchJson($grantRoute, ['face_attendance' => '1'])->assertForbidden();
        $this->actingAs($manager)->get($staffRights)->assertOk()->assertDontSee('Grant Face Attendance Access');
        $this->patchJson($grantRoute, ['face_attendance' => '1'])->assertForbidden();
        $this->actingAs($principal)->get($staffRights)->assertOk()->assertSee('Grant Face Attendance Access');
        $this->postJson(route('hr.staff.rights.update', $coordinator->id), ['permissions' => [$name]])
            ->assertUnprocessable()->assertJsonValidationErrors('permissions.0');
        $foreign = Academy::create(['name' => 'Different academy']);
        $foreignCoordinator = User::factory()->create(['academy_id' => $foreign->id]);
        $foreignCoordinator->assignRole(Role::findOrCreate('Class Coordinator'));
        $this->patchJson(route('hr.staff.rights.face-attendance', $foreignCoordinator->id), ['face_attendance' => '1'])->assertNotFound();

        $this->get(route('principal.dashboard'))->assertOk()
            ->assertSeeInOrder(['Quick actions', $accessPage, 'Face Attendance']);
        $this->get($accessPage)->assertOk()->assertSee($coordinator->name)->assertDontSee($foreignCoordinator->name)
            ->assertSee('Grant Face Attendance Access')->assertDontSee('Remove Face Attendance Access');
        $this->patchJson(route('hr.face-attendance.update', $foreignCoordinator->id), ['face_attendance' => '1'])->assertNotFound();
        $this->actingAs($manager)->get($accessPage)->assertForbidden();
        $this->get(route('vc.dashboard'))->assertOk()->assertDontSee($accessPage);
        $this->patchJson($accessUpdate, ['face_attendance' => '1'])->assertForbidden();
        $this->actingAs($principal)->patch($accessUpdate, ['face_attendance' => '1'])
            ->assertRedirect(route('hr.face-attendance.index', ['page' => 1]));
        $this->get($accessPage)->assertOk()->assertSee('Remove Face Attendance Access');
        $this->get($staffRights)->assertOk()->assertSee('Remove Face Attendance Access');
        $this->post(route('hr.staff.rights.update', $coordinator->id), [
            'sections' => [$section->id => ['assigned' => '1', 'mark_attendance' => '1']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull(\App\Support\FaceAttendanceAccess::directGrant($coordinator));

        $this->actingAs($coordinator)->get(route('coordinator.attendance.index'))->assertOk()->assertSee('Open face check-in');
        $this->get($face)->assertOk()->assertSee('Coordinator station')->assertSee($student->name)->assertDontSee($outOfSection->name)
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $this->get(route('coordinator.attendance.face', $assignments[$other->id]))->assertForbidden();
        $this->get(route('coordinator.attendance.face.model', [$assignments[$section->id], 'age_gender_model.bin']))->assertNotFound();
        $this->postJson($post, ['student_id' => $outOfSection->id, 'confirmed' => '1'])->assertForbidden();
        $this->postJson($post, ['student_id' => $student->id])->assertUnprocessable()->assertJsonValidationErrors('confirmed');

        $this->actingAs($principal)->get($face)->assertForbidden();
        $this->actingAs($coordinator)->postJson($post, ['student_id' => $student->id, 'confirmed' => '1'])
            ->assertOk()->assertJsonPath('message', "{$student->name} marked Late.");
        $this->postJson($post, ['student_id' => $student->id, 'confirmed' => '1'])->assertOk()
            ->assertJsonPath('message', "{$student->name} is already marked Late. Use the manual sheet to correct it.");
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'marked_by' => $coordinator->id, 'time_in' => '09:11:00']);

        $this->actingAs($principal)->patch($grantRoute, ['face_attendance' => '0'])->assertRedirect($staffRights);
        $this->get($accessPage)->assertOk()->assertSee('Grant Face Attendance Access')->assertDontSee('Remove Face Attendance Access');
        $this->assertNull(\App\Support\FaceAttendanceAccess::directGrant($coordinator));
        $this->actingAs($coordinator)->get($face)->assertForbidden();
        $this->get(route('coordinator.attendance.face.model', [$assignments[$section->id], 'tiny_face_detector_model.bin']))
            ->assertForbidden();
        $this->postJson($post, ['student_id' => $student->id, 'confirmed' => '1'])->assertForbidden();
        $this->get(route('coordinator.attendance.index'))->assertOk()->assertDontSee('Open face check-in');
    }

    public function test_exam_marks_proofreading_publishing_and_reception_reports_follow_role_and_section(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        [$class, $section, $group] = $this->classroom($academy, 'Year 8');
        $otherSection = Section::create(['academic_class_id' => $class->id, 'name' => 'Section B']);
        $subject = Subject::create(['academy_id' => $academy->id, 'name' => 'Mathematics']);
        $group->subjects()->attach($subject);
        $student = $this->student($academy, $class, $section, $group, '301');
        $absent = $this->student($academy, $class, $section, $group, '302');
        $other = $this->student($academy, $class, $otherSection, $group, '303');
        $this->mark($student, 'Present');
        $this->mark($absent, 'Absent');
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $coordinator = User::factory()->create(['academy_id' => $academy->id]);
        $coordinator->assignRole(Role::findOrCreate('Class Coordinator'));
        $reception = User::factory()->create(['academy_id' => $academy->id]);
        $reception->assignRole(Role::findOrCreate('Reception Coordinator'));
        $index = route('examinations.index');

        $this->actingAs($coordinator)->get(route('coordinator.class_dashboard'))->assertOk()->assertDontSee($index);
        $this->get($index)->assertForbidden();
        $this->actingAs($principal)->get(route('principal.dashboard'))->assertOk()->assertSee($index);
        $this->post(route('hr.staff.rights.update', $coordinator), ['sections' => [
            $section->id => ['assigned' => '1', 'manage_results' => '1'],
        ]])->assertSessionHasNoErrors();

        $this->actingAs($coordinator)->get(route('coordinator.class_dashboard'))->assertOk()->assertSee($index);
        $examData = ['name' => 'Midterm', 'exam_date' => today()->toDateString()];
        $this->post(route('examinations.store'), [...$examData, 'section_id' => $otherSection->id])->assertForbidden();
        $this->post(route('examinations.store'), [...$examData, 'section_id' => $section->id])->assertRedirect();
        $exam = DB::table('examinations')->sole()->id;
        $show = route('examinations.show', $exam);
        $print = route('examinations.print', $exam);
        $publish = route('examinations.publish', $exam);
        $this->post(route('examinations.papers.store', $exam), ['subject_id' => $subject->id, 'max_marks' => 50])->assertRedirect($show);
        $paper = DB::table('examination_papers')->sole()->id;
        $marks = route('examinations.marks.update', [$exam, $paper]);
        $this->get($show)->assertOk()->assertSee('Mathematics')->assertSee($student->name)->assertDontSee($other->name);
        $this->from($print)->post($publish)->assertRedirect($print)->assertSessionHasErrors('results');
        $this->from($show)->put($marks, ['marks' => [$student->id => '51']])->assertSessionHasErrors('marks');
        $this->put($marks, ['marks' => [$other->id => '40']])->assertForbidden();
        $this->put($marks, ['marks' => [$student->id => '42.50', $absent->id => 'A']])->assertRedirect($show);
        $this->get($print)->assertOk()->assertSee('Draft for proofreading')->assertSee('85.00%')->assertSee('Absent');

        $this->actingAs($reception)->get(route('coordinator.reception_dashboard'))->assertOk()->assertSee($index);
        $this->get($index)->assertOk()->assertDontSee('Midterm');
        $this->get($print)->assertNotFound();
        $this->post($publish)->assertForbidden();
        $this->actingAs($coordinator)->post($publish)->assertRedirect($show);
        $this->put($marks, ['marks' => [$student->id => '40']])->assertStatus(409)->assertSee('This action is unavailable');

        $this->actingAs($reception)->get($show)->assertOk()->assertSee('Midterm')->assertDontSee('Save Marks');
        $this->get($print)->assertOk()->assertSee('Published Result Sheet')->assertSee('85.00%')->assertDontSee('Publish Results');
        $this->get(route('attendance.report', ['section' => $section->id]))->assertOk()
            ->assertSee($student->name)->assertSee($absent->name)->assertDontSee($other->name);
        $this->get(route('attendance.report', ['section' => $section->id, 'filter' => 'absent']))->assertOk()
            ->assertSee('erp-module-page')->assertSee($absent->name)->assertDontSee($student->name);
        $this->get(route('attendance.report', ['section' => $section->id, 'filter' => 'absent', 'print' => 1]))->assertOk()
            ->assertSee('A4 landscape')->assertSee($absent->name)->assertDontSee($student->name)->assertDontSee('erp-module-page');
        $this->get(route('attendance.report', ['section' => $section->id, 'print' => 1, 'pdf' => 1]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post(route('attendance.store'))->assertForbidden();
    }

    public function test_monthly_award_lists_process_across_sections_and_feed_reports(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $logo = UploadedFile::fake()->image('award-logo.png', 80, 120)->store('academy_logos', 'public');
        $letterhead = UploadedFile::fake()->image('award-letterhead.png')->store('academy_letterheads', 'public');
        $academy = Academy::create(['name' => 'North Academy', 'logo' => $logo, 'letterhead' => $letterhead]);
        [$class, $section, $group] = $this->classroom($academy, 'Year 8');
        $otherSection = Section::create(['academic_class_id' => $class->id, 'name' => 'Section B']);
        $subject = Subject::create(['academy_id' => $academy->id, 'name' => 'Mathematics']);
        $group->subjects()->attach($subject);
        $student = $this->student($academy, $class, $section, $group, '301');
        $excluded = $this->student($academy, $class, $section, $group, '302');
        $absent = $this->student($academy, $class, $otherSection, $group, '303');
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $this->actingAs($principal);

        $period = ['month' => 10, 'year' => 2026];
        $award = [...$period, 'section_id' => $section->id, 'subject_id' => $subject->id,
            'name' => 'T1', 'max_marks' => 50];
        $this->get(route('examinations.awards.create', [...$award, 'preview' => 1]))
            ->assertOk()->assertSee($student->name)->assertSee('Load students')->assertSee('Save Award List')
            ->assertDontSee($absent->name)->assertDontSee('Test type');
        $blank = [...$award, 'max_marks' => null, 'preview' => 1, 'blank' => 1];
        $this->travelTo(CarbonImmutable::parse('2026-12-15 00:15', 'Asia/Karachi'), function () use ($blank, $student, $absent, $logo, $letterhead) {
            $this->get(route('examinations.awards.create', $blank))
                ->assertOk()->assertViewIs('examinations.blank-award-print')->assertSee('A4 portrait')->assertSee('Signature')
                ->assertSee('Mathematics')->assertSee('15-Dec-2026')->assertSee(asset('storage/'.$logo))
                ->assertDontSee(asset('storage/'.$letterhead))->assertSee($student->name)->assertDontSee($absent->name);
            $this->get(route('examinations.awards.create', [...$blank, 'pdf' => 1]))
                ->assertOk()->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'inline; filename="award-list-mathematics.pdf"');
        });
        $this->assertDatabaseCount('examinations', 0);
        $this->post(route('examinations.awards.store'), [...$award, 'marks' => [$student->id => 60]])
            ->assertSessionHasErrors('marks');
        $this->assertDatabaseCount('examinations', 0);
        $this->post(route('examinations.awards.store'), [...$award, 'award_rows' => json_encode([
            'marks' => [$student->id => '40', $excluded->id => null], 'excluded' => [$excluded->id => '1'],
        ], JSON_THROW_ON_ERROR)])->assertSessionHasNoErrors();
        $this->post(route('examinations.awards.store'), [...$award, 'section_id' => $otherSection->id,
            'marks' => [$absent->id => null]])->assertSessionHasNoErrors();
        $this->post(route('examinations.awards.store'), [...$award, 'month' => 11,
            'marks' => [$student->id => 45]])->assertSessionHasNoErrors();
        $manageUrl = route('examinations.index', [...$period, 'section_id' => $section->id]);
        $draftLists = $this->get($manageUrl)->assertOk()->assertSee('Mathematics')
            ->assertViewHas('lists', fn ($lists) => $lists->total() === 1)
            ->assertSeeText('Edit')->assertSeeText('Delete')
            ->assertDontSeeText('Blank Sheet')->assertDontSeeText('Proofread Sheet');
        $draft = $draftLists->viewData('lists')->first();
        $this->assertSame($principal->name, $draft->author);
        $editUrl = route('examinations.awards.create', ['exam' => $draft->examination_id, 'paper' => $draft->id]);
        $draftLists->assertSee($editUrl)->assertSee(route('examinations.awards.destroy', [$draft->examination_id, $draft->id]));
        $this->get($editUrl)->assertOk()->assertSeeText('Edit Award List')->assertSeeText('Save marks');

        $process = route('examinations.process.store');
        $batch = [...$period, 'class_id' => $class->id];
        $this->get(route('examinations.process'))->assertOk()->assertSee('Year 8')->assertDontSee('Select section');
        $this->post($process, $batch)->assertSessionHasErrors('results');
        $this->assertSame(0, DB::table('examinations')->whereNotNull('published_at')->count());
        $paper = DB::table('examination_papers')->join('examinations', 'examinations.id', '=', 'examination_id')
            ->where('section_id', $otherSection->id)->sole(['examination_papers.id', 'examination_id']);
        $this->put(route('examinations.marks.update', [$paper->examination_id, $paper->id]), ['marks' => [$absent->id => '-1']])
            ->assertSessionHasNoErrors();
        $this->post($process, $batch)->assertSessionHas('success', '2 award list(s) processed.');
        $this->post($process, $batch)->assertSessionHas('success', 'All matching award lists were already processed.');
        $this->assertSame(2, DB::table('examinations')->whereNotNull('published_at')->count());
        $this->get($manageUrl)->assertOk()->assertSeeText('Processed')->assertSee($editUrl)->assertSeeText('Delete');
        $awardUpdate = route('examinations.awards.update', [$draft->examination_id, $draft->id]);
        $this->get($editUrl)->assertOk()->assertSee($awardUpdate)->assertSeeText('Save marks');
        $this->from($editUrl)->put($awardUpdate, ['marks' => [$student->id => null]])->assertSessionHasErrors('marks');
        $this->put($awardUpdate, ['marks' => [$absent->id => '45']])->assertForbidden();
        $editor = User::factory()->create(['academy_id' => $academy->id]);
        $editor->assignRole(Role::findOrCreate('Principal'));
        $this->actingAs($editor)->put($awardUpdate, ['marks' => [$student->id => '45']])->assertRedirect($editUrl);
        $this->get(route('examinations.cards', [...$period, 'section_id' => $section->id]))->assertOk()->assertSee('90.00%');
        $this->assertDatabaseHas('examination_papers', ['id' => $draft->id, 'added_by' => $principal->id]);
        $this->put($awardUpdate, ['marks' => [$student->id => '40']])->assertSessionHasNoErrors();

        DB::table('examination_papers')->where('id', $paper->id)->update(['added_by' => null]);
        $legacyUrl = route('examinations.index', [...$period, 'section_id' => $otherSection->id]);
        $this->get($legacyUrl)->assertOk()->assertSeeText('Unknown');
        $this->put(route('examinations.awards.update', [$paper->examination_id, $paper->id]), ['marks' => [$absent->id => '-1']])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('examination_papers', ['id' => $paper->id, 'added_by' => $editor->id]);
        $this->get($legacyUrl)->assertOk()->assertSeeText($editor->name)->assertDontSeeText('Unknown');
        $this->actingAs($principal);
        $this->followingRedirects()->get(route('examinations.awards.create', [...$award, 'preview' => 1, 'blank' => 1, 'max_marks' => null]))
            ->assertOk()->assertSee('Award List + Attendance Sheet')->assertSee($student->name)
            ->assertDontSee('<td>40</td></tr>', false);

        $filters = [...$period, 'section_id' => $section->id];
        $this->get(route('examinations.cards', $filters))->assertOk()->assertSee('80.00%')->assertDontSee($excluded->name);
        $this->post(route('examinations.cards.print'), [...$filters, 'students' => [$student->id]])
            ->assertOk()->assertSee('Mathematics')->assertDontSee($excluded->name);
        $this->post(route('examinations.cards.print', ['pdf' => 1]), [...$filters, 'students' => [$student->id]])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('examinations.sheet', [...$filters, 'print' => 1, 'test_choices' => ['T1']]))
            ->assertOk()->assertViewIs('examinations.class-sheet-print')->assertSee('legal landscape')
            ->assertSee('Mathematics (80.00%)')->assertSee('T1 (50)')->assertSee('Present')->assertSee('40/50');
        $this->get(route('examinations.sheet', [...$filters, 'section_id' => $otherSection->id, 'print' => 1]))
            ->assertOk()->assertSee('Mathematics (0.00%)')->assertSee('class="absent-mark">A</td>', false);
        $this->get(route('examinations.sms', $filters))->assertOk()->assertSee('SMS sending requires');
        $this->post(route('examinations.sms.send'), [...$filters, 'students' => [$student->id]])->assertSessionHasErrors('sms');

        config(['services.result_sms' => ['url' => 'https://gateway.example/send', 'token' => 'test-token']]);
        Http::fake(['gateway.example/*' => Http::response([], 202)]);
        $this->post(route('examinations.sms.send'), [...$filters, 'students' => [$student->id], 'include_link' => 1])
            ->assertSessionHas('success', '1 message(s) accepted by the SMS gateway.');
        [$message] = Http::recorded()->sole();
        $this->assertSame($student->mobile, $message['to']);
        $link = str($message['message'])->afterLast(' ')->toString();
        $this->delete(route('examinations.awards.destroy', [$paper->examination_id, $paper->id]))
            ->assertRedirect(route('examinations.index'))->assertSessionHas('success', 'Award list deleted.');
        $this->assertDatabaseMissing('examination_papers', ['id' => $paper->id]);
        $this->assertDatabaseMissing('examination_marks', ['examination_paper_id' => $paper->id]);
        $this->assertDatabaseMissing('examinations', ['id' => $paper->examination_id]);
        auth()->logout();
        $this->get($link)->assertOk()->assertSee($student->name)->assertDontSee($excluded->name);
        $this->get($link.'x')->assertForbidden();
    }

    public function test_new_subject_award_list_can_use_a_processed_test_name(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        [$class, $section, $group] = $this->classroom($academy, '9th');
        $english = Subject::create(['academy_id' => $academy->id, 'name' => 'English']);
        $computer = Subject::create(['academy_id' => $academy->id, 'name' => 'Computer']);
        $group->subjects()->attach([$english->id, $computer->id]);
        $student = $this->student($academy, $class, $section, $group, '301');
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $this->actingAs($principal);

        $period = ['month' => 10, 'year' => 2026];
        $award = [...$period, 'section_id' => $section->id, 'name' => 'T1', 'max_marks' => 25,
            'marks' => [$student->id => '20']];
        $store = route('examinations.awards.store');
        $process = route('examinations.process.store');
        $batch = [...$period, 'class_id' => $class->id];
        $cards = route('examinations.cards', [...$period, 'section_id' => $section->id]);

        $this->post($store, [...$award, 'subject_id' => $english->id])->assertSessionHasNoErrors();
        $this->post($process, $batch)->assertSessionHas('success', '1 award list(s) processed.');
        $published = DB::table('examinations')->sole();

        $this->post($store, [...$award, 'subject_id' => $computer->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('examinations', ['id' => $published->id, 'published_at' => $published->published_at]);
        $this->get($cards)->assertOk()->assertViewHas('results', fn ($results) =>
            $results[$student->id]['entries']->pluck('subject_name')->all() === ['English']);
        $this->post($store, [...$award, 'subject_id' => $english->id])->assertSessionHasErrors('subject_id');
        $this->post($store, [...$award, 'subject_id' => $computer->id])->assertSessionHasErrors('subject_id');
        $this->assertDatabaseCount('examination_papers', 2);

        $this->post($process, $batch)->assertSessionHas('success', '1 award list(s) processed.');
        $this->get($cards)->assertOk()->assertViewHas('results', fn ($results) =>
            $results[$student->id]['entries']->pluck('subject_name')->sort()->values()->all() === ['Computer', 'English']);
    }

    public function test_print_previews_render_a_thousand_students_without_truncating_the_selection(): void
    {
        $this->withoutVite();
        $academy = Academy::create(['name' => 'North Academy']);
        [$class, $section, $group] = $this->classroom($academy, 'Year 8');
        $subject = Subject::create(['academy_id' => $academy->id, 'name' => 'Mathematics']);
        $group->subjects()->attach($subject);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $principal->givePermissionTo(Permission::findOrCreate('view students'), Permission::findOrCreate('view inquiries'));
        $this->actingAs($principal);

        foreach (array_chunk(range(1, 1000), 100) as $batch) {
            Student::insert(array_map(fn ($number) => [
                'academy_id' => $academy->id, 'academic_class_id' => $class->id, 'section_id' => $section->id,
                'subject_group_id' => $group->id, 'roll_number' => (string) (100000 + $number), 'name' => "Roster student {$number}",
                'father_name' => 'Parent', 'dob' => '2012-03-15', 'gender' => 'Male', 'mobile' => '123',
                'admission_date' => '2026-01-01', 'attendance_start_date' => '2026-01-01',
            ], $batch));
        }
        $ids = Student::where('academy_id', $academy->id)->orderBy('id')->pluck('id')->all();
        $exam = DB::table('examinations')->insertGetId(['name' => 'T1', 'section_id' => $section->id,
            'exam_date' => '2026-10-01', 'published_at' => now()]);
        $paper = DB::table('examination_papers')->insertGetId(['examination_id' => $exam,
            'subject_id' => $subject->id, 'max_marks' => 50]);
        foreach (array_chunk($ids, 100) as $batch) {
            DB::table('examination_marks')->insert(array_map(fn ($id) => [
                'examination_paper_id' => $paper, 'student_id' => $id, 'marks' => 40,
            ], $batch));
        }
        $filters = ['section_id' => $section->id, 'month' => 10, 'year' => 2026];
        DB::enableQueryLog();
        $this->post(route('examinations.cards.print'), [...$filters, 'selection' => implode(',', $ids)])
            ->assertOk()->assertSee('Print Preview')->assertSee('Print / Save PDF')->assertSee('Roster student 1000')
            ->assertViewHas('results', fn ($results) => $results->count() === 1000);
        $this->assertLessThan(20, count(DB::getQueryLog()));
        DB::disableQueryLog();
        $this->post(route('examinations.cards.print'), [...$filters, 'print_all' => 1])
            ->assertOk()->assertViewHas('results', fn ($results) => $results->count() === 1000);
        $this->get(route('examinations.sheet', [...$filters, 'print' => 1]))
            ->assertOk()->assertSee('Print Preview')->assertSee('Roster student 1000');
        $pdf = $this->get(route('examinations.sheet', [...$filters, 'print' => 1, 'pdf' => 1]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="class-result-sheet.pdf"')->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1, preg_match_all('~/Type /Page\b~', $pdf));
        $this->get(route('examinations.awards.create', ['exam' => $exam, 'paper' => $paper, 'print' => 1]))
            ->assertOk()->assertSee('Print Preview')->assertSee('Roster student 1000');
        $this->get(route('examinations.awards.create', ['exam' => $exam, 'paper' => $paper, 'blank' => 1]))
            ->assertOk()->assertViewIs('examinations.blank-award-print')->assertSee('Page 18 of 18')
            ->assertSee('Roster student 1000')->assertSee('101000')->assertDontSee('<td>40</td></tr>', false);
        $blankPdf = $this->get(route('examinations.awards.create', ['exam' => $exam, 'paper' => $paper, 'blank' => 1, 'pdf' => 1]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertSame(18, preg_match_all('~/Type /Page\b~', $blankPdf));
        $this->post(route('students.print.selected'), ['ids' => implode(',', $ids)])
            ->assertOk()->assertSee('Print Preview')->assertViewHas('students', fn ($students) => $students->count() === 1000);
        $this->get(route('students.print', ['class_id' => $class->id]))
            ->assertOk()->assertViewHas('students', fn ($students) => $students->count() === 1000);

        $inquiry = AdmissionInquiry::create(['academy_id' => $academy->id, 'name' => 'Local inquiry', 'phone' => '123']);
        $otherAcademy = Academy::create(['name' => 'South Academy']);
        $foreign = AdmissionInquiry::create(['academy_id' => $otherAcademy->id, 'name' => 'Foreign inquiry', 'phone' => '123']);
        $this->get(route('inquiries.index'))->assertOk()->assertSee('Preview Selected for Print');
        $this->post(route('inquiries.print'), ['ids' => "{$inquiry->id},{$foreign->id}"])
            ->assertOk()->assertSee('Print Preview')->assertSee('Local inquiry')->assertDontSee('Foreign inquiry');
    }

    public function test_result_cards_include_session_history_and_generate_a_large_pdf_batch(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $logo = UploadedFile::fake()->image('logo.png')->store('academy_logos', 'public');
        $academy = Academy::create(['name' => 'North Academy', 'address' => 'Main Road', 'logo' => $logo]);
        [$class, $section, $group] = $this->classroom($academy, '9th');
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $this->actingAs($principal);

        $subjects = collect(['Chemistry', 'Computer', 'English', 'Ethics', 'Mathematics', 'Physics', 'Quran', 'Urdu'])
            ->map(fn ($name) => Subject::create(['academy_id' => $academy->id, 'name' => $name]));
        $group->subjects()->attach($subjects->pluck('id')->all());
        for ($i = 1; $i <= 120; $i++) {
            $student = $this->student($academy, $class, $section, $group, (string) (190000 + $i));
            $photo = imagecreatetruecolor(160, 220);
            imagefill($photo, 0, 0, imagecolorallocate($photo, $i, 100, 130));
            ob_start();
            imagejpeg($photo);
            $path = "student_photos/photo{$i}.jpg";
            Storage::disk('local')->put($path, ob_get_clean());
            $student->update(['name' => "Batch Student $i", 'photo' => $path]);
        }
        $ids = Student::where('academy_id', $academy->id)->orderBy('id')->pluck('id');
        foreach (range(4, 11) as $month) {
            foreach ($month === 11 ? ['T1', 'T2', 'T3'] : ['T1'] as $test) {
                $exam = DB::table('examinations')->insertGetId([
                    'name' => $test, 'section_id' => $section->id,
                    'exam_date' => sprintf('2026-%02d-01', $month), 'published_at' => now(),
                ]);
                foreach ($subjects as $subject) {
                    $paper = DB::table('examination_papers')->insertGetId([
                        'examination_id' => $exam, 'subject_id' => $subject->id, 'max_marks' => 25,
                    ]);
                    DB::table('examination_marks')->insert($ids->map(fn ($id) => [
                        'examination_paper_id' => $paper, 'student_id' => $id, 'marks' => 20,
                    ])->all());
                }
            }
        }
        foreach (['2026-11-02' => 'Present', '2026-11-03' => 'Late', '2026-11-04' => 'Absent'] as $date => $status) {
            DB::table('attendances')->insert([
                'academy_id' => $academy->id, 'academic_class_id' => $class->id, 'section_id' => $section->id,
                'student_id' => $ids->first(), 'date' => $date, 'status' => $status,
            ]);
        }

        $filters = ['section_id' => $section->id, 'month' => 11, 'year' => 2026];
        $preview = $this->post(route('examinations.cards.print'), [...$filters, 'students' => [$ids->first()], 'tests' => 'T2'])
            ->assertOk()->assertSeeText('Batch Student 1')->assertDontSeeText('Batch Student 2')
            ->assertSeeText('25 / 20 / 80% / B+')->assertSeeText('75 / 60 / B+')
            ->assertSeeText('Apr-26')->assertSeeText('Nov-26')->assertSeeText('Remarks')
            ->assertSee('<dt>Active days</dt><dd>3</dd>', false)->assertSee('<dt>Attendance</dt><dd>2</dd>', false)
            ->assertSee('data:image/jpeg;base64,');
        preg_match('~data:image/jpeg;base64,([A-Za-z0-9+/=]+)~', $preview->getContent(), $matches);
        $portrait = imagecreatefromstring(base64_decode($matches[1]));
        $this->assertGreaterThan(245, imagecolorsforindex($portrait, imagecolorat($portrait, 0, 0))['red']);
        $this->assertLessThan(40, imagecolorsforindex($portrait, imagecolorat($portrait, 50, 50))['red']);

        DB::enableQueryLog();
        $pdf = $this->post(route('examinations.cards.print', ['pdf' => 1]), [...$filters, 'print_all' => 1])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="result-cards.pdf"')->getContent();
        $this->assertLessThan(20, count(DB::getQueryLog()));
        DB::disableQueryLog();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(120, preg_match_all('~/Type /Page\b~', $pdf));
    }

    private function classroom(Academy $academy, string $name): array
    {
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => $name]);
        $section = Section::create(['academic_class_id' => $class->id, 'name' => 'Section A']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);

        return [$class, $section, $group];
    }

    private function student(Academy $academy, AcademicClass $class, Section $section, SubjectGroup $group, string $roll): Student
    {
        return Student::create([
            'academy_id' => $academy->id, 'academic_class_id' => $class->id,
            'section_id' => $section->id, 'subject_group_id' => $group->id, 'roll_number' => $roll,
            'name' => 'Student '.$roll, 'father_name' => 'Parent', 'dob' => '2012-03-15',
            'gender' => 'Male', 'mobile' => '123', 'admission_date' => today(), 'attendance_start_date' => today(),
        ]);
    }

    private function mark(Student $student, string $status): void
    {
        Attendance::create([
            'academy_id' => $student->academy_id, 'academic_class_id' => $student->academic_class_id,
            'section_id' => $student->section_id, 'student_id' => $student->id, 'date' => today(), 'status' => $status,
        ]);
    }

    private function metric(array $metrics, string $label): ?int
    {
        return array_column($metrics, 1, 0)[$label] ?? null;
    }
}
