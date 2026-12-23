<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Services\Logger;
use App\Services\MlClientInterface;
use App\Services\MlServiceUnavailable;
use App\Services\ResearchData;
use App\Services\ResultRepository;
use App\Validators\PredictionValidator;

/** All REST endpoints; business logic orchestrates the ML service, storage and research data. */
final class ApiController
{
    public function __construct(
        private readonly MlClientInterface $ml,
        private readonly ResultRepository $results,
        private readonly ResearchData $research,
        private readonly PredictionValidator $validator,
        private readonly Logger $logger,
    ) {
    }

    /** @param array<string,string> $p */
    public function health(Request $r, array $p): Response
    {
        $mlStatus = 'unreachable';
        try {
            $res = $this->ml->request('GET', '/health');
            $mlStatus = $res['status'] === 200 ? 'ok' : 'degraded';
        } catch (MlServiceUnavailable $e) {
            $this->logger->log('warning', 'ML health check failed', ['error' => $e->getMessage()]);
        }
        $ok = $mlStatus === 'ok';

        return Response::json([
            'status' => $ok ? 'ok' : 'degraded',
            'service' => 'backend-php',
            'ml_service' => $mlStatus,
            'time' => gmdate('c'),
        ], $ok ? 200 : 503);
    }

    /** @param array<string,string> $p */
    public function research(Request $r, array $p): Response
    {
        return Response::json([
            'status' => 'ok',
            'title' => 'Credit card fraud detection: reproducible benchmark and deployment',
            'baseline_paper' => 'Financial Fraud Detection with Entropy Computing (arXiv:2503.11273)',
            'objective' => 'Detect fraudulent transactions under severe class imbalance and serve the model through a containerised multi-service system.',
            'contribution' => 'Reproducible benchmark of Logistic Regression, Random Forest and XGBoost plus a deployable, tested inference pipeline. No new algorithm is claimed.',
            'metrics' => $this->research->metrics(),
        ]);
    }

    /** @param array<string,string> $p */
    public function dataset(Request $r, array $p): Response
    {
        return Response::json(['status' => 'ok'] + $this->research->datasetInfo());
    }

    /** @param array<string,string> $p */
    public function models(Request $r, array $p): Response
    {
        try {
            $res = $this->ml->request('GET', '/model/info');
        } catch (MlServiceUnavailable $e) {
            $this->logger->log('error', 'model info failed', ['error' => $e->getMessage()]);

            return Response::error(503, 'ML service is unavailable.');
        }
        if ($res['status'] !== 200) {
            return Response::error(502, 'ML service returned an error.');
        }
        $metrics = $this->research->metrics();

        return Response::json([
            'status' => 'ok',
            'selected' => $res['body'],
            'comparison' => $metrics['models'] ?? [],
        ]);
    }

    /** @param array<string,string> $p */
    public function predict(Request $r, array $p): Response
    {
        $body = $r->json();
        if ($body === null) {
            return Response::error(400, 'Request body must be a JSON object.');
        }
        $v = $this->validator->validate($body);
        if ($v['errors'] !== []) {
            return Response::json(['status' => 'error', 'error' => 'Validation failed.', 'details' => $v['errors']], 422);
        }
        try {
            $res = $this->ml->request('POST', '/predict', $v['features']);
        } catch (MlServiceUnavailable $e) {
            $this->logger->log('error', 'predict failed', ['error' => $e->getMessage()]);

            return Response::error(503, 'ML service is unavailable.');
        }
        $b = $res['body'];
        if ($res['status'] === 400) {
            return Response::error(422, is_string($b['error'] ?? null) ? $b['error'] : 'Invalid input.');
        }
        if ($res['status'] !== 200 || !isset($b['prediction'], $b['label'])) {
            $this->logger->log('error', 'unexpected ML response', ['status' => $res['status']]);

            return Response::error(502, 'Unexpected response from ML service.');
        }
        $prediction = (int) $b['prediction'];
        $probability = isset($b['probability']) && is_numeric($b['probability']) ? (float) $b['probability'] : null;
        $label = (string) $b['label'];
        $name = isset($b['model_name']) ? (string) $b['model_name'] : null;
        $version = isset($b['model_version']) ? (string) $b['model_version'] : null;
        $id = $this->results->save($prediction, $label, $probability, $name, $version, $v['features']);

        return Response::json([
            'status' => 'ok',
            'id' => $id,
            'prediction' => $prediction,
            'label' => $label,
            'probability' => $probability,
            'model_name' => $name,
            'model_version' => $version,
        ], 201);
    }

    /** @param array<string,string> $p */
    public function results(Request $r, array $p): Response
    {
        $limit = max(1, min(100, (int) ($r->query['limit'] ?? 20)));
        $offset = max(0, (int) ($r->query['offset'] ?? 0));

        return Response::json([
            'status' => 'ok',
            'total' => $this->results->count(),
            'items' => $this->results->list($limit, $offset),
        ]);
    }

    /** @param array<string,string> $p */
    public function result(Request $r, array $p): Response
    {
        if (!ctype_digit($p['id'] ?? '')) {
            return Response::error(400, 'Result id must be a positive integer.');
        }
        $row = $this->results->find((int) $p['id']);

        return $row === null ? Response::error(404, 'Result not found.') : Response::json(['status' => 'ok'] + $row);
    }
}
