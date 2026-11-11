<?php declare(strict_types=1);

namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use RuntimeException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class MaquetteApiSettingsController extends Controller
{
    /**
     * Display Maquette API configuration.
     */
    public function index()
    {
        $baseUrl = Setting::getValue('maquette_api_base_url');

        // Use .env as fallback before the first database save.
        if (blank($baseUrl)) {
            $baseUrl = config('services.maquette.base_url', '');
        }

        return view('maquette-api.index', compact('baseUrl'));
    }

    /**
     * Save Maquette API base URL.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'base_url' => [
                'required',
                'string',
                'max:500',
                'url',
            ],
        ]);

$baseUrl = Setting::getValue('maquette_api_base_url');

// Fallback to .env if no database value exists.
if (blank($baseUrl)) {
    $baseUrl = config('services.maquette.base_url', '');
}

$baseUrl = rtrim((string) $baseUrl, '/');

if ($baseUrl === '') {
    throw new RuntimeException(
        'Maquette API URL is not configured.'
    );
}
        $parts = parse_url($baseUrl);

        if (!is_array($parts) || empty($parts['host'])) {
            throw ValidationException::withMessages([
                'base_url' => 'URL API invalide.',
            ]);
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host']);

        // HTTP is allowed only for local development.
        $localHttp = app()->environment(['local', 'testing'])
            && $scheme === 'http'
            && in_array($host, [
                '127.0.0.1',
                'localhost',
                '::1',
            ], true);

        if ($scheme !== 'https' && !$localHttp) {
            throw ValidationException::withMessages([
                'base_url' => 'L’API doit utiliser HTTPS.',
            ]);
        }

        if (
            isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw ValidationException::withMessages([
                'base_url' => 'L’URL ne doit pas contenir de credentials ou paramètres.',
            ]);
        }

        Setting::setValue(
            'maquette_api_base_url',
            $baseUrl,
            [
                'type' => 'string',
                'group' => 'maquette',
                'label' => 'Maquette API Base URL',
            ]
        );

        // Record configuration change without logging sensitive values.
        $risk = AuditLog::riskLevel('settings_updated');

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'settings_updated',
            'description' => 'Modification de l’URL API Maquette',
            'ip_address' => $request->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => Auth::user()->name,
                'risk_label' => $risk['label'],
                'setting' => 'maquette_api_base_url',
            ],
        ]);

        return redirect()
            ->route('maquette-api.index')
            ->with('success', 'Configuration Maquette enregistrée.');
    }
}
