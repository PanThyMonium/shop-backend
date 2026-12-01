<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/db.php';

use Shop\Repository\CategoryRepository;
use Shop\Repository\ProductRepository;
use Shop\Repository\SiteBlockRepository;
use Shop\ValueObject\Money;

$pdo = getDbConnection();
$blockRepo = new SiteBlockRepository($pdo);
$categoryRepo = new CategoryRepository($pdo);
$productRepo = new ProductRepository($pdo);

$hero = $blockRepo->findByKey('home_hero') ?? [
    'title' => 'Головна',
    'body' => '',
];

$categories = $categoryRepo->allOrderedById();
$selectedCategoryId = isset($_GET['category']) ? max(0, (int) $_GET['category']) : 0;

$validCategoryIds = array_map(
    static fn(array $cat): int => (int) $cat['id'],
    $categories
);
if ($selectedCategoryId > 0 && !in_array($selectedCategoryId, $validCategoryIds, true)) {
    $selectedCategoryId = 0;
}

$products = $selectedCategoryId > 0
    ? $productRepo->findByCategoryId($selectedCategoryId)
    : $productRepo->allOrderedById();

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/index.php');
$parsedPath = parse_url($requestUri, PHP_URL_PATH);
$parsedQuery = parse_url($requestUri, PHP_URL_QUERY);
$returnTo = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/index.php';
if (is_string($parsedQuery) && $parsedQuery !== '') {
    $returnTo .= '?' . $parsedQuery;
}
if (!str_starts_with($returnTo, '/') || str_starts_with($returnTo, '//')) {
    $returnTo = '/index.php';
}

$pageTitle = 'Головна';
require_once __DIR__ . '/../templates/header.php';
?>

<main class="container">
    <section class="hero-section" style="padding:24px 0; border-bottom:1px solid #e2e8f0; margin-bottom:24px;">
        <h1><?= htmlspecialchars($hero['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= nl2br(htmlspecialchars($hero['body'], ENT_QUOTES, 'UTF-8')) ?></p>
    </section>

    <?php if ($categories !== []): ?>
        <nav class="categories-filter" style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px;">
            <a
                href="/index.php"
                style="padding:6px 12px; border-radius:6px; text-decoration:none; border:1px solid #cbd5e1; <?= $selectedCategoryId === 0 ? 'background:#0f172a; color:#fff; border-color:#0f172a;' : 'background:#fff; color:#0f172a;' ?>"
            >
                Усі товари
            </a>
            <?php foreach ($categories as $cat): ?>
                <?php
                $catId = (int) $cat['id'];
                $isActive = $selectedCategoryId === $catId;
                ?>
                <a
                    href="/index.php?category=<?= $catId ?>"
                    style="padding:6px 12px; border-radius:6px; text-decoration:none; border:1px solid #cbd5e1; <?= $isActive ? 'background:#0f172a; color:#fff; border-color:#0f172a;' : 'background:#fff; color:#0f172a;' ?>"
                >
                    <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <section class="catalog-section">
        <h2>Товари</h2>
        <?php if ($products === []): ?>
            <p>Товарів поки немає.</p>
        <?php else: ?>
            <div class="products-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:16px;">
                <?php foreach ($products as $product): ?>
                    <?php
                    $pid = (int) $product['id'];
                    $price = new Money((int) $product['price_cents']);
                    $stock = (int) $product['stock'];
                    ?>
                    <article style="border:1px solid #cbd5e1; border-radius:8px; padding:14px;">
                        <h3>
                            <a href="/product.php?id=<?= $pid ?>">
                                <?= htmlspecialchars((string) $product['title'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h3>
                        <p><strong><?= htmlspecialchars($price->formatUah(), ENT_QUOTES, 'UTF-8') ?></strong></p>
                        <p>Залишок: <?= $stock ?> шт.</p>

                        <?php if ($stock > 0): ?>
                            <form method="POST" action="/cart.php" style="margin-top:10px;">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <input type="hidden" name="qty" value="1">
                                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit">Додати в кошик</button>
                            </form>
                        <?php else: ?>
                            <p style="margin-top:10px; color:#dc2626;">Немає в наявності</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php
require_once __DIR__ . '/../templates/footer.php';