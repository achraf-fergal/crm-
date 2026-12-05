<?php

namespace Tests\Feature\Chatbot;

use App\Services\Chatbot\Rag\RagMigrationStateValidator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RagMigrationStateValidatorTest extends TestCase
{
    #[Test]
    public function it_accepts_a_completely_absent_rag_state(): void
    {
        $this->assertTrue(app(RagMigrationStateValidator::class)->isConsistent(0, []));
    }

    #[Test]
    public function it_accepts_all_tables_with_each_expected_migration_once(): void
    {
        $this->assertTrue(app(RagMigrationStateValidator::class)->isConsistent(
            3,
            RagMigrationStateValidator::EXPECTED_MIGRATIONS,
        ));
    }

    #[Test]
    public function it_rejects_a_missing_migration(): void
    {
        $migrations = RagMigrationStateValidator::EXPECTED_MIGRATIONS;
        array_pop($migrations);

        $this->assertFalse(app(RagMigrationStateValidator::class)->isConsistent(3, $migrations));
    }

    #[Test]
    public function it_rejects_a_duplicate_migration_record(): void
    {
        $migrations = RagMigrationStateValidator::EXPECTED_MIGRATIONS;
        $migrations[] = $migrations[0];

        $this->assertFalse(app(RagMigrationStateValidator::class)->isConsistent(3, $migrations));
    }

    #[Test]
    public function it_rejects_one_or_two_missing_tables_even_if_all_migrations_are_recorded(): void
    {
        $validator = app(RagMigrationStateValidator::class);

        $this->assertFalse($validator->isConsistent(2, RagMigrationStateValidator::EXPECTED_MIGRATIONS));
        $this->assertFalse($validator->isConsistent(1, RagMigrationStateValidator::EXPECTED_MIGRATIONS));
    }

    #[Test]
    public function it_rejects_existing_tables_without_migration_records(): void
    {
        $this->assertFalse(app(RagMigrationStateValidator::class)->isConsistent(3, []));
    }

    #[Test]
    public function it_rejects_migrations_when_expected_tables_are_missing(): void
    {
        $validator = app(RagMigrationStateValidator::class);

        $this->assertFalse($validator->isConsistent(0, RagMigrationStateValidator::EXPECTED_MIGRATIONS));
        $this->assertFalse($validator->isConsistent(1, RagMigrationStateValidator::EXPECTED_MIGRATIONS));
        $this->assertFalse($validator->isConsistent(2, RagMigrationStateValidator::EXPECTED_MIGRATIONS));
    }
}
