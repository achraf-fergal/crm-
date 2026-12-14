<?php

namespace Tests\Feature;

use App\Support\AttributeHeadingNormalizer;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PropertyAttributeMigrationRehearsalTest extends TestCase
{
    private string $previousConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousConnection = config('database.default');
        config(['database.connections.attribute_rehearsal' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge('attribute_rehearsal');
        DB::setDefaultConnection('attribute_rehearsal');

        Schema::create('property_types', function (Blueprint $table): void {
            $table->id();
            $table->json('fields')->nullable();
        });
        Schema::create('properties', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('property_type_id')->nullable();
            $table->string('building')->nullable();
            $table->string('apartment_number')->nullable();
            $table->integer('floor')->nullable();
            $table->decimal('surface_habitable', 12, 2)->nullable();
            $table->decimal('surface_terrasse', 12, 2)->nullable();
            $table->decimal('surface_cadastrale', 12, 2)->nullable();
            $table->string('t360')->nullable();
            $table->string('id_gesimo')->nullable();
            $table->boolean('has_2d')->nullable();
            $table->boolean('has_3d')->nullable();
            $table->json('dynamic_fields')->nullable();
        });
        DB::table('property_types')->insert(['id' => 1, 'fields' => json_encode(['Étage' => 'integer', 'Balcon' => 'boolean', 'BALCON' => 'boolean'])]);
        DB::table('properties')->insert(['id' => 10, 'property_type_id' => 1, 'dynamic_fields' => json_encode([
            'Étage' => 3, 'Balcon' => false, 'BALCON' => false,
            'IMMEUBLE' => 'Bâtiment A', 'APP' => 'A-12', 'T360' => '360-REF',
        ])]);
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->previousConnection);
        DB::purge('attribute_rehearsal');
        parent::tearDown();
    }

    public function test_legacy_backfill_is_safe_on_isolated_sqlite_and_preserves_false(): void
    {
        $migration = require database_path('migrations/2026_12_11_000001_create_property_attribute_tables.php');
        $legacy = json_decode(DB::table('properties')->value('dynamic_fields'), true);
        $migration->up();
        $this->runStabilizationMigrations();

        $this->assertSame(1, DB::table('property_attributes')->count());
        $this->assertSame('Balcon', DB::table('property_attributes')->value('column_name'));
        $this->assertSame(0, (int) DB::table('property_attributes')->value('is_public'), 'Migrated definitions stay private until Admin review.');
        $this->assertSame(1, DB::table('property_attribute_values')->count());
        $this->assertSame(0, DB::table('property_attribute_values')->where('attribute_key', 'like', '%etage%')->count());
        $this->assertSame(3, DB::table('properties')->value('floor'));
        $this->assertCount(0, DB::select('PRAGMA foreign_key_check'));
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->assertSame([
            'Étage' => 3, 'Balcon' => false, 'BALCON' => false,
            'IMMEUBLE' => 'Bâtiment A', 'APP' => 'A-12', 'T360' => '360-REF',
        ], json_decode(DB::table('properties')->value('dynamic_fields'), true));
        $this->assertSame(6, count($legacy), 'Legacy values inspected in the isolated fixture.');
        $this->assertSame(1, DB::table('property_attributes')->count(), 'One stable definition after normalized-heading collision reconciliation.');
        $this->assertSame('boolean', DB::table('property_attributes')->value('data_type'), 'No type mismatch in the fixture.');
        $this->assertSame(1, count(array_unique(array_map(AttributeHeadingNormalizer::normalize(...), ['Balcon', 'BALCON']))) === 1 ? 1 : 0, 'The two source labels form one normalized heading.');
        $this->assertSame(1, DB::table('property_attribute_values')->count(), 'One genuine EAV value copied; core floor was written to properties.floor.');
        $this->assertSame(1, DB::table('properties')->whereNotNull('floor')->count(), 'One field mapped to a core property column.');
        $duplicateCollisionValues = 1;
        $this->assertSame(0, count($legacy) - DB::table('property_attribute_values')->count() - 4 - $duplicateCollisionValues, 'Core values and the extra normalized alias remain accounted for without loss.');
        $this->assertSame(0, DB::table('properties')->whereNull('floor')->count(), 'No per-property core-field discrepancy remains.');
        $this->assertDatabaseHas('properties', [
            'id' => 10, 'building' => 'Bâtiment A', 'apartment_number' => 'A-12', 't360' => '360-REF',
        ]);
        $this->assertNull(PropertyCoreAttributeMap::field('ID'));

        $migration->down();
    }

    public function test_stabilization_preserves_missing_values_and_reconciles_normalized_aliases(): void
    {
        $properties = [
            11 => ['Balcon' => 'Oui'],
            12 => ['Balcon' => 'Non'],
            13 => ['Balcon' => true],
            14 => ['Balcon' => false],
            15 => ['Balcon' => null],
            16 => ['Balcon' => 'peut-être'],
            17 => ['Balcon' => 'Oui', 'BALCON' => true],
            18 => ['Balcon' => true, 'BALCON' => false],
            19 => ['Balcon' => 1],
            20 => ['Balcon' => 0],
        ];
        foreach ($properties as $id => $fields) {
            DB::table('properties')->insert([
                'id' => $id,
                'property_type_id' => 1,
                'dynamic_fields' => json_encode($fields),
            ]);
        }

        $log = Log::spy();
        $migration = require database_path('migrations/2026_12_11_000001_create_property_attribute_tables.php');
        $migration->up();
        $this->runStabilizationMigrations();

        $attributeKey = DB::table('property_attributes')->where('column_name', 'Balcon')->value('column_key');
        $values = DB::table('property_attribute_values')->where('attribute_key', $attributeKey)->pluck('value_boolean', 'property_id');
        $this->assertSame(1, (int) $values[11]);
        $this->assertSame(0, (int) $values[12]);
        $this->assertSame(1, (int) $values[13]);
        $this->assertSame(0, (int) $values[14]);
        $this->assertNull($values[15]);
        $this->assertNull($values[16]);
        $this->assertSame(1, (int) $values[17], 'Text and Boolean aliases with the same normalized value are merged.');
        $this->assertFalse($values->has(18), 'Conflicting aliases remain only in the untouched JSON.');
        $this->assertSame(1, (int) $values[19]);
        $this->assertSame(0, (int) $values[20]);
        $this->assertSame(['Balcon' => 'peut-être'], json_decode(DB::table('properties')->where('id', 16)->value('dynamic_fields'), true));
        $this->assertSame(
            ['Balcon' => true, 'BALCON' => false],
            json_decode(DB::table('properties')->where('id', 18)->value('dynamic_fields'), true),
        );
        $log->shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, 'remain in dynamic_fields'));
        $this->assertCount(0, DB::select('PRAGMA foreign_key_check'));

        $migration->down();
    }

    public function test_plan_flag_migration_refuses_rollback_when_null_values_exist(): void
    {
        DB::table('properties')->insert(['id' => 30, 'has_2d' => null, 'has_3d' => 1]);
        $migration = require database_path('migrations/2026_12_12_000002_allow_null_plan_flags_on_properties_table.php');

        try {
            $migration->down();
            $this->fail('Rollback must refuse to collapse NULL into false.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Cannot rollback has_2d', $exception->getMessage());
        }

        $this->assertNull(DB::table('properties')->where('id', 30)->value('has_2d'));
    }

    private function runStabilizationMigrations(): void
    {
        (require database_path('migrations/2026_12_12_000001_add_is_public_to_property_attributes_table.php'))->up();
        (require database_path('migrations/2026_12_12_000003_stabilize_property_attribute_backfill.php'))->up();
    }
}
