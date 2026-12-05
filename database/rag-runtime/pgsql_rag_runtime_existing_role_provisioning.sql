-- Existing-role provisioning for the confirmed Supabase project.
-- Run once as a database administrator after reviewing this file.
-- This file never creates/drops roles, changes passwords or memberships,
-- or changes privileges for PUBLIC, anon, authenticated, or other roles.

BEGIN;

DO $$
DECLARE
    runtime_oid oid;
    expected_column_count integer;
    actual_column_count integer;
BEGIN
    IF current_database() <> 'postgres' THEN
        RAISE EXCEPTION 'Connect to the expected postgres database.';
    END IF;

    SELECT oid INTO runtime_oid FROM pg_roles WHERE rolname = 'rag_runtime';
    IF runtime_oid IS NULL THEN
        RAISE EXCEPTION 'Expected existing role rag_runtime; this script does not create roles.';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_roles
        WHERE oid = runtime_oid
          AND rolcanlogin
          AND NOT rolsuper
          AND NOT rolcreatedb
          AND NOT rolcreaterole
          AND NOT rolinherit
          AND NOT rolreplication
          AND NOT rolbypassrls
    ) THEN
        RAISE EXCEPTION 'rag_runtime role attributes do not meet the required restricted configuration.';
    END IF;

    -- pg_auth_members.member is the receiving role. Ignore grants of rag_runtime to administrators.
    IF EXISTS (SELECT 1 FROM pg_auth_members WHERE member = runtime_oid) THEN
        RAISE EXCEPTION 'A role is granted to rag_runtime; audit it before provisioning.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_namespace WHERE nspname = 'chatbot')
       OR NOT EXISTS (SELECT 1 FROM pg_namespace WHERE nspname = 'extensions') THEN
        RAISE EXCEPTION 'Required chatbot or extensions schema is missing.';
    END IF;

    IF has_database_privilege(runtime_oid, current_database(), 'CREATE')
       OR EXISTS (
           SELECT 1
           FROM pg_namespace namespace
           WHERE namespace.nspname <> 'information_schema'
             AND left(namespace.nspname, 3) <> 'pg_'
             AND has_schema_privilege(runtime_oid, namespace.oid, 'CREATE')
       ) THEN
        RAISE EXCEPTION 'rag_runtime unexpectedly has a database or schema CREATE privilege; audit before provisioning.';
    END IF;

    IF (
        SELECT count(*) FROM pg_class
        WHERE relnamespace = 'chatbot'::regnamespace
          AND relname IN (
              'rag_embedding_profiles',
              'public_knowledge_documents',
              'public_knowledge_embeddings'
          )
          AND relkind IN ('r', 'p')
          AND relrowsecurity
          AND relowner <> runtime_oid
    ) <> 3 THEN
        RAISE EXCEPTION 'Expected three existing RLS-enabled RAG tables not owned by rag_runtime.';
    END IF;

    SELECT count(*) INTO expected_column_count
    FROM (VALUES
        ('rag_embedding_profiles', 'profile_key'),
        ('rag_embedding_profiles', 'provider'),
        ('rag_embedding_profiles', 'model'),
        ('rag_embedding_profiles', 'model_version'),
        ('rag_embedding_profiles', 'dimensions'),
        ('rag_embedding_profiles', 'distance_metric'),
        ('rag_embedding_profiles', 'input_format_version'),
        ('rag_embedding_profiles', 'query_format_version'),
        ('rag_embedding_profiles', 'document_format_version'),
        ('rag_embedding_profiles', 'status'),
        ('public_knowledge_documents', 'document_key'),
        ('public_knowledge_documents', 'document_type'),
        ('public_knowledge_documents', 'source_type'),
        ('public_knowledge_documents', 'source_id'),
        ('public_knowledge_documents', 'current_profile_key'),
        ('public_knowledge_documents', 'is_eligible'),
        ('public_knowledge_documents', 'index_status'),
        ('public_knowledge_documents', 'embedding_input_hash'),
        ('public_knowledge_documents', 'content_hash'),
        ('public_knowledge_embeddings', 'document_key'),
        ('public_knowledge_embeddings', 'profile_key'),
        ('public_knowledge_embeddings', 'dimensions'),
        ('public_knowledge_embeddings', 'embedding'),
        ('public_knowledge_embeddings', 'embedding_input_hash'),
        ('public_knowledge_embeddings', 'status')
    ) AS expected(table_name, column_name);

    SELECT count(*) INTO actual_column_count
    FROM (VALUES
        ('rag_embedding_profiles', 'profile_key'),
        ('rag_embedding_profiles', 'provider'),
        ('rag_embedding_profiles', 'model'),
        ('rag_embedding_profiles', 'model_version'),
        ('rag_embedding_profiles', 'dimensions'),
        ('rag_embedding_profiles', 'distance_metric'),
        ('rag_embedding_profiles', 'input_format_version'),
        ('rag_embedding_profiles', 'query_format_version'),
        ('rag_embedding_profiles', 'document_format_version'),
        ('rag_embedding_profiles', 'status'),
        ('public_knowledge_documents', 'document_key'),
        ('public_knowledge_documents', 'document_type'),
        ('public_knowledge_documents', 'source_type'),
        ('public_knowledge_documents', 'source_id'),
        ('public_knowledge_documents', 'current_profile_key'),
        ('public_knowledge_documents', 'is_eligible'),
        ('public_knowledge_documents', 'index_status'),
        ('public_knowledge_documents', 'embedding_input_hash'),
        ('public_knowledge_documents', 'content_hash'),
        ('public_knowledge_embeddings', 'document_key'),
        ('public_knowledge_embeddings', 'profile_key'),
        ('public_knowledge_embeddings', 'dimensions'),
        ('public_knowledge_embeddings', 'embedding'),
        ('public_knowledge_embeddings', 'embedding_input_hash'),
        ('public_knowledge_embeddings', 'status')
    ) AS expected(table_name, column_name)
    JOIN pg_namespace namespace ON namespace.nspname = 'chatbot'
    JOIN pg_class relation
      ON relation.relnamespace = namespace.oid
     AND relation.relname = expected.table_name
    JOIN pg_attribute attribute
      ON attribute.attrelid = relation.oid
     AND attribute.attname = expected.column_name
     AND attribute.attnum > 0
     AND NOT attribute.attisdropped;

    IF actual_column_count <> expected_column_count THEN
        RAISE EXCEPTION 'The existing RAG table columns do not match the runtime allowlist.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM chatbot.rag_embedding_profiles
        WHERE profile_key = 'gemini-embedding-2-text-v1-1536'
          AND provider = 'gemini'
          AND model = 'gemini-embedding-2'
          AND model_version = 'stable'
          AND dimensions = 1536
          AND distance_metric = 'cosine'
          AND input_format_version = 'gemini-embedding-2-text-v1'
          AND query_format_version = 'gemini-embedding-2-query-v1'
          AND document_format_version = 'gemini-embedding-2-document-v1'
          AND status = 'active'
    ) THEN
        RAISE EXCEPTION 'The active database profile does not match the configured Gemini Embedding 2 profile.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_policies
        WHERE schemaname = 'chatbot'
          AND tablename IN (
              'rag_embedding_profiles',
              'public_knowledge_documents',
              'public_knowledge_embeddings'
          )
    ) THEN
        RAISE EXCEPTION 'Unexpected existing RAG policy found; inspect it before provisioning.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_class relation
        WHERE relation.relnamespace = 'chatbot'::regnamespace
          AND relation.relname IN (
              'rag_embedding_profiles',
              'public_knowledge_documents',
              'public_knowledge_embeddings'
          )
          AND relation.relkind IN ('r', 'p')
          AND (
              has_table_privilege(runtime_oid, relation.oid, 'SELECT')
              OR has_any_column_privilege(runtime_oid, relation.oid, 'SELECT')
              OR has_table_privilege(runtime_oid, relation.oid, 'INSERT')
              OR has_any_column_privilege(runtime_oid, relation.oid, 'INSERT')
              OR has_table_privilege(runtime_oid, relation.oid, 'UPDATE')
              OR has_any_column_privilege(runtime_oid, relation.oid, 'UPDATE')
              OR has_table_privilege(runtime_oid, relation.oid, 'DELETE')
              OR has_table_privilege(runtime_oid, relation.oid, 'TRUNCATE')
              OR has_table_privilege(runtime_oid, relation.oid, 'REFERENCES')
              OR has_any_column_privilege(runtime_oid, relation.oid, 'REFERENCES')
              OR has_table_privilege(runtime_oid, relation.oid, 'TRIGGER')
              OR has_table_privilege(runtime_oid, relation.oid, 'MAINTAIN')
          )
    ) THEN
        RAISE EXCEPTION 'Unexpected effective Runtime table privileges exist; audit them before provisioning.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_class sequence
        JOIN pg_namespace sequence_schema ON sequence_schema.oid = sequence.relnamespace
        JOIN pg_depend dependency
          ON dependency.classid = 'pg_class'::regclass
         AND dependency.objid = sequence.oid
         AND dependency.refclassid = 'pg_class'::regclass
         AND dependency.deptype IN ('a', 'i')
        JOIN pg_class relation ON relation.oid = dependency.refobjid
        WHERE sequence_schema.nspname = 'chatbot'
          AND relation.relnamespace = 'chatbot'::regnamespace
          AND relation.relname IN (
              'rag_embedding_profiles',
              'public_knowledge_documents',
              'public_knowledge_embeddings'
          )
          AND sequence.relkind = 'S'
          AND (
              has_sequence_privilege(runtime_oid, sequence.oid, 'USAGE')
              OR has_sequence_privilege(runtime_oid, sequence.oid, 'SELECT')
              OR has_sequence_privilege(runtime_oid, sequence.oid, 'UPDATE')
          )
    ) THEN
        RAISE EXCEPTION 'Unexpected Runtime sequence privileges exist; audit them before provisioning.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_roles grantee
        CROSS JOIN pg_class relation
        WHERE grantee.rolname IN ('anon', 'authenticated')
          AND relation.relnamespace = 'chatbot'::regnamespace
          AND relation.relname IN (
              'rag_embedding_profiles',
              'public_knowledge_documents',
              'public_knowledge_embeddings'
          )
          AND relation.relkind IN ('r', 'p')
          AND (
              has_table_privilege(grantee.oid, relation.oid, 'SELECT')
              OR has_any_column_privilege(grantee.oid, relation.oid, 'SELECT')
          )
    ) THEN
        RAISE EXCEPTION 'anon/authenticated has effective SELECT; provisioning will not alter their privileges.';
    END IF;

    -- The runtime uses the qualified vector type/operator. Do not broaden its grants here.
    IF to_regtype('extensions.vector') IS NULL
       OR NOT has_type_privilege(runtime_oid, 'extensions.vector', 'USAGE') THEN
        RAISE EXCEPTION 'extensions.vector is missing or Runtime lacks its existing USAGE privilege; inspect before granting.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_operator op
        JOIN pg_namespace namespace ON namespace.oid = op.oprnamespace
        WHERE namespace.nspname = 'extensions'
          AND op.oprname = '<=>'
          AND op.oprleft = 'extensions.vector'::regtype
          AND op.oprright = 'extensions.vector'::regtype
          AND has_function_privilege(runtime_oid, op.oprcode, 'EXECUTE')
    ) THEN
        RAISE EXCEPTION 'The qualified pgvector cosine operator is missing or not executable; inspect before granting.';
    END IF;
END
$$;

-- The guard requires a bounded statement timeout. This changes no password or role attributes.
ALTER ROLE rag_runtime SET statement_timeout = '10s';

GRANT CONNECT ON DATABASE postgres TO rag_runtime;
GRANT USAGE ON SCHEMA chatbot, extensions TO rag_runtime;

GRANT SELECT (
    profile_key, provider, model, model_version, dimensions,
    distance_metric, input_format_version, query_format_version,
    document_format_version, status
) ON chatbot.rag_embedding_profiles TO rag_runtime;

GRANT SELECT (
    document_key, document_type, source_type, source_id, current_profile_key,
    is_eligible, index_status, embedding_input_hash, content_hash
) ON chatbot.public_knowledge_documents TO rag_runtime;

GRANT SELECT (
    document_key, profile_key, dimensions, embedding,
    embedding_input_hash, status
) ON chatbot.public_knowledge_embeddings TO rag_runtime;

CREATE POLICY rag_runtime_active_profiles_select
ON chatbot.rag_embedding_profiles
FOR SELECT TO rag_runtime
USING (
    status = 'active'
    AND profile_key = 'gemini-embedding-2-text-v1-1536'
    AND provider = 'gemini'
    AND model = 'gemini-embedding-2'
    AND model_version = 'stable'
    AND dimensions = 1536
    AND distance_metric = 'cosine'
    AND input_format_version = 'gemini-embedding-2-text-v1'
    AND query_format_version = 'gemini-embedding-2-query-v1'
    AND document_format_version = 'gemini-embedding-2-document-v1'
);

CREATE POLICY rag_runtime_eligible_documents_select
ON chatbot.public_knowledge_documents
FOR SELECT TO rag_runtime
USING (
    is_eligible IS TRUE
    AND index_status = 'indexed'
    AND current_profile_key = 'gemini-embedding-2-text-v1-1536'
    AND EXISTS (
        SELECT 1
        FROM chatbot.rag_embedding_profiles profile
        WHERE profile.profile_key = public_knowledge_documents.current_profile_key
          AND profile.profile_key = 'gemini-embedding-2-text-v1-1536'
          AND profile.status = 'active'
          AND profile.provider = 'gemini'
          AND profile.model = 'gemini-embedding-2'
          AND profile.model_version = 'stable'
          AND profile.dimensions = 1536
          AND profile.distance_metric = 'cosine'
          AND profile.input_format_version = 'gemini-embedding-2-text-v1'
          AND profile.query_format_version = 'gemini-embedding-2-query-v1'
          AND profile.document_format_version = 'gemini-embedding-2-document-v1'
    )
);

CREATE POLICY rag_runtime_indexed_embeddings_select
ON chatbot.public_knowledge_embeddings
FOR SELECT TO rag_runtime
USING (
    status = 'indexed'
    AND embedding IS NOT NULL
    AND profile_key = 'gemini-embedding-2-text-v1-1536'
    AND dimensions = 1536
    AND EXISTS (
        SELECT 1
        FROM chatbot.rag_embedding_profiles profile
        WHERE profile.profile_key = public_knowledge_embeddings.profile_key
          AND profile.profile_key = 'gemini-embedding-2-text-v1-1536'
          AND profile.status = 'active'
          AND profile.provider = 'gemini'
          AND profile.model = 'gemini-embedding-2'
          AND profile.model_version = 'stable'
          AND profile.dimensions = public_knowledge_embeddings.dimensions
          AND profile.distance_metric = 'cosine'
          AND profile.input_format_version = 'gemini-embedding-2-text-v1'
          AND profile.query_format_version = 'gemini-embedding-2-query-v1'
          AND profile.document_format_version = 'gemini-embedding-2-document-v1'
    )
    AND EXISTS (
        SELECT 1
        FROM chatbot.public_knowledge_documents document
        WHERE document.document_key = public_knowledge_embeddings.document_key
          AND document.is_eligible IS TRUE
          AND document.index_status = 'indexed'
          AND document.current_profile_key = public_knowledge_embeddings.profile_key
          AND document.embedding_input_hash = public_knowledge_embeddings.embedding_input_hash
    )
);

COMMIT;
