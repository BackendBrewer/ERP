<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Academy;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\SubjectGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PortalHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_optional_and_inactive_staff_lose_portal_access(): void
    {
        config(['auth.self_registration' => false]);
        $this->get(route('register'))->assertNotFound();
        $this->post(route('register.store'))->assertNotFound();
        $staff = User::factory()->create(['is_active' => false]);
        $this->post(route('login.attempt'), ['email' => $staff->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($staff)->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_read_only_users_cannot_modify_students_and_photos_require_academy_access(): void
    {
        Storage::fake('local');
        $academy = Academy::create(['name' => 'North Academy']);
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Year 8']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);
        $student = Student::create($this->student($academy, $class, $group, 101));
        $student->update(['photo' => UploadedFile::fake()->image('student.png')->store('student_photos', 'local')]);
        $reader = User::factory()->create(['academy_id' => $academy->id]);
        $reader->givePermissionTo(Permission::findOrCreate('view students'));

        $this->get(route('photos.students', $student))->assertRedirect(route('login'));
        $this->actingAs($reader)->get(route('photos.students', $student))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('students.bulkActions'), ['action' => 'struck_off', 'student_ids' => [$student->id]])->assertForbidden();
        $this->patch(route('students.update', $student), ['name' => 'Updated'])->assertForbidden();
        $this->delete(route('students.forceDestroy', $student))->assertForbidden();
        $this->getJson(route('students.liveSearch'))->assertJsonCount(1)->assertJsonPath('0.id', $student->id);

        $other = User::factory()->create(['academy_id' => Academy::create(['name' => 'South Academy'])->id]);
        $other->givePermissionTo(Permission::findOrCreate('view students'));
        $this->flushSession()->actingAs($other)->get(route('photos.students', $student))->assertNotFound();
        $this->getJson(route('students.liveSearch'))->assertExactJson([]);
    }

    public function test_student_status_lists_are_separate_from_the_active_live_search_roster(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $academy = Academy::create(['name' => 'North Academy', 'address' => 'North Road', 'contact' => '555-0100',
            'logo' => UploadedFile::fake()->image('logo.png')->store('academy_logos', 'public')]);
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => '9th']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        Student::insert(array_map(fn ($roll) => $this->student($academy, $class, $group, $roll), range(1, 31)));
        $active = Student::create([...$this->student($academy, $class, $group, 32), 'name' => 'Ali Enrolled',
            'father_name' => 'Zubair Parent', 'legacy_roll_number' => 'OLD32', 'mobile' => '03003200', 'cnic_bform' => '12345-7654321-0']);
        $passOut = Student::create([...$this->student($academy, $class, $group, 33), 'name' => 'Amina Graduate', 'status' => 'Pass out']);
        $struckOff = Student::create([...$this->student($academy, $class, $group, 34), 'name' => 'Bilal Withdrawn', 'status' => 'Struck off',
            'photo' => UploadedFile::fake()->image('student.png')->store('student_photos', 'local')]);

        $this->actingAs($principal)->get(route('admission.create'))->assertOk()
            ->assertSee(route('students.passOut'))->assertSee(route('students.struckOff'))
            ->assertDontSee('href="'.route('students.passOut').'" class="portal-action', false)
            ->assertDontSee('href="'.route('students.struckOff').'" class="portal-action', false);
        $this->get(route('students.passOut'))->assertOk()->assertSee('Pass Out Students')
            ->assertSee($passOut->name)->assertDontSee($struckOff->name);
        $this->get(route('students.struckOff', ['status' => 'Active']))->assertOk()->assertSee('Struck Off Students')
            ->assertSee($struckOff->name)->assertDontSee($passOut->name);
        $this->get(route('students.find'))->assertOk()->assertSee('Load more students')->assertSee($active->name)
            ->assertDontSee($passOut->name)->assertDontSee($struckOff->name)->assertDontSee($active->cnic_bform);
        $this->getJson(route('students.liveSearch'))->assertOk()->assertJsonCount(30)
            ->assertHeader('X-Next-Page', '2')->assertJsonPath('0.id', $active->id);
        $this->getJson(route('students.liveSearch', ['page' => 2]))->assertOk()->assertJsonCount(2)
            ->assertHeader('X-Next-Page', '');
        $this->getJson(route('students.liveSearch', ['query' => 'a']))->assertOk()->assertJsonPath('0.id', $active->id);
        foreach (['amina', 'bilal'] as $term) {
            $this->getJson(route('students.liveSearch', ['query' => $term]))->assertExactJson([]);
        }
        foreach (['zubair', 'OLD32', '030032', $active->cnic_bform] as $term) {
            $this->getJson(route('students.liveSearch', ['query' => $term]))->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $active->id);
        }

        $this->patch(route('students.update', $struckOff), ['struck_off_reason' => 'Transfer requested by family.'])
            ->assertRedirect(route('students.struckOff'));
        $this->get(route('students.struckOff'))->assertOk()->assertSee('Transfer requested by family.');
        $this->get(route('students.struckOff.print'))->assertOk()->assertSee('Transfer requested by family.')
            ->assertSee(route('photos.students', $struckOff))->assertSee('North Road')->assertSee('555-0100')->assertDontSee($passOut->name);
        $this->post(route('students.struckOff.print', ['pdf' => 1]), ['ids' => "{$struckOff->id},{$passOut->id}"])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'inline; filename="struck-off-students.pdf"');
        $this->get(route('students.passOut.print'))->assertOk()->assertSee($passOut->name)->assertDontSee('Transfer requested by family.');
        $this->post(route('students.bulkActions'), ['action' => 'struck_off', 'student_ids' => [$active->id], 'struck_off_reason' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('Struck off', $active->fresh()->status);
        $this->assertNull($active->fresh()->struck_off_reason);
        $this->post(route('students.updateStatus', $struckOff), ['status' => 'Active'])->assertSessionHasNoErrors();
        $this->assertNull($struckOff->fresh()->struck_off_reason);
    }

    public function test_permanent_student_deletion_removes_only_the_selected_students_records(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $academy = Academy::create(['name' => 'North Academy']);
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => '9th']);
        $section = $class->sections()->create(['name' => 'A']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);
        $subject = \App\Models\Subject::create(['academy_id' => $academy->id, 'name' => 'English']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $other = User::factory()->create(['academy_id' => Academy::create(['name' => 'South Academy'])->id]);
        $other->assignRole(Role::findOrCreate('Principal'));
        $photo = UploadedFile::fake()->image('student.png')->store('student_photos', 'local');
        $student = Student::create([...$this->student($academy, $class, $group, 41), 'section_id' => $section->id,
            'status' => 'Struck off', 'photo' => $photo]);
        $classmate = Student::create([...$this->student($academy, $class, $group, 42), 'section_id' => $section->id]);
        $exam = DB::table('examinations')->insertGetId(['section_id' => $section->id, 'name' => 'T1', 'exam_date' => today(), 'published_at' => now()]);
        $paper = DB::table('examination_papers')->insertGetId(['examination_id' => $exam, 'subject_id' => $subject->id, 'max_marks' => 25]);
        foreach ([$student, $classmate] as $record) {
            DB::table('examination_marks')->insert(['examination_paper_id' => $paper, 'student_id' => $record->id, 'marks' => 20]);
        }
        Attendance::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'section_id' => $section->id,
            'student_id' => $student->id, 'date' => today(), 'status' => 'Present']);
        \App\Models\Leave::create(['academy_id' => $academy->id, 'leaveable_type' => Student::class, 'leaveable_id' => $student->id,
            'start_date' => today(), 'end_date' => today(), 'type' => 'Casual']);

        $delete = route('students.forceDestroy', $student);
        $this->actingAs($other)->delete($delete)->assertNotFound();
        $this->flushSession()->actingAs($principal)->get(route('students.edit', $student))->assertOk()
            ->assertSee($delete)->assertSee('Permanently Delete Student');
        $this->delete($delete)->assertRedirect(route('students.struckOff'))->assertSessionHas('success', 'Student permanently deleted.');
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('attendances', ['student_id' => $student->id]);
        $this->assertDatabaseMissing('leaves', ['leaveable_type' => Student::class, 'leaveable_id' => $student->id]);
        $this->assertDatabaseMissing('examination_marks', ['student_id' => $student->id]);
        $this->assertDatabaseHas('examination_marks', ['student_id' => $classmate->id, 'examination_paper_id' => $paper]);
        Storage::disk('local')->assertMissing($photo);
    }

    public function test_existing_photo_files_move_out_of_public_storage(): void
    {
        $public = Storage::fake('public');
        $private = Storage::fake('local');
        $path = UploadedFile::fake()->image('staff.png')->store('staff_photos', 'public');
        $checksum = $public->checksum($path);

        $this->artisan('erp:protect-photos')->assertSuccessful();
        $this->artisan('erp:protect-photos')->assertSuccessful();
        $public->assertMissing($path);
        $private->assertExists($path);
        $this->assertSame($checksum, $private->checksum($path));
    }

    public function test_manual_attendance_validates_the_roster_and_writes_a_batch(): void
    {
        $academy = Academy::create(['name' => 'North Academy']);
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Year 8']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);
        Student::insert(array_map(fn ($roll) => $this->student($academy, $class, $group, $roll), range(1, 60)));
        $students = Student::pluck('id');
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $otherAcademy = Academy::create(['name' => 'South Academy']);
        $otherClass = AcademicClass::create(['academy_id' => $otherAcademy->id, 'name' => 'Year 8']);
        $otherGroup = SubjectGroup::create(['academy_id' => $otherAcademy->id, 'academic_class_id' => $otherClass->id, 'name' => 'Science']);
        $foreign = Student::create($this->student($otherAcademy, $otherClass, $otherGroup, 61));
        $date = today()->toDateString();
        $payload = ['class_id' => $class->id, 'date' => $date];
        $this->actingAs($principal)->post(route('attendance.store'), [
            ...$payload, 'attendance' => [$students->first() => 'Present', $foreign->id => 'Absent'],
        ])->assertForbidden();
        $this->assertDatabaseCount('attendances', 0);

        Attendance::insert(['academy_id' => $academy->id, 'student_id' => $students->first(),
            'academic_class_id' => $class->id, 'date' => "$date 00:00:00", 'status' => 'Late']);
        DB::enableQueryLog();
        $this->post(route('attendance.store'), [
            ...$payload, 'attendance' => array_fill_keys($students->all(), 'Present'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $writes = collect(DB::getQueryLog())->filter(fn ($entry) => str_starts_with($entry['query'], 'insert into "attendances"'));
        DB::disableQueryLog();
        $this->assertCount(1, $writes);
        $this->assertDatabaseCount('attendances', 60);
        $this->assertDatabaseHas('attendances', ['student_id' => $students->first(), 'status' => 'Present']);
    }

    public function test_attendance_sms_updates_only_records_accepted_by_the_gateway(): void
    {
        $academy = Academy::create(['name' => 'North Academy']);
        $class = AcademicClass::create(['academy_id' => $academy->id, 'name' => 'Year 8']);
        $group = SubjectGroup::create(['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'name' => 'Science']);
        $principal = User::factory()->create(['academy_id' => $academy->id]);
        $principal->assignRole(Role::findOrCreate('Principal'));
        $records = collect([101, 102])->map(function ($roll) use ($academy, $class, $group) {
            $student = Student::create([...$this->student($academy, $class, $group, $roll), 'mobile' => (string) $roll]);

            return Attendance::create(['academy_id' => $academy->id, 'student_id' => $student->id,
                'academic_class_id' => $class->id, 'date' => today()->toDateString(), 'status' => 'Absent']);
        });
        $ids = ['attendance_ids' => $records->pluck('id')->all()];
        $this->actingAs($principal)->post(route('attendance.sendSms'), $ids)->assertSessionHasErrors('sms');
        $this->assertSame(0, Attendance::where('sms_sent', true)->count());

        config(['services.attendance_sms' => ['url' => 'https://sms.example.test/send', 'token' => 'test-token']]);
        Http::preventStrayRequests();
        Http::fake(['https://sms.example.test/send' => fn ($request) => Http::response([], $request['to'] === '101' ? 202 : 503)]);
        $this->post(route('attendance.sendSms'), $ids)->assertSessionHasErrors('sms');
        Http::assertSentCount(2);
        $this->assertSame([$records->first()->id], Attendance::where('sms_sent', true)->pluck('id')->all());
    }

    private function student(Academy $academy, AcademicClass $class, SubjectGroup $group, int $roll): array
    {
        return ['academy_id' => $academy->id, 'academic_class_id' => $class->id, 'subject_group_id' => $group->id,
            'roll_number' => str_pad((string) $roll, 6, '0', STR_PAD_LEFT), 'name' => "Student $roll", 'father_name' => 'Parent',
            'dob' => '2012-01-01', 'gender' => 'Male', 'mobile' => '1234', 'admission_date' => today()->toDateString(),
            'attendance_start_date' => today()->toDateString(), 'status' => 'Active'];
    }
}
