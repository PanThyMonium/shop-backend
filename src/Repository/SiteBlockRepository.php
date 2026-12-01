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
            'SELECT block_key, title, subtitle, body, mission
             FROM site_blocks
             WHERE block_key = :block_key
             LIMIT 1'
        );
        $stmt->execute(['block_key' => $blockKey]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $row['subtitle'] = (string) ($row['subtitle'] ?? '');
        $row['mission'] = (string) ($row['mission'] ?? '');

        return $row;
    }

    public function upsert(
        string $blockKey,
        string $title,
        string $body,
        string $subtitle = '',
        string $mission = ''
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO site_blocks (block_key, title, subtitle, body, mission)
             VALUES (:block_key, :title, :subtitle, :body, :mission)
             ON DUPLICATE KEY UPDATE
                 title = VALUES(title),
                 subtitle = VALUES(subtitle),
                 body = VALUES(body),
                 mission = VALUES(mission)'
        );
        $stmt->execute([
            'block_key' => $blockKey,
            'title' => $title,
            'subtitle' => $subtitle,
            'body' => $body,
            'mission' => $mission,
        ]);
    }
}