<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

/** Synchronizes property availability and its Maquette status after transaction changes. */
class TransactionPropertyStatusSynchronizer
{
    private const ACTIVE_STATUSES = [
        Transaction::STATUS_RESERVATION,
        Transaction::STATUS_CONTRAT_SIGNE,
        Transaction::STATUS_PAIEMENT,
        Transaction::STATUS_VENDU,
    ];

    public function __construct(private readonly PropertyStatusSyncManager $syncManager)
    {
    }

    /** Call inside the database transaction that saves the Transaction. */
    public function synchronize(
        Transaction $transaction,
        ?int $previousPropertyId,
        ?string $previousStatus,
        ?int $userId,
        ?string $ipAddress
    ): void {
        $propertyIds = collect([$previousPropertyId, $transaction->property_id])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        foreach ($propertyIds as $propertyId) {
            $property = Property::query()->lockForUpdate()->with('propertyStatus')->find($propertyId);
            if (! $property) {
                continue;
            }

            $activeTransactions = Transaction::query()
                ->where('property_id', $property->id)
                ->whereIn('status', self::ACTIVE_STATUSES)
                ->get(['id', 'status']);

            if ($activeTransactions->isNotEmpty()) {
                $targetCode = $activeTransactions->contains('status', Transaction::STATUS_VENDU)
                    ? 'sold'
                    : 'reserved';
            } elseif (
                (int) $propertyId === (int) $previousPropertyId
                && in_array($previousStatus, self::ACTIVE_STATUSES, true)
            ) {
                $targetCode = 'available';
            } else {
                continue;
            }

            $newStatus = PropertyStatus::query()->where('code', $targetCode)->first()
                ?? PropertyStatus::create([
                    'code' => $targetCode,
                    'name' => match ($targetCode) {
                        'reserved' => 'Réservé',
                        'sold' => 'Vendu',
                        'available' => 'Disponible',
                        default => ucfirst($targetCode),
                    },
                    'color' => match ($targetCode) {
                        'reserved' => '#D97706',
                        'sold' => '#DC2626',
                        'available' => '#059669',
                        default => '#6B7280',
                    },
                    'active' => true,
                ]);

            if ((int) $property->property_status_id === (int) $newStatus->id) {
                continue;
            }

            $oldStatus = $property->propertyStatus;
            $property->update(['property_status_id' => $newStatus->id]);

            $sync = $this->syncManager->record($property, $oldStatus, $newStatus, $userId, $ipAddress);
            $this->syncManager->dispatch($sync);
        }
    }
}
