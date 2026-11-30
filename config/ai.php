<?php

return [
    'api_key' => env('OPENAI_API_KEY', ''),
    'base_url' => rtrim(env('AI_BASE_URL', 'https://api.openai.com/v1'), '/'),
    'embedding_model' => env('AI_EMBEDDING_MODEL', 'text-embedding-3-small'),
    'embedding_dimensions' => (int) env('AI_EMBEDDING_DIMENSIONS', 1536),
    'chat_model' => env('AI_CHAT_MODEL', 'gpt-4o-mini'),
    'timeout' => (int) env('AI_TIMEOUT_SECONDS', 30),
];
