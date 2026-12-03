<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'pgsql_rag';

    public function up(): void
    {
        $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            throw new RuntimeException('RAG schema must be a simple PostgreSQL identifier.');
        }

        Schema::connection('pgsql_rag')->table($schema.'.public_knowledge_documents', function (Blueprint $table): void {
            $table->uuid('last_sync_run_id')->nullable();
            $table->index('last_sync_run_id', 'public_knowledge_documents_sync_run_idx');
        });
    }

    public function down(): void
    {
        $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            throw new RuntimeException('RAG schema must be a simple PostgreSQL identifier.');
        }

        Schema::connection('pgsql_rag')->table($schema.'.public_knowledge_documents', function (Blueprint $table): void {
            $table->dropIndex('public_knowledge_documents_sync_run_idx');
            $table->dropColumn('last_sync_run_id');
        });
    }
};
