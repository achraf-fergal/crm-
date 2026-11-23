<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $fillable = [

        'reference',
        'label',
        'opening_date',
        'address',
        'city',
        'description',
        'status',
        'is_published',
        'published_at',
        'is_featured',

    ];

    protected $casts = [

        'opening_date' => 'date',
        'status' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'is_featured' => 'boolean',

    ];

    /**
     * Un projet possède plusieurs tranches.
     */
    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class);
    }

    /**
     * Agents commerciaux affectés au projet.
     */
    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function apiConnections(): HasMany
    {
        return $this->hasMany(ProjectApiConnection::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Images du projet.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order');
    }

    /**
     * Image de couverture du projet.
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(ProjectImage::class)->where('is_cover', true);
    }

    /**
     * Filtre les projets accessibles à l'utilisateur.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return $query;
        }

        return $query->whereHas('agents', function ($q) use ($user) {
            $q->where('users.id', $user->id);
        });
    }

    /**
     * Filtre les projets publiés sur le portail.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', true)
            ->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * Filtre les projets mis en avant.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
