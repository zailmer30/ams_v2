<?php

use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AssistanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Design\FoundationController;
use App\Http\Controllers\FundSourceController;
use App\Http\Controllers\IntakeController;
use App\Http\Controllers\IntakeReportController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MunicipalityController;
use App\Http\Controllers\PayeeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])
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

    Route::get('intakes', [IntakeController::class, 'index'])
        ->middleware('permission:intakes.view')
        ->name('intakes.index');
    Route::get('intakes/create', [IntakeController::class, 'create'])
        ->middleware('permission:intakes.create')
        ->name('intakes.create');
    Route::post('intakes', [IntakeController::class, 'store'])
        ->middleware('permission:intakes.create')
        ->name('intakes.store');
    Route::post('intakes/assessment-preview', [IntakeController::class, 'assessmentPreview'])
        ->name('intakes.assessment-preview');
    Route::get('intakes/export', [IntakeController::class, 'exportCsv'])
        ->middleware('permission:intakes.export')
        ->name('intakes.export');
    Route::post('intakes/bulk-approve', [IntakeController::class, 'bulkApprove'])
        ->middleware('permission:intakes.approve')
        ->name('intakes.bulk-approve');
    Route::delete('intakes/bulk', [IntakeController::class, 'bulkDestroy'])
        ->middleware('permission:intakes.delete')
        ->name('intakes.bulk-destroy');
    Route::get('intakes/{intake}', [IntakeController::class, 'show'])
        ->middleware('permission:intakes.view')
        ->whereUlid('intake')
        ->name('intakes.show');
    Route::get('intakes/{intake}/edit', [IntakeController::class, 'edit'])
        ->middleware('permission:intakes.edit')
        ->whereUlid('intake')
        ->name('intakes.edit');
    Route::put('intakes/{intake}', [IntakeController::class, 'update'])
        ->middleware('permission:intakes.edit')
        ->whereUlid('intake')
        ->name('intakes.update');
    Route::post('intakes/{intake}/submit', [IntakeController::class, 'submit'])
        ->middleware('permission:intakes.submit')
        ->whereUlid('intake')
        ->name('intakes.submit');
    Route::post('intakes/{intake}/approve', [IntakeController::class, 'approve'])
        ->middleware('permission:intakes.approve')
        ->whereUlid('intake')
        ->name('intakes.approve');
    Route::post('intakes/{intake}/return', [IntakeController::class, 'returnIntake'])
        ->middleware('permission:intakes.return')
        ->whereUlid('intake')
        ->name('intakes.return');
    Route::post('intakes/{intake}/release', [IntakeController::class, 'release'])
        ->middleware('permission:intakes.release')
        ->whereUlid('intake')
        ->name('intakes.release');
    Route::delete('intakes/{intake}', [IntakeController::class, 'destroy'])
        ->middleware('permission:intakes.delete')
        ->whereUlid('intake')
        ->name('intakes.destroy');

    Route::get('reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');
    Route::get('intakes/reports/print', [IntakeReportController::class, 'printMany'])
        ->middleware('permission:reports.print')
        ->name('intakes.reports.print-many');
    Route::get('intakes/{intake}/reports/{document}', [IntakeReportController::class, 'show'])
        ->middleware('permission:reports.view')
        ->whereUlid('intake')
        ->name('intakes.reports.show');
    Route::get('intakes/{intake}/reports/{document}/print', [IntakeReportController::class, 'print'])
        ->middleware('permission:reports.print')
        ->whereUlid('intake')
        ->name('intakes.reports.print');

    foreach (['intake', 'guarantee', 'certificate', 'cash', 'obr', 'composite'] as $legacyReport) {
        Route::get($legacyReport, [IntakeReportController::class, 'legacy'])
            ->middleware('permission:reports.view')
            ->name('reports.legacy.'.$legacyReport);
    }

    Route::get('fund-sources', [FundSourceController::class, 'index'])
        ->middleware('permission:fund_sources.view')
        ->name('fund-sources.index');
    Route::post('fund-sources', [FundSourceController::class, 'store'])
        ->middleware('permission:fund_sources.manage')
        ->name('fund-sources.store');
    Route::put('fund-sources/{fund_source}', [FundSourceController::class, 'update'])
        ->middleware('permission:fund_sources.manage')
        ->name('fund-sources.update');
    Route::post('fund-sources/{fund_source}/deactivate', [FundSourceController::class, 'deactivate'])
        ->middleware('permission:fund_sources.manage')
        ->name('fund-sources.deactivate');
    Route::post('fund-sources/{fund_source}/reactivate', [FundSourceController::class, 'reactivate'])
        ->middleware('permission:fund_sources.manage')
        ->name('fund-sources.reactivate');

    Route::get('assistances', [AssistanceController::class, 'index'])
        ->middleware('permission:assistances.view')
        ->name('assistances.index');
    Route::post('assistances', [AssistanceController::class, 'store'])
        ->middleware('permission:assistances.manage')
        ->name('assistances.store');
    Route::put('assistances/{assistance}', [AssistanceController::class, 'update'])
        ->middleware('permission:assistances.manage')
        ->name('assistances.update');
    Route::post('assistances/{assistance}/deactivate', [AssistanceController::class, 'deactivate'])
        ->middleware('permission:assistances.manage')
        ->name('assistances.deactivate');
    Route::post('assistances/{assistance}/reactivate', [AssistanceController::class, 'reactivate'])
        ->middleware('permission:assistances.manage')
        ->name('assistances.reactivate');

    Route::get('payees', [PayeeController::class, 'index'])
        ->middleware('permission:payees.view')
        ->name('payees.index');
    Route::post('payees', [PayeeController::class, 'store'])
        ->middleware('permission:payees.manage')
        ->name('payees.store');
    Route::put('payees/{payee}', [PayeeController::class, 'update'])
        ->middleware('permission:payees.manage')
        ->name('payees.update');
    Route::post('payees/{payee}/deactivate', [PayeeController::class, 'deactivate'])
        ->middleware('permission:payees.manage')
        ->name('payees.deactivate');
    Route::post('payees/{payee}/reactivate', [PayeeController::class, 'reactivate'])
        ->middleware('permission:payees.manage')
        ->name('payees.reactivate');

    Route::get('municipalities', [MunicipalityController::class, 'index'])
        ->middleware('permission:municipalities.view')
        ->name('municipalities.index');
    Route::post('municipalities', [MunicipalityController::class, 'store'])
        ->middleware('permission:municipalities.manage')
        ->name('municipalities.store');
    Route::put('municipalities/{municipality}', [MunicipalityController::class, 'update'])
        ->middleware('permission:municipalities.manage')
        ->name('municipalities.update');
    Route::post('municipalities/{municipality}/deactivate', [MunicipalityController::class, 'deactivate'])
        ->middleware('permission:municipalities.manage')
        ->name('municipalities.deactivate');
    Route::post('municipalities/{municipality}/reactivate', [MunicipalityController::class, 'reactivate'])
        ->middleware('permission:municipalities.manage')
        ->name('municipalities.reactivate');

    Route::scopeBindings()->group(function () {
        Route::get('municipalities/{municipality}', [MunicipalityController::class, 'show'])
            ->middleware('permission:municipalities.view')
            ->name('municipalities.show');
        Route::post('municipalities/{municipality}/barangays/fetch', [MunicipalityController::class, 'fetchBarangays'])
            ->middleware('permission:municipalities.manage')
            ->name('municipalities.barangays.fetch');
        Route::post('municipalities/{municipality}/barangays', [MunicipalityController::class, 'storeBarangay'])
            ->middleware('permission:municipalities.manage')
            ->name('municipalities.barangays.store');
        Route::put('municipalities/{municipality}/barangays/{barangay}', [MunicipalityController::class, 'updateBarangay'])
            ->middleware('permission:municipalities.manage')
            ->name('municipalities.barangays.update');
        Route::post('municipalities/{municipality}/barangays/{barangay}/deactivate', [MunicipalityController::class, 'deactivateBarangay'])
            ->middleware('permission:municipalities.manage')
            ->name('municipalities.barangays.deactivate');
        Route::post('municipalities/{municipality}/barangays/{barangay}/reactivate', [MunicipalityController::class, 'reactivateBarangay'])
            ->middleware('permission:municipalities.manage')
            ->name('municipalities.barangays.reactivate');
    });

    Route::get('admin/settings', [SettingsController::class, 'show'])
        ->middleware('permission:settings.manage')
        ->name('settings.show');
    Route::put('admin/settings', [SettingsController::class, 'update'])
        ->middleware('permission:settings.manage')
        ->name('settings.update');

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
