<?php

declare(strict_types=1);

namespace Shop\Service;

use InvalidArgumentException;
use Shop\Repository\CategoryRepository;
use Shop\Repository\ProductRepository;
use Shop\ValueObject\Money;

final class CatalogService
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
        private readonly ProductRepository $productRepository
    ) {}

    public function addCategory(string $name): void
    {
        $cleanName = trim($name);
        if ($cleanName === '') {
            throw new InvalidArgumentException('Назва категорії не може бути порожньою.');
        }

        $this->categoryRepository->create($cleanName);
    }

    public function deleteCategory(int $categoryId): void
    {
        if ($categoryId > 0) {
            $this->categoryRepository->delete($categoryId);
        }
    }

    public function addProduct(string $title, int $priceCents, int $stock, int $categoryId): void
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            throw new InvalidArgumentException('Назва товару не може бути порожньою.');
        }

        if ($priceCents <= 0) {
            throw new InvalidArgumentException('Ціна в копійках має бути більшою за нуль.');
        }

        $priceMoney = new Money($priceCents);
        $validCategoryId = $this->categoryRepository->exists($categoryId) ? $categoryId : null;
        $safeStock = max(0, $stock);

        $this->productRepository->create(
            $validCategoryId,
            $cleanTitle,
            $priceMoney->cents,
            $safeStock
        );
    }

    public function deleteProduct(int $productId): void
    {
        if ($productId > 0) {
            $this->productRepository->delete($productId);
        }
    }

    public function changeProductCategory(int $productId, int $categoryId): void
    {
        if ($productId <= 0) {
            return;
        }

        $validCategoryId = $this->categoryRepository->exists($categoryId) ? $categoryId : null;
        $this->productRepository->updateCategory($productId, $validCategoryId);
    }

    public function restockProduct(int $productId, int $addQty): void
    {
        if ($productId > 0 && $addQty > 0) {
            $this->productRepository->addStock($productId, $addQty);
        }
    }
}