<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Project-wide property reference triggers require the configured SQLite CRM database.');
        }

        $conflicts = DB::select(<<<'SQL'
            SELECT phases.project_id,
                   LOWER(TRIM(properties.reference)) AS normalized_reference,
                   COUNT(*) AS property_count,
                   GROUP_CONCAT(properties.id) AS property_ids
            FROM properties
            INNER JOIN phases ON phases.id = properties.phase_id
            GROUP BY phases.project_id, LOWER(TRIM(properties.reference))
            HAVING COUNT(*) > 1
            ORDER BY phases.project_id, normalized_reference
        SQL);

        if ($conflicts !== []) {
            $details = collect($conflicts)
                ->map(fn (object $row) => "project {$row->project_id}, reference '{$row->normalized_reference}', properties [{$row->property_ids}]")
                ->implode('; ');

            throw new RuntimeException('Cannot enforce project-wide property reference uniqueness until duplicate records are reconciled: '.$details);
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER properties_project_reference_unique_insert
            BEFORE INSERT ON properties
            FOR EACH ROW
            WHEN EXISTS (
                SELECT 1
                FROM properties AS existing
                INNER JOIN phases AS existing_phase ON existing_phase.id = existing.phase_id
                INNER JOIN phases AS target_phase ON target_phase.id = NEW.phase_id
                WHERE existing_phase.project_id = target_phase.project_id
                  AND LOWER(TRIM(existing.reference)) = LOWER(TRIM(NEW.reference))
            )
            BEGIN
                SELECT RAISE(ABORT, 'property_reference_not_unique_in_project');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER properties_project_reference_unique_update
            BEFORE UPDATE OF reference, phase_id ON properties
            FOR EACH ROW
            WHEN EXISTS (
                SELECT 1
                FROM properties AS existing
                INNER JOIN phases AS existing_phase ON existing_phase.id = existing.phase_id
                INNER JOIN phases AS target_phase ON target_phase.id = NEW.phase_id
                WHERE existing.id <> NEW.id
                  AND existing_phase.project_id = target_phase.project_id
                  AND LOWER(TRIM(existing.reference)) = LOWER(TRIM(NEW.reference))
            )
            BEGIN
                SELECT RAISE(ABORT, 'property_reference_not_unique_in_project');
            END;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER phases_project_reference_unique_update
            BEFORE UPDATE OF project_id ON phases
            FOR EACH ROW
            WHEN NEW.project_id <> OLD.project_id
             AND EXISTS (
                SELECT 1
                FROM properties AS moving_property
                INNER JOIN properties AS destination_property ON destination_property.id <> moving_property.id
                INNER JOIN phases AS destination_phase ON destination_phase.id = destination_property.phase_id
                WHERE moving_property.phase_id = OLD.id
                  AND destination_phase.project_id = NEW.project_id
                  AND LOWER(TRIM(destination_property.reference)) = LOWER(TRIM(moving_property.reference))
            )
            BEGIN
                SELECT RAISE(ABORT, 'phase_move_conflicts_with_project_property_reference');
            END;
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS properties_project_reference_unique_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS properties_project_reference_unique_update');
        DB::unprepared('DROP TRIGGER IF EXISTS phases_project_reference_unique_update');
    }
};