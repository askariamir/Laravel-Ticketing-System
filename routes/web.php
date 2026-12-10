<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TicketBrowseController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReviewController;
use App\Models\Ticket;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/tickets/create', 'tickets.create')->can('create', Ticket::class)->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::view('/tickets', 'tickets.browse')->can('viewAny', Ticket::class)->name('tickets.index');
    Route::get('/tickets/{ticket}', [TicketBrowseController::class, 'page'])->whereNumber('ticket')->can('view', 'ticket')->name('tickets.show');
    Route::get('/api/tickets', [TicketBrowseController::class, 'index'])->can('viewAny', Ticket::class)->name('tickets.api.index');
    Route::get('/api/tickets/{ticket}', [TicketBrowseController::class, 'show'])->whereNumber('ticket')->can('view', 'ticket')->name('tickets.api.show');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('notifications.read');
    Route::get('/tickets/{ticket}/attachment', [TicketController::class, 'download'])
        ->can('downloadAttachment', 'ticket')->name('tickets.attachment');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware('auth')->prefix('api/tickets')->name('tickets.')->controller(TicketReviewController::class)->group(function () {
    Route::post('{ticket}/approve', 'approve')->name('approve');
    Route::post('{ticket}/reject', 'reject')->name('reject');
    Route::post('bulk-approve', 'bulkApprove')->name('bulk-approve');
});
