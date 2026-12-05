<?php

namespace App\Services\Chatbot\Rag;

class RagMigrationStateValidator
{
    /** @var array<int, string> */
    public const EXPECTED_MIGRATIONS = [
        '2026_12_03_000001_create_rag_profiles_and_documents',
        '2026_12_03_000002_create_public_knowledge_embeddings',
        '2026_12_03_000003_harden_rag_embedding_profiles',
        '2026_12_03_000004_add_rag_document_sync_run',
        '2026_12_03_000005_enable_profile_rls',
    ];

    /** @param array<int, string> $appliedMigrations */
    public function isConsistent(int $ragTableCount, array $appliedMigrations): bool
    {
        if ($ragTableCount === 0 && $appliedMigrations === []) {
            return true;
        }

        if ($ragTableCount !== 3 || count($appliedMigrations) !== count(self::EXPECTED_MIGRATIONS)) {
            return false;
        }

        sort($appliedMigrations);
        $expectedMigrations = self::EXPECTED_MIGRATIONS;
        sort($expectedMigrations);

        return $appliedMigrations === $expectedMigrations;
    }
}
