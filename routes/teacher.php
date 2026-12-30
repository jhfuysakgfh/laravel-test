<?php

use App\Http\Controllers\DemoVideoController;
use App\Http\Controllers\DemoVideoUploadController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\GoogleCalendarConnectionController;
use App\Http\Controllers\LiveClassController;
use App\Http\Controllers\LiveClassActivityController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\Student\ReferralController;
use App\Http\Controllers\Student\CurriculumRequestController;
use App\Http\Controllers\SyllabusController;
use App\Http\Controllers\TeacherPayoutController;
use Illuminate\Support\Facades\Route;

Route::get('/student-curriculum-requests', [CurriculumRequestController::class, 'teacherIndex'])
    ->name('student-curriculum-requests.index');
Route::post('/google-calendar/connect', [GoogleCalendarConnectionController::class, 'connect'])
    ->middleware('throttle:10,1,google-calendar-connect')->name('google-calendar.connect');
Route::get('/google-calendar/callback', [GoogleCalendarConnectionController::class, 'callback'])
    ->middleware('throttle:20,1,google-calendar-callback')->name('google-calendar.callback');
Route::put('/demo-videos/{demoVideo}/syllabus', [SyllabusController::class, 'storeDemo'])
    ->middleware('throttle:10,1,demo-syllabus')->name('demo-videos.syllabus.store');
Route::delete('/demo-videos/{demoVideo}/syllabus', [SyllabusController::class, 'removeDemo'])->name('demo-videos.syllabus.remove');
Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index');
Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
Route::post('/referrals/withdraw', [ReferralController::class, 'withdraw'])->middleware('throttle:3,60')->name('referrals.withdraw');
Route::get('/payouts', [TeacherPayoutController::class, 'teacher'])->name('payouts.index');
Route::put('/payout-account', [TeacherPayoutController::class, 'saveAccount'])
    ->middleware('throttle:8,1,payout-account-save')->name('payout-accounts.save');
Route::get('/live-classes', [LiveClassController::class, 'index'])->name('live-classes.index');
Route::post('/live-classes', [LiveClassController::class, 'store'])->name('live-classes.store');
Route::post('/live-classes/{liveClass}/activities', [LiveClassActivityController::class, 'store'])->name('live-classes.activities.store');
Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');
Route::patch('/live-classes/{liveClass}/schedule', [LiveClassController::class, 'reschedule'])->name('live-classes.reschedule');
Route::patch('/live-classes/{liveClass}/cancel', [LiveClassController::class, 'cancel'])->name('live-classes.cancel');
Route::get('/demo-videos', [DemoVideoController::class, 'index'])->name('demo-videos.index');
Route::post('/demo-videos', [DemoVideoController::class, 'store'])->name('demo-videos.store');
Route::patch('/demo-videos/{demoVideo}/media', [DemoVideoController::class, 'replace'])->name('demo-videos.replace');
Route::post('/demo-video-uploads', [DemoVideoUploadController::class, 'start'])
    ->middleware('throttle:12,1')->name('demo-video-uploads.start');
Route::post('/demo-video-uploads/{uploadId}/chunks/{index}', [DemoVideoUploadController::class, 'chunk'])
    ->whereUuid('uploadId')->where('index', '[0-9]{1,3}')->name('demo-video-uploads.chunk');
Route::post('/demo-video-uploads/{uploadId}/finish', [DemoVideoUploadController::class, 'finish'])
    ->whereUuid('uploadId')->name('demo-video-uploads.finish');
Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
Route::get('/demo-videos/{demoVideo}/stream/{asset}', [DemoVideoController::class, 'stream'])
    ->where('asset', 'master\.m3u8|v[0-3]/(?:index\.m3u8|segment_[0-9]{5,}\.ts)')->name('demo-videos.stream');
Route::get('/dashboard', [NoteController::class, 'index'])->name('dashboard');
Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
Route::post('/note-folders', [NoteController::class, 'createFolder'])->name('note-folders.store');
Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
