<?php

namespace App\Models;

use App\Notifications\TransactionStatusChanged;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    public const STATUS_PROSPECT = 'prospect';

    public const STATUS_NEGOCIATION = 'negociation';

    public const STATUS_RESERVATION = 'reservation';

    public const STATUS_CONTRAT_SIGNE = 'contrat_signe';

    public const STATUS_PAIEMENT = 'paiement';

    public const STATUS_VENDU = 'vendu';

    public const STATUS_ANNULE = 'annule';

    protected $fillable = [
        'reference',
        'client_id',
        'property_id',
        'user_id',
        'appointment_id',
        'inquiry_id',
        'status',
        'payment_method_id',
        'sale_price',
        'reservation_amount',
        'contract_signed_at',
        'payment_completed_at',
        'sold_at',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'reservation_amount' => 'decimal:2',
            'contract_signed_at' => 'date',
            'payment_completed_at' => 'date',
            'sold_at' => 'date',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Transaction $transaction) {
            if (empty($transaction->reference)) {
                $transaction->reference = self::generateReference();
            }

            // Empêcher la création d'une transaction sur un bien déjà vendu
            $property = Property::with('propertyStatus')->find($transaction->property_id);

            if ($property && $property->propertyStatus && $property->propertyStatus->code === 'sold') {
                throw new \InvalidArgumentException('Ce bien est déjà vendu.');
            }
        });

        static::saving(function (Transaction $transaction) {
            // Empêcher le passage à "vendu" si un autre transaction est déjà vendue sur ce bien
            if ($transaction->status === self::STATUS_VENDU) {
                $existingSold = self::where('property_id', $transaction->property_id)
                    ->where('status', self::STATUS_VENDU)
                    ->where('id', '!=', $transaction->id)
                    ->exists();

                if ($existingSold) {
                    throw new \InvalidArgumentException('Ce bien est déjà vendu via une autre transaction.');
                }
            }
        });

        static::saved(function (Transaction $transaction) {
            // Mise à jour automatique du statut du bien et synchronisation avec la Maquette
            $property = $transaction->property;
            if ($property) {
                $targetStatusCode = match ($transaction->status) {
                    self::STATUS_VENDU => 'sold',
                    self::STATUS_RESERVATION,
                    self::STATUS_CONTRAT_SIGNE,
                    self::STATUS_PAIEMENT => 'reserved',
                    self::STATUS_ANNULE => (
                        self::where('property_id', $property->id)
                            ->where('id', '!=', $transaction->id)
                            ->whereIn('status', [self::STATUS_RESERVATION, self::STATUS_CONTRAT_SIGNE, self::STATUS_PAIEMENT, self::STATUS_VENDU])
                            ->exists() ? null : 'available'
                    ),
                    default => null,
                };

                if ($targetStatusCode) {
                    $targetStatus = PropertyStatus::where('code', $targetStatusCode)->first()
                        ?? PropertyStatus::create([
                            'code' => $targetStatusCode,
                            'name' => match ($targetStatusCode) {
                                'reserved' => 'Réservé',
                                'sold' => 'Vendu',
                                'available' => 'Disponible',
                                default => ucfirst($targetStatusCode),
                            },
                            'color' => match ($targetStatusCode) {
                                'reserved' => '#D97706',
                                'sold' => '#DC2626',
                                'available' => '#059669',
                                default => '#6B7280',
                            },
                            'active' => true,
                        ]);

                    if ((int) $property->property_status_id !== (int) $targetStatus->id) {
                        $oldStatus = $property->propertyStatus;
                        $property->update(['property_status_id' => $targetStatus->id]);

                        try {
                            $sync = app(\App\Services\PropertyStatusSyncManager::class)->record(
                                $property,
                                $oldStatus,
                                $targetStatus,
                                auth()->id() ?? $transaction->user_id,
                                request()?->ip() ?? '127.0.0.1'
                            );
                            app(\App\Services\PropertyStatusSyncManager::class)->dispatch($sync);
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                }
            }

            // Promotion du prospect en client
            if (
                in_array($transaction->status, [self::STATUS_RESERVATION, self::STATUS_CONTRAT_SIGNE, self::STATUS_PAIEMENT, self::STATUS_VENDU], true)
                && $transaction->client
                && $transaction->client->status === 'prospect'
            ) {
                $transaction->client->update(['status' => 'client']);
            }
        });

        static::updated(function (Transaction $transaction) {
            if (! $transaction->wasChanged('status')) {
                return;
            }

            $notification = new TransactionStatusChanged(
                $transaction,
                $transaction->getOriginal('status')
            );

            // Notifier l'agent commercial responsable
            if ($transaction->user) {
                $transaction->user->notify($notification);
            }

            // Notifier le créateur de la transaction s'il est différent
            if (
                $transaction->creator
                && $transaction->creator->id !== $transaction->user_id
            ) {
                $transaction->creator->notify($notification);
            }
        });
    }

    /**
     * Génère une référence unique de transaction.
     * Format : TRAN-YYYYMMDD-XXX
     */
    public static function generateReference(): string
    {
        $prefix = 'TRAN-'.date('Ymd');

        $lastTransaction = self::where('reference', 'like', $prefix.'-%')
            ->orderBy('reference', 'desc')
            ->first();

        if ($lastTransaction) {
            $lastNumber = intval(substr($lastTransaction->reference, -3));
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }

        return $prefix.'-'.$newNumber;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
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
     * Retourne l'ID du statut de bien "Vendu".
     */
    public static function soldStatusId(): ?int
    {
        return PropertyStatus::where('code', 'sold')->value('id');
    }

    /**
     * Retourne l'ID du statut de bien "Réservé".
     */
    public static function reservedStatusId(): ?int
    {
        return PropertyStatus::where('code', 'reserved')->value('id');
    }
}
