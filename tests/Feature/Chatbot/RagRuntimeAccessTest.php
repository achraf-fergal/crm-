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
        $this->setRuntimeConfiguration(host: '', database: '', username: 'rag_runtime', password: '');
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
        $this->setRuntimeConfiguration(host: 'runtime.example.test', database: 'postgres', username: 'postgres', password: 'test-secret');
        config(['database.connections.pgsql_rag.username' => 'postgres']);
        DB::shouldReceive('connection')->never();

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_runtime_connection_accepts_only_expected_select_columns_and_read_only_rls_role(): void
    {
        $this->setRuntimeConfiguration(host: 'runtime.example.test', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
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
            'has_role_memberships' => false,
        ]);
        $connection->shouldReceive('select')->once()->andReturn([
            $this->relation('rag_embedding_profiles'),
            $this->relation('public_knowledge_documents'),
            $this->relation('public_knowledge_embeddings'),
        ]);
        $connection->shouldReceive('select')->once()->andReturn($this->selectableColumns());
        $connection->shouldReceive('select')->once()->andReturn([
            (object) ['tablename' => 'rag_embedding_profiles', 'policyname' => 'rag_runtime_active_profiles_select', 'cmd' => 'SELECT', 'applies_to_runtime' => true, 'applies_to_public' => false],
            (object) ['tablename' => 'public_knowledge_documents', 'policyname' => 'rag_runtime_eligible_documents_select', 'cmd' => 'SELECT', 'applies_to_runtime' => true, 'applies_to_public' => false],
            (object) ['tablename' => 'public_knowledge_embeddings', 'policyname' => 'rag_runtime_indexed_embeddings_select', 'cmd' => 'SELECT', 'applies_to_runtime' => true, 'applies_to_public' => false],
        ]);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->assertSame($connection, app(RagRuntimeConnectionGuard::class)->connection());
    }

    public function test_bypassrls_runtime_role_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'runtime.example.test', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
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
            'has_role_memberships' => false,
        ]);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    public function test_runtime_role_with_any_write_privilege_is_rejected(): void
    {
        $this->setRuntimeConfiguration(host: 'runtime.example.test', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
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
            'has_role_memberships' => false,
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

    public function test_runtime_connection_failure_is_sanitized(): void
    {
        $this->setRuntimeConfiguration(host: 'runtime.example.test', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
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
        $this->setRuntimeConfiguration(host: 'runtime.example.test', database: 'postgres', username: 'rag_runtime', password: 'test-secret');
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
            'has_role_memberships' => false,
        ]);
        $columns = $this->selectableColumns();
        $columns[] = (object) ['table_name' => 'public_knowledge_documents', 'column_name' => 'content'];
        $connection->shouldReceive('select')->once()->andReturn([
            $this->relation('rag_embedding_profiles'),
            $this->relation('public_knowledge_documents'),
            $this->relation('public_knowledge_embeddings'),
        ]);
        $connection->shouldReceive('select')->once()->andReturn($columns);
        DB::shouldReceive('connection')->once()->with('pgsql_rag_runtime')->andReturn($connection);

        $this->expectException(RagRuntimeAccessException::class);
        app(RagRuntimeConnectionGuard::class)->connection();
    }

    private function setRuntimeConfiguration(string $host, string $database, string $username, string $password): void
    {
        config([
            'database.connections.pgsql_rag_runtime.driver' => 'pgsql',
            'database.connections.pgsql_rag_runtime.host' => $host,
            'database.connections.pgsql_rag_runtime.database' => $database,
            'database.connections.pgsql_rag_runtime.username' => $username,
            'database.connections.pgsql_rag_runtime.password' => $password,
            'database.connections.pgsql_rag_runtime.schema' => 'chatbot',
            'database.connections.pgsql_rag.username' => 'postgres-admin',
            'chatbot-rag.runtime_connection' => 'pgsql_rag_runtime',
        ]);
    }

    private function relation(string $table, bool $canUpdate = false): object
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
        ];
    }

    /** @return array<int, object> */
    private function selectableColumns(): array
    {
        $columns = [
            'rag_embedding_profiles' => ['profile_key', 'provider', 'model', 'model_version', 'dimensions', 'distance_metric', 'input_format_version', 'query_format_version', 'document_format_version', 'status'],
            'public_knowledge_documents' => ['document_key', 'document_type', 'source_type', 'source_id', 'current_profile_key', 'is_eligible', 'index_status', 'embedding_input_hash'],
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
