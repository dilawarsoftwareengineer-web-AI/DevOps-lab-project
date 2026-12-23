<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Http\Request;
use App\Http\Response;

final class CorsMiddleware
{
    /** @param list<string> $allowedOrigins */
    public function __construct(private readonly array $allowedOrigins)
    {
    }

    /** @param callable(Request): Response $next */
    public function handle(Request $request, callable $next): Response
    {
        $origin = $request->header('Origin');
        $allowed = $origin !== null && in_array($origin, $this->allowedOrigins, true);

        $response = $request->method === 'OPTIONS'
            ? new Response(204, '', [])
            : $next($request);

        if ($allowed) {
            $response = $response
                ->withHeader('Access-Control-Allow-Origin', (string) $origin)
                ->withHeader('Vary', 'Origin')
                ->withHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
                ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Accept')
                ->withHeader('Access-Control-Max-Age', '600');
        }

        return $response->withHeader('X-Content-Type-Options', 'nosniff');
    }
}
