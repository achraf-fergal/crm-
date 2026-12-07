<?php

namespace App\Console\Commands;

use App\Models\Rag\PublicKnowledgeDocument;
use App\Models\Rag\RagEmbeddingProfile;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\Rag\RagDocumentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ChatbotRagSync extends Command
{
    protected $signature = 'chatbot:rag:sync
                            {--limit=3 : Maximum number of eligible documents; use 0 only with --full-scan}
                            {--chunk=100 : SQLite source scan chunk size}
                            {--dry-run : Report eligible documents without writing}
                            {--retry-failed : Reset failed documents with unchanged input to pending}
                            {--full-scan : Deactivate stale documents only after a complete unlimited scan}
                            {--allow-empty-full-scan : Allow an intentional empty full scan to deactivate existing documents}';

    protected $description = 'Synchronize eligible public CRM documents into the RAG store.';

    public function handle(PublicKnowledgeDocumentBuilder $builder, RagDocumentService $documents): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        $chunkSize = filter_var($this->option('chunk'), FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 0 || $chunkSize === false || $chunkSize < 1) {
            $this->error('The limit must be nonnegative and chunk size must be positive.');

            return self::INVALID;
        }
        if ($limit === 0 && ! $this->option('full-scan')) {
            $this->error('A zero limit requires --full-scan.');

            return self::INVALID;
        }
        if ($this->option('full-scan') && $limit !== 0) {
            $this->error('A full scan requires --limit=0; stale documents will not be deactivated.');

            return self::INVALID;
        }
        if ($this->option('allow-empty-full-scan') && ! $this->option('full-scan')) {
            $this->error('--allow-empty-full-scan requires --full-scan.');

            return self::INVALID;
        }

        $profile = RagEmbeddingProfile::query()
            ->where('status', 'active')
            ->orderByDesc('updated_at')
            ->first();
        if (! $profile) {
            $this->error('No active RAG embedding profile is available.');

            return self::FAILURE;
        }

        $syncRunId = (string) Str::uuid();
        $connection = DB::connection(config('chatbot-rag.connection', 'pgsql_rag'));
        $advisoryLockHeld = false;
        if ($connection->getDriverName() === 'pgsql') {
            $advisoryLockHeld = (bool) $connection->selectOne(
                'SELECT pg_try_advisory_lock(hashtext(?)) AS locked',
                ['chatbot-rag-document-sync'],
            )->locked;
            if (! $advisoryLockHeld) {
                $this->error('Another RAG document synchronization is running.');

                return self::FAILURE;
            }
        }

        $counts = ['project' => 0, 'phase' => 0, 'property' => 0];
        $processed = 0;
        $failures = 0;
        $deactivated = 0;
        $emptyScanBlocked = false;

        try {
            foreach ($builder->iterateEligibleDocuments($chunkSize) as $candidate) {
                if ($limit > 0 && $processed >= $limit) {
                    break;
                }
                $processed++;
                $counts[$candidate['document_type']]++;

                if ($this->option('dry-run')) {
                    continue;
                }

                try {
                    $documents->upsertCurrentCandidate(
                        $candidate['document_key'],
                        $profile->profile_key,
                        (bool) $this->option('retry-failed'),
                        $syncRunId,
                    );
                } catch (Throwable $exception) {
                    $failures++;
                    $this->warn('A document was skipped because synchronization failed ('.$exception::class.').');
                }
            }

            if (
                $this->option('full-scan')
                && ! $this->option('dry-run')
                && $failures === 0
                && $processed === 0
                && ! $this->option('allow-empty-full-scan')
                && PublicKnowledgeDocument::query()->where('is_eligible', true)->exists()
            ) {
                $emptyScanBlocked = true;
                $this->warn('Empty full scan blocked; existing eligible RAG documents were preserved. Use --allow-empty-full-scan only for an intentional empty-corpus deactivation.');
            }

            if ($this->option('full-scan') && ! $this->option('dry-run') && $failures === 0 && ! $emptyScanBlocked) {
                PublicKnowledgeDocument::query()
                    ->where('is_eligible', true)
                    ->where(function ($query) use ($syncRunId): void {
                        $query->whereNull('last_sync_run_id')->orWhere('last_sync_run_id', '<>', $syncRunId);
                    })
                    ->orderBy('document_key')
                    ->lazyById($chunkSize, 'document_key', 'document_key')
                    ->each(function (PublicKnowledgeDocument $document) use ($documents, &$deactivated): void {
                        $deactivated += (int) $documents->markInactive($document->document_key);
                    });
            }
        } finally {
            if ($advisoryLockHeld) {
                $connection->selectOne('SELECT pg_advisory_unlock(hashtext(?)) AS unlocked', ['chatbot-rag-document-sync']);
            }
        }

        $mode = $this->option('dry-run') ? 'Dry run' : 'Synced';
        $this->line(sprintf(
            '%s %d documents (project %d, phase %d, property %d); inactive %d; failures %d.',
            $mode,
            $processed,
            $counts['project'],
            $counts['phase'],
            $counts['property'],
            $deactivated,
            $failures,
        ));

        return $failures === 0 && ! $emptyScanBlocked ? self::SUCCESS : self::FAILURE;
    }
}
