<?php

return [
    'ai' => [
        'provider' => env('CHATBOT_AI_PROVIDER', 'gemini'),
        'model' => env('CHATBOT_AI_MODEL'),
        'request_timeout_seconds' => (int) env('CHATBOT_AI_REQUEST_TIMEOUT_SECONDS', 30),
        'max_steps' => (int) env('CHATBOT_AI_MAX_STEPS', 3),
    ],

    'execution' => [
        'php_max_execution_seconds' => (int) env('CHATBOT_PHP_MAX_EXECUTION_SECONDS', 180),
    ],

    'diagnostics' => [
        'enabled' => (bool) env('CHATBOT_DIAGNOSTICS_ENABLED', false),
    ],

    'session' => [
        'ttl_minutes' => (int) env('CHATBOT_SESSION_TTL_MINUTES', 30),
    ],

    'property_search' => [
        'max_results' => (int) env('CHATBOT_PROPERTY_SEARCH_MAX_RESULTS', 5),

        'batch_size' => (int) env(
            'CHATBOT_PROPERTY_SEARCH_BATCH_SIZE',
            200
        ),
    ],

    'project_search' => [
        'max_results' => (int) env('CHATBOT_PROJECT_SEARCH_MAX_RESULTS', 5),
    ],
];
