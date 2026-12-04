<?php

use App\Http\Controllers\MarketplaceController;
use App\Http\Middleware\TeacherMiddleware;
use Illuminate\Support\Facades\Route;

foreach (['admin' => 'admin', 'teacher' => TeacherMiddleware::class, 'student' => 'student'] as $role => $middleware) {
    Route::prefix("$role/marketplace")->name("$role.marketplace.")->middleware($middleware)
        ->controller(MarketplaceController::class)->group(function () use ($role) {
            Route::get('/', 'index')->name('index');
            Route::get('/sessions/{session}/join', 'meeting')->whereNumber('session')->name('meeting');
            Route::get('/resources/{resource}', 'resource')->whereNumber('resource')->name('resource');

            if ($role === 'admin') {
                Route::post('/curricula', 'curriculum')->name('curriculum');
                Route::post('/curriculum-requests/{proposal}', 'reviewCurriculum')->whereNumber('proposal')->name('review-curriculum');
                Route::post('/courses/{course}/review', 'reviewCourse')->whereNumber('course')->name('review-course');
                Route::post('/resources/{resource}/review', 'reviewResource')->whereNumber('resource')->name('review-resource');
                Route::post('/payments/{payment}/refund-review', 'reviewRefund')->whereNumber('payment')->name('review-refund');
            }

            if ($role === 'teacher') {
                Route::post('/courses', 'course')->name('course');
                Route::post('/curriculum-requests', 'requestCurriculum')->name('request-curriculum');
                Route::post('/courses/{course}/batches', 'batch')->whereNumber('course')->name('batch');
                Route::post('/courses/{course}/resources', 'upload')->whereNumber('course')->name('upload');
                Route::post('/batches/{batch}/schedule', 'schedule')->whereNumber('batch')->name('schedule');
                Route::post('/sessions/{session}/cancel', 'cancel')->whereNumber('session')->name('cancel');
                Route::post('/sessions/{session}/complete', 'complete')->whereNumber('session')->name('complete');
            }

            if ($role === 'student') {
                Route::post('/preferences', 'preferences')->name('preferences');
                Route::get('/payments/{payment}/receipt', 'receipt')->whereNumber('payment')->name('receipt');
                Route::post('/payments/{payment}/refund-request', 'requestRefund')->whereNumber('payment')->name('request-refund');
                Route::post('/batches/{batch}/checkout', 'checkout')->whereNumber('batch')->middleware('throttle:10,1')->name('checkout');
            }
        });
}
