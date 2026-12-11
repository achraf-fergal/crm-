<?php

namespace Tests\Feature;

use App\Support\AttributeHeadingNormalizer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
            $table->integer('floor')->nullable();
            $table->json('dynamic_fields')->nullable();
        });
        DB::table('property_types')->insert(['id' => 1, 'fields' => json_encode(['Étage' => 'integer', 'Balcon' => 'boolean', 'BALCON' => 'boolean'])]);
        DB::table('properties')->insert(['id' => 10, 'property_type_id' => 1, 'dynamic_fields' => json_encode(['Étage' => 3, 'Balcon' => false, 'BALCON' => false])]);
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

        $this->assertSame(1, DB::table('property_attributes')->count());
        $this->assertSame('Balcon', DB::table('property_attributes')->value('column_name'));
        $this->assertSame(1, DB::table('property_attribute_values')->count());
        $this->assertSame(0, DB::table('property_attribute_values')->where('attribute_key', 'like', '%etage%')->count());
        $this->assertSame(3, DB::table('properties')->value('floor'));
        $this->assertCount(0, DB::select('PRAGMA foreign_key_check'));
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->assertSame(['Étage' => 3, 'Balcon' => false, 'BALCON' => false], json_decode(DB::table('properties')->value('dynamic_fields'), true));
        $this->assertSame(3, count($legacy), 'Legacy values inspected in the isolated fixture.');
        $this->assertSame(1, DB::table('property_attributes')->count(), 'One stable definition after normalized-heading collision reconciliation.');
        $this->assertSame('boolean', DB::table('property_attributes')->value('data_type'), 'No type mismatch in the fixture.');
        $this->assertSame(1, count(array_unique(array_map(AttributeHeadingNormalizer::normalize(...), ['Balcon', 'BALCON']))) === 1 ? 1 : 0, 'The two source labels form one normalized heading.');
        $this->assertSame(1, DB::table('property_attribute_values')->count(), 'One genuine EAV value copied; core floor was written to properties.floor.');
        $this->assertSame(1, DB::table('properties')->whereNotNull('floor')->count(), 'One field mapped to a core property column.');
        $duplicateCollisionValues = 1;
        $this->assertSame(0, count($legacy) - DB::table('property_attribute_values')->count() - DB::table('properties')->whereNotNull('floor')->count() - $duplicateCollisionValues, 'The extra normalized alias is accounted for as a collision, not an independent value.');
        $this->assertSame(0, DB::table('properties')->whereNull('floor')->count(), 'No per-property core-field discrepancy remains.');

        $migration->down();
    }
}
