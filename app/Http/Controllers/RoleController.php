<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:roles.view', only: ['index', 'show']),
            new Middleware('permission:roles.create', only: ['create', 'store']),
            new Middleware('permission:roles.edit', only: ['edit', 'update']),
            new Middleware('permission:roles.delete', only: ['destroy']),

        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;

        $roles = Role::with('permissions')
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10);

        return view('roles.index', compact('roles', 'search'));
    }

    public function create()
    {
        $permissions = Permission::orderBy('name')->get();

        return view('roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
        ]);

        /** @var Role $role */
        $role = Role::create([
            'name' => $request->name,
        ]);

        if ($request->permissions) {
            $permissions = $request->permissions;
            if (! in_array($role->name, ['Super Administrateur', 'Administrateur'])) {
                $permissions = array_values(array_filter($permissions, fn ($p) => $p !== 'project-api-connections.manage-all'));
            }
            $role->syncPermissions($permissions);
        }

        $risk = AuditLog::riskLevel('role_created');

        $user = $this->currentUser();

        AuditLog::create([
            'user_id' => $user->getKey(),
            'action' => 'role_created',
            'description' => 'Création du rôle : '.$role->name,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => $user->name,
                'role' => $role->name,
                'permissions' => $request->permissions ?? [],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()->route('roles.index')
            ->with('success', 'Rôle ajouté avec succès.');
    }

    public function show(string $id)
    {
        /** @var Role $role */
        $role = Role::findOrFail($id);

        return view('roles.show', compact('role'));
    }

    public function edit(string $id)
    {
        /** @var Role $role */
        $role = Role::findOrFail($id);

        $permissions = Permission::orderBy('name')->get();

        return view('roles.edit', compact('role', 'permissions'));
    }

    public function update(Request $request, string $id)
    {
        $role = Role::findOrFail($id);

        $this->authorize('update', $role);

        $request->validate([
            'name' => 'required|unique:roles,name,'.$role->id,
        ]);

        $oldName = $role->name;
        $oldPermissions = $role->permissions->pluck('name')->toArray();

        $role->update([
            'name' => $request->name,
        ]);

        $permissions = $request->permissions ?? [];
        if (! in_array($role->name, ['Super Administrateur', 'Administrateur'])) {
            $permissions = array_values(array_filter($permissions, fn ($p) => $p !== 'project-api-connections.manage-all'));
        }
        $role->syncPermissions($permissions);

        $risk = AuditLog::riskLevel('role_updated');

        $user = $this->currentUser();

        AuditLog::create([
            'user_id' => $user->getKey(),
            'action' => 'role_updated',
            'description' => 'Modification du rôle : '.$role->name,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'modified_by' => $user->name,
                'role' => $role->name,
                'before' => [
                    'name' => $oldName,
                    'permissions' => $oldPermissions,
                ],
                'after' => [
                    'name' => $role->name,
                    'permissions' => $request->permissions ?? [],
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()->route('roles.index')
            ->with('success', 'Rôle modifié avec succès.');
    }

    public function destroy(string $id)
    {
        /** @var Role $role */
        $role = Role::findOrFail($id);

        $this->authorize('delete', $role);

        $name = $role->name;

        $role->delete();

        $risk = AuditLog::riskLevel('role_deleted');

        $user = $this->currentUser();

        AuditLog::create([
            'user_id' => $user->getKey(),
            'action' => 'role_deleted',
            'description' => 'Suppression du rôle : '.$name,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => $user->name,
                'role' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()->route('roles.index')
            ->with('success', 'Rôle supprimé.');
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = request()->user();

        return $user;
    }
}
