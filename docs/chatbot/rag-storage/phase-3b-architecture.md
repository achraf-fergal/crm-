# Phase 3B — RAG storage architecture proposal

**Status: design only; Phase 3B.1 validation incorporated.** This document proposes a derived semantic index in Supabase PostgreSQL. It creates no schema, table, extension, migration, or data. SQLite remains the CRM source of truth. Supabase stores only public retrieval material and embeddings; it never becomes authoritative for prices, availability, status, or exact property facts.

## 1. Responsibilities and retrieval flow

1. Laravel reads eligible public records from SQLite through the existing `PublicKnowledgeDocumentBuilder`.
2. A future sync worker compares the deterministic public-document snapshot with the current RAG snapshot and writes only changes to the dedicated `pgsql_rag` connection.
3. Semantic search uses a query embedding from the same embedding profile and returns document IDs, versions, hashes and scores as candidate identifiers. Supabase text is never passed to the assistant as authoritative current content.
4. Laravel reloads the source row from SQLite using its public scope, reconstructs the current public document, and compares its version/hash with the candidate. Only a matching current document may be hydrated as context. A missing, unpublished, unavailable or changed source is discarded and scheduled for reconciliation. Exact prices, availability, statuses and other exact business facts continue to come from the existing SQLite SQL tools.
5. The assistant composes the response in the visitor’s language. The RAG store does not set or change that language policy. The current assistant prompt is French-only; that implementation mismatch must be corrected before multilingual RAG responses are enabled.

The conversation provider and embedding provider are separate settings. The embedding profile must name the provider/model actually used; a Gemini conversation model does not imply Gemini embeddings.

## 2. Proposed logical storage

Use a private schema such as `chatbot`, not exposed to the Supabase Data API. Keep one canonical copy of each concern and use foreign keys between the logical records.

| Relation | Responsibility and key fields |
| --- | --- |
| `rag_documents` | Stable identity registry keyed by `document_key`; `document_type`, `source_type`, `source_id`, and first-seen time. Keep CRM status/publication values out of this relation. Active membership is determined by the current complete snapshot, not an independently mutable per-row flag. |
| `rag_document_versions` | Immutable snapshot rows keyed by `(generation_id, document_key, version)`: `title`, exact `content`, allowlisted `public_metadata` (`jsonb`), `document_hash`, `embedding_input_hash`, builder/content-format version, and creation time. Only rows in `rag_sync_control.active_generation` are searchable. |
| `rag_embedding_profiles` | One row per immutable embedding space: provider, model identifier, dimension, distance metric, document input-format version, request/task options that can affect vectors, and a stable profile fingerprint. |
| `rag_embeddings` | Immutable vector material keyed by `(document_key, embedding_input_hash, profile_id)`, with `embedding vector(D)` and generation timestamp. This key allows a metadata-only document revision to reuse an embedding when the exact embedding input is unchanged. |
| `rag_sync_runs` | Run ledger: run UUID, monotonic fencing generation, start/end time, status, source snapshot hash, scanned/upserted/error counts. Store codes and identifiers, not raw document text or exception messages. |
| `rag_sync_control` | One control row containing the lease owner/expiry, current fencing generation and `active_generation`. It serializes publishers and gives readers one atomic pointer to the last complete snapshot. |

`D` is intentionally a placeholder. A normal pgvector `vector(D)` column supports one fixed dimension. If two profiles with different dimensions must coexist, choose separate typed embedding tables/indexes or a verified untyped-vector plus profile-specific expression-index design; do not silently mix spaces in one HNSW index.

### Document identity and phase granularity

The actual phase model has `id`, `project_id`, `reference` (unique), `name`, nullable `description`, `status`, `is_published`, `published_at` and timestamps. `Phase::published()` requires an active/published phase within its publication window and a project satisfying `Project::published()`. The public semantic fields are `reference`, `name` and `description`; `project_id` is relation context. Status/publication fields are eligibility gates only, not document text or public metadata.

Independent `phase:<id>` documents are justified. The current builder includes each published phase’s name, reference and full description inside one project document, while property documents contain only the phase name. Long projects can therefore dilute a phase-specific description, and no existing SQL tool returns phase detail. The new document gives each phase a focused retrieval unit while keeping a compact phase list in the project document.

Proposed phase document contract, using only model fields that exist:

- `document_key`: `phase:<id>`; `document_type` and `source_type`: `phase`; `source_id`: phase primary key; `source_reference`: `Phase.reference`; `title`: `Phase.name`.
- `content`: deterministic labeled UTF-8 lines: phase name, phase reference, parent project label and reference, parent project city, and phase description when non-null. Omit address because it is not required for phase identity/context. Apply the builder’s current `strip_tags`, trim and whitespace-collapse normalization to text values, preserve fixed line order, and never include `status`, `is_published`, `published_at`, timestamps, internal fields, or property availability.
- `metadata`: only `project_reference` and `city`, canonicalized using the builder’s current metadata rules. Phase reference remains in `content` and `source_reference`; no invented phase fields are added.
- Eligibility/relations: query `Phase::published()` and eager-load `project:id,reference,label,city`. This preserves the existing phase and parent-project publication scopes. A phase may be indexed even when it has no currently available properties; availability belongs to property SQL search.
- Hash/version: pass the resulting `document_type`, content and metadata through the same document-hash contract below. Introducing a new document type and changing project phase summaries requires a new builder/content-format version and a full snapshot generation.

Keep `project:<id>` and `property:<id>`. In the next builder format, project documents should retain phase names/references as an overview but move phase descriptions to `phase:<id>` documents to reduce repeated long text. Property documents may retain the phase name as immediate property context. Do not silently change the existing Phase 3A.1 builder in this design-only phase.

### Hash and exact embedding-input contracts

These hashes answer different questions and must not be substituted for one another:

1. **`document_hash`** detects a change to the canonical public document snapshot. To remain compatible with the existing builder’s `content_hash`, hash the exact UTF-8 bytes returned by `json_encode` over the ordered envelope `{document_version, document_type, content, metadata}` using `JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR`. Before encoding, recursively sort associative metadata keys; preserve list order. `content` is the builder output after its current per-value `strip_tags`/trim/whitespace normalization and final `trim`; line separators and labels are part of the bytes. The separate `document_key` identifies the source and is not in this existing hash envelope. The current builder does not hash `title` or `source_reference` as separate fields; their public values are already represented in `content`.
2. **`embedding_input_hash`** detects whether the exact document string sent for embedding changed. Provider input is `content` only, UTF-8 encoded verbatim after the builder’s declared normalizer. Do not prepend `title`, JSON metadata, locale, or a prompt. For an unambiguous hash envelope, use canonical JSON `{input_format_id: "public-knowledge-content-utf8-v1", content: <exact content>}` with the same JSON flags above, then SHA-256 those encoded bytes. The `input_format_id` is an explicit version label, not an extra string sent to the model. Query input is separately defined as the validated visitor query UTF-8 string verbatim (`visitor-query-utf8-v1`); no translation or metadata concatenation is part of embedding input.
3. **`profile_fingerprint`** identifies the vector space and request contract. SHA-256 canonical JSON containing a profile schema version, provider, exact model/revision identifier, dimension, document and query input-format IDs, preprocessing policy, provider task type/options that affect output, and distance metric. Sort object keys recursively, preserve list order, preserve numeric zero fractions, and use the same unescaped UTF-8 JSON flags. Do not include secrets, API keys, DSNs, or credentials.

Title is descriptive storage only; it is not separately prepended to the content sent to the model. Metadata affects `document_hash` and stored public facts, but not `embedding_input_hash` while metadata remains outside `content`. Thus a metadata-only change produces a new document version but can reuse the vector under the same profile. A changed content string or input-format ID requires a new vector. A profile change always selects a different vector key. Gemini Embedding 2 and any particular dimension remain unapproved until a real, representative evaluation is completed.

## 3. pgvector and query strategy

- Start with exact cosine-distance search as the correctness and recall baseline. The current fixture has only two documents, and the real corpus volume is not benchmarked.
- If measured corpus size and latency justify approximate search, use pgvector `vector(D)` with cosine ordering (`<=>`) and an HNSW index using the cosine operator class. HNSW can be built before the table is populated and is generally recommended over IVFFlat for changing datasets, but it trades exact recall for speed and uses more memory. Validate recall against the exact baseline before enabling it. [Supabase vector-index guidance](https://supabase.com/docs/guides/ai/vector-indexes), [pgvector index and operator reference](https://github.com/pgvector/pgvector).
- Do not choose `D`, HNSW `m`, `ef_construction`, `ef_search`, or a similarity threshold in this phase. Begin future tuning from extension defaults, measure latency and Recall@k on the versioned evaluation set plus an approved representative public corpus, then record chosen settings with the profile/run metadata.
- Supabase documents a 2,000-dimension limit for the standard `vector` type with pgvector 0.7 and later, with other types such as `halfvec` having different limits. Confirm the deployed extension version and model output dimension before choosing a column type; 1,536 is not presumed. [Supabase vector index limits](https://supabase.com/docs/guides/ai/vector-indexes), [pgvector README](https://github.com/pgvector/pgvector).
- Keep B-tree indexes for stable lookups (`document_key`, source identity, current version, profile ID, and active/sync state). Add HNSW only to the embedding relation. For filtered ANN queries, verify that profile/current/active filters do not reduce recall; pgvector supports iterative scans and partial indexes, but their settings must be measured for this corpus.
- Return a bounded top-k candidate set. Similarity is a retrieval signal, not a truth score. Validate the final exact fact through SQLite SQL tools.

## 4. Laravel synchronization and recovery

Use a Laravel service/command/job that reads the default SQLite connection and writes only through explicit `pgsql_rag`. Publish complete generations so readers see the previous complete snapshot or the next complete snapshot, never a partial reconciliation.

1. Acquire the singleton `rag_sync_control` lease in a short PostgreSQL transaction. Increment a monotonically increasing fencing generation and record owner/run ID and expiry. Lease renewal/release must compare both owner and generation; use an atomic conditional update.
2. Build and validate the complete eligible SQLite snapshot and its canonical hash. Never hold a PostgreSQL transaction open across SQLite reads or provider calls.
3. Stage immutable document versions tagged with the new generation. Validate identity, allowlists, hashes, profile and dimensions. Reuse vectors only for the idempotency key `(document_key, embedding_input_hash, profile_id)`.
4. Check the lease/fencing token before staging work and before publication. A stale worker may finish a provider request, but cannot activate its generation; unreachable staging rows can be cleaned after retention.
5. After all documents/vectors succeed, use one short transaction to compare-and-swap `active_generation`, conditional on current ownership and staged count/hash/completeness checks. Missing or unpublished sources disappear by omission. Never flip active state row by row.
6. On failure, lease loss or interruption, leave `active_generation` unchanged. Mark failure only if still the owner. Retry with a new generation, reusing persisted vectors and applying bounded retries/backoff. Log only safe codes and IDs.

Prefer a row lease with fencing for Supabase transaction-pooler connections. PostgreSQL session advisory locks last for the database session; transaction locks end at commit. A transaction pooler can assign a different backend per transaction, so session locks are unsuitable as a cross-request lease there. Confirm connection mode before considering advisory locks. [PostgreSQL 17 explicit locking](https://www.postgresql.org/docs/17/explicit-locking.html), [Supabase connection modes](https://supabase.com/docs/guides/database/connecting-to-postgres).

SQLite and Supabase cannot share an atomic transaction. The active-generation pointer gives atomic visibility only within Supabase. Re-read SQLite before hydrating every candidate; if source state changed during sync, reject it until a later complete generation. An outbox requires a separate approved change and is not part of this design.

Preserve the builder's published project/phase and published-and-available property filters and public-field allowlists. Never copy prices, availability flags, internal notes, customer data, private documents, Maquette credentials or tokens into RAG. The index is derived public material, never a source of truth.

## 5. Isolation, privileges and logging

- Keep SQLite as `DB_CONNECTION`; select `pgsql_rag` explicitly for RAG jobs. A RAG outage must not affect CRM writes or become a business-data fallback.
- Separate runtime DML from schema ownership. The backend role may connect, use the private schema, and receive only required table-level `SELECT`/`INSERT`/`UPDATE`/`DELETE` grants. It must not create schemas/tables/extensions, alter roles, or administer PostgreSQL.
- A separate migration-owner role owns the RAG schema/tables and is used only for a controlled, explicitly authorized migration. Keep its credentials out of runtime. The application role receives no ownership or DDL grants.
- Keep the schema private and out of browser/client access. If Supabase Data API exposure is later enabled, define and test grants and RLS first; secret/service-role keys stay server-side. [Supabase data security](https://supabase.com/docs/guides/database/secure-data), [Supabase Postgres roles](https://supabase.com/docs/guides/database/postgres/roles).
- Keep credentials in deployment secrets, use TLS, and do not log DSNs, credential-bearing bindings, content, prompts, vectors, passwords, API keys or raw provider/database exceptions. Log run IDs, fencing generations, keys, profile IDs, counts, durations and sanitized error codes.
- Treat retrieved rows as candidates. Recheck current SQLite eligibility and use SQL tools for exact prices, availability, status and business facts.

## 6. Hybrid retrieval, validation and abstention

Semantic retrieval finds fuzzy descriptive matches and candidate projects/phases/properties. It returns bounded IDs, versions, hashes and scores; similarity is not truth.

- Exact prices, availability, property status, room/surface criteria and structured characteristics go through existing SQLite `SearchAvailableProperties` / `PublicPropertySearchService`.
- Published project facts and available-property counts go through `SearchPublishedProjects` / `PublicProjectSearchService`.
- Reload each RAG candidate from SQLite under current public scopes and rebuild its canonical document. Properties use `Property::published()->available()`; projects/phases use `Project::published()` / `Phase::published()`. Compare format/version and `document_hash` before hydrating context. Never pass Supabase text as current context without this check.
- Discard missing, unpublished, unavailable or otherwise non-public sources. If still public but changed, discard the stale candidate, enqueue reconciliation, and use a fresh SQLite-built document only through an implemented rehydration path; otherwise use SQL tools. Never present stale text while sync is pending.
- No universal similarity cutoff is approved. Calibrate retrieval and abstention against the versioned multilingual evaluation set and representative public corpus. If no relevant current result exists, say it was not found; if results are ambiguous, ask one concise clarifying question. SQL takes precedence for exact facts.

Verified implementation dependencies before enabling this flow: the project search tool returns no phase detail; no phase-specific SQLite lookup tool/service exists; and the builder has no candidate-level rehydration API. Design and implement those read-only paths in a later phase before phase or stale candidates are used. Also, `PublicRealEstateAssistant::instructions()` currently mandates French replies; correct that policy before multilingual answers. These code gaps are recorded here without changing code.

## 7. Future migration boundary

When schema creation is separately authorized, isolate RAG migrations and invoke Laravel migrations explicitly with `pgsql_rag` and the migration-owner role. Review generated SQL and target schema. Do not let default `migrate` create RAG objects in SQLite or let application migrations enable/alter extensions without a separate decision. No DDL is part of this task.

## 8. Decisions and gates before Phase 3C

Open decisions:

1. Embedding provider/model revision, request options/task type and dimension; Gemini Embedding 2 and any dimension remain unapproved.
2. Final document/query input-format IDs and approval of the canonical hash contracts.
3. Exact search versus HNSW, vector type, index parameters, measured recall/latency targets, top-k and corpus size.
4. Retrieval/abstention calibration by language; no score cutoff is selected.
5. Lease duration/renewal, timeout, cleanup retention, and operational ownership.
6. Supabase connection mode, runtime DML grants, migration-owner process, private-schema/Data API policy and any RLS.
7. Read-only phase lookup and candidate rehydration design; multilingual assistant language-policy correction.
8. Reconciliation cadence, retry limits, monitoring/alert ownership, rollback and migration/index maintenance window.

Phase 3C may start only after these decisions are recorded, Phase 3A.2 evaluation supports the selected profile, phase lookup/rehydration dependencies have an approved implementation design, and the role/migration plan is reviewed. Phase 3C still needs separate explicit authorization before any schema, extension, migration, provider call or synchronization write. This document authorizes none of them.

**Validation boundary:** code/design review only. No tests, provider calls, Supabase connection or database writes were made.
