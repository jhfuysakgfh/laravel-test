<?php

use App\Http\Controllers\ClassChatController;
use App\Http\Controllers\LiveClassContactAlertController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\PortalLoginController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SyllabusController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home', [
        'classes' => \App\Models\AcademicClass::with('board')->where('is_active', true)
            ->orderBy('grade_number')->orderBy('id')->get(),
    ]);
});

Route::get('/refer-earn', [\App\Http\Controllers\PublicReferralController::class, 'index'])->name('refer-earn');
Route::post('/refer-earn/code', [\App\Http\Controllers\PublicReferralController::class, 'sendCode'])
    ->middleware('throttle:5,1,public-referral-code')->name('refer-earn.code');
Route::post('/refer-earn/verify', [\App\Http\Controllers\PublicReferralController::class, 'verifyEmail'])
    ->middleware('throttle:10,1,public-referral-claim')->name('refer-earn.claim');
Route::post('/refer-earn/profile', [\App\Http\Controllers\PublicReferralController::class, 'createProfile'])
    ->middleware('throttle:5,1,public-referral-profile')->name('refer-earn.profile');
Route::post('/refer-earn/login', [\App\Http\Controllers\PublicReferralController::class, 'login'])
    ->middleware('throttle:10,1,public-referral-login')->name('refer-earn.login');
Route::post('/refer-earn/password', [\App\Http\Controllers\PublicReferralController::class, 'resetPassword'])
    ->middleware('throttle:5,1,public-referral-password')->name('refer-earn.password');
Route::post('/refer-earn/logout', [\App\Http\Controllers\PublicReferralController::class, 'logout'])->name('refer-earn.logout');
Route::post('/refer-earn/withdraw', [\App\Http\Controllers\PublicReferralController::class, 'withdraw'])
    ->middleware('throttle:3,60,public-referral-withdraw')->name('refer-earn.withdraw');

foreach (['student', 'teacher', 'admin'] as $role) {
    Route::prefix($role)->name($role.'.')->group(function () use ($role) {
        Route::get('/login', [PortalLoginController::class, 'show'])
            ->defaults('role', $role)->name('login');
        Route::post('/login', [PortalLoginController::class, 'login'])
            ->defaults('role', $role)->middleware('throttle:15,1,portal-login')->name('login.submit');
    });
}

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordRecoveryController::class, 'sendLink'])
        ->middleware('throttle:5,1,password-request')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'reset'])
        ->middleware('throttle:10,1,password-reset')->name('password.update');

    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register/code', [\App\Http\Controllers\RegistrationController::class, 'sendCode'])
        ->middleware('throttle:5,1,signup-code')->name('register.code');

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

foreach (['admin', 'teacher', 'student'] as $role) {
    Route::prefix($role)->name($role.'.')->middleware(['auth:web', 'portal:'.$role])
        ->group(function () use ($role) {
            Route::get('/', fn () => redirect()->route($role.'.dashboard'))->name('home');
            Route::post('/logout', [PortalLoginController::class, 'logout'])->defaults('role', $role)->name('logout');

            Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::patch('/read-all', 'readAll')->name('read-all');
                    Route::patch('/{id}', 'update')->whereNumber('id')->name('update');
                    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
                });

            if ($role === 'admin') {
                Route::post('/notifications', [NotificationController::class, 'announce'])
                    ->middleware('throttle:6,1')->name('notifications.announce');
            }

            if ($role === 'admin' || $role === 'teacher') {
                Route::get('/live-class-contact-alerts', [LiveClassContactAlertController::class, 'index'])
                    ->name('live-class-contact-alerts');
            }

            if ($role === 'student' || $role === 'teacher') {
                Route::get('/syllabus-requests', [SyllabusController::class, 'requests'])->name('syllabi.index');
                Route::get('/syllabus-requests/{syllabus}', [SyllabusController::class, 'downloadRequest'])->whereNumber('syllabus')->name('syllabi.download');
                Route::get('/demo-videos/{demoVideo}/syllabus', [SyllabusController::class, 'downloadDemo'])->name('demo-videos.syllabus');

                Route::prefix('class-chats')->name('class-chats.')->controller(ClassChatController::class)
                    ->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::get('/{teacher}/{class}', 'show')->whereNumber(['teacher', 'class'])->name('show');
                        Route::get('/{teacher}/{class}/updates', 'updates')->whereNumber(['teacher', 'class'])->name('updates');
                        Route::get('/{teacher}/{class}/attachments/{message}', 'download')->whereNumber(['teacher', 'class', 'message'])->name('attachments.download');
                        Route::post('/{teacher}/{class}/messages', 'store')->whereNumber(['teacher', 'class'])
                            ->middleware('throttle:30,1,class-chat')->name('store');
                    });
            }

            require __DIR__.'/marketplace.php';
            require __DIR__.'/'.$role.'.php';
        });
}
