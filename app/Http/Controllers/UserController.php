<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:users.view', only: ['index', 'show']),
            new Middleware('permission:users.create', only: ['create', 'store']),
            new Middleware('permission:users.edit', only: ['edit', 'update']),
            new Middleware('permission:users.delete', only: ['destroy']),

        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $roleId = $request->role_id;
        $status = $request->status;

        $roles = Role::orderBy('name')->get(['id', 'name']);

        $users = User::with('roles')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($roleId, function ($query) use ($roleId) {
                $query->whereHas('roles', function ($q) use ($roleId) {
                    $q->where('id', $roleId);
                });
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('status', (bool) $status);
            })
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search', 'roles', 'roleId', 'status'));
    }

    public function create()
    {
        $roles = Role::all();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|max:20',
            'address' => 'nullable|max:255',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:Homme,Femme',
            'status' => 'required|boolean',
            'role' => 'required',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'password' => 'required|confirmed|min:8',
        ]);

        $avatar = null;

        if ($request->hasFile('avatar')) {
            $avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $roleName = $request->role;
        $roleModel = Role::where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        $this->authorize('assignRole', $roleModel);
        
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'birth_date' => $request->birth_date,
            'gender' => $request->gender,
            'status' => $request->status,
            'avatar' => $avatar,
            'password' => Hash::make($request->password),
        ]);

        $user->assignRole($roleModel);

        $risk = AuditLog::riskLevel('user_created');

        AuditLog::create([
            'user_id' => $this->currentUser()->getKey(),
            'action' => 'user_created',
            'description' => 'Création de l\'utilisateur : '.$user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => $this->currentUser()->name,
                'target_user' => $user->email,
                'role' => $request->role,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Utilisateur ajouté avec succès.');
    }

    public function show(User $user)
    {
        $this->authorize('view', $user);

        $user->load(['loginHistories' => function ($query) {
            $query->latest()->take(10);
        }]);
        $loginAttempts = AuditLog::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhere('email', $user->email);
        })
            ->whereIn('action', ['login_success', 'login_failed'])
            ->latest()
            ->paginate(15);

        $passwordHistory = AuditLog::where('user_id', $user->id)
            ->where('action', 'password_changed')
            ->latest()
            ->take(10)
            ->get();

        $recentActivities = AuditLog::where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get();

        return view('users.show', compact('user', 'loginAttempts', 'passwordHistory', 'recentActivities'));
    }

    public function edit(string $id)
    {
        $user = User::findOrFail($id);

        $this->authorize('update', $user);

        $roles = Role::all();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $this->authorize('update', $user);

        $request->validate([
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'phone' => 'nullable|max:20',
            'address' => 'nullable|max:255',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:Homme,Femme',
            'status' => 'required|boolean',
            'role' => 'required',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'password' => 'nullable|confirmed|min:8',
        ]);

        if ($request->hasFile('avatar')) {

            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $avatar = $request->file('avatar')->store('avatars', 'public');

        } else {

            $avatar = $user->avatar;

        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'birth_date' => $request->birth_date,
            'gender' => $request->gender,
            'status' => $request->status,
            'avatar' => $avatar,
        ];

        $passwordChanged = $request->filled('password');

        if ($passwordChanged) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        $newRoleModel = Role::where('name', $request->role)->where('guard_name', 'web')->firstOrFail();
        $this->authorize('assignRole', $newRoleModel);
        $user->syncRoles([$newRoleModel]);

        $risk = AuditLog::riskLevel('user_updated');

        AuditLog::create([
            'user_id' => $this->currentUser()->getKey(),
            'action' => 'user_updated',
            'description' => 'Modification de l\'utilisateur : '.$user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'modified_by' => $this->currentUser()->name,
                'target_user' => $user->email,
                'role' => $request->role,
                'risk_label' => $risk['label'],
            ],
        ]);

        if ($passwordChanged) {

            $riskPassword = AuditLog::riskLevel('password_changed');

            AuditLog::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'action' => 'password_changed',
                'status' => 'success',
                'reason' => 'Modifié par un administrateur ('.$this->currentUser()->name.')',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'risk_score' => $riskPassword['score'],
                'details' => [
                    'modified_by' => $this->currentUser()->name,
                    'target_user' => $user->email,
                    'risk_label' => $riskPassword['label'],
                ],
            ]);
        }

        return redirect()->route('users.index')
            ->with('success', 'Utilisateur modifié avec succès.');
    }

    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        $this->authorize('delete', $user);

        $email = $user->email;
        $name = $user->name;

        $user->delete();

        $risk = AuditLog::riskLevel('user_deleted');

        AuditLog::create([
            'user_id' => $this->currentUser()->getKey(),
            'action' => 'user_deleted',
            'description' => 'Suppression de l\'utilisateur : '.$email,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => $this->currentUser()->name,
                'target_user' => $email,
                'target_name' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Utilisateur supprimé avec succès.');
    }

    public function export(Request $request, ExportService $exportService, string $format)
    {
        $this->authorize('viewAny', User::class);

        $users = User::with('roles')->get();

        $headers = ['ID', 'Nom', 'Email', 'Téléphone', 'Adresse', 'Genre', 'Statut', 'Rôle'];
        $data = $users->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'address' => $user->address ?? '',
            'gender' => $user->gender ?? '',
            'status' => $user->status ? 'Actif' : 'Inactif',
            'role' => $user->getRoleNames()->first() ?? '',
        ])->toArray();

        $filename = 'utilisateurs_'.now()->format('Y-m-d_His').'.'.$format;

        return $format === 'csv'
            ? $exportService->toCsv($data, $headers, $filename)
            : $exportService->toExcel($data, $headers, $filename);
    }

    public function import(Request $request, ImportService $importService)
    {
        $this->authorize('create', User::class);

        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls|max:5120',
        ]);

        $rows = $importService->toArray($request->file('file'));

        $imported = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $validator = Validator::make($row, [
                'Nom' => 'required|string|max:255',
                'Email' => 'required|email|unique:users,email',
                'Téléphone' => 'nullable|string|max:20',
                'Adresse' => 'nullable|string|max:255',
                'Genre' => 'nullable|in:Homme,Femme',
                'Statut' => 'nullable|in:Actif,Inactif,1,0,true,false',
                'Rôle' => 'required|string',
                'Mot de passe' => 'required|string|min:8',
            ]);

            if ($validator->fails()) {
                $errors[] = "Ligne {$line} : ".implode(', ', $validator->errors()->all());

                continue;
            }

            $role = Role::where('name', $row['Rôle'])->first();
            if (! $role) {
                $errors[] = "Ligne {$line} : le rôle '{$row['Rôle']}' n'existe pas.";

                continue;
            }

            $status = in_array(strtolower($row['Statut'] ?? ''), ['actif', '1', 'true'], true);

            $user = User::create([
                'name' => $row['Nom'],
                'email' => $row['Email'],
                'phone' => $row['Téléphone'] ?? null,
                'address' => $row['Adresse'] ?? null,
                'gender' => $row['Genre'] ?? null,
                'status' => $status,
                'password' => Hash::make($row['Mot de passe']),
            ]);

            $user->assignRole($role->name);
            $imported++;
        }

        $message = "{$imported} utilisateur(s) importé(s).";
        if (! empty($errors)) {
            return redirect()->route('users.index')
                ->with('success', $message)
                ->with('import_errors', $errors);
        }

        return redirect()->route('users.index')->with('success', $message);
    }

    public function importTemplate()
    {
        $this->authorize('create', User::class);

        $headers = ['Nom', 'Email', 'Téléphone', 'Adresse', 'Genre', 'Statut', 'Rôle', 'Mot de passe'];
        $example = [
            'Dupont Jean',
            'jean.dupont@example.com',
            '0600000000',
            'Casablanca',
            'Homme',
            'Actif',
            'Commercial',
            'Password123!',
        ];

        $exportService = app(ExportService::class);

        return $exportService->toCsv([$example], $headers, 'modele_import_utilisateurs.csv');
    }

    public function enableMfa(User $user)
    {
        $user->update([
            'mfa_enabled' => true,
        ]);

        $risk = AuditLog::riskLevel('mfa_required');

        AuditLog::create([
            'user_id' => $this->currentUser()->getKey(),
            'action' => 'mfa_required',
            'risk_score' => $risk['score'],
            'details' => [
                'target_user' => $user->email,
                'message' => 'MFA rendu obligatoire par Super Admin',
                'risk_label' => $risk['label'],
            ],
        ]);

        return back()->with(
            'success',
            'MFA obligatoire activé pour cet utilisateur'
        );
    }

    public function disableMfa(User $user)
    {
        $user->forceFill([
            'mfa_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $risk = AuditLog::riskLevel('mfa_disabled');

        AuditLog::create([
            'user_id' => $this->currentUser()->getKey(),
            'action' => 'mfa_disabled',
            'risk_score' => $risk['score'],
            'details' => [
                'target_user' => $user->email,
                'risk_label' => $risk['label'],
            ],
        ]);

        return back()->with(
            'success',
            'MFA désactivé avec succès'
        );
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = request()->user();

        return $user;
    }
}
