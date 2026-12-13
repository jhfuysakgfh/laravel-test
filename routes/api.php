<?php

use Illuminate\Http\Request;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\RequestTestController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\LiveClassContactAlertController;

use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\LessonContentController;

use Illuminate\Support\Facades\Route;

Route::post('/class-moderation/{provider}/{liveClass}/captions', [LiveClassContactAlertController::class, 'ingest'])
    ->whereIn('provider', ['zoom', 'google-meet', 'teams'])->whereNumber('liveClass')
    ->middleware('throttle:300,1,class-moderation');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

if (app()->environment('local')) {
    Route::get('/hello', fn () => response()->json([
        'success' => true,
        'message' => 'My first Laravel API is working!',
    ]));
    Route::get('/test-request', [RequestTestController::class, 'test']);
}

Route::middleware('auth:sanctum')->group(function(){
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::patch('/products/{id}', [ProductController::class, 'patch']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);

    Route::get('/student', [StudentController::class, 'index']);
    Route::post('/student', [StudentController::class, 'store']);
    Route::get('/student/{id}', [StudentController::class, 'show']);
    Route::put('/student/{id}', [StudentController::class, 'update']);
    Route::patch('/student/{id}', [StudentController::class, 'patch']);
    Route::delete('/student/{id}', [StudentController::class, 'destroy']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::patch('/profile', [ProfileController::class, 'patch']);

    if (\App\Services\RazorpayMode::ready() && !\App\Services\RazorpayMode::live()) {
        Route::post('/payments/create-order', [PaymentController::class, 'createOrder']);
        Route::post('/payments/verify', [PaymentController::class, 'verifyPayment']);
    }

    // Chapter APIs
    Route::apiResource('chapters', ChapterController::class)
        ->middlewareFor(['store', 'update', 'destroy'], 'can:manage-curriculum');

    // Lesson APIs
    Route::apiResource('lessons', LessonController::class)
        ->middlewareFor(['store', 'update', 'destroy'], 'can:manage-curriculum');

    // Bilingual Lesson Content APIs
    Route::apiResource('lesson-contents', LessonContentController::class)
        ->middlewareFor(['store', 'update', 'destroy'], 'can:manage-curriculum');

    Route::get(
        'lessons/{lessonId}/languages',
        [LessonContentController::class, 'languages']
    );



    
    // Route::get('/forbidden-test', function () {
    //     throw new \Illuminate\Auth\Access\AuthorizationException('Access denied.');
    //     });
    // Route::get('/server-error-test', function () 
    //     {throw new \RuntimeException('This is a test server error.');
    //     });
});
        
        
if (config('services.razorpay.enabled') || \App\Services\RazorpayMode::live()) {
    Route::post('/razorpay/webhook', [RazorpayWebhookController::class, 'handle']);
}
        // Public authentication routes
Route::post('/register/code', [\App\Http\Controllers\RegistrationController::class, 'sendCode'])
        ->middleware('throttle:5,1,signup-code');

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:api-register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login');

// Protected authentication routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});
