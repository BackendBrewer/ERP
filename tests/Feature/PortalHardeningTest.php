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
        $this->getJson(route('students.liveSearch'))->assertExactJson([]);

        $other = User::factory()->create(['academy_id' => Academy::create(['name' => 'South Academy'])->id]);
        $other->givePermissionTo(Permission::findOrCreate('view students'));
        $this->flushSession()->actingAs($other)->get(route('photos.students', $student))->assertNotFound();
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
