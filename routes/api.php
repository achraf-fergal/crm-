<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ClientFieldController;
use App\Http\Controllers\Api\ClientSourceController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentCategoryController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\MarketingStatisticsController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\PhaseController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\PropertyStatusController;
use App\Http\Controllers\Api\PropertyTypeController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VisitReportController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {

    Route::post('/register', [RegistrationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('login');

    Route::post('/mfa/verify', [AuthController::class, 'verifyMfa'])
        ->middleware('throttle:api-mfa')
        ->name('mfa.verify');
    Route::middleware(['auth:sanctum', 'account.active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/me', [AuthController::class, 'me'])->name('me');

        Route::apiResource('clients', ClientController::class)
            ->middlewareFor('index', 'permission:clients.view')
            ->middlewareFor('store', 'permission:clients.create')
            ->middlewareFor('show', 'permission:clients.view')
            ->middlewareFor('update', 'permission:clients.edit')
            ->middlewareFor('destroy', 'permission:clients.delete');
        Route::get('clients-statistics', [ClientController::class, 'statistics'])
            ->name('clients-statistics')
            ->middleware('permission:clients.view');

        Route::apiResource('client-fields', ClientFieldController::class)
            ->middleware([
                'index' => 'permission:client-fields.view',
                'store' => 'permission:client-fields.create',
                'show' => 'permission:client-fields.view',
                'update' => 'permission:client-fields.edit',
                'destroy' => 'permission:client-fields.delete',
            ]);
        Route::apiResource('client-sources', ClientSourceController::class)
            ->middleware([
                'index' => 'permission:client-sources.view',
                'store' => 'permission:client-sources.create',
                'show' => 'permission:client-sources.view',
                'update' => 'permission:client-sources.edit',
                'destroy' => 'permission:client-sources.delete',
            ]);

        Route::apiResource('properties', PropertyController::class)
            ->middleware([
                'index' => 'permission:properties.view',
                'store' => 'permission:properties.create',
                'show' => 'permission:properties.view',
                'update' => 'permission:properties.edit',
                'destroy' => 'permission:properties.delete',
            ]);
        Route::get('maquette/biens/{codeBien}', [PropertyController::class, 'showByCodeBien'])
            ->middleware('permission:properties.view')
            ->name('maquette.properties.show-by-codebien');
        Route::delete('property-images/{image}', [PropertyController::class, 'destroyImage'])
            ->name('property-images.destroy')
            ->middleware('permission:property-images.delete');

        Route::apiResource('users', UserController::class)
            ->middleware([
                'index' => 'permission:users.view',
                'store' => 'permission:users.create',
                'show' => 'permission:users.view',
                'update' => 'permission:users.edit',
                'destroy' => 'permission:users.delete',
            ]);
        Route::post('users/{user}/enable-mfa', [UserController::class, 'enableMfa'])
            ->name('users.enable-mfa')
            ->middleware('permission:mfa.manage');
        Route::post('users/{user}/disable-mfa', [UserController::class, 'disableMfa'])
            ->name('users.disable-mfa')
            ->middleware('permission:mfa.manage');

        Route::apiResource('roles', RoleController::class)
            ->middleware([
                'index' => 'permission:roles.view',
                'store' => 'permission:roles.create',
                'show' => 'permission:roles.view',
                'update' => 'permission:roles.edit',
                'destroy' => 'permission:roles.delete',
            ]);
        Route::apiResource('permissions', PermissionController::class)
            ->middleware([
                'index' => 'permission:permissions.view',
                'store' => 'permission:permissions.create',
                'show' => 'permission:permissions.view',
                'update' => 'permission:permissions.edit',
                'destroy' => 'permission:permissions.delete',
            ]);
        Route::apiResource('property-types', PropertyTypeController::class)
            ->middleware([
                'index' => 'permission:property-types.view',
                'store' => 'permission:property-types.create',
                'show' => 'permission:property-types.view',
                'update' => 'permission:property-types.edit',
                'destroy' => 'permission:property-types.delete',
            ]);
        Route::apiResource('property-statuses', PropertyStatusController::class)
            ->middleware([
                'index' => 'permission:property-statuses.view',
                'store' => 'permission:property-statuses.create',
                'show' => 'permission:property-statuses.view',
                'update' => 'permission:property-statuses.edit',
                'destroy' => 'permission:property-statuses.delete',
            ]);
        Route::apiResource('projects', ProjectController::class)
            ->middleware([
                'index' => 'permission:projects.view',
                'store' => 'permission:projects.create',
                'show' => 'permission:projects.view',
                'update' => 'permission:projects.edit',
                'destroy' => 'permission:projects.delete',
            ]);
        Route::delete('project-images/{image}', [ProjectController::class, 'destroyImage'])
            ->name('project-images.destroy')
            ->middleware('permission:project-images.delete');
        Route::apiResource('phases', PhaseController::class)
            ->middleware([
                'index' => 'permission:phases.view',
                'store' => 'permission:phases.create',
                'show' => 'permission:phases.view',
                'update' => 'permission:phases.edit',
                'destroy' => 'permission:phases.delete',
            ]);

        Route::apiResource('appointments', AppointmentController::class)
            ->middleware([
                'index' => 'permission:appointments.view',
                'store' => 'permission:appointments.create',
                'show' => 'permission:appointments.view',
                'update' => 'permission:appointments.edit',
                'destroy' => 'permission:appointments.delete',
            ]);
        Route::apiResource('visit-reports', VisitReportController::class)
            ->middleware([
                'index' => 'permission:visit_reports.view',
                'store' => 'permission:visit_reports.create',
                'show' => 'permission:visit_reports.view',
                'update' => 'permission:visit_reports.edit',
                'destroy' => 'permission:visit_reports.delete',
            ]);
        Route::apiResource('transactions', TransactionController::class)
            ->middleware([
                'index' => 'permission:transactions.view',
                'store' => 'permission:transactions.create',
                'show' => 'permission:transactions.view',
                'update' => 'permission:transactions.edit',
                'destroy' => 'permission:transactions.delete',
            ]);
        Route::apiResource('payment-methods', PaymentMethodController::class)
            ->middleware([
                'index' => 'permission:payment-methods.view',
                'store' => 'permission:payment-methods.create',
                'show' => 'permission:payment-methods.view',
                'update' => 'permission:payment-methods.edit',
                'destroy' => 'permission:payment-methods.delete',
            ]);

        Route::apiResource('document-categories', DocumentCategoryController::class)
            ->middleware([
                'index' => 'permission:document-categories.view',
                'store' => 'permission:document-categories.create',
                'show' => 'permission:document-categories.view',
                'update' => 'permission:document-categories.edit',
                'destroy' => 'permission:document-categories.delete',
            ]);
        Route::apiResource('documents', DocumentController::class)
            ->middlewareFor('index', 'permission:documents.view')
            ->middlewareFor('store', 'permission:documents.create')
            ->middlewareFor('show', 'permission:documents.view')
            ->middlewareFor('update', 'permission:documents.edit')
            ->middlewareFor('destroy', 'permission:documents.delete');
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])
            ->name('documents.download')
            ->middleware('permission:documents.view');

        Route::get('reports/dashboard', [ReportController::class, 'dashboard'])
            ->name('reports.dashboard')
            ->middleware('permission:reporting.view');
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->name('dashboard.index');

        Route::get('marketing/statistics', MarketingStatisticsController::class)
            ->name('marketing.statistics')
            ->middleware('permission:marketing.statistics.view');

        Route::apiResource('newsletters', NewsletterController::class)
            ->middleware([
                'index' => 'permission:newsletters.view',
                'store' => 'permission:newsletters.create',
                'show' => 'permission:newsletters.view',
                'update' => 'permission:newsletters.edit',
                'destroy' => 'permission:newsletters.delete',
            ]);
        Route::post('newsletters/{newsletter}/send', [NewsletterController::class, 'send'])
            ->name('newsletters.send')
            ->middleware('permission:newsletters.send');
        Route::post('newsletters/{newsletter}/schedule', [NewsletterController::class, 'schedule'])
            ->name('newsletters.schedule')
            ->middleware('permission:newsletters.send');

        Route::apiResource('campaigns', CampaignController::class)
            ->middleware([
                'index' => 'permission:campaigns.view',
                'store' => 'permission:campaigns.create',
                'show' => 'permission:campaigns.view',
                'update' => 'permission:campaigns.edit',
                'destroy' => 'permission:campaigns.delete',
            ]);

        Route::apiResource('inquiries', InquiryController::class)
            ->middleware([
                'index' => 'permission:inquiries.view',
                'store' => 'permission:inquiries.create',
                'show' => 'permission:inquiries.view',
                'update' => 'permission:inquiries.edit',
                'destroy' => 'permission:inquiries.delete',
            ]);

        Route::apiResource('tasks', TaskController::class)
            ->middleware([
                'index' => 'permission:tasks.view',
                'store' => 'permission:tasks.create',
                'show' => 'permission:tasks.view',
                'update' => 'permission:tasks.edit',
                'destroy' => 'permission:tasks.delete',
            ]);

        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::post('notifications/{id}/mark-as-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
        Route::post('notifications/mark-all-as-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read');
    });

});
