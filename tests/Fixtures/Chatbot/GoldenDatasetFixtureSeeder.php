<?php

namespace Tests\Fixtures\Chatbot;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\PropertyAttributeValueService;
use Illuminate\Support\Facades\Queue;

/** Populates an isolated in-memory SQLite database for Golden Dataset tests. */
class GoldenDatasetFixtureSeeder
{
    /** @return array{project: Project, phase: Phase, secondary_project: Project, secondary_phase: Phase, properties: array<int, Property>} */
    public static function seed(): array
    {
        Queue::fake();

        $available = PropertyStatus::factory()->available()->create();
        $sold = PropertyStatus::factory()->sold()->create();
        $apartment = PropertyType::factory()->create(['name' => 'Appartement', 'status' => true]);
        $house = PropertyType::factory()->create(['name' => 'Maison', 'status' => true]);

        $project = Project::factory()->create([
            'reference' => 'GD-PROJ-1',
            'label' => 'Al Waha',
            'city' => 'Rabat',
            'address' => '10 avenue des Jardins',
            'description' => 'Résidence familiale proche des jardins publics.',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ]);
        $phase = Phase::factory()->create([
            'project_id' => $project->id,
            'reference' => 'GD-PHASE-1',
            'name' => 'Tranche Nord',
            'description' => 'Une tranche calme avec des espaces verts.',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ]);
        $secondaryProject = Project::factory()->create([
            'reference' => 'GD-PROJ-2',
            'label' => 'Les Orangers',
            'city' => 'Casablanca',
            'address' => '20 avenue des Orangers',
            'description' => 'Résidence familiale près du centre-ville.',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ]);
        $secondaryPhase = Phase::factory()->create([
            'project_id' => $secondaryProject->id,
            'reference' => 'GD-PHASE-2',
            'name' => 'Tranche Sud',
            'description' => 'Programme familial à Casablanca.',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ]);

        $properties = [];
        $properties[101] = self::property($phase, $apartment, $available, [
            'id' => 101,
            'reference' => 'GD-PROP-101',
            'title' => 'Appartement avec balcon',
            'description' => 'Appartement lumineux près des jardins.',
            'price' => 1000000,
            'surface' => 90,
            'surface_habitable' => 90,
            'dynamic_fields' => ['Balcon' => true],
        ]);
        $properties[102] = self::property($phase, $apartment, $available, [
            'id' => 102,
            'reference' => 'GD-PROP-102',
            'title' => 'Appartement sans balcon',
            'price' => 900000,
            'surface' => 70,
            'surface_habitable' => 70,
            'dynamic_fields' => ['Balcon' => false],
        ]);
        $properties[103] = self::property($phase, $house, $available, [
            'id' => 103,
            'reference' => 'GD-PROP-103',
            'title' => 'Maison chauffage bois',
            'price' => 1300000,
            'surface' => 85,
            'surface_habitable' => 85,
            'dynamic_fields' => ['Balcon' => null],
        ]);
        $properties[104] = self::property($secondaryPhase, $apartment, $available, [
            'id' => 104,
            'reference' => 'GD-PROP-104',
            'title' => 'Appartement prix révisé',
            'price' => 1500000,
            'surface' => 75,
            'surface_habitable' => 75,
            'dynamic_fields' => [],
        ]);
        $properties[105] = self::property($secondaryPhase, $apartment, $available, [
            'id' => 105,
            'reference' => 'GD-CONFLICT-1',
            'title' => 'Bien avec valeur à vérifier',
            'price' => 1300000,
            'surface' => 80,
            'surface_habitable' => 80,
            'dynamic_fields' => [],
        ]);
        $properties[106] = self::property($secondaryPhase, $apartment, $available, [
            'id' => 106,
            'reference' => 'GD-PROP-106',
            'title' => 'Appartement sans donnée de balcon',
            'price' => 1250000,
            'surface' => 80,
            'surface_habitable' => 80,
            'dynamic_fields' => ['Balcon' => null],
        ]);
        $properties[107] = self::property($phase, $apartment, $available, [
            'id' => 107,
            'reference' => 'GD-HIDDEN-1',
            'title' => 'Bien non publié',
            'is_published' => false,
        ]);
        $properties[108] = self::property($phase, $apartment, $sold, [
            'id' => 108,
            'reference' => 'GD-SOLD-1',
            'title' => 'Bien vendu',
        ]);

        $heating = PropertyAttribute::create([
            'column_key' => 'heating_type',
            'column_name' => 'Heating type',
            'aliases' => [],
            'data_type' => 'select',
            'is_active' => true,
            'is_public' => true,
            'is_filterable' => true,
            'is_chatbot_visible' => true,
            'is_semantic' => true,
            'status' => 'approved',
        ]);
        $heating->options()->createMany([
            ['option_value' => 'solar', 'option_label' => 'Solar', 'is_active' => true],
            ['option_value' => 'wood', 'option_label' => 'Wood', 'is_active' => true],
            ['option_value' => 'gas', 'option_label' => 'Gas', 'is_active' => true],
        ]);
        $balcony = PropertyAttribute::create([
            'column_key' => 'golden_balcony',
            'column_name' => 'Balcon',
            'aliases' => [],
            'data_type' => 'boolean',
            'is_active' => true,
            'is_public' => true,
            'is_filterable' => true,
            'is_chatbot_visible' => true,
            'is_semantic' => true,
            'status' => 'approved',
        ]);
        PropertyAttribute::create([
            'column_key' => 'owner_note_private',
            'column_name' => 'Owner note',
            'aliases' => [],
            'data_type' => 'text',
            'is_active' => true,
            'is_public' => false,
            'is_filterable' => false,
            'is_chatbot_visible' => false,
            'is_semantic' => false,
            'status' => 'approved',
        ]);
        PropertyAttribute::create([
            'column_key' => 'declared_price_one',
            'column_name' => 'Declared price',
            'aliases' => [],
            'data_type' => 'text',
            'is_active' => true,
            'is_public' => true,
            'is_filterable' => false,
            'is_chatbot_visible' => true,
            'is_semantic' => true,
            'status' => 'approved',
        ]);
        PropertyAttribute::create([
            'column_key' => 'declared_price_two',
            'column_name' => 'Declared price',
            'aliases' => [],
            'data_type' => 'text',
            'is_active' => true,
            'is_public' => true,
            'is_filterable' => false,
            'is_chatbot_visible' => true,
            'is_semantic' => true,
            'status' => 'approved',
        ]);

        $values = app(PropertyAttributeValueService::class);
        $values->save($properties[101], ['golden_balcony' => true]);
        $values->save($properties[102], ['golden_balcony' => false]);
        $values->save($properties[103], ['golden_balcony' => null]);
        $values->save($properties[106], ['golden_balcony' => null]);
        $values->save($properties[103], ['heating_type' => 'wood']);
        $values->save($properties[104], ['heating_type' => 'gas']);
        $values->save($properties[101], ['owner_note_private' => 'SANITIZED-PRIVATE-OWNER-NOTE']);
        $values->save($properties[105], [
            'declared_price_one' => '1200000 MAD',
            'declared_price_two' => '1400000 MAD',
        ]);
        $properties[101]->update(['id_gesimo' => 'SANITIZED-PRIVATE-INTERNAL-ID']);

        return compact('project', 'phase', 'secondaryProject', 'secondaryPhase', 'properties');
    }

    /** @param array<string, mixed> $overrides */
    private static function property(Phase $phase, PropertyType $type, PropertyStatus $status, array $overrides): Property
    {
        return Property::factory()->create(array_merge([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'GD-PROP-DEFAULT',
            'title' => 'Sanitized test property',
            'description' => 'Sanitized public property description.',
            'price' => 1000000,
            'surface' => 80,
            'surface_habitable' => 80,
            'dynamic_fields' => [],
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
    }
}
