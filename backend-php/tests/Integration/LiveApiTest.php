<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use PHPUnit\Framework\TestCase;

/** Runs against the live Docker Compose stack (BASE_URL, default http://localhost:8080). */
final class LiveApiTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = rtrim((string) (getenv('BASE_URL') ?: 'http://localhost:8080'), '/');
    }

    /** @return array{int, array<mixed>} */
    private function call(string $method, string $path, ?string $body = null): array
    {
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'ignore_errors' => true, 'timeout' => 20,
            'header' => "Content-Type: application/json\r\n", 'content' => $body ?? '',
        ]]);
        $raw = (string) file_get_contents($this->base . $path, false, $ctx);
        $status = 0;
        /** @var list<string> $http_response_header */
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m) === 1) {
            $status = (int) $m[1];
        }
        $d = json_decode($raw, true);

        return [$status, is_array($d) ? $d : []];
    }

    public function testHealthIncludesMlService(): void
    {
        [$status, $body] = $this->call('GET', '/api/health');
        self::assertSame(200, $status);
        self::assertSame('ok', $body['ml_service']);
    }

    public function testRealInferenceRoundTrip(): void
    {
        $rows = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/dataset/samples/sample_transactions.json'), true);
        self::assertIsArray($rows);
        foreach ($rows['rows'] as $row) {
            [$status, $body] = $this->call('POST', '/api/predict', (string) json_encode($row['features']));
            self::assertSame(201, $status);
            self::assertSame($row['model_prediction_at_creation'] === 1 ? 'fraud' : 'non_fraud', $body['label']);

            [$s2, $stored] = $this->call('GET', '/api/results/' . $body['id']);
            self::assertSame(200, $s2);
            self::assertSame($body['prediction'], $stored['prediction']);
        }
    }

    public function testModelsEndpointReportsRealMetrics(): void
    {
        [$status, $body] = $this->call('GET', '/api/models');
        self::assertSame(200, $status);
        self::assertCount(30, $body['selected']['feature_names']);
        self::assertNotEmpty($body['comparison']);
    }
}
