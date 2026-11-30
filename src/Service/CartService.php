<?php

declare(strict_types=1);

namespace Shop\Service;

use RuntimeException;
use Shop\Repository\ProductRepository;
use Shop\ValueObject\Money;

final class CartService
{
    public function __construct(
        private readonly ProductRepository $productRepository
    ) {}

    /**
     * @param array<int|string, mixed> $cart
     * @return array<int|string, int>
     */
    public function normalize(array $cart): array
    {
        $normalized = [];

        foreach ($cart as $rawId => $rawQty) {
            $productId = (int) $rawId;
            $qty = (int) $rawQty;

            if ($productId > 0 && $qty > 0) {
                $normalized[$productId] = $qty;
            }
        }

        return $normalized;
    }

    /**
     * @param array<int|string, mixed> $cart
     * @return array{cart: array<int|string, int>, notice: ?string}
     */
    public function addItem(array $cart, int $productId, int $qty): array
    {
        $normalizedCart = $this->normalize($cart);
        $safeQty = max(1, $qty);

        if ($productId <= 0) {
            return ['cart' => $normalizedCart, 'notice' => null];
        }

        $product = $this->productRepository->findById($productId);
        if ($product === null) {
            return ['cart' => $normalizedCart, 'notice' => 'Товар не знайдено.'];
        }

        $stock = (int) $product['stock'];
        if ($stock <= 0) {
            throw new RuntimeException('Товару немає в наявності.');
        }

        $currentQty = (int) ($normalizedCart[$productId] ?? 0);
        $nextQty = $currentQty + $safeQty;

        if ($nextQty > $stock) {
            $normalizedCart[$productId] = $stock;
            return [
                'cart' => $normalizedCart,
                'notice' => "Доступно лише {$stock} шт. — кількість у кошику скориговано.",
            ];
        }

        $normalizedCart[$productId] = $nextQty;

        return ['cart' => $normalizedCart, 'notice' => null];
    }

    /**
     * @param array<int|string, mixed> $cart
     * @return array<int|string, int>
     */
    public function removeItem(array $cart, int $productId): array
    {
        $normalizedCart = $this->normalize($cart);

        if ($productId > 0) {
            unset($normalizedCart[$productId]);
        }

        return $normalizedCart;
    }

    /**
     * @param array<int|string, mixed> $cart
     * @return array{
     *     rows: array<int, array{
     *         id: int,
     *         title: string,
     *         stock: int,
     *         qty: int,
     *         unit_price_money: Money,
     *         line_total_money: Money
     *     }>,
     *     total_money: Money
     * }
     */
    public function buildSummary(array $cart): array
    {
        $normalizedCart = $this->normalize($cart);
        $totalMoney = new Money(0);

        if ($normalizedCart === []) {
            return ['rows' => [], 'total_money' => $totalMoney];
        }

        $ids = array_map('intval', array_keys($normalizedCart));
        $productsById = $this->productRepository->findByIdsIndexed($ids);
        $rows = [];

        foreach ($normalizedCart as $productId => $qty) {
            $pid = (int) $productId;
            if (!isset($productsById[$pid])) {
                continue;
            }

            $product = $productsById[$pid];
            $unitPriceMoney = new Money((int) $product['price_cents']);
            $lineTotalMoney = $unitPriceMoney->multiply($qty);
            $totalMoney = $totalMoney->add($lineTotalMoney);

            $rows[] = [
                'id' => $pid,
                'title' => (string) $product['title'],
                'stock' => (int) $product['stock'],
                'qty' => $qty,
                'unit_price_money' => $unitPriceMoney,
                'line_total_money' => $lineTotalMoney,
            ];
        }

        return ['rows' => $rows, 'total_money' => $totalMoney];
    }
}