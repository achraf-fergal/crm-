<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientSource;
use App\Models\Document;
use App\Models\Inquiry;
use App\Models\PaymentMethod;
use App\Models\Phase;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VisitReport;
use App\Observers\PhaseRagObserver;
use App\Observers\ProjectRagObserver;
use App\Observers\PropertyRagObserver;
use App\Policies\AppointmentPolicy;
use App\Policies\ClientPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\InquiryPolicy;
use App\Policies\PhasePolicy;
use App\Policies\ProjectApiConnectionPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\PropertyPolicy;
use App\Policies\RolePolicy;
use App\Policies\TaskPolicy;
use App\Policies\TransactionPolicy;
use App\Policies\UserPolicy;
use App\Policies\VisitReportPolicy;
use App\Services\Chatbot\ChatbotTurnDiagnostics;
use Database\Seeders\ClientSourceSeeder;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\PropertyStatusSeeder;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ChatbotTurnDiagnostics::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Property::observe(PropertyRagObserver::class);
        Project::observe(ProjectRagObserver::class);
        Phase::observe(PhaseRagObserver::class);

        $this->loadDynamicSettings();
        $this->seedDefaultConfigurationData();

        // Le cookie de bypass maintenance ne doit pas être chiffré pour que
        // le middleware natif Laravel puisse le lire en mode maintenance.
        EncryptCookies::except('laravel_maintenance');

        Gate::before(function ($user, $ability) {
            if ($user->hasRole('Super Administrateur')) {
                return true;
            }

            return null;
        });

        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(Inquiry::class, InquiryPolicy::class);
        Gate::policy(Phase::class, PhasePolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ProjectApiConnection::class, ProjectApiConnectionPolicy::class);
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(VisitReport::class, VisitReportPolicy::class);
    }

    /**
     * Charge les paramètres dynamiques depuis la base de données.
     * Cette méthode est sans risque si la table n'existe pas encore.
     */
    protected function loadDynamicSettings(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $siteName = setting('site_name');
            if ($siteName) {
                config(['app.name' => $siteName]);
            }

            $this->loadDynamicRegionalSettings();
            $this->loadDynamicMailSettings();
        } catch (\Throwable $e) {
            // Ignorer silencieusement si la base n'est pas encore prête.
        }
    }

    /**
     * Applique les paramètres régionaux dynamiques depuis la base de données.
     */
    protected function loadDynamicRegionalSettings(): void
    {
        $timezone = setting('timezone');
        if ($timezone) {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        }

        $currency = setting('currency');
        if ($currency) {
            config(['app.currency' => $currency]);
        }
    }

    /**
     * Applique les paramètres SMTP dynamiques depuis la base de données.
     * Si un hôte SMTP est configuré dans les paramètres, il prime sur le .env.
     */
    protected function loadDynamicMailSettings(): void
    {
        $host = setting('smtp_host');

        if (empty($host)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) setting('smtp_port', 587),
            'mail.mailers.smtp.username' => setting('smtp_username'),
            'mail.mailers.smtp.password' => setting('smtp_password'),
            'mail.mailers.smtp.encryption' => setting('smtp_encryption', 'tls'),
            'mail.from.address' => setting('smtp_from_address', config('mail.from.address')),
            'mail.from.name' => setting('smtp_from_name', config('mail.from.name')),
        ]);
    }

    /**
     * Crée les données de configuration par défaut si les tables sont vides.
     * Cette méthode est sans risque si les tables n'existent pas encore.
     */
    protected function seedDefaultConfigurationData(): void
    {
        try {
            if (Schema::hasTable('client_sources') && ClientSource::count() === 0) {
                app(ClientSourceSeeder::class)->run();
            }

            if (Schema::hasTable('payment_methods') && PaymentMethod::count() === 0) {
                app(PaymentMethodSeeder::class)->run();
            }

            if (Schema::hasTable('property_statuses') && PropertyStatus::count() === 0) {
                app(PropertyStatusSeeder::class)->run();
            }
        } catch (\Throwable $e) {
            // Ignorer silencieusement si la base n'est pas encore prête.
        }
    }
}
