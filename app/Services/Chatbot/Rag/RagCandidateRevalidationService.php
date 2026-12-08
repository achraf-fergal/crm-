<?php

namespace App\Services\Chatbot\Rag;

use App\Services\Chatbot\ChatbotTurnDiagnostics;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use Throwable;

class RagCandidateRevalidationService
{
    public function __construct(private readonly PublicKnowledgeDocumentBuilder $documents) {}

    /**
     * Keep only candidates whose current SQLite source still satisfies the CRM's published/available scopes.
     * Supabase fields are treated as untrusted identifiers and never returned as facts.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array{document_key: string, document_type: string, source_type: string, source_id: int, similarity: float}>
     */
    public function filterEligible(array $candidates): array
    {
        return array_map(static fn (array $candidate): array => [
            'document_key' => $candidate['document_key'],
            'document_type' => $candidate['document_type'],
            'source_type' => $candidate['source_type'],
            'source_id' => $candidate['source_id'],
            'similarity' => $candidate['similarity'],
        ], $this->revalidatedEvidence($candidates));
    }

    /**
     * Return current public CRM evidence for semantic candidates. Text and hashes
     * come from SQLite, never from Supabase.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array{document_key: string, document_type: string, source_type: string, source_id: int, similarity: float, title: string|null, content: string}>
     */
    public function filterEligibleWithEvidence(array $candidates): array
    {
        return $this->revalidatedEvidence($candidates);
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array{document_key: string, document_type: string, source_type: string, source_id: int, similarity: float, title: string|null, content: string}>
     */
    private function revalidatedEvidence(array $candidates): array
    {
        $validated = [];
        $seenSources = [];
        try {
            foreach ($candidates as $candidate) {
                $documentKey = $candidate['document_key'] ?? null;
                if (! is_string($documentKey) || ! preg_match('/\A(project|phase|property):([1-9][0-9]*)\z/', $documentKey, $matches)) {
                    continue;
                }

                $sourceType = $matches[1];
                $sourceId = filter_var($matches[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $similarity = $candidate['similarity'] ?? null;
                $candidateHash = $candidate['content_hash'] ?? null;
                if ($sourceId === false || ($candidate['document_type'] ?? null) !== $sourceType
                    || ($candidate['source_type'] ?? null) !== $sourceType
                    || (int) ($candidate['source_id'] ?? 0) !== $sourceId
                    || ! is_string($candidateHash) || ! preg_match('/\A[a-f0-9]{64}\z/', $candidateHash)
                    || (! is_int($similarity) && ! is_float($similarity))
                    || ! is_finite((float) $similarity)) {
                    continue;
                }

                // buildForCandidate applies the authoritative SQLite publication/availability scopes.
                // Reuse that load instead of running a separate eligibility query for every candidate.
                $currentDocument = $this->documents->buildForCandidate($documentKey);
                if ($currentDocument === null || ! hash_equals($currentDocument['content_hash'], $candidateHash)) {
                    continue;
                }

                $sourceIdentity = $sourceType.':'.$sourceId;
                if (isset($seenSources[$sourceIdentity])) {
                    continue;
                }
                $seenSources[$sourceIdentity] = true;

                $validated[] = [
                    'document_key' => $documentKey,
                    'document_type' => $sourceType,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'similarity' => (float) $similarity,
                    'title' => $currentDocument['title'],
                    'content' => $currentDocument['content'],
                ];
            }
        } catch (Throwable $exception) {
            app(ChatbotTurnDiagnostics::class)->record('sqlite_revalidation', [
                'successful' => false,
                'candidate_count' => count($candidates),
                'accepted_count' => count($validated),
                'rejected_count' => max(0, count($candidates) - count($validated)),
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }

        app(ChatbotTurnDiagnostics::class)->record('sqlite_revalidation', [
            'successful' => true,
            'candidate_count' => count($candidates),
            'accepted_count' => count($validated),
            'rejected_count' => max(0, count($candidates) - count($validated)),
        ]);

        return $validated;
    }
}
