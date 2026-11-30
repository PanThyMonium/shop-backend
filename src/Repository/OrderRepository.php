<?php

declare(strict_types=1);

namespace Shop\Repository;

use PDO;
use Shop\Enum\OrderStatus;

final class OrderRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allWithSummary(): array
    {
        return $this->pdo->query(
            'SELECT
                o.id,
                o.status,
                o.total_cents,
                o.created_at,
                COALESCE(SUM(oi.qty), 0) AS total_qty,
                COALESCE(GROUP_CONCAT(CONCAT(oi.product_title, " × ", oi.qty) SEPARATOR ", "), "") AS items_summary
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             GROUP BY o.id, o.status, o.total_cents, o.created_at
             ORDER BY o.id DESC'
        )->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, status, total_cents, created_at
             FROM orders
             WHERE id = :id
             FOR UPDATE'
        );
        $stmt->execute(['id' => $orderId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getItemsByOrderId(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, order_id, product_id, product_title, qty, unit_price_cents, line_total_cents
             FROM order_items
             WHERE order_id = :order_id
             ORDER BY id ASC'
        );
        $stmt->execute(['order_id' => $orderId]);

        return $stmt->fetchAll();
    }

    public function createOrder(OrderStatus $status, int $totalCents): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (status, total_cents, created_at)
             VALUES (:status, :total_cents, NOW())'
        );
        $stmt->execute([
            'status' => $status->value,
            'total_cents' => $totalCents,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function addOrderItem(
        int $orderId,
        int $productId,
        string $productTitle,
        int $qty,
        int $unitPriceCents,
        int $lineTotalCents
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_title, qty, unit_price_cents, line_total_cents)
             VALUES (:order_id, :product_id, :product_title, :qty, :unit_price_cents, :line_total_cents)'
        );
        $stmt->execute([
            'order_id' => $orderId,
            'product_id' => $productId,
            'product_title' => $productTitle,
            'qty' => $qty,
            'unit_price_cents' => $unitPriceCents,
            'line_total_cents' => $lineTotalCents,
        ]);
    }

    public function updateStatus(int $orderId, OrderStatus $status): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE orders SET status = :status WHERE id = :id'
        );
        $stmt->execute([
            'status' => $status->value,
            'id' => $orderId,
        ]);
    }
}