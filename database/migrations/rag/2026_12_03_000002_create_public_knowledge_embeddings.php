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

        $quotedSchema = '"'.$schema.'"';
        $connection = DB::connection('pgsql_rag');
        $connection->unprepared('CREATE SCHEMA IF NOT EXISTS extensions');
        $connection->unprepared('CREATE EXTENSION IF NOT EXISTS vector WITH SCHEMA extensions');
        $vectorSchema = $connection->table('pg_extension as extension')
            ->join('pg_namespace as namespace', 'namespace.oid', '=', 'extension.extnamespace')
            ->where('extension.extname', 'vector')
            ->value('namespace.nspname');
        if (! is_string($vectorSchema)) {
            throw new RuntimeException('The pgvector extension is not available in the RAG database.');
        }

        $quotedVectorSchema = '"'.str_replace('"', '""', $vectorSchema).'"';
        $vectorType = $quotedVectorSchema.'.vector';
        $vectorDims = $quotedVectorSchema.'.vector_dims';
        $connection->unprepared(<<<SQL
            CREATE TABLE {$quotedSchema}.public_knowledge_embeddings (
                id bigserial PRIMARY KEY,
                document_key text NOT NULL,
                profile_key text NOT NULL,
                dimensions integer NOT NULL,
                embedding {$vectorType} NULL,
                embedding_input_hash char(64) NOT NULL CHECK (embedding_input_hash ~ '^[a-f0-9]{64}$'),
                status text NOT NULL DEFAULT 'pending'
                    CHECK (status IN ('pending', 'indexed', 'failed', 'inactive')),
                error_code text NULL CHECK (error_code IS NULL OR error_code ~ '^[a-z][a-z0-9_]{1,63}$'),
                generated_at timestamptz NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                UNIQUE (profile_key, document_key),
                FOREIGN KEY (document_key) REFERENCES {$quotedSchema}.public_knowledge_documents(document_key) ON UPDATE CASCADE ON DELETE CASCADE,
                FOREIGN KEY (profile_key, dimensions) REFERENCES {$quotedSchema}.rag_embedding_profiles(profile_key, dimensions) ON UPDATE CASCADE ON DELETE RESTRICT,
                CHECK (status <> 'indexed' OR (embedding IS NOT NULL AND {$vectorDims}(embedding) = dimensions)),
                CHECK (status NOT IN ('pending', 'failed', 'inactive') OR embedding IS NULL)
            )
        SQL);

        $connection->unprepared('CREATE INDEX public_knowledge_embeddings_status_idx ON '.$quotedSchema.'.public_knowledge_embeddings (profile_key, status)');
        // Exact similarity scan is intentional: pgvector ANN indexes do not support vector(3072).
        $connection->unprepared('ALTER TABLE '.$quotedSchema.'.public_knowledge_embeddings ENABLE ROW LEVEL SECURITY');
        $connection->unprepared('REVOKE ALL ON TABLE '.$quotedSchema.'.public_knowledge_embeddings FROM PUBLIC');

        $securitySql = <<<'SQL'
            DO $$ BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM anon';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__".public_knowledge_embeddings FROM anon';
                END IF;
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM authenticated';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__".public_knowledge_embeddings FROM authenticated';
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

        DB::connection('pgsql_rag')->unprepared('DROP TABLE IF EXISTS "'.$schema.'".public_knowledge_embeddings');
    }
};
