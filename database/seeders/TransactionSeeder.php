<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\PaymentMethod;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Crée des transactions de démonstration cohérentes avec les biens et clients.
     */
    public function run(): void
    {
        $agents = User::role(['Commercial', 'Administrateur', 'Super Administrateur'])->get();

        if ($agents->isEmpty()) {
            return;
        }

        $paymentMethods = PaymentMethod::where('status', true)->pluck('id');
        if ($paymentMethods->isEmpty()) {
            $paymentMethods = collect([null]);
        }

        $availableStatusId = PropertyStatus::where('code', 'available')->value('id');
        $soldStatusId = PropertyStatus::where('code', 'sold')->value('id');

        if (! $availableStatusId || ! $soldStatusId) {
            return;
        }

        // Transactions fixes pour garantir un scénario cohérent et reproductible.
        $fixedTransactions = [
            [
                'client_email' => 'fatima.elidrissi@example.com',
                'property_reference' => 'BIEN-003',
                'project_reference' => 'PRJ-001',
                'status' => Transaction::STATUS_VENDU,
                'sale_price' => 3850000,
                'reservation_amount' => 50000,
                'contract_signed_at' => now()->subMonths(2),
                'payment_completed_at' => now()->subMonth(),
                'sold_at' => now()->subDays(15),
            ],
            [
                'client_email' => 'salma.bennani@example.com',
                'property_reference' => 'BIEN-014',
                'project_reference' => 'PRJ-003',
                'status' => Transaction::STATUS_VENDU,
                'sale_price' => 4150000,
                'reservation_amount' => 45000,
                'contract_signed_at' => now()->subMonths(3),
                'payment_completed_at' => now()->subMonths(2),
                'sold_at' => now()->subMonth(),
            ],
            [
                'client_email' => 'khadija.moussaoui@example.com',
                'property_reference' => 'BIEN-015',
                'project_reference' => 'PRJ-003',
                'status' => Transaction::STATUS_VENDU,
                'sale_price' => 1110000,
                'reservation_amount' => 30000,
                'contract_signed_at' => now()->subMonths(2),
                'payment_completed_at' => now()->subMonth(),
                'sold_at' => now()->subDays(20),
            ],
            [
                'client_email' => 'ahmed.benali@example.com',
                'property_reference' => 'BIEN-001',
                'project_reference' => 'PRJ-001',
                'status' => Transaction::STATUS_RESERVATION,
                'sale_price' => 850000,
                'reservation_amount' => 25000,
            ],
            [
                'client_email' => 'nadia.fassi@example.com',
                'property_reference' => 'BIEN-009',
                'project_reference' => 'PRJ-002',
                'status' => Transaction::STATUS_CONTRAT_SIGNE,
                'sale_price' => 920000,
                'reservation_amount' => 35000,
                'contract_signed_at' => now()->subDays(10),
            ],
            [
                'client_email' => 'hassan.tazi@example.com',
                'property_reference' => 'BIEN-007',
                'project_reference' => 'PRJ-002',
                'status' => Transaction::STATUS_PAIEMENT,
                'sale_price' => 2750000,
                'reservation_amount' => 40000,
                'contract_signed_at' => now()->subMonths(2),
                'payment_completed_at' => now()->subWeek(),
            ],
        ];

        $soldProperties = collect();

        foreach ($fixedTransactions as $data) {
            $client = Client::where('email', $data['client_email'])->first();
            $property = Property::query()
                ->where('reference', $data['property_reference'])
                ->whereHas('phase.project', fn ($query) => $query->where('reference', $data['project_reference']))
                ->first();

            if (! $client || ! $property) {
                continue;
            }

            // Vérifie que le bien n'est pas déjà vendu par une transaction précédente.
            if ($data['status'] === Transaction::STATUS_VENDU && $soldProperties->contains($property->id)) {
                continue;
            }

            $agent = $agents->random();

            $appointment = Appointment::where('client_id', $client->id)
                ->where('property_id', $property->id)
                ->value('id');

            Transaction::create([
                'reference' => Transaction::generateReference(),
                'client_id' => $client->id,
                'property_id' => $property->id,
                'user_id' => $agent->id,
                'appointment_id' => $appointment,
                'status' => $data['status'],
                'payment_method_id' => $paymentMethods->random(),
                'sale_price' => $data['sale_price'],
                'reservation_amount' => $data['reservation_amount'] ?? null,
                'contract_signed_at' => $data['contract_signed_at'] ?? null,
                'payment_completed_at' => $data['payment_completed_at'] ?? null,
                'sold_at' => $data['sold_at'] ?? null,
                'notes' => 'Transaction de démonstration générée de manière cohérente.',
                'created_by' => $agent->id,
            ]);

            if ($data['status'] === Transaction::STATUS_VENDU) {
                $soldProperties->push($property->id);
            }
        }

        // Complète avec des transactions aléatoires sur les biens encore disponibles.
        $this->seedRandomTransactions($agents, $paymentMethods, $availableStatusId, $soldStatusId, $soldProperties);
    }

    /**
     * Ajoute des transactions aléatoires pour enrichir la démonstration.
     */
    private function seedRandomTransactions($agents, $paymentMethods, int $availableStatusId, int $soldStatusId, $soldProperties): void
    {
        $clients = Client::whereNotIn('id', function ($query) {
            $query->select('client_id')->from('transactions');
        })->inRandomOrder()->limit(10)->get();

        $statuses = [
            Transaction::STATUS_PROSPECT,
            Transaction::STATUS_NEGOCIATION,
            Transaction::STATUS_NEGOCIATION,
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_ANNULE,
        ];

        foreach ($clients as $client) {
            $property = Property::where('property_status_id', $availableStatusId)
                ->whereNotIn('id', $soldProperties)
                ->inRandomOrder()
                ->first();

            if (! $property) {
                $property = Property::where('property_status_id', '!=', $soldStatusId)
                    ->inRandomOrder()
                    ->first();
            }

            if (! $property) {
                continue;
            }

            $agent = $agents->random();
            $status = fake()->randomElement($statuses);
            $salePrice = $this->coherentSalePrice($property, $status);

            $appointment = Appointment::where('client_id', $client->id)
                ->where('property_id', $property->id)
                ->value('id');

            Transaction::create([
                'reference' => Transaction::generateReference(),
                'client_id' => $client->id,
                'property_id' => $property->id,
                'user_id' => $agent->id,
                'appointment_id' => $appointment,
                'status' => $status,
                'payment_method_id' => $paymentMethods->random(),
                'sale_price' => $salePrice,
                'reservation_amount' => in_array($status, [Transaction::STATUS_RESERVATION], true)
                    ? fake()->randomFloat(2, 5000, 50000)
                    : null,
                'notes' => fake()->optional(0.7)->text(300),
                'created_by' => $agent->id,
            ]);
        }
    }

    /**
     * Génère un prix de vente cohérent par rapport au prix du bien.
     */
    private function coherentSalePrice(Property $property, string $status): float
    {
        $price = (float) $property->price;
        $variation = fake()->randomFloat(2, -0.05, 0.05);

        if (in_array($status, [Transaction::STATUS_CONTRAT_SIGNE, Transaction::STATUS_PAIEMENT, Transaction::STATUS_VENDU], true)) {
            $variation = fake()->randomFloat(2, -0.02, 0.03);
        }

        $salePrice = $price * (1 + $variation);

        return max($price * 0.8, round($salePrice, 2));
    }
}
