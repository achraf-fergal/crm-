# Phase 4: Hybrid retrieval operations

The public assistant uses semantic retrieval for descriptive discovery and the existing SQLite-backed tools for exact criteria. `SearchPublicKnowledge` returns only public evidence rebuilt from current SQLite. Similarity ranks candidates; it does not prove facts or exact matches.

## Public chatbot pilot

Use these queries in the existing public chatbot. The final question is deliberately unsupported; the assistant must say the CRM does not specify it unless current public evidence says otherwise.

| Scenario | Query |
| --- | --- |
| Arabic descriptive project | `أبحث عن مشروع فيه مساحات خضراء ومسبح مشترك` |
| French project discovery | `Quels projets proposent une vue sur mer ?` |
| English property discovery | `Find a penthouse with a sea view` |
| Exact SQL price | `Quel est le prix actuel de BIEN-013 ?` |
| Current availability | `هل العقار BIEN-013 ما زال متاحًا؟` |
| Unsupported fact / abstention | `Does this residence contain a private hospital?` |

Check the response language, current SQLite evidence, SQL routing for exact price and availability, and abstention on the unsupported hospital question. Do not infer facts from semantic rank or similarity. Test a sold or unavailable property as a separate availability case.

For the failure scenario, in a local environment only, temporarily make the runtime RAG connection unavailable, clear Laravel's config cache, and repeat a descriptive query and an exact SQL query. Confirm semantic failure is not reported as zero matches and SQL search remains usable. Restore the runtime settings immediately and clear the config cache again.

## Direct semantic retrieval only

These commands test candidate retrieval and SQLite revalidation. They do **not** test chatbot tool routing or Gemini answer behavior. Run them only with local runtime and embedding credentials configured. They make three query-time embedding calls total and do not generate document embeddings:

```powershell
php artisan chatbot:rag:search "أبحث عن مشروع فيه مساحات خضراء ومسبح مشترك" --limit=3
php artisan chatbot:rag:search "Quels projets proposent une vue sur mer ?" --limit=3
php artisan chatbot:rag:search "Find a penthouse with a sea view" --limit=3
```

Record each returned document key and type, plus the `SQLite revalidation accepted N of M semantic candidates` count. Mocked automated tests do not establish multilingual retrieval quality; report live results separately.

## Automatic reconciliation

`RAG_AUTO_SYNC_ENABLED` remains unchanged and defaults to `false`. Keep automatic reconciliation disabled during Phase 4 validation. After the pilot is accepted, an operator may explicitly enable it in the deployment environment; Laravel's scheduler must also be running for scheduled reconciliation to execute. This phase does not enable scheduling or perform synchronization.
