<?php


use App\Models\Payment;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\StudentCurriculumRequestController as AdminStudentCurriculumRequestController;
use App\Http\Controllers\Admin\TeachingActivityController;
use App\Http\Controllers\DemoVideoController;
use App\Http\Controllers\DemoTestCheckoutController;
use App\Http\Controllers\ClassChatController;
use App\Http\Controllers\DemoVideoUploadController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\LiveClassController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\PortalLoginController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\Student\CurriculumRequestController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\SubjectController;
use App\Http\Controllers\Student\LessonController;
use App\Http\Middleware\TeacherMiddleware;

require __DIR__.'/marketplace.php';

foreach (['student' => 'student', 'teacher' => TeacherMiddleware::class] as $role => $middleware) {
    Route::prefix($role.'/class-chats')->name($role.'.class-chats.')->middleware($middleware)
        ->controller(ClassChatController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/images/{message}', 'image')->whereNumber('message')->name('image');
            Route::get('/documents/{message}', 'document')->whereNumber('message')->name('document');
            Route::get('/{teacher}/{class}', 'show')->whereNumber(['teacher', 'class'])->name('show');
            Route::get('/{teacher}/{class}/updates', 'updates')->whereNumber(['teacher', 'class'])->name('updates');
            Route::post('/{teacher}/{class}/messages', 'store')->whereNumber(['teacher', 'class'])
                ->middleware('throttle:30,1,class-chat')->name('store');
        });
}

Route::get('/', function () {
    return view('home');
});

foreach (['student', 'teacher', 'admin'] as $role) {
    Route::prefix($role)->name($role.'.')->group(function () use ($role) {
        Route::get('/login', [PortalLoginController::class, 'show'])
            ->defaults('role', $role)->name('login');
        Route::post('/login', [PortalLoginController::class, 'login'])
            ->defaults('role', $role)->middleware('throttle:15,1,portal-login')->name('login.submit');
    });
}

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])
        ->middleware('throttle:5,1')->name('register.submit');
});

foreach (['student', 'teacher'] as $role) {
    Route::prefix($role)->name($role.'.')->middleware('guest')->group(function () use ($role) {
        Route::get('/register', [RegistrationController::class, 'create'])
            ->defaults('accountRole', $role)->name('register');
        Route::post('/register', [RegistrationController::class, 'store'])
            ->defaults('accountRole', $role)->middleware('throttle:5,1')->name('register.submit');
    });
}

if (app()->environment('local')) {
    Route::view('/test', 'welcometest');
    Route::get('/payment-test/{id}', function ($id) {
        $payment = Payment::findOrFail($id);

        return view('payment-test', compact('payment'));
    });
}


Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin')->group(function () {
        Route::post('/logout', [PortalLoginController::class, 'logout'])->defaults('role', 'admin')->name('logout');
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index');
        Route::patch('/earnings/fees', [EarningsController::class, 'updateFees'])->name('earnings.fees');
        Route::get('/student-curriculum-requests', [AdminStudentCurriculumRequestController::class, 'index'])->name('student-curriculum-requests.index');
        Route::patch('/student-curriculum-requests/{curriculumRequest}', [AdminStudentCurriculumRequestController::class, 'update'])->name('student-curriculum-requests.update');
        Route::get('/demo-videos', [TeachingActivityController::class, 'demoVideos'])->name('demo-videos.index');
        Route::patch('/demo-videos/{demoVideo}/approve', [TeachingActivityController::class, 'approveDemoVideo'])->name('demo-videos.approve');
        Route::patch('/demo-videos/{demoVideo}/reject', [TeachingActivityController::class, 'rejectDemoVideo'])->name('demo-videos.reject');
        Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
        Route::get('/demo-videos/{demoVideo}/stream/{asset}', [DemoVideoController::class, 'stream'])
            ->where('asset', 'master\.m3u8|v[0-3]/(?:index\.m3u8|segment_[0-9]{5,}\.ts)')->name('demo-videos.stream');
        Route::get('/live-classes', [TeachingActivityController::class, 'liveClasses'])->name('live-classes.index');
        Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');

        Route::get('/books', fn () => redirect()->route('admin.notes.index'))->name('books.index');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
    });

});

// Student Authentication Routes
Route::prefix('student')->name('student.')->group(function () {

    Route::middleware('student')->group(function () {
        Route::get('/curriculum-requests', [CurriculumRequestController::class, 'index'])->name('curriculum-requests.index');
        Route::post('/curriculum-requests', [CurriculumRequestController::class, 'store'])
            ->middleware('throttle:8,1,student-curriculum-requests')->name('curriculum-requests.store');
        Route::get('/live-classes', [LiveClassController::class, 'index'])->name('live-classes.index');
        Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');
        Route::get('/demo-videos', [DemoVideoController::class, 'index'])->name('demo-videos.index');
        Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
        Route::get('/demo-videos/{demoVideo}/stream/{asset}', [DemoVideoController::class, 'stream'])
            ->where('asset', 'master\.m3u8|v[0-3]/(?:index\.m3u8|segment_[0-9]{5,}\.ts)')->name('demo-videos.stream');
        Route::post('/demo-videos/{demoVideo}/subscribe', [DemoVideoController::class, 'subscribe'])->name('demo-videos.subscribe');
        Route::get('/demo-videos/{demoVideo}/checkout', [DemoTestCheckoutController::class, 'show'])->name('demo-videos.checkout');
        Route::post('/demo-videos/{demoVideo}/checkout/order', [DemoTestCheckoutController::class, 'order'])
            ->middleware('throttle:10,1')->name('demo-videos.test-order');
        Route::post('/demo-videos/{demoVideo}/checkout/verify', [DemoTestCheckoutController::class, 'verify'])
            ->middleware('throttle:20,1')->name('demo-videos.test-verify');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
        Route::post('/logout', [PortalLoginController::class, 'logout'])->defaults('role', 'student')->name('logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/subjects/{classSubjectId}/chapters', [SubjectController::class, 'chapters'])->name('subjects.chapters');
        Route::get('/chapters/{chapterId}/lessons', [LessonController::class, 'index'])->name('chapters.lessons');
        Route::get('/lessons/{lessonId}', [LessonController::class, 'show'])->name('lessons.show');
    });

});

Route::prefix('teacher')->name('teacher.')->group(function () {
    Route::middleware(TeacherMiddleware::class)->group(function () {
        Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index');
        Route::get('/live-classes', [LiveClassController::class, 'index'])->name('live-classes.index');
        Route::post('/live-classes', [LiveClassController::class, 'store'])->name('live-classes.store');
        Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');
        Route::patch('/live-classes/{liveClass}/schedule', [LiveClassController::class, 'reschedule'])->name('live-classes.reschedule');
        Route::patch('/live-classes/{liveClass}/cancel', [LiveClassController::class, 'cancel'])->name('live-classes.cancel');
        Route::get('/demo-videos', [DemoVideoController::class, 'index'])->name('demo-videos.index');
        Route::post('/demo-videos', [DemoVideoController::class, 'store'])->name('demo-videos.store');
        Route::post('/demo-video-uploads', [DemoVideoUploadController::class, 'start'])
            ->middleware('throttle:12,1')->name('demo-video-uploads.start');
        Route::post('/demo-video-uploads/{uploadId}/chunks/{index}', [DemoVideoUploadController::class, 'chunk'])
            ->whereUuid('uploadId')->where('index', '[0-9]{1,3}')->name('demo-video-uploads.chunk');
        Route::post('/demo-video-uploads/{uploadId}/finish', [DemoVideoUploadController::class, 'finish'])
            ->whereUuid('uploadId')->name('demo-video-uploads.finish');
        Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
        Route::get('/demo-videos/{demoVideo}/stream/{asset}', [DemoVideoController::class, 'stream'])
            ->where('asset', 'master\.m3u8|v[0-3]/(?:index\.m3u8|segment_[0-9]{5,}\.ts)')->name('demo-videos.stream');
        Route::post('/logout', [PortalLoginController::class, 'logout'])->defaults('role', 'teacher')->name('logout');
        Route::get('/dashboard', [NoteController::class, 'index'])->name('dashboard');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
        Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
    });
});
