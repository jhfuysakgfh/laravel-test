<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\AccountDirectoryController;
use App\Http\Controllers\Admin\StudentCurriculumRequestController as AdminStudentCurriculumRequestController;
use App\Http\Controllers\Admin\TeachingActivityController;
use App\Http\Controllers\DemoVideoController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\LiveClassController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\TeacherPayoutController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
Route::get('/teachers', AccountDirectoryController::class)->defaults('role', 'teacher')->name('teachers.index');
Route::get('/students', AccountDirectoryController::class)->defaults('role', 'student')->name('students.index');
Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index');
Route::patch('/earnings/fees', [EarningsController::class, 'updateFees'])->name('earnings.fees');
Route::get('/payouts', [TeacherPayoutController::class, 'admin'])->name('payouts.index');
Route::get('/referral-withdrawals', [\App\Http\Controllers\Admin\ReferralWithdrawalController::class, 'index'])->name('referral-withdrawals.index');
Route::patch('/referral-withdrawals/{withdrawal}', [\App\Http\Controllers\Admin\ReferralWithdrawalController::class, 'update'])->whereNumber('withdrawal')->name('referral-withdrawals.update');
Route::post('/payouts', [TeacherPayoutController::class, 'saveStatement'])->name('payouts.store');
Route::put('/payouts/{payout}', [TeacherPayoutController::class, 'saveStatement'])->whereNumber('payout')->name('payouts.edit');
Route::patch('/payouts/{payout}', [TeacherPayoutController::class, 'updateStatement'])->whereNumber('payout')->name('payouts.update');
Route::post('/payout-accounts/{teacher}/details', [TeacherPayoutController::class, 'revealAccount'])->whereNumber('teacher')
    ->middleware('throttle:8,1,payout-account-details')->name('payout-accounts.details');
Route::patch('/payout-accounts/{teacher}', [TeacherPayoutController::class, 'reviewAccount'])->whereNumber('teacher')->name('payout-accounts.review');
Route::get('/student-curriculum-requests', [AdminStudentCurriculumRequestController::class, 'index'])->name('student-curriculum-requests.index');
Route::post('/student-curriculum-requests', [AdminStudentCurriculumRequestController::class, 'store'])->name('student-curriculum-requests.store');
Route::patch('/student-curriculum-requests/{curriculumRequest}', [AdminStudentCurriculumRequestController::class, 'update'])->name('student-curriculum-requests.update');
Route::get('/demo-videos', [TeachingActivityController::class, 'demoVideos'])->name('demo-videos.index');
Route::delete('/demo-videos/{demoVideo}', \App\Http\Controllers\Admin\DeleteDemoVideoController::class)->name('demo-videos.destroy');
Route::patch('/demo-videos/{demoVideo}/approve', [TeachingActivityController::class, 'approveDemoVideo'])->name('demo-videos.approve');
Route::patch('/demo-videos/{demoVideo}/reject', [TeachingActivityController::class, 'rejectDemoVideo'])->name('demo-videos.reject');
Route::get('/demo-videos/{demoVideo}/play', [DemoVideoController::class, 'play'])->name('demo-videos.play');
Route::get('/demo-videos/{demoVideo}/stream/{asset}', [DemoVideoController::class, 'stream'])
    ->where('asset', 'master\.m3u8|v[0-3]/(?:index\.m3u8|segment_[0-9]{5,}\.ts)')->name('demo-videos.stream');
Route::get('/live-classes', [TeachingActivityController::class, 'liveClasses'])->name('live-classes.index');
Route::get('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->name('live-classes.join');

Route::get('/books', fn () => redirect()->route('admin.notes.index'))->name('books.index');
Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
Route::post('/notes', [NoteController::class, 'storeForAdmin'])->name('notes.store');
Route::get('/notes/{note}/preview', [NoteController::class, 'preview'])->name('notes.preview');
Route::get('/notes/{note}/download', [NoteController::class, 'download'])->name('notes.download');
