<?php

declare(strict_types=1);

namespace App\Services;

/** HTTP client for the internal Python ML microservice (reachable only on the Docker network). */
final class MlClient implements MlClientInterface
{
    public function __construct(private readonly string $baseUrl, private readonly int $timeout = 10)
    {
    }

    public function request(string $method, string $path, ?array $payload = null): array
    {
        $ch = curl_init($this->baseUrl . $path);
        if ($ch === false) {
            throw new MlServiceUnavailable('Unable to initialise HTTP client.');
        }
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method === '' ? 'GET' : $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Content-Type: application/json']);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, (string) json_encode($payload));
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw)) {
            throw new MlServiceUnavailable('ML service unreachable: ' . $error);
        }
        $decoded = json_decode($raw, true);

        return ['status' => $status, 'body' => is_array($decoded) ? $decoded : []];
    }
}
