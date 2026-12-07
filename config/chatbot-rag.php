<?php

return [
    'connection' => 'pgsql_rag',
    'runtime_connection' => 'pgsql_rag_runtime',
    'runtime_role' => 'rag_runtime',
    'automatic_sync' => [
        'enabled' => env('RAG_AUTO_SYNC_ENABLED', false),
    ],
    'semantic_search' => [
        'profile_key' => 'gemini-embedding-2-text-v1-1536',
        'top_k' => 5,
        'maximum_top_k' => 20,
        'maximum_query_characters' => 4000,
        'embedding_timeout_seconds' => 20,
    ],

    /*
     * Validated profile used for Gemini Embedding 2 semantic retrieval.
     * Runtime retrieval remains gated by explicit runtime credentials and
     * the restricted PostgreSQL role checks.
     */
    'gemini_embedding_2' => [
        'profile_key' => 'gemini-embedding-2-text-v1-1536',
        'provider' => 'gemini',
        'model' => 'gemini-embedding-2',
        'model_version' => 'stable',
        'dimensions' => 1536,
        'distance_metric' => 'cosine',
        'input_format_version' => 'gemini-embedding-2-text-v1',
        'query_format_version' => 'gemini-embedding-2-query-v1',
        'document_format_version' => 'gemini-embedding-2-document-v1',
    ],
];
