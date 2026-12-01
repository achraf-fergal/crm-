<?php

return [
    'property_search' => [
        'max_results' => (int) env('CHATBOT_PROPERTY_SEARCH_MAX_RESULTS', 5),
        'max_scan' => (int) env('CHATBOT_PROPERTY_SEARCH_MAX_SCAN', 1000),
    ],
];
