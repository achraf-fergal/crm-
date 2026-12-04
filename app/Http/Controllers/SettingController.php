<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:settings.view', only: ['index']),
            new Middleware('permission:settings.edit', only: ['update']),
            new Middleware('permission:maintenance.manage', only: ['enableMaintenance', 'disableMaintenance']),
        ];
    }

    /**
     * Liste des groupes et paramètres disponibles.
     */
    protected array $settingDefinitions = [
        'general' => [
            ['key' => 'site_name', 'label' => 'Nom de l\'agence', 'type' => 'string', 'default' => 'CRM Immobilier'],
            ['key' => 'site_phone', 'label' => 'Téléphone', 'type' => 'string', 'default' => ''],
            ['key' => 'site_email', 'label' => 'Email', 'type' => 'string', 'default' => ''],
            ['key' => 'site_address', 'label' => 'Adresse', 'type' => 'text', 'default' => ''],
            ['key' => 'site_description', 'label' => 'Description de l\'agence', 'type' => 'text', 'default' => ''],
            ['key' => 'site_mission', 'label' => 'Mission de l\'agence', 'type' => 'text', 'default' => ''],
            ['key' => 'site_history', 'label' => 'Histoire de l\'agence', 'type' => 'text', 'default' => ''],
            ['key' => 'site_team', 'label' => 'Équipe de l\'agence', 'type' => 'text', 'default' => ''],
            ['key' => 'site_logo', 'label' => 'Logo', 'type' => 'file', 'default' => ''],
            ['key' => 'site_favicon', 'label' => 'Favicon', 'type' => 'file', 'default' => ''],
            ['key' => 'theme_mode', 'label' => 'Mode d\'affichage', 'type' => 'select', 'options' => ['light' => 'Clair', 'dark' => 'Sombre', 'auto' => 'Auto'], 'default' => 'light'],
        ],
        'regional' => [
            ['key' => 'currency', 'label' => 'Devise', 'type' => 'string', 'default' => 'MAD'],
            ['key' => 'timezone', 'label' => 'Fuseau horaire', 'type' => 'string', 'default' => 'Africa/Casablanca'],
        ],
        'notifications' => [
            ['key' => 'notifications_enabled', 'label' => 'Activer les notifications', 'type' => 'boolean', 'default' => true],
            ['key' => 'email_notifications_enabled', 'label' => 'Activer les notifications par email', 'type' => 'boolean', 'default' => true],
            ['key' => 'clean_read_notifications_after_days', 'label' => 'Supprimer les notifications lues après (jours)', 'type' => 'number', 'default' => 30],
        ],
        'backup' => [
            ['key' => 'backup_enabled', 'label' => 'Activer les sauvegardes automatiques', 'type' => 'boolean', 'default' => true],
            ['key' => 'backup_frequency', 'label' => 'Fréquence des sauvegardes', 'type' => 'select', 'options' => ['daily' => 'Quotidienne', 'weekly' => 'Hebdomadaire'], 'default' => 'daily'],
            ['key' => 'backup_keep_count', 'label' => 'Nombre de sauvegardes à conserver', 'type' => 'number', 'default' => 7],
            ['key' => 'backup_storage_disk', 'label' => 'Disque de stockage', 'type' => 'select', 'options' => ['local' => 'Local'], 'default' => 'local'],
            ['key' => 'backup_mysqldump_path', 'label' => 'Chemin de mysqldump', 'type' => 'string', 'default' => ''],
            ['key' => 'backup_include_files', 'label' => 'Inclure les fichiers dans la sauvegarde', 'type' => 'boolean', 'default' => true],
            ['key' => 'backup_email_notifications', 'label' => 'Email de notification après sauvegarde', 'type' => 'string', 'default' => ''],
        ],
        'maintenance' => [
            ['key' => 'maintenance_mode', 'label' => 'Mode maintenance', 'type' => 'boolean', 'default' => false],
            ['key' => 'maintenance_message', 'label' => 'Message de maintenance', 'type' => 'text', 'default' => 'Le site est momentanément indisponible pour maintenance. Merci de revenir plus tard.'],
            ['key' => 'maintenance_allowed_ips', 'label' => 'IPs autorisées (une par ligne)', 'type' => 'text', 'default' => ''],
            ['key' => 'maintenance_end_time', 'label' => 'Fin de maintenance prévue', 'type' => 'string', 'default' => ''],
        ],
        'smtp' => [
            ['key' => 'smtp_host', 'label' => 'Serveur SMTP', 'type' => 'string', 'default' => ''],
            ['key' => 'smtp_port', 'label' => 'Port SMTP', 'type' => 'number', 'default' => '587'],
            ['key' => 'smtp_username', 'label' => 'Utilisateur SMTP', 'type' => 'string', 'default' => ''],
            ['key' => 'smtp_password', 'label' => 'Mot de passe SMTP', 'type' => 'password', 'default' => ''],
            ['key' => 'smtp_encryption', 'label' => 'Chiffrement', 'type' => 'string', 'default' => 'tls'],
            ['key' => 'smtp_from_address', 'label' => 'Adresse d\'envoi', 'type' => 'string', 'default' => ''],
            ['key' => 'smtp_from_name', 'label' => 'Nom d\'envoi', 'type' => 'string', 'default' => 'CRM Immobilier'],
        ],
    ];

    public function index()
    {
        $this->ensureDefaultsExist();

        $settings = Setting::orderBy('group')
            ->orderBy('sort_order')
            ->get()
            ->keyBy('key');

        $groups = [
            'general' => 'Général',
            'regional' => 'Régional',
            'notifications' => 'Notifications',
            'backup' => 'Sauvegardes',
            'maintenance' => 'Maintenance',
            'smtp' => 'SMTP',
        ];

        $selectOptions = [];
        foreach ($this->getAllDefinitions() as $definition) {
            if (($definition['type'] ?? '') === 'select' && isset($definition['options'])) {
                $selectOptions[$definition['key']] = $definition['options'];
            }
        }

        return view('settings.index', compact('settings', 'groups', 'selectOptions'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
        ]);

        $submitted = $request->input('settings', []);
        $files = $request->file('settings', []);

        foreach ($this->getAllDefinitions() as $definition) {
            $key = $definition['key'];

            // Gestion des fichiers (logo, favicon)
            if ($definition['type'] === 'file' && isset($files[$key])) {
                $file = $files[$key];
                $path = $file->store('settings', 'public');
                Setting::setValue($key, $path, [
                    'type' => 'file',
                    'group' => $definition['group'],
                    'label' => $definition['label'],
                ]);

                continue;
            }

            // Si un fichier a été envoyé mais laisse l'ancienne valeur quand vide
            if ($definition['type'] === 'file' && ! isset($files[$key])) {
                continue;
            }

            $value = $submitted[$key] ?? null;

            // Protection SMTP password : ne pas écraser si champ laissé vide intentionnellement
            if ($definition['type'] === 'password' && blank($value)) {
                continue;
            }

            // Normalisation des booléens : une checkbox absente = false
            if ($definition['type'] === 'boolean') {
                $value = in_array($value, ['1', 'on', 'true', true, 1], true) ? '1' : '0';
            }

            Setting::setValue($key, $value, [
                'type' => $definition['type'],
                'group' => $definition['group'],
                'label' => $definition['label'],
            ]);
        }

        $risk = AuditLog::riskLevel('settings_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'settings_updated',
            'description' => 'Mise à jour des paramètres généraux',
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'risk_label' => $risk['label'],
                'groups' => array_keys($this->settingDefinitions),
            ],
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Paramètres enregistrés avec succès.');
    }

    /**
     * Active le mode maintenance depuis les paramètres.
     */
    public function enableMaintenance(Request $request)
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.maintenance_message' => ['nullable', 'string', 'max:500'],
            'settings.maintenance_allowed_ips' => ['nullable', 'string'],
            'settings.maintenance_end_time' => ['nullable', 'string'],
        ]);

        $settings = $validated['settings'];

        Setting::setValue('maintenance_mode', '1', [
            'type' => 'boolean',
            'group' => 'maintenance',
            'label' => 'Mode maintenance',
        ]);

        Setting::setValue('maintenance_message', $settings['maintenance_message'] ?? '', [
            'type' => 'text',
            'group' => 'maintenance',
            'label' => 'Message de maintenance',
        ]);

        Setting::setValue('maintenance_allowed_ips', $settings['maintenance_allowed_ips'] ?? '', [
            'type' => 'text',
            'group' => 'maintenance',
            'label' => 'IPs autorisées (une par ligne)',
        ]);

        Setting::setValue('maintenance_end_time', $settings['maintenance_end_time'] ?? '', [
            'type' => 'string',
            'group' => 'maintenance',
            'label' => 'Fin de maintenance prévue',
        ]);

        // Générer un secret de bypass et marquer la session de l'administrateur actuel
        // pour qu'il puisse continuer à naviguer et désactiver la maintenance.
        $secret = Str::random(32);
        Setting::setValue('maintenance_bypass_secret', $secret, [
            'type' => 'string',
            'group' => 'maintenance',
            'label' => 'Secret de bypass maintenance',
        ]);

        $request->session()->put('maintenance_bypass', true);

        return redirect()
            ->route('settings.index', ['#tab-maintenance'])
            ->withCookie(MaintenanceModeBypassCookie::create($secret))
            ->with('success', 'Mode maintenance activé.');
    }

    /**
     * Désactive le mode maintenance depuis les paramètres.
     */
    public function disableMaintenance(Request $request)
    {
        Setting::setValue('maintenance_mode', '0', [
            'type' => 'boolean',
            'group' => 'maintenance',
            'label' => 'Mode maintenance',
        ]);

        // Supprimer le secret de bypass, le fichier down et le flag de session.
        Setting::where('key', 'maintenance_bypass_secret')->delete();
        $request->session()->forget('maintenance_bypass');

        $downPath = storage_path('framework/down');
        if (File::exists($downPath)) {
            File::delete($downPath);
        }

        return redirect()
            ->route('settings.index', ['#tab-maintenance'])
            ->with('success', 'Mode maintenance désactivé.');
    }

    /**
     * Bascule le mode d'affichage clair/sombre depuis la topbar.
     */
    public function toggleTheme(Request $request)
    {
        $request->validate([
            'theme' => ['required', 'in:light,dark'],
        ]);

        Setting::setValue('theme_mode', $request->input('theme'), [
            'type' => 'select',
            'group' => 'general',
            'label' => 'Mode d\'affichage',
        ]);

        return response()->json(['success' => true, 'theme' => $request->input('theme')]);
    }

    /**
     * Assure l'existence des paramètres par défaut en base.
     */
    protected function ensureDefaultsExist(): void
    {
        $sortOrder = 0;

        foreach ($this->settingDefinitions as $group => $definitions) {
            foreach ($definitions as $index => $definition) {
                $definition['group'] = $group;
                $definition['sort_order'] = $index;

                $setting = Setting::firstOrNew(['key' => $definition['key']]);

                if (! $setting->exists) {
                    $setting->fill([
                        'value' => $definition['default'] ?? null,
                        'type' => $definition['type'],
                        'group' => $group,
                        'label' => $definition['label'],
                        'sort_order' => $index,
                    ]);
                    $setting->save();
                }

                $sortOrder++;
            }
        }
    }

    /**
     * Retourne toutes les définitions aplaties.
     */
    protected function getAllDefinitions(): array
    {
        $definitions = [];

        foreach ($this->settingDefinitions as $group => $items) {
            foreach ($items as $index => $item) {
                $item['group'] = $group;
                $item['sort_order'] = $index;
                $definitions[] = $item;
            }
        }

        return $definitions;
    }
}
