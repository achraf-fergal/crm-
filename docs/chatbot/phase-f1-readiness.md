# Phase F.1 runner and queue readiness

## Deterministic Golden Dataset

Run `php artisan chatbot:rag:evaluate --dataset=golden-v2 --top-k=5 --json` from the populated synthetic SQLite feature fixture. The versioned schema lives in `golden-v2.jsonl`; offline candidate rankings live in `golden-v2-fixture.json`. The runner evaluates SQL result sets and exact property, project, and phase reference sets, then ranks pinned fixture candidates with `SemanticRetrievalEvaluator` and revalidates them against current SQLite documents. This is not live Supabase retrieval, live vector search, or Gemini generation. Reports name each measurement source and include the schema revision, dataset and fixture SHA-256 values, K, and exact case IDs.

Binary ranking metrics exclude rows with no expected relevant document and all SQL-routed rows. Precision divides by K even when fewer than K candidates exist; absent ranks count as irrelevant. Exact SQL correctness compares the expected entity reference sets case-sensitively. SQL result presence, retrieval emptiness, and evidence availability are recorded separately. No answer-abstention or answer-faithfulness metric is reported: `answerable`, expected facts, and expected refusal reasons remain metadata for a future generation evaluator.

`baseline-golden-v1-bootstrap-archive.json` preserves the superseded empty-corpus bootstrap for audit only. The v1 reviewed baseline is stale for v2 and returns `STALE_BASELINE`. Missing baseline returns `NO_BASELINE`; bootstrap or unreviewed baseline returns `NO_GO`; mismatched K or case IDs returns `INVALID_COMPARISON`. Only a reviewed, revision-matched baseline comparison with no regressions can return acceptance `GO`. A new v2 baseline has not been automatically approved.

The baseline `baseline-golden-v1-reviewed.json` remains an audited v1 artifact only. Dataset/schema/fixture updates require manual review before a new baseline can produce GO. Phase F.2 should wait for that review. Phase F.3 must add evaluation of generated Gemini responses, answer-level abstention, private/missing/conflicting facts, and faithfulness; this Phase F.1.1 runner does not do those checks.

## Queue and Railway readiness

- **Queue connection:** `QUEUE_CONNECTION` selects the driver; the checked-in fallback is `database`. Test configuration overrides this to `sync`.
- **Worker command:** run `php artisan queue:work database --tries=3 --timeout=60` when the deployed `QUEUE_CONNECTION` is `database`. The RAG refresh jobs set three tries with 10/30 second backoff. Neither RAG job declares its own timeout.
- **Queue retry window:** database queue `retry_after` defaults to 90 seconds (`DB_QUEUE_RETRY_AFTER` can override it). Keep the worker timeout below this value.
- **Embedding HTTP timeout:** semantic embedding search uses `chatbot-rag.semantic_search.embedding_timeout_seconds`, checked-in default 20 seconds. The embedding client also has a 60-second method default when called without the configured semantic-search timeout.
- **Failed jobs:** database UUID storage on the `failed_jobs` table is the checked-in fallback. RAG refresh jobs log the exhausted exception class and source key; Laravel stores failed jobs when the configured failed-job driver is enabled.
- **Scheduler:** schedule entries are registered in `routes/console.php`. A scheduler process must invoke `php artisan schedule:run` every minute; schedule registration alone does not execute them.
- **Automatic RAG sync:** `RAG_AUTO_SYNC_ENABLED` defaults to false in `config/chatbot-rag.php`. The deployed value was not inspected because environment files and secrets are out of scope.
- **SQLite persistence:** the checked-in default is `database/database.sqlite` (`DB_DATABASE` can override it). Railway needs a persistent volume mounted at the configured SQLite directory. Backups must cover the database and should be verified before upgrades.

For Railway, the safe initial model is one service/container with one persistent volume, running web, queue worker, and scheduler processes against the same SQLite file. Do not place a worker or scheduler on a separate service unless the platform provides a supported shared filesystem with SQLite locking semantics; independent local files would diverge. Keep automatic RAG sync disabled until shared-volume behavior and worker operations are reviewed. No Railway configuration was applied and no deployment was run.

## Acceptance status

The optional Gemini judge is not part of this deterministic milestone. Phase F.2 acceptance requires a reviewed populated-fixture baseline and does not follow from a `NO_BASELINE` test run.
