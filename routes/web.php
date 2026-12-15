<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AssignedAttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\ClassAnnouncementController;
use App\Http\Controllers\CoordinatorStudentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\ExaminationReportController;
use App\Http\Controllers\Principal\AdmissionController;
use App\Http\Controllers\Principal\ClassController;
use App\Http\Controllers\Principal\HRController;
use App\Http\Controllers\Principal\InquiryController;
use App\Http\Controllers\Principal\LeaveController;
use App\Http\Controllers\Principal\SettingController;
use App\Http\Controllers\Principal\StudentAttendanceController;
use App\Http\Controllers\Principal\StudentController;
use App\Http\Controllers\Principal\SubjectController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeacherActionController;
use App\Http\Middleware\EnsureAcademyAttendanceAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Auth Required Routes
Route::get('/result-card/shared', [ExaminationReportController::class, 'shared'])->middleware(['signed', 'throttle:30,1'])->name('examinations.shared');

Route::middleware(['auth', 'verified'])->group(function () {
    
    // Central Dashboard Redirector
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Role Specific Dashboards
    Route::get('/principal/dashboard', [DashboardController::class, 'show'])->name('principal.dashboard')->middleware('role:Principal');
    Route::get('/vc/dashboard', [DashboardController::class, 'show'])->name('vc.dashboard')->middleware('role:Vice Principal');
    Route::get('/class_coordinator/dashboard', [DashboardController::class, 'show'])->name('coordinator.class_dashboard')->middleware('role:Class Coordinator');
    Route::get('/reception_coordinator/dashboard', [DashboardController::class, 'show'])->name('coordinator.reception_dashboard')->middleware('role:Reception Coordinator');
    Route::get('/teacher/dashboard', [DashboardController::class, 'show'])->name('teacher.dashboard')->middleware('role:Teacher');
    Route::get('/announcements', [ClassAnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/attendance/reports', [AttendanceReportController::class, 'index'])->name('attendance.report');
    Route::prefix('examinations')->name('examinations.')->group(function () {
        Route::get('/', [ExaminationController::class, 'index'])->name('index');
        Route::get('/award-lists/add', [ExaminationController::class, 'awardForm'])->name('awards.create');
        Route::post('/award-lists', [ExaminationController::class, 'storeAward'])->name('awards.store');
        Route::get('/process', [ExaminationController::class, 'processForm'])->name('process');
        Route::post('/process', [ExaminationController::class, 'process'])->name('process.store');
        Route::get('/result-cards', [ExaminationReportController::class, 'cards'])->name('cards');
        Route::post('/result-cards/print', [ExaminationReportController::class, 'cards'])->name('cards.print');
        Route::get('/result-sheet', [ExaminationReportController::class, 'sheet'])->name('sheet');
        Route::get('/result-sms', [ExaminationReportController::class, 'sms'])->name('sms');
        Route::post('/result-sms', [ExaminationReportController::class, 'send'])->middleware('throttle:10,1')->name('sms.send');
        Route::post('/', [ExaminationController::class, 'store'])->name('store');
        Route::get('/{exam}', [ExaminationController::class, 'show'])->whereNumber('exam')->name('show');
        Route::get('/{exam}/print', [ExaminationController::class, 'print'])->whereNumber('exam')->name('print');
        Route::post('/{exam}/papers', [ExaminationController::class, 'addPaper'])->whereNumber('exam')->name('papers.store');
        Route::put('/{exam}/papers/{paper}', [ExaminationController::class, 'saveMarks'])->whereNumber(['exam', 'paper'])->name('marks.update');
        Route::delete('/{exam}/papers/{paper}', [ExaminationController::class, 'deletePaper'])->whereNumber(['exam', 'paper'])->name('awards.destroy');
        Route::post('/{exam}/publish', [ExaminationController::class, 'publish'])->whereNumber('exam')->name('publish');
    });

    Route::middleware('role:Teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/attendance', [AssignedAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AssignedAttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/announcements', [TeacherActionController::class, 'announcements'])->name('announcements.index');
        Route::post('/announcements', [TeacherActionController::class, 'publishAnnouncement'])->name('announcements.store');
    });

    Route::middleware('role:Class Coordinator')->prefix('class_coordinator')->name('coordinator.')->group(function () {
        Route::get('/students', [CoordinatorStudentController::class, 'index'])->name('students.index');
        Route::get('/attendance', [AssignedAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AssignedAttendanceController::class, 'store'])->name('attendance.store');
    });

    Route::middleware('permission:view staff')->group(function () {
        Route::get('/hr', [HRController::class, 'index'])->name('hr.index');
        Route::get('/hr/{id}', [HRController::class, 'show'])->name('hr.show');

        Route::post('/hr', [HRController::class, 'store'])
            ->middleware('permission:create staff')
            ->name('hr.store');

        Route::middleware('permission:edit staff')->group(function () {
            Route::get('/hr/{id}/edit', [HRController::class, 'edit'])->name('hr.edit');
            Route::put('/hr/{id}', [HRController::class, 'update'])->name('hr.update');
        });

        Route::delete('/hr/{id}', [HRController::class, 'destroy'])
            ->middleware('permission:delete staff')
            ->name('hr.destroy');

        Route::middleware('permission:manage permissions')->group(function () {
            Route::get('/hr/staff/{id}/rights', [HRController::class, 'editRights'])
                ->name('hr.staff.rights');

            Route::post('/hr/staff/{id}/rights', [HRController::class, 'updateRights'])
                ->name('hr.staff.rights.update');

            Route::get('/hr/{id}/permissions', [HRController::class, 'permissions'])
                ->name('hr.permissions');

            Route::put('/hr/{id}/permissions', [HRController::class, 'updatePermissions'])
                ->name('hr.permissions.update');
        });
    });

    // 2. Classes & Sections
    Route::middleware(['permission:view classes'])->group(function () {
        Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
        Route::post('/classes', [ClassController::class, 'storeClass'])->name('classes.store');
        Route::post('/sections', [ClassController::class, 'storeSection'])->name('sections.store');
        Route::get('/classes/{id}/edit', [ClassController::class, 'editClass'])->name('classes.edit');
        Route::put('/classes/{id}', [ClassController::class, 'updateClass'])->name('classes.update');
        Route::delete('/classes/{id}', [ClassController::class, 'destroyClass'])->name('classes.destroy');
        Route::delete('/sections/{id}', [ClassController::class, 'destroySection'])->name('sections.destroy');
    });

    // 3. Subjects & Groups
    Route::middleware(['permission:view subjects'])->group(function () {
        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [SubjectController::class, 'storeSubject'])->name('subjects.store');
        Route::post('/subject-groups', [SubjectController::class, 'storeGroup'])->name('subject-groups.store');
        Route::delete('/subject-groups/{id}', [SubjectController::class, 'destroyGroup'])->name('subject-groups.destroy');
    });

    // 4. Admissions
    Route::middleware(['permission:manage admissions'])->group(function () {
        Route::get('/admission/new', [AdmissionController::class, 'create'])->name('admission.create');
        Route::post('/admission/new', [AdmissionController::class, 'store'])->name('admission.store');
    });

    Route::get('/api/class-data/{id}', [AdmissionController::class, 'getClassData'])
        ->middleware('permission:manage admissions|view students')->name('admission.class-data');

    // 5. Students Directory
    Route::middleware(['permission:view students'])->group(function () {
        Route::get('students/find', [StudentController::class, 'find'])->name('students.find');
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/export-contacts', [StudentController::class, 'exportContacts'])->name('students.export');
        Route::get('/students/live-search', [StudentController::class, 'liveSearch'])->name('students.liveSearch');
        Route::post('/students/{id}/status', [StudentController::class, 'updateStatus'])->name('students.updateStatus');
        Route::post('/students/bulk-actions', [StudentController::class, 'bulkActions'])->name('students.bulkActions');
        Route::get('/students/print', [StudentController::class, 'printList'])->name('students.print');
        Route::post('/students/print', [StudentController::class, 'printList'])->name('students.print.selected');
        Route::post('/students', [AdmissionController::class, 'store'])->name('students.store');
        Route::resource('students', StudentController::class)->except('store');
    });

    // 6. Admission Inquiries
    Route::middleware(['permission:view inquiries'])->group(function () {
        Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
        Route::post('/inquiries/print', [InquiryController::class, 'printList'])->name('inquiries.print');
        Route::get('/inquiries/new', [InquiryController::class, 'create'])->name('inquiries.create');
        Route::post('/inquiries/new', [InquiryController::class, 'store'])->name('inquiries.store');
        Route::get('/inquiries/{id}/edit', [InquiryController::class, 'edit'])->name('inquiries.edit');
        Route::put('/inquiries/{id}', [InquiryController::class, 'update'])->name('inquiries.update');
        Route::delete('/inquiries/{id}', [InquiryController::class, 'destroy'])->name('inquiries.destroy');
        Route::post('/inquiries/bulk-delete', [InquiryController::class, 'bulkDelete'])->name('inquiries.bulkDelete');
    });

});

// Superadmin Routes
Route::middleware(['auth', 'role:Superadmin'])->group(function () {
    Route::get('/superadmin/dashboard', [DashboardController::class, 'show'])->name('superadmin.dashboard');
    Route::get('/superadmin/academies', [AcademyController::class, 'index'])->name('superadmin.academies.index');
    Route::post('/superadmin/academies', [AcademyController::class, 'store'])->name('superadmin.academies.store');
    Route::get('/superadmin/academies/{academy}', [AcademyController::class, 'show'])->name('superadmin.academies.show');
    Route::get('/superadmin/academies/{academy}/edit', [AcademyController::class, 'edit'])->name('superadmin.academies.edit');
    Route::put('/superadmin/academies/{academy}', [AcademyController::class, 'update'])->name('superadmin.academies.update');
    Route::patch('/superadmin/academies/{academy}/status', [AcademyController::class, 'updateStatus'])->name('superadmin.academies.status');
    Route::delete('/superadmin/academies/{academy}', [AcademyController::class, 'destroy'])->name('superadmin.academies.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware(EnsureAcademyAttendanceAccess::class)->group(function () {
        Route::get('/attendance/students', [StudentAttendanceController::class, 'index'])->name('attendance.students');
        Route::post('/attendance/students', [StudentAttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/students/scan', [StudentAttendanceController::class, 'scan'])->name('attendance.scan');
        Route::get('/attendance/proofread', [StudentAttendanceController::class, 'proofread'])->name('attendance.proofread');
        Route::post('/attendance/send-sms', [StudentAttendanceController::class, 'sendSms'])->name('attendance.sendSms');
    });

    Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
    Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.store');
    Route::put('/leaves/{id}/status', [LeaveController::class, 'updateStatus'])->name('leaves.updateStatus');

    Route::get('/settings/academy', [SettingController::class, 'index'])->name('settings.academy');
    Route::put('/settings/academy', [SettingController::class, 'update'])->name('settings.academy.update');
});

require __DIR__.'/auth.php';
