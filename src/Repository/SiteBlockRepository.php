<?php

declare(strict_types=1);

namespace Shop\Repository;

use PDO;

final class SiteBlockRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function findByKey(string $blockKey): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT block_key, title, body, meta_json FROM site_blocks WHERE block_key = :block_key LIMIT 1'
        );
        $stmt->execute(['block_key' => $blockKey]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $row['meta'] = $this->decodeMeta(isset($row['meta_json']) ? (string) $row['meta_json'] : null);

        return $row;
    }

    /**
     * @param array<string, mixed> $meta
     */
    public function upsert(string $blockKey, string $title, string $body, array $meta = []): void
    {
        $cleanMeta = [];
        foreach ($meta as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            $trimmed = trim((string) $value);
            if ($trimmed !== '') {
                $cleanMeta[$key] = $trimmed;
            }
        }

        $metaJson = $cleanMeta === []
            ? null
            : json_encode($cleanMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $stmt = $this->pdo->prepare(
            'INSERT INTO site_blocks (block_key, title, body, meta_json)
             VALUES (:block_key, :title, :body, :meta_json)
             ON DUPLICATE KEY UPDATE
                 title = VALUES(title),
                 body = VALUES(body),
                 meta_json = VALUES(meta_json)'
        );
        $stmt->execute([
            'block_key' => $blockKey,
            'title' => $title,
            'body' => $body,
            'meta_json' => $metaJson,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function decodeMeta(?string $rawJson): array
    {
        if ($rawJson === null || trim($rawJson) === '') {
            return [];
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $result[$key] = (string) $value;
            }
        }

        return $result;
    }
}