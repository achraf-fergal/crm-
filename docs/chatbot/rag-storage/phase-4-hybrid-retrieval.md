# Phase 4: Hybrid retrieval operations

The public assistant uses semantic search for descriptive discovery and the existing SQLite-backed SQL tools for exact criteria. `SearchPublicKnowledge` returns only current public descriptions rebuilt from SQLite. Semantic results do not establish price, availability, status, or exact numeric matches.

## Manual live pilot

Run this small pilot only after the local focused tests pass. It uses the already indexed documents and makes query-time Gemini embedding requests; it does not run indexing or generate document embeddings.

1. In the public chatbot, ask in Arabic for a project with a quiet, family-friendly atmosphere. Confirm the answer is Arabic and any descriptive facts match current CRM data.
2. Ask in French about the description or setting of a published project or phase. Confirm the answer is French.
3. Ask in English for a property feature described in CRM. Confirm the answer is English and the property is still eligible.
4. Ask for an exact price or price ceiling. Confirm the assistant uses the SQL property search and reports only the current SQLite value.
5. Ask about a sold or otherwise unavailable property. Confirm it is not presented as an available result.
6. In a local environment only, temporarily make the runtime RAG connection unavailable, clear Laravel's config cache, and repeat a descriptive query and an exact SQL query. Confirm semantic failure is not reported as “no matches” and the SQL query still works. Restore the runtime settings immediately and clear config cache again.

For a direct semantic retrieval smoke check (which does not exercise assistant tool routing), run:

```powershell
php artisan chatbot:rag:search "A quiet residential project with a garden" --limit=3
```

Record the questions and observed results. Mocked automated tests do not establish multilingual retrieval quality; that requires this live pilot.

## Automatic reconciliation

`RAG_AUTO_SYNC_ENABLED` remains unchanged and defaults to `false`. Keep automatic reconciliation disabled during Phase 4 validation. After the pilot is accepted, an operator may explicitly enable it in the deployment environment; Laravel's scheduler must also be running for scheduled reconciliation to execute. This change does not enable scheduling or perform synchronization.
