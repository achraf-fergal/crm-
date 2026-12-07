<?php

namespace Tests\Feature\Chatbot;

use App\Services\Chatbot\Rag\RagRuntimeAccessException;
use App\Services\Chatbot\Rag\RagRuntimeConnectionGuard;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Mockery;
use PDO;
use Tests\TestCase;

class RagRuntimeAccessTest extends TestCase
{
    public function test_sqlite_and_administrative_connection_remain_separate_from_runtime(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('pgsql', config('database.connections.pgsql_rag.driver'));
        $this->assertSame('pgsql', config('database.connections.pgsql_rag_runtime.driver'));
        $this->assertNotSame('pgsql_rag', config('chatbot-rag.runtime_connection'));
        $this->assertSame('pgsql_rag_runtime', config('chatbot-rag.runtime_connection'));
        $this->assertSame('pgsql_rag', config('chatbot-rag.connection'));
    }

    public function test_missing_runtime_credentials_fail_without_opening_admin_connection(): void
    {
        $this->setRuntimeConfiguration(host: '', database: '', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: '');
        DB::shouldReceive('connection')->never();

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('Missing runtime credentials must fail closed.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringContainsString('RAG_RUNTIME_DB_HOST', $exception->getMessage());
            $this->assertStringContainsString('RAG_RUNTIME_DB_PASSWORD', $exception->getMessage());
            $this->assertStringNotContainsString('secret', strtolower($exception->getMessage()));
        }
    }

    public function test_admin_username_is_never_accepted_for_runtime(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'postgres.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        DB::shouldReceive('connection')->never();

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_runtime_connection_accepts_only_expected_select_columns_and_read_only_rls_role(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection();

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_runtime_role_membership_in_an_administrative_role_is_rejected(): void
    {
        $this->assertRoleMembershipRejected('runtime_is_member');
    }

    public function test_granting_runtime_role_to_postgres_admin_does_not_grant_roles_to_runtime(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection(
            hasRoleMemberships: false,
            simulatedMembershipRow: [
                'member' => 'postgres',
                'granted_role' => 'rag_runtime',
                'admin_option' => true,
                'inherit_option' => false,
                'set_option' => false,
            ],
        );

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_runtime_granted_to_an_untrusted_login_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection(
            hasUntrustedRuntimeMemberships: true,
            simulatedMembershipRow: [
                'member' => 'other_login',
                'granted_role' => 'rag_runtime',
                'admin_option' => false,
                'inherit_option' => false,
                'set_option' => true,
            ],
        );

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('An untrusted login must not be able to assume rag_runtime.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringContainsString('no untrusted roles are members of rag_runtime', $exception->getMessage());
        }
    }

    public function test_postgres_membership_with_set_option_enabled_is_rejected(): void
    {
        $this->assertPostgresRuntimeMembershipRejected(setOption: true);
    }

    public function test_postgres_membership_with_inherit_option_enabled_is_rejected(): void
    {
        $this->assertPostgresRuntimeMembershipRejected(inheritOption: true);
    }

    public function test_runtime_without_roles_granted_to_it_is_accepted(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection();

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_runtime_sequence_usage_privilege_is_rejected(): void
    {
        $this->assertSequencePrivilegeRejected(usage: true);
    }

    public function test_runtime_sequence_select_privilege_is_rejected(): void
    {
        $this->assertSequencePrivilegeRejected(select: true);
    }

    public function test_runtime_sequence_update_privilege_is_rejected(): void
    {
        $this->assertSequencePrivilegeRejected(update: true);
    }

    public function test_postgresql_style_policy_rendering_with_text_casts_is_accepted(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection($this->postgresRenderedPolicies());

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_unbounded_varchar_casts_are_accepted(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $policies = $this->validPolicies();
        $policies[0]->qual = str_replace("'active'", "'active'::varchar", $policies[0]->qual);
        $connection = $this->validRuntimeConnection($policies);

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_unbounded_character_varying_casts_are_accepted(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $policies = $this->validPolicies();
        $policies[0]->qual = str_replace("'active'", "'active'::character varying", $policies[0]->qual);
        $connection = $this->validRuntimeConnection($policies);

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_varchar_length_cast_is_not_normalized_to_unbounded_varchar(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->qual = str_replace("'active'", "'active'::varchar(5)", $policies[0]->qual);

        $this->assertPoliciesRejected($policies);
    }

    public function test_character_varying_length_cast_is_not_normalized_to_unbounded_type(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->qual = str_replace("'active'", "'active'::character varying(5)", $policies[0]->qual);

        $this->assertPoliciesRejected($policies);
    }

    public function test_wrong_pooler_project_reference_is_rejected_without_connecting(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ywdzdohnzksrcznlrvmb', password: 'test-secret');
        DB::shouldReceive('connection')->never();

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_direct_endpoint_for_another_project_is_rejected_without_connecting(): void
    {
        $this->setRuntimeConfiguration(host: 'db.ywdzdohnzksrcznlrvmb.supabase.co', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
        DB::shouldReceive('connection')->never();

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_bare_runtime_username_is_rejected_on_shared_pooler(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
        DB::shouldReceive('connection')->never();

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_url_based_runtime_configuration_is_rejected_without_connecting(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        config(['database.connections.pgsql_rag_runtime.url' => 'postgresql://runtime.example.test']);
        DB::shouldReceive('connection')->never();

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_bare_runtime_username_is_accepted_for_matching_direct_endpoint(): void
    {
        $this->setRuntimeConfiguration(host: 'db.ahfhbjybwqtrzbxfowby.supabase.co', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
        $connection = $this->validRuntimeConnection();

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_login_that_resolves_to_a_different_database_role_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) ['role_name' => 'postgres']);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('The runtime login must resolve to rag_runtime.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringContainsString('Wrong runtime role', $exception->getMessage());
        }
    }

    public function test_policy_with_unrestricted_using_expression_is_rejected(): void
    {
        $policies = $this->validPolicies();
        $policies[1]->qual = 'true';

        $this->assertPoliciesRejected($policies);
    }

    public function test_wrong_policy_command_has_a_specific_failure_reason(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->cmd = 'ALL';

        $this->assertPoliciesRejected($policies, 'Wrong RLS command');
    }

    public function test_wrong_policy_role_has_a_specific_failure_reason(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->exact_runtime_role = false;

        $this->assertPoliciesRejected($policies, 'Wrong RLS role');
    }

    public function test_unexpected_with_check_has_a_specific_failure_reason(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->with_check = 'true';

        $this->assertPoliciesRejected($policies, 'Unexpected WITH CHECK');
    }

    public function test_missing_using_expression_has_a_specific_failure_reason(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->qual = null;

        $this->assertPoliciesRejected($policies, 'Missing USING expression');
    }

    public function test_changed_using_expression_has_a_specific_failure_reason(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->qual = 'true';

        $this->assertPoliciesRejected($policies, 'USING expression differs');
    }

    public function test_policy_with_broader_or_expression_is_rejected(): void
    {
        $policies = $this->validPolicies();
        $policies[1]->qual = "is_eligible IS TRUE OR index_status = 'indexed'";

        $this->assertPoliciesRejected($policies, 'USING expression differs');
    }

    public function test_policy_parentheses_are_preserved_when_comparing_precedence(): void
    {
        $policies = $this->validPolicies();
        $policies[1]->qual = str_replace(['(', ')'], '', $policies[1]->qual);

        $this->assertPoliciesRejected($policies, 'USING expression differs');
    }

    public function test_policy_string_literals_are_case_sensitive(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->qual = str_replace('gemini-embedding-2-text-v1-1536', 'GEMINI-EMBEDDING-2-TEXT-V1-1536', $policies[0]->qual);

        $this->assertPoliciesRejected($policies, 'USING expression differs');
    }

    public function test_unexpected_public_policy_is_rejected(): void
    {
        $policies = $this->validPolicies();
        $policies[] = (object) [
            'tablename' => 'public_knowledge_documents', 'policyname' => 'public_documents',
            'permissive' => 'PERMISSIVE', 'cmd' => 'SELECT', 'qual' => 'true', 'with_check' => null,
            'exact_runtime_role' => false,
        ];

        $this->assertPoliciesRejected($policies, 'Unexpected RLS policy');
    }

    public function test_missing_runtime_policy_is_rejected(): void
    {
        $policies = $this->validPolicies();
        array_pop($policies);

        $this->assertPoliciesRejected($policies, 'Missing RLS policy');
    }

    public function test_restrictive_or_write_check_policy_definition_is_rejected(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->permissive = 'RESTRICTIVE';
        $policies[0]->with_check = 'true';

        $this->assertPoliciesRejected($policies);
    }

    public function test_profile_policy_requires_model_and_all_format_versions(): void
    {
        $policies = $this->validPolicies();
        $policies[0]->qual = str_replace(" AND model_version = 'stable'", '', $policies[0]->qual);

        $this->assertPoliciesRejected($policies);
    }

    public function test_document_policy_requires_full_profile_identity_in_exists_check(): void
    {
        $policies = $this->validPolicies();
        $policies[1]->qual = str_replace(" AND profile.document_format_version = 'gemini-embedding-2-document-v1'", '', $policies[1]->qual);

        $this->assertPoliciesRejected($policies);
    }

    public function test_embedding_policy_requires_full_profile_identity_in_exists_check(): void
    {
        $policies = $this->validPolicies();
        $policies[2]->qual = str_replace(" AND profile.input_format_version = 'gemini-embedding-2-text-v1'", '', $policies[2]->qual);

        $this->assertPoliciesRejected($policies);
    }

    public function test_bypassrls_runtime_role_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime',
            'can_login' => true,
            'is_superuser' => false,
            'can_create_database' => false,
            'can_create_roles' => false,
            'inherits_roles' => false,
            'can_replicate' => false,
            'bypasses_rls' => true,
            'can_create_in_database' => false,
            'schema_usage' => true,
            'can_create_in_schema' => false,
            'extensions_usage' => true,
            'can_create_in_extensions' => false,
            'vector_type_usage' => true,
            'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000,
            'has_role_memberships' => false,
            'has_untrusted_runtime_memberships' => false,
        ]);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_runtime_without_pgvector_schema_usage_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime', 'can_login' => true, 'is_superuser' => false,
            'can_create_database' => false, 'can_create_roles' => false, 'inherits_roles' => false,
            'can_replicate' => false, 'bypasses_rls' => false, 'can_create_in_database' => false,
            'schema_usage' => true, 'can_create_in_schema' => false,
            'extensions_usage' => false, 'can_create_in_extensions' => false,
            'vector_type_usage' => true, 'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000,
            'has_role_memberships' => false,
            'has_untrusted_runtime_memberships' => false,
        ]);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_runtime_create_privilege_on_extensions_schema_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime', 'can_login' => true, 'is_superuser' => false,
            'can_create_database' => false, 'can_create_roles' => false, 'inherits_roles' => false,
            'can_replicate' => false, 'bypasses_rls' => false, 'can_create_in_database' => false,
            'schema_usage' => true, 'can_create_in_schema' => false,
            'extensions_usage' => true, 'can_create_in_extensions' => true,
            'vector_type_usage' => true, 'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000, 'has_role_memberships' => false, 'has_untrusted_runtime_memberships' => false,
        ]);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_runtime_without_pgvector_type_usage_is_rejected_with_a_specific_reason(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection(vectorTypeUsage: false);

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('Runtime without pgvector type USAGE must be rejected.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringContainsString('extensions.vector USAGE', $exception->getMessage());
        }
    }

    public function test_runtime_without_cosine_operator_execute_is_rejected_with_a_specific_reason(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection(cosineOperatorExecute: false);

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('Runtime without cosine operator EXECUTE must be rejected.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringContainsString('cosine operator EXECUTE', $exception->getMessage());
        }
    }

    public function test_provisioning_and_preflight_check_extensions_create_privilege(): void
    {
        $provisioning = file_get_contents(base_path('database/rag-runtime/pgsql_rag_runtime_provisioning.sql'));
        $preflight = file_get_contents(app_path('Console/Commands/ChatbotRagPreflight.php'));

        $this->assertIsString($provisioning);
        $this->assertMatchesRegularExpression("/IF NOT EXISTS \\(\\s*SELECT 1\\s*FROM pg_namespace\\s*WHERE nspname = 'extensions'\\s*\\)/", $provisioning);
        $this->assertMatchesRegularExpression("/IF has_schema_privilege\\(\\s*'rag_runtime',\\s*'extensions',\\s*'CREATE'\\s*\\)/", $provisioning);
        $this->assertIsString($preflight);
        $this->assertStringContainsString("has_schema_privilege('rag_runtime', 'extensions', 'CREATE') AS extensions_create", $preflight);
        $this->assertStringContainsString('$role->extensions_create ? \'yes\' : \'no\'', $preflight);
    }

    public function test_preflight_reports_both_membership_directions_and_role_options(): void
    {
        $preflight = file_get_contents(app_path('Console/Commands/ChatbotRagPreflight.php'));

        $this->assertIsString($preflight);
        $this->assertStringContainsString('current_database() AS database_name', $preflight);
        $this->assertStringContainsString("WHERE member_role.rolname = 'rag_runtime'", $preflight);
        $this->assertStringContainsString("OR granted_role.rolname = 'rag_runtime'", $preflight);
        $this->assertStringContainsString("jsonb_exists(to_jsonb(membership), 'inherit_option')", $preflight);
        $this->assertStringContainsString("jsonb_exists(to_jsonb(membership), 'set_option')", $preflight);
        $this->assertStringContainsString('membership.admin_option', $preflight);
    }

    public function test_runtime_role_with_any_write_privilege_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime',
            'can_login' => true,
            'is_superuser' => false,
            'can_create_database' => false,
            'can_create_roles' => false,
            'inherits_roles' => false,
            'can_replicate' => false,
            'bypasses_rls' => false,
            'can_create_in_database' => false,
            'schema_usage' => true,
            'can_create_in_schema' => false,
            'extensions_usage' => true,
            'can_create_in_extensions' => false,
            'vector_type_usage' => true,
            'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000,
            'has_role_memberships' => false,
            'has_untrusted_runtime_memberships' => false,
        ]);
        $connection->shouldReceive('select')->once()->andReturn([
            $this->relation('rag_embedding_profiles', canUpdate: true),
            $this->relation('public_knowledge_documents'),
            $this->relation('public_knowledge_embeddings'),
        ]);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_references_trigger_and_maintain_privileges_are_rejected(): void
    {
        foreach ([
            ['can_reference' => true],
            ['can_column_reference' => true],
            ['can_trigger' => true],
            ['can_maintain' => true],
        ] as $unexpectedPrivilege) {
            $this->assertRuntimeTablePrivilegesRejected([
                $this->relation('rag_embedding_profiles', privileges: $unexpectedPrivilege),
                $this->relation('public_knowledge_documents'),
                $this->relation('public_knowledge_embeddings'),
            ]);
        }
    }

    public function test_runtime_connection_failure_is_sanitized(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andThrow(new \RuntimeException('SECRET_RUNTIME_CONNECTION_DETAILS'));
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('A failed runtime connection must be rejected.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringNotContainsString('SECRET_RUNTIME_CONNECTION_DETAILS', $exception->getMessage());
            $this->assertStringContainsString('Details are omitted', $exception->getMessage());
        }
    }

    public function test_runtime_role_cannot_read_document_content(): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime',
            'can_login' => true,
            'is_superuser' => false,
            'can_create_database' => false,
            'can_create_roles' => false,
            'inherits_roles' => false,
            'can_replicate' => false,
            'bypasses_rls' => false,
            'can_create_in_database' => false,
            'schema_usage' => true,
            'can_create_in_schema' => false,
            'extensions_usage' => true,
            'can_create_in_extensions' => false,
            'vector_type_usage' => true,
            'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000,
            'has_role_memberships' => false,
            'has_untrusted_runtime_memberships' => false,
        ]);
        $columns = $this->selectableColumns();
        $columns[] = (object) ['table_name' => 'public_knowledge_documents', 'column_name' => 'content'];
        $connection->shouldReceive('select')->once()->andReturn([
            $this->relation('rag_embedding_profiles'),
            $this->relation('public_knowledge_documents'),
            $this->relation('public_knowledge_embeddings'),
        ]);
        $connection->shouldReceive('selectOne')->once()->andReturn((object) ['has_sequence_privileges' => false]);
        $connection->shouldReceive('select')->once()->andReturn($columns);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    private function validRuntimeConnection(
        ?array $policies = null,
        bool $hasSequencePrivileges = false,
        bool $hasRoleMemberships = false,
        ?array $simulatedMembershipRow = null,
        bool $hasUntrustedRuntimeMemberships = false,
        bool $vectorTypeUsage = true,
        bool $cosineOperatorExecute = true,
    ): Connection {
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->zeroOrMoreTimes()->andReturnUsing(function (string $sql) use ($hasRoleMemberships, $hasSequencePrivileges, $simulatedMembershipRow, $hasUntrustedRuntimeMemberships, $vectorTypeUsage, $cosineOperatorExecute): object {
            if (str_contains($sql, 'has_role_memberships')) {
                $this->assertStringContainsString('membership.member = role.oid', $sql);
                $this->assertStringContainsString('membership.roleid = role.oid', $sql);
                $this->assertStringContainsString("to_jsonb(membership)->>'inherit_option' = 'false'", $sql);
                $this->assertStringContainsString("to_jsonb(membership)->>'set_option' = 'false'", $sql);
                if ($simulatedMembershipRow !== null) {
                    $this->assertTrue(
                        $simulatedMembershipRow['member'] === 'rag_runtime'
                        || $simulatedMembershipRow['granted_role'] === 'rag_runtime',
                    );
                }

                return (object) [
                    'role_name' => 'rag_runtime', 'can_login' => true, 'is_superuser' => false,
                    'can_create_database' => false, 'can_create_roles' => false, 'inherits_roles' => false,
                    'can_replicate' => false, 'bypasses_rls' => false, 'can_create_in_database' => false,
                    'schema_usage' => true, 'can_create_in_schema' => false,
                    'extensions_usage' => true, 'can_create_in_extensions' => false,
                    'vector_type_usage' => $vectorTypeUsage,
                    'cosine_operator_execute' => $cosineOperatorExecute,
                    'statement_timeout_ms' => 10000,
                    'has_role_memberships' => $hasRoleMemberships,
                    'has_untrusted_runtime_memberships' => $hasUntrustedRuntimeMemberships,
                ];
            }

            $this->assertStringContainsString("'USAGE'", $sql);
            $this->assertStringContainsString("'SELECT'", $sql);
            $this->assertStringContainsString("'UPDATE'", $sql);

            return (object) ['has_sequence_privileges' => $hasSequencePrivileges];
        });
        $connection->shouldReceive('select')->zeroOrMoreTimes()->andReturn(
            [
                $this->relation('rag_embedding_profiles'), $this->relation('public_knowledge_documents'),
                $this->relation('public_knowledge_embeddings'),
            ],
            $this->selectableColumns(),
            $policies ?? $this->validPolicies(),
        );
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        return $connection;
    }

    private function setRuntimeConfiguration(string $host, string $database, string $username, string $password): void
    {
        config([
            'database.connections.pgsql_rag.host' => 'aws-1-eu-central-1.pooler.supabase.com',
            'database.connections.pgsql_rag.port' => '5432',
            'database.connections.pgsql_rag.database' => 'postgres',
            'database.connections.pgsql_rag.username' => 'postgres.ahfhbjybwqtrzbxfowby',
            'database.connections.pgsql_rag_runtime.driver' => 'pgsql',
            'database.connections.pgsql_rag_runtime.host' => $host,
            'database.connections.pgsql_rag_runtime.port' => '5432',
            'database.connections.pgsql_rag_runtime.database' => $database,
            'database.connections.pgsql_rag_runtime.username' => $username,
            'database.connections.pgsql_rag_runtime.password' => $password,
            'database.connections.pgsql_rag_runtime.url' => null,
            'database.connections.pgsql_rag_runtime.schema' => 'chatbot',
            'chatbot-rag.runtime_connection' => 'pgsql_rag_runtime',
        ]);
    }

    /** @return array<int, object> */
    private function validPolicies(): array
    {
        return [
            $this->policy('rag_embedding_profiles', 'rag_runtime_active_profiles_select', "status = 'active' AND profile_key = 'gemini-embedding-2-text-v1-1536' AND provider = 'gemini' AND model = 'gemini-embedding-2' AND model_version = 'stable' AND dimensions = 1536 AND distance_metric = 'cosine' AND input_format_version = 'gemini-embedding-2-text-v1' AND query_format_version = 'gemini-embedding-2-query-v1' AND document_format_version = 'gemini-embedding-2-document-v1'"),
            $this->policy('public_knowledge_documents', 'rag_runtime_eligible_documents_select', "is_eligible IS TRUE AND index_status = 'indexed' AND current_profile_key = 'gemini-embedding-2-text-v1-1536' AND EXISTS ( SELECT 1 FROM chatbot.rag_embedding_profiles profile WHERE profile.profile_key = public_knowledge_documents.current_profile_key AND profile.profile_key = 'gemini-embedding-2-text-v1-1536' AND profile.status = 'active' AND profile.provider = 'gemini' AND profile.model = 'gemini-embedding-2' AND profile.model_version = 'stable' AND profile.dimensions = 1536 AND profile.distance_metric = 'cosine' AND profile.input_format_version = 'gemini-embedding-2-text-v1' AND profile.query_format_version = 'gemini-embedding-2-query-v1' AND profile.document_format_version = 'gemini-embedding-2-document-v1' )"),
            $this->policy('public_knowledge_embeddings', 'rag_runtime_indexed_embeddings_select', "status = 'indexed' AND embedding IS NOT NULL AND profile_key = 'gemini-embedding-2-text-v1-1536' AND dimensions = 1536 AND EXISTS ( SELECT 1 FROM chatbot.rag_embedding_profiles profile WHERE profile.profile_key = public_knowledge_embeddings.profile_key AND profile.profile_key = 'gemini-embedding-2-text-v1-1536' AND profile.status = 'active' AND profile.provider = 'gemini' AND profile.model = 'gemini-embedding-2' AND profile.model_version = 'stable' AND profile.dimensions = public_knowledge_embeddings.dimensions AND profile.distance_metric = 'cosine' AND profile.input_format_version = 'gemini-embedding-2-text-v1' AND profile.query_format_version = 'gemini-embedding-2-query-v1' AND profile.document_format_version = 'gemini-embedding-2-document-v1' ) AND EXISTS ( SELECT 1 FROM chatbot.public_knowledge_documents document WHERE document.document_key = public_knowledge_embeddings.document_key AND document.is_eligible IS TRUE AND document.index_status = 'indexed' AND document.current_profile_key = public_knowledge_embeddings.profile_key AND document.embedding_input_hash = public_knowledge_embeddings.embedding_input_hash )"),
        ];
    }

    private function policy(string $table, string $name, string $qual): object
    {
        return (object) [
            'tablename' => $table,
            'policyname' => $name,
            'permissive' => 'PERMISSIVE',
            'cmd' => 'SELECT',
            'qual' => $qual,
            'with_check' => null,
            'exact_runtime_role' => true,
        ];
    }

    /** @return array<int, object> */
    private function postgresRenderedPolicies(): array
    {
        $policies = $this->validPolicies();

        $textColumns = [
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

        foreach ($policies as $policy) {
            /*
             * Simulate PostgreSQL's column-side text casts.
             *
             * Examples:
             * (status)::text
             * (profile.profile_key)::text
             * (document.document_key)::text
             */
            foreach ($textColumns as $column) {
                $pattern = '/(?<![a-z0-9_])'
                    .'((?:[a-z_][a-z0-9_]*\.)?'
                    .preg_quote($column, '/')
                    .')(?=\s*=)/i';

                $policy->qual = preg_replace(
                    $pattern,
                    '($1)::text',
                    $policy->qual,
                ) ?? $policy->qual;
            }

            /*
             * Simulate PostgreSQL's literal text casts.
             */
            $policy->qual = preg_replace(
                "/'((?:''|[^'])*)'/",
                "'$1'::text",
                $policy->qual,
            ) ?? $policy->qual;

            /*
             * Simulate same-schema relation dequalification.
             *
             * FROM chatbot.rag_embedding_profiles
             * becomes:
             * FROM rag_embedding_profiles
             */
            $policy->qual = preg_replace(
                '/\b(FROM|JOIN)\s+chatbot\./i',
                '$1 ',
                $policy->qual,
            ) ?? $policy->qual;

            /*
             * PostgreSQL may wrap the complete expression.
             */
            $policy->qual = '('.$policy->qual.')';
        }

        return $policies;
    }

    /** @param array<int, object> $policies */
    private function assertPoliciesRejected(array $policies, ?string $message = null): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime', 'can_login' => true, 'is_superuser' => false,
            'can_create_database' => false, 'can_create_roles' => false, 'inherits_roles' => false,
            'can_replicate' => false, 'bypasses_rls' => false, 'can_create_in_database' => false,
            'schema_usage' => true, 'can_create_in_schema' => false,
            'extensions_usage' => true, 'can_create_in_extensions' => false,
            'vector_type_usage' => true, 'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000, 'has_role_memberships' => false, 'has_untrusted_runtime_memberships' => false,
        ]);
        $connection->shouldReceive('select')->once()->andReturn([
            $this->relation('rag_embedding_profiles'), $this->relation('public_knowledge_documents'),
            $this->relation('public_knowledge_embeddings'),
        ]);
        $connection->shouldReceive('selectOne')->zeroOrMoreTimes()->andReturn((object) ['has_sequence_privileges' => false]);
        $connection->shouldReceive('select')->once()->andReturn($this->selectableColumns());
        $connection->shouldReceive('select')->once()->andReturn($policies);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('The invalid RLS policy configuration must be rejected.');
        } catch (RagRuntimeAccessException $exception) {
            if ($message !== null) {
                $this->assertStringContainsString($message, $exception->getMessage());
            }
        }
    }

    private function assertRoleMembershipRejected(string $direction): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $simulatedMembershipRow = match ($direction) {
            'runtime_is_member' => ['member' => 'rag_runtime', 'granted_role' => 'admin_role'],
        };
        $hasRoleMemberships = $simulatedMembershipRow['member'] === 'rag_runtime';
        $connection = $this->validRuntimeConnection(
            hasRoleMemberships: $hasRoleMemberships,
            simulatedMembershipRow: $simulatedMembershipRow,
        );

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('A runtime role with inherited role memberships must be rejected.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringContainsString('no roles granted to rag_runtime', $exception->getMessage());
        }
    }

    private function assertPostgresRuntimeMembershipRejected(bool $inheritOption = false, bool $setOption = false): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = $this->validRuntimeConnection(
            hasUntrustedRuntimeMemberships: true,
            simulatedMembershipRow: [
                'member' => 'postgres',
                'granted_role' => 'rag_runtime',
                'admin_option' => true,
                'inherit_option' => $inheritOption,
                'set_option' => $setOption,
            ],
        );

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('The trusted administrator membership must keep INHERIT and SET disabled.');
        } catch (RagRuntimeAccessException $exception) {
            $this->assertStringContainsString('no untrusted roles are members of rag_runtime', $exception->getMessage());
        }
    }

    private function assertSequencePrivilegeRejected(bool $usage = false, bool $select = false, bool $update = false): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime', 'can_login' => true, 'is_superuser' => false,
            'can_create_database' => false, 'can_create_roles' => false, 'inherits_roles' => false,
            'can_replicate' => false, 'bypasses_rls' => false, 'can_create_in_database' => false,
            'schema_usage' => true, 'can_create_in_schema' => false,
            'extensions_usage' => true, 'can_create_in_extensions' => false,
            'vector_type_usage' => true, 'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000, 'has_role_memberships' => false, 'has_untrusted_runtime_memberships' => false,
        ]);
        $connection->shouldReceive('select')->once()->andReturn([
            $this->relation('rag_embedding_profiles'), $this->relation('public_knowledge_documents'),
            $this->relation('public_knowledge_embeddings'),
        ]);
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'has_sequence_privileges' => $usage || $select || $update,
        ]);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    private function relation(string $table, bool $canUpdate = false, array $privileges = []): object
    {
        return (object) [
            'table_name' => $table,
            'not_owner' => true,
            'rls_enabled' => true,
            'rls_applies' => true,
            'table_select' => false,
            'can_insert' => false,
            'can_update' => $canUpdate,
            'can_delete' => false,
            'can_truncate' => false,
            'can_reference' => false,
            'can_column_reference' => false,
            'can_trigger' => false,
            'can_maintain' => false,
            ...$privileges,
        ];
    }

    /** @param array<int, object> $relations */
    private function assertRuntimeTablePrivilegesRejected(array $relations): void
    {
        $this->setRuntimeConfiguration(host: 'aws-1-eu-central-1.pooler.supabase.com', database: 'postgres', username: 'rag_runtime.ahfhbjybwqtrzbxfowby', password: 'test-secret');
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->once()->andReturn(new PDO('sqlite::memory:'));
        $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
        $connection->shouldReceive('selectOne')->once()->andReturn((object) [
            'role_name' => 'rag_runtime', 'can_login' => true, 'is_superuser' => false,
            'can_create_database' => false, 'can_create_roles' => false, 'inherits_roles' => false,
            'can_replicate' => false, 'bypasses_rls' => false, 'can_create_in_database' => false,
            'schema_usage' => true, 'can_create_in_schema' => false,
            'extensions_usage' => true, 'can_create_in_extensions' => false,
            'vector_type_usage' => true, 'cosine_operator_execute' => true,
            'statement_timeout_ms' => 10000, 'has_role_memberships' => false, 'has_untrusted_runtime_memberships' => false,
        ]);
        $connection->shouldReceive('select')->once()->andReturn($relations);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        try {
            app(RagRuntimeConnectionGuard::class)->connection();
            $this->fail('Unexpected non-read table privileges must be rejected.');
        } catch (RagRuntimeAccessException) {
            $this->assertTrue(true);
        }
    }

    /** @return array<int, object> */
    private function selectableColumns(): array
    {
        $columns = [
            'rag_embedding_profiles' => ['profile_key', 'provider', 'model', 'model_version', 'dimensions', 'distance_metric', 'input_format_version', 'query_format_version', 'document_format_version', 'status'],
            'public_knowledge_documents' => ['document_key', 'document_type', 'source_type', 'source_id', 'current_profile_key', 'is_eligible', 'index_status', 'embedding_input_hash', 'content_hash'],
            'public_knowledge_embeddings' => ['document_key', 'profile_key', 'dimensions', 'embedding', 'embedding_input_hash', 'status'],
        ];
        $result = [];
        foreach ($columns as $table => $tableColumns) {
            foreach ($tableColumns as $column) {
                $result[] = (object) ['table_name' => $table, 'column_name' => $column];
            }
        }

        return $result;
    }
}
