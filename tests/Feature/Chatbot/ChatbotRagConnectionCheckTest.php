<?php

namespace Tests\Feature\Chatbot;

use App\Console\Commands\ChatbotRagConnectionCheck;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class ChatbotRagConnectionCheckTest extends TestCase
{
    public function test_sqlite_remains_default_and_rag_connection_is_separate_and_secure(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('pgsql', config('database.connections.pgsql_rag.driver'));
        $this->assertSame('require', config('database.connections.pgsql_rag.sslmode'));
        $this->assertSame('public,chatbot,extensions', config('database.connections.pgsql_rag.search_path'));
        $this->assertNull(config('database.connections.pgsql_rag.url'));
        $this->assertSame('pgsql_rag_runtime', config('chatbot-rag.runtime_connection'));
        $this->assertSame('pgsql', config('database.connections.pgsql_rag_runtime.driver'));
        $this->assertNull(config('database.connections.pgsql_rag_runtime.url'));
    }

    public function test_missing_rag_configuration_fails_without_connecting(): void
    {
        config([
            'database.connections.pgsql_rag.host' => '',
            'database.connections.pgsql_rag.port' => '',
            'database.connections.pgsql_rag.database' => '',
            'database.connections.pgsql_rag.username' => '',
            'database.connections.pgsql_rag.password' => '',
            'database.connections.pgsql_rag.sslmode' => '',
        ]);
        DB::shouldReceive('connection')->never();

        $this->artisan('chatbot:rag:connection-check')
            ->expectsOutputToContain('RAG_DB_HOST')
            ->expectsOutputToContain('RAG_DB_PORT')
            ->expectsOutputToContain('RAG_DB_DATABASE')
            ->expectsOutputToContain('RAG_DB_USERNAME')
            ->expectsOutputToContain('RAG_DB_PASSWORD')
            ->expectsOutputToContain('RAG_DB_SSLMODE')
            ->expectsOutputToContain('Connexion : non tentée')
            ->assertFailed();
    }

    public function test_host_rejects_a_full_connection_url_without_connecting(): void
    {
        $this->setCompleteConfiguration('postgresql://user:secret@db.example.test:5432/postgres');
        DB::shouldReceive('connection')->never();

        $this->artisan('chatbot:rag:connection-check')
            ->expectsOutputToContain('RAG_DB_HOST doit contenir uniquement un nom d’hôte')
            ->assertFailed();
    }

    public function test_missing_schema_fails_before_database_connection(): void
    {
        $this->setCompleteConfiguration();
        config(['database.connections.pgsql_rag.schema' => null]);
        DB::shouldReceive('connection')->never();
        $this->registerCommandWithPdoAvailability(true);

        $this->artisan('chatbot:rag:connection-check')
            ->expectsOutputToContain('RAG_DB_SCHEMA')
            ->assertFailed();
    }

    public function test_empty_schema_fails_before_database_connection(): void
    {
        $this->setCompleteConfiguration();
        config(['database.connections.pgsql_rag.schema' => '   ']);
        DB::shouldReceive('connection')->never();
        $this->registerCommandWithPdoAvailability(true);

        $this->artisan('chatbot:rag:connection-check')
            ->expectsOutputToContain('RAG_DB_SCHEMA')
            ->assertFailed();
    }

    public function test_invalid_schema_fails_before_database_connection(): void
    {
        $this->setCompleteConfiguration();
        config(['database.connections.pgsql_rag.schema' => 'chatbot;DROP_SCHEMA']);
        DB::shouldReceive('connection')->never();
        $this->registerCommandWithPdoAvailability(true);

        $this->artisan('chatbot:rag:connection-check')
            ->expectsOutputToContain('RAG_DB_SCHEMA doit être un identifiant PostgreSQL simple et valide')
            ->assertFailed();
    }

    public function test_query_exception_reports_only_sqlstate_and_sanitizes_sensitive_details(): void
    {
        $this->setCompleteConfiguration();
        $previous = new \PDOException('PREVIOUS_SECRET_MESSAGE password=SECRET_PASSWORD');
        $previous->errorInfo = ['28P01', '7', 'SECRET_ERROR_INFO_DETAIL'];
        $exception = new QueryException(
            'pgsql_rag',
            'SELECT 1 AS connection_ok',
            [],
            $previous,
            [
                'host' => 'SECRET_HOST',
                'port' => '5432',
                'database' => 'SECRET_DATABASE',
                'username' => 'SECRET_USERNAME',
                'password' => 'SECRET_CONNECTION_PASSWORD',
            ],
        );

        $connection = Mockery::mock(Connection::class)->makePartial();
        $connection->shouldReceive('select')->once()->andThrow($exception);
        DB::shouldReceive('connection')->once()->with('pgsql_rag')->andReturn($connection);
        $this->registerCommandWithPdoAvailability(true);

        $exitCode = Artisan::call('chatbot:rag:connection-check');
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Connexion : échec (SQLSTATE 28P01). Détails masqués.', $output);
        foreach ([
            'PREVIOUS_SECRET_MESSAGE', 'SECRET_PASSWORD', 'SECRET_ERROR_INFO_DETAIL',
            'SECRET_HOST', 'SECRET_DATABASE', 'SECRET_USERNAME', 'SECRET_CONNECTION_PASSWORD',
        ] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }

    public function test_exception_without_valid_sqlstate_uses_generic_sanitized_failure(): void
    {
        $this->setCompleteConfiguration();
        $exception = new \RuntimeException('SECRET_GENERIC_EXCEPTION_MESSAGE');
        $connection = Mockery::mock(Connection::class)->makePartial();
        $connection->shouldReceive('select')->once()->andThrow($exception);
        DB::shouldReceive('connection')->once()->with('pgsql_rag')->andReturn($connection);
        $this->registerCommandWithPdoAvailability(true);

        $exitCode = Artisan::call('chatbot:rag:connection-check');
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Connexion : échec. Détails masqués;', $output);
        $this->assertStringNotContainsString('SECRET_GENERIC_EXCEPTION_MESSAGE', $output);
    }

    public function test_missing_pdo_driver_fails_before_connecting(): void
    {
        $this->setCompleteConfiguration();
        DB::shouldReceive('connection')->never();
        $this->registerCommandWithPdoAvailability(false);

        $this->artisan('chatbot:rag:connection-check')
            ->expectsOutputToContain('Connexion : non tentée; le pilote PDO PostgreSQL est obligatoire')
            ->expectsOutputToContain('php.ini actif')
            ->assertFailed();
    }

    public function test_successful_diagnostic_reports_version_and_present_extensions_and_schema_read_only(): void
    {
        $this->assertDiagnosticResults(
            vectorInstalled: true,
            schemaExists: true,
            expectedVectorText: 'pgvector : installé',
            expectedSchemaText: 'Schéma chatbot : présent',
        );
    }

    public function test_missing_pgvector_or_schema_is_informational_and_never_creates_them(): void
    {
        $this->assertDiagnosticResults(
            vectorInstalled: false,
            schemaExists: false,
            expectedVectorText: 'pgvector : non installé (information uniquement)',
            expectedSchemaText: 'Schéma chatbot : absent (information uniquement)',
        );
    }

    private function assertDiagnosticResults(
        bool $vectorInstalled,
        bool $schemaExists,
        string $expectedVectorText,
        string $expectedSchemaText,
    ): void {
        $password = 'test-only-secret-password';
        $host = 'supabase.example.test';
        $this->setCompleteConfiguration($host, $password);

        $queries = [];
        $connection = Mockery::mock(Connection::class)->makePartial();
        $connection->shouldReceive('select')->times(4)->andReturnUsing(function (...$arguments) use (&$queries, $vectorInstalled, $schemaExists): array {
            [$query, $bindings] = $arguments;
            $queries[] = [$query, $bindings];

            return match (count($queries)) {
                1 => [(object) ['connection_ok' => 1]],
                2 => [(object) ['server_version' => '17.2']],
                3 => [(object) ['vector_installed' => $vectorInstalled]],
                4 => [(object) ['schema_exists' => $schemaExists]],
            };
        });

        DB::shouldReceive('connection')->once()->with('pgsql_rag')->andReturn($connection);
        $this->registerCommandWithPdoAvailability(true);

        $exitCode = Artisan::call('chatbot:rag:connection-check');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Connexion PostgreSQL : OK', $output);
        $this->assertStringContainsString('Version PostgreSQL : 17.2', $output);
        $this->assertStringContainsString($expectedVectorText, $output);
        $this->assertStringContainsString($expectedSchemaText, $output);
        $this->assertStringNotContainsString($password, $output);
        $this->assertStringNotContainsString($host, $output);
        $this->assertStringNotContainsString('postgresql://', $output);

        $this->assertCount(4, $queries);
        foreach ($queries as [$query]) {
            $this->assertMatchesRegularExpression('/^\s*select\b/i', $query);
            $this->assertDoesNotMatchRegularExpression('/\b(create|alter|drop|insert|update|delete|truncate)\b/i', $query);
        }

        $this->assertStringContainsString("current_setting('server_version')", $queries[1][0]);
        $this->assertStringContainsString('FROM pg_extension', $queries[2][0]);
        $this->assertStringContainsString('FROM pg_namespace WHERE nspname = ?', $queries[3][0]);
        $this->assertSame(['chatbot'], $queries[3][1]);
    }

    private function setCompleteConfiguration(string $host = 'supabase.example.test', string $password = 'test-only-password'): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.pgsql_rag.driver' => 'pgsql',
            'database.connections.pgsql_rag.host' => $host,
            'database.connections.pgsql_rag.port' => '5432',
            'database.connections.pgsql_rag.database' => 'postgres',
            'database.connections.pgsql_rag.username' => 'test-role',
            'database.connections.pgsql_rag.password' => $password,
            'database.connections.pgsql_rag.sslmode' => 'require',
            'database.connections.pgsql_rag.schema' => 'chatbot',
        ]);
    }

    private function registerCommandWithPdoAvailability(bool $available): void
    {
        $command = new class($available) extends ChatbotRagConnectionCheck
        {
            public function __construct(private bool $available)
            {
                parent::__construct();
            }

            protected function pdoPgsqlAvailable(): bool
            {
                return $this->available;
            }
        };

        $this->app->instance(ChatbotRagConnectionCheck::class, $command);
        Artisan::registerCommand($command);
    }
}
