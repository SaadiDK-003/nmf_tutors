<?php

use App\Http\Controllers\Admin\AdminDirectoryController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AssistantArticleController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BlogPostController as AdminBlogPostController;
use App\Http\Controllers\Admin\ClassAttendanceController;
use App\Http\Controllers\Admin\ClassSessionController as AdminClassSessionController;
use App\Http\Controllers\Admin\CmsFrontPageEditorController;
use App\Http\Controllers\Admin\CmsPageController as AdminCmsPageController;
use App\Http\Controllers\Admin\ContactSubmissionController as AdminContactSubmissionController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\CourseWeeklyScheduleController as AdminCourseWeeklyScheduleController;
use App\Http\Controllers\Admin\CustomFieldController;
use App\Http\Controllers\Admin\DeveloperPortalController;
use App\Http\Controllers\Admin\EmailNotificationSettingsController;
use App\Http\Controllers\Admin\EnrollmentRequestController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Admin\HomeHeroBannerController as AdminHomeHeroBannerController;
use App\Http\Controllers\Admin\HomeTeacherController as AdminHomeTeacherController;
use App\Http\Controllers\Admin\LearningResourceController as AdminLearningResourceController;
use App\Http\Controllers\Admin\PlatformSettingsController;
use App\Http\Controllers\Admin\RegistrationCatalogController;
use App\Http\Controllers\Admin\RegistrationFormController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\StudentApplicationController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\TeacherApplicationController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\Assistant\ConversationController as AssistantConversationController;
use App\Http\Controllers\Assistant\MessageController as AssistantMessageController;
use App\Http\Controllers\Auth\ForceChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\StudentRegistrationController;
use App\Http\Controllers\Auth\TeacherRegistrationController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortalTourController;
use App\Http\Controllers\PublicHomeTeacherController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\PublicTutorController;
use App\Http\Controllers\ResourceLibraryController;
use App\Http\Controllers\SessionJoinController;
use App\Http\Controllers\SessionProgressController;
use App\Http\Controllers\SessionRecordingController;
use App\Http\Controllers\Student\MakeupRequestController;
use App\Http\Controllers\Student\ScheduleController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\Teacher\AvailabilityController as TeacherAvailabilityController;
use App\Http\Controllers\Teacher\ClassSessionController;
use App\Support\FeaturePhase;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (FeaturePhase::publicSiteAvailable()) {
        return app(PublicSiteController::class)->home();
    }

    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('public.site')->group(function () {
    Route::get('/about', fn () => redirect()->route('public.page', 'about'));
    Route::get('/pages/{slug}', [PublicSiteController::class, 'page'])->name('public.page');
    Route::get('/faqs', [PublicSiteController::class, 'faqs'])->name('public.faqs');
    Route::get('/blog', [PublicSiteController::class, 'blogIndex'])->name('public.blog.index');
    Route::get('/blog/{slug}', [PublicSiteController::class, 'blogShow'])->name('public.blog.show');
    Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('public.contact.store');
    Route::get('/teacher-agreement', [PublicSiteController::class, 'teacherAgreement'])
        ->name('public.teacher-agreement');

    Route::get('/teachers', [PublicHomeTeacherController::class, 'index'])->name('public.teachers.index');

    Route::middleware('feature.phase:3')->group(function () {
        // Public tutor discovery is hidden; keep named routes redirecting so old links don't 404.
        Route::redirect('/tutors', '/')->name('public.tutors.index');
        Route::get('/tutors/{tutor}', fn () => redirect('/'))->name('public.tutors.show');
        Route::post('/tutors/enroll', [PublicTutorController::class, 'storeRequest'])
            ->middleware('throttle:5,1')
            ->name('public.tutors.enroll');
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::middleware('feature.phase:3')->group(function () {
        Route::get('/register/teacher', [TeacherRegistrationController::class, 'create'])->name('register.teacher');
        Route::post('/register/teacher', [TeacherRegistrationController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('register.teacher.store');
        Route::get('/register/student', [StudentRegistrationController::class, 'create'])->name('register.student');
        Route::post('/register/student', [StudentRegistrationController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('register.student.store');
    });

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/force-change-password', [ForceChangePasswordController::class, 'edit'])
        ->name('password.force-change');
    Route::post('/force-change-password', [ForceChangePasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.force-change.store');

    Route::middleware('throttle:20,1')->prefix('assistant')->name('assistant.')->group(function () {
        Route::post('/conversations', [AssistantConversationController::class, 'store'])->name('conversations.store');
        Route::get('/conversations/{conversation}', [AssistantConversationController::class, 'show'])->name('conversations.show');
        Route::delete('/conversations/{conversation}', [AssistantConversationController::class, 'destroy'])->name('conversations.destroy');
        Route::post('/conversations/{conversation}/messages', [AssistantMessageController::class, 'store'])->name('messages.store');
    });
});

Route::middleware(['auth', 'active', 'password.current'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/sessions/{session}/join', SessionJoinController::class)->name('sessions.join');

    // Hidden developer role + DEV_PORTAL_EMAILS allowlist (additive; does not replace Super Admin settings).
    Route::middleware('developer.portal')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/developer', [DeveloperPortalController::class, 'show'])->name('developer.show');
        Route::post('/developer/settings', [DeveloperPortalController::class, 'updateSettings'])->name('developer.settings');
        Route::post('/developer/email-notifications', [DeveloperPortalController::class, 'updateEmailNotifications'])->name('developer.email-notifications');
        Route::post('/developer/test-mail', [DeveloperPortalController::class, 'sendTestMail'])->name('developer.test-mail');
        Route::post('/developer/clear-early-joins', [DeveloperPortalController::class, 'clearEarlyTeacherJoins'])->name('developer.clear-early-joins');
    });

    Route::post('/portal-tour/complete', [PortalTourController::class, 'complete'])
        ->middleware(['role:teacher,student', 'throttle:20,1'])
        ->name('portal-tour.complete');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::middleware('feature.phase:3')->group(function () {
        Route::get('/resources', [ResourceLibraryController::class, 'index'])->name('resources.index');
        Route::get('/resources/{resource}/download', [ResourceLibraryController::class, 'download'])->name('resources.download');

        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
        Route::get('/assignments/{assignment}/attachment', [AssignmentController::class, 'downloadAttachment'])->name('assignments.attachment.download');
        Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::post('/assignments/{assignment}/close', [AssignmentController::class, 'close'])->name('assignments.close');
        Route::post('/assignments/{assignment}/reopen', [AssignmentController::class, 'reopen'])->name('assignments.reopen');
        Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::post('/assignments/{assignment}/submit', [AssignmentController::class, 'submit'])->name('assignments.submit');
        Route::get('/assignments/{assignment}/submissions/{submission}/file', [AssignmentController::class, 'downloadSubmission'])->name('assignments.submissions.download');
        Route::post('/assignments/{assignment}/submissions/{submission}/feedback', [AssignmentController::class, 'feedback'])->name('assignments.feedback');

        Route::get('/progress', [SessionProgressController::class, 'index'])->name('progress.index');
        Route::get('/progress/{session}', [SessionProgressController::class, 'show'])->name('progress.show');
        Route::put('/progress/{session}', [SessionProgressController::class, 'updateProgress'])->name('progress.update');
        Route::post('/progress/{session}/attendance', [SessionProgressController::class, 'updateAttendance'])->name('progress.attendance');
        Route::post('/progress/{session}/attendance-prompt/dismiss', [SessionProgressController::class, 'dismissAttendancePrompt'])->name('progress.attendance-prompt.dismiss');
        Route::post('/progress/{session}/recordings', [SessionRecordingController::class, 'store'])->name('progress.recordings.store');
        Route::delete('/progress/{session}/recordings/{recording}', [SessionRecordingController::class, 'destroy'])->name('progress.recordings.destroy');

        Route::middleware('role:admin,teacher')->group(function () {
            Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
            Route::get('/support/{ticket}', [SupportTicketController::class, 'show'])->name('support.show');
            Route::post('/support', [SupportTicketController::class, 'store'])->name('support.store');
            Route::post('/support/{ticket}/messages', [SupportTicketController::class, 'storeMessage'])->name('support.messages.store');
            Route::put('/support/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('support.status');
        });
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/exports', ExportController::class)->name('exports');

        Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');

        Route::get('/admins', [AdminDirectoryController::class, 'index'])->name('admins.index');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::get('/users/{user}/cv', [AdminUserController::class, 'downloadCv'])->name('users.cv');
        Route::get('/users/{user}/photo', [AdminUserController::class, 'downloadPhoto'])->name('users.photo');
        Route::post('/users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses.index');
        Route::post('/courses', [AdminCourseController::class, 'store'])->name('courses.store');
        Route::get('/courses/{course}/sessions', [AdminCourseController::class, 'sessions'])->name('courses.sessions');
        Route::put('/courses/{course}', [AdminCourseController::class, 'update'])->name('courses.update');
        Route::put('/courses/{course}/weekly-schedule', [AdminCourseWeeklyScheduleController::class, 'upsert'])->name('courses.weekly-schedule.upsert');
        Route::post('/courses/{course}/split', [AdminCourseController::class, 'split'])->name('courses.split');
        Route::delete('/courses/{course}', [AdminCourseController::class, 'destroy'])->name('courses.destroy');

        Route::get('/sessions', [AdminClassSessionController::class, 'index'])->name('sessions.index');
        Route::post('/sessions', [AdminClassSessionController::class, 'store'])->name('sessions.store');
        Route::put('/sessions/{session}', [AdminClassSessionController::class, 'update'])->name('sessions.update');

        Route::middleware('admin.capability:settings')->group(function () {
            Route::get('/settings', [PlatformSettingsController::class, 'edit'])->name('settings.edit');
            Route::post('/settings', [PlatformSettingsController::class, 'update'])->name('settings.update');
            Route::get('/email-notifications', [EmailNotificationSettingsController::class, 'edit'])->name('email-notifications.edit');
            Route::post('/email-notifications', [EmailNotificationSettingsController::class, 'update'])->name('email-notifications.update');
            Route::get('/assistant-articles', [AssistantArticleController::class, 'index'])->name('assistant-articles.index');
            Route::post('/assistant-articles', [AssistantArticleController::class, 'store'])->name('assistant-articles.store');
            Route::put('/assistant-articles/{assistantArticle}', [AssistantArticleController::class, 'update'])->name('assistant-articles.update');
            Route::delete('/assistant-articles/{assistantArticle}', [AssistantArticleController::class, 'destroy'])->name('assistant-articles.destroy');
        });

        Route::get('/system-health', [SystemHealthController::class, 'show'])
            ->middleware('admin.capability:system')
            ->name('system-health.show');

        Route::middleware(['feature.phase:2', 'admin.capability:fields'])->group(function () {
            Route::get('/custom-fields', [CustomFieldController::class, 'index'])->name('custom-fields.index');
            Route::post('/custom-fields', [CustomFieldController::class, 'store'])->name('custom-fields.store');
            Route::put('/custom-fields/{customField}', [CustomFieldController::class, 'update'])->name('custom-fields.update');
            Route::delete('/custom-fields/{customField}', [CustomFieldController::class, 'destroy'])->name('custom-fields.destroy');
            Route::post('/custom-fields/reorder', [CustomFieldController::class, 'reorder'])->name('custom-fields.reorder');

            Route::get('/registration-forms', [RegistrationFormController::class, 'edit'])->name('registration-forms.edit');
            Route::put('/registration-forms/{registrationFormField}', [RegistrationFormController::class, 'update'])->name('registration-forms.update');
            Route::delete('/registration-forms/{registrationFormField}', [RegistrationFormController::class, 'destroy'])->name('registration-forms.destroy');
            Route::post('/registration-forms/reorder', [RegistrationFormController::class, 'reorder'])->name('registration-forms.reorder');
            Route::post('/registration-forms/attach', [RegistrationFormController::class, 'attach'])->name('registration-forms.attach');

            Route::get('/registration-catalogs', [RegistrationCatalogController::class, 'edit'])->name('registration-catalogs.edit');
            Route::post('/registration-catalogs/options', [RegistrationCatalogController::class, 'storeOption'])->name('registration-catalogs.options.store');
            Route::put('/registration-catalogs/options/{option}', [RegistrationCatalogController::class, 'updateOption'])->name('registration-catalogs.options.update');
            Route::delete('/registration-catalogs/options/{option}', [RegistrationCatalogController::class, 'destroyOption'])->name('registration-catalogs.options.destroy');
            Route::post('/registration-catalogs/programmes', [RegistrationCatalogController::class, 'storeProgramme'])->name('registration-catalogs.programmes.store');
            Route::put('/registration-catalogs/programmes/{programme}', [RegistrationCatalogController::class, 'updateProgramme'])->name('registration-catalogs.programmes.update');
            Route::delete('/registration-catalogs/programmes/{programme}', [RegistrationCatalogController::class, 'destroyProgramme'])->name('registration-catalogs.programmes.destroy');
            Route::post('/registration-catalogs/levels', [RegistrationCatalogController::class, 'storeLevel'])->name('registration-catalogs.levels.store');
            Route::put('/registration-catalogs/levels/{level}', [RegistrationCatalogController::class, 'updateLevel'])->name('registration-catalogs.levels.update');
            Route::delete('/registration-catalogs/levels/{level}', [RegistrationCatalogController::class, 'destroyLevel'])->name('registration-catalogs.levels.destroy');
        });

        Route::middleware('feature.phase:3')->group(function () {
            Route::get('/teacher-applications', [TeacherApplicationController::class, 'index'])->name('teacher-applications.index');
            Route::post('/teacher-applications/{user}/approve', [TeacherApplicationController::class, 'approve'])->name('teacher-applications.approve');
            Route::post('/teacher-applications/{user}/reject', [TeacherApplicationController::class, 'reject'])->name('teacher-applications.reject');

            Route::get('/student-applications', [StudentApplicationController::class, 'index'])->name('student-applications.index');
            Route::post('/student-applications/{user}/approve', [StudentApplicationController::class, 'approve'])->name('student-applications.approve');
            Route::post('/student-applications/{user}/reject', [StudentApplicationController::class, 'reject'])->name('student-applications.reject');
            Route::put('/student-applications/{user}/notification-email', [StudentApplicationController::class, 'updateNotificationEmail'])->name('student-applications.notification-email');

            Route::get('/enrollment-requests', [EnrollmentRequestController::class, 'index'])->name('enrollment-requests.index');
            Route::put('/enrollment-requests/{enrollmentRequest}', [EnrollmentRequestController::class, 'update'])->name('enrollment-requests.update');

            Route::get('/resources', [AdminLearningResourceController::class, 'index'])->name('resources.index');
            Route::post('/resources', [AdminLearningResourceController::class, 'store'])->name('resources.store');
            Route::put('/resources/{resource}', [AdminLearningResourceController::class, 'update'])->name('resources.update');
            Route::delete('/resources/{resource}', [AdminLearningResourceController::class, 'destroy'])->name('resources.destroy');

            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/class-attendance', [ClassAttendanceController::class, 'index'])->name('class-attendance.index');
            Route::put('/class-attendance/sessions/{session}/teacher', [ClassAttendanceController::class, 'updateTeacherAttendance'])
                ->name('class-attendance.teacher.update');
            Route::get('/audit-logs', [AuditLogController::class, 'index'])
                ->middleware('admin.capability:audit')
                ->name('audit-logs.index');
        });

        Route::middleware(['feature.phase:2', 'public.site'])->group(function () {
            Route::get('/cms/contacts', [AdminContactSubmissionController::class, 'index'])->name('cms.contacts.index');
            Route::post('/cms/contacts/{contactSubmission}/read', [AdminContactSubmissionController::class, 'markRead'])->name('cms.contacts.read');
            Route::delete('/cms/contacts/{contactSubmission}', [AdminContactSubmissionController::class, 'destroy'])->name('cms.contacts.destroy');
        });

        Route::middleware(['feature.phase:2', 'admin.capability:cms', 'public.site'])->prefix('cms')->name('cms.')->group(function () {
            Route::put('/front-pages/{slug}', [CmsFrontPageEditorController::class, 'update'])->name('front-pages.update');
            Route::post('/front-pages/{slug}/image', [CmsFrontPageEditorController::class, 'uploadImage'])->name('front-pages.image');

            Route::get('/hero-banners', [AdminHomeHeroBannerController::class, 'edit'])->name('hero-banners.edit');
            Route::post('/hero-banners', [AdminHomeHeroBannerController::class, 'update'])->name('hero-banners.update');

            Route::get('/pages', [AdminCmsPageController::class, 'index'])->name('pages.index');
            Route::post('/pages', [AdminCmsPageController::class, 'store'])->name('pages.store');
            Route::put('/pages/{cmsPage}', [AdminCmsPageController::class, 'update'])->name('pages.update');
            Route::delete('/pages/{cmsPage}', [AdminCmsPageController::class, 'destroy'])->name('pages.destroy');

            Route::get('/faqs', [AdminFaqController::class, 'index'])->name('faqs.index');
            Route::post('/faqs', [AdminFaqController::class, 'store'])->name('faqs.store');
            Route::put('/faqs/{faq}', [AdminFaqController::class, 'update'])->name('faqs.update');
            Route::delete('/faqs/{faq}', [AdminFaqController::class, 'destroy'])->name('faqs.destroy');

            Route::get('/testimonials', [AdminTestimonialController::class, 'index'])->name('testimonials.index');
            Route::post('/testimonials', [AdminTestimonialController::class, 'store'])->name('testimonials.store');
            Route::post('/testimonials/reorder', [AdminTestimonialController::class, 'reorder'])->name('testimonials.reorder');
            Route::put('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update'])->name('testimonials.update');
            Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy'])->name('testimonials.destroy');

            Route::get('/teachers', [AdminHomeTeacherController::class, 'index'])->name('teachers.index');
            Route::post('/teachers', [AdminHomeTeacherController::class, 'store'])->name('teachers.store');
            Route::post('/teachers/reorder', [AdminHomeTeacherController::class, 'reorder'])->name('teachers.reorder');
            Route::post('/teachers/{homeTeacher}/create-account', [AdminHomeTeacherController::class, 'createAccount'])->name('teachers.create-account');
            Route::put('/teachers/{homeTeacher}', [AdminHomeTeacherController::class, 'update'])->name('teachers.update');
            Route::delete('/teachers/{homeTeacher}', [AdminHomeTeacherController::class, 'destroy'])->name('teachers.destroy');

            Route::get('/blog', [AdminBlogPostController::class, 'index'])->name('blog.index');
            Route::post('/blog', [AdminBlogPostController::class, 'store'])->name('blog.store');
            Route::put('/blog/{blogPost}', [AdminBlogPostController::class, 'update'])->name('blog.update');
            Route::delete('/blog/{blogPost}', [AdminBlogPostController::class, 'destroy'])->name('blog.destroy');
        });
    });

    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/sessions', [ClassSessionController::class, 'index'])->name('sessions.index');
        Route::put('/sessions/{session}', [ClassSessionController::class, 'update'])->name('sessions.update');

        Route::get('/availability', [TeacherAvailabilityController::class, 'edit'])->name('availability.edit');
        Route::put('/availability', [TeacherAvailabilityController::class, 'update'])->name('availability.update');

        Route::middleware('feature.phase:3')->group(function () {
            Route::get('/resources', [AdminLearningResourceController::class, 'index'])->name('resources.index');
            Route::post('/resources', [AdminLearningResourceController::class, 'store'])->name('resources.store');
            Route::put('/resources/{resource}', [AdminLearningResourceController::class, 'update'])->name('resources.update');
            Route::delete('/resources/{resource}', [AdminLearningResourceController::class, 'destroy'])->name('resources.destroy');
        });
    });

    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/schedule', ScheduleController::class)->name('schedule');
        Route::post('/sessions/{session}/makeup-request', [MakeupRequestController::class, 'store'])
            ->name('sessions.makeup-request');
    });
});
