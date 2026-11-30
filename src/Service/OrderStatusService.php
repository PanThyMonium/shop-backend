<?php

declare(strict_types=1);

namespace Shop\Service;

use PDO;
use RuntimeException;
use Shop\Enum\OrderStatus;
use Shop\Repository\OrderRepository;
use Shop\Repository\ProductRepository;
use Throwable;

final class OrderStatusService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ProductRepository $productRepository,
        private readonly OrderRepository $orderRepository
    ) {}

    public function changeStatus(int $orderId, OrderStatus $newStatus): void
    {
        if ($orderId <= 0) {
            throw new RuntimeException('Некоректний ID замовлення.');
        }

        $this->pdo->beginTransaction();

        try {
            $order = $this->orderRepository->findByIdForUpdate($orderId);

            if ($order === null) {
                throw new RuntimeException("Замовлення #{$orderId} не знайдено.");
            }

            $currentStatus = OrderStatus::tryFrom((string) ($order['status'] ?? '')) ?? OrderStatus::Pending;

            if ($currentStatus !== $newStatus) {
                $wasCanceled = $currentStatus === OrderStatus::Canceled;
                $willBeCanceled = $newStatus === OrderStatus::Canceled;

                if (!$wasCanceled && $willBeCanceled) {
                    $items = $this->orderRepository->getItemsByOrderId($orderId);

                    foreach ($items as $item) {
                        $pid = (int) ($item['product_id'] ?? 0);
                        $qty = (int) ($item['qty'] ?? 0);

                        if ($pid > 0 && $qty > 0) {
                            $this->productRepository->addStock($pid, $qty);
                        }
                    }
                } elseif ($wasCanceled && !$willBeCanceled) {
                    $items = $this->orderRepository->getItemsByOrderId($orderId);

                    foreach ($items as $item) {
                        $pid = (int) ($item['product_id'] ?? 0);
                        $qty = (int) ($item['qty'] ?? 0);

                        if ($pid <= 0 || $qty <= 0) {
                            continue;
                        }

                        $product = $this->productRepository->findByIdForUpdate($pid);

                        if ($product === null) {
                            throw new RuntimeException("Товар #{$pid} більше не існує.");
                        }

                        $stock = (int) $product['stock'];
                        if ($qty > $stock) {
                            throw new RuntimeException(
                                "Недостатньо залишку на складі для «{$product['title']}» (потрібно: {$qty}, доступно: {$stock})."
                            );
                        }

                        $this->productRepository->deductStock($pid, $qty);
                    }
                }

                $this->orderRepository->updateStatus($orderId, $newStatus);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}