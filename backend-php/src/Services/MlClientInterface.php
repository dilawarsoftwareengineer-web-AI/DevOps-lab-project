<?php

declare(strict_types=1);

namespace App\Services;

interface MlClientInterface
{
    /**
     * @param array<string, mixed>|null $payload
     * @return array{status: int, body: array<mixed>}
     * @throws MlServiceUnavailable when the ML service cannot be reached
     */
    public function request(string $method, string $path, ?array $payload = null): array;
}
