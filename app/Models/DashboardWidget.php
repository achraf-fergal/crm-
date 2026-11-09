<?php

namespace App\Models;

use Database\Factories\DashboardWidgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role;

class DashboardWidget extends Model
{
    /** @use HasFactory<DashboardWidgetFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'metric',
        'config',
        'sort_order',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'config' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Rôles autorisés à voir ce widget.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'dashboard_widget_role');
    }

    /**
     * Utilisateur ayant créé le widget.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Vérifie si le widget est visible par l'utilisateur donné.
     */
    public function isVisibleFor(User $user): bool
    {
        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return true;
        }

        $roleIds = $this->roles->pluck('id');

        if ($roleIds->isEmpty()) {
            return true;
        }

        return $user->roles()->whereIn('id', $roleIds)->exists();
    }
}
