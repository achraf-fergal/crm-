<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Crée les paramètres généraux par défaut de l'application.
     */
    public function run(): void
    {
        $settings = [
            // Général
            [
                'key' => 'site_name',
                'value' => 'CRM Immobilier',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Nom de l\'agence',
                'description' => null,
                'sort_order' => 0,
            ],
            [
                'key' => 'site_phone',
                'value' => '0522445566',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Téléphone',
                'description' => null,
                'sort_order' => 1,
            ],
            [
                'key' => 'site_email',
                'value' => 'contact@crm-immobilier.test',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Email',
                'description' => null,
                'sort_order' => 2,
            ],
            [
                'key' => 'site_address',
                'value' => '123 Boulevard Zerktouni, Casablanca, Maroc',
                'type' => 'text',
                'group' => 'general',
                'label' => 'Adresse',
                'description' => null,
                'sort_order' => 3,
            ],

            // Régional
            [
                'key' => 'currency',
                'value' => 'MAD',
                'type' => 'string',
                'group' => 'regional',
                'label' => 'Devise',
                'description' => null,
                'sort_order' => 0,
            ],
            [
                'key' => 'timezone',
                'value' => 'Africa/Casablanca',
                'type' => 'string',
                'group' => 'regional',
                'label' => 'Fuseau horaire',
                'description' => null,
                'sort_order' => 1,
            ],
            [
                'key' => 'date_format',
                'value' => 'd/m/Y',
                'type' => 'string',
                'group' => 'regional',
                'label' => 'Format de date',
                'description' => null,
                'sort_order' => 2,
            ],
            [
                'key' => 'time_format',
                'value' => 'H:i',
                'type' => 'string',
                'group' => 'regional',
                'label' => 'Format d\'heure',
                'description' => null,
                'sort_order' => 3,
            ],

            // Métier
            [
                'key' => 'default_commission',
                'value' => '2.5',
                'type' => 'number',
                'group' => 'business',
                'label' => 'Commission par défaut (%)',
                'description' => null,
                'sort_order' => 0,
            ],
            [
                'key' => 'tva_rate',
                'value' => '20',
                'type' => 'number',
                'group' => 'business',
                'label' => 'TVA (%)',
                'description' => null,
                'sort_order' => 1,
            ],

            // Notifications
            [
                'key' => 'notifications_enabled',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'notifications',
                'label' => 'Activer les notifications',
                'description' => 'Interrupteur principal du système de notifications.',
                'sort_order' => 0,
            ],
            [
                'key' => 'email_notifications_enabled',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'notifications',
                'label' => 'Activer les notifications par email',
                'description' => 'Envoie également les notifications par email en plus de l\'interface.',
                'sort_order' => 1,
            ],
            [
                'key' => 'notification_email_default',
                'value' => 'admin@crm-immobilier.test',
                'type' => 'string',
                'group' => 'notifications',
                'label' => 'Email de notification par défaut',
                'description' => 'Adresse email recevant les alertes système importantes.',
                'sort_order' => 2,
            ],
            [
                'key' => 'daily_digest_enabled',
                'value' => '0',
                'type' => 'boolean',
                'group' => 'notifications',
                'label' => 'Activer le résumé quotidien',
                'description' => 'Envoie un email récapitulatif une fois par jour.',
                'sort_order' => 3,
            ],
            [
                'key' => 'clean_read_notifications_after_days',
                'value' => '30',
                'type' => 'number',
                'group' => 'notifications',
                'label' => 'Supprimer les notifications lues après (jours)',
                'description' => 'Durée de conservation des notifications marquées comme lues.',
                'sort_order' => 4,
            ],

            // Sauvegardes
            [
                'key' => 'backup_enabled',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'backup',
                'label' => 'Activer les sauvegardes automatiques',
                'description' => 'Lance automatiquement les sauvegardes selon la fréquence choisie.',
                'sort_order' => 0,
            ],
            [
                'key' => 'backup_frequency',
                'value' => 'daily',
                'type' => 'select',
                'group' => 'backup',
                'label' => 'Fréquence des sauvegardes',
                'description' => null,
                'sort_order' => 1,
            ],
            [
                'key' => 'backup_keep_count',
                'value' => '7',
                'type' => 'number',
                'group' => 'backup',
                'label' => 'Nombre de sauvegardes à conserver',
                'description' => 'Les sauvegardes plus anciennes seront supprimées automatiquement.',
                'sort_order' => 2,
            ],
            [
                'key' => 'backup_storage_disk',
                'value' => 'local',
                'type' => 'select',
                'group' => 'backup',
                'label' => 'Disque de stockage',
                'description' => 'Local est suffisant pour un environnement de démonstration.',
                'sort_order' => 3,
            ],
            [
                'key' => 'backup_mysqldump_path',
                'value' => '',
                'type' => 'string',
                'group' => 'backup',
                'label' => 'Chemin de mysqldump',
                'description' => 'Laisser vide pour utiliser la commande du PATH. Ex: C:\\xampp\\mysql\\bin\\mysqldump.exe',
                'sort_order' => 4,
            ],
            [
                'key' => 'backup_include_files',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'backup',
                'label' => 'Inclure les fichiers dans la sauvegarde',
                'description' => 'Inclut les documents, photos et autres fichiers uploadés.',
                'sort_order' => 5,
            ],
            [
                'key' => 'backup_email_notifications',
                'value' => 'admin@crm-immobilier.test',
                'type' => 'string',
                'group' => 'backup',
                'label' => 'Email de notification après sauvegarde',
                'description' => 'Adresse email informée du succès ou de l\'échec de la sauvegarde.',
                'sort_order' => 6,
            ],

            // Maintenance
            [
                'key' => 'maintenance_mode',
                'value' => '0',
                'type' => 'boolean',
                'group' => 'maintenance',
                'label' => 'Mode maintenance',
                'description' => 'Rend le site inaccessible aux utilisateurs non autorisés.',
                'sort_order' => 0,
            ],
            [
                'key' => 'maintenance_message',
                'value' => 'Le site est momentanément indisponible pour maintenance. Merci de revenir plus tard.',
                'type' => 'text',
                'group' => 'maintenance',
                'label' => 'Message de maintenance',
                'description' => 'Message affiché sur la page de maintenance.',
                'sort_order' => 1,
            ],
            [
                'key' => 'maintenance_allowed_ips',
                'value' => '',
                'type' => 'text',
                'group' => 'maintenance',
                'label' => 'IPs autorisées (une par ligne)',
                'description' => 'Ces adresses IP peuvent toujours accéder au site en maintenance.',
                'sort_order' => 2,
            ],
            [
                'key' => 'maintenance_end_time',
                'value' => '',
                'type' => 'string',
                'group' => 'maintenance',
                'label' => 'Fin de maintenance prévue',
                'description' => 'Optionnel. Format : Y-m-d H:i. Utilisé pour affichage et planification.',
                'sort_order' => 3,
            ],

            // SMTP
            [
                'key' => 'smtp_host',
                'value' => '',
                'type' => 'string',
                'group' => 'smtp',
                'label' => 'Serveur SMTP',
                'description' => null,
                'sort_order' => 0,
            ],
            [
                'key' => 'smtp_port',
                'value' => '587',
                'type' => 'number',
                'group' => 'smtp',
                'label' => 'Port SMTP',
                'description' => null,
                'sort_order' => 1,
            ],
            [
                'key' => 'smtp_username',
                'value' => '',
                'type' => 'string',
                'group' => 'smtp',
                'label' => 'Utilisateur SMTP',
                'description' => null,
                'sort_order' => 2,
            ],
            [
                'key' => 'smtp_password',
                'value' => '',
                'type' => 'password',
                'group' => 'smtp',
                'label' => 'Mot de passe SMTP',
                'description' => null,
                'sort_order' => 3,
            ],
            [
                'key' => 'smtp_encryption',
                'value' => 'tls',
                'type' => 'string',
                'group' => 'smtp',
                'label' => 'Chiffrement',
                'description' => null,
                'sort_order' => 4,
            ],
            [
                'key' => 'smtp_from_address',
                'value' => '',
                'type' => 'string',
                'group' => 'smtp',
                'label' => 'Adresse d\'envoi',
                'description' => null,
                'sort_order' => 5,
            ],
            [
                'key' => 'smtp_from_name',
                'value' => 'CRM Immobilier',
                'type' => 'string',
                'group' => 'smtp',
                'label' => 'Nom d\'envoi',
                'description' => null,
                'sort_order' => 6,
            ],

            // Apparence
            [
                'key' => 'theme_mode',
                'value' => 'light',
                'type' => 'select',
                'group' => 'appearance',
                'label' => 'Mode d\'affichage',
                'description' => null,
                'sort_order' => 0,
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
