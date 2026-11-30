<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
$pdo = getDbConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    'SELECT p.id, p.category_id, p.title, p.price_cents, p.stock, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = :id'
);
$stmt->execute(['id' => $id]);
$product = $stmt->fetch() ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart' && $product !== null) {
    $stock = (int) $product['stock'];
    $qty = max(1, (int) ($_POST['qty'] ?? 1));

    if ($stock > 0) {
        $_SESSION['cart'] ??= [];
        $current = (int) ($_SESSION['cart'][$id] ?? 0);
        $_SESSION['cart'][$id] = min($stock, $current + $qty);
    }

    header('Location: /product.php?id=' . $id . '&added=1');
    exit;
}

$pageTitle = $product !== null ? (string) $product['title'] : 'Товар не знайдено';
require_once __DIR__ . '/../templates/header.php';
?>

<p><a href="/">← Назад до каталогу</a></p>

<?php if ($product === null): ?>
    <div class="notice">Товар не знайдено.</div>
<?php else: ?>
    <?php
    $stock = (int) $product['stock'];
    $catName = (string) ($product['category_name'] ?: 'Без категорії');
    ?>
    <?php if (isset($_GET['added'])): ?>
        <div class="notice">Товар додано до кошика.</div>
    <?php endif; ?>

    <div class="card" style="max-width:520px;">
        <div>
            <div class="meta">Категорія: <?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?></div>
            <h1 style="margin:6px 0 10px;"><?= htmlspecialchars((string) $product['title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="price" style="font-size:20px; margin-bottom:8px;"><?= (int) $product['price_cents'] ?> коп.</div>
            <div class="meta">Наявність на складі: <?= $stock ?> шт.</div>
        </div>

        <?php if ($stock > 0): ?>
            <form method="POST" action="/product.php?id=<?= $id ?>" style="display:flex; gap:8px; align-items:center; margin-top:12px;">
                <input type="hidden" name="action" value="add_to_cart">
                <input type="number" name="qty" value="1" min="1" max="<?= $stock ?>" style="width:80px;">
                <button type="submit">Додати в кошик</button>
                <a class="btn" href="/cart.php" style="background:#2563eb;">Перейти в кошик</a>
            </form>
        <?php else: ?>
            <div class="meta" style="margin-top:12px;">Немає в наявності</div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>