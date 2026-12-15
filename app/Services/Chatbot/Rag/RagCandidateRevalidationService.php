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
        ], $this->revalidationResult($candidates)['eligible']);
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
        return $this->revalidationResult($candidates)['eligible'];
    }

    /**
     * Return safe per-candidate decisions for offline/live evaluation reports.
     * A current source hash is exposed only when the candidate is eligible.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return list<array{document_key: string|null, raw_rank: int, eligible_rank: int|null, indexed_content_hash: string|null, current_source_hash: string|null, similarity: float|null, eligible: bool, rejection_reason_code: string}>
     */
    public function evaluateCandidates(array $candidates): array
    {
        return $this->revalidationResult($candidates)['decisions'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array{document_key: string, document_type: string, source_type: string, source_id: int, similarity: float, title: string|null, content: string}>
     */
    private function revalidationResult(array $candidates): array
    {
        $validated = [];
        $decisions = [];
        $seenSources = [];
        try {
            foreach (array_values($candidates) as $index => $candidate) {
                $rawDocumentKey = is_array($candidate) ? ($candidate['document_key'] ?? null) : null;
                $documentKey = is_string($rawDocumentKey) && preg_match('/\A(project|phase|property):[1-9][0-9]*\z/', $rawDocumentKey) === 1
                    ? $rawDocumentKey
                    : null;
                $rawIndexedHash = is_array($candidate) ? ($candidate['content_hash'] ?? null) : null;
                $indexedHash = is_string($rawIndexedHash) && preg_match('/\A[a-f0-9]{64}\z/', $rawIndexedHash) === 1
                    ? $rawIndexedHash
                    : null;
                $rawSimilarity = is_array($candidate) ? ($candidate['similarity'] ?? null) : null;
                $similarity = (is_int($rawSimilarity) || is_float($rawSimilarity)) && is_finite((float) $rawSimilarity)
                    && $rawSimilarity >= -1 && $rawSimilarity <= 1 ? (float) $rawSimilarity : null;
                $rawRank = is_array($candidate) && is_int($candidate['raw_rank'] ?? null) && $candidate['raw_rank'] > 0
                    ? $candidate['raw_rank']
                    : $index + 1;
                $reason = 'invalid_candidate';
                $currentHash = null;
                $eligibleRank = null;

                if (! is_array($candidate)) {
                    $decisions[] = $this->decision($documentKey, $rawRank, $eligibleRank, $indexedHash, $currentHash, $similarity, $reason);

                    continue;
                }

                $documentKey = $candidate['document_key'] ?? null;
                if (! is_string($documentKey) || ! preg_match('/\A(project|phase|property):([1-9][0-9]*)\z/', $documentKey, $matches)) {
                    $decisions[] = $this->decision(null, $rawRank, null, $indexedHash, null, $similarity, 'invalid_candidate');

                    continue;
                }

                $sourceType = $matches[1];
                $sourceId = filter_var($matches[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $candidateSimilarity = $candidate['similarity'] ?? null;
                $candidateHash = $candidate['content_hash'] ?? null;
                if ($sourceId === false || ($candidate['document_type'] ?? null) !== $sourceType
                    || ($candidate['source_type'] ?? null) !== $sourceType
                    || (int) ($candidate['source_id'] ?? 0) !== $sourceId) {
                    $decisions[] = $this->decision($documentKey, $rawRank, null, $indexedHash, null, $similarity, 'source_identity_mismatch');

                    continue;
                }
                if (! is_string($candidateHash) || ! preg_match('/\A[a-f0-9]{64}\z/', $candidateHash)) {
                    $decisions[] = $this->decision($documentKey, $rawRank, null, $indexedHash, null, $similarity, 'invalid_content_hash');

                    continue;
                }
                if ((! is_int($candidateSimilarity) && ! is_float($candidateSimilarity))
                    || ! is_finite((float) $candidateSimilarity) || $candidateSimilarity < -1 || $candidateSimilarity > 1) {
                    $decisions[] = $this->decision($documentKey, $rawRank, null, $indexedHash, null, $similarity, 'invalid_candidate');

                    continue;
                }

                $sourceIdentity = $sourceType.':'.$sourceId;
                if (isset($seenSources[$sourceIdentity])) {
                    $decisions[] = $this->decision($documentKey, $rawRank, null, $indexedHash, null, (float) $similarity, 'duplicate_source');

                    continue;
                }

                // buildForCandidate applies the authoritative SQLite publication/availability scopes.
                // Reuse that load instead of running a separate eligibility query for every candidate.
                $currentDocument = $this->documents->buildForCandidate($documentKey);
                if ($currentDocument === null) {
                    $decisions[] = $this->decision($documentKey, $rawRank, null, $indexedHash, null, $similarity, 'no_current_public_document');

                    continue;
                }
                if (! hash_equals($currentDocument['content_hash'], $candidateHash)) {
                    $decisions[] = $this->decision($documentKey, $rawRank, null, $indexedHash, null, $similarity, 'stale_content_hash');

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
                $eligibleRank = count($validated);
                $decisions[] = $this->decision($documentKey, $rawRank, $eligibleRank, $indexedHash, $currentDocument['content_hash'], (float) $similarity, 'eligible');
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

        return ['eligible' => $validated, 'decisions' => $decisions];
    }

    private function decision(?string $documentKey, int $rawRank, ?int $eligibleRank, ?string $indexedHash, ?string $currentHash, ?float $similarity, string $reason): array
    {
        return [
            'document_key' => $documentKey,
            'raw_rank' => $rawRank,
            'eligible_rank' => $eligibleRank,
            'indexed_content_hash' => $indexedHash,
            'current_source_hash' => $currentHash,
            'similarity' => $similarity,
            'eligible' => $reason === 'eligible',
            'rejection_reason_code' => $reason,
        ];
    }
}
