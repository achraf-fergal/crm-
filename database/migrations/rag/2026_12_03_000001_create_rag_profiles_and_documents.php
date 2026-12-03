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
        $connection->unprepared('REVOKE ALL ON SCHEMA '.$qualifiedSchema.' FROM PUBLIC');

        $schemaBuilder->create($schema.'.rag_embedding_profiles', function (Blueprint $table): void {
            $table->string('profile_key')->primary('rag_embedding_profiles_pkey');
            $table->string('provider');
            $table->string('model');
            $table->string('model_version');
            $table->unsignedInteger('dimensions');
            $table->string('input_format_version');
            $table->string('query_format_version');
            $table->string('document_format_version');
            $table->string('status')->default('pending_validation');
            $table->timestampsTz();
            $table->unique(['profile_key', 'dimensions'], 'rag_profiles_key_dimensions_unique');
        });

        $schemaBuilder->create($schema.'.public_knowledge_documents', function (Blueprint $table) use ($schema): void {
            $table->string('document_key')->primary('public_knowledge_documents_pkey');
            $table->string('document_type');
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->text('source_reference')->nullable();
            $table->text('title')->nullable();
            $table->longText('content');
            $table->jsonb('metadata')->default(DB::raw("'{}'::jsonb"));
            $table->unsignedInteger('document_version');
            $table->char('content_hash', 64);
            $table->char('embedding_input_hash', 64);
            $table->string('current_profile_key')->nullable();
            $table->boolean('is_eligible')->default(false);
            $table->string('index_status')->default('inactive');
            $table->timestampTz('last_synced_at')->nullable();
            $table->timestampsTz();

            $table->unique(['source_type', 'source_id'], 'public_knowledge_documents_source_unique');
            $table->unique(['document_key', 'current_profile_key'], 'public_knowledge_documents_profile_unique');
            $table->foreign('current_profile_key', 'public_knowledge_documents_profile_fk')
                ->references('profile_key')->on($schema.'.rag_embedding_profiles')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['index_status', 'document_type'], 'public_knowledge_documents_status_idx');
            $table->index('current_profile_key', 'public_knowledge_documents_profile_idx');
        });

        $profiles = $qualifiedSchema.'."rag_embedding_profiles"';
        $documents = $qualifiedSchema.'."public_knowledge_documents"';
        $connection->statement("ALTER TABLE {$profiles} ADD CONSTRAINT rag_embedding_profiles_dimensions_check CHECK (dimensions BETWEEN 128 AND 3072)");
        $connection->statement("ALTER TABLE {$profiles} ADD CONSTRAINT rag_embedding_profiles_provider_check CHECK (provider = 'gemini')");
        $connection->statement("ALTER TABLE {$profiles} ADD CONSTRAINT rag_embedding_profiles_model_check CHECK (model = 'gemini-embedding-2')");
        $connection->statement("ALTER TABLE {$profiles} ADD CONSTRAINT rag_embedding_profiles_status_check CHECK (status IN ('pending_validation', 'active', 'inactive'))");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_type_check CHECK (document_type IN ('project', 'phase', 'property'))");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_source_type_check CHECK (source_type IN ('project', 'phase', 'property'))");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_source_id_check CHECK (source_id > 0)");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_metadata_check CHECK (jsonb_typeof(metadata) IN ('object', 'array'))");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_version_check CHECK (document_version > 0)");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_content_hash_check CHECK (content_hash ~ '^[a-f0-9]{64}$')");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_input_hash_check CHECK (embedding_input_hash ~ '^[a-f0-9]{64}$')");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_status_check CHECK (index_status IN ('pending', 'indexed', 'failed', 'inactive'))");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_source_identity_check CHECK (document_type = source_type AND document_key = source_type || ':' || source_id::text)");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_indexed_check CHECK (index_status <> 'indexed' OR (is_eligible AND current_profile_key IS NOT NULL))");
        $connection->statement("ALTER TABLE {$documents} ADD CONSTRAINT public_knowledge_documents_inactive_check CHECK (index_status <> 'inactive' OR NOT is_eligible)");

        $connection->unprepared('ALTER TABLE '.$documents.' ENABLE ROW LEVEL SECURITY');
        $connection->unprepared('REVOKE ALL ON TABLE '.$profiles.', '.$documents.' FROM PUBLIC');

        $securitySql = <<<'SQL'
            DO $$ BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM anon';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__"."rag_embedding_profiles", "__RAG_SCHEMA__"."public_knowledge_documents" FROM anon';
                END IF;
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated') THEN
                    EXECUTE 'REVOKE ALL ON SCHEMA "__RAG_SCHEMA__" FROM authenticated';
                    EXECUTE 'REVOKE ALL ON TABLE "__RAG_SCHEMA__"."rag_embedding_profiles", "__RAG_SCHEMA__"."public_knowledge_documents" FROM authenticated';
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

        Schema::connection('pgsql_rag')->dropIfExists($schema.'.public_knowledge_documents');
        Schema::connection('pgsql_rag')->dropIfExists($schema.'.rag_embedding_profiles');
    }
};
