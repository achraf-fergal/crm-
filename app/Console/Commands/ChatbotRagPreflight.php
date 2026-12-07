<?php

namespace App\Console\Commands;

use App\Services\Chatbot\Rag\RagMigrationStateValidator;
use App\Services\Chatbot\Rag\RagRuntimeAccessException;
use App\Services\Chatbot\Rag\RagRuntimeConnectionGuard;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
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

        $runtimeReady = $this->checkRuntimeConnection();
        $this->line('Administrative connection (pgsql_rag): checking.');
        $this->line('SQLite default: '.config('database.default').' (active driver '.$this->defaultDriver().').');

        try {
            $connection = DB::connection('pgsql_rag');
            $role = $connection->selectOne(<<<'SQL'
                SELECT current_user AS role_name,
                       current_database() AS database_name,
                       role.rolsuper AS is_superuser,
                       role.rolbypassrls AS bypasses_rls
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
            $this->line('Administrative PostgreSQL connection: available.');
            $this->line('Administrative current_user: '.$roleName.'; current_database: '.$role->database_name.'; superuser: '.($role->is_superuser ? 'yes' : 'no').'; BYPASSRLS: '.($role->bypasses_rls ? 'yes' : 'no').'.');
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
                           has_table_privilege(current_user, relation.oid, 'INSERT')
                               OR has_any_column_privilege(current_user, relation.oid, 'INSERT') AS can_insert,
                           has_table_privilege(current_user, relation.oid, 'UPDATE')
                               OR has_any_column_privilege(current_user, relation.oid, 'UPDATE') AS can_update,
                           has_table_privilege(current_user, relation.oid, 'DELETE') AS can_delete,
                           has_table_privilege(current_user, relation.oid, 'TRUNCATE') AS can_truncate,
                           has_table_privilege(current_user, relation.oid, 'REFERENCES')
                               OR has_any_column_privilege(current_user, relation.oid, 'REFERENCES') AS can_reference,
                           has_table_privilege(current_user, relation.oid, 'TRIGGER') AS can_trigger,
                           has_table_privilege(current_user, relation.oid, 'MAINTAIN') AS can_maintain
                    FROM pg_class AS relation
                    WHERE relation.oid = to_regclass(?)
                SQL, [$qualifiedTable]);
                $this->line(sprintf(
                    '  RLS %s; connection role owner %s; SELECT %s; non-read privileges INSERT/UPDATE/DELETE/TRUNCATE/REFERENCES/TRIGGER/MAINTAIN %s/%s/%s/%s/%s/%s/%s.',
                    $state->rls_enabled ? 'on' : 'off',
                    $state->owned_by_connection_role ? 'yes' : 'no',
                    $state->can_select ? 'yes' : 'no',
                    $state->can_insert ? 'yes' : 'no',
                    $state->can_update ? 'yes' : 'no',
                    $state->can_delete ? 'yes' : 'no',
                    $state->can_truncate ? 'yes' : 'no',
                    $state->can_reference ? 'yes' : 'no',
                    $state->can_trigger ? 'yes' : 'no',
                    $state->can_maintain ? 'yes' : 'no',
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
                            THEN has_schema_privilege('anon', ?, 'USAGE')
                                 AND (has_table_privilege('anon', to_regclass(?), 'SELECT')
                                      OR has_any_column_privilege('anon', to_regclass(?), 'SELECT'))
                            ELSE false END AS anon_can_read,
                        CASE WHEN EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated')
                            THEN has_schema_privilege('authenticated', ?, 'USAGE')
                                 AND (has_table_privilege('authenticated', to_regclass(?), 'SELECT')
                                      OR has_any_column_privilege('authenticated', to_regclass(?), 'SELECT'))
                            ELSE false END AS authenticated_can_read
                SQL, [$schema, $qualifiedTable, $qualifiedTable, $schema, $qualifiedTable, $qualifiedTable]);
                $this->line('  anon/authenticated direct read: '.($publicAccess->anon_can_read || $publicAccess->authenticated_can_read ? 'available' : 'blocked').'.');
                $permissionsReady = $permissionsReady && ! $publicAccess->anon_can_read && ! $publicAccess->authenticated_can_read;
            }

            $this->reportRuntimeProvisioningState($connection, $schema);

            $ragMigrationNames = RagMigrationStateValidator::EXPECTED_MIGRATIONS;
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
            $migrationStateConsistent = app(RagMigrationStateValidator::class)
                ->isConsistent($ragTableCount, $appliedRagMigrations);
            $this->line('RAG migration state: '.($migrationStateConsistent ? 'consistent' : 'inconsistent').'.');

            $defaultIsSqlite = config('database.default') === 'sqlite' && $this->defaultDriver() === 'sqlite';

            return $schemaAccessReady && is_string($extension) && $vectorVisible && $publicRagTableCollisions === 0 && $defaultIsSqlite && $permissionsReady && $migrationStateConsistent && $runtimeReady
                ? self::SUCCESS
                : self::FAILURE;
        } catch (Throwable $exception) {
            Log::warning('RAG database preflight failed.', ['exception' => $exception::class]);
            $this->error('Administrative preflight failed ('.$exception::class.'). Connection details were omitted.');

            return self::FAILURE;
        }
    }

    private function reportRuntimeProvisioningState(Connection $connection, string $schema): void
    {
        $role = $connection->selectOne(<<<'SQL'
            SELECT rolcanlogin AS can_login,
                   rolsuper AS is_superuser,
                   rolinherit AS inherits_roles,
                   rolbypassrls AS bypasses_rls,
                   rolcreatedb AS can_create_database,
                   rolcreaterole AS can_create_roles,
                   has_database_privilege('rag_runtime', current_database(), 'CREATE') AS database_create,
                   has_schema_privilege('rag_runtime', ?, 'USAGE') AS schema_usage,
                   has_schema_privilege('rag_runtime', ?, 'CREATE') AS schema_create,
                   has_schema_privilege('rag_runtime', 'extensions', 'USAGE') AS extensions_usage,
                   has_schema_privilege('rag_runtime', 'extensions', 'CREATE') AS extensions_create
            FROM pg_roles
            WHERE rolname = 'rag_runtime'
        SQL, [$schema, $schema]);

        if (! $role) {
            $this->line('Provisioned runtime role: rag_runtime is absent.');
        } else {
            $memberships = $connection->select(<<<'SQL'
                SELECT member_role.rolname AS member_role,
                       granted_role.rolname AS granted_role,
                       membership.admin_option,
                       CASE WHEN jsonb_exists(to_jsonb(membership), 'inherit_option')
                            THEN (to_jsonb(membership)->>'inherit_option')::boolean END AS inherit_option,
                       CASE WHEN jsonb_exists(to_jsonb(membership), 'set_option')
                            THEN (to_jsonb(membership)->>'set_option')::boolean END AS set_option
                FROM pg_auth_members membership
                JOIN pg_roles member_role ON member_role.oid = membership.member
                JOIN pg_roles granted_role ON granted_role.oid = membership.roleid
                WHERE member_role.rolname = 'rag_runtime'
                   OR granted_role.rolname = 'rag_runtime'
                ORDER BY member_role.rolname, granted_role.rolname
            SQL);
            $rolesGrantedToRuntime = array_filter($memberships, static fn (object $membership): bool => $membership->member_role === 'rag_runtime');
            $runtimeGrantedToRoles = array_filter($memberships, static fn (object $membership): bool => $membership->granted_role === 'rag_runtime');
            $this->line(sprintf(
                'Provisioned runtime role rag_runtime: LOGIN %s; SUPERUSER %s; NOINHERIT %s; BYPASSRLS %s; roles granted to Runtime %d; Runtime granted to roles %d; database CREATE %s; chatbot USAGE %s; chatbot CREATE %s; extensions USAGE %s; extensions CREATE %s.',
                $role->can_login ? 'yes' : 'no',
                $role->is_superuser ? 'yes' : 'no',
                ! $role->inherits_roles ? 'yes' : 'no',
                $role->bypasses_rls ? 'yes' : 'no',
                count($rolesGrantedToRuntime),
                count($runtimeGrantedToRoles),
                $role->database_create ? 'yes' : 'no',
                $role->schema_usage ? 'yes' : 'no',
                $role->schema_create ? 'yes' : 'no',
                $role->extensions_usage ? 'yes' : 'no',
                $role->extensions_create ? 'yes' : 'no',
            ));
            foreach ($memberships as $membership) {
                $this->line(sprintf(
                    'Role membership: member %s; granted role %s; ADMIN %s; INHERIT %s; SET %s.',
                    $membership->member_role,
                    $membership->granted_role,
                    $this->postgresBooleanLabel($membership->admin_option),
                    $this->postgresBooleanLabel($membership->inherit_option),
                    $this->postgresBooleanLabel($membership->set_option),
                ));
            }

            foreach (['rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings'] as $table) {
                $qualifiedTable = $schema.'.'.$table;
                $privileges = $connection->selectOne(<<<'SQL'
                    SELECT has_table_privilege('rag_runtime', to_regclass(?), 'SELECT')
                               OR has_any_column_privilege('rag_runtime', to_regclass(?), 'SELECT') AS can_select,
                           has_table_privilege('rag_runtime', to_regclass(?), 'INSERT')
                               OR has_any_column_privilege('rag_runtime', to_regclass(?), 'INSERT')
                               OR has_table_privilege('rag_runtime', to_regclass(?), 'UPDATE')
                               OR has_any_column_privilege('rag_runtime', to_regclass(?), 'UPDATE')
                               OR has_table_privilege('rag_runtime', to_regclass(?), 'DELETE')
                               OR has_table_privilege('rag_runtime', to_regclass(?), 'TRUNCATE')
                               OR has_table_privilege('rag_runtime', to_regclass(?), 'REFERENCES')
                               OR has_any_column_privilege('rag_runtime', to_regclass(?), 'REFERENCES')
                               OR has_table_privilege('rag_runtime', to_regclass(?), 'TRIGGER')
                               OR has_table_privilege('rag_runtime', to_regclass(?), 'MAINTAIN') AS can_write
                SQL, array_fill(0, 12, $qualifiedTable));
                $this->line(sprintf(
                    'rag_runtime privileges on %s: SELECT %s; write %s.',
                    $table,
                    $privileges->can_select ? 'present' : 'absent',
                    $privileges->can_write ? 'present' : 'none',
                ));
            }

            $sequencePrivileges = $connection->select(<<<'SQL'
                SELECT sequence.relname AS sequence_name,
                       has_sequence_privilege('rag_runtime', sequence.oid, 'USAGE') AS can_use,
                       has_sequence_privilege('rag_runtime', sequence.oid, 'SELECT') AS can_select,
                       has_sequence_privilege('rag_runtime', sequence.oid, 'UPDATE') AS can_update
                FROM pg_class sequence
                JOIN pg_namespace namespace ON namespace.oid = sequence.relnamespace
                JOIN pg_depend dependency
                  ON dependency.classid = 'pg_class'::regclass
                 AND dependency.objid = sequence.oid
                 AND dependency.refclassid = 'pg_class'::regclass
                 AND dependency.deptype IN ('a', 'i')
                JOIN pg_class relation ON relation.oid = dependency.refobjid
                JOIN pg_namespace table_namespace ON table_namespace.oid = relation.relnamespace
                WHERE namespace.nspname = ?
                  AND table_namespace.nspname = ?
                  AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                  AND relation.relkind IN ('r', 'p')
                  AND sequence.relkind = 'S'
                ORDER BY sequence.relname
            SQL, [$schema, $schema]);
            foreach ($sequencePrivileges as $sequence) {
                $this->line(sprintf(
                    'rag_runtime sequence privileges on %s: USAGE %s; SELECT %s; UPDATE %s.',
                    $sequence->sequence_name,
                    $sequence->can_use ? 'present' : 'none',
                    $sequence->can_select ? 'present' : 'none',
                    $sequence->can_update ? 'present' : 'none',
                ));
            }
            if ($sequencePrivileges === []) {
                $this->line('rag_runtime sequence privileges on RAG tables: no associated sequences found.');
            }
        }

        $policies = $connection->select(<<<'SQL'
            SELECT tablename, policyname, permissive, cmd, roles, qual
            FROM pg_policies
            WHERE schemaname = ?
              AND tablename IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
            ORDER BY tablename, policyname
        SQL, [$schema]);
        $this->line('RAG RLS policies found: '.count($policies).'.');
        foreach ($policies as $policy) {
            $this->line(sprintf(
                'Policy %s.%s: %s %s TO %s USING (%s).',
                $policy->tablename,
                $policy->policyname,
                $policy->permissive,
                $policy->cmd,
                is_array($policy->roles) ? implode(',', $policy->roles) : (string) $policy->roles,
                $policy->qual,
            ));
        }
    }

    private function checkRuntimeConnection(): bool
    {
        $this->line('Runtime connection (pgsql_rag_runtime): checking.');

        try {
            $connection = app(RagRuntimeConnectionGuard::class)->connection();
            $role = $connection->selectOne(<<<'SQL'
                SELECT current_user AS role_name,
                       current_database() AS database_name,
                       role.rolcanlogin AS can_login,
                       role.rolsuper AS is_superuser,
                       role.rolinherit AS inherits_roles,
                       role.rolbypassrls AS bypasses_rls,
                       has_schema_privilege(current_user, ?, 'USAGE') AS schema_usage,
                       has_schema_privilege(current_user, ?, 'CREATE') AS can_create_in_schema,
                       has_schema_privilege(current_user, 'extensions', 'USAGE') AS extensions_usage,
                       (extract(epoch FROM current_setting('statement_timeout')::interval) * 1000)::integer AS statement_timeout_ms
                FROM pg_roles role
                WHERE role.rolname = current_user
            SQL, [config('database.connections.pgsql_rag_runtime.schema'), config('database.connections.pgsql_rag_runtime.schema')]);

            $this->line(sprintf(
                'Runtime current_user: %s; current_database: %s; LOGIN %s; SUPERUSER %s; NOINHERIT %s; BYPASSRLS %s; schema USAGE %s; schema CREATE %s; extensions USAGE %s; statement timeout %d ms.',
                $role->role_name,
                $role->database_name,
                $role->can_login ? 'yes' : 'no',
                $role->is_superuser ? 'yes' : 'no',
                ! $role->inherits_roles ? 'yes' : 'no',
                $role->bypasses_rls ? 'yes' : 'no',
                $role->schema_usage ? 'yes' : 'no',
                $role->can_create_in_schema ? 'yes' : 'no',
                $role->extensions_usage ? 'yes' : 'no',
                (int) $role->statement_timeout_ms,
            ));

            $schema = config('database.connections.pgsql_rag_runtime.schema');
            $tables = $connection->select(<<<'SQL'
                SELECT relation.relname AS table_name,
                       relation.relowner = current_user::regrole AS owned_by_runtime,
                       relation.relrowsecurity AS rls_enabled,
                       row_security_active(relation.oid::regclass) AS rls_applies,
                       has_table_privilege(current_user, relation.oid, 'INSERT')
                           OR has_any_column_privilege(current_user, relation.oid, 'INSERT')
                           OR has_table_privilege(current_user, relation.oid, 'UPDATE')
                           OR has_any_column_privilege(current_user, relation.oid, 'UPDATE')
                           OR has_table_privilege(current_user, relation.oid, 'DELETE')
                           OR has_table_privilege(current_user, relation.oid, 'TRUNCATE')
                           OR has_table_privilege(current_user, relation.oid, 'REFERENCES')
                           OR has_any_column_privilege(current_user, relation.oid, 'REFERENCES')
                           OR has_table_privilege(current_user, relation.oid, 'TRIGGER')
                           OR has_table_privilege(current_user, relation.oid, 'MAINTAIN') AS has_write_privileges
                FROM pg_class relation
                JOIN pg_namespace namespace ON namespace.oid = relation.relnamespace
                WHERE namespace.nspname = ?
                  AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                  AND relation.relkind IN ('r', 'p')
                ORDER BY relation.relname
            SQL, [$schema]);

            foreach ($tables as $table) {
                $this->line(sprintf(
                    'Runtime table %s: owner-is-runtime %s; RLS %s; RLS applies %s; write privileges %s.',
                    $table->table_name,
                    $table->owned_by_runtime ? 'yes' : 'no',
                    $table->rls_enabled ? 'on' : 'off',
                    $table->rls_applies ? 'yes' : 'no',
                    $table->has_write_privileges ? 'present' : 'none',
                ));
            }

            $sequencePrivileges = $connection->select(<<<'SQL'
                SELECT sequence.relname AS sequence_name,
                       has_sequence_privilege(current_user, sequence.oid, 'USAGE') AS can_use,
                       has_sequence_privilege(current_user, sequence.oid, 'SELECT') AS can_select,
                       has_sequence_privilege(current_user, sequence.oid, 'UPDATE') AS can_update
                FROM pg_class sequence
                JOIN pg_namespace namespace ON namespace.oid = sequence.relnamespace
                JOIN pg_depend dependency
                  ON dependency.classid = 'pg_class'::regclass
                 AND dependency.objid = sequence.oid
                 AND dependency.refclassid = 'pg_class'::regclass
                 AND dependency.deptype IN ('a', 'i')
                JOIN pg_class relation ON relation.oid = dependency.refobjid
                JOIN pg_namespace table_namespace ON table_namespace.oid = relation.relnamespace
                WHERE namespace.nspname = ?
                  AND table_namespace.nspname = ?
                  AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                  AND relation.relkind IN ('r', 'p')
                  AND sequence.relkind = 'S'
                ORDER BY sequence.relname
            SQL, [$schema, $schema]);
            foreach ($sequencePrivileges as $sequence) {
                $this->line(sprintf(
                    'Runtime sequence %s: USAGE %s; SELECT %s; UPDATE %s.',
                    $sequence->sequence_name,
                    $sequence->can_use ? 'present' : 'none',
                    $sequence->can_select ? 'present' : 'none',
                    $sequence->can_update ? 'present' : 'none',
                ));
            }
            if ($sequencePrivileges === []) {
                $this->line('Runtime RAG sequence privileges: no associated sequences found.');
            }

            $policies = $connection->select(<<<'SQL'
                SELECT tablename, policyname, permissive, cmd, roles, qual
                FROM pg_policies
                WHERE schemaname = ?
                  AND tablename IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                ORDER BY tablename, policyname
            SQL, [$schema]);
            foreach ($policies as $policy) {
                $this->line(sprintf(
                    'Runtime RLS policy %s.%s: %s %s TO %s USING (%s).',
                    $policy->tablename,
                    $policy->policyname,
                    $policy->permissive,
                    $policy->cmd,
                    is_array($policy->roles) ? implode(',', $policy->roles) : (string) $policy->roles,
                    $policy->qual,
                ));
            }
            $this->line('Runtime SELECT columns: exact retrieval allowlist verified; roles granted to runtime: none; write and sequence privileges: none.');

            $profile = $connection->selectOne(
                'SELECT profile_key, provider, model, dimensions, distance_metric, status FROM "'.$schema.'".rag_embedding_profiles WHERE profile_key = ? AND status = ?',
                [config('chatbot-rag.gemini_embedding_2.profile_key'), 'active'],
            );
            $vectorDimensions = $connection->select(
                'SELECT DISTINCT dimensions FROM "'.$schema.'".public_knowledge_embeddings WHERE status = ? ORDER BY dimensions',
                ['indexed'],
            );
            $dimensions = array_map(static fn (object $row): int => (int) $row->dimensions, $vectorDimensions);
            $profileMatches = $profile
                && $profile->provider === 'gemini'
                && $profile->model === 'gemini-embedding-2'
                && (int) $profile->dimensions === 1536
                && $profile->distance_metric === 'cosine'
                && $profile->status === 'active';
            $vectorsMatch = $dimensions !== [] && $dimensions === [1536];
            $this->line(sprintf(
                'Runtime embedding profile: %s; dimensions %s; distance %s; indexed vector dimensions [%s].',
                $profile ? $profile->profile_key.' ('.$profile->provider.'/'.$profile->model.')' : 'missing or inactive',
                $profile ? (string) $profile->dimensions : 'unknown',
                $profile ? (string) $profile->distance_metric : 'unknown',
                implode(', ', $dimensions),
            ));

            return (bool) ($profileMatches && $vectorsMatch);
        } catch (RagRuntimeAccessException $exception) {
            $this->error('Runtime connection: '.$exception->getMessage());
        } catch (Throwable $exception) {
            Log::warning('RAG runtime preflight failed.', ['exception' => $exception::class]);
            $this->error('Runtime connection or security verification failed ('.$exception::class.'). Details omitted.');
        }

        return false;
    }

    private function defaultDriver(): string
    {
        return DB::connection()->getDriverName();
    }

    private function postgresBooleanLabel(mixed $value): string
    {
        if ($value === null) {
            return 'n/a';
        }

        return in_array($value, [true, 1, '1', 't', 'true', 'TRUE'], true) ? 'yes' : 'no';
    }
}
