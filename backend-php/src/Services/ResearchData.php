<?php

declare(strict_types=1);

namespace App\Services;

/** Reads the real experiment output (results/metrics.json) produced by ml-service/train_model.py. */
final class ResearchData
{
    public function __construct(private readonly string $researchDir)
    {
    }

    /** @return array<string, mixed>|null */
    public function metrics(): ?array
    {
        $file = rtrim($this->researchDir, '/\\') . '/metrics.json';
        if (!is_file($file)) {
            return null;
        }
        $d = json_decode((string) file_get_contents($file), true);

        return is_array($d) ? $d : null;
    }

    /**
     * Dataset facts documented in dataset/README.md (verified against creditcard.csv).
     *
     * @return array<string, mixed>
     */
    public function datasetInfo(): array
    {
        $m = $this->metrics() ?? [];

        return [
            'name' => 'ULB Credit Card Fraud Detection (creditcard.csv)',
            'rows' => $m['rows'] ?? 284807,
            'columns' => $m['columns'] ?? [],
            'target' => $m['target'] ?? 'Class',
            'fraud_count' => 492,
            'legitimate_count' => 284315,
            'fraud_rate_percent' => 0.17,
            'split' => '80/20 stratified, random_state=42',
            'note' => 'V1-V28 are PCA components; the original features are confidential.',
        ];
    }
}
