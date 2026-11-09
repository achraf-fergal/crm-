<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DocumentCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'CIN', 'description' => "Carte d'identité nationale"],
            ['name' => 'Contrat', 'description' => "Contrats d'achat, de vente ou de location"],
            ['name' => 'Facture', 'description' => 'Factures et justificatifs de paiement'],
            ['name' => 'Plan', 'description' => 'Plans et croquis'],
            ['name' => 'Photo', 'description' => 'Photographies'],
            ['name' => 'Diagnostic', 'description' => 'Diagnostics techniques immobiliers'],
            ['name' => 'Bail', 'description' => 'Contrats de bail'],
            ['name' => 'Mandat', 'description' => 'Mandats de vente ou de location'],
            ['name' => 'Reçu', 'description' => 'Reçus de paiement'],
            ['name' => 'Procuration', 'description' => 'Procurations'],
            ['name' => 'Autre', 'description' => 'Documents ne rentrant pas dans les catégories ci-dessus'],
        ];

        foreach ($categories as $index => $category) {
            DocumentCategory::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'status' => true,
                    'sort_order' => $index * 10,
                ]
            );
        }
    }
}
