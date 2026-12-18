<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use App\Models\Student;
use App\Models\AcademicClass;
use App\Support\PrintSelection;
use App\Support\ReportPreview;
use App\Support\StudentDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StudentController extends Controller
{
    private const INACTIVE_LISTS = [
        'Pass out' => ['students.passOut', 'Pass Out Students'],
        'Struck off' => ['students.struckOff', 'Struck Off Students'],
    ];

    public function find(Request $request)
    {
        $academyId = $request->user()->academy_id;
        $roster = Student::withPlacementDetails($academyId)->where('academy_id', $academyId)->where('status', 'Active')
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'roll_number', 'legacy_roll_number', 'father_name', 'mobile', 'photo', 'academic_class_id', 'section_id'])
            ->map(fn (Student $student) => $this->searchResult($student));

        return view('students.find', compact('roster'));
    }
    // ==========================================
    // 1. STUDENT DIRECTORY (INDEX)
    // ==========================================
    public function index(Request $request)
    {
        $academyId = Auth::user()->academy_id;
        $classes = AcademicClass::where('academy_id', $academyId)->get();

        $query = Student::withPlacementDetails($academyId)
                        ->where('academy_id', $academyId);

        $students = $this->directoryFilters($query, $request, $request->route('status'), 'Active')->latest()->orderByDesc('id')
            ->paginate(20, ['id', 'name', 'roll_number', 'mobile', 'academic_class_id', 'section_id', 'status', 'struck_off_reason'])->withQueryString();
        $status = $request->route('status') ?? $request->query('status') ?? 'Active';
        [$listRoute, $title] = self::INACTIVE_LISTS[$status] ?? ['students.index', 'Students Directory'];
        $printRoute = $status === 'Active' ? 'students.print' : $listRoute.'.print';
        $selectedPrintRoute = $status === 'Active' ? 'students.print.selected' : $printRoute;

        return view('students.index', compact('students', 'classes', 'status', 'title', 'listRoute', 'printRoute', 'selectedPrintRoute'));
    }

    private function directoryFilters(Builder $query, Request $request, ?string $fixedStatus = null, ?string $defaultStatus = null): Builder
    {
        $data = $request->validate([
            'class_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(['Active', 'Pass out', 'Struck off'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        if (isset($data['class_id'])) {
            $query->where('academic_class_id', $data['class_id']);
        }
        $status = $fixedStatus ?? $data['status'] ?? $defaultStatus;
        if ($status !== null) {
            $query->where('status', $status);
        }
        if (isset($data['search'])) {
            $search = $data['search'];
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('roll_number', 'like', "%{$search}%")
                  ->orWhere('legacy_roll_number', $search)
                  ->orWhere('rfid_card_number', 'like', "%{$search}%") // Scanner Ready
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    // ==========================================
    // 2. LIVE AJAX SEARCH (For CampusAdmin Style)
    // ==========================================
    public function liveSearch(Request $request)
    {
        $data = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $search = trim($data['query'] ?? '');
        $academyId = $request->user()->academy_id;

        $students = Student::withPlacementDetails($academyId)
            ->where('academy_id', $academyId)->where('status', 'Active')
            ->when($search !== '', function (Builder $query) use ($search) {
                $contains = "%{$search}%";
                $query->where(fn (Builder $matches) => $matches->whereLike('name', $contains)
                    ->orWhereLike('father_name', $contains)->orWhereLike('roll_number', $contains)
                    ->orWhereLike('legacy_roll_number', $contains)->orWhereLike('rfid_card_number', $contains)
                    ->orWhereLike('cnic_bform', $contains)->orWhereLike('mobile', $contains))
                    ->orderByRaw('CASE WHEN roll_number = ? OR legacy_roll_number = ? OR rfid_card_number = ? THEN 0 WHEN name LIKE ? THEN 1 ELSE 2 END',
                        [$search, $search, $search, "{$search}%"]);
            })
            ->orderBy('name')->orderBy('id')
            ->simplePaginate(30, ['id', 'name', 'roll_number', 'father_name', 'photo', 'status', 'academic_class_id', 'section_id']);

        return response()->json($students->getCollection()->map(fn (Student $student) => $this->searchResult($student)))
            ->header('X-Next-Page', $students->hasMorePages() ? (string) ($students->currentPage() + 1) : '');
    }

    private function searchResult(Student $student): array
    {
        return [...$student->toArray(), 'photo' => $student->photo ? route('photos.students', $student->id, absolute: false) : null];
    }

    // ==========================================
    // 3. CRUD: CREATE & STORE (Admission)
    // ==========================================
    public function create()
    {
        $academyId = Auth::user()->academy_id;
        $classes = StudentDetails::admissionClasses($academyId);
        return view('admission.create', compact('classes'));
    }

    // ==========================================
    // 4. CRUD: SHOW (Profile View)
    // ==========================================
    public function show($id)
    {
        $academyId = Auth::user()->academy_id;
        $student = Student::withPlacementDetails($academyId, includeGroup: true)
                          ->where('academy_id', $academyId)
                          ->findOrFail($id);
                          
        $listRoute = self::INACTIVE_LISTS[$student->status][0] ?? 'students.index';

        $enrollmentHistory = DB::table('student_enrollments as e')
            ->join('academic_sessions as s', 's.id', '=', 'e.academic_session_id')
            ->where('s.academy_id', $academyId)->where('e.student_id', $student->id)
            ->select('e.class_name', 'e.section_name', 'e.started_at', 'e.ended_at', 's.name as session_name')
            ->orderByDesc('e.id')->paginate(10, pageName: 'enrollment_page')->withQueryString();

        return view('students.show', compact('student', 'listRoute', 'enrollmentHistory'));
    }

    // ==========================================
    // 5. CRUD: EDIT & UPDATE
    // ==========================================
    public function edit($id)
    {
        $academyId = Auth::user()->academy_id;
        
        // Student ka data fetch karein
        $student = Student::where('academy_id', $academyId)->findOrFail($id);

        $classes = StudentDetails::admissionClasses($academyId);

        $listRoute = self::INACTIVE_LISTS[$student->status][0] ?? 'students.index';

        return view('admission.create', compact('student', 'classes', 'listRoute'));
    }

    public function update(Request $request, $id)
    {
        $student = Student::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        $class = $request->integer('academic_class_id', $student->academic_class_id);
        $rules = StudentDetails::rules($student->academy_id, $class, $student);
        if ($request->isMethod('PATCH')) {
            $fields = $request->all();
            if ($class !== (int) $student->academic_class_id) {
                $fields['subject_group_id'] ??= null;
            }
            $rules = array_intersect_key($rules, $fields);
        }

        $data = $request->validate($rules);
        if (($data['status'] ?? $student->status) !== 'Struck off' && (array_key_exists('struck_off_reason', $data) || $student->struck_off_reason !== null)) {
            $data['struck_off_reason'] = null;
        }
        if ($class !== (int) $student->academic_class_id) {
            $data['tuition_fee'] = AcademicClass::where('academy_id', $student->academy_id)->findOrFail($class)->defaultTuition();
            $data['section_id'] ??= null;
        }
        $data = StudentDetails::withAdmissionCharges($data, $student);
        foreach (['admission_fee', 'fee_adjustment', 'admission_date', 'attendance_start_date', 'photo'] as $field) {
            if (($data[$field] ?? null) === null) {
                unset($data[$field]);
            }
        }
        $oldPhoto = $student->photo;
        $newPhoto = $request->file('photo')?->store('student_photos', 'local');
        abort_if($newPhoto === false, 500);
        if ($newPhoto !== null) {
            $data['photo'] = $newPhoto;
        }
        try {
            DB::transaction(fn () => $student->update($data), 3);
        } catch (Throwable $exception) {
            if ($newPhoto) {
                Storage::disk('local')->delete($newPhoto);
            }
            throw $exception;
        }
        if ($newPhoto && str_starts_with($oldPhoto ?? '', 'student_photos/')) {
            Storage::disk('local')->delete($oldPhoto);
            Storage::disk('public')->delete($oldPhoto);
        }

        $list = self::INACTIVE_LISTS[$student->status][0] ?? 'students.index';

        return redirect()->route($list)->with('success', 'Student updated successfully!');
    }

    // ==========================================
    // 6. TOGGLE STATUS (Single Student)
    // ==========================================
    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate(['status' => 'required|in:Active,Pass out,Struck off', 'struck_off_reason' => 'nullable|string|max:1000']);
        $student = Student::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        if ($data['status'] !== 'Struck off') {
            $data['struck_off_reason'] = null;
        }
        DB::transaction(fn () => $student->update($data), 3);

        return back()->with('success', "Student status updated to {$data['status']}");
    }

    // ==========================================
    // 7. SOFT DELETE & RESTORE
    // ==========================================
    public function destroy($id)
    {
        $student = Student::where('academy_id', Auth::user()->academy_id)->findOrFail($id);
        DB::transaction(fn () => $student->delete(), 3);

        return back()->with('success', 'Student moved to trash.');
    }

    public function forceDestroy(Request $request, int $id)
    {
        $academyId = $request->user()->academy_id;
        $student = DB::transaction(function () use ($academyId, $id) {
            $student = Student::withTrashed()->where('academy_id', $academyId)->lockForUpdate()->findOrFail($id);
            if (DB::table('fee_invoices')->where('academy_id', $academyId)->where('student_id', $id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['student' => 'This student has fee records. Use archive instead of permanent deletion.']);
            }
            DB::table('examination_marks')->where('student_id', $id)->delete();
            Leave::where('academy_id', $academyId)->whereMorphedTo('leaveable', $student)->delete();
            $student->forceDelete();

            return $student;
        }, 3);
        $photo = $student->photo;

        if ($photo && preg_match('~\Astudent_photos/[a-zA-Z0-9]+\.(?:jpeg|jpg|png|webp|gif|bmp)\z~', $photo)) {
            Storage::disk('local')->delete($photo);
            Storage::disk('public')->delete($photo);
        }

        $list = self::INACTIVE_LISTS[$student->status][0] ?? 'students.index';

        return redirect()->route($list)->with('success', 'Student permanently deleted.');
    }

    // ==========================================
    // 8. BULK ACTIONS (Multiple Select Logic)
    // ==========================================
    public function bulkActions(Request $request)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'list', 'max:2000'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'action' => ['required', Rule::in(['struck_off', 'pass_out', 'promote', 'print'])],
            'struck_off_reason' => 'nullable|string|max:1000',
        ]);
        if ($data['action'] === 'print') {
            return redirect()->route('students.print', ['ids' => implode(',', $data['student_ids']), 'pdf' => 1]);
        }
        Gate::authorize('edit students');
        $academyId = Auth::user()->academy_id;
        $students = Student::where('academy_id', $academyId)->whereIntegerInRaw('id', $data['student_ids']);
        abort_unless((clone $students)->count() === count($data['student_ids']), 403);

        if ($data['action'] === 'promote') {
            $class = $request->integer('new_class_id');
            $placement = $request->validate([
                'new_class_id' => ['bail', 'required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
                'new_section_id' => ['bail', 'nullable', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $class)],
                'new_subject_group_id' => ['bail', 'required', 'integer', Rule::exists('subject_groups', 'id')->where('academy_id', $academyId)->where('academic_class_id', $class)],
            ]);
            $this->updatePlacementBatch($students, [
                'academic_class_id' => $placement['new_class_id'], 'section_id' => $placement['new_section_id'] ?? null,
                'subject_group_id' => $placement['new_subject_group_id'],
            ]);

            return back()->with('success', 'Selected students promoted successfully.');
        }
        $status = $data['action'] === 'pass_out' ? 'Pass out' : 'Struck off';
        $change = ['status' => $status];
        if ($status !== 'Struck off') {
            $change['struck_off_reason'] = null;
        } elseif (isset($data['struck_off_reason'])) {
            $change['struck_off_reason'] = $data['struck_off_reason'];
        }
        $this->updatePlacementBatch($students, $change);

        return back()->with('success', "Selected students marked as {$status}.");
    }

    // ==========================================
    // 9. PRINT VIEW (Landscape format)
    // ==========================================
    private function updatePlacementBatch(\Illuminate\Database\Eloquent\Builder $students, array $changes): void
    {
        DB::transaction(function () use ($students, $changes) {
            $students->chunkById(200, function ($batch) use ($changes) {
                foreach ($batch as $student) {
                    $student->update($changes);
                }
            });
        }, 3);
    }

    public function printList(Request $request)
    {
        $academy = $request->user()->academy;
        abort_unless($academy, 403);
        $data = $request->validate([
            'ids' => [$request->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:24000', 'regex:/\A[0-9,]+\z/'],
            'status' => ['nullable', Rule::in(['Active', 'Pass out', 'Struck off'])],
        ]);
        $status = $request->route('status') ?? $data['status'] ?? null;
        $inactiveList = self::INACTIVE_LISTS[$status] ?? null;
        $query = Student::withPlacementDetails($academy->id, includeGroup: $inactiveList !== null)
            ->where('academy_id', $academy->id)
            ->when(isset($data['ids']), fn ($query) => $query->whereIntegerInRaw('id', PrintSelection::ids($data['ids']))
                ->when($status, fn ($query) => $query->where('status', $status)), fn ($query) => $this->directoryFilters($query, $request, $status))
            ->latest()->orderBy('id');

        if ($inactiveList) {
            [$listRoute, $title] = $inactiveList;
            $students = $query->get();

            return ReportPreview::respond($request, 'students.inactive-print', compact('students', 'academy', 'status', 'title', 'listRoute'), $title, preferLogo: true);
        }

        $students = $query->get(['id', 'academic_class_id', 'section_id', 'roll_number', 'name', 'father_name', 'mobile', 'status']);

        return ReportPreview::respond($request, 'students.print', compact('students', 'academy'), 'Students List');
    }

    // ==========================================
    // 10. GOOGLE CONTACTS CSV (Existing)
    // ==========================================
    public function exportContacts(Request $request): StreamedResponse
    {
        $academy = $request->user()->academy;
        $students = Student::withPlacementDetails($academy->id)
            ->where('academy_id', $academy->id)->where('status', 'Active')
            ->select('id', 'name', 'father_name', 'mobile', 'roll_number', 'academic_class_id', 'section_id');

        return response()->streamDownload(function () use ($students, $academy) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Given Name', 'Family Name', 'Phone 1 - Type', 'Phone 1 - Value', 'Organization 1 - Name', 'Notes'], escape: '');

            foreach ($students->lazyById(500) as $student) {
                $className = $student->academicClass->name ?? '';
                $sectionName = $student->section ? '-' . $student->section->name : '';
                
                fputcsv($file, array_map(static function ($value) {
                    return preg_match('/\A(?:\s*[=+@-]|[\t\r\n])/u', $value ?? '') ? "'".$value : $value;
                }, [
                    $student->name,
                    $student->father_name,
                    'Mobile',
                    $student->mobile,
                    $academy->name,
                    "Std. ID: {$student->roll_number}, Class: {$className}{$sectionName}"
                ]), escape: '');
            }
            fclose($file);
        }, 'students_contacts.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
