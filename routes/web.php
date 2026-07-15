<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\QuoteConversionController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\DeploymentUpdateController as StaffDeploymentUpdateController;
use App\Http\Controllers\Staff\IncidentReportController as StaffIncidentReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/services', [PageController::class, 'services'])->name('services.index');
Route::get('/services/{service}', [PageController::class, 'service'])->name('services.show');
Route::get('/quote', [PageController::class, 'quote'])->name('quote');
Route::post('/quote', [QuoteRequestController::class, 'store'])->name('quote.store');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactMessageController::class, 'store'])->name('contact.store');
Route::get('/blog', [PageController::class, 'blog'])->name('blog');
Route::get('/careers', [PageController::class, 'careers'])->name('careers');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/quotes/{quote}/convert', QuoteConversionController::class)->name('quotes.convert');
    Route::get('/archive/{module?}', [ResourceController::class, 'archive'])->name('archive');
    Route::patch('/archive/{module}/{record}/restore', [ResourceController::class, 'restore'])->name('resources.restore');
    Route::delete('/archive/{module}/{record}/force', [ResourceController::class, 'forceDelete'])->name('resources.force-delete');
    Route::get('/{module}/create', [ResourceController::class, 'create'])->name('resources.create');
    Route::post('/{module}', [ResourceController::class, 'store'])->name('resources.store');
    Route::get('/{module}/{record}/edit', [ResourceController::class, 'edit'])->name('resources.edit');
    Route::patch('/{module}/{record}', [ResourceController::class, 'update'])->name('resources.update');
    Route::delete('/{module}/{record}', [ResourceController::class, 'destroy'])->name('resources.destroy');
    Route::get('/{module}', ModuleController::class)
        ->whereIn('module', ['services', 'quotes', 'contacts', 'guards', 'deployments', 'clients', 'vehicles', 'incidents', 'blog', 'testimonials', 'careers', 'settings'])
        ->name('module');
});

Route::prefix('staff')->middleware('auth')->name('staff.')->group(function () {
    Route::get('/', StaffDashboardController::class)->name('dashboard');
    Route::post('/deployments/{deployment}/updates', [StaffDeploymentUpdateController::class, 'store'])->name('deployments.updates.store');
    Route::post('/incidents', [StaffIncidentReportController::class, 'store'])->name('incidents.store');
});
