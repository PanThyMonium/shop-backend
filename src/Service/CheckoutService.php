<?php

declare(strict_types=1);

namespace Shop\Service;

use PDO;
use RuntimeException;
use Shop\Enum\OrderStatus;
use Shop\Repository\OrderRepository;
use Shop\Repository\ProductRepository;
use Shop\ValueObject\Money;
use Throwable;

final class CheckoutService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ProductRepository $productRepository,
        private readonly OrderRepository $orderRepository
    ) {}

    /**
     * @param array<int|string, int|string> $cartItems [productId => qty]
     */
    public function checkout(array $cartItems): int
    {
        if ($cartItems === []) {
            throw new RuntimeException('Кошик порожній.');
        }

        $this->pdo->beginTransaction();

        try {
            $totalMoney = new Money(0);
            $orderItems = [];

            foreach ($cartItems as $rawId => $rawQty) {
                $pid = (int) $rawId;
                $qty = (int) $rawQty;

                if ($pid <= 0 || $qty <= 0) {
                    continue;
                }

                $dbProduct = $this->productRepository->findByIdForUpdate($pid);

                if ($dbProduct === null) {
                    throw new RuntimeException("Товар #{$pid} більше не існує.");
                }

                $stock = (int) $dbProduct['stock'];
                if ($qty > $stock) {
                    throw new RuntimeException(
                        "Недостатньо залишку на складі для «{$dbProduct['title']}» (доступно: {$stock})."
                    );
                }

                $unitPrice = new Money((int) $dbProduct['price_cents']);
                $lineTotalMoney = $unitPrice->multiply($qty);
                $totalMoney = $totalMoney->add($lineTotalMoney);

                $orderItems[] = [
                    'product_id' => $pid,
                    'product_title' => (string) $dbProduct['title'],
                    'qty' => $qty,
                    'unit_price_cents' => $unitPrice->cents,
                    'line_total_cents' => $lineTotalMoney->cents,
                ];
            }

            if ($orderItems === []) {
                throw new RuntimeException('У кошику немає товарів для оформлення.');
            }

            $orderId = $this->orderRepository->createOrder(
                OrderStatus::Pending,
                $totalMoney->cents
            );

            foreach ($orderItems as $item) {
                $this->orderRepository->addOrderItem(
                    $orderId,
                    $item['product_id'],
                    $item['product_title'],
                    $item['qty'],
                    $item['unit_price_cents'],
                    $item['line_total_cents']
                );

                $this->productRepository->deductStock(
                    $item['product_id'],
                    $item['qty']
                );
            }

            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}