<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\PayController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SendController;
use App\Http\Controllers\VideoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Creators: sign up or sign in, which leads to a private send link each.
Route::get('/join', [JoinController::class, 'show'])->name('join');
Route::post('/join', [JoinController::class, 'store'])->middleware('throttle:login');
Route::post('/join/login', [JoinController::class, 'login'])->middleware('throttle:login')->name('join.login');
Route::get('/send/{token}', [SendController::class, 'show'])->name('send');
Route::post('/send/{token}', [SendController::class, 'store'])->middleware('throttle:send');
Route::get('/send/{token}/videos/{video}', [SendController::class, 'file'])->name('send.file');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/login/demo', [AuthController::class, 'demo'])->name('login.demo');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn (Request $request) => redirect()->route($request->user()->homeRoute()));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/videos/{video}/file', [VideoController::class, 'file'])->name('videos.file');

    Route::middleware('role')->group(function () {
        Route::get('/review', [ReviewController::class, 'index'])->name('review');
        Route::post('/videos/{video}/decision', [ReviewController::class, 'decide'])->name('videos.decide');
        Route::delete('/videos/{video}/decision', [ReviewController::class, 'undo'])->name('videos.undo');

        Route::get('/videos', [VideoController::class, 'index'])->name('videos');
        Route::get('/videos/{video}', [VideoController::class, 'show'])->name('videos.show');
        Route::post('/videos/{video}/retry', [VideoController::class, 'retry'])->name('videos.retry');
        Route::put('/videos/{video}/numbers', [VideoController::class, 'numbers'])->name('videos.numbers');

        Route::get('/creators', [CreatorController::class, 'index'])->name('creators');

        Route::post('/demo/skip-week', [DemoController::class, 'skipWeek'])->name('demo.skip');
        Route::post('/demo/reset', [DemoController::class, 'reset'])->name('demo.reset');
    });

    Route::middleware('role:meta')->group(function () {
        Route::get('/meta', [MetaController::class, 'index'])->name('meta');
        Route::post('/meta/{handoff}/start', [MetaController::class, 'start'])->name('meta.start');
        Route::post('/meta/{handoff}/end', [MetaController::class, 'end'])->name('meta.end');
    });

    Route::middleware('role:pay')->group(function () {
        Route::get('/pay', [PayController::class, 'index'])->name('pay');
        Route::post('/pay', [PayController::class, 'store']);
        Route::get('/pay/export', [PayController::class, 'export'])->name('pay.export');
        Route::get('/creators/{creator}', [CreatorController::class, 'show'])->name('creators.show');
        Route::put('/creators/{creator}', [CreatorController::class, 'update'])->name('creators.update');
    });
});
