<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReplyController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome', ['demo' => config('app.demo')])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('tickets', TicketController::class)->only(['index', 'create', 'store', 'show', 'update']);
    Route::post('tickets/{ticket}/replies', [TicketReplyController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('tickets.replies.store');
    Route::get('tickets/{ticket}/attachments/{attachment}', [AttachmentController::class, 'show'])
        ->name('tickets.attachments.show');

    Route::get('admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::patch('admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
});

require __DIR__.'/settings.php';
