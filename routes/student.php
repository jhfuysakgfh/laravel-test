<?php

use App\Http\Controllers\DemoVideoController;
use App\Http\Controllers\DemoTestCheckoutController;
use App\Http\Controllers\LiveClassController;
use App\Http\Controllers\LiveClassActivityController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\Student\CurriculumRequestController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\SubjectController;
use App\Http\Controllers\Student\LessonController;
use App\Http\Controllers\Student\ReferralController;
use App\Http\Controllers\SyllabusController;
use Illuminate\Support\Facades\Route;

Route::post('/syllabus-requests', [SyllabusController::class, 'storeRequest'])
    ->middleware('throttle:5,1,syllabus-request')->name('syllabi.store');
Route::get('/curriculum-requests', [CurriculumRequestController::class, 'index'])->name('curriculum-requests.index');
Route::post('/curriculum-requests', [CurriculumRequestController::class, 'store'])
    ->middleware('throttle:8,1,student-curriculum-requests')->name('curriculum-requests.store');
Route::get('/live-classes', [LiveClassController::class, 'index'])->name('live-classes.index');
Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');
Route::post('/live-classes/{liveClass}/attendance/{checkpoint}', [LiveClassActivityController::class, 'checkIn'])->name('live-classes.attendance');
Route::post('/live-class-activities/{activity}/answer', [LiveClassActivityController::class, 'answer'])->name('live-classes.activities.answer');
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

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');
Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
Route::post('/referrals/withdraw', [ReferralController::class, 'withdraw'])->middleware('throttle:3,60')->name('referrals.withdraw');
Route::get('/subjects/{classSubjectId}/chapters', [SubjectController::class, 'chapters'])->name('subjects.chapters');
Route::get('/chapters/{chapterId}/lessons', [LessonController::class, 'index'])->name('chapters.lessons');
Route::get('/lessons/{lessonId}', [LessonController::class, 'show'])->name('lessons.show');
