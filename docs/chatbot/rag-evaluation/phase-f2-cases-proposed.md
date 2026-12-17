# Phase F.2 proposed cases (Human Review Required)

> **Status: `unreviewed`** — Dataset version `phase-f2-proposed-v1`. All proposed queries, `expected_relevant_crm_document_keys`, and binary relevance labels (`1` = relevant in `GoldenDatasetMetrics`) are **unreviewed proposals** grounded in the current 15-document SQLite public snapshot (`corpus_sha256: 1caed48256db9d94006af4485ded59677793ca6640ec8ac6808d5f9352d0b853`). None are approved until a human reviewer explicitly confirms them.

## Semantic retrieval cases (binary relevance `1`, `unreviewed`)

| Case ID | Lang | Mode | Proposed Query Text | Expected `document_key` (in corpus) | Relevance (`GoldenDatasetMetrics`) | Additional Candidate (for human decision) | Evidence from Current Indexed Document | Review Status |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `PUB-AR-01` | `ar` | `semantic` | أبحث عن فيلا حديثة مع حديقة ومسبح خاص في مراكش | `["property:3"]` (`BIEN-003`, in corpus) | `1` (binary) | `phase:2` (partial: Marrakech, villas & jardins, no pool) | `Villa V01`, `Marrakech`, `Tranche B`: « Villa moderne isolée avec jardin et piscine privée. » | `unreviewed` |
| `PUB-DAR-01` | `darija` | `semantic` | بغيت شقة فيها بالكون مطل على البحر في طنجة | `["property:15"]` (`BIEN-015`, in corpus) | `1` (binary) | — | `Appartement A501`, `Tanger`, `Tranche Mer`: « Appartement avec balcon vue mer, 5ème étage. » | `unreviewed` |
| `PUB-EN-01` | `en` | `semantic` | Which residence in Tangier has a sea view with duplexes and penthouses? | `["project:3"]` (`PRJ-003`, in corpus) | `1` (binary) | `property:13` (partial: penthouse vue mer in Tangier, no duplexes) | `Les Orangers de Tanger`, `Tanger`: « Résidence avec vue sur mer comprenant duplex et penthouse. » | `unreviewed` |
| `PUB-FR-01` | `fr` | `semantic` | Je cherche un bureau au 1er étage avec ascenseur à Casablanca. | `["property:9"]` (`BIEN-009`, in corpus) | `1` (binary) | — | `Bureau B101`, `Casablanca`, `Tranche 1`: « Bureau au 1er étage avec ascenseur et 3 bureaux cloisonnés. » | `unreviewed` |
| `PUB-FR-02` | `fr` | `semantic` | Quelle tranche à Tanger propose des espaces verts et une piscine commune ? | `["phase:6"]` (`TR-006`, in corpus) | `1` (binary) | `property:14` (partial: `Villa Jardin V301` mentions `accès piscine commune` in `Tranche Jardin`) | `Tranche Jardin`, `Les Orangers de Tanger`, `Tanger`: « Tranche avec espaces verts et piscine commune. » | `unreviewed` |
| `PUB-AR-02` | `ar` | `semantic` | هل يوجد بنتهاوس في الدار البيضاء مع تراس بمساحة 80 متر مربع ومسبح خاص؟ | `["property:7"]` (`BIEN-007`, in corpus) | `1` (binary) | — | `Penthouse P501`, `Casablanca`, `Tranche 1`: « Penthouse d'exception avec vue panoramique et piscine privée. » + `Surface terrasse: 80.00` | `unreviewed` |

## SQL routing cases (excluded from semantic retrieval metrics)

| Case ID | Lang | Mode | Proposed Query Text | Verified SQL Criteria & Output | Relevance Labels | Review Status |
| --- | --- | --- | --- | --- | --- | --- |
| `PUB-DAR-02` | `darija` | `SQL` | واش كاينة شي فيلا متوفرة فمراكش؟ | `{"exact_city":"Marrakech","property_type":"Villa"}` → `["BIEN-003"]` (existence check; service caps at 5 results and has no exact total count) | `not applicable` | `unreviewed` |
| `PUB-FR-PRICE-01` | `fr` | `SQL` | Quel est le prix actuel du bien BIEN-015 ? | `{"reference":"BIEN-015"}` → `["BIEN-015"]` (non-null price verified in SQLite) | `not applicable` | `unreviewed` |

> SQL cases are excluded from semantic retrieval metrics. Price queries must be resolved via exact-reference SQL because prices are intentionally omitted from RAG documents.
