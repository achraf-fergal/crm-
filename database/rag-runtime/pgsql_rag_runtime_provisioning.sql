-- Proposal only. Do NOT run this file against production until reviewed and approved.
-- Execute only in Supabase project ahfhbjybwqtrzbxfowby (not ywdzdohnzksrcznlrvmb).
-- The audited database currently stores RAG tables in schema chatbot. Keep that schema unchanged.
-- This transaction creates the restricted LOGIN role without a password if absent. Provision its
-- password separately through the approved Supabase secret channel before configuring Laravel.
-- Do not paste the password into this file, shell history, or logs. If the role already exists,
-- this proposal deliberately stops so its privileges can be audited manually first.

BEGIN;

DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rag_runtime') THEN
        RAISE EXCEPTION 'rag_runtime already exists; audit it manually before applying this proposal.';
    END IF;
    EXECUTE 'CREATE ROLE rag_runtime LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOREPLICATION NOBYPASSRLS';
    EXECUTE 'ALTER ROLE rag_runtime SET statement_timeout = ''10s''';
END
$$;

DO $$
DECLARE
    runtime_oid oid;
BEGIN
    SELECT oid INTO runtime_oid FROM pg_roles WHERE rolname = 'rag_runtime';
    IF runtime_oid IS NULL THEN
        RAISE EXCEPTION 'Create the restricted rag_runtime login before applying this policy proposal.';
    END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE oid = runtime_oid AND (
        NOT rolcanlogin OR rolsuper OR rolcreatedb OR rolcreaterole OR rolinherit OR rolreplication OR rolbypassrls
    )) THEN
        RAISE EXCEPTION 'rag_runtime must be LOGIN, NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOINHERIT, NOREPLICATION, and NOBYPASSRLS.';
    END IF;
    IF EXISTS (
        SELECT 1 FROM pg_auth_members
        WHERE member = runtime_oid
    ) THEN
        RAISE EXCEPTION 'No roles may be granted to rag_runtime.';
    END IF;
    IF has_database_privilege('rag_runtime', current_database(), 'CREATE') THEN
        RAISE EXCEPTION 'rag_runtime must not have CREATE privilege on the database.';
    END IF;
    IF has_schema_privilege('rag_runtime', 'chatbot', 'CREATE') THEN
        RAISE EXCEPTION 'rag_runtime must not have CREATE privilege in the chatbot schema.';
    END IF;
    IF NOT EXISTS (
        SELECT 1
        FROM pg_namespace
        WHERE nspname = 'extensions'
    ) THEN
        RAISE EXCEPTION 'Required extensions schema is missing.';
    END IF;
    IF has_schema_privilege(
        'rag_runtime',
        'extensions',
        'CREATE'
    ) THEN
        RAISE EXCEPTION
            'rag_runtime must not have CREATE privilege on extensions.';
    END IF;
    IF EXISTS (
        SELECT 1 FROM pg_class
        WHERE relnamespace = 'chatbot'::regnamespace
          AND relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
          AND relowner = runtime_oid
    ) THEN
        RAISE EXCEPTION 'rag_runtime must not own RAG tables.';
    END IF;
    IF (SELECT count(*) FROM pg_class
        WHERE relnamespace = 'chatbot'::regnamespace
          AND relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
          AND relrowsecurity) <> 3 THEN
        RAISE EXCEPTION 'All three existing chatbot RAG tables must already have RLS enabled.';
    END IF;
    IF EXISTS (
        SELECT 1 FROM pg_class relation
        WHERE relation.relnamespace = 'chatbot'::regnamespace
          AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
          AND relation.relkind IN ('r', 'p')
          AND (
              has_table_privilege('rag_runtime', relation.oid, 'SELECT')
              OR has_any_column_privilege('rag_runtime', relation.oid, 'SELECT')
              OR has_table_privilege('rag_runtime', relation.oid, 'INSERT')
              OR has_any_column_privilege('rag_runtime', relation.oid, 'INSERT')
              OR has_table_privilege('rag_runtime', relation.oid, 'UPDATE')
              OR has_any_column_privilege('rag_runtime', relation.oid, 'UPDATE')
              OR has_table_privilege('rag_runtime', relation.oid, 'DELETE')
              OR has_table_privilege('rag_runtime', relation.oid, 'TRUNCATE')
              OR has_table_privilege('rag_runtime', relation.oid, 'REFERENCES')
              OR has_any_column_privilege('rag_runtime', relation.oid, 'REFERENCES')
              OR has_table_privilege('rag_runtime', relation.oid, 'TRIGGER')
              OR has_table_privilege('rag_runtime', relation.oid, 'MAINTAIN')
          )
    ) THEN
        RAISE EXCEPTION 'Unexpected PUBLIC privileges already reach rag_runtime; audit grants before provisioning.';
    END IF;
    IF EXISTS (
        SELECT 1
        FROM pg_class sequence
        JOIN pg_namespace namespace ON namespace.oid = sequence.relnamespace
        JOIN pg_depend dependency
          ON dependency.classid = 'pg_class'::regclass
         AND dependency.objid = sequence.oid
         AND dependency.refclassid = 'pg_class'::regclass
         AND dependency.deptype IN ('a', 'i')
        JOIN pg_class relation ON relation.oid = dependency.refobjid
        WHERE namespace.nspname = 'chatbot'
          AND relation.relnamespace = 'chatbot'::regnamespace
          AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
          AND relation.relkind IN ('r', 'p')
          AND sequence.relkind = 'S'
          AND (
              has_sequence_privilege(runtime_oid, sequence.oid, 'USAGE')
              OR has_sequence_privilege(runtime_oid, sequence.oid, 'SELECT')
              OR has_sequence_privilege(runtime_oid, sequence.oid, 'UPDATE')
          )
    ) THEN
        RAISE EXCEPTION 'rag_runtime must not have USAGE, SELECT, or UPDATE privileges on RAG table sequences.';
    END IF;
    IF EXISTS (
        SELECT 1 FROM pg_roles grantee
        CROSS JOIN pg_class relation
        WHERE grantee.rolname IN ('anon', 'authenticated')
          AND relation.relnamespace = 'chatbot'::regnamespace
          AND relation.relname IN ('rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings')
          AND relation.relkind IN ('r', 'p')
          AND (
              has_table_privilege(grantee.oid, relation.oid, 'SELECT')
              OR has_any_column_privilege(grantee.oid, relation.oid, 'SELECT')
          )
    ) THEN
        RAISE EXCEPTION 'anon and authenticated must not have SELECT privileges on chatbot RAG tables.';
    END IF;
    IF EXISTS (SELECT 1 FROM pg_policies WHERE schemaname = 'chatbot' AND tablename IN (
        'rag_embedding_profiles', 'public_knowledge_documents', 'public_knowledge_embeddings'
    )) THEN
        RAISE EXCEPTION 'Review existing RLS policies before applying this proposal; none were present at audit time.';
    END IF;
END
$$;

DO $$
BEGIN
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO rag_runtime', current_database());
END
$$;
REVOKE ALL ON SCHEMA chatbot FROM rag_runtime;
REVOKE ALL ON SCHEMA extensions FROM rag_runtime;
REVOKE ALL ON TABLE
    chatbot.rag_embedding_profiles,
    chatbot.public_knowledge_documents,
    chatbot.public_knowledge_embeddings
FROM rag_runtime;
GRANT USAGE ON SCHEMA chatbot, extensions TO rag_runtime;

-- Only retrieval and policy predicate columns are visible to the runtime role.
GRANT SELECT (
    profile_key, provider, model, model_version, dimensions,
    distance_metric, input_format_version, query_format_version, document_format_version, status
) ON chatbot.rag_embedding_profiles TO rag_runtime;
GRANT SELECT (
    document_key, document_type, source_type, source_id, current_profile_key,
    is_eligible, index_status, embedding_input_hash, content_hash
) ON chatbot.public_knowledge_documents TO rag_runtime;
GRANT SELECT (
    document_key, profile_key, dimensions, embedding, embedding_input_hash, status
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
        SELECT 1 FROM chatbot.rag_embedding_profiles profile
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
        SELECT 1 FROM chatbot.rag_embedding_profiles profile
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
        SELECT 1 FROM chatbot.public_knowledge_documents document
        WHERE document.document_key = public_knowledge_embeddings.document_key
          AND document.is_eligible IS TRUE
          AND document.index_status = 'indexed'
          AND document.current_profile_key = public_knowledge_embeddings.profile_key
          AND document.embedding_input_hash = public_knowledge_embeddings.embedding_input_hash
    )
);

-- There are intentionally no INSERT, UPDATE, DELETE, TRUNCATE, sequence, anon, or authenticated grants.

COMMIT;
