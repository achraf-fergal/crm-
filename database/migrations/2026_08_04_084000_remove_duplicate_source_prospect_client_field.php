<?php

use App\Models\ClientField;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Supprime le champ personnalisé "Source du prospect" qui est maintenant
     * géré par la table client_sources.
     */
    public function up(): void
    {
        $field = ClientField::where('slug', 'source_prospect')->first();

        if ($field) {
            // Supprime les valeurs associées (sécurité)
            DB::table('client_field_values')
                ->where('client_field_id', $field->id)
                ->delete();

            $field->delete();
        }
    }

    public function down(): void
    {
        // Ce champ n'est pas recréé car il est remplacé par client_sources.
    }
};
