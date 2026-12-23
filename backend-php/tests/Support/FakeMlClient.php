<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Services\MlClientInterface;
use App\Services\MlServiceUnavailable;

final class FakeMlClient implements MlClientInterface
{
    /** @var list<array{string,string}> */
    public array $calls = [];

    /** @param array<string, array{status:int, body:array<mixed>}> $responses keyed by "METHOD /path" */
    public function __construct(private array $responses = [], private bool $down = false)
    {
    }

    public function request(string $method, string $path, ?array $payload = null): array
    {
        $this->calls[] = [$method, $path];
        if ($this->down) {
            throw new MlServiceUnavailable('down');
        }

        return $this->responses["$method $path"] ?? ['status' => 404, 'body' => []];
    }
}
