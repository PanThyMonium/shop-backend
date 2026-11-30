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
     * @return array<string, array{block_key: string, title: string, body: string}>
     */
    public function allIndexed(): array
    {
        $rows = $this->pdo
            ->query('SELECT block_key, title, body FROM site_blocks ORDER BY block_key ASC')
            ->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $key = (string) $row['block_key'];
            $result[$key] = [
                'block_key' => $key,
                'title' => (string) $row['title'],
                'body' => (string) $row['body'],
            ];
        }

        return $result;
    }

    public function findByKey(string $key): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT block_key, title, body FROM site_blocks WHERE block_key = :block_key'
        );
        $stmt->execute(['block_key' => $key]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'block_key' => (string) $row['block_key'],
            'title' => (string) $row['title'],
            'body' => (string) $row['body'],
        ];
    }

    public function upsert(string $key, string $title, string $body): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO site_blocks (block_key, title, body)
             VALUES (:block_key, :title, :body)
             ON DUPLICATE KEY UPDATE
                 title = VALUES(title),
                 body = VALUES(body)'
        );
        $stmt->execute([
            'block_key' => $key,
            'title' => $title,
            'body' => $body,
        ]);
    }
}