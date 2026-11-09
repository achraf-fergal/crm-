<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Création de toutes les permissions et assignation aux rôles.
     *
     * Cette migration est la source unique de vérité pour les permissions.
     * Les seeders ne gèrent plus que les données métier.
     */
    public function up(): void
    {
        $permissions = [
            // Utilisateurs
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Rôles
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            // Permissions
            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',

            // Clients / Prospects
            'clients.view',
            'clients.create',
            'clients.edit',
            'clients.delete',

            // Sources de prospects
            'client-sources.view',
            'client-sources.create',
            'client-sources.edit',
            'client-sources.delete',

            // Champs personnalisés clients
            'client-fields.view',
            'client-fields.create',
            'client-fields.edit',
            'client-fields.delete',

            // Demandes / Inquiries
            'inquiries.view',
            'inquiries.edit',
            'inquiries.delete',

            // Biens
            'properties.view',
            'properties.create',
            'properties.edit',
            'properties.delete',

            // Images des biens
            'property-images.view',
            'property-images.create',
            'property-images.delete',

            // Types de biens
            'property-types.view',
            'property-types.create',
            'property-types.edit',
            'property-types.delete',

            // Statuts des biens
            'property-statuses.view',
            'property-statuses.create',
            'property-statuses.edit',
            'property-statuses.delete',

            // Projets immobiliers
            'projects.view',
            'projects.create',
            'projects.edit',
            'projects.delete',

            // Images des projets
            'project-images.view',
            'project-images.create',
            'project-images.delete',

            // Tranches
            'phases.view',
            'phases.create',
            'phases.edit',
            'phases.delete',

            // Rendez-vous
            'appointments.view',
            'appointments.create',
            'appointments.edit',
            'appointments.delete',

            // Rapports de visite
            'visit_reports.view',
            'visit_reports.create',
            'visit_reports.edit',
            'visit_reports.delete',

            // Transactions
            'transactions.view',
            'transactions.create',
            'transactions.edit',
            'transactions.delete',

            // Modes de paiement
            'payment-methods.view',
            'payment-methods.create',
            'payment-methods.edit',
            'payment-methods.delete',

            // Documents
            'documents.view',
            'documents.create',
            'documents.edit',
            'documents.delete',

            // Catégories de documents
            'document-categories.view',
            'document-categories.create',
            'document-categories.edit',
            'document-categories.delete',

            // Tâches
            'tasks.view',
            'tasks.create',
            'tasks.edit',
            'tasks.delete',

            // Paramètres généraux
            'settings.view',
            'settings.edit',

            // Sauvegardes
            'backups.view',
            'backups.create',
            'backups.download',
            'backups.delete',

            // Maintenance
            'maintenance.view',
            'maintenance.manage',

            // Notifications
            'notifications.view',
            'notifications.manage',

            // Reporting
            'reporting.view',
            'reporting.export',

            // Journal de connexion
            'login-history.view',

            // MFA
            'mfa.view',
            'mfa.manage',

            // Journal d'audit
            'audit-logs.view',

            // Marketing - Campagnes
            'campaigns.view',
            'campaigns.create',
            'campaigns.edit',
            'campaigns.delete',
            'campaigns.toggle',

            // Marketing - Statistiques
            'marketing.statistics.view',

            // Marketing - Newsletters
            'newsletters.view',
            'newsletters.create',
            'newsletters.edit',
            'newsletters.delete',
            'newsletters.send',
            'newsletters.preview',

            // Communication - Messagerie interne
            'messages.view',
            'messages.create',
            'messages.delete',

            // Communication - Notes internes
            'notes.view',
            'notes.create',
            'notes.edit',
            'notes.delete',

            // Dashboard widgets
            'dashboard-widgets.view',
            'dashboard-widgets.create',
            'dashboard-widgets.edit',
            'dashboard-widgets.delete',
            'dashboard-widgets.toggle',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // Rafraîchir le cache de Spatie Permission avant d'assigner les rôles
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $super = Role::firstOrCreate(['name' => 'Super Administrateur', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']);
        $commercial = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);
        $comptable = Role::firstOrCreate(['name' => 'Comptable', 'guard_name' => 'web']);

        // Super Administrateur : toutes les permissions
        $super->syncPermissions($permissions);

        // Administrateur : presque tout, sauf suppression d'utilisateurs
        $admin->syncPermissions([
            'users.view',
            'users.create',
            'users.edit',

            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',

            'clients.view',
            'clients.create',
            'clients.edit',
            'clients.delete',

            'client-sources.view',
            'client-sources.create',
            'client-sources.edit',
            'client-sources.delete',

            'client-fields.view',
            'client-fields.create',
            'client-fields.edit',
            'client-fields.delete',

            'inquiries.view',
            'inquiries.edit',
            'inquiries.delete',

            'properties.view',
            'properties.create',
            'properties.edit',
            'properties.delete',

            'property-images.view',
            'property-images.create',
            'property-images.delete',

            'property-types.view',
            'property-types.create',
            'property-types.edit',
            'property-types.delete',

            'property-statuses.view',
            'property-statuses.create',
            'property-statuses.edit',
            'property-statuses.delete',

            'projects.view',
            'projects.create',
            'projects.edit',
            'projects.delete',

            'project-images.view',
            'project-images.create',
            'project-images.delete',

            'phases.view',
            'phases.create',
            'phases.edit',
            'phases.delete',

            'appointments.view',
            'appointments.create',
            'appointments.edit',
            'appointments.delete',

            'visit_reports.view',
            'visit_reports.create',
            'visit_reports.edit',
            'visit_reports.delete',

            'transactions.view',
            'transactions.create',
            'transactions.edit',
            'transactions.delete',

            'payment-methods.view',
            'payment-methods.create',
            'payment-methods.edit',
            'payment-methods.delete',

            'documents.view',
            'documents.create',
            'documents.edit',
            'documents.delete',

            'document-categories.view',
            'document-categories.create',
            'document-categories.edit',
            'document-categories.delete',

            'tasks.view',
            'tasks.create',
            'tasks.edit',
            'tasks.delete',

            'settings.view',
            'settings.edit',

            'backups.view',
            'backups.create',
            'backups.download',
            'backups.delete',

            'maintenance.view',
            'maintenance.manage',

            'notifications.view',
            'notifications.manage',

            'reporting.view',
            'reporting.export',

            'login-history.view',

            'mfa.view',
            'mfa.manage',

            'audit-logs.view',

            // Marketing
            'campaigns.view',
            'campaigns.create',
            'campaigns.edit',
            'campaigns.delete',
            'campaigns.toggle',

            'marketing.statistics.view',

            'newsletters.view',
            'newsletters.create',
            'newsletters.edit',
            'newsletters.delete',
            'newsletters.send',
            'newsletters.preview',

            // Communication
            'messages.view',
            'messages.create',
            'messages.delete',

            'notes.view',
            'notes.create',
            'notes.edit',
            'notes.delete',

            'dashboard-widgets.view',
            'dashboard-widgets.create',
            'dashboard-widgets.edit',
            'dashboard-widgets.delete',
            'dashboard-widgets.toggle',
        ]);

        // Commercial : opérationnel au quotidien
        $commercial->syncPermissions([
            'clients.view',
            'clients.create',
            'clients.edit',

            'client-sources.view',

            'client-fields.view',

            'inquiries.view',
            'inquiries.edit',

            'properties.view',

            'property-types.view',
            'property-statuses.view',

            'phases.view',
            'projects.view',

            'project-images.view',

            'appointments.view',
            'appointments.create',
            'appointments.edit',

            'visit_reports.view',
            'visit_reports.create',
            'visit_reports.edit',

            'transactions.view',
            'transactions.create',
            'transactions.edit',

            'documents.view',
            'documents.create',
            'documents.edit',

            'tasks.view',
            'tasks.create',
            'tasks.edit',

            'notifications.view',

            'reporting.view',

            // Marketing limité
            'campaigns.view',
            'marketing.statistics.view',
            'newsletters.view',

            // Communication
            'messages.view',
            'messages.create',
            'messages.delete',

            'notes.view',
            'notes.create',
            'notes.edit',
            'notes.delete',
        ]);

        // Comptable : lecture des clients et transactions uniquement
        $comptable->syncPermissions([
            'clients.view',
            'transactions.view',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissions = [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',

            'clients.view',
            'clients.create',
            'clients.edit',
            'clients.delete',
            'client-sources.view',
            'client-sources.create',
            'client-sources.edit',
            'client-sources.delete',
            'client-fields.view',
            'client-fields.create',
            'client-fields.edit',
            'client-fields.delete',
            'inquiries.view',
            'inquiries.edit',
            'inquiries.delete',
            'properties.view',
            'properties.create',
            'properties.edit',
            'properties.delete',
            'property-images.view',
            'property-images.create',
            'property-images.delete',
            'property-types.view',
            'property-types.create',
            'property-types.edit',
            'property-types.delete',
            'property-statuses.view',
            'property-statuses.create',
            'property-statuses.edit',
            'property-statuses.delete',
            'projects.view',
            'projects.create',
            'projects.edit',
            'projects.delete',
            'project-images.view',
            'project-images.create',
            'project-images.delete',
            'phases.view',
            'phases.create',
            'phases.edit',
            'phases.delete',
            'appointments.view',
            'appointments.create',
            'appointments.edit',
            'appointments.delete',
            'visit_reports.view',
            'visit_reports.create',
            'visit_reports.edit',
            'visit_reports.delete',
            'transactions.view',
            'transactions.create',
            'transactions.edit',
            'transactions.delete',
            'payment-methods.view',
            'payment-methods.create',
            'payment-methods.edit',
            'payment-methods.delete',
            'documents.view',
            'documents.create',
            'documents.edit',
            'documents.delete',
            'document-categories.view',
            'document-categories.create',
            'document-categories.edit',
            'document-categories.delete',
            'tasks.view',
            'tasks.create',
            'tasks.edit',
            'tasks.delete',
            'settings.view',
            'settings.edit',
            'backups.view',
            'backups.create',
            'backups.download',
            'backups.delete',
            'maintenance.view',
            'maintenance.manage',
            'notifications.view',
            'notifications.manage',
            'reporting.view',
            'reporting.export',
            'login-history.view',
            'mfa.view',
            'mfa.manage',
            'audit-logs.view',
            'campaigns.view',
            'campaigns.create',
            'campaigns.edit',
            'campaigns.delete',
            'campaigns.toggle',
            'marketing.statistics.view',
            'newsletters.view',
            'newsletters.create',
            'newsletters.edit',
            'newsletters.delete',
            'newsletters.send',
            'newsletters.preview',
            'messages.view',
            'messages.create',
            'messages.delete',
            'notes.view',
            'notes.create',
            'notes.edit',
            'notes.delete',
            'dashboard-widgets.view',
            'dashboard-widgets.create',
            'dashboard-widgets.edit',
            'dashboard-widgets.delete',
            'dashboard-widgets.toggle',
        ];

        $roles = Role::whereIn('name', [
            'Super Administrateur',
            'Administrateur',
            'Commercial',
            'Comptable',
        ])->get();

        foreach ($roles as $role) {
            $role->revokePermissionTo($permissions);
        }

        foreach ($permissions as $permission) {
            Permission::where('name', $permission)
                ->where('guard_name', 'web')
                ->delete();
        }
    }
};
