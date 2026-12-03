# Offline public RAG evaluation (Phase 3A.2)

This framework measures semantic ranking only. It does not call an embedding provider, read or write SQLite, connect to PostgreSQL/Supabase, or change production retrieval. The current database remains the source of truth.

## Versioned data

`dataset-v1.json` is a versioned golden set with 16 queries in French, Arabic, and English and a two-document corpus snapshot. Each query defines its relevant IDs and expected answer facts (or an explicit abstention reason) before vectors are generated. The corpus is explicitly marked as a **synthetic test fixture**, not a snapshot of current CRM records. Its values are limited to public examples already present in `PublicKnowledgeDocumentBuilderTest`; they must not be presented as live property facts. IDs follow the builder’s `project:<id>` / `property:<id>` shape, with fixture IDs fixed at `1`.

Phase information is embedded in a project document by the current builder, so phase questions are labelled `expected_search_type: phase` but map to `project:1`. The builder exposes a positive balcony characteristic, but does not encode whether it is private or common; those questions are deliberately labelled `retrieval_mode: abstain`. Price questions are labelled `retrieval_mode: sql`: the price is deliberately absent from this semantic fixture, but a production answer must obtain it from the SQLite-backed SQL search tool. SQL-routed queries are counted in the report and excluded from semantic ranking metrics; they are not treated as negative or abstention examples.

## Vector input and local run

Prepare a local JSON file (no provider call is made by the command):

```json
{
  "model": "the-model-used-to-produce-these-vectors",
  "dimension": 3,
  "input_format": "Embed the UTF-8 query string verbatim; embed each public_knowledge_document_v1 content string verbatim (no title/metadata concatenation).",
  "minimum_similarity": 0.72,
  "usage_metadata": null,
  "vectors": [
    {
      "question_id": "fr-project-name",
      "query": [1, 0, 0],
      "documents": [
        {"document_id": "project:1", "vector": [1, 0, 0]},
        {"document_id": "property:1", "vector": [0, 1, 0]}
      ]
    }
  ]
}
```

Include exactly one vector record for every `semantic` or `abstain` question, and exactly one vector for every corpus document in each record. SQL-routed questions must not have vector records. Missing and duplicate IDs, unknown questions/documents, incomplete document vectors, malformed/non-finite/zero vectors, and dimension mismatches fail the run; none are converted into empty search results. A completed vector ranking with no documents over the optional inclusive `minimum_similarity` threshold is an actual empty search result. Vectors may be simulated in tests. The threshold must be between -1 and 1 and is recorded in the report. Run:

```sh
php artisan chatbot:rag:evaluate --vectors=path/to/local-vectors.json --output=run-20261203.json
```

`--output` accepts a simple `.json` filename only; directory paths are rejected. Without it, the command chooses a timestamped filename.

The JSON report is written under `storage/app/private/chatbot-rag-evaluations/`. Reports include dataset/corpus versions and SHA-256 fingerprints, the vector-input fingerprint, model, dimension, verbatim input-format declaration, evaluation timestamp, total/semantic/SQL/positive/negative query counts, explicit missing-vector lists (empty for a successful strict run), empty retrieval result IDs, metrics, cosine scores/rankings, usage metadata and an explicit `actual_cost.status: unknown`. Existing report names are never replaced; stored JSON is read back and integrity-checked. No cost estimate is represented as a real charge.

## Metric definitions

For nonzero equal-dimension vectors `x` and `y`:

`cosine(x,y) = (Σᵢ xᵢ yᵢ) / (sqrt(Σᵢ xᵢ²) × sqrt(Σᵢ yᵢ²))`.

Invalid, empty, non-finite, zero-norm, or dimension-mismatched vectors throw an `InvalidArgumentException`. Documents are ordered by descending cosine score; exact ties break by ascending document ID. If fewer than five results exist, missing ranks count as non-relevant.

- **Top-1 Accuracy**: positive queries whose first result is relevant / positive queries.
- **Recall@k (k=3,5)**: mean over positive queries of relevant documents in top k / all relevant documents for that query. Queries with no relevant document are excluded.
- **Precision@5**: mean over evaluated semantic and abstention queries of relevant documents in returned top five / 5. SQL-routed queries are excluded because they do not use semantic retrieval. Short and empty lists use denominator 5; abstention queries contribute zero.
- **MRR@5**: mean over positive queries of `1 / rank` of the first relevant result in top five, or zero if none.
- **Negative empty-result accuracy**: negative queries returning no documents / negative queries. Reported as an additional abstention diagnostic.

For any positive-only metric with no positive queries, the result is `0`. Negative questions are counted separately and are excluded from Top-1, Recall, and MRR denominators.
