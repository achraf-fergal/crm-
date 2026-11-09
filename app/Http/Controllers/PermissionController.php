<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:permissions.view', only: ['index', 'show']),
            new Middleware('permission:permissions.create', only: ['create', 'store']),
            new Middleware('permission:permissions.edit', only: ['edit', 'update']),
            new Middleware('permission:permissions.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;

        $permissions = Permission::when($search, function ($query) use ($search) {

            $query->where('name', 'like', "%{$search}%");

        })
            ->latest()
            ->paginate(10);

        return view('permissions.index', compact('permissions', 'search'));
    }

    public function create()
    {
        return view('permissions.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:permissions,name',
        ]);

        $permission = Permission::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        $risk = AuditLog::riskLevel('permission_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'permission_created',
            'description' => 'Création de la permission : '.$permission->name,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'permission' => $permission->name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('permissions.index')
            ->with('success', 'Permission ajoutée avec succès');
    }

    public function show(string $id)
    {
        $permission = Permission::findOrFail($id);

        return view('permissions.show', compact('permission'));
    }

    public function edit(string $id)
    {
        $permission = Permission::findOrFail($id);

        return view('permissions.edit', compact('permission'));
    }

    public function update(Request $request, string $id)
    {
        $permission = Permission::findOrFail($id);

        $request->validate([
            'name' => 'required|unique:permissions,name,'.$permission->id,
        ]);

        $oldName = $permission->name;

        $permission->update([
            'name' => $request->name,
        ]);

        $risk = AuditLog::riskLevel('permission_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'permission_updated',
            'description' => 'Modification de la permission : '.$oldName.' → '.$permission->name,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'modified_by' => auth()->user()->name,
                'old_name' => $oldName,
                'new_name' => $permission->name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('permissions.index')
            ->with('success', 'Permission modifiée avec succès');
    }

    public function destroy(string $id)
    {
        $permission = Permission::findOrFail($id);

        $name = $permission->name;

        $permission->delete();

        $risk = AuditLog::riskLevel('permission_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'permission_deleted',
            'description' => 'Suppression de la permission : '.$name,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'permission' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('permissions.index')
            ->with('success', 'Permission supprimée avec succès');
    }
}
