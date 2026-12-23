<?php

declare(strict_types=1);

namespace App\Services;

final class Logger
{
    /** @param resource|null $stream */
    public function __construct(private $stream = null)
    {
    }

    /** @param array<string, mixed> $context */
    public function log(string $level, string $message, array $context = []): void
    {
        $line = json_encode(['ts' => gmdate('c'), 'level' => $level, 'msg' => $message] + $context) . "\n";
        $stream = $this->stream ?? @fopen('php://stderr', 'w');
        if (is_resource($stream)) {
            fwrite($stream, (string) $line);
        }
    }
}
