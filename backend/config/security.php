<?php

return [
    'force_https' => (bool) env('APP_FORCE_HTTPS', env('APP_ENV') === 'production'),
    'token_expiration_minutes' => (int) env('API_TOKEN_EXPIRATION_MINUTES', 60),
];
