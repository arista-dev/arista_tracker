<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TracksetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UiController;
use App\Http\Middleware\EnsureUserContext;
use App\Support\AppContext;
use Illuminate\Support\Facades\Route;

/*
| Dashboard, tracking and configuration read from the database.
| Report, Scan QR, EVCCID and Viewer are still UI prototypes (UiController + DemoData).
*/

Route::get('/', fn (AppContext $context) => redirect()->route($context->homeRoute()))
    ->middleware(EnsureUserContext::class);
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public viewer (prototype)
Route::get('/viewer', [UiController::class, 'viewer'])->name('viewer.index');
Route::get('/viewer/detail', [UiController::class, 'viewerShow'])->name('viewer.show');

Route::middleware(EnsureUserContext::class)->group(function () {
    Route::view('/no-access', 'errors.no-access')->name('no-access');   // logged in, but the role opens no page
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/list', [DashboardController::class, 'list'])->name('dashboard.list');
    Route::post('/switch-company', [DashboardController::class, 'switchCompany'])->name('switch_company');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read_all');

    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
    Route::post('/tracking', [TrackingController::class, 'store'])->name('tracking.store');
    Route::get('/tracking/{uuid}', [TrackingController::class, 'show'])->whereUuid('uuid')->name('tracking.show');
    Route::put('/tracking/{uuid}', [TrackingController::class, 'update'])->whereUuid('uuid')->name('tracking.update');
    Route::post('/tracking/{uuid}/status', [TrackingController::class, 'updateStatus'])->whereUuid('uuid')->name('tracking.status');
    Route::delete('/tracking/{uuid}', [TrackingController::class, 'destroy'])->whereUuid('uuid')->name('tracking.destroy');
    Route::get('/tracking/{uuid}/attachments/{attachment}', [TrackingController::class, 'attachment'])
        ->whereUuid('uuid')->whereNumber('attachment')->name('tracking.attachment');
    Route::get('/tracking/{uuid}/attachments/{attachment}/preview', [TrackingController::class, 'attachmentPreview'])
        ->whereUuid('uuid')->whereNumber('attachment')->name('tracking.attachment.preview');

    Route::get('/configuration/user', [ConfigurationController::class, 'users'])->name('configuration.user');
    Route::get('/configuration/user/create', [ConfigurationController::class, 'userCreate'])->name('configuration.user.create');
    Route::post('/configuration/user', [ConfigurationController::class, 'userStore'])->name('configuration.user.store');
    Route::get('/configuration/user/{id}/edit', [ConfigurationController::class, 'userEdit'])->whereNumber('id')->name('configuration.user.edit');
    Route::put('/configuration/user/{id}', [ConfigurationController::class, 'userUpdate'])->whereNumber('id')->name('configuration.user.update');
    Route::post('/configuration/user/{id}/toggle', [ConfigurationController::class, 'userToggle'])->whereNumber('id')->name('configuration.user.toggle');
    Route::get('/configuration/company', [CompanyController::class, 'index'])->name('configuration.company');
    Route::get('/configuration/company/create', [CompanyController::class, 'create'])->name('configuration.company.create');
    Route::post('/configuration/company', [CompanyController::class, 'store'])->name('configuration.company.store');
    Route::get('/configuration/company/{id}/edit', [CompanyController::class, 'edit'])->whereNumber('id')->name('configuration.company.edit');
    Route::put('/configuration/company/{id}', [CompanyController::class, 'update'])->whereNumber('id')->name('configuration.company.update');
    Route::post('/configuration/company/{id}/links', [CompanyController::class, 'linkStore'])->whereNumber('id')->name('configuration.company.link.store');
    Route::post('/configuration/company/{id}/links/{linkId}/toggle', [CompanyController::class, 'linkToggle'])->whereNumber(['id', 'linkId'])->name('configuration.company.link.toggle');
    Route::delete('/configuration/company/{id}/links/{linkId}', [CompanyController::class, 'linkDestroy'])->whereNumber(['id', 'linkId'])->name('configuration.company.link.destroy');
    Route::get('/configuration/role', [RoleController::class, 'index'])->name('configuration.role');
    Route::get('/configuration/role/create', [RoleController::class, 'create'])->name('configuration.role.create');
    Route::post('/configuration/role', [RoleController::class, 'store'])->name('configuration.role.store');
    Route::get('/configuration/role/{id}/edit', [RoleController::class, 'edit'])->whereNumber('id')->name('configuration.role.edit');
    Route::put('/configuration/role/{id}', [RoleController::class, 'update'])->whereNumber('id')->name('configuration.role.update');
    Route::delete('/configuration/role/{id}', [RoleController::class, 'destroy'])->whereNumber('id')->name('configuration.role.destroy');

    Route::get('/configuration/trackset', [TracksetController::class, 'index'])->name('configuration.trackset');
    Route::get('/configuration/trackset/create', [TracksetController::class, 'create'])->name('configuration.trackset.create');
    Route::post('/configuration/trackset', [TracksetController::class, 'store'])->name('configuration.trackset.store');
    Route::get('/configuration/trackset/{id}', [TracksetController::class, 'show'])->whereNumber('id')->name('configuration.trackset.show');
    Route::put('/configuration/trackset/{id}', [TracksetController::class, 'update'])->whereNumber('id')->name('configuration.trackset.update');
    Route::delete('/configuration/trackset/{id}', [TracksetController::class, 'destroy'])->whereNumber('id')->name('configuration.trackset.destroy');
    Route::get('/configuration/trackset/{id}/steps/create', [TracksetController::class, 'stepCreate'])->whereNumber('id')->name('configuration.trackset.step.create');
    Route::post('/configuration/trackset/{id}/steps', [TracksetController::class, 'stepStore'])->whereNumber('id')->name('configuration.trackset.step.store');
    Route::get('/configuration/trackset/{id}/steps/{stepId}/edit', [TracksetController::class, 'stepEdit'])->whereNumber(['id', 'stepId'])->name('configuration.trackset.step.edit');
    Route::put('/configuration/trackset/{id}/steps/{stepId}', [TracksetController::class, 'stepUpdate'])->whereNumber(['id', 'stepId'])->name('configuration.trackset.step.update');
    Route::post('/configuration/trackset/{id}/steps/{stepId}/move', [TracksetController::class, 'stepMove'])->whereNumber(['id', 'stepId'])->name('configuration.trackset.step.move');
    Route::delete('/configuration/trackset/{id}/steps/{stepId}', [TracksetController::class, 'stepDestroy'])->whereNumber(['id', 'stepId'])->name('configuration.trackset.step.destroy');

    // Still prototypes
    Route::get('/report', [UiController::class, 'report'])->name('report.index');
    Route::get('/scan-qr', [UiController::class, 'scanQr'])->name('scanqr.index');
    Route::get('/evccid', [UiController::class, 'evccidIndex'])->name('evccid.index');
    Route::get('/evccid/detail/{evccid}', [UiController::class, 'evccidShow'])->name('evccid.show');
    Route::get('/evccid/campaign', [UiController::class, 'campaignIndex'])->name('evccid.campaign');
    Route::get('/evccid/campaign/{id}', [UiController::class, 'campaignShow'])->whereNumber('id')->name('evccid.campaign.show');
    Route::get('/evccid/campaign-vehicle', [UiController::class, 'campaignVehicles'])->name('evccid.campaign_vehicle');
    Route::get('/evccid/otp-arista-power', [UiController::class, 'otp'])->name('evccid.otp');
});
