# Phase 4: Hybrid retrieval operations

The public assistant uses semantic retrieval for descriptive discovery and the existing SQLite-backed tools for exact criteria. `SearchPublicKnowledge` returns only public evidence rebuilt from current SQLite. Similarity ranks candidates; it does not prove facts or exact matches.

## Public chatbot pilot

Use these queries in the existing public chatbot. The hospital question is deliberately unsupported; the assistant must say the CRM does not specify it unless current public evidence says otherwise.

| Scenario | Query |
| --- | --- |
| Arabic descriptive project | `أبحث عن مشروع فيه مساحات خضراء ومسبح مشترك` |
| French descriptive project | `Quels projets proposent une vue sur mer ?` |
| English descriptive property | `Find a penthouse with a sea view` |
| Exact SQL price | `Quel est le prix actuel de BIEN-013 ?` |
| Availability | `هل العقار BIEN-013 ما زال متاحًا؟` |
| Unsupported information | `Does this residence contain a private hospital?` |
| Mixed criteria | `Find a sea-view penthouse with a minimum surface of 120 m²` |

Verify actual tool calls or tool results. Descriptive requests should use `SearchPublicKnowledge`; exact price, availability, and minimum surface must use SQL. Mixed questions should use both routes. Exact reference, city, project, and phase requests must use dedicated equality criteria and returned fields must equal the requested values. The existing general `search`, `city`, and project `reference` filters remain partial text matches. Check language and evidence support for every answer. Test a sold or unavailable property separately.

For the semantic-failure scenario, in a local environment only, make the runtime connection unavailable in an isolated test configuration. Confirm semantic search returns its safe unavailable state, exact SQL property search still returns current SQLite results, and the chatbot retains its ordinary response contract. Restore the original test configuration afterward. Do not alter real credentials or use the administrative connection as a fallback.

## Direct semantic retrieval only

These CLI commands test candidate retrieval and SQLite revalidation. They do **not** test chatbot tool selection or Gemini answer behavior. Run them only when the restricted runtime and Gemini embedding access are available. They use query-time embeddings and do not generate document embeddings:

```powershell
php artisan chatbot:rag:search "أبحث عن مشروع فيه مساحات خضراء ومسبح مشترك" --limit=3
php artisan chatbot:rag:search "Quels projets proposent une vue sur mer ?" --limit=3
php artisan chatbot:rag:search "Find a penthouse with a sea view" --limit=3
```

For each query, record returned document keys, types, similarity scores, SQLite accepted and rejected candidates, and whether the current SQLite evidence supports the requested description. Mocked tests do not establish multilingual retrieval quality.

## Automatic reconciliation

`RAG_AUTO_SYNC_ENABLED` remains unchanged and defaults to `false`. Keep reconciliation disabled during Phase 4 validation. After the live pilot is accepted, an operator may explicitly enable it in the deployment environment; Laravel's scheduler must also be running. This phase does not enable scheduling or perform synchronization.
