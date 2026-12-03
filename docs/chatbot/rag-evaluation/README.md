# Offline public RAG evaluation (Phase 3A.2)

This framework measures semantic ranking only. It does not call an embedding provider, read or write SQLite, connect to PostgreSQL/Supabase, or change production retrieval. The current database remains the source of truth.

## Versioned data

`dataset-v1.json` is the immutable legacy golden set: 16 queries in French, Arabic, and English over the former two-document fixture. It remains unchanged for reproducibility and is still the command default. Its phase questions point to `project:1`, because v1 predates independent phase documents.

`dataset-v2.json` represents `PublicKnowledgeDocumentBuilder` format version 2 with three independent documents: `project:1`, `phase:1`, and `property:1`. The corpus remains explicitly marked as a **synthetic evaluation fixture assembled from existing public test values**, not a snapshot of live CRM records. Fixture IDs are local labels and must never be treated as CRM IDs. The v2 project document contains only the published phase names and references; the full phase description lives in `phase:1`. Each v2 document stores the builder fields, version and content hash, and its `content` string matches the version 2 builder output.

Each dataset question has a fixed language, expected search type, relevant document IDs and expected facts. Gold labels use complete-answer coverage: a document is relevant when its content contains all facts needed for the expected answer. For fr-project-and-property, property:1 contains the property title, its project name, and its phase; project:1 and phase:1 each provide only part of that answer. The v2 label therefore points only to property:1; v1 remains unchanged. V2 includes a French, Arabic and English semantic question for each of project, phase and property retrieval. Phase questions point to `phase:1`; the mixed project/property question points only to `property:1` under the complete-answer criterion above. The balcony-scope questions remain negative **abstention cases** because the public CRM data does not state whether the balcony is private or shared. Exact price questions remain **SQL-routed**: price is deliberately absent from semantic content and must come from SQLite-backed property search. SQL questions are counted in reports but excluded from semantic ranking metrics. Semantic questions are positive retrieval cases; abstentions are evaluated as negative retrieval cases. These categories are distinct.

## Vector input and local run

Prepare a local JSON file (no provider call is made by the command):

```json
{
  "model": "the-model-used-to-produce-these-vectors",
  "dimension": 3,
  "input_format": "Embed each visitor query UTF-8 string verbatim; embed each public_knowledge_document_v2 content string verbatim after the builder normalizer (no title, metadata, locale, or prompt concatenation).",
  "minimum_similarity": 0.72,
  "usage_metadata": null,
  "vectors": [
    {
      "question_id": "fr-project-name",
      "query": [1, 0, 0],
      "documents": [
        {"document_id": "project:1", "vector": [1, 0, 0]},
        {"document_id": "phase:1", "vector": [0, 1, 0]},
        {"document_id": "property:1", "vector": [0, 0, 1]}
      ]
    }
  ]
}
```

Include exactly one vector record for every `semantic` or `abstain` question, and exactly one vector for every document in the selected corpus in each record. For v2 this means 13 query-vector records and three document vectors in each record; SQL-routed questions have no vector records. Missing and duplicate IDs, unknown questions/documents, incomplete document vectors, malformed/non-finite/zero vectors, and dimension mismatches fail the run; none are converted into empty search results. A completed vector ranking with no documents over the optional inclusive `minimum_similarity` threshold is an actual empty search result. Tests use simulated vectors; the CLI itself does not generate vectors or call providers. The threshold must be between -1 and 1 and is recorded in the report. Run the backward-compatible default or select v2 explicitly:

```sh
php artisan chatbot:rag:evaluate --vectors=path/to/local-vectors.json --output=run-20261203.json
php artisan chatbot:rag:evaluate --dataset=dataset-v2.json --vectors=path/to/v2-vectors.json --output=run-v2-20261203.json
```

`--output` accepts a simple `.json` filename only; directory paths are rejected. Without it, the command chooses a timestamped filename.

`--dataset` accepts only a versioned filename stored directly in `docs/chatbot/rag-evaluation/`; it defaults to `dataset-v1.json` and rejects paths and malformed/unknown fixtures. Copy `input_format` verbatim from the selected dataset into the local vector file. V1 and v2 declare different embedding input formats; the command rejects any value that does not exactly match the selected dataset. The JSON report is written under `storage/app/private/chatbot-rag-evaluations/`. Reports include the selected dataset filename, version and SHA-256 of the exact dataset file bytes, corpus fingerprint, vector-input fingerprint, model, dimension, verbatim input-format declaration, evaluation timestamp, total/semantic/SQL/positive/negative query counts, explicit missing-vector lists (empty for a successful strict run), empty retrieval result IDs, metrics, cosine scores/rankings, usage metadata and an explicit `actual_cost.status: unknown`. Existing report names are never replaced; stored JSON is read back and integrity-checked. No cost estimate is represented as a real charge.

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
