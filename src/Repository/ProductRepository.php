<?php

declare(strict_types=1);

namespace Shop\Repository;

use PDO;

final class ProductRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allOrderedById(): array
    {
        return $this->pdo
            ->query('SELECT id, category_id, title, price_cents, stock FROM products ORDER BY id ASC')
            ->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByCategoryId(int $categoryId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, category_id, title, price_cents, stock FROM products WHERE category_id = :category_id ORDER BY id ASC'
        );
        $stmt->execute(['category_id' => $categoryId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, category_id, title, price_cents, stock FROM products WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, category_id, title, price_cents, stock FROM products WHERE id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param int[] $ids
     * @return array<int, array<string, mixed>>
     */
    public function findByIdsIndexed(array $ids): array
    {
        $cleanIds = array_values(array_filter(
            array_map('intval', $ids),
            static fn(int $id): bool => $id > 0
        ));

        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, category_id, title, price_cents, stock
             FROM products
             WHERE id IN ({$placeholders})
             ORDER BY id ASC"
        );
        $stmt->execute($cleanIds);

        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row['id']] = $row;
        }

        return $result;
    }

    public function create(?int $categoryId, string $title, int $priceCents, int $stock): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, title, price_cents, stock)
             VALUES (:category_id, :title, :price_cents, :stock)'
        );
        $stmt->execute([
            'category_id' => $categoryId,
            'title' => $title,
            'price_cents' => $priceCents,
            'stock' => $stock,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateCategory(int $productId, ?int $categoryId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET category_id = :category_id WHERE id = :id'
        );
        $stmt->execute([
            'category_id' => $categoryId,
            'id' => $productId,
        ]);
    }

    public function addStock(int $productId, int $qty): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET stock = stock + :qty WHERE id = :id'
        );
        $stmt->execute([
            'qty' => $qty,
            'id' => $productId,
        ]);
    }

    public function deductStock(int $productId, int $qty): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET stock = stock - :qty WHERE id = :id'
        );
        $stmt->execute([
            'qty' => $qty,
            'id' => $productId,
        ]);
    }

    public function delete(int $productId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $productId]);
    }
}