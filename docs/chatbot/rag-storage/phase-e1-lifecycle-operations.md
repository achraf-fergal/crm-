# Phase E.1 RAG lifecycle operations

CRM data remains authoritative in SQLite. Lifecycle jobs read the committed SQLite records and write only RAG documents and vectors to the configured `pgsql_rag` connection.

## Registration and scheduling

- `PropertyRagObserver`, `ProjectRagObserver`, and `PhaseRagObserver` are registered explicitly in `AppServiceProvider::boot()`.
- The `chatbot:rag:sync` and `chatbot:rag:embed` commands are auto-discovered from `app/Console/Commands` by Laravel 12.
- `routes/console.php` registers `RagSynchronizationSchedule`. Automatic sync stays disabled unless `RAG_AUTO_SYNC_ENABLED=true`.
- When enabled, full reconciliation runs hourly and the bounded embedding queue runs every five minutes. The full scan is a repair mechanism; model observers enqueue changes as they commit.

## Queue and transaction behavior

- The default queue connection is `database` (`QUEUE_CONNECTION=database`). The jobs table migration must be applied to the CRM database.
- Lifecycle dispatches explicitly use the database queue and `afterCommit()`. The queue connection's `after_commit=false` setting does not override those dispatch-level settings.
- Observer callbacks capture deletion descendants before SQLite cascades remove them; all RAG jobs dispatch with `afterCommit()`, so rolled-back transactions do not emit lifecycle jobs.
- Project and phase descendant refreshes, and attribute-wide refreshes, walk at most 100 IDs per job and enqueue one next page. A single HTTP request does not fan out one job per matching property.
- A worker must run continuously, for example `php artisan queue:work database --tries=3`. Check `failed_jobs`, `php artisan queue:failed`, application logs, and worker output for exhausted retries. Lifecycle refresh jobs retry three times.

## Profile and Railway requirements

- If no active, validated embedding profile exists, a lifecycle refresh fails explicitly and enters Laravel's bounded retry flow; it never reports success or marks a document indexed without a matching indexed embedding. Jobs retry three times with 10- and 30-second backoff, then appear in `failed_jobs` and application logs. Activate the expected Gemini profile before relying on automatic indexing; an administrator can inspect profile state with the existing RAG profile validation and audit commands.
- Railway must run a queue worker for `database` jobs and Laravel's scheduler (`php artisan schedule:work`, or `schedule:run` once per minute). Setting `RAG_AUTO_SYNC_ENABLED=true` only registers scheduled work; it does not start either process.
- The repository has no Railway service definitions. The current deployment topology, volume mounts, and runtime health cannot be confirmed here. The reported single web service and ephemeral SQLite filesystem are not sufficient for reliable queue and CRM persistence.
- Railway design recommendation only: keep one service and run the web server, one queue worker, and one scheduler under a process supervisor. Mount one persistent volume at the CRM SQLite database path so web, worker, and scheduler all see the same database and queue tables. Configure Railpack/runtime PHP to satisfy `composer.json` (`PHP ^8.3` and `ext-zip`). The supervisor should forward termination signals, restart failed processes, and expose their logs; run only one scheduler instance. Keep RAG PostgreSQL credentials restricted to the existing runtime role.
- Do not split the worker or scheduler into separate services unless they share the same persistent SQLite volume and database path. This recommendation was documented only; no Railway configuration or deployment was changed.

No migration was added or modified for this lifecycle change.
