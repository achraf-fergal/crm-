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

        if (! Schema::connection('pgsql_rag')->hasColumn($schema.'.rag_embedding_profiles', 'distance_metric')) {
            Schema::connection('pgsql_rag')->table($schema.'.rag_embedding_profiles', function (Blueprint $table): void {
                $table->string('distance_metric', 32)->default('cosine');
            });
        }

        $quotedSchema = '"'.$schema.'"';
        $table = $quotedSchema.'."rag_embedding_profiles"';
        $function = $quotedSchema.'."guard_rag_embedding_profile"';
        $connection = DB::connection('pgsql_rag');
        $connection->statement("ALTER TABLE {$table} ADD CONSTRAINT rag_embedding_profiles_distance_metric_check CHECK (distance_metric IN ('cosine', 'l2', 'inner_product'))");
        $connection->unprepared(<<<SQL
            CREATE FUNCTION {$function}() RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    IF OLD.status <> 'pending_validation' THEN
                        RAISE EXCEPTION 'Validated RAG profiles cannot be deleted';
                    END IF;
                    RETURN OLD;
                END IF;

                IF OLD.status = 'active' THEN
                    IF ROW(NEW.provider, NEW.model, NEW.model_version, NEW.dimensions, NEW.distance_metric,
                           NEW.input_format_version, NEW.query_format_version, NEW.document_format_version)
                       IS DISTINCT FROM
                       ROW(OLD.provider, OLD.model, OLD.model_version, OLD.dimensions, OLD.distance_metric,
                           OLD.input_format_version, OLD.query_format_version, OLD.document_format_version) THEN
                        RAISE EXCEPTION 'Active RAG profile settings are immutable';
                    END IF;
                    IF NEW.status NOT IN ('active', 'inactive') THEN
                        RAISE EXCEPTION 'Active RAG profiles may only be deactivated';
                    END IF;
                ELSIF OLD.status = 'inactive' THEN
                    IF ROW(NEW.provider, NEW.model, NEW.model_version, NEW.dimensions, NEW.distance_metric,
                           NEW.input_format_version, NEW.query_format_version, NEW.document_format_version, NEW.status)
                       IS DISTINCT FROM
                       ROW(OLD.provider, OLD.model, OLD.model_version, OLD.dimensions, OLD.distance_metric,
                           OLD.input_format_version, OLD.query_format_version, OLD.document_format_version, OLD.status) THEN
                        RAISE EXCEPTION 'Inactive RAG profiles are immutable';
                    END IF;
                END IF;

                RETURN NEW;
            END;
            $$
        SQL);
        $connection->unprepared("CREATE TRIGGER rag_embedding_profiles_guard BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION {$function}()");
        $connection->unprepared("REVOKE ALL ON FUNCTION {$function}() FROM PUBLIC");
    }

    public function down(): void
    {
        $schema = config('database.connections.pgsql_rag.schema', 'chatbot');
        if (! is_string($schema) || ! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $schema)) {
            throw new RuntimeException('RAG schema must be a simple PostgreSQL identifier.');
        }

        $quotedSchema = '"'.$schema.'"';
        $connection = DB::connection('pgsql_rag');
        $connection->unprepared('DROP TRIGGER IF EXISTS rag_embedding_profiles_guard ON '.$quotedSchema.'."rag_embedding_profiles"');
        $connection->unprepared('DROP FUNCTION IF EXISTS '.$quotedSchema.'."guard_rag_embedding_profile"()');
        Schema::connection('pgsql_rag')->table($schema.'.rag_embedding_profiles', function (Blueprint $table): void {
            $table->dropColumn('distance_metric');
        });
    }
};
