<?php

namespace App\Services\Chatbot\Rag;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

class RagRuntimeConnectionGuard
{
    private const CONNECTION = 'pgsql_rag_runtime';

    private const ROLE = 'rag_runtime';

    /** @var array<string, array<int, string>> */
    private const SELECT_COLUMNS = [
        'rag_embedding_profiles' => [
            'profile_key', 'provider', 'model', 'model_version', 'dimensions',
            'distance_metric', 'input_format_version', 'query_format_version', 'document_format_version', 'status',
        ],
        'public_knowledge_documents' => [
            'document_key', 'document_type', 'source_type', 'source_id', 'current_profile_key',
            'is_eligible', 'index_status', 'embedding_input_hash',
        ],
        'public_knowledge_embeddings' => [
            'document_key', 'profile_key', 'dimensions', 'embedding', 'embedding_input_hash', 'status',
        ],
    ];

    /** @return Connection<Builder> */
    public function connection(): Connection
    {
        $connectionName = config('chatbot-rag.runtime_connection');
        $runtime = config('database.connections.'.self::CONNECTION);
        $adminUsername = config('database.connections.pgsql_rag.username');

        if ($connectionName !== self::CONNECTION || ! is_array($runtime)) {
            throw new RagRuntimeAccessException('The restricted RAG runtime connection is not configured.');
        }

        $required = [
            'host' => 'RAG_RUNTIME_DB_HOST',
            'database' => 'RAG_RUNTIME_DB_DATABASE',
            'username' => 'RAG_RUNTIME_DB_USERNAME',
            'password' => 'RAG_RUNTIME_DB_PASSWORD',
        ];
        $missing = [];
        foreach ($required as $key => $environmentName) {
            if (! is_string($runtime[$key] ?? null) || trim($runtime[$key]) === '') {
                $missing[] = $environmentName;
            }
        }

        if ($missing !== []) {
            throw new RagRuntimeAccessException('Restricted runtime configuration is incomplete. Set: '.implode(', ', $missing).'.');
        }

        if (($runtime['driver'] ?? null) !== 'pgsql'
            || ($runtime['username'] ?? null) !== self::ROLE
            || $runtime['username'] === $adminUsername
            || ! is_string($runtime['schema'] ?? null)
            || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $runtime['schema'])) {
            throw new RagRuntimeAccessException('The RAG runtime connection must use the dedicated read-only PostgreSQL role.');
        }

        try {
            $connection = DB::connection(self::CONNECTION);
            $connection->getPdo();
        } catch (Throwable) {
            throw new RagRuntimeAccessException('The restricted RAG runtime database connection is unavailable. Details are omitted.');
        }

        if ($connection->getDriverName() !== 'pgsql') {
            throw new RagRuntimeAccessException('The restricted RAG runtime connection must use PostgreSQL.');
        }

        $this->assertRestrictedAccess($connection, $runtime['schema']);

        return $connection;
    }

    private function assertRestrictedAccess(Connection $connection, string $schema): void
    {
        try {
            $role = $connection->selectOne(<<<'SQL'
                SELECT current_user AS role_name,
                       role.rolcanlogin AS can_login,
                       role.rolsuper AS is_superuser,
                       role.rolcreatedb AS can_create_database,
                       role.rolcreaterole AS can_create_roles,
                       role.rolinherit AS inherits_roles,
                       role.rolreplication AS can_replicate,
                       role.rolbypassrls AS bypasses_rls,
                       has_database_privilege(current_user, current_database(), 'CREATE') AS can_create_in_database,
                       has_schema_privilege(current_user, ?, 'USAGE') AS schema_usage,
                       has_schema_privilege(current_user, ?, 'CREATE') AS can_create_in_schema,
                       EXISTS (
                           SELECT 1 FROM pg_auth_members membership
                           WHERE membership.member = role.oid
                       ) AS has_role_memberships
                FROM pg_roles role
                WHERE role.rolname = current_user
            SQL, [$schema, $schema]);

            if (! $role || $role->role_name !== self::ROLE || ! $role->can_login
                || $role->is_superuser || $role->can_create_database || $role->can_create_roles
                || $role->inherits_roles || $role->can_replicate || $role->bypasses_rls
                || $role->can_create_in_database
                || ! $role->schema_usage || $role->can_create_in_schema || $role->has_role_memberships) {
                throw new RagRuntimeAccessException('The configured PostgreSQL role does not meet restricted runtime requirements.');
            }

            $relations = $connection->select(<<<'SQL'
                SELECT relation.relname AS table_name,
                       relation.relowner <> current_user::regrole AS not_owner,
                       relation.relrowsecurity AS rls_enabled,
                       row_security_active(relation.oid::regclass) AS rls_applies,
                       has_table_privilege(current_user, relation.oid, 'SELECT') AS table_select,
                       has_table_privilege(current_user, relation.oid, 'INSERT')
                           OR has_any_column_privilege(current_user, relation.oid, 'INSERT') AS can_insert,
                       has_table_privilege(current_user, relation.oid, 'UPDATE')
                           OR has_any_column_privilege(current_user, relation.oid, 'UPDATE') AS can_update,
                       has_table_privilege(current_user, relation.oid, 'DELETE') AS can_delete,
                       has_table_privilege(current_user, relation.oid, 'TRUNCATE') AS can_truncate
                FROM pg_class relation
                JOIN pg_namespace namespace ON namespace.oid = relation.relnamespace
                WHERE namespace.nspname = ?
                  AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                  AND relation.relkind IN ('r', 'p')
            SQL, [$schema]);

            if (count($relations) !== count(self::SELECT_COLUMNS)) {
                throw new RagRuntimeAccessException('RAG runtime table access is not fully provisioned.');
            }

            foreach ($relations as $relation) {
                if (! $relation->not_owner || ! $relation->rls_enabled || ! $relation->rls_applies
                    || $relation->table_select || $relation->can_insert || $relation->can_update
                    || $relation->can_delete || $relation->can_truncate) {
                    throw new RagRuntimeAccessException('RAG runtime table permissions are not read-only and policy-protected.');
                }
            }

            $columns = $connection->select(<<<'SQL'
                SELECT relation.relname AS table_name, attribute.attname AS column_name
                FROM pg_attribute attribute
                JOIN pg_class relation ON relation.oid = attribute.attrelid
                JOIN pg_namespace namespace ON namespace.oid = relation.relnamespace
                WHERE namespace.nspname = ?
                  AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                  AND attribute.attnum > 0
                  AND NOT attribute.attisdropped
                  AND has_column_privilege(current_user, relation.oid, attribute.attnum, 'SELECT')
                ORDER BY relation.relname, attribute.attname
            SQL, [$schema]);
            $actualColumns = array_map(fn (object $column): string => $column->table_name.'.'.$column->column_name, $columns);
            $expectedColumns = [];
            foreach (self::SELECT_COLUMNS as $table => $tableColumns) {
                foreach ($tableColumns as $column) {
                    $expectedColumns[] = $table.'.'.$column;
                }
            }
            sort($actualColumns);
            sort($expectedColumns);
            if ($actualColumns !== $expectedColumns) {
                throw new RagRuntimeAccessException('RAG runtime column permissions are not restricted to the retrieval fields.');
            }

            $policies = $connection->select(<<<'SQL'
                SELECT tablename, policyname, cmd,
                       'rag_runtime' = ANY(roles) AS applies_to_runtime,
                       'public' = ANY(roles) AS applies_to_public
                FROM pg_policies
                WHERE schemaname = ?
                  AND tablename IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                  AND (roles && ARRAY['rag_runtime'::name, 'public'::name])
                ORDER BY tablename, policyname
            SQL, [$schema]);
            $expectedPolicies = [
                'rag_embedding_profiles:rag_runtime_active_profiles_select',
                'public_knowledge_documents:rag_runtime_eligible_documents_select',
                'public_knowledge_embeddings:rag_runtime_indexed_embeddings_select',
            ];
            $actualPolicies = [];
            foreach ($policies as $policy) {
                if ($policy->cmd !== 'SELECT' || ! $policy->applies_to_runtime || $policy->applies_to_public) {
                    throw new RagRuntimeAccessException('A RAG runtime row security policy is not restricted to the runtime role.');
                }
                $actualPolicies[] = $policy->tablename.':'.$policy->policyname;
            }
            sort($actualPolicies);
            sort($expectedPolicies);
            if ($actualPolicies !== $expectedPolicies) {
                throw new RagRuntimeAccessException('RAG runtime row security policies are missing or unexpected.');
            }
        } catch (RagRuntimeAccessException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new RagRuntimeAccessException('RAG runtime security verification failed. Details are omitted.');
        }
    }
}
