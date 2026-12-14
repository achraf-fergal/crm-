# Phase F.1 runner and queue readiness

## Deterministic Golden Dataset

Run `php artisan chatbot:rag:evaluate --dataset=golden-v1 --top-k=5 --json` against the sanitized SQLite test fixture. The JSONL rows live in `golden-v1.jsonl`; pinned RAG rankings live in `golden-v1-fixture.json`. The runner uses the public project, phase, and property search services, `SemanticRetrievalEvaluator`, and `RagCandidateRevalidationService`. It does not make Gemini or Supabase calls. It writes immutable reports under `storage/app/private/chatbot-rag-evaluations/` and compares only against a reviewed, revision-matched `baseline-golden-v1-reviewed.json`.

Binary ranking metrics exclude rows with no expected relevant document and all SQL-routed rows. Precision divides by K even when fewer than K candidates exist; absent ranks count as irrelevant. Exact SQL correctness compares property-reference sets case-sensitively. SQL abstention uses whether the selected public SQL service returned any rows, independently of property references. Correct and false abstention values measure deterministic result/evidence availability, not generated answer text or factual faithfulness.

`baseline-golden-v1-bootstrap-archive.json` preserves the superseded empty-corpus bootstrap for audit only. Missing, unreviewed, or revision-mismatched baselines are reported as `NO_BASELINE`; they cannot pass acceptance. The report marks `user_question`, `expected_refusal_or_abstention`, `expected_facts_that_may_be_stated`, and `equivalence_group` as metadata-only. It does not measure response correctness, language understanding, or faithfulness.

The reviewed v1.1 baseline is pinned in `baseline-golden-v1-reviewed.json` and is tied to the JSONL, sanitized SQLite document snapshot, RAG candidate fixture, and K=5. Its reviewed metrics are Recall@5 `0.6667`, Precision@5 `0.2000`, Hit Rate@5 `0.6667`, MRR `0.6667`, nDCG@5 `0.6667`, exact SQL property-reference accuracy `1.0000`, correct evidence-abstention `1.0000`, and false evidence-abstention `0.0000`. These values are deterministic fixture outcomes, not chatbot answer scores.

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
