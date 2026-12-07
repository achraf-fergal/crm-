# Phase 3F — Full indexing and automatic reconciliation

## Data and synchronization model

SQLite remains the source of truth for CRM data. The index builder emits only eligible, published project, phase, and available property descriptions. Prices, availability/status facts, and other transactional values stay on the SQLite-backed retrieval path; they are not answers inferred from embeddings.

`chatbot:rag:sync` compares eligible source documents with the RAG document registry using stable document keys and content/input hashes. An unchanged document keeps its indexed vector. A changed embedding input becomes pending and its old vector is cleared; ineligible or missing sources become inactive only after a successful unlimited full scan. An interrupted scan exits before stale-record deactivation. `chatbot:rag:embed` rebuilds each candidate from SQLite and validates its current profile, input hash, vector length, and finite numeric values before storage. These checks make reruns resumable and prevent a stale provider response from replacing the current vector.

The embedding command accepts at most 100 documents per run and 100 inputs per provider request. Its defaults are 100 and 10. Failed records are retried only when `--retry-failed` is explicitly supplied. Automatic scheduling does not retry failed records, avoiding an unbounded provider retry loop. PostgreSQL advisory locks serialize concurrent sync runs and concurrent embedding runs.

`--limit=0` is valid only with `--full-scan`. A full scan that finds no eligible source documents preserves existing eligible RAG records and returns failure by default. Use `--allow-empty-full-scan` only for an intentional empty-corpus cleanup after checking the source database. This override is not included in scheduled commands. Dry runs never deactivate records.

## Manual operation

Run the preflight before indexing. It checks the administrative and restricted runtime database configuration and the required schema, role, extension, and policy state. If it fails, resolve the reported setup/connectivity problem before invoking sync or embeddings.

```powershell
php artisan chatbot:rag:preflight
php artisan chatbot:rag:sync --limit=0 --chunk=100 --full-scan --dry-run
php artisan chatbot:rag:sync --limit=0 --chunk=100 --full-scan
php artisan chatbot:rag:embed --limit=100 --batch-size=10
```

The dry run reports the eligible source count without writing documents, but still requires the active profile from the configured RAG database. Run the full sync after reviewing the dry-run count. Repeat the bounded embedding command until no pending documents remain. To retry known provider failures, run a bounded manual command with `--retry-failed` after reviewing the cause:

```powershell
php artisan chatbot:rag:embed --limit=100 --batch-size=10 --retry-failed
```

Do not enable embeddings until the preflight and the active embedding profile checks succeed. The scheduled embedding task can call Gemini and incur provider usage.

## Opt-in automatic reconciliation

Automatic jobs are disabled by default. Enable them in the application environment only after manual preflight and a reviewed initial full sync:

```ini
RAG_AUTO_SYNC_ENABLED=true
```

Refresh Laravel's configuration after changing the environment:

```powershell
php artisan config:clear
```

The scheduler performs a complete source reconciliation hourly and processes up to 100 pending embeddings in batches of 10 every five minutes. The scheduler uses overlap locks, and the database commands also use PostgreSQL advisory locks. Failed embeddings remain failed until a deliberate manual retry. Keep the regular Laravel scheduler running:

```powershell
php artisan schedule:work
```

On a server, configure the platform's standard once-per-minute `php artisan schedule:run` task instead of running `schedule:work` as a service. Set `RAG_AUTO_SYNC_ENABLED=false` to disable both scheduled RAG commands.

## Operational verification

After preflight succeeds, run `php artisan chatbot:rag:audit` for a read-only comparison of eligible SQLite sources against Supabase document and embedding counts, current profile/hash matches, and vector dimensions. It does not select or print stored vector values. A failed audit exits unsuccessfully and does not change or repair records. Never treat an unavailable Supabase connection as an empty index: its counts and policies are unknown until a successful live check.

This phase does not add observers: several existing CRM write paths use bulk/query-builder operations that bypass model observers. Periodic full reconciliation covers those paths without duplicating indexing logic across controllers. It does not add semantic chatbot integration or change the SQL/SQLite handling of prices and status facts.
