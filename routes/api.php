<?php

use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookCategoryController;
use App\Http\Controllers\Api\BookIssueController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\ExamResultController;
use App\Http\Controllers\Api\FeeTypeController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\GradeScaleController;
use App\Http\Controllers\Api\HostelController;
use App\Http\Controllers\Api\HostelRoomController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\LibraryBookController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\StudentDocumentController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\TermController;
use App\Http\Controllers\Api\TimetableController;
use App\Http\Controllers\Api\TransportAssignmentController;
use App\Http\Controllers\Api\TransportRouteController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Roles: super-admin, admin, teacher, student, parent, accountant, librarian
| Note: super-admin bypasses role checks in EnsureUserHasRole middleware.
*/

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    // Authenticated User & Personal Messaging
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });

    Route::post('messages/{message}/read', [MessageController::class, 'markAsRead']);
    Route::apiResource('messages', MessageController::class)->except(['update']);

    Route::apiResource('announcements', AnnouncementController::class)->only(['index', 'show']);
    Route::apiResource('events', EventController::class)->only(['index', 'show']);

    // Super-Admin & Admin Only
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('users', UserController::class);
        Route::post('users/{user}/roles', [UserController::class, 'syncRoles']);
        Route::post('users/{user}/permissions', [UserController::class, 'syncPermissions']);
        Route::apiResource('roles', RoleController::class);
        Route::apiResource('permissions', PermissionController::class);

        Route::apiResource('settings', SettingController::class);
        Route::apiResource('audits', AuditController::class)->only(['index', 'show']);

        Route::apiResource('academic-years', AcademicYearController::class)->except(['index', 'show']);
        Route::post('academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate']);
        Route::apiResource('terms', TermController::class)->except(['index', 'show']);
        Route::apiResource('grades', GradeController::class)->except(['index', 'show']);
        Route::post('grades/{grade}/subjects', [GradeController::class, 'syncSubjects']);
        Route::apiResource('sections', SectionController::class)->except(['index', 'show']);
        Route::apiResource('subjects', SubjectController::class)->except(['index', 'show']);

        Route::apiResource('staff', StaffController::class)->except(['index', 'show']);
        Route::apiResource('students', StudentController::class)->except(['index', 'show']);

        Route::apiResource('hostels', HostelController::class)->except(['index', 'show']);
        Route::apiResource('hostel-rooms', HostelRoomController::class)->except(['index', 'show']);

        Route::apiResource('vehicles', VehicleController::class)->except(['index', 'show']);
        Route::apiResource('transport-routes', TransportRouteController::class)->except(['index', 'show']);
        Route::apiResource('transport-assignments', TransportAssignmentController::class)->except(['index', 'show']);
    });

    // Academic & Teaching Write (Admin + Teacher)
    Route::middleware('role:admin,teacher')->group(function () {
        Route::apiResource('timetables', TimetableController::class)->except(['index', 'show']);
        Route::apiResource('student-documents', StudentDocumentController::class)->only(['store', 'destroy']);

        Route::post('attendance/bulk', [AttendanceController::class, 'bulkStore']);
        Route::apiResource('attendance', AttendanceController::class)->except(['index', 'show']);

        Route::apiResource('exams', ExamController::class)->except(['index', 'show']);
        Route::post('exams/{exam}/publish-results', [ExamResultController::class, 'publish']);
        Route::post('exam-results/bulk', [ExamResultController::class, 'bulkStore']);
        Route::apiResource('exam-results', ExamResultController::class)->except(['index', 'show']);
        Route::apiResource('grade-scales', GradeScaleController::class)->except(['index', 'show']);

        Route::apiResource('announcements', AnnouncementController::class)->except(['index', 'show']);
        Route::apiResource('events', EventController::class)->except(['index', 'show']);
    });

    // Finance Write (Admin + Accountant)
    Route::middleware('role:admin,accountant')->group(function () {
        Route::apiResource('fee-types', FeeTypeController::class)->except(['index', 'show']);
        Route::apiResource('invoices', InvoiceController::class)->except(['index', 'show']);
        Route::apiResource('payments', PaymentController::class)->only(['store', 'destroy']);
    });

    // Library Write (Admin + Librarian)
    Route::middleware('role:admin,librarian')->group(function () {
        Route::apiResource('book-categories', BookCategoryController::class)->except(['index', 'show']);
        Route::apiResource('library-books', LibraryBookController::class)->except(['index', 'show']);
        Route::post('book-issues/{bookIssue}/return', [BookIssueController::class, 'returnBook']);
        Route::apiResource('book-issues', BookIssueController::class)->only(['store', 'destroy']);
    });

    // Read Access by Role Groups
    Route::middleware('role:admin,teacher,accountant,librarian')->group(function () {
        Route::apiResource('staff', StaffController::class)->only(['index', 'show']);
    });

    Route::middleware('role:admin,teacher,student,parent,accountant,librarian')->group(function () {
        Route::apiResource('students', StudentController::class)->only(['index', 'show']);
        Route::apiResource('terms', TermController::class)->only(['index', 'show']);
    });

    Route::middleware('role:admin,teacher,student,parent')->group(function () {
        Route::apiResource('academic-years', AcademicYearController::class)->only(['index', 'show']);
        Route::apiResource('grades', GradeController::class)->only(['index', 'show']);
        Route::apiResource('sections', SectionController::class)->only(['index', 'show']);
        Route::apiResource('subjects', SubjectController::class)->only(['index', 'show']);
        Route::apiResource('timetables', TimetableController::class)->only(['index', 'show']);
        Route::apiResource('student-documents', StudentDocumentController::class)->only(['index', 'show']);
        Route::apiResource('attendance', AttendanceController::class)->only(['index', 'show']);
        Route::apiResource('exams', ExamController::class)->only(['index', 'show']);
        Route::apiResource('exam-results', ExamResultController::class)->only(['index', 'show']);
        Route::apiResource('grade-scales', GradeScaleController::class)->only(['index', 'show']);
        Route::apiResource('hostels', HostelController::class)->only(['index', 'show']);
        Route::apiResource('hostel-rooms', HostelRoomController::class)->only(['index', 'show']);
        Route::apiResource('vehicles', VehicleController::class)->only(['index', 'show']);
        Route::apiResource('transport-routes', TransportRouteController::class)->only(['index', 'show']);
        Route::apiResource('transport-assignments', TransportAssignmentController::class)->only(['index', 'show']);
    });

    Route::middleware('role:admin,accountant,student,parent')->group(function () {
        Route::apiResource('fee-types', FeeTypeController::class)->only(['index', 'show']);
        Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);
        Route::apiResource('payments', PaymentController::class)->only(['index', 'show']);
    });

    Route::middleware('role:admin,librarian,teacher,student')->group(function () {
        Route::apiResource('book-categories', BookCategoryController::class)->only(['index', 'show']);
        Route::apiResource('library-books', LibraryBookController::class)->only(['index', 'show']);
        Route::apiResource('book-issues', BookIssueController::class)->only(['index', 'show']);
    });
});
