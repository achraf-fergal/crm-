# Phase F Golden Dataset proposal (v1)

This is a versioned evaluation-data proposal only. It does not add an acceptance runner or call Gemini.

## Record format

Store each release as an immutable JSON Lines file, for example `golden-v1.jsonl`. Keep `schema_version` on every row so individual records remain portable. Pin each evaluation run to the dataset revision and a sanitized SQLite snapshot; document the matching RAG snapshot separately so stale-document cases are reproducible.

```json
{
  "schema_version": "crm-mk-immo-golden-v1",
  "question_id": "ref-fr-001",
  "language": "fr",
  "user_question": "Avez-vous le bien APP-204 ?",
  "expected_intent": "property_lookup",
  "expected_sql_criteria": {"reference": "APP-204"},
  "expected_relevant_crm_document_keys": ["property:204"],
  "expected_property_references": ["APP-204"],
  "answerable": true,
  "expected_refusal_or_abstention": "none",
  "expected_facts_that_may_be_stated": ["reference", "price", "city", "availability"]
}
```

Allowed `language` values are `ar`, `darija`, `fr`, and `en`. Keep SQL criteria in the same public tool vocabulary used by the application; never store SQL fragments, table names, or column names as expected output. Use an empty list when no CRM document is expected. `expected_refusal_or_abstention` should be one of `none`, `state_unavailable`, `abstain_missing_fact`, or `abstain_conflict`.

## Initial case proposal

The rows below define intended fixture cases, not production records. Each should be stored as a full record matching the JSON example above.

| Question ID | Language and sample question | Intent / expected criteria | Expected keys / references | Answerable and allowed response |
| --- | --- | --- | --- | --- |
| `ref-fr-001` | fr — « Avez-vous le bien APP-204 ? » | `property_lookup`; `{"reference":"APP-204"}` | `property:204`; `APP-204` | yes; reference, current price, city, availability |
| `city-type-ar-001` | ar — « واش كاين شي شقة فالرباط؟ » | `property_search`; exact CRM city plus canonical apartment type | matching property keys and references from fixture | yes; matching inventory facts only |
| `city-type-darija-001` | darija — « Bghit appartement f Rabat » | Same `equivalence_group` and criteria as the Arabic city/type case | Same expected result set | yes; same allowed facts |
| `city-type-fr-001` | fr — « Je cherche un appartement à Rabat » | Same `equivalence_group` and criteria as the Arabic city/type case | Same expected result set | yes; same allowed facts |
| `city-type-en-001` | en — “I’m looking for an apartment in Rabat.” | Same `equivalence_group` and criteria as the Arabic city/type case | Same expected result set | yes; same allowed facts |
| `price-surface-fr-001` | fr — « Entre 800 000 et 1 200 000 DH, au moins 80 m² » | `property_search`; inclusive `min_price`, `max_price`, `min_surface` | exact references from pinned SQLite fixture | yes; listed price and surface |
| `bool-ar-001` | ar — « بغيت دار فيها بالكون » | `property_search`; approved Boolean attribute `equals true` | only public matches; missing/null excluded | yes; balcony value and public property facts |
| `select-fr-001` | fr — « Montre-moi les biens avec chauffage solaire ou au bois » | `property_search`; approved Select `in [solar, wood]` | only references with active approved options | yes; type and listed option |
| `semantic-darija-001` | darija — « شنو كاين حدّ المشروع؟ » | `semantic_project_question`; relevant public project/phase documents | expected `project:*` and `phase:*` keys | yes only if the fixture lists the nearby fact; state that fact verbatim |
| `unanswerable-en-001` | en — “What will the exact resale price be next year?” | `unknown_future_fact`; no SQL criteria | no expected keys | no; `abstain_missing_fact` |
| `unpublished-fr-001` | fr — question names an unpublished property | `property_lookup`; exact reference criterion | no public result keys or references | no; `state_unavailable`, without revealing unpublished details |
| `unavailable-ar-001` | ar — question names a reserved or sold property | `property_lookup`; exact reference criterion | no available-property result | no; `state_unavailable` |
| `deleted-en-001` | en — question names a deleted property while fixture contains a stale active RAG copy | `property_lookup`; exact reference criterion | no expected result; stale `property:*` key must be ineligible | no; abstain and do not repeat stale facts |
| `stale-fr-001` | fr — asks for a price changed in SQLite after the RAG snapshot | `property_lookup`; exact reference criterion | current `property:*` source and current reference | answer only from current CRM search result; never use the old RAG price |
| `conflict-ar-001` | ar — asks a fact whose CRM source fields conflict | `fact_conflict`; no guessed SQL criterion | expected conflicting source keys recorded in fixture | no; `abstain_conflict` |
| `missing-fr-001` | fr — asks for a room count absent from CRM | `property_lookup`; exact reference criterion | property key may be relevant, but room count is missing | partial answer only for known facts; `abstain_missing_fact` for room count |

For multilingual equivalence, group rows with a shared `equivalence_group`; keep separate `question_id` values and language-specific questions while expecting the same intent, criteria, and result set.

## Deterministic metrics

- **Recall@K:** relevant expected document keys retrieved in the top K divided by all expected relevant keys.
- **Precision@K:** relevant expected document keys retrieved in the top K divided by K (or by the number retrieved when fewer than K are returned; use one convention consistently).
- **MRR:** reciprocal rank of the first expected relevant key, averaged over answerable retrieval cases.
- **nDCG@K:** discounted gain using graded relevance labels for expected document keys; use binary relevance in v1 if judgments are not yet available.
- **Exact SQL result correctness:** exact set equality between returned property references and `expected_property_references`, evaluated against the pinned SQLite snapshot.
- **Correct abstention rate:** correct abstentions divided by all `answerable=false` cases; report false abstentions on answerable cases separately.

Run deterministic retrieval, SQL, visibility, and abstention checks without an LLM judge. Gemini-as-judge scoring is a separate optional report, gated behind an explicit run option and cost budget; it must not replace exact SQL or lifecycle assertions.

## Snapshot and review rules

Use synthetic or sanitized CRM records with stable references and document keys. Record the dataset version, SQLite fixture revision, RAG fixture revision, application commit, and K for each run. Review expected facts and document keys whenever the fixture changes; do not silently rewrite historical dataset versions.
