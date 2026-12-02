<?php

namespace Tests\Feature\Chatbot;

use App\Console\Commands\ChatbotRagConnectionCheck;
use Illuminate\Database\Connection;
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
        $this->assertSame('chatbot,public,extensions', config('database.connections.pgsql_rag.search_path'));
        $this->assertNull(config('database.connections.pgsql_rag.url'));
    }

    public function test_missing_supabase_credentials_fail_safely_without_connecting(): void
    {
        config([
            'database.connections.pgsql_rag.host' => '',
            'database.connections.pgsql_rag.password' => '',
        ]);
        DB::shouldReceive('connection')->never();

        $this->artisan('chatbot:rag:connection-check')
            ->expectsOutputToContain('Connexion RAG non configurée')
            ->assertFailed();
    }

    public function test_command_uses_only_select_queries_on_the_rag_connection(): void
    {
        config([
            'database.connections.pgsql_rag.host' => 'supabase.example.invalid',
            'database.connections.pgsql_rag.database' => 'postgres',
            'database.connections.pgsql_rag.username' => 'test-role',
            'database.connections.pgsql_rag.password' => 'test-password',
            'database.connections.pgsql_rag.sslmode' => 'require',
            'database.connections.pgsql_rag.schema' => 'chatbot',
        ]);

        $queries = [];
        $connection = Mockery::mock(Connection::class)->makePartial();
        $connection->shouldReceive('select')->times(4)->andReturnUsing(function (...$arguments) use (&$queries): array {
            $query = $arguments[0];
            $queries[] = $query;

            return match (count($queries)) {
                1 => [(object) ['connection_ok' => 1]],
                2 => [(object) ['version' => 'PostgreSQL test version']],
                3 => [(object) ['vector_installed' => false]],
                4 => [(object) ['schema_exists' => false]],
            };
        });

        DB::shouldReceive('connection')->once()->with('pgsql_rag')->andReturn($connection);
        $command = new class extends ChatbotRagConnectionCheck
        {
            protected function pdoPgsqlAvailable(): bool
            {
                return true;
            }
        };
        $this->app->instance(ChatbotRagConnectionCheck::class, $command);
        Artisan::registerCommand($command);

        $exitCode = Artisan::call('chatbot:rag:connection-check');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Connexion PostgreSQL : OK', $output);
        $this->assertStringContainsString('Extension pgvector : absente', $output);
        $this->assertStringContainsString('Schéma chatbot : absent', $output);

        $this->assertCount(4, $queries);
        foreach ($queries as $query) {
            $this->assertMatchesRegularExpression('/^\s*select\b/i', $query);
        }
    }
}
