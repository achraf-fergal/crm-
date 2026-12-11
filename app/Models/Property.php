<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    protected $fillable = [
        'phase_id',
        'property_type_id',
        'property_status_id',
        'reference',
        'maquette_reference',
        'maquette_api_connection_id',
        'title',
        'description',
        'surface',
        'building',
        'apartment_number',
        'floor',
        'architectural_type',
        'surface_habitable',
        'surface_terrasse',
        'surface_cadastrale',
        't360',
        'id_gesimo',
        'has_2d',
        'has_3d',
        'price',
        'dynamic_fields',
        'is_published',
        'published_at',
        'is_featured',
    ];

    protected $casts = [
        'dynamic_fields' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'has_2d' => 'boolean',
        'has_3d' => 'boolean',
        'floor' => 'integer',
        'surface' => 'decimal:2',
        'surface_habitable' => 'decimal:2',
        'surface_terrasse' => 'decimal:2',
        'surface_cadastrale' => 'decimal:2',
    ];

    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }

    public function propertyType()
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function propertyStatus()
    {
        return $this->belongsTo(PropertyStatus::class);
    }

    public function maquetteApiConnection()
    {
        return $this->belongsTo(ProjectApiConnection::class, 'maquette_api_connection_id');
    }

    public function maquetteStatusSyncs(): HasMany
    {
        return $this->hasMany(MaquetteStatusSync::class)->latest();
    }

    public function latestMaquetteStatusSync()
    {
        return $this->hasOne(MaquetteStatusSync::class)->latestOfMany();
    }

    public function images()
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order');
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(PropertyAttributeValue::class);
    }

    public function coverImage()
    {
        return $this->hasOne(PropertyImage::class)->where('is_cover', true);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function internalNotes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable')->latest();
    }

    /**
     * Filtre les biens accessibles à l'utilisateur.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            return $query;
        }

        return $query->whereHas('phase.project.agents', function ($q) use ($user) {
            $q->where('users.id', $user->id);
        });
    }

    /**
     * Filtre les biens publiés sur le portail (publication + projet/tranche actifs).
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->whereHas('phase', function ($q) {
                $q->where('status', true)
                    ->where('is_published', true)
                    ->where(function ($sub) {
                        $sub->whereNull('published_at')
                            ->orWhere('published_at', '<=', now());
                    });
            })
            ->whereHas('phase.project', function ($q) {
                $q->where('status', true)
                    ->where('is_published', true)
                    ->where(function ($sub) {
                        $sub->whereNull('published_at')
                            ->orWhere('published_at', '<=', now());
                    });
            })
            ->whereHas('propertyStatus', function ($q) {
                $q->where('active', true);
            });
    }

    /**
     * Filtre les biens disponibles (PropertyStatus code = available).
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereHas('propertyStatus', function ($q) {
            $q->where('code', 'available');
        });
    }

    /**
     * Filtre les biens mis en avant.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
