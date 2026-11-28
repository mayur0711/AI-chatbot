<?php

$csv = static fn (string $key, string $default = ''): array => array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env($key, $default))
)));

return [
    'admin_allowed_hosts' => $csv('ADMIN_ALLOWED_HOSTS'),

    'admin_ip_allowlist' => $csv('ADMIN_IP_ALLOWLIST'),

    'api_allowed_hosts' => $csv('API_ALLOWED_HOSTS'),

    'enforce_widget_origin' => (bool) env('ENFORCE_WIDGET_ORIGIN', env('APP_ENV') === 'production'),

    'max_api_payload_bytes' => (int) env('MAX_API_PAYLOAD_BYTES', 32768),

    'chat_start_rate_limit_per_minute' => (int) env('CHAT_START_RATE_LIMIT_PER_MINUTE', 10),

    'admin_login_access_key' => env('ADMIN_LOGIN_ACCESS_KEY'),
];
