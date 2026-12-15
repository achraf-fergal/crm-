<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    // Authentification
    public const LOGIN_SUCCESS = 'login_success';

    public const LOGIN_FAILED = 'login_failed';

    public const PASSWORD_CHANGED = 'password_changed';

    public const ACCOUNT_LOCKED = 'account_locked';

    public const LOGOUT = 'logout';

    public const MFA_LOGIN_SUCCESS = 'mfa_login_success';

    public const MFA_LOGIN_FAILED = 'mfa_login_failed';

    public const MFA_REQUIRED = 'mfa_required';

    public const MFA_DISABLED = 'mfa_disabled';

    public const LOGOUT_OTHER_SESSIONS = 'logout_other_sessions';

    // Profil / Compte utilisateur connecté
    public const PROFILE_UPDATED = 'profile_updated';

    public const ACCOUNT_DELETED = 'account_deleted';

    // Gestion des utilisateurs (admin)
    public const USER_CREATED = 'user_created';

    public const USER_UPDATED = 'user_updated';

    public const USER_DELETED = 'user_deleted';

    // Rôles
    public const ROLE_CREATED = 'role_created';

    public const ROLE_UPDATED = 'role_updated';

    public const ROLE_DELETED = 'role_deleted';

    public const ROLE_CHANGED = 'role_changed';

    // Permissions
    public const PERMISSION_CREATED = 'permission_created';

    public const PERMISSION_UPDATED = 'permission_updated';

    public const PERMISSION_DELETED = 'permission_deleted';

    // Projets
    public const PROJECT_CREATED = 'project_created';

    public const PROJECT_UPDATED = 'project_updated';

    public const PROJECT_DELETED = 'project_deleted';

    // Tranches (Phases)
    public const PHASE_CREATED = 'phase_created';

    public const PHASE_UPDATED = 'phase_updated';

    public const PHASE_DELETED = 'phase_deleted';

    // Types de biens
    public const PROPERTY_TYPE_CREATED = 'property_type_created';

    public const PROPERTY_TYPE_UPDATED = 'property_type_updated';

    public const PROPERTY_TYPE_DELETED = 'property_type_deleted';

    public const PROPERTY_ATTRIBUTE_CHANGED = 'property_attribute_changed';

    // Biens
    public const PROPERTY_CREATED = 'property_created';

    public const PROPERTY_UPDATED = 'property_updated';

    public const PROPERTY_STATUS_CHANGED = 'property_status_changed';

    public const PROPERTY_DELETED = 'property_deleted';

    // Clients
    public const CLIENT_CREATED = 'client_created';

    public const CLIENT_UPDATED = 'client_updated';

    public const CLIENT_DELETED = 'client_deleted';

    // Rendez-vous
    public const APPOINTMENT_CREATED = 'appointment_created';

    public const APPOINTMENT_UPDATED = 'appointment_updated';

    public const APPOINTMENT_DELETED = 'appointment_deleted';

    // Comptes rendus de visite
    public const VISIT_REPORT_CREATED = 'visit_report_created';

    public const VISIT_REPORT_UPDATED = 'visit_report_updated';

    public const VISIT_REPORT_DELETED = 'visit_report_deleted';

    // Transactions
    public const TRANSACTION_CREATED = 'transaction_created';

    public const TRANSACTION_UPDATED = 'transaction_updated';

    public const TRANSACTION_DELETED = 'transaction_deleted';

    // Catégories de documents
    public const DOCUMENT_CATEGORY_CREATED = 'document_category_created';

    public const DOCUMENT_CATEGORY_UPDATED = 'document_category_updated';

    public const DOCUMENT_CATEGORY_DELETED = 'document_category_deleted';

    // Documents
    public const DOCUMENT_CREATED = 'document_created';

    public const DOCUMENT_UPDATED = 'document_updated';

    public const DOCUMENT_DELETED = 'document_deleted';

    public const DOCUMENT_DOWNLOADED = 'document_downloaded';

    // Tâches
    public const TASK_CREATED = 'task_created';

    public const TASK_UPDATED = 'task_updated';

    public const TASK_DELETED = 'task_deleted';

    // Champs personnalisés clients
    public const CLIENT_FIELD_CREATED = 'client_field_created';

    public const CLIENT_FIELD_UPDATED = 'client_field_updated';

    public const CLIENT_FIELD_DELETED = 'client_field_deleted';

    // Paramètres généraux
    public const SETTINGS_UPDATED = 'settings_updated';

    // Sources de prospects
    public const CLIENT_SOURCE_CREATED = 'client_source_created';

    public const CLIENT_SOURCE_UPDATED = 'client_source_updated';

    public const CLIENT_SOURCE_DELETED = 'client_source_deleted';

    // Modes de paiement
    public const PAYMENT_METHOD_CREATED = 'payment_method_created';

    public const PAYMENT_METHOD_UPDATED = 'payment_method_updated';

    public const PAYMENT_METHOD_DELETED = 'payment_method_deleted';

    // Campagnes marketing
    public const CAMPAIGN_CREATED = 'campaign_created';

    public const CAMPAIGN_UPDATED = 'campaign_updated';

    public const CAMPAIGN_DELETED = 'campaign_deleted';

    // Demandes (inquiries)
    public const INQUIRY_CREATED = 'inquiry_created';

    public const INQUIRY_UPDATED = 'inquiry_updated';

    public const INQUIRY_DELETED = 'inquiry_deleted';

    protected $fillable = [
        'user_id',
        'email',
        'action',
        'description',
        'status',
        'reason',
        'ip_address',
        'user_agent',
        'risk_score',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function actions(): array
    {
        return [
            // Authentification
            self::LOGIN_SUCCESS => 'Connexion réussie',
            self::LOGIN_FAILED => 'Connexion échouée',
            self::PASSWORD_CHANGED => 'Changement de mot de passe',
            self::ACCOUNT_LOCKED => 'Compte bloqué',
            self::LOGOUT => 'Déconnexion',
            self::MFA_LOGIN_SUCCESS => 'Connexion MFA réussie',
            self::MFA_LOGIN_FAILED => 'Échec de vérification MFA',
            self::MFA_REQUIRED => 'MFA requis',
            self::MFA_DISABLED => 'MFA désactivé',
            self::LOGOUT_OTHER_SESSIONS => 'Déconnexion des autres sessions',

            // Profil / Compte utilisateur connecté
            self::PROFILE_UPDATED => 'Mise à jour du profil',
            self::ACCOUNT_DELETED => 'Suppression du compte',

            // Gestion des utilisateurs (admin)
            self::USER_CREATED => 'Création d’un utilisateur',
            self::USER_UPDATED => 'Modification d’un utilisateur',
            self::USER_DELETED => 'Suppression d’un utilisateur',

            // Rôles
            self::ROLE_CREATED => 'Création d’un rôle',
            self::ROLE_UPDATED => 'Modification d’un rôle',
            self::ROLE_DELETED => 'Suppression d’un rôle',
            self::ROLE_CHANGED => 'Changement de rôle',

            // Permissions
            self::PERMISSION_CREATED => 'Création d’une permission',
            self::PERMISSION_UPDATED => 'Modification d’une permission',
            self::PERMISSION_DELETED => 'Suppression d’une permission',

            // Projets
            self::PROJECT_CREATED => 'Création d’un projet',
            self::PROJECT_UPDATED => 'Modification d’un projet',
            self::PROJECT_DELETED => 'Suppression d’un projet',

            // Tranches (Phases)
            self::PHASE_CREATED => 'Création d’une tranche',
            self::PHASE_UPDATED => 'Modification d’une tranche',
            self::PHASE_DELETED => 'Suppression d’une tranche',

            // Types de biens
            self::PROPERTY_TYPE_CREATED => 'Création d’un type de bien',
            self::PROPERTY_TYPE_UPDATED => 'Modification d’un type de bien',
            self::PROPERTY_TYPE_DELETED => 'Suppression d’un type de bien',

            // Attributs dynamiques des biens
            self::PROPERTY_ATTRIBUTE_CHANGED => 'Gestion d’un attribut dynamique',

            // Biens
            self::PROPERTY_CREATED => 'Création d’un bien',
            self::PROPERTY_UPDATED => 'Modification d’un bien',
            self::PROPERTY_DELETED => 'Suppression d’un bien',

            self::PROPERTY_STATUS_CHANGED => "Changement du statut d'un bien",

            // Clients
            self::CLIENT_CREATED => 'Création d’un client',
            self::CLIENT_UPDATED => 'Modification d’un client',
            self::CLIENT_DELETED => 'Suppression d’un client',

            // Rendez-vous
            self::APPOINTMENT_CREATED => 'Création d’un rendez-vous',
            self::APPOINTMENT_UPDATED => 'Modification d’un rendez-vous',
            self::APPOINTMENT_DELETED => 'Suppression d’un rendez-vous',

            // Comptes rendus de visite
            self::VISIT_REPORT_CREATED => 'Création d’un compte rendu de visite',
            self::VISIT_REPORT_UPDATED => 'Modification d’un compte rendu de visite',
            self::VISIT_REPORT_DELETED => 'Suppression d’un compte rendu de visite',

            // Transactions
            self::TRANSACTION_CREATED => 'Création d’une transaction',
            self::TRANSACTION_UPDATED => 'Modification d’une transaction',
            self::TRANSACTION_DELETED => 'Suppression d’une transaction',

            // Catégories de documents
            self::DOCUMENT_CATEGORY_CREATED => 'Création d’une catégorie de document',
            self::DOCUMENT_CATEGORY_UPDATED => 'Modification d’une catégorie de document',
            self::DOCUMENT_CATEGORY_DELETED => 'Suppression d’une catégorie de document',

            // Documents
            self::DOCUMENT_CREATED => 'Création d’un document',
            self::DOCUMENT_UPDATED => 'Modification d’un document',
            self::DOCUMENT_DELETED => 'Suppression d’un document',
            self::DOCUMENT_DOWNLOADED => 'Téléchargement d’un document',

            // Tâches
            self::TASK_CREATED => 'Création d’une tâche',
            self::TASK_UPDATED => 'Modification d’une tâche',
            self::TASK_DELETED => 'Suppression d’une tâche',

            // Champs personnalisés clients
            self::CLIENT_FIELD_CREATED => 'Création d’un champ personnalisé client',
            self::CLIENT_FIELD_UPDATED => 'Modification d’un champ personnalisé client',
            self::CLIENT_FIELD_DELETED => 'Suppression d’un champ personnalisé client',

            // Paramètres généraux
            self::SETTINGS_UPDATED => 'Mise à jour des paramètres généraux',

            // Sources de prospects
            self::CLIENT_SOURCE_CREATED => 'Création d’une source de prospect',
            self::CLIENT_SOURCE_UPDATED => 'Modification d’une source de prospect',
            self::CLIENT_SOURCE_DELETED => 'Suppression d’une source de prospect',

            // Modes de paiement
            self::PAYMENT_METHOD_CREATED => 'Création d’un mode de paiement',
            self::PAYMENT_METHOD_UPDATED => 'Modification d’un mode de paiement',
            self::PAYMENT_METHOD_DELETED => 'Suppression d’un mode de paiement',

            // Campagnes marketing
            self::CAMPAIGN_CREATED => 'Création d’une campagne marketing',
            self::CAMPAIGN_UPDATED => 'Modification d’une campagne marketing',
            self::CAMPAIGN_DELETED => 'Suppression d’une campagne marketing',

            // Demandes (inquiries)
            self::INQUIRY_CREATED => 'Création d’une demande',
            self::INQUIRY_UPDATED => 'Modification d’une demande',
            self::INQUIRY_DELETED => 'Suppression d’une demande',
        ];
    }

    public static function riskLevel(string $action): array
    {
        return match ($action) {
            self::LOGIN_SUCCESS => ['score' => 5,  'label' => 'Faible'],
            self::LOGIN_FAILED => ['score' => 40, 'label' => 'Moyen'],
            self::ACCOUNT_LOCKED => ['score' => 80, 'label' => 'Élevé'],
            self::ROLE_CHANGED => ['score' => 90, 'label' => 'Élevé'],
            self::PASSWORD_CHANGED => ['score' => 50, 'label' => 'Moyen'],
            self::MFA_LOGIN_FAILED => ['score' => 70, 'label' => 'Élevé'],
            self::MFA_LOGIN_SUCCESS => ['score' => 5,  'label' => 'Faible'],
            self::LOGOUT => ['score' => 0,  'label' => 'Aucun'],

            self::PHASE_CREATED, self::PROJECT_CREATED, self::PROPERTY_TYPE_CREATED, self::PROPERTY_CREATED => ['score' => 15, 'label' => 'Faible'],
            self::PHASE_UPDATED, self::PROJECT_UPDATED, self::PROPERTY_TYPE_UPDATED, self::PROPERTY_UPDATED, self::PROPERTY_STATUS_CHANGED => ['score' => 30, 'label' => 'Moyen'],
            self::PROPERTY_ATTRIBUTE_CHANGED => ['score' => 30, 'label' => 'Moyen'],
            self::PHASE_DELETED, self::PROJECT_DELETED, self::PROPERTY_TYPE_DELETED, self::PROPERTY_DELETED => ['score' => 60, 'label' => 'Moyen-élevé'],

            self::PERMISSION_CREATED => ['score' => 70, 'label' => 'Élevé'],
            self::PERMISSION_UPDATED => ['score' => 75, 'label' => 'Élevé'],
            self::PERMISSION_DELETED => ['score' => 90, 'label' => 'Élevé'],

            self::ROLE_CREATED => ['score' => 75, 'label' => 'Élevé'],
            self::ROLE_UPDATED => ['score' => 80, 'label' => 'Élevé'],
            self::ROLE_DELETED => ['score' => 95, 'label' => 'Élevé'],

            self::USER_CREATED => ['score' => 60, 'label' => 'Moyen-élevé'],
            self::USER_UPDATED => ['score' => 65, 'label' => 'Moyen-élevé'],
            self::USER_DELETED => ['score' => 90, 'label' => 'Élevé'],

            self::MFA_REQUIRED => ['score' => 55, 'label' => 'Moyen'],
            self::MFA_DISABLED => ['score' => 85, 'label' => 'Élevé'],

            self::LOGOUT_OTHER_SESSIONS => ['score' => 45, 'label' => 'Moyen'],
            self::PROFILE_UPDATED => ['score' => 25, 'label' => 'Faible'],
            self::ACCOUNT_DELETED => ['score' => 85, 'label' => 'Élevé'],

            self::CLIENT_CREATED, self::CLIENT_FIELD_CREATED => ['score' => 20, 'label' => 'Faible'],

            self::CLIENT_UPDATED, self::CLIENT_FIELD_UPDATED => ['score' => 35, 'label' => 'Moyen'],

            self::CLIENT_DELETED, self::CLIENT_FIELD_DELETED => ['score' => 70, 'label' => 'Élevé'],

            self::APPOINTMENT_CREATED => ['score' => 20, 'label' => 'Faible'],

            self::APPOINTMENT_UPDATED => ['score' => 35, 'label' => 'Moyen'],

            self::APPOINTMENT_DELETED => ['score' => 70, 'label' => 'Élevé'],

            self::VISIT_REPORT_CREATED => ['score' => 20, 'label' => 'Faible'],

            self::VISIT_REPORT_UPDATED => ['score' => 35, 'label' => 'Moyen'],

            self::VISIT_REPORT_DELETED => ['score' => 65, 'label' => 'Moyen-élevé'],

            self::TRANSACTION_CREATED => ['score' => 25, 'label' => 'Faible'],

            self::TRANSACTION_UPDATED => ['score' => 40, 'label' => 'Moyen'],

            self::TRANSACTION_DELETED => ['score' => 75, 'label' => 'Élevé'],

            self::DOCUMENT_CATEGORY_CREATED => ['score' => 15, 'label' => 'Faible'],
            self::DOCUMENT_CATEGORY_UPDATED => ['score' => 25, 'label' => 'Faible'],
            self::DOCUMENT_CATEGORY_DELETED => ['score' => 50, 'label' => 'Moyen'],

            self::DOCUMENT_CREATED => ['score' => 20, 'label' => 'Faible'],
            self::DOCUMENT_UPDATED => ['score' => 30, 'label' => 'Moyen'],
            self::DOCUMENT_DOWNLOADED => ['score' => 10, 'label' => 'Faible'],
            self::DOCUMENT_DELETED => ['score' => 60, 'label' => 'Moyen-élevé'],

            self::TASK_CREATED => ['score' => 15, 'label' => 'Faible'],
            self::TASK_UPDATED => ['score' => 25, 'label' => 'Faible'],
            self::TASK_DELETED => ['score' => 45, 'label' => 'Moyen'],

            self::SETTINGS_UPDATED => ['score' => 35, 'label' => 'Moyen'],

            self::CLIENT_SOURCE_CREATED => ['score' => 15, 'label' => 'Faible'],
            self::CLIENT_SOURCE_UPDATED => ['score' => 25, 'label' => 'Faible'],
            self::CLIENT_SOURCE_DELETED => ['score' => 40, 'label' => 'Moyen'],

            self::PAYMENT_METHOD_CREATED => ['score' => 15, 'label' => 'Faible'],
            self::PAYMENT_METHOD_UPDATED => ['score' => 25, 'label' => 'Faible'],
            self::PAYMENT_METHOD_DELETED => ['score' => 40, 'label' => 'Moyen'],

            self::CAMPAIGN_CREATED => ['score' => 15, 'label' => 'Faible'],
            self::CAMPAIGN_UPDATED => ['score' => 25, 'label' => 'Faible'],
            self::CAMPAIGN_DELETED => ['score' => 40, 'label' => 'Moyen'],

            self::INQUIRY_CREATED => ['score' => 15, 'label' => 'Faible'],
            self::INQUIRY_UPDATED => ['score' => 25, 'label' => 'Faible'],
            self::INQUIRY_DELETED => ['score' => 45, 'label' => 'Moyen'],

            default => ['score' => 10, 'label' => 'Faible'],
        };
    }
}
