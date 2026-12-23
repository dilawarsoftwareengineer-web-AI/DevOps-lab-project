<?php

declare(strict_types=1);

/**
 * Environment-driven configuration. No secrets are stored in code.
 *
 * @return array{
 *   app_env: string, ml_service_url: string, ml_timeout: int, db_path: string,
 *   research_dir: string, cors_origins: list<string>, log_level: string
 * }
 */
return (static function (): array {
    $env = static fn (string $key, string $default): string => (($v = getenv($key)) !== false && $v !== '') ? $v : $default;

    $origins = array_values(array_filter(array_map(
        'trim',
        explode(',', $env('CORS_ALLOWED_ORIGINS', 'http://localhost:4200,http://localhost:8080'))
    ), static fn (string $o): bool => $o !== ''));

    return [
        'app_env' => $env('APP_ENV', 'production'),
        'ml_service_url' => rtrim($env('ML_SERVICE_URL', 'http://ml-service:5000'), '/'),
        'ml_timeout' => (int) $env('ML_TIMEOUT_SECONDS', '10'),
        'db_path' => $env('DB_PATH', dirname(__DIR__) . '/data/app.db'),
        'research_dir' => $env('RESEARCH_DIR', dirname(__DIR__, 2) . '/results'),
        'cors_origins' => $origins,
        'log_level' => $env('LOG_LEVEL', 'info'),
    ];
})();
