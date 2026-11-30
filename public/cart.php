<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/db.php';

use Shop\Repository\OrderRepository;
use Shop\Repository\ProductRepository;
use Shop\Service\CartService;
use Shop\Service\CheckoutService;

function resolveSafeReturnUrl(string $raw): ?string
{
    $trimmed = trim($raw);
    if ($trimmed === '') {
        return null;
    }

    if (!str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
        return null;
    }

    if (preg_match('/[\r\n]/', $trimmed) === 1) {
        return null;
    }

    return $trimmed;
}

$pdo = getDbConnection();
$productRepo = new ProductRepository($pdo);
$orderRepo = new OrderRepository($pdo);
$cartService = new CartService($productRepo);
$checkoutService = new CheckoutService($pdo, $productRepo, $orderRepo);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$error = null;
$notice = null;
$orderedId = isset($_GET['ordered']) ? max(0, (int) $_GET['ordered']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'add') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            $qty = (int) ($_POST['qty'] ?? 1);
            $safeReturnTo = resolveSafeReturnUrl((string) ($_POST['return_to'] ?? ''));

            $result = $cartService->addItem($_SESSION['cart'], $productId, $qty);
            $_SESSION['cart'] = $result['cart'];

            if ($result['notice'] !== null) {
                $notice = $result['notice'];
            } else {
                header('Location: ' . ($safeReturnTo ?? '/cart.php'));
                exit;
            }
        } elseif ($action === 'remove') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            $_SESSION['cart'] = $cartService->removeItem($_SESSION['cart'], $productId);
            header('Location: /cart.php');
            exit;
        } elseif ($action === 'clear') {
            $_SESSION['cart'] = [];
            header('Location: /cart.php');
            exit;
        } elseif ($action === 'checkout') {
            $orderId = $checkoutService->checkout($_SESSION['cart']);
            $_SESSION['cart'] = [];
            header('Location: /cart.php?ordered=' . $orderId);
            exit;
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$summary = $cartService->buildSummary($_SESSION['cart']);
$cartRows = $summary['rows'];
$cartTotalMoney = $summary['total_money'];

$pageTitle = 'Кошик';
require_once __DIR__ . '/../templates/header.php';
?>

<main class="container">
    <h1>Кошик</h1>

    <?php if ($orderedId > 0): ?>
        <div class="alert success">
            Замовлення #<?= $orderedId ?> успішно оформлено.
        </div>
    <?php endif; ?>

    <?php if ($notice !== null): ?>
        <div class="alert info">
            <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="alert error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($cartRows === []): ?>
        <p>Ваш кошик порожній.</p>
        <p><a href="/index.php">Перейти до каталогу</a></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Товар</th>
                    <th>Ціна</th>
                    <th>Кількість</th>
                    <th>Сума</th>
                    <th>Дія</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cartRows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['unit_price_money']->formatKop(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $row['qty'] ?> шт.</td>
                        <td><?= htmlspecialchars($row['line_total_money']->formatKop(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" action="/cart.php" style="display:inline;">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <button type="submit">Видалити</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p><strong>Разом: <?= htmlspecialchars($cartTotalMoney->formatKop(), ENT_QUOTES, 'UTF-8') ?></strong></p>

        <div style="display:flex; gap:12px; align-items:center;">
            <form method="post" action="/cart.php">
                <input type="hidden" name="action" value="checkout">
                <button type="submit">Оформити замовлення</button>
            </form>

            <form method="post" action="/cart.php">
                <input type="hidden" name="action" value="clear">
                <button type="submit">Очистити кошик</button>
            </form>
        </div>
    <?php endif; ?>
</main>

<?php
require_once __DIR__ . '/../templates/footer.php';