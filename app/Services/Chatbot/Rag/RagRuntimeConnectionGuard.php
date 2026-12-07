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

    private const PROJECT_REFERENCE_PATTERN = '[a-z0-9]{20}';

    /** @var array<string, array<int, string>> */
    private const SELECT_COLUMNS = [
        'rag_embedding_profiles' => [
            'profile_key',
            'provider',
            'model',
            'model_version',
            'dimensions',
            'distance_metric',
            'input_format_version',
            'query_format_version',
            'document_format_version',
            'status',
        ],
        'public_knowledge_documents' => [
            'document_key',
            'document_type',
            'source_type',
            'source_id',
            'current_profile_key',
            'is_eligible',
            'index_status',
            'embedding_input_hash',
            'content_hash',
        ],
        'public_knowledge_embeddings' => [
            'document_key',
            'profile_key',
            'dimensions',
            'embedding',
            'embedding_input_hash',
            'status',
        ],
    ];

    /**
     * Text columns used in the approved RLS policy expressions.
     *
     * Only harmless PostgreSQL text casts on these known columns
     * may be removed during policy canonicalization.
     */
    private const POLICY_TEXT_COLUMNS = [
        'status',
        'profile_key',
        'provider',
        'model',
        'model_version',
        'distance_metric',
        'input_format_version',
        'query_format_version',
        'document_format_version',
        'index_status',
        'current_profile_key',
        'document_key',
    ];

    /**
     * Relations used by the approved policy subqueries.
     *
     * PostgreSQL may omit the schema qualification when deparsing
     * a relation already resolved through the current search_path.
     */
    private const POLICY_RELATIONS = [
        'rag_embedding_profiles',
        'public_knowledge_documents',
    ];

    /** @return Connection<Builder> */
    public function connection(): Connection
    {
        $connectionName = config('chatbot-rag.runtime_connection');
        $runtime = config('database.connections.'.self::CONNECTION);
        $admin = config('database.connections.pgsql_rag');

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

        if (! is_array($admin) || ! $this->isSafeRuntimeLoginConfiguration($runtime, $admin)) {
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

    /** @param array<string, mixed> $runtime
     * @param  array<string, mixed>  $admin
     */
    private function isSafeRuntimeLoginConfiguration(array $runtime, array $admin): bool
    {
        if (
            ($runtime['driver'] ?? null) !== 'pgsql'
            || ($runtime['url'] ?? null) !== null
            || ! is_string($runtime['schema'] ?? null)
            || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $runtime['schema'])
            || ! is_string($runtime['host'] ?? null)
            || ! is_string($runtime['username'] ?? null)
            || (string) ($runtime['port'] ?? '') !== '5432'
            || ($runtime['database'] ?? null) !== ($admin['database'] ?? null)
            || ($runtime['database'] ?? null) !== 'postgres'
            || ! is_string($admin['host'] ?? null)
            || ! is_string($admin['username'] ?? null)
            || (string) ($admin['port'] ?? '') !== '5432'
        ) {
            return false;
        }

        $projectReference = $this->administrativeProjectReference($admin);
        if ($projectReference === null) {
            return false;
        }

        $runtimeHost = strtolower(trim($runtime['host']));
        $adminUsername = trim($admin['username']);

        if ($this->isSharedPoolerHost($runtimeHost)) {
            return $runtime['username'] === self::ROLE.'.'.$projectReference
                && $runtime['username'] !== $adminUsername;
        }

        $runtimeProjectReference = $this->directEndpointProjectReference($runtimeHost);

        return $runtimeProjectReference !== null
            && hash_equals($projectReference, $runtimeProjectReference)
            && $runtime['username'] === self::ROLE
            && $runtime['username'] !== $adminUsername;
    }

    /** @param array<string, mixed> $admin */
    private function administrativeProjectReference(array $admin): ?string
    {
        $adminHost = strtolower(trim((string) $admin['host']));
        $adminUsername = trim((string) $admin['username']);
        $usernameReference = null;
        if (preg_match('/\Apostgres\.('.self::PROJECT_REFERENCE_PATTERN.')\z/', $adminUsername, $matches)) {
            $usernameReference = $matches[1];
        }

        if ($this->isSharedPoolerHost($adminHost)) {
            return $usernameReference;
        }

        $hostReference = $this->directEndpointProjectReference($adminHost);
        if ($hostReference === null || ($usernameReference !== null && $usernameReference !== $hostReference)) {
            return null;
        }

        return $hostReference;
    }

    private function isSharedPoolerHost(string $host): bool
    {
        return preg_match('/\A[a-z0-9.-]+\.pooler\.supabase\.com\z/i', $host) === 1;
    }

    private function directEndpointProjectReference(string $host): ?string
    {
        return preg_match('/\Adb\.('.self::PROJECT_REFERENCE_PATTERN.')\.supabase\.co\z/i', $host, $matches)
            ? strtolower($matches[1])
            : null;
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
                       has_schema_privilege(current_user, 'extensions', 'USAGE') AS extensions_usage,
                       has_schema_privilege(current_user, 'extensions', 'CREATE') AS can_create_in_extensions,
                       COALESCE(has_type_privilege(current_user, to_regtype('extensions.vector'), 'USAGE'), false) AS vector_type_usage,
                       EXISTS (
                           SELECT 1
                           FROM pg_operator vector_operator
                           JOIN pg_namespace operator_schema ON operator_schema.oid = vector_operator.oprnamespace
                           WHERE operator_schema.nspname = 'extensions'
                             AND vector_operator.oprname = '<=>'
                             AND vector_operator.oprleft = to_regtype('extensions.vector')
                             AND vector_operator.oprright = to_regtype('extensions.vector')
                             AND has_function_privilege(current_user, vector_operator.oprcode, 'EXECUTE')
                       ) AS cosine_operator_execute,
                       (extract(epoch FROM current_setting('statement_timeout')::interval) * 1000)::integer AS statement_timeout_ms,
                       EXISTS (
                           SELECT 1 FROM pg_auth_members membership
                           WHERE membership.member = role.oid
                       ) AS has_role_memberships,
                       EXISTS (
                           SELECT 1
                           FROM pg_auth_members membership
                           JOIN pg_roles member_role ON member_role.oid = membership.member
                           WHERE membership.roleid = role.oid
                             AND NOT (
                                 member_role.rolname = 'postgres'
                                 AND membership.admin_option
                                 AND jsonb_exists(to_jsonb(membership), 'inherit_option')
                                 AND to_jsonb(membership)->>'inherit_option' = 'false'
                                 AND jsonb_exists(to_jsonb(membership), 'set_option')
                                 AND to_jsonb(membership)->>'set_option' = 'false'
                             )
                       ) AS has_untrusted_runtime_memberships
                FROM pg_roles role
                WHERE role.rolname = current_user
            SQL, [$schema, $schema]);

            if (! $role || $role->role_name !== self::ROLE) {
                throw new RagRuntimeAccessException('Wrong runtime role: the restricted connection must resolve to rag_runtime.');
            }

            $roleRequirements = [
                'LOGIN' => (bool) $role->can_login,
                'NOSUPERUSER' => ! (bool) $role->is_superuser,
                'NOCREATEDB' => ! (bool) $role->can_create_database,
                'NOCREATEROLE' => ! (bool) $role->can_create_roles,
                'NOINHERIT' => ! (bool) $role->inherits_roles,
                'NOREPLICATION' => ! (bool) $role->can_replicate,
                'NOBYPASSRLS' => ! (bool) $role->bypasses_rls,
                'no database CREATE privilege' => ! (bool) $role->can_create_in_database,
                'schema USAGE without CREATE' => (bool) $role->schema_usage && ! (bool) $role->can_create_in_schema,
                'extensions USAGE without CREATE' => (bool) $role->extensions_usage && ! (bool) $role->can_create_in_extensions,
                'extensions.vector USAGE' => (bool) $role->vector_type_usage,
                'cosine operator EXECUTE' => (bool) $role->cosine_operator_execute,
                'statement_timeout between 1 and 10000 ms' => (int) $role->statement_timeout_ms >= 1 && (int) $role->statement_timeout_ms <= 10000,
                'no roles granted to rag_runtime' => ! (bool) $role->has_role_memberships,
                'no untrusted roles are members of rag_runtime' => ! (bool) $role->has_untrusted_runtime_memberships,
            ];
            $failedRequirements = array_keys(array_filter($roleRequirements, static fn (bool $passes): bool => ! $passes));

            if ($failedRequirements !== []) {
                throw new RagRuntimeAccessException('Runtime role policy failed: '.implode('; ', $failedRequirements).'.');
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
                       has_table_privilege(current_user, relation.oid, 'TRUNCATE') AS can_truncate,
                       has_table_privilege(current_user, relation.oid, 'REFERENCES') AS can_reference,
                       has_any_column_privilege(current_user, relation.oid, 'REFERENCES') AS can_column_reference,
                       has_table_privilege(current_user, relation.oid, 'TRIGGER') AS can_trigger,
                       has_table_privilege(current_user, relation.oid, 'MAINTAIN') AS can_maintain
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
                if (
                    ! $relation->not_owner || ! $relation->rls_enabled || ! $relation->rls_applies
                    || $relation->table_select || $relation->can_insert || $relation->can_update
                    || $relation->can_delete || $relation->can_truncate || $relation->can_reference
                    || $relation->can_column_reference
                    || $relation->can_trigger || $relation->can_maintain
                ) {
                    throw new RagRuntimeAccessException('RAG runtime table permissions are not read-only and policy-protected.');
                }
            }

            $sequencePrivileges = $connection->selectOne(<<<'SQL'
                SELECT EXISTS (
                    SELECT 1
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
                      AND (
                          has_sequence_privilege(current_user, sequence.oid, 'USAGE')
                          OR has_sequence_privilege(current_user, sequence.oid, 'SELECT')
                          OR has_sequence_privilege(current_user, sequence.oid, 'UPDATE')
                      )
                ) AS has_sequence_privileges
            SQL, [$schema, $schema]);
            if ($sequencePrivileges->has_sequence_privileges) {
                throw new RagRuntimeAccessException('RAG runtime must not have sequence privileges.');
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
                SELECT tablename, policyname, permissive, cmd, qual, with_check,
                       roles = ARRAY['rag_runtime'::name] AS exact_runtime_role
                FROM pg_policies
                WHERE schemaname = ?
                  AND tablename IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
                ORDER BY tablename, policyname
            SQL, [$schema]);
            $expectedPolicies = [
                'rag_embedding_profiles:rag_runtime_active_profiles_select' => "status = 'active' and profile_key = 'gemini-embedding-2-text-v1-1536' and provider = 'gemini' and model = 'gemini-embedding-2' and model_version = 'stable' and dimensions = 1536 and distance_metric = 'cosine' and input_format_version = 'gemini-embedding-2-text-v1' and query_format_version = 'gemini-embedding-2-query-v1' and document_format_version = 'gemini-embedding-2-document-v1'",
                'public_knowledge_documents:rag_runtime_eligible_documents_select' => "is_eligible is true and index_status = 'indexed' and current_profile_key = 'gemini-embedding-2-text-v1-1536' and exists ( select 1 from chatbot.rag_embedding_profiles profile where profile.profile_key = public_knowledge_documents.current_profile_key and profile.profile_key = 'gemini-embedding-2-text-v1-1536' and profile.status = 'active' and profile.provider = 'gemini' and profile.model = 'gemini-embedding-2' and profile.model_version = 'stable' and profile.dimensions = 1536 and profile.distance_metric = 'cosine' and profile.input_format_version = 'gemini-embedding-2-text-v1' and profile.query_format_version = 'gemini-embedding-2-query-v1' and profile.document_format_version = 'gemini-embedding-2-document-v1' )",
                'public_knowledge_embeddings:rag_runtime_indexed_embeddings_select' => "status = 'indexed' and embedding is not null and profile_key = 'gemini-embedding-2-text-v1-1536' and dimensions = 1536 and exists ( select 1 from chatbot.rag_embedding_profiles profile where profile.profile_key = public_knowledge_embeddings.profile_key and profile.profile_key = 'gemini-embedding-2-text-v1-1536' and profile.status = 'active' and profile.provider = 'gemini' and profile.model = 'gemini-embedding-2' and profile.model_version = 'stable' and profile.dimensions = public_knowledge_embeddings.dimensions and profile.distance_metric = 'cosine' and profile.input_format_version = 'gemini-embedding-2-text-v1' and profile.query_format_version = 'gemini-embedding-2-query-v1' and profile.document_format_version = 'gemini-embedding-2-document-v1' ) and exists ( select 1 from chatbot.public_knowledge_documents document where document.document_key = public_knowledge_embeddings.document_key and document.is_eligible is true and document.index_status = 'indexed' and document.current_profile_key = public_knowledge_embeddings.profile_key and document.embedding_input_hash = public_knowledge_embeddings.embedding_input_hash )",
            ];
            $actualPolicies = [];

            foreach ($policies as $policy) {
                $key = $policy->tablename.':'.$policy->policyname;

                if (! array_key_exists($key, $expectedPolicies)) {
                    throw new RagRuntimeAccessException(
                        'Unexpected RLS policy: '.$key.'.'
                    );
                }

                if ($policy->permissive !== 'PERMISSIVE') {
                    throw new RagRuntimeAccessException(
                        'Unexpected RLS policy mode for '.$key.': expected PERMISSIVE.'
                    );
                }

                if ($policy->cmd !== 'SELECT') {
                    throw new RagRuntimeAccessException(
                        'Wrong RLS command for '.$key.': expected SELECT.'
                    );
                }

                if (! $policy->exact_runtime_role) {
                    throw new RagRuntimeAccessException(
                        'Wrong RLS role for '.$key.': expected only rag_runtime.'
                    );
                }

                if ($policy->with_check !== null) {
                    throw new RagRuntimeAccessException(
                        'Unexpected WITH CHECK expression for '.$key.'.'
                    );
                }

                if (! is_string($policy->qual)) {
                    throw new RagRuntimeAccessException(
                        'Missing USING expression for '.$key.'.'
                    );
                }

                if (
                    $this->canonicalPolicyExpression($policy->qual)
                    !== $this->canonicalPolicyExpression($expectedPolicies[$key])
                ) {
                    throw new RagRuntimeAccessException(
                        'USING expression differs from the approved definition for '.$key.'.'
                    );
                }

                $actualPolicies[] = $key;
            }
            $expectedPolicyNames = array_keys($expectedPolicies);
            sort($actualPolicies);
            sort($expectedPolicyNames);
            if ($actualPolicies !== $expectedPolicyNames) {
                $missingPolicies = array_values(array_diff($expectedPolicyNames, $actualPolicies));
                throw new RagRuntimeAccessException('Missing RLS policy: '.implode(', ', $missingPolicies).'.');
            }
        } catch (RagRuntimeAccessException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new RagRuntimeAccessException('RAG runtime security verification failed. Details are omitted.');
        }
    }

    /**
     * Normalize PostgreSQL's deparsed policy expressions
     * without weakening the policy validation.
     *
     * Preserves:
     * - String literal values and their case.
     * - Logical operators.
     * - Meaningful casts.
     * - Policy predicates.
     *
     * Normalizes only:
     * - Harmless text casts on approved columns and literals.
     * - Same-schema chatbot relation qualification.
     * - Redundant PostgreSQL parentheses.
     */
    private function canonicalPolicyExpression(string $expression): string
    {
        preg_match_all(
            "/'(?:''|[^'])*'|\"(?:\"\"|[^\"])*\"|[a-zA-Z_][a-zA-Z0-9_$]*|[0-9]+(?:\\.[0-9]+)?|(?:<=|>=|<>|!=|::|->>|->|=>|:=)|[^\\s]/",
            trim($expression),
            $matches,
        );

        $tokens = array_map(static function (string $token): string {
            if (
                $token[0] === "'"
                || $token[0] === '"'
                || preg_match('/\A[0-9]/', $token)
            ) {
                return $token;
            }

            return strtolower($token);
        }, $matches[0]);

        $normalizedTokens = [];
        $tokenCount = count($tokens);

        for ($index = 0; $index < $tokenCount; $index++) {
            $token = $tokens[$index];

            $previous = $normalizedTokens === []
                ? null
                : $normalizedTokens[array_key_last($normalizedTokens)];

            /*
             * 1. Normalize same-schema relation references.
             *
             * Expected:
             * FROM chatbot.rag_embedding_profiles profile
             *
             * PostgreSQL may return:
             * FROM rag_embedding_profiles profile
             *
             * Only the approved relation names are normalized.
             */
            if (
                $token === 'chatbot'
                && in_array($previous, ['from', 'join'], true)
                && ($tokens[$index + 1] ?? null) === '.'
                && in_array(
                    $tokens[$index + 2] ?? null,
                    self::POLICY_RELATIONS,
                    true,
                )
            ) {
                // Skip chatbot and its qualification dot.
                $index++;

                continue;
            }

            /*
             * 2. Normalize parenthesized text column casts.
             *
             * PostgreSQL may return:
             *
             * (status)::text
             * (profile.profile_key)::text
             * (public_knowledge_documents.current_profile_key)::text
             *
             * Remove only the harmless cast when the referenced
             * column belongs to the approved text-column allowlist.
             */
            if ($token === '(') {
                $closing = $this->matchingParenthesis($tokens, $index);

                if (
                    $closing !== null
                    && ($tokens[$closing + 1] ?? null) === '::'
                    && ($tokens[$closing + 2] ?? null) === 'text'
                ) {
                    $referenceTokens = array_slice(
                        $tokens,
                        $index + 1,
                        $closing - $index - 1,
                    );

                    if ($this->isPolicyTextColumnReference($referenceTokens)) {
                        array_push($normalizedTokens, ...$referenceTokens);

                        // Skip the closing parenthesis, cast operator and text type.
                        $index = $closing + 2;

                        continue;
                    }
                }
            }

            /*
             * 3. Normalize harmless casts on string literals,
             * numeric literals and explicitly approved text columns.
             */
            if ($token === '::' && $previous !== null) {
                $isLiteralOrNumber =
                    $previous[0] === "'"
                    || preg_match(
                        '/\A[0-9]+(?:\.[0-9]+)?\z/',
                        $previous,
                    ) === 1;

                $isApprovedTextColumn = in_array(
                    $previous,
                    self::POLICY_TEXT_COLUMNS,
                    true,
                );

                $type = $tokens[$index + 1] ?? null;

                if (
                    $type === 'text'
                    && ($isLiteralOrNumber || $isApprovedTextColumn)
                ) {
                    $index++;

                    continue;
                }

                // Preserve existing support for unbounded varchar casts
                // on literal and numeric values.
                if (
                    $isLiteralOrNumber
                    && $type === 'varchar'
                    && ($tokens[$index + 2] ?? null) !== '('
                ) {
                    $index++;

                    continue;
                }

                if (
                    $isLiteralOrNumber
                    && $type === 'character'
                    && ($tokens[$index + 2] ?? null) === 'varying'
                    && ($tokens[$index + 3] ?? null) !== '('
                ) {
                    $index += 2;

                    continue;
                }
            }

            $normalizedTokens[] = $token;
        }

        /*
         * 4. Preserve SQL precedence while removing redundant
         * PostgreSQL deparser grouping.
         */
        $normalizedTokens = $this->removeRedundantPolicyGrouping(
            $normalizedTokens,
        );

        return implode(' ', $normalizedTokens);
    }

    /**
     * Determine whether the tokens represent one approved text column.
     *
     * Accepted:
     *   status
     *   profile.profile_key
     *   public_knowledge_documents.current_profile_key
     *
     * Rejected:
     *   unknown_column
     *   arbitrary expressions
     *   multi-column expressions
     *
     * @param  array<int, string>  $tokens
     */
    private function isPolicyTextColumnReference(array $tokens): bool
    {
        if (count($tokens) === 1) {
            return in_array(
                $tokens[0],
                self::POLICY_TEXT_COLUMNS,
                true,
            );
        }

        if (
            count($tokens) !== 3
            || $tokens[1] !== '.'
        ) {
            return false;
        }

        $validQualifier = preg_match(
            '/\A[a-z_][a-z0-9_]*\z/',
            $tokens[0],
        ) === 1;

        return $validQualifier
            && in_array(
                $tokens[2],
                self::POLICY_TEXT_COLUMNS,
                true,
            );
    }

    /** @param array<int, string> $tokens
     * @return array<int, string>
     */
    private function removeRedundantPolicyGrouping(array $tokens): array
    {
        do {
            $changed = false;
            foreach ($tokens as $index => $token) {
                if ($token === '(') {
                    $closing = $this->matchingParenthesis($tokens, $index);
                    if ($closing !== null && $this->isRedundantPolicyGrouping($tokens, $index, $closing)) {
                        array_splice($tokens, $closing, 1);
                        array_splice($tokens, $index, 1);
                        $changed = true;
                        break;
                    }
                }
            }
        } while ($changed);

        while (($tokens[0] ?? null) === '(') {
            $closing = $this->matchingParenthesis($tokens, 0);
            if ($closing !== count($tokens) - 1) {
                break;
            }
            array_shift($tokens);
            array_pop($tokens);
        }

        return $tokens;
    }

    /** @param array<int, string> $tokens */
    private function isRedundantPolicyGrouping(array $tokens, int $opening, int $closing): bool
    {
        $previous = $tokens[$opening - 1] ?? null;
        if ($previous !== null && ! in_array($previous, ['and', 'or', 'not', 'where', 'having', '(', '=', '<>', '!=', '<', '>', '<=', '>='], true)) {
            return false;
        }

        $depth = 0;
        $containsTopLevelBoolean = false;
        for ($index = $opening + 1; $index < $closing; $index++) {
            if ($tokens[$index] === '(') {
                $depth++;
            } elseif ($tokens[$index] === ')') {
                $depth--;
            } elseif ($depth === 0 && in_array($tokens[$index], ['and', 'or'], true)) {
                $containsTopLevelBoolean = true;
                break;
            }
        }

        if (
            $containsTopLevelBoolean && in_array($previous, ['where', 'having'], true)
            && in_array($tokens[$closing + 1] ?? null, [null, ')'], true)
        ) {
            return true;
        }

        return ! $containsTopLevelBoolean;
    }

    /** @param array<int, string> $tokens */
    private function matchingParenthesis(array $tokens, int $opening): ?int
    {
        $depth = 0;
        for ($index = $opening; $index < count($tokens); $index++) {
            if ($tokens[$index] === '(') {
                $depth++;
            } elseif ($tokens[$index] === ')' && --$depth === 0) {
                return $index;
            }
        }

        return null;
    }
}
