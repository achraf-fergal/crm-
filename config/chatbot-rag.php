<?php

return [
    'connection' => 'pgsql_rag',

    /*
     * Candidate profile only. Dimensions and text templates remain pending
     * provider validation; creating this profile never sends a request.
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
