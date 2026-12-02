<?php


use App\Models\Payment;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\TeachingActivityController;
use App\Http\Controllers\DemoVideoController;
use App\Http\Controllers\LiveClassController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\Student\AuthController as StudentAuthController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\SubjectController;
use App\Http\Controllers\Student\LessonController;
use App\Http\Controllers\Teacher\AuthController as TeacherAuthController;
use App\Http\Middleware\TeacherMiddleware;

Route::get('/', function () {
    return view('home');
});

if (app()->environment('local')) {
    Route::view('/test', 'welcometest');
    Route::get('/payment-test/{id}', function ($id) {
        $payment = Payment::findOrFail($id);

        return view('payment-test', compact('payment'));
    });
}


Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/demo-videos', [TeachingActivityController::class, 'demoVideos'])->name('demo-videos.index');
        Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
        Route::get('/live-classes', [TeachingActivityController::class, 'liveClasses'])->name('live-classes.index');
        Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');

        Route::get('/books', fn () => redirect()->route('admin.notes.index'))->name('books.index');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
        Route::get('/accounts', [AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::get('/teachers', fn () => redirect()->route('admin.accounts.create', ['role' => 'teacher']))->name('teachers.index');
        Route::get('/students', fn () => redirect()->route('admin.accounts.create', ['role' => 'student']))->name('students.index');
    });

});

// Student Authentication Routes
Route::prefix('student')->name('student.')->group(function () {

    Route::get('/login', [StudentAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [StudentAuthController::class, 'login'])
        ->name('login.submit');

    Route::middleware('student')->group(function () {
        Route::get('/live-classes', [LiveClassController::class, 'index'])->name('live-classes.index');
        Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');
        Route::get('/demo-videos', [DemoVideoController::class, 'index'])->name('demo-videos.index');
        Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
        Route::post('/demo-videos/{demoVideo}/subscribe', [DemoVideoController::class, 'subscribe'])->name('demo-videos.subscribe');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
        Route::post('/logout', [StudentAuthController::class, 'logout'])
            ->name('logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/subjects/{classSubjectId}/chapters', [SubjectController::class, 'chapters'])->name('subjects.chapters');
        Route::get('/chapters/{chapterId}/lessons', [LessonController::class, 'index'])->name('chapters.lessons');
        Route::get('/lessons/{lessonId}', [LessonController::class, 'show'])->name('lessons.show');
    });

});

Route::prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/login', [TeacherAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [TeacherAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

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
        Route::post('/logout', [TeacherAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [NoteController::class, 'index'])->name('dashboard');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
        Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
    });
});
