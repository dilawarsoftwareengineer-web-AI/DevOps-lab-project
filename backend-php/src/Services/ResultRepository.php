<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/** Persists prediction history in SQLite (file on a Docker volume). */
final class ResultRepository
{
    private PDO $pdo;

    public function __construct(string $dbPath)
    {
        if ($dbPath !== ':memory:' && !is_dir(dirname($dbPath))) {
            mkdir(dirname($dbPath), 0775, true);
        }
        $this->pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS predictions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                created_at TEXT NOT NULL,
                prediction INTEGER NOT NULL,
                label TEXT NOT NULL,
                probability REAL NULL,
                model_name TEXT NULL,
                model_version TEXT NULL,
                features TEXT NOT NULL
            )'
        );
    }

    /** @param array<string, float> $features */
    public function save(int $prediction, string $label, ?float $probability, ?string $modelName, ?string $modelVersion, array $features): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO predictions (created_at, prediction, label, probability, model_name, model_version, features)
             VALUES (:c, :p, :l, :pr, :mn, :mv, :f)'
        );
        $stmt->execute([
            ':c' => gmdate('c'), ':p' => $prediction, ':l' => $label, ':pr' => $probability,
            ':mn' => $modelName, ':mv' => $modelVersion, ':f' => json_encode($features),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function list(int $limit, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM predictions ORDER BY id DESC LIMIT :l OFFSET :o');
        $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':o', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return array_values(array_map([$this, 'hydrate'], $stmt->fetchAll()));
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM predictions WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function count(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM predictions');

        return $stmt === false ? 0 : (int) $stmt->fetchColumn();
    }

    /**
     * @param array<mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['prediction'] = (int) $row['prediction'];
        $row['probability'] = $row['probability'] === null ? null : (float) $row['probability'];
        $row['features'] = json_decode((string) $row['features'], true);

        return $row;
    }
}
