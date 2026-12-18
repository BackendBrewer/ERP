<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Support\FaceAttendanceAccess;
use App\Support\SectionAssignments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

class CoordinatorFaceAttendanceController extends Controller
{
    private const MODELS = [
        'tiny_face_detector_model-weights_manifest.json',
        'tiny_face_detector_model.bin',
        'face_landmark_68_tiny_model-weights_manifest.json',
        'face_landmark_68_tiny_model.bin',
        'face_recognition_model-weights_manifest.json',
        'face_recognition_model.bin',
    ];

    public static function enabled(): bool
    {
        return app()->environment('local', 'testing') && config('attendance.face_pilot') === true;
    }

    public function index(Request $request, int $assignment)
    {
        $section = $this->section($request, $assignment);
        $today = now(config('app.report_timezone'))->toDateString();
        $students = $this->roster($request, $section, $today)
            ->orderBy('roll_number')->limit(201)->get(['id', 'name', 'roll_number']);
        abort_if($students->count() > 200, 422, 'The face pilot supports up to 200 students per section.');

        $model = route('coordinator.attendance.face.model', [$assignment, self::MODELS[0]]);

        return view('attendance.face', [
            'assignment' => $section,
            'students' => $students,
            'modelBase' => substr($model, 0, strrpos($model, '/')),
            'deviceScope' => 'faceapi-v1:'.$request->user()->academy_id.':'.$request->user()->id.':'.$section->section_id,
        ]);
    }

    public function model(Request $request, int $assignment, string $file)
    {
        $this->section($request, $assignment);
        abort_unless(in_array($file, self::MODELS, true), 404);
        $path = base_path('node_modules/@vladmandic/face-api/model/'.$file);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => str_ends_with($file, '.json') ? 'application/json' : 'application/octet-stream',
        ]);
    }

    public function store(Request $request, int $assignment)
    {
        $this->section($request, $assignment);
        $data = $request->validate(['student_id' => ['required', 'integer', 'min:1'], 'confirmed' => ['accepted']]);
        $now = now(config('app.report_timezone'));
        $date = $now->toDateString();

        $result = DB::transaction(function () use ($request, $assignment, $data, $now, $date) {
            $section = $this->section($request, $assignment, true);
            $student = $this->roster($request, $section, $date)->whereKey($data['student_id'])->lockForUpdate()->first();
            abort_unless($student, 403, 'Student is not eligible in this section.');

            $record = Attendance::where('student_id', $student->id)->onDay($date)->lockForUpdate()->first();
            if ($record) {
                abort_if((int) $record->academy_id !== (int) $request->user()->academy_id, 409);

                return ['message' => "{$student->name} is already marked {$record->status}. Use the manual sheet to correct it."];
            }

            $class = $student->academicClass;
            $status = $class?->start_time && $now->greaterThan(
                CarbonImmutable::parse($date.' '.$class->start_time, $now->timezone)->addMinutes((int) $class->late_margin_minutes)
            ) ? 'Late' : 'Present';

            Attendance::create([
                'academy_id' => $student->academy_id,
                'student_id' => $student->id,
                'academic_class_id' => $student->academic_class_id,
                'section_id' => $student->section_id,
                'date' => $date,
                'time_in' => $now->format('H:i:s'),
                'status' => $status,
                'is_biometric' => true,
                'marked_by' => $request->user()->id,
            ]);

            return ['message' => "{$student->name} marked {$status}."];
        }, 3);

        return response()->json($result);
    }

    private function section(Request $request, int $assignment, bool $lock = false): stdClass
    {
        abort_unless(self::enabled(), 404);
        $user = $lock
            ? User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail()
            : $request->user();
        abort_unless($user->canAccessAcademy() && FaceAttendanceAccess::grantedTo($user), 403);
        $query = SectionAssignments::options($user, 'can_mark_attendance')->where('assignment.id', $assignment);
        $section = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($section, 403);

        return $section;
    }

    private function roster(Request $request, stdClass $assignment, string $date): Builder
    {
        return SectionAssignments::students($request->user(), $assignment)
            ->where('status', 'Active')->where('attendance_start_date', '<', CarbonImmutable::parse($date)->addDay()->toDateString());
    }
}
