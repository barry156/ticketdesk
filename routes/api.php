<?php

use App\Http\Controllers\Api\TicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('user', fn (Request $request) => $request->user()?->only('id', 'name', 'email', 'role'));

    Route::middleware('abilities:tickets:read')->group(function () {
        Route::get('tickets', [TicketController::class, 'index'])->name('api.tickets.index');
        Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('api.tickets.show');
        Route::get('tickets/{ticket}/messages', [TicketController::class, 'messages'])->name('api.tickets.messages');
    });

    Route::middleware('abilities:tickets:write')->group(function () {
        Route::post('tickets', [TicketController::class, 'store'])->name('api.tickets.store');
        Route::patch('tickets/{ticket}', [TicketController::class, 'update'])->name('api.tickets.update');
        Route::post('tickets/{ticket}/replies', [TicketController::class, 'reply'])->name('api.tickets.reply');
    });
});
