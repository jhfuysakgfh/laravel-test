<?php


use App\Models\Payment;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\StudentCurriculumRequestController as AdminStudentCurriculumRequestController;
use App\Http\Controllers\Admin\TeachingActivityController;
use App\Http\Controllers\DemoVideoController;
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
        Route::get('/student-curriculum-requests', [AdminStudentCurriculumRequestController::class, 'index'])->name('student-curriculum-requests.index');
        Route::patch('/student-curriculum-requests/{curriculumRequest}', [AdminStudentCurriculumRequestController::class, 'update'])->name('student-curriculum-requests.update');
        Route::get('/demo-videos', [TeachingActivityController::class, 'demoVideos'])->name('demo-videos.index');
        Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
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
        Route::post('/demo-videos/{demoVideo}/subscribe', [DemoVideoController::class, 'subscribe'])->name('demo-videos.subscribe');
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
        Route::get('/live-classes', [LiveClassController::class, 'index'])->name('live-classes.index');
        Route::post('/live-classes', [LiveClassController::class, 'store'])->name('live-classes.store');
        Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');
        Route::patch('/live-classes/{liveClass}/students', [LiveClassController::class, 'updateStudents'])->name('live-classes.students.update');
        Route::get('/live-classes/demo-videos/{demoVideo}/subscribers', [LiveClassController::class, 'subscribers'])->name('live-classes.subscribers');
        Route::patch('/live-classes/{liveClass}/schedule', [LiveClassController::class, 'reschedule'])->name('live-classes.reschedule');
        Route::patch('/live-classes/{liveClass}/cancel', [LiveClassController::class, 'cancel'])->name('live-classes.cancel');
        Route::get('/demo-videos', [DemoVideoController::class, 'index'])->name('demo-videos.index');
        Route::post('/demo-videos', [DemoVideoController::class, 'store'])->name('demo-videos.store');
        Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
        Route::post('/logout', [PortalLoginController::class, 'logout'])->defaults('role', 'teacher')->name('logout');
        Route::get('/dashboard', [NoteController::class, 'index'])->name('dashboard');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
        Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
    });
});
