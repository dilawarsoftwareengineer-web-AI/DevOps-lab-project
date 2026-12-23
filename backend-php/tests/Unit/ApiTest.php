<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\App;
use App\Http\Request;
use App\Tests\Support\FakeMlClient;
use App\Validators\PredictionValidator;
use PHPUnit\Framework\TestCase;

final class ApiTest extends TestCase
{
    private string $researchDir;

    protected function setUp(): void
    {
        $this->researchDir = sys_get_temp_dir() . '/research_' . uniqid();
        mkdir($this->researchDir);
        file_put_contents($this->researchDir . '/metrics.json', json_encode(['rows' => 10, 'target' => 'Class', 'columns' => [], 'models' => [['model_name' => 'xgboost']]]));
    }

    /** @return array<string, float> */
    private function features(): array
    {
        $f = [];
        foreach (PredictionValidator::featureNames() as $n) {
            $f[$n] = 0.5;
        }

        return $f;
    }

    private function app(FakeMlClient $ml): App
    {
        return App::fromConfig([
            'ml_service_url' => 'http://x', 'ml_timeout' => 1, 'db_path' => ':memory:',
            'research_dir' => $this->researchDir, 'cors_origins' => ['http://localhost:4200'],
        ], $ml);
    }

    private function post(string $json): Request
    {
        return new Request('POST', '/api/predict', [], [], $json);
    }

    public function testHealthOk(): void
    {
        $app = $this->app(new FakeMlClient(['GET /health' => ['status' => 200, 'body' => ['status' => 'ok']]]));
        $res = $app->handle(new Request('GET', '/api/health'));
        self::assertSame(200, $res->status);
        self::assertSame('ok', $res->decoded()['ml_service']);
    }

    public function testHealthDegradedWhenMlDown(): void
    {
        $res = $this->app(new FakeMlClient([], true))->handle(new Request('GET', '/api/health'));
        self::assertSame(503, $res->status);
        self::assertSame('unreachable', $res->decoded()['ml_service']);
    }

    public function testPredictStoresAndReturnsResult(): void
    {
        $ml = new FakeMlClient(['POST /predict' => ['status' => 200, 'body' => ['prediction' => 1, 'label' => 'fraud', 'probability' => 0.93, 'model_name' => 'Pipeline', 'model_version' => '1.0.0']]]);
        $app = $this->app($ml);
        $res = $app->handle($this->post((string) json_encode($this->features())));
        self::assertSame(201, $res->status);
        self::assertSame('fraud', $res->decoded()['label']);
        $id = $res->decoded()['id'];

        $one = $app->handle(new Request('GET', '/api/results/' . $id));
        self::assertSame(200, $one->status);
        self::assertSame(1, $one->decoded()['prediction']);
        $list = $app->handle(new Request('GET', '/api/results'));
        self::assertSame(1, $list->decoded()['total']);
    }

    public function testPredictRejectsInvalidJson(): void
    {
        $res = $this->app(new FakeMlClient())->handle($this->post('not json'));
        self::assertSame(400, $res->status);
    }

    public function testPredictValidationErrors(): void
    {
        $f = $this->features();
        unset($f['V1']);
        $f['Amount'] = -5;
        $f['V2'] = 'abc';
        $ml = new FakeMlClient();
        $res = $this->app($ml)->handle($this->post((string) json_encode($f)));
        self::assertSame(422, $res->status);
        self::assertCount(3, $res->decoded()['details']);
        self::assertSame([], $ml->calls, 'ML must not be called for invalid input');
    }

    public function testPredictMlDown(): void
    {
        $res = $this->app(new FakeMlClient([], true))->handle($this->post((string) json_encode($this->features())));
        self::assertSame(503, $res->status);
    }

    public function testResultNotFoundAndBadId(): void
    {
        $app = $this->app(new FakeMlClient());
        self::assertSame(404, $app->handle(new Request('GET', '/api/results/99'))->status);
        self::assertSame(400, $app->handle(new Request('GET', '/api/results/abc'))->status);
    }

    public function testResearchDatasetAndModels(): void
    {
        $app = $this->app(new FakeMlClient(['GET /model/info' => ['status' => 200, 'body' => ['target' => 'Class']]]));
        self::assertSame(200, $app->handle(new Request('GET', '/api/research'))->status);
        self::assertSame(10, $app->handle(new Request('GET', '/api/dataset/info'))->decoded()['rows']);
        $m = $app->handle(new Request('GET', '/api/models'))->decoded();
        self::assertSame('Class', $m['selected']['target']);
        self::assertCount(1, $m['comparison']);
    }

    public function testRoutingAndCors(): void
    {
        $app = $this->app(new FakeMlClient());
        self::assertSame(404, $app->handle(new Request('GET', '/nope'))->status);
        self::assertSame(405, $app->handle(new Request('DELETE', '/api/predict'))->status);
        $pre = $app->handle(new Request('OPTIONS', '/api/predict', ['origin' => 'http://localhost:4200']));
        self::assertSame(204, $pre->status);
        self::assertSame('http://localhost:4200', $pre->headers['Access-Control-Allow-Origin']);
        $bad = $app->handle(new Request('OPTIONS', '/api/predict', ['origin' => 'http://evil.example']));
        self::assertArrayNotHasKey('Access-Control-Allow-Origin', $bad->headers);
    }
}
