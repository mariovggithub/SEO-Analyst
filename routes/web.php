<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuditPdfController;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Auth::check()
    ? to_route('dashboard')
    : to_route('login')
)->name('home');

Route::middleware(['auth'])->group(function () {
    Route::post('session/heartbeat', function (): Response {
        return response()->noContent();
    })->middleware('throttle:30,1')->name('session.heartbeat');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [AuditController::class, 'index'])->name('dashboard');

    Route::resource('audits', AuditController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::get('audits/{audit}/pdf', AuditPdfController::class)->name('audits.pdf');
});

require __DIR__.'/settings.php';
