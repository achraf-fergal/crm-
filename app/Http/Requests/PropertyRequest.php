<?php

namespace App\Http\Requests;

use App\Models\Phase;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Services\PropertyReferenceUniqueness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    /**
     * Déterminer si l'utilisateur est autorisé.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reference'))) {
            $this->merge(['reference' => trim($this->input('reference'))]);
        }
    }

    /**
     * Validation rules.
     */
    public function rules(): array
    {
        $property = $this->route('property');
        $phase = Phase::with('project.agents')->find($this->input('phase_id'));
        $referenceUniqueness = app(PropertyReferenceUniqueness::class);

        return [

            'phase_id' => [
                'required',
                'exists:phases,id',
                function ($attribute, $value, $fail) use ($phase) {
                    if (! $phase) {
                        return;
                    }
                    $user = $this->user();
                    if ($user && $user->hasRole('Commercial') && ! $user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
                        $isAssigned = $phase->project?->agents()->where('users.id', $user->id)->exists();
                        if (! $isAssigned) {
                            $fail('Vous n\'êtes pas assigné au projet de cette tranche.');
                        }
                    }
                },
            ],

            'property_type_id' => [
                'required',
                'exists:property_types,id',
            ],

            'reference' => [
                'required',
                'string',
                'max:50',
                function ($attribute, $value, $fail) use ($property, $phase, $referenceUniqueness) {
                    if (! $phase || ! is_string($value)) {
                        return;
                    }
                    $propertyId = is_object($property) ? $property->getKey() : $property;
                    if ($referenceUniqueness->matchesInProject(
                        (int) $phase->project_id,
                        $value,
                        $propertyId ? (int) $propertyId : null
                    )->isNotEmpty()) {
                        $fail('Cette reference est deja utilisee dans ce projet.');
                    }
                },
            ],

            'maquette_reference' => [
                'nullable',
                'string',
                'max:100',
                'regex:/\A[A-Za-z0-9_-]+\z/',
                function ($attribute, $value, $fail) use ($property) {
                    if (blank($value)) {
                        return;
                    }
                    $connId = $this->input('maquette_api_connection_id');
                    $query = Property::where('maquette_reference', $value);
                    if ($property) {
                        $propId = is_object($property) ? $property->getKey() : $property;
                        $query->where('id', '!=', $propId);
                    }
                    if (! empty($connId)) {
                        $query->where('maquette_api_connection_id', $connId);
                    } else {
                        $query->whereNull('maquette_api_connection_id');
                    }
                    if ($query->exists()) {
                        $fail('Cette référence Maquette est déjà utilisée pour cette connexion.');
                    }
                },
            ],

            'maquette_api_connection_id' => [
                'nullable',
                'integer',
                Rule::exists('project_api_connections', 'id')
                    ->where('project_id', $phase?->project_id ?? 0)
                    ->whereNull('archived_at')
                    ->where('publication_status', '!=', 'archived'),
                function ($attribute, $value, $fail) use ($phase) {
                    if (blank($this->input('maquette_reference')) || filled($value) || ! $phase) {
                        return;
                    }

                    $count = ProjectApiConnection::query()
                        ->where('project_id', $phase->project_id)
                        ->whereNull('archived_at')
                        ->where('publication_status', '!=', 'archived')
                        ->count();

                    if ($count > 1) {
                        $fail('Sélectionnez la connexion Maquette exacte pour ce projet.');
                    }
                },
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'surface' => [
                'required',
                'numeric',
                'min:0',
            ],

            'building' => ['nullable', 'string', 'max:50'],
            'apartment_number' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'integer', 'min:-5', 'max:100'],
            'architectural_type' => ['nullable', 'string', 'max:50'],
            'surface_habitable' => ['nullable', 'numeric', 'min:0'],
            'surface_terrasse' => ['nullable', 'numeric', 'min:0'],
            'surface_cadastrale' => ['nullable', 'numeric', 'min:0'],
            't360' => ['nullable', 'string', 'max:100'],
            'id_gesimo' => ['nullable', 'string', 'max:100'],
            'has_2d' => ['nullable', 'boolean'],
            'has_3d' => ['nullable', 'boolean'],

            'price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'property_status_id' => [
                'required',
                'exists:property_statuses,id',
            ],

            'is_published' => [
                'nullable',
                'boolean',
            ],

            'published_at' => [
                'nullable',
                'date',
            ],

            'is_featured' => [
                'nullable',
                'boolean',
            ],

            'dynamic_fields' => [
                'nullable',
                'array',
            ],

            'attributes' => ['nullable', 'array'],
            'attributes.*' => ['nullable', 'string', 'max:5000'],

            'images' => [
                'nullable',
                'array',
            ],

            'images.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],

            'delete_images' => [
                'nullable',
                'array',
            ],

            'delete_images.*' => [
                'integer',
                'exists:property_images,id',
            ],

            'cover_image_id' => [
                'nullable',
                'integer',
                'exists:property_images,id',
            ],

        ];
    }

    /**
     * Messages personnalisés.
     */
    public function messages(): array
    {
        return [

            'phase_id.required' => 'Veuillez sélectionner une tranche.',
            'phase_id.exists' => 'La tranche sélectionnée est invalide.',

            'property_type_id.required' => 'Veuillez sélectionner un type de bien.',
            'property_type_id.exists' => 'Le type de bien est invalide.',

            'reference.required' => 'La référence est obligatoire.',
            'reference.unique' => 'Cette référence existe déjà.',

            'title.required' => 'Le titre est obligatoire.',

            'surface.required' => 'La surface est obligatoire.',
            'surface.numeric' => 'La surface doit être un nombre.',

            'price.required' => 'Le prix est obligatoire.',
            'price.numeric' => 'Le prix doit être un nombre.',

            'property_status_id.required' => 'Veuillez sélectionner un statut.',
            'property_status_id.exists' => 'Le statut sélectionné est invalide.',

            'images.*.image' => 'Le fichier :position doit être une image.',
            'images.*.mimes' => 'Formats acceptés : jpg, jpeg, png, webp.',
            'images.*.max' => 'Chaque image ne doit pas dépasser 4 Mo.',

            'cover_image_id.exists' => 'L\'image de couverture sélectionnée est invalide.',

        ];
    }
}
