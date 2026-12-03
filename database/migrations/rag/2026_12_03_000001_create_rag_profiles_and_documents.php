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
        $connection->unprepared('CREATE SCHEMA IF NOT EXISTS '.$quotedSchema);
        $connection->unprepared('CREATE SCHEMA IF NOT EXISTS extensions');
        $connection->unprepared('CREATE EXTENSION IF NOT EXISTS vector WITH SCHEMA extensions');
        $connection->unprepared('REVOKE ALL ON SCHEMA '.$quotedSchema.' FROM PUBLIC');
        $connection->unprepared(<<<SQL
            CREATE TABLE {$quotedSchema}.rag_embedding_profiles (
                profile_key text PRIMARY KEY,
                provider text NOT NULL CHECK (provider = 'gemini'),
                model text NOT NULL CHECK (model = 'gemini-embedding-2'),
                model_version text NOT NULL,
                dimensions integer NOT NULL CHECK (dimensions BETWEEN 128 AND 3072),
                input_format_version text NOT NULL,
                query_format_version text NOT NULL,
                document_format_version text NOT NULL,
                status text NOT NULL DEFAULT 'pending_validation'
                    CHECK (status IN ('pending_validation', 'active', 'inactive')),
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                UNIQUE (profile_key, dimensions)
            )
        SQL);

        $connection->unprepared(<<<SQL
            CREATE TABLE {$quotedSchema}.public_knowledge_documents (
                document_key text PRIMARY KEY,
                document_type text NOT NULL CHECK (document_type IN ('project', 'phase', 'property')),
                source_type text NOT NULL CHECK (source_type IN ('project', 'phase', 'property')),
                source_id bigint NOT NULL CHECK (source_id > 0),
                source_reference text NULL,
                title text NULL,
                content text NOT NULL,
                metadata jsonb NOT NULL DEFAULT '{}'::jsonb CHECK (jsonb_typeof(metadata) IN ('object', 'array')),
                document_version integer NOT NULL CHECK (document_version > 0),
                content_hash char(64) NOT NULL CHECK (content_hash ~ '^[a-f0-9]{64}$'),
                embedding_input_hash char(64) NOT NULL CHECK (embedding_input_hash ~ '^[a-f0-9]{64}$'),
                current_profile_key text NULL REFERENCES {$quotedSchema}.rag_embedding_profiles(profile_key) ON UPDATE CASCADE ON DELETE RESTRICT,
                is_eligible boolean NOT NULL DEFAULT false,
                index_status text NOT NULL DEFAULT 'inactive'
                    CHECK (index_status IN ('pending', 'indexed', 'failed', 'inactive')),
                last_synced_at timestamptz NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                UNIQUE (source_type, source_id),
                UNIQUE (document_key, current_profile_key),
                CHECK (document_type = source_type),
                CHECK (document_key = source_type || ':' || source_id::text),
                CHECK (index_status <> 'indexed' OR (is_eligible AND current_profile_key IS NOT NULL)),
                CHECK (index_status <> 'inactive' OR NOT is_eligible)
            )
        SQL);

        $connection->unprepared('CREATE INDEX public_knowledge_documents_status_idx ON '.$quotedSchema.'.public_knowledge_documents (index_status, document_type)');
        $connection->unprepared('CREATE INDEX public_knowledge_documents_profile_idx ON '.$quotedSchema.'.public_knowledge_documents (current_profile_key)');
        $connection->unprepared('ALTER TABLE '.$quotedSchema.'.rag_embedding_profiles ENABLE ROW LEVEL SECURITY');
        $connection->unprepared('ALTER TABLE '.$quotedSchema.'.public_knowledge_documents ENABLE ROW LEVEL SECURITY');
        $connection->unprepared('REVOKE ALL ON TABLE '.$quotedSchema.'.rag_embedding_profiles, '.$quotedSchema.'.public_knowledge_documents FROM PUBLIC');

        $securitySql = <<<'SQL'
            DO $$ BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM anon';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__".rag_embedding_profiles, "__RAG_SCHEMA__".public_knowledge_documents FROM anon';
                END IF;
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM authenticated';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__".rag_embedding_profiles, "__RAG_SCHEMA__".public_knowledge_documents FROM authenticated';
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

        $quotedSchema = '"'.$schema.'"';
        $connection = DB::connection('pgsql_rag');
        $connection->unprepared('DROP TABLE IF EXISTS '.$quotedSchema.'.public_knowledge_documents');
        $connection->unprepared('DROP TABLE IF EXISTS '.$quotedSchema.'.rag_embedding_profiles');
    }
};
