# Phase 3B — RAG storage architecture proposal

**Status: design only.** This document proposes a derived semantic index in Supabase PostgreSQL. It creates no schema, table, extension, migration, or data. SQLite remains the CRM source of truth. Supabase stores only public retrieval material and embeddings; it never becomes authoritative for prices, availability, status, or exact property facts.

## 1. Responsibilities and retrieval flow

1. Laravel reads eligible public records from SQLite through the existing `PublicKnowledgeDocumentBuilder`.
2. A future sync worker compares the deterministic public-document snapshot with the current RAG snapshot and writes only changes to the dedicated `pgsql_rag` connection.
3. Semantic search uses a query embedding from the same embedding profile and returns document IDs, text and public metadata as candidate context.
4. Before context is used, Laravel rechecks current publication/availability eligibility against SQLite. Exact prices, availability, statuses and other exact business facts continue to come from the existing SQLite SQL tools.
5. The assistant composes the response in the visitor’s language. The RAG store does not set or change that language policy.

The conversation provider and embedding provider are separate settings. The embedding profile must name the provider/model actually used; a Gemini conversation model does not imply Gemini embeddings.

## 2. Proposed logical storage

Use a private schema such as `chatbot`, not exposed to the Supabase Data API. Keep one canonical copy of each concern and use foreign keys between the logical records.

| Relation | Responsibility and key fields |
| --- | --- |
| `rag_documents` | Stable head keyed by `document_key`; `document_type`, `source_type`, `source_id`, `current_version`, `is_active`, `sync_state`, `last_seen_run_id`, `synced_at`, and a sanitized last error code. `is_active` means eligible for RAG retrieval only; it is not the CRM availability/status source. |
| `rag_document_versions` | Immutable version snapshots keyed by `(document_key, version)`: `title`, exact `content`, allowlisted `public_metadata` (`jsonb`), `document_hash`, `embedding_input_hash`, builder/content-format version, and creation time. |
| `rag_embedding_profiles` | One row per immutable embedding space: provider, model identifier, dimension, distance metric, document input-format version, request/task options that can affect vectors, and a stable profile fingerprint. |
| `rag_embeddings` | Vector material keyed by `(document_key, embedding_input_hash, profile_id)`, with `embedding vector(D)` and generation timestamp. This key allows a metadata-only document revision to reuse an embedding when the exact embedding input is unchanged. |
| `rag_sync_runs` | Optional run ledger: run UUID, start/end time, status, source snapshot hash, scanned/upserted/deactivated/error counts. Store codes and identifiers, not raw document text or exception messages. |

`D` is intentionally a placeholder. A normal pgvector `vector(D)` column supports one fixed dimension. If two profiles with different dimensions must coexist, choose separate typed embedding tables/indexes or a verified untyped-vector plus profile-specific expression-index design; do not silently mix spaces in one HNSW index.

### Document identity and version rules

- Keep the current builder identities `project:<id>` and `property:<id>`. Phase content is currently embedded in its project document, so do not create `phase:<id>` rows unless a later builder design makes a phase independently retrievable.
- A new key creates a head, first version, and embedding for the selected profile.
- Compare the whole-document hash to detect a public document version change. Compute a separate `embedding_input_hash = SHA-256(input_format_version || exact UTF-8 content bytes)` over only the string actually embedded. Do not concatenate title or metadata unless a new input-format version explicitly defines that behavior.
- If only metadata changes while `embedding_input_hash` stays equal, write a document version but reuse the vector. If embedded text changes, generate a new vector. Existing `content_hash` from the builder remains useful for document-level change detection; it is not a substitute for this narrower hash.
- A model, dimension, preprocessing, or embedding-task change creates a new immutable profile. Re-embed under that profile and switch the active profile only after the corpus is complete and validated.
- A document missing from a **completed full snapshot**, or no longer eligible, becomes inactive before it can be returned. A failed or partial run must never deactivate records. Decide later whether inactive text/vector versions are retained for audit or purged under a retention policy.

## 3. pgvector and query strategy

- Start with exact cosine-distance search as the correctness and recall baseline. The current fixture has only two documents, and the real corpus volume is not benchmarked.
- If measured corpus size and latency justify approximate search, use pgvector `vector(D)` with cosine ordering (`<=>`) and an HNSW index using the cosine operator class. HNSW can be built before the table is populated and is generally recommended over IVFFlat for changing datasets, but it trades exact recall for speed and uses more memory. Validate recall against the exact baseline before enabling it. [Supabase vector-index guidance](https://supabase.com/docs/guides/ai/vector-indexes), [pgvector index and operator reference](https://github.com/pgvector/pgvector).
- Do not choose `D`, HNSW `m`, `ef_construction`, `ef_search`, or a similarity threshold in this phase. Begin future tuning from extension defaults, measure latency and Recall@k on the versioned evaluation set plus an approved representative public corpus, then record chosen settings with the profile/run metadata.
- Supabase documents a 2,000-dimension limit for the standard `vector` type with pgvector 0.7 and later, with other types such as `halfvec` having different limits. Confirm the deployed extension version and model output dimension before choosing a column type; 1,536 is not presumed. [Supabase vector index limits](https://supabase.com/docs/guides/ai/vector-indexes), [pgvector README](https://github.com/pgvector/pgvector).
- Keep B-tree indexes for stable lookups (`document_key`, source identity, current version, profile ID, and active/sync state). Add HNSW only to the embedding relation. For filtered ANN queries, verify that profile/current/active filters do not reduce recall; pgvector supports iterative scans and partial indexes, but their settings must be measured for this corpus.
- Return a bounded top-k candidate set. Similarity is a retrieval signal, not a truth score. Validate the final exact fact through SQLite SQL tools.

## 4. Laravel synchronization and recovery

Use a Laravel service/command/job that explicitly reads via the default SQLite connection and writes via `DB::connection('pgsql_rag')`. Laravel supports named database connections; keep connection selection explicit at every write boundary. [Laravel 12 multiple database connections](https://laravel.com/docs/12.x/database#using-multiple-database-connections).

For the small current corpus, the simplest first implementation is a full deterministic reconciliation:

1. Build a complete public snapshot using `PublicKnowledgeDocumentBuilder`; compute a run UUID and source snapshot hash.
2. Validate document keys, allowlisted fields, hashes, profile and dimensions before any RAG write.
3. Upsert by stable document/version/profile keys. Unique constraints make retries idempotent. Skip embedding generation whenever the current input hash and profile already have a vector.
4. Only after every eligible row is processed successfully, finalize the run and deactivate keys not seen in that run. If any page/provider/database operation fails, mark the run failed and do not perform the unseen-row deactivation step.
5. Retry transient provider/database failures with bounded attempts and backoff. Store a safe error code and run/question/document IDs; keep the raw exception, request body, vector payload and credentials out of logs. Laravel queue retry/backoff behavior can support this when a queue driver is selected. [Laravel 12 queue retries](https://laravel.com/docs/12.x/queues#max-job-attempts-and-timeout).

SQLite and Supabase cannot share one atomic transaction. Use the run ledger and idempotent upserts to make retries safe; do not claim cross-database atomicity. If future scale requires incremental event delivery, evaluate a SQLite outbox in a separately approved change. This proposal does not add that table or any SQLite migration.

The builder currently emits published projects with published phases and published, available properties, while excluding price and non-allowlisted private property fields. Preserve those filters and allowlists. Never copy CRM prices, availability flags, internal notes, customer data, private documents, Maquette credentials, or tokens into RAG. Treat a sync as a derived public snapshot, not a new source of truth.

## 5. Isolation, privileges and logging

- Leave SQLite as `DB_CONNECTION` and the default Eloquent connection. Give RAG jobs only the explicit `pgsql_rag` connection. A RAG outage must not change CRM writes or convert RAG into a business-data fallback.
- Keep the RAG schema private and out of browser/client access. Prefer a dedicated backend Postgres role limited to `CONNECT`, schema `USAGE`, and the required table `SELECT`/`INSERT`/`UPDATE`/`DELETE` permissions. It must not create schemas/extensions, alter roles, or administer the database. If the Supabase Data API is enabled for this schema, apply and test RLS; secret/service-role keys bypass RLS and must remain server-side. [Supabase data security](https://supabase.com/docs/guides/database/secure-data), [Postgres roles](https://supabase.com/docs/guides/database/postgres/roles).
- Store connection secrets in the deployment secret manager/environment, never source control, reports, exceptions, or client code. Use TLS and the intended Supabase connection mode; do not log DSNs or query bindings containing credentials.
- Log run IDs, stable document keys, profile IDs, counts, durations and sanitized error codes. Do not log document content, full prompts, embeddings, passwords, API keys, or raw provider/database exception messages.
- A retrieved record is only public candidate context. Recheck its current eligibility in SQLite before use, and always call the existing SQLite SQL tools for current price, availability and status.

## 6. Future migration boundary

When schema creation is separately authorized, isolate RAG migrations in a dedicated path and invoke Laravel migrations explicitly with the `pgsql_rag` database connection. Review generated SQL and target schema before execution. Do not allow default `migrate` to create RAG objects in SQLite, and do not enable/alter the extension from application migrations without a separate decision. No migration or SQL DDL is part of this design task.

## 7. Decisions still open

1. Embedding provider and exact model (separate from Gemini conversation configuration).
2. Dimension `D`, vector data type, and whether multiple profiles need simultaneous storage.
3. Exact document input format version, normalization, and query input format.
4. Similarity metric and production cutoff/threshold.
5. Exact search versus HNSW activation point; HNSW parameters and recall/latency targets.
6. Top-k, language-specific evaluation coverage, and versioned representative public corpus.
7. Full reconciliation frequency versus a later approved SQLite outbox; retry limits and operational ownership.
8. Deactivation/purge retention for deleted or unpublished public material.
9. Supabase schema exposure, RLS policy (if applicable), dedicated database role and exact grants.
10. Migration ownership, rollback, index build procedure and maintenance window.

**Exit condition for the design:** agree these choices and review the security/grant plan before authorizing any Phase 3C schema or synchronization implementation. No benchmark result or production embedding quality is claimed here.
