<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['name' => 'Espèces', 'color' => '#10B981', 'sort_order' => 1],
            ['name' => 'Chèque', 'color' => '#F59E0B', 'sort_order' => 2],
            ['name' => 'Virement', 'color' => '#3B82F6', 'sort_order' => 3],
            ['name' => 'Crédit bancaire', 'color' => '#8B5CF6', 'sort_order' => 4],
        ];

        foreach ($methods as $method) {
            PaymentMethod::firstOrCreate(
                ['slug' => Str::slug($method['name'])],
                $method
            );
        }
    }
}
