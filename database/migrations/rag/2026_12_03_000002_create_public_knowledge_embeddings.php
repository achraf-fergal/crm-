<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        $connection = DB::connection('pgsql_rag');
        $schemaBuilder = Schema::connection('pgsql_rag');
        $qualifiedSchema = '"'.$schema.'"';
        $connection->unprepared('CREATE SCHEMA IF NOT EXISTS '.$qualifiedSchema);
        $connection->unprepared('CREATE SCHEMA IF NOT EXISTS extensions');
        $connection->unprepared('CREATE EXTENSION IF NOT EXISTS vector WITH SCHEMA extensions');

        $vectorSchema = $connection->table('pg_extension as extension')
            ->join('pg_namespace as namespace', 'namespace.oid', '=', 'extension.extnamespace')
            ->where('extension.extname', 'vector')
            ->value('namespace.nspname');
        if (! is_string($vectorSchema)) {
            throw new RuntimeException('The pgvector extension is not available in the RAG database.');
        }
        $vectorIsInSearchPath = $connection->selectOne(
            'SELECT ? = ANY(current_schemas(true)) AS visible',
            [$vectorSchema],
        )->visible;
        if (! $vectorIsInSearchPath) {
            throw new RuntimeException('The pgvector schema must be included in the pgsql_rag search_path.');
        }

        $embeddingsTable = $schema.'.public_knowledge_embeddings';
        $schemaBuilder->create($embeddingsTable, function (Blueprint $table) use ($schema): void {
            $table->id();
            $table->string('document_key');
            $table->string('profile_key');
            $table->unsignedInteger('dimensions');
            $table->vector('embedding')->nullable();
            $table->char('embedding_input_hash', 64);
            $table->string('status')->default('pending');
            $table->string('error_code', 64)->nullable();
            $table->timestampTz('generated_at')->nullable();
            $table->timestampsTz();

            $table->unique(['profile_key', 'document_key'], 'public_knowledge_embeddings_profile_document_unique');
            $table->foreign('document_key', 'public_knowledge_embeddings_document_fk')
                ->references('document_key')->on($schema.'.public_knowledge_documents')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign(['profile_key', 'dimensions'], 'public_knowledge_embeddings_profile_dimensions_fk')
                ->references(['profile_key', 'dimensions'])->on($schema.'.rag_embedding_profiles')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['profile_key', 'status'], 'public_knowledge_embeddings_status_idx');
        });

        $quotedTable = $qualifiedSchema.'."public_knowledge_embeddings"';
        $vectorSchema = '"'.str_replace('"', '""', $vectorSchema).'"';
        $connection->statement("ALTER TABLE {$quotedTable} ADD CONSTRAINT public_knowledge_embeddings_hash_check CHECK (embedding_input_hash ~ '^[a-f0-9]{64}$')");
        $connection->statement("ALTER TABLE {$quotedTable} ADD CONSTRAINT public_knowledge_embeddings_status_check CHECK (status IN ('pending', 'indexed', 'failed', 'inactive'))");
        $connection->statement("ALTER TABLE {$quotedTable} ADD CONSTRAINT public_knowledge_embeddings_error_code_check CHECK (error_code IS NULL OR error_code ~ '^[a-z][a-z0-9_]{1,63}$')");
        $connection->statement("ALTER TABLE {$quotedTable} ADD CONSTRAINT public_knowledge_embeddings_vector_check CHECK (status <> 'indexed' OR (embedding IS NOT NULL AND {$vectorSchema}.vector_dims(embedding) = dimensions))");
        $connection->statement("ALTER TABLE {$quotedTable} ADD CONSTRAINT public_knowledge_embeddings_empty_state_check CHECK (status NOT IN ('pending', 'failed', 'inactive') OR embedding IS NULL)");

        // Exact similarity scan is intentional; no ANN index is created for this high-dimensional vector.
        $connection->unprepared('ALTER TABLE '.$quotedTable.' ENABLE ROW LEVEL SECURITY');
        $connection->unprepared('REVOKE ALL ON SCHEMA '.$qualifiedSchema.' FROM PUBLIC');
        $connection->unprepared('REVOKE ALL ON TABLE '.$quotedTable.' FROM PUBLIC');

        $securitySql = <<<'SQL'
            DO $$ BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM anon';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__"."public_knowledge_embeddings" FROM anon';
                END IF;
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM authenticated';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__"."public_knowledge_embeddings" FROM authenticated';
                END IF;
            END $$
        SQL;
        $connection->unprepared(str_replace('__RAG_SCHEMA__', $schema, $securitySql));
    }

    public function down(): void
    {
        $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            throw new RuntimeException('RAG schema must be a simple PostgreSQL identifier.');
        }

        Schema::connection('pgsql_rag')->dropIfExists($schema.'.public_knowledge_embeddings');
    }
};
