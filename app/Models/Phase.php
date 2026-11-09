<?php

namespace App\Models;

use Database\Factories\PhaseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Phase extends Model
{
    /** @use HasFactory<PhaseFactory> */
    use HasFactory;

    protected $fillable = [

        'project_id',
        'reference',
        'name',
        'description',
        'status',
        'is_published',
        'published_at',

    ];

    protected $casts = [

        'status' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',

    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /**
     * Filtre les tranches accessibles à l'utilisateur.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return $query;
        }

        return $query->whereHas('project.agents', function ($q) use ($user) {
            $q->where('users.id', $user->id);
        });
    }

    /**
     * Filtre les tranches publiées sur le portail.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', true)
            ->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->whereHas('project', function ($q) {
                $q->published();
            });
    }
}
