<?php

declare(strict_types=1);

namespace App;

use App\Controllers\ApiController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Middleware\CorsMiddleware;
use App\Services\Logger;
use App\Services\MlClient;
use App\Services\MlClientInterface;
use App\Services\ResearchData;
use App\Services\ResultRepository;
use App\Validators\PredictionValidator;

final class App
{
    private Router $router;
    private CorsMiddleware $cors;

    /** @param list<string> $corsOrigins */
    public function __construct(
        private readonly ApiController $api,
        array $corsOrigins,
        private readonly Logger $logger,
    ) {
        $this->router = new Router();
        $this->cors = new CorsMiddleware($corsOrigins);
        $a = $api;
        $this->router->add('GET', '/api/health', [$a, 'health']);
        $this->router->add('GET', '/api/research', [$a, 'research']);
        $this->router->add('GET', '/api/dataset/info', [$a, 'dataset']);
        $this->router->add('GET', '/api/models', [$a, 'models']);
        $this->router->add('POST', '/api/predict', [$a, 'predict']);
        $this->router->add('GET', '/api/results', [$a, 'results']);
        $this->router->add('GET', '/api/results/{id}', [$a, 'result']);
    }

    /** @param array<string, mixed> $config */
    public static function fromConfig(array $config, ?MlClientInterface $ml = null): self
    {
        $logger = new Logger();
        $api = new ApiController(
            $ml ?? new MlClient((string) $config['ml_service_url'], (int) $config['ml_timeout']),
            new ResultRepository((string) $config['db_path']),
            new ResearchData((string) $config['research_dir']),
            new PredictionValidator(),
            $logger,
        );
        /** @var list<string> $origins */
        $origins = $config['cors_origins'];

        return new self($api, $origins, $logger);
    }

    public function handle(Request $request): Response
    {
        return $this->cors->handle($request, function (Request $r): Response {
            try {
                return $this->router->dispatch($r);
            } catch (\Throwable $e) {
                $this->logger->log('error', 'unhandled exception', ['error' => $e->getMessage()]);

                return Response::error(500, 'Internal server error.');
            }
        });
    }
}
