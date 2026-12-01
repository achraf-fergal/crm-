<?php

return [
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
