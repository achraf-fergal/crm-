<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'pgsql_rag';

    public function up(): void
    {
        $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            throw new RuntimeException('RAG schema must be a simple PostgreSQL identifier.');
        }

        $qualifiedTable = '"'.$schema.'"."rag_embedding_profiles"';
        DB::connection('pgsql_rag')->unprepared('ALTER TABLE '.$qualifiedTable.' ENABLE ROW LEVEL SECURITY');
    }

    public function down(): void
    {
        $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            throw new RuntimeException('RAG schema must be a simple PostgreSQL identifier.');
        }

        $qualifiedTable = '"'.$schema.'"."rag_embedding_profiles"';
        DB::connection('pgsql_rag')->unprepared('ALTER TABLE '.$qualifiedTable.' DISABLE ROW LEVEL SECURITY');
    }
};
