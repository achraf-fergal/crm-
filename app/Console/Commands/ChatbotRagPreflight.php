<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotRagPreflight extends Command
{
    protected $signature = 'chatbot:rag:preflight';

    protected $description = 'Check the RAG PostgreSQL connection and least-privilege access without changing data.';

    public function handle(): int
    {
        $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            $this->error('The configured RAG schema name is invalid.');

            return self::FAILURE;
        }

        try {
            $connection = DB::connection('pgsql_rag');
            $role = $connection->selectOne(<<<'SQL'
                SELECT current_user AS role_name, role.rolsuper AS is_superuser, role.rolbypassrls AS bypasses_rls
                FROM pg_roles AS role
                WHERE role.rolname = current_user
            SQL);
            $schemaExists = $connection->table('pg_namespace')->where('nspname', $schema)->exists();
            $extension = $connection->table('pg_extension AS extension')
                ->join('pg_namespace AS namespace', 'namespace.oid', '=', 'extension.extnamespace')
                ->where('extension.extname', 'vector')
                ->value('namespace.nspname');
            $vectorVisible = is_string($extension) && (bool) $connection->selectOne(
                'SELECT ? = ANY(current_schemas(true)) AS visible',
                [$extension],
            )->visible;
            $schemaUsage = $schemaExists && (bool) $connection->selectOne(
                'SELECT has_schema_privilege(current_user, ?, ?::text) AS allowed',
                [$schema, 'USAGE'],
            )->allowed;
            $canCreateSchema = (bool) $connection->selectOne(
                'SELECT has_database_privilege(current_user, current_database(), ?) AS allowed',
                ['CREATE'],
            )->allowed;
            $schemaAccessReady = $schemaExists ? $schemaUsage : $canCreateSchema;
            $roleName = $role?->role_name ?? 'unknown';
            $this->line('RAG PostgreSQL connection: available.');
            $this->line('Laravel database role: '.$roleName.'; superuser: '.($role->is_superuser ? 'yes' : 'no').'; BYPASSRLS: '.($role->bypasses_rls ? 'yes' : 'no').'.');
            $this->line('SQLite default: '.config('database.default').' (active driver '.$this->defaultDriver().').');
            $this->line('Schema chatbot: '.($schemaExists ? 'present' : 'missing').'; USAGE: '.($schemaUsage ? 'yes' : 'no').'; CREATE privilege: '.($canCreateSchema ? 'yes' : 'no').'.');
            $this->line('pgvector: '.(is_string($extension) ? 'present in '.$extension.'; search_path '.($vectorVisible ? 'visible' : 'not visible') : 'missing').'.');

            $publicRagTableCollisions = $connection->table('pg_class AS relation')
                ->join('pg_namespace AS namespace', 'namespace.oid', '=', 'relation.relnamespace')
                ->where('namespace.nspname', 'public')
                ->whereIn('relation.relname', ['rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings'])
                ->whereIn('relation.relkind', ['r', 'p'])
                ->count();
            $this->line('Public-schema RAG table name collisions: '.$publicRagTableCollisions.'.');

            $permissionsReady = true;
            $ragTableCount = 0;
            foreach (['rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings'] as $table) {
                $qualifiedTable = $schema.'.'.$table;
                $exists = (bool) $connection->selectOne('SELECT to_regclass(?) IS NOT NULL AS present', [$qualifiedTable])->present;
                $ragTableCount += (int) $exists;
                $this->line($table.': '.($exists ? 'already exists' : 'not yet created').'.');

                if (! $exists) {
                    continue;
                }

                $state = $connection->selectOne(<<<'SQL'
                    SELECT relation.relrowsecurity AS rls_enabled,
                           relation.relowner = current_user::regrole AS owned_by_connection_role,
                           has_table_privilege(current_user, relation.oid, 'SELECT') AS can_select,
                           has_table_privilege(current_user, relation.oid, 'INSERT') AS can_insert,
                           has_table_privilege(current_user, relation.oid, 'UPDATE') AS can_update
                    FROM pg_class AS relation
                    WHERE relation.oid = to_regclass(?)
                SQL, [$qualifiedTable]);
                $this->line(sprintf(
                    '  RLS %s; connection role owner %s; SELECT/INSERT/UPDATE %s/%s/%s.',
                    $state->rls_enabled ? 'on' : 'off',
                    $state->owned_by_connection_role ? 'yes' : 'no',
                    $state->can_select ? 'yes' : 'no',
                    $state->can_insert ? 'yes' : 'no',
                    $state->can_update ? 'yes' : 'no',
                ));
                $tablePrivileges = (bool) ($state->can_select && $state->can_insert && $state->can_update);
                $permissionsReady = $permissionsReady && $state->rls_enabled && ($state->owned_by_connection_role || $tablePrivileges);
                if ($table === 'public_knowledge_embeddings') {
                    $sequence = $connection->selectOne('SELECT pg_get_serial_sequence(?, ?) AS sequence_name', [$qualifiedTable, 'id'])->sequence_name;
                    $canUseSequence = is_string($sequence) && (bool) $connection->selectOne(
                        'SELECT has_sequence_privilege(current_user, ?, ?) AS allowed',
                        [$sequence, 'USAGE'],
                    )->allowed;
                    $this->line('  ID sequence USAGE: '.($canUseSequence ? 'yes' : 'no').'.');
                    $permissionsReady = $permissionsReady && ($state->owned_by_connection_role || $canUseSequence);
                }

                $publicAccess = $connection->selectOne(<<<'SQL'
                    SELECT
                        CASE WHEN EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon')
                            THEN has_schema_privilege('anon', ?, 'USAGE') OR has_table_privilege('anon', to_regclass(?), 'SELECT')
                            ELSE false END AS anon_can_read,
                        CASE WHEN EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated')
                            THEN has_schema_privilege('authenticated', ?, 'USAGE') OR has_table_privilege('authenticated', to_regclass(?), 'SELECT')
                            ELSE false END AS authenticated_can_read
                SQL, [$schema, $qualifiedTable, $schema, $qualifiedTable]);
                $this->line('  anon/authenticated direct read: '.($publicAccess->anon_can_read || $publicAccess->authenticated_can_read ? 'available' : 'blocked').'.');
                $permissionsReady = $permissionsReady && ! $publicAccess->anon_can_read && ! $publicAccess->authenticated_can_read;
            }

            $ragMigrationNames = [
                '2026_12_03_000001_create_rag_profiles_and_documents',
                '2026_12_03_000002_create_public_knowledge_embeddings',
                '2026_12_03_000003_harden_rag_embedding_profiles',
                '2026_12_03_000004_add_rag_document_sync_run',
                '2026_12_03_000005_enable_profile_rls',
            ];
            $migrationRepositorySchema = $connection->table('pg_class AS relation')
                ->join('pg_namespace AS namespace', 'namespace.oid', '=', 'relation.relnamespace')
                ->where('relation.relname', 'migrations')
                ->whereIn('relation.relkind', ['r', 'p'])
                ->orderByRaw('array_position(current_schemas(true), namespace.nspname)')
                ->value('namespace.nspname');
            foreach (array_unique([$schema, 'public']) as $candidateSchema) {
                $qualifiedMigrationTable = $candidateSchema.'.migrations';
                $hasRepository = (bool) $connection->selectOne('SELECT to_regclass(?) IS NOT NULL AS present', [$qualifiedMigrationTable])->present;
                if (! $hasRepository) {
                    continue;
                }
                $repository = $connection->table($qualifiedMigrationTable);
                $rowCount = (clone $repository)->count();
                $ragRowCount = (clone $repository)->whereIn('migration', $ragMigrationNames)->count();
                $this->line("Migration table {$candidateSchema}.migrations: {$rowCount} rows; {$ragRowCount} Phase 3B/3C rows.");
            }
            $appliedRagMigrations = is_string($migrationRepositorySchema)
                ? $connection->table($migrationRepositorySchema.'.migrations')->whereIn('migration', $ragMigrationNames)->pluck('migration')->all()
                : [];
            $this->line('Migration repository schema: '.($migrationRepositorySchema ?? 'not yet created').'.');
            $this->line('RAG migrations recorded: '.count($appliedRagMigrations).'/'.count($ragMigrationNames).'.');
            $migrationStateConsistent = ($ragTableCount === 0 && $appliedRagMigrations === [])
                || ($ragTableCount > 0 && $appliedRagMigrations !== []);

            $defaultIsSqlite = config('database.default') === 'sqlite' && $this->defaultDriver() === 'sqlite';

            return $schemaAccessReady && is_string($extension) && $vectorVisible && $publicRagTableCollisions === 0 && $defaultIsSqlite && $permissionsReady && $migrationStateConsistent
                ? self::SUCCESS
                : self::FAILURE;
        } catch (Throwable $exception) {
            Log::warning('RAG database preflight failed.', ['exception' => $exception::class]);
            $this->error('RAG preflight failed ('.$exception::class.'). Connection details were omitted.');

            return self::FAILURE;
        }
    }

    private function defaultDriver(): string
    {
        return DB::connection()->getDriverName();
    }
}
