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
- Property, project, and phase observer callbacks implement `ShouldHandleEventsAfterCommit`; rolled-back SQLite transactions do not emit lifecycle jobs.
- Project and phase descendant refreshes, and attribute-wide refreshes, walk at most 100 IDs per job and enqueue one next page. A single HTTP request does not fan out one job per matching property.
- A worker must run continuously, for example `php artisan queue:work database --tries=3`. Check `failed_jobs`, `php artisan queue:failed`, application logs, and worker output for exhausted retries. Lifecycle refresh jobs retry three times.

## Profile and Railway requirements

- If no active, validated embedding profile exists, a lifecycle refresh records a notice and skips the RAG write. Activate the expected Gemini profile before relying on automatic indexing; an administrator can inspect profile state with the existing RAG profile validation and audit commands.
- Railway must run a queue worker service for `database` jobs. It must also run Laravel's scheduler, either through a scheduler service (`php artisan schedule:work`) or a cron service invoking `php artisan schedule:run` each minute. Setting `RAG_AUTO_SYNC_ENABLED=true` only registers scheduled work; it does not start either process.
- The repository does not contain Railway service definitions, so the presence of a Railway worker, scheduler, persistent SQLite storage, or their runtime health cannot be confirmed here. Configure and monitor those services separately; no deployment was performed.
- Keep the queue database durable and available to web and worker processes. Keep the CRM SQLite database on its configured persistent storage. Keep the RAG PostgreSQL credentials restricted to the existing runtime role.

No migration was added or modified for this lifecycle change.
