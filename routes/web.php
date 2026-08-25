<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueTicketController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Services CRUD
    Route::resource('services', ServiceController::class)->except(['show']);

    // Packages CRUD
    Route::resource('packages', PackageController::class)->except(['show']);

    // Customers CRUD — no destroy: customer records are never deleted (REQUIREMENTS §3)
    Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);

    // Queue coupons — taking a ticket and printing it (Phase 5).
    // Only index/create/store: the interactive hall actions (بدأ الحلاقة / نادي اللي بعده /
    // لغي / فاتورة) are the Livewire screen in Phase 6.
    Route::resource('queue-tickets', QueueTicketController::class)->only(['index', 'create', 'store']);
    Route::get('queue-tickets/{queueTicket}/print', [QueueTicketController::class, 'print'])
        ->name('queue-tickets.print');
});

require __DIR__.'/auth.php';
