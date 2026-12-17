<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Rôles (les permissions sont créées par la migration 2026_08_18_110000_create_all_permissions_and_assign_roles)
            RolePermissionSeeder::class,

            // Utilisateurs de démonstration
            UserSeeder::class,

            // Référentiels métiers
            ProjectSeeder::class,
            PropertyTypeSeeder::class,
            PropertyStatusSeeder::class,
            PhaseSeeder::class,
            ClientSourceSeeder::class,
            PaymentMethodSeeder::class,
            DocumentCategorySeeder::class,
            ClientFieldSeeder::class,
            SettingSeeder::class,

            // Données fonctionnelles
            PropertySeeder::class,
            PropertyAttributeSeeder::class,
            ClientSeeder::class,
            AppointmentSeeder::class,
            VisitReportSeeder::class,
            TransactionSeeder::class,
            DocumentSeeder::class,
            TaskSeeder::class,

            // Marketing & Communication
            CampaignSeeder::class,
            NewsletterSeeder::class,
            ConversationSeeder::class,
            NoteSeeder::class,
            InquirySeeder::class,

            // Médias de démonstration (images projets/biens)
            MediaSeeder::class,
        ]);
    }
}
