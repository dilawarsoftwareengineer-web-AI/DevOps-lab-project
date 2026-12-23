<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates a transaction against the model's 30-feature schema
 * (Time, V1..V28, Amount) and normalises values to floats.
 */
final class PredictionValidator
{
    /** @return list<string> */
    public static function featureNames(): array
    {
        $names = ['Time'];
        for ($i = 1; $i <= 28; $i++) {
            $names[] = 'V' . $i;
        }
        $names[] = 'Amount';

        return $names;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{features: array<string, float>, errors: list<string>}
     */
    public function validate(array $input): array
    {
        $errors = [];
        $features = [];
        foreach (self::featureNames() as $name) {
            if (!array_key_exists($name, $input)) {
                $errors[] = "Missing required feature '$name'.";
                continue;
            }
            $value = $input[$name];
            if (is_string($value) && is_numeric($value)) {
                $value = (float) $value;
            }
            if (!is_int($value) && !is_float($value)) {
                $errors[] = "Feature '$name' must be numeric.";
                continue;
            }
            $value = (float) $value;
            if (!is_finite($value)) {
                $errors[] = "Feature '$name' must be finite.";
                continue;
            }
            if (($name === 'Time' || $name === 'Amount') && $value < 0) {
                $errors[] = "Feature '$name' must not be negative.";
                continue;
            }
            $features[$name] = $value;
        }

        return ['features' => $features, 'errors' => $errors];
    }
}
