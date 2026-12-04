<?php

namespace App\Services\Chatbot\Rag;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;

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
        $validated = [];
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

            $eligible = match ($sourceType) {
                'project' => Project::query()->published()->whereKey($sourceId)->exists(),
                'phase' => Phase::query()->published()->whereKey($sourceId)->exists(),
                'property' => Property::query()->published()->available()->whereKey($sourceId)->exists(),
            };
            if (! $eligible) {
                continue;
            }

            $currentDocument = $this->documents->buildForCandidate($documentKey);
            if ($currentDocument === null || ! hash_equals($currentDocument['content_hash'], $candidateHash)) {
                continue;
            }

            $validated[] = [
                'document_key' => $documentKey,
                'document_type' => $sourceType,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'similarity' => (float) $similarity,
            ];
        }

        return $validated;
    }
}
