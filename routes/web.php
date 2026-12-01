<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Design\FoundationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('permission:roles.view')
        ->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])
        ->middleware('permission:roles.create')
        ->name('roles.store');
    Route::put('roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:roles.edit')
        ->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('permission:roles.delete')
        ->name('roles.destroy');

    Route::get('users', [UserController::class, 'index'])
        ->middleware('permission:users.view')
        ->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])
        ->middleware('permission:users.create')
        ->name('users.create');
    Route::post('users', [UserController::class, 'store'])
        ->middleware('permission:users.create')
        ->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('permission:users.edit')
        ->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])
        ->middleware('permission:users.edit')
        ->name('users.update');
    Route::put('users/{user}/roles', [UserController::class, 'updateRoles'])
        ->middleware('permission:users.edit')
        ->name('users.roles.update');
    Route::post('users/{user}/deactivate', [UserController::class, 'deactivate'])
        ->middleware('permission:users.delete')
        ->name('users.deactivate');
    Route::post('users/{user}/reactivate', [UserController::class, 'reactivate'])
        ->middleware('permission:users.edit')
        ->name('users.reactivate');

    Route::get('audit', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('audit.index');

    Route::inertia('help', 'help')->name('help');

    if (app()->environment(['local', 'testing'])) {
        Route::get('design/foundation', [FoundationController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('design.foundation');
        Route::post('design/foundation/delete', [FoundationController::class, 'destroy'])
            ->middleware('permission:intakes.delete')
            ->name('design.foundation.destroy');
    }
});

require __DIR__.'/settings.php';
