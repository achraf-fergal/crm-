<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientFieldController;
use App\Http\Controllers\ClientReportController;
use App\Http\Controllers\ClientSourceController;
use App\Http\Controllers\CommercialAcquisitionController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardWidgetController;
use App\Http\Controllers\DocumentCategoryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\LoginHistoryController;
use App\Http\Controllers\MarketingStatisticsController;
use App\Http\Controllers\MfaChallengeController;
use App\Http\Controllers\MockMaquetteController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PhaseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectApiConnectionController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PropertyAttributeController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyStatusController;
use App\Http\Controllers\PropertyTypeController;
use App\Http\Controllers\Public\AboutController as PublicAboutController;
use App\Http\Controllers\Public\AcquisitionRequestController as PublicAcquisitionRequestController;
use App\Http\Controllers\Public\ChatbotController as PublicChatbotController;
use App\Http\Controllers\Public\HomeController as PublicHomeController;
use App\Http\Controllers\Public\InquiryController as PublicInquiryController;
use App\Http\Controllers\Public\MaquetteController as PublicMaquetteController;
use App\Http\Controllers\Public\ProjectController as PublicProjectController;
use App\Http\Controllers\Public\PropertyController as PublicPropertyController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitReportController;
use App\Models\ProjectApiConnection;
use App\Services\MaquettePropertyResolver;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicHomeController::class, 'index'])
    ->name('public.home');

Route::get('/projets', [PublicProjectController::class, 'index'])
    ->name('public.projects.index');

Route::get('/projets/{reference}', [PublicProjectController::class, 'show'])
    ->name('public.projects.show');

Route::get('/biens', [PublicPropertyController::class, 'index'])
    ->name('public.properties.index');

Route::get('/biens/{reference}', [PublicPropertyController::class, 'show'])
    ->name('public.properties.show');

Route::get('/biens/{reference}/reserver', [
    PublicAcquisitionRequestController::class,
    'create',
])
    ->where('reference', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:30,1', 'auth'])
    ->name('public.acquisition-requests.create');

Route::post('/biens/{reference}/reserver', [
    PublicAcquisitionRequestController::class,
    'store',
])
    ->where('reference', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:15,1', 'auth'])
    ->name('public.acquisition-requests.store-by-reference');

Route::get('/maquette/{apartmentId}/reserver', function (
    string $apartmentId,
    MaquettePropertyResolver $resolver
) {
    $resolved = $resolver->resolve($apartmentId);

    session()->put('maquetteData', $resolved['maquetteViewData']);
    $params = ['reference' => $resolved['property']->reference];
    if ($resolved['connection']) {
        session()->put('maquetteConnectionPublicId', $resolved['connection']->public_id);
        $params['connection'] = $resolved['connection']->public_id;
    }

    return redirect()->route('public.properties.show', $params);
})
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:30,1'])
    ->name('public.maquette.reserver');

Route::get('/maquette/{apartmentId}/acquisition-request', function (
    string $apartmentId,
    MaquettePropertyResolver $resolver
) {
    $resolved = $resolver->resolve($apartmentId);

    return redirect()->route('public.acquisition-requests.create', [
        'reference' => $resolved['property']->reference,
    ]);
})
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:30,1', 'auth']);

Route::post('/maquette/{apartmentId}/acquisition-request', [
    PublicAcquisitionRequestController::class,
    'store',
])
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:15,1', 'auth'])
    ->name('public.acquisition-requests.store');

/*
|--------------------------------------------------------------------------
| Maquette Integration (Connection-Scoped & Legacy)
|--------------------------------------------------------------------------
*/

Route::get('/maquette/{connectionPublicId}/apartments/{apartmentId}', [
    PublicMaquetteController::class,
    'showConnection',
])
    ->where('connectionPublicId', '[A-Za-z0-9_-]{1,64}')
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:30,1'])
    ->name('public.maquette.connection.apartments.show');

Route::get('/maquette/{connectionPublicId}/apartments/{apartmentId}/reserver', function (
    string $connectionPublicId,
    string $apartmentId,
    MaquettePropertyResolver $resolver
) {
    $connection = ProjectApiConnection::where('public_id', $connectionPublicId)->first();
    abort_unless($connection !== null, 404, 'Connexion Maquette introuvable.');

    $resolved = $resolver->resolve($apartmentId, false, $connection);

    session()->put('maquetteData', $resolved['maquetteViewData']);
    session()->put('maquetteConnectionPublicId', $connection->public_id);

    return redirect()->route('public.properties.show', [
        'reference' => $resolved['property']->reference,
        'connection' => $connection->public_id,
    ]);
})
    ->where('connectionPublicId', '[A-Za-z0-9_-]{1,64}')
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:30,1'])
    ->name('public.maquette.connection.reserver');

Route::get('/maquette/{connectionPublicId}/apartments/{apartmentId}/acquisition-request', [
    PublicAcquisitionRequestController::class,
    'createForConnection',
])
    ->where('connectionPublicId', '[A-Za-z0-9_-]{1,64}')
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:30,1', 'auth'])
    ->name('public.maquette.connection.acquisition-request');

Route::post('/maquette/{connectionPublicId}/apartments/{apartmentId}/acquisition-request', [
    PublicAcquisitionRequestController::class,
    'storeForConnection',
])
    ->where('connectionPublicId', '[A-Za-z0-9_-]{1,64}')
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:15,1', 'auth'])
    ->name('public.maquette.connection.acquisition-request.store');

Route::get('/maquette/{apartmentId}', [
    PublicMaquetteController::class,
    'show',
])
    ->where('apartmentId', '[A-Za-z0-9_-]{1,64}')
    ->middleware(['throttle:30,1'])
    ->name('public.maquette.apartments.show');

Route::get('/a-propos', [PublicAboutController::class, 'index'])
    ->name('public.about');

Route::post('/contact', [PublicInquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('public.contact.store');

Route::post('/demande-visite', [PublicInquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('public.inquiry.store');

Route::post('/chatbot/message', [PublicChatbotController::class, 'message'])
    ->middleware('throttle:10,1')
    ->name('public.chatbot.message');

Route::post('/chatbot/reset', [PublicChatbotController::class, 'reset'])
    ->middleware('throttle:20,1')
    ->name('public.chatbot.reset');
/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/dashboard/mes-biens', [DashboardController::class, 'myProperties'])
    ->middleware(['auth', 'account.active', 'verified', 'mfa', 'maintenance', 'permission:dashboard.my-properties.view'])
    ->name('dashboard.my-properties');

Route::get('/dashboard/mes-biens/{property}/download-pdf', [DashboardController::class, 'downloadCartoushPdf'])
    ->middleware(['auth', 'account.active', 'verified', 'mfa', 'maintenance', 'permission:dashboard.my-properties.view'])
    ->name('dashboard.my-properties.download-pdf');

Route::get('/dashboard/mes-biens/{transaction}/projet-contrat', [DashboardController::class, 'downloadContractDraftPdf'])
    ->middleware(['auth', 'account.active', 'verified', 'mfa', 'maintenance', 'permission:dashboard.my-properties.view'])
    ->name('dashboard.my-properties.contract-draft');

Route::get('/dashboard/mes-biens/demande/{inquiry}/projet-contrat', [DashboardController::class, 'downloadInquiryContractDraftPdf'])
    ->middleware(['auth', 'account.active', 'verified', 'mfa', 'maintenance', 'permission:dashboard.my-properties.view'])
    ->name('dashboard.my-properties.inquiry-contract-draft');

Route::get('/dashboard/mes-biens/{transaction}/contrat-signe', [DashboardController::class, 'downloadSignedContract'])
    ->middleware(['auth', 'account.active', 'verified', 'mfa', 'maintenance', 'permission:dashboard.my-properties.view'])
    ->name('dashboard.my-properties.signed-contract');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'account.active', 'verified', 'mfa', 'maintenance'])
    ->name('dashboard');

Route::get('/search', SearchController::class)
    ->middleware(['auth', 'account.active', 'mfa', 'maintenance'])
    ->name('search');

/*
|--------------------------------------------------------------------------
| Routes protégées (AUTH + MFA)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active', 'mfa', 'maintenance'])->group(function () {
    Route::get(
        '/inquiries/{inquiry}/attachments/{key}',
        [InquiryController::class, 'downloadAttachment']
    )
        ->where('key', 'cin_recto|cin_verso|co_cin_recto|co_cin_verso|cheque')
        ->name('inquiries.attachments.download');
    Route::get('/commercial/projects', [ProjectController::class, 'index'])
        ->middleware('permission:projects.view')
        ->name('commercial.projects.index');
    Route::get('/commercial/projects/create', [ProjectController::class, 'commercialCreate'])
        ->middleware('permission:projects.create')
        ->name('commercial.projects.create');
    Route::post('/commercial/projects', [ProjectController::class, 'commercialStore'])
        ->middleware('permission:projects.create')
        ->name('commercial.projects.store');
    Route::get('/commercial/projects/{project}/maquette-connections', [ProjectApiConnectionController::class, 'manage'])
        ->name('commercial.projects.maquette-connections.index');
    Route::post('/commercial/projects/{project}/maquette-connections', [ProjectApiConnectionController::class, 'store'])
        ->name('commercial.projects.maquette-connections.store');
    Route::put('/commercial/projects/{project}/maquette-connections/{api_connection}', [ProjectApiConnectionController::class, 'update'])
        ->name('commercial.projects.maquette-connections.update');
    Route::post('/commercial/projects/{project}/maquette-connections/{api_connection}/test', [ProjectApiConnectionController::class, 'test'])
        ->name('commercial.projects.maquette-connections.test');
    Route::post('/commercial/projects/{project}/maquette-connections/{api_connection}/publish', [ProjectApiConnectionController::class, 'publish'])
        ->name('commercial.projects.maquette-connections.publish');
    Route::post('/commercial/projects/{project}/maquette-connections/{api_connection}/pause', [ProjectApiConnectionController::class, 'pause'])
        ->name('commercial.projects.maquette-connections.pause');
    Route::post('/commercial/projects/{project}/maquette-connections/{api_connection}/archive', [ProjectApiConnectionController::class, 'archive'])
        ->name('commercial.projects.maquette-connections.archive');
    Route::post('/commercial/projects/{project}/maquette-connections/{connection}/import-apartments', [ProjectApiConnectionController::class, 'importApartments'])
        ->name('commercial.projects.maquette-connections.import-apartments');
    Route::delete('/commercial/projects/{project}/maquette-connections/{api_connection}', [ProjectApiConnectionController::class, 'destroy'])
        ->name('commercial.projects.maquette-connections.destroy');

    /*
    |--------------------------------------------------------------------------
    | Centralized Maquette API Connections Management V2 (Admin & Super Admin)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/maquette-api-connections')
        ->name('admin.maquette-api-connections.')
        ->middleware(['auth', 'can:project-api-connections.manage-all'])
        ->group(function () {
            Route::get('/', [ProjectApiConnectionController::class, 'adminIndex'])->name('index');
            Route::get('/create', [ProjectApiConnectionController::class, 'adminCreate'])->name('create');
            Route::post('/', [ProjectApiConnectionController::class, 'adminStore'])->name('store');
            Route::get('/migration', [ProjectApiConnectionController::class, 'adminMigration'])->name('migration');
            Route::post('/migration/{property}', [ProjectApiConnectionController::class, 'adminMigrateProperty'])->name('migrate-property');
            Route::get('/{connection}', [ProjectApiConnectionController::class, 'adminShow'])->name('show');
            Route::get('/{connection}/edit', [ProjectApiConnectionController::class, 'adminEdit'])->name('edit');
            Route::put('/{connection}', [ProjectApiConnectionController::class, 'adminUpdate'])->name('update');
            Route::post('/{connection}/test', [ProjectApiConnectionController::class, 'adminTest'])->name('test');
            Route::post('/{connection}/publish', [ProjectApiConnectionController::class, 'adminPublish'])->name('publish');
            Route::post('/{connection}/pause', [ProjectApiConnectionController::class, 'adminPause'])->name('pause');
            Route::post('/{connection}/archive', [ProjectApiConnectionController::class, 'adminArchive'])->name('archive');
            Route::post('/{connection}/import-apartments', [ProjectApiConnectionController::class, 'adminImportApartments'])->name('import-apartments');
            Route::delete('/{connection}', [ProjectApiConnectionController::class, 'adminDestroy'])->name('destroy');
        });

    Route::get('/maquette-mock', [MockMaquetteController::class, 'index'])
        ->middleware('permission:properties.view')
        ->name('maquette-mock.index');

    /*
    |--------------------------------------------------------------------------
    | Audit Logs
    |--------------------------------------------------------------------------
    */
    Route::get('users/logs', [AuditLogController::class, 'index'])
        ->name('users.logs');

    /*
    |--------------------------------------------------------------------------
    | Paramètres généraux
    |--------------------------------------------------------------------------
    */

    Route::get('/settings', [SettingController::class, 'index'])
        ->name('settings.index');

    Route::put('/settings', [SettingController::class, 'update'])
        ->name('settings.update');

    Route::post('/settings/maintenance/enable', [SettingController::class, 'enableMaintenance'])
        ->name('settings.maintenance.enable')
        ->middleware('permission:maintenance.manage');

    Route::post('/settings/maintenance/disable', [SettingController::class, 'disableMaintenance'])
        ->name('settings.maintenance.disable')
        ->middleware('permission:maintenance.manage');

    Route::post('/settings/theme', [SettingController::class, 'toggleTheme'])
        ->name('settings.theme.toggle');

    /*
    |--------------------------------------------------------------------------
    | Sauvegardes
    |--------------------------------------------------------------------------
    */

    Route::get('/backups', [BackupController::class, 'index'])
        ->name('backups.index');

    Route::post('/backups', [BackupController::class, 'store'])
        ->name('backups.store');

    Route::get('/backups/{filename}/download', [BackupController::class, 'download'])
        ->name('backups.download');

    Route::delete('/backups/{filename}', [BackupController::class, 'destroy'])
        ->name('backups.destroy');

    /*
    |--------------------------------------------------------------------------
    | Sources de prospects
    |--------------------------------------------------------------------------
    */

    Route::resource('client-sources', ClientSourceController::class);

    /*
    |--------------------------------------------------------------------------
    | Marketing - Campagnes
    |--------------------------------------------------------------------------
    */

    Route::resource('campaigns', CampaignController::class);
    Route::patch('campaigns/{campaign}/toggle-status', [CampaignController::class, 'toggleStatus'])
        ->name('campaigns.toggle-status');

    Route::get('/marketing/statistics', MarketingStatisticsController::class)
        ->name('marketing.statistics')
        ->middleware('permission:marketing.statistics.view');

    /*
    |--------------------------------------------------------------------------
    | Marketing - Newsletters
    |--------------------------------------------------------------------------
    */

    Route::resource('newsletters', NewsletterController::class);
    Route::get('newsletters/{newsletter}/preview', [NewsletterController::class, 'preview'])
        ->name('newsletters.preview');
    Route::post('newsletters/{newsletter}/send', [NewsletterController::class, 'send'])
        ->name('newsletters.send');
    Route::post('newsletters/{newsletter}/schedule', [NewsletterController::class, 'schedule'])
        ->name('newsletters.schedule');
    Route::patch('newsletters/{newsletter}/cancel', [NewsletterController::class, 'cancel'])
        ->name('newsletters.cancel');

    /*
    |--------------------------------------------------------------------------
    | Communication - Messagerie interne
    |--------------------------------------------------------------------------
    */

    Route::resource('conversations', ConversationController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::post('conversations/{conversation}/reply', [ConversationController::class, 'reply'])
        ->name('conversations.reply');

    /*
    |--------------------------------------------------------------------------
    | Communication - Notes internes
    |--------------------------------------------------------------------------
    */

    Route::resource('notes', NoteController::class)->only(['index', 'store', 'destroy']);

    /*
    |--------------------------------------------------------------------------
    | Modes de paiement
    |--------------------------------------------------------------------------
    */

    Route::resource('payment-methods', PaymentMethodController::class);

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::post('/profile/logout-other-sessions', [ProfileController::class, 'logoutOtherSessions'])
        ->name('profile.logout-other-sessions');

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    */

    Route::resource('users', UserController::class);
    Route::get('/users/export/{format}', [UserController::class, 'export'])
        ->where('format', 'csv|xlsx')
        ->name('users.export');
    Route::post('/users/import', [UserController::class, 'import'])
        ->name('users.import');
    Route::get('/users/import/template', [UserController::class, 'importTemplate'])
        ->name('users.import.template');

    /*
    |--------------------------------------------------------------------------
    | Gestion MFA (Super Admin uniquement)
    |--------------------------------------------------------------------------
    */

    Route::patch('/users/{user}/enable-mfa',
        [UserController::class, 'enableMfa']
    )
        ->middleware('permission:mfa.manage')
        ->name('users.enableMfa');

    Route::patch('/users/{user}/disable-mfa',
        [UserController::class, 'disableMfa']
    )
        ->middleware('permission:mfa.manage')
        ->name('users.disableMfa');

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    */

    Route::resource('roles', RoleController::class);

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    */

    Route::resource('permissions', PermissionController::class);

    /*
    |--------------------------------------------------------------------------
    | Login History
    |--------------------------------------------------------------------------
    */

    Route::get('/login-histories', [LoginHistoryController::class, 'index'])
        ->name('login-histories.index');

    /*
    |--------------------------------------------------------------------------
    | Sécurité (MFA)
    |--------------------------------------------------------------------------
    */

    Route::prefix('security')->group(function () {

        Route::get('/', [TwoFactorController::class, 'index'])
            ->name('security.index');

    });
    /*
    |--------------------------------------------------------------------------
    |biens
    |--------------------------------------------------------------------------
    */
    Route::resource('property-types', PropertyTypeController::class);
    Route::resource('property-statuses', PropertyStatusController::class);
    Route::resource('projects', ProjectController::class);
    Route::prefix('projects/{project}')->name('projects.')->group(function () {
        Route::get('api-connections', [ProjectApiConnectionController::class, 'index'])
            ->name('api-connections.index');
        Route::post('api-connections', [ProjectApiConnectionController::class, 'store'])
            ->name('api-connections.store');
        Route::get('api-connections/{api_connection}/edit', [ProjectApiConnectionController::class, 'edit'])
            ->name('api-connections.edit');
        Route::put('api-connections/{api_connection}', [ProjectApiConnectionController::class, 'update'])
            ->name('api-connections.update');
        Route::post('api-connections/{api_connection}/test', [ProjectApiConnectionController::class, 'test'])
            ->name('api-connections.test');
        Route::post('api-connections/{api_connection}/publish', [ProjectApiConnectionController::class, 'publish'])
            ->name('api-connections.publish');
        Route::post('api-connections/{api_connection}/pause', [ProjectApiConnectionController::class, 'pause'])
            ->name('api-connections.pause');
        Route::post('api-connections/{api_connection}/archive', [ProjectApiConnectionController::class, 'archive'])
            ->name('api-connections.archive');
        Route::delete('api-connections/{api_connection}', [ProjectApiConnectionController::class, 'destroy'])
            ->name('api-connections.destroy');
    });
    Route::resource('phases', PhaseController::class);
    Route::patch('/properties/{property}/status', [PropertyController::class, 'updateStatus'])
        ->name('properties.status.update');
    Route::resource('properties', PropertyController::class);
    Route::prefix('property-attributes')->name('property-attributes.')
        ->middleware('role:Super Administrateur|Administrateur')
        ->group(function (): void {
            Route::get('/', [PropertyAttributeController::class, 'index'])->name('index');
            Route::get('/create', [PropertyAttributeController::class, 'create'])->name('create');
            Route::post('/', [PropertyAttributeController::class, 'store'])->name('store');
            Route::get('/{propertyAttribute}', [PropertyAttributeController::class, 'show'])->name('show');
            Route::get('/{propertyAttribute}/edit', [PropertyAttributeController::class, 'edit'])->name('edit');
            Route::put('/{propertyAttribute}', [PropertyAttributeController::class, 'update'])->name('update');
            Route::patch('/{propertyAttribute}/approve', [PropertyAttributeController::class, 'approve'])->name('approve');
            Route::patch('/{propertyAttribute}/reject', [PropertyAttributeController::class, 'reject'])->name('reject');
            Route::patch('/{propertyAttribute}/reopen', [PropertyAttributeController::class, 'reopen'])->name('reopen');
            Route::patch('/{propertyAttribute}/restore', [PropertyAttributeController::class, 'restore'])->name('restore');
            Route::patch('/{propertyAttribute}/active', [PropertyAttributeController::class, 'setActive'])->name('active');
            Route::patch('/{propertyAttribute}/disable', [PropertyAttributeController::class, 'disable'])->name('disable');
            Route::post('/{propertyAttribute}/options', [PropertyAttributeController::class, 'storeOption'])->name('options.store');
            Route::put('/{propertyAttribute}/options/{option}', [PropertyAttributeController::class, 'updateOption'])->name('options.update');
            Route::delete('/{propertyAttribute}/options/{option}', [PropertyAttributeController::class, 'destroyOption'])->name('options.destroy');
        });
    Route::get('/properties/export/{format}', [PropertyController::class, 'export'])
        ->where('format', 'csv|xlsx')
        ->name('properties.export');
    Route::post('/properties/import/preview', [PropertyController::class, 'previewImport'])
        ->name('properties.import.preview');
    Route::post('/properties/import', [PropertyController::class, 'confirmImport'])
        ->name('properties.import');
    Route::get('/properties/import/template', [PropertyController::class, 'importTemplate'])
        ->name('properties.import.template');
    Route::delete('property-images/{image}', [PropertyController::class, 'destroyImage'])
        ->name('property-images.destroy');
    Route::delete('project-images/{image}', [ProjectController::class, 'destroyImage'])
        ->name('project-images.destroy');
    /*
        |--------------------------------------------------------------------------
        |clients
        |--------------------------------------------------------------------------
        */

    Route::resource('clients', ClientController::class);
    Route::get('/clients/export/{format}', [ClientController::class, 'export'])
        ->where('format', 'csv|xlsx')
        ->name('clients.export');
    Route::post('/clients/import', [ClientController::class, 'import'])
        ->name('clients.import');
    Route::get('/clients/import/template', [ClientController::class, 'importTemplate'])
        ->name('clients.import.template');
    Route::resource('client-fields', ClientFieldController::class);
    Route::resource('inquiries', InquiryController::class)->only(['index', 'show', 'update', 'destroy']);
    Route::post('inquiries/{inquiry}/assign', [InquiryController::class, 'assign'])->name('inquiries.assign');
    Route::post('inquiries/{inquiry}/confirm', [InquiryController::class, 'confirm'])->name('inquiries.confirm');
    Route::post('inquiries/{inquiry}/propose-date', [InquiryController::class, 'proposeDate'])->name('inquiries.proposeDate');
    Route::post('inquiries/{inquiry}/cancel', [InquiryController::class, 'cancel'])->name('inquiries.cancel');
    Route::post('inquiries/{inquiry}/mark-processed', [InquiryController::class, 'markProcessed'])->name('inquiries.markProcessed');
    Route::post('inquiries/{inquiry}/close', [InquiryController::class, 'close'])->name('inquiries.close');
    Route::post('inquiries/{inquiry}/respond-email', [InquiryController::class, 'respondEmail'])->name('inquiries.respondEmail');
    Route::post('inquiries/{inquiry}/call', [InquiryController::class, 'call'])->name('inquiries.call');

    /*
    |--------------------------------------------------------------------------
    | Validations commerciales des acquisitions (Achats / Réservations)
    |--------------------------------------------------------------------------
    */
    Route::get('/commercial/validations', [CommercialAcquisitionController::class, 'index'])
        ->name('commercial.acquisitions.index');
    Route::post('/commercial/validations/{inquiry}/approve', [CommercialAcquisitionController::class, 'approve'])
        ->name('commercial.acquisitions.approve');
    Route::post('/commercial/validations/{inquiry}/reject', [CommercialAcquisitionController::class, 'reject'])
        ->name('commercial.acquisitions.reject');
    /*
        |--------------------------------------------------------------------------
        |rendez-vous
        |--------------------------------------------------------------------------
        */
    Route::get('/appointments/calendar', [AppointmentController::class, 'calendar'])
        ->name('appointments.calendar');

    Route::get('/appointments/events', [AppointmentController::class, 'events'])
        ->name('appointments.events');

    Route::post('/appointments/update-date', [AppointmentController::class, 'updateDate'])
        ->name('appointments.updateDate');

    Route::resource('visit-reports', VisitReportController::class);
    Route::resource('transactions', TransactionController::class);

    Route::resource('document-categories', DocumentCategoryController::class);
    Route::resource('documents', DocumentController::class);
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');

    Route::resource('tasks', TaskController::class);

    Route::resource('appointments', AppointmentController::class);

    /*
    |--------------------------------------------------------------------------
    | Dashboard widgets
    |--------------------------------------------------------------------------
    */
    Route::resource('dashboard-widgets', DashboardWidgetController::class)->except(['show']);
    Route::patch('dashboard-widgets/{dashboard_widget}/toggle', [DashboardWidgetController::class, 'toggle'])
        ->name('dashboard-widgets.toggle')
        ->middleware('permission:dashboard-widgets.toggle');

    /*
    |--------------------------------------------------------------------------
    | Reporting
    |--------------------------------------------------------------------------
    */

    Route::prefix('reports')
        ->middleware('permission:reporting.view')
        ->group(function () {
            Route::get('/', [ReportController::class, 'index'])
                ->name('reports.index');

            Route::get('/export/pdf', [ReportController::class, 'exportPdf'])
                ->middleware('permission:reporting.export')
                ->name('reports.export.pdf');

            Route::get('/export/excel', [ReportController::class, 'exportExcel'])
                ->middleware('permission:reporting.export')
                ->name('reports.export.excel');

            Route::get('/clients', [ClientReportController::class, 'index'])
                ->name('reports.clients');

            Route::get('/clients/export/pdf', [ClientReportController::class, 'exportPdf'])
                ->middleware('permission:reporting.export')
                ->name('reports.clients.export.pdf');

            Route::get('/clients/export/excel', [ClientReportController::class, 'exportExcel'])
                ->middleware('permission:reporting.export')
                ->name('reports.clients.export.excel');
        });

    /*
        |--------------------------------------------------------------------------
        |notifications
        |--------------------------------------------------------------------------
        */
    Route::match(['POST', 'PATCH'], '/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
});

/*
|--------------------------------------------------------------------------
| Challenge MFA
|--------------------------------------------------------------------------
| Ces routes doivent être accessibles après le login,
| mais AVANT que le middleware mfa soit validé.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active', 'maintenance'])->group(function () {
    // Afficher la page de vérification MFA.
    Route::get('/mfa-challenge', [MfaChallengeController::class, 'index'])
        ->name('mfa.challenge');

    // Vérifier le code MFA avec limitation des tentatives.
    Route::post('/mfa-challenge', [MfaChallengeController::class, 'verify'])
        ->middleware('throttle:mfa-challenge')
        ->name('mfa.verify');

});

require __DIR__.'/fortify.php';
require __DIR__.'/auth.php';
