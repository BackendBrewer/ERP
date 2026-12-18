<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AssignedAttendanceController;
use App\Http\Controllers\CoordinatorFaceAttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\ClassAnnouncementController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\CoordinatorStudentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\ExaminationReportController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\FeeOfficeController;
use App\Http\Controllers\Principal\AdmissionController;
use App\Http\Controllers\Principal\ClassController;
use App\Http\Controllers\Principal\HRController;
use App\Http\Controllers\Principal\InquiryController;
use App\Http\Controllers\Principal\LeaveController;
use App\Http\Controllers\Principal\SettingController;
use App\Http\Controllers\Principal\StudentAttendanceController;
use App\Http\Controllers\Principal\StudentController;
use App\Http\Controllers\Principal\StudentOfficeReportController;
use App\Http\Controllers\Principal\SubjectController;
use App\Http\Controllers\PortalPhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentCardVerificationController;
use App\Http\Controllers\TeacherActionController;
use App\Http\Controllers\WhatsAppSandboxController;
use App\Http\Controllers\WhatsAppWebController;
use App\Http\Middleware\EnsureAcademyAttendanceAccess;
use App\Http\Middleware\RequireLocalWhatsApp;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/v/{academy}/{student}/{proof}', StudentCardVerificationController::class)
    ->where(['academy' => '[1-9][0-9]{0,17}', 'student' => '[1-9][0-9]{0,17}', 'proof' => '[A-Za-z0-9_-]{22}'])
    ->middleware('throttle:30,1')
    ->name('students.cards.verify');

// Auth Required Routes
Route::get('/result-card/shared', [ExaminationReportController::class, 'shared'])->middleware(['signed', 'throttle:30,1'])->name('examinations.shared');

Route::middleware(['auth', 'verified'])->group(function () {
    
    // Central Dashboard Redirector
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('role:Superadmin')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('role:Superadmin')->name('profile.destroy');
    Route::get('/photos/students/{id}', [PortalPhotoController::class, 'student'])->middleware('academy')->whereNumber('id')->name('photos.students');
    Route::get('/photos/staff/{id}', [PortalPhotoController::class, 'staff'])->whereNumber('id')->name('photos.staff');

    // Role Specific Dashboards
    Route::get('/principal/dashboard', [DashboardController::class, 'show'])->name('principal.dashboard')->middleware('role:Principal');
    Route::get('/vc/dashboard', [DashboardController::class, 'show'])->name('vc.dashboard')->middleware('role:Vice Principal');
    Route::get('/class_coordinator/dashboard', [DashboardController::class, 'show'])->name('coordinator.class_dashboard')->middleware('role:Class Coordinator');
    Route::get('/reception_coordinator/dashboard', [DashboardController::class, 'show'])->name('coordinator.reception_dashboard')->middleware('role:Reception Coordinator');
    Route::get('/teacher/dashboard', [DashboardController::class, 'show'])->name('teacher.dashboard')->middleware('role:Teacher');
    Route::get('/announcements', [ClassAnnouncementController::class, 'index'])->name('announcements.index');

    Route::middleware('academy')->prefix('communication')->name('communication.')->group(function () {
        Route::get('/', [CommunicationController::class, 'index'])->name('index');
        Route::get('/whatsapp/sandbox', WhatsAppSandboxController::class)->middleware('can:send sms')->name('whatsapp.sandbox');
        Route::post('/whatsapp/sandbox', WhatsAppSandboxController::class)->middleware(['can:send sms', 'throttle:20,1,comm-sandbox'])->name('whatsapp.sandbox.run');
        Route::middleware([RequireLocalWhatsApp::class, 'can:send sms'])->prefix('whatsapp/web')->name('whatsapp.web.')->group(function () {
            Route::get('/', [WhatsAppWebController::class, 'index'])->name('index');
            Route::get('/status', [WhatsAppWebController::class, 'senderStatus'])->middleware('throttle:45,1,whatsapp-web-status')->name('status');
            Route::post('/send', [WhatsAppWebController::class, 'send'])->middleware('throttle:10,1,whatsapp-web-send')->name('send');
        });
        Route::post('/notices/{notice}/read', [CommunicationController::class, 'read'])->whereNumber('notice')->name('read');
        Route::get('/preview', [CommunicationController::class, 'showPreview'])->middleware('throttle:30,1,comm-preview-read')->name('preview.show');
        Route::post('/preview', [CommunicationController::class, 'preview'])->middleware('throttle:20,1,comm-preview-write')->block(10, 10)->name('preview');
        Route::post('/confirm', [CommunicationController::class, 'confirm'])->middleware('throttle:8,1,comm-confirm')->block(10, 10)->name('confirm');
        Route::get('/sms/example-sheet', [CommunicationController::class, 'sample'])->name('sheet.sample');
        Route::get('/sms/roster', [CommunicationController::class, 'roster'])->middleware('throttle:60,1,comm-roster')->name('sms.roster');
        Route::get('/sms/reports/{mode}', [CommunicationController::class, 'smsReport'])->whereIn('mode', ['summary', 'details'])->middleware('throttle:30,1,comm-report')->name('sms.report');
        Route::get('/sms/balance', [CommunicationController::class, 'balance'])->middleware('throttle:8,1,comm-balance')->name('sms.balance');
        Route::get('/history', [CommunicationController::class, 'history'])->name('history');
        Route::get('/history/{campaign}', [CommunicationController::class, 'show'])->whereNumber('campaign')->name('show');
        Route::post('/history/{campaign}/{recipient}/retry', [CommunicationController::class, 'retry'])->whereNumber(['campaign', 'recipient'])->middleware('throttle:10,1,comm-retry')->name('retry');
        Route::post('/templates', [CommunicationController::class, 'saveTemplate'])->name('templates.store');
        Route::put('/templates/{template}', [CommunicationController::class, 'saveTemplate'])->whereNumber('template')->name('templates.update');
    });
    Route::get('/attendance/reports', [AttendanceReportController::class, 'index'])->middleware('throttle:reports')->name('attendance.report');
    Route::prefix('examinations')->name('examinations.')->group(function () {
        Route::get('/', [ExaminationController::class, 'index'])->name('index');
        Route::get('/award-lists/add', [ExaminationController::class, 'awardForm'])->name('awards.create');
        Route::post('/award-lists', [ExaminationController::class, 'storeAward'])->name('awards.store');
        Route::get('/process', [ExaminationController::class, 'processForm'])->name('process');
        Route::post('/process', [ExaminationController::class, 'process'])->name('process.store');
        Route::get('/result-cards', [ExaminationReportController::class, 'cards'])->middleware('throttle:reports')->name('cards');
        Route::post('/result-cards/print', [ExaminationReportController::class, 'cards'])->middleware('throttle:reports')->name('cards.print');
        Route::get('/result-sheet', [ExaminationReportController::class, 'sheet'])->middleware('throttle:reports')->name('sheet');
        Route::get('/result-sms', [ExaminationReportController::class, 'sms'])->name('sms');
        Route::post('/result-sms', [ExaminationReportController::class, 'send'])->middleware('throttle:10,1')->name('sms.send');
        Route::post('/', [ExaminationController::class, 'store'])->name('store');
        Route::get('/{exam}', [ExaminationController::class, 'show'])->whereNumber('exam')->name('show');
        Route::get('/{exam}/print', [ExaminationController::class, 'print'])->middleware('throttle:reports')->whereNumber('exam')->name('print');
        Route::post('/{exam}/papers', [ExaminationController::class, 'addPaper'])->whereNumber('exam')->name('papers.store');
        Route::put('/{exam}/papers/{paper}', [ExaminationController::class, 'saveMarks'])->whereNumber(['exam', 'paper'])->name('marks.update');
        Route::put('/award-lists/{exam}/{paper}', [ExaminationController::class, 'saveMarks'])->whereNumber(['exam', 'paper'])->name('awards.update');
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
        Route::get('/attendance/face/{assignment}', [CoordinatorFaceAttendanceController::class, 'index'])
            ->whereNumber('assignment')->name('attendance.face');
        Route::get('/attendance/face/{assignment}/model/{file}', [CoordinatorFaceAttendanceController::class, 'model'])
            ->whereNumber('assignment')->name('attendance.face.model');
        Route::post('/attendance/face/{assignment}', [CoordinatorFaceAttendanceController::class, 'store'])
            ->whereNumber('assignment')->middleware('throttle:90,1')->name('attendance.face.store');
        Route::get('/students', [CoordinatorStudentController::class, 'index'])->name('students.index');
        Route::get('/attendance', [AssignedAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AssignedAttendanceController::class, 'store'])->name('attendance.store');
    });

    Route::middleware(['academy', 'permission:view staff'])->group(function () {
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

            Route::get('/hr/face-attendance/access', [HRController::class, 'faceAttendanceAccess'])
                ->middleware('role:Principal')->name('hr.face-attendance.index');
            Route::patch('/hr/face-attendance/access/{id}', [HRController::class, 'updateFaceAttendanceAccess'])
                ->middleware('role:Principal')->whereNumber('id')->name('hr.face-attendance.update');

            Route::patch('/hr/staff/{id}/rights/face-attendance', [HRController::class, 'updateFaceAttendanceAccess'])
                ->middleware('role:Principal')->whereNumber('id')->name('hr.staff.rights.face-attendance');

            Route::get('/hr/{id}/permissions', [HRController::class, 'permissions'])
                ->name('hr.permissions');

            Route::put('/hr/{id}/permissions', [HRController::class, 'updatePermissions'])
                ->name('hr.permissions.update');
        });
    });

    // 2. Classes & Sections
    Route::middleware(['academy', 'permission:view classes'])->group(function () {
        Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
        Route::middleware('permission:manage classes')->group(function () {
            Route::post('/classes', [ClassController::class, 'storeClass'])->name('classes.store');
            Route::post('/sections', [ClassController::class, 'storeSection'])->name('sections.store');
            Route::get('/classes/{id}/edit', [ClassController::class, 'editClass'])->whereNumber('id')->name('classes.edit');
            Route::put('/classes/{id}', [ClassController::class, 'updateClass'])->whereNumber('id')->name('classes.update');
            Route::delete('/classes/{id}', [ClassController::class, 'destroyClass'])->whereNumber('id')->name('classes.destroy');
            Route::delete('/sections/{id}', [ClassController::class, 'destroySection'])->whereNumber('id')->name('sections.destroy');
        });
    });

    // 3. Subjects & Groups
    Route::middleware(['academy', 'permission:view subjects'])->group(function () {
        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::middleware('permission:manage subjects')->group(function () {
            Route::post('/subjects', [SubjectController::class, 'storeSubject'])->name('subjects.store');
            Route::post('/subject-groups', [SubjectController::class, 'storeGroup'])->name('subject-groups.store');
            Route::delete('/subject-groups/{id}', [SubjectController::class, 'destroyGroup'])->whereNumber('id')->name('subject-groups.destroy');
        });
    });

    // 4. Admissions
    Route::middleware(['academy', 'permission:manage admissions'])->group(function () {
        Route::get('/admission/new', [AdmissionController::class, 'create'])->name('admission.create');
        Route::post('/admission/new', [AdmissionController::class, 'store'])->name('admission.store');
    });

    Route::get('/api/class-data/{id}', [AdmissionController::class, 'getClassData'])
        ->middleware(['academy', 'permission:manage admissions|view students'])->whereNumber('id')->name('admission.class-data');

    // 5. Students Directory
    Route::middleware(['academy', 'permission:view students'])->group(function () {
        Route::get('students/find', [StudentController::class, 'find'])->name('students.find');
        Route::get('/students/admissions-report', [StudentOfficeReportController::class, 'admissions'])->middleware('throttle:reports')->name('students.admissions-report');
        Route::get('/students/id-cards/{student?}', [StudentOfficeReportController::class, 'idCards'])->middleware('throttle:reports')->whereNumber('student')->name('students.id-cards');
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/pass-out', [StudentController::class, 'index'])->defaults('status', 'Pass out')->name('students.passOut');
        Route::get('/students/struck-off', [StudentController::class, 'index'])->defaults('status', 'Struck off')->name('students.struckOff');
        Route::match(['get', 'post'], '/students/pass-out/print', [StudentController::class, 'printList'])->defaults('status', 'Pass out')->middleware('throttle:reports')->name('students.passOut.print');
        Route::match(['get', 'post'], '/students/struck-off/print', [StudentController::class, 'printList'])->defaults('status', 'Struck off')->middleware('throttle:reports')->name('students.struckOff.print');
        Route::get('/students/export-contacts', [StudentController::class, 'exportContacts'])->middleware('throttle:reports')->name('students.export');
        Route::get('/students/live-search', [StudentController::class, 'liveSearch'])->middleware('throttle:live-search')->name('students.liveSearch');
        Route::post('/students/{id}/status', [StudentController::class, 'updateStatus'])->middleware('permission:edit students')->whereNumber('id')->name('students.updateStatus');
        Route::post('/students/bulk-actions', [StudentController::class, 'bulkActions'])->name('students.bulkActions');
        Route::get('/students/print', [StudentController::class, 'printList'])->middleware('throttle:reports')->name('students.print');
        Route::post('/students/print', [StudentController::class, 'printList'])->middleware('throttle:reports')->name('students.print.selected');
        Route::get('/students/create', [StudentController::class, 'create'])->middleware('permission:manage admissions|create students')->name('students.create');
        Route::post('/students', [AdmissionController::class, 'store'])->middleware('permission:manage admissions|create students')->name('students.store');
        Route::get('/students/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->middleware('permission:edit students')->whereNumber('student')->name('students.edit');
        Route::match(['PUT', 'PATCH'], '/students/{student}', [StudentController::class, 'update'])->middleware('permission:edit students')->whereNumber('student')->name('students.update');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->middleware('permission:delete students')->whereNumber('student')->name('students.destroy');
        Route::delete('/students/{student}/permanent', [StudentController::class, 'forceDestroy'])->middleware('permission:delete students')->whereNumber('student')->name('students.forceDestroy');
    });

    // 6. Admission Inquiries
    Route::middleware(['academy', 'permission:view inquiries'])->group(function () {
        Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
        Route::post('/inquiries/print', [InquiryController::class, 'printList'])->middleware('throttle:reports')->name('inquiries.print');
        Route::middleware('permission:manage inquiries|manage admissions')->group(function () {
            Route::get('/inquiries/new', [InquiryController::class, 'create'])->name('inquiries.create');
            Route::post('/inquiries/new', [InquiryController::class, 'store'])->name('inquiries.store');
            Route::get('/inquiries/{id}/edit', [InquiryController::class, 'edit'])->whereNumber('id')->name('inquiries.edit');
            Route::put('/inquiries/{id}', [InquiryController::class, 'update'])->whereNumber('id')->name('inquiries.update');
        });
        Route::middleware('permission:manage inquiries')->group(function () {
            Route::delete('/inquiries/{id}', [InquiryController::class, 'destroy'])->whereNumber('id')->name('inquiries.destroy');
            Route::post('/inquiries/bulk-delete', [InquiryController::class, 'bulkDelete'])->name('inquiries.bulkDelete');
        });
    });

});

Route::middleware(['auth', 'verified', 'academy'])->group(function () {
    Route::get('/academic-sessions', [FeeController::class, 'sessions'])
        ->middleware('can:manage settings')->name('academic-sessions.index');
    Route::post('/academic-sessions', [FeeController::class, 'openSession'])
        ->middleware('can:manage settings')->name('academic-sessions.store');

    Route::middleware('can:view fee')->prefix('fees')->name('fees.')->group(function () {
        Route::get('/', [FeeController::class, 'index'])->name('index');
        Route::get('/batch-print', [FeeOfficeController::class, 'bulkPrint'])->middleware('throttle:reports')->name('bulk-print');
        Route::post('/heads', [FeeOfficeController::class, 'saveHead'])->middleware('can:generate fee bills')->name('heads.store');
        Route::put('/heads/{head}', [FeeOfficeController::class, 'saveHead'])->middleware('can:generate fee bills')->whereNumber('head')->name('heads.update');
        Route::middleware('can:send sms')->prefix('reminders')->name('reminders.')->group(function () {
            Route::post('/preview', [FeeOfficeController::class, 'reminderPreview'])->middleware('throttle:20,1')->name('preview');
            Route::post('/whatsapp/preview', [FeeOfficeController::class, 'whatsAppPreview'])->middleware('throttle:20,1')->name('whatsapp.preview');
            Route::get('/whatsapp/{invoice}', [FeeOfficeController::class, 'openWhatsApp'])->middleware(['signed', 'throttle:30,1'])->whereNumber('invoice')->name('whatsapp.open');
            Route::post('/send', [FeeOfficeController::class, 'sendReminders'])->middleware('throttle:8,1')->block(10, 10)->name('send');
            Route::get('/', [FeeOfficeController::class, 'reminderHistory'])->name('history');
            Route::post('/{reminder}/retry', [FeeOfficeController::class, 'retryReminder'])->middleware('throttle:8,1')->whereNumber('reminder')->name('retry');
        });
        Route::post('/issue', [FeeController::class, 'issue'])->middleware('can:generate fee bills')->name('issue');
        Route::get('/{invoice}', [FeeController::class, 'show'])->whereNumber('invoice')->name('show');
        Route::get('/{invoice}/print', [FeeController::class, 'printInvoice'])->whereNumber('invoice')->name('print');
        Route::post('/{invoice}/payments', [FeeController::class, 'pay'])
            ->middleware('can:collect fee')->whereNumber('invoice')->name('pay');
        Route::get('/{invoice}/payments/{payment}/receipt', [FeeController::class, 'receipt'])
            ->whereNumber(['invoice', 'payment'])->name('receipt');
        Route::post('/{invoice}/credits', [FeeController::class, 'requestCredit'])
            ->middleware('can:manage fee discounts')->whereNumber('invoice')->name('credits.store');
        Route::post('/{invoice}/credits/{credit}/approve', [FeeController::class, 'approveCredit'])
            ->middleware('can:approve fee credits')->whereNumber(['invoice', 'credit'])->name('credits.approve');
    });
});

// Superadmin Routes
Route::middleware(['auth', 'verified', 'role:Superadmin'])->group(function () {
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
        Route::post('/attendance/students/scan-card', [StudentAttendanceController::class, 'scanCard'])
            ->middleware(['academy', 'throttle:120,1'])->name('attendance.scan-card');
        Route::get('/attendance/proofread', [StudentAttendanceController::class, 'proofread'])->name('attendance.proofread');
        Route::post('/attendance/send-sms', [StudentAttendanceController::class, 'sendSms'])->middleware('throttle:10,1')->name('attendance.sendSms');
        Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.store');
        Route::put('/leaves/{id}/status', [LeaveController::class, 'updateStatus'])->whereNumber('id')->name('leaves.updateStatus');
    });

    Route::middleware(['academy', 'role_or_permission:Principal|Vice Principal|manage settings'])->group(function () {
        Route::get('/settings/academy', [SettingController::class, 'index'])->name('settings.academy');
        Route::put('/settings/academy', [SettingController::class, 'update'])->name('settings.academy.update');
        Route::middleware(RequireLocalWhatsApp::class)->prefix('settings/academy/whatsapp')->name('settings.academy.whatsapp.')->group(function () {
            Route::get('/status', [WhatsAppWebController::class, 'status'])->middleware('throttle:45,1,whatsapp-settings-status')->name('status');
            Route::post('/connect', [WhatsAppWebController::class, 'connect'])->middleware('throttle:6,1,whatsapp-settings-connect')->name('connect');
            Route::post('/disconnect', [WhatsAppWebController::class, 'disconnect'])->middleware('throttle:6,1,whatsapp-settings-disconnect')->name('disconnect');
        });
    });
});

require __DIR__.'/auth.php';
