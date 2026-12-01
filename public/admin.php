<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/db.php';

use Shop\Enum\OrderStatus;
use Shop\Repository\CategoryRepository;
use Shop\Repository\OrderRepository;
use Shop\Repository\ProductRepository;
use Shop\Repository\SiteBlockRepository;
use Shop\Service\CatalogService;
use Shop\Service\OrderStatusService;
use Shop\ValueObject\Money;

$pdo = getDbConnection();

$categoryRepo = new CategoryRepository($pdo);
$productRepo = new ProductRepository($pdo);
$orderRepo = new OrderRepository($pdo);
$blockRepo = new SiteBlockRepository($pdo);

$catalogService = new CatalogService($categoryRepo, $productRepo);
$orderStatusService = new OrderStatusService($pdo, $productRepo, $orderRepo);

$adminPassword = '123';
$error = null;
$notice = null;

$allowedTabs = ['catalog', 'orders', 'pages'];
$activeTab = (string) ($_GET['tab'] ?? 'catalog');
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'catalog';
}

$pageConfig = [
    'home' => [
        'label' => 'Головна',
        'block_key' => 'home_hero',
        'heading' => 'Головна — стартова секція',
    ],
    'about' => [
        'label' => 'Про нас',
        'block_key' => 'about_story',
        'heading' => 'Про нас — основна секція',
    ],
    'contacts' => [
        'label' => 'Контакти',
        'block_key' => 'contacts_info',
        'heading' => 'Контакти — контактна секція',
    ],
];

$activePage = (string) ($_GET['page'] ?? 'home');
if (!array_key_exists($activePage, $pageConfig)) {
    $activePage = 'home';
}

if (isset($_GET['logout'])) {
    unset($_SESSION['is_admin']);
    header('Location: /admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if (($_POST['password'] ?? '') === $adminPassword) {
        $_SESSION['is_admin'] = true;
        header('Location: /admin.php?tab=catalog');
        exit;
    }
    $loginError = 'Невірний пароль';
}

$isAdmin = !empty($_SESSION['is_admin']);

$redirectUrl = static function (string $tab, ?string $page = null, array $query = []) use ($allowedTabs, $pageConfig): string {
    $safeTab = in_array($tab, $allowedTabs, true) ? $tab : 'catalog';
    $params = ['tab' => $safeTab];

    if ($safeTab === 'pages') {
        $safePage = ($page !== null && array_key_exists($page, $pageConfig)) ? $page : 'home';
        $params['page'] = $safePage;
    }

    foreach ($query as $k => $v) {
        $params[$k] = $v;
    }

    return '/admin.php?' . http_build_query($params);
};

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $returnTab = (string) ($_POST['return_tab'] ?? $activeTab);
    $returnPage = (string) ($_POST['return_page'] ?? $activePage);

    try {
        if ($action === 'save_site_block') {
            $blockKey = (string) ($_POST['block_key'] ?? '');
            $allowedKeys = array_column($pageConfig, 'block_key');

            if (in_array($blockKey, $allowedKeys, true)) {
                $title = trim((string) ($_POST['title'] ?? ''));
                $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
                $body = trim((string) ($_POST['body'] ?? ''));
                $mission = trim((string) ($_POST['mission'] ?? ''));

                $blockRepo->upsert($blockKey, $title, $body, $subtitle, $mission);
                header('Location: ' . $redirectUrl('pages', $returnPage, ['block_saved' => 1]));
                exit;
            }
        }

        if ($action === 'add_category') {
            $catalogService->addCategory((string) ($_POST['name'] ?? ''));
            header('Location: ' . $redirectUrl($returnTab, $returnPage, ['saved' => 1]));
            exit;
        }

        if ($action === 'delete_category') {
            $catalogService->deleteCategory((int) ($_POST['category_id'] ?? 0));
            header('Location: ' . $redirectUrl($returnTab, $returnPage, ['saved' => 1]));
            exit;
        }

        if ($action === 'add_product') {
            $priceMoney = Money::fromUahInput($_POST['price_uah'] ?? 0);
            $catalogService->addProduct(
                (string) ($_POST['title'] ?? ''),
                $priceMoney->cents,
                (int) ($_POST['stock'] ?? 0),
                (int) ($_POST['category_id'] ?? 0)
            );
            header('Location: ' . $redirectUrl($returnTab, $returnPage, ['saved' => 1]));
            exit;
        }

        if ($action === 'delete_product') {
            $catalogService->deleteProduct((int) ($_POST['product_id'] ?? 0));
            header('Location: ' . $redirectUrl($returnTab, $returnPage, ['saved' => 1]));
            exit;
        }

        if ($action === 'change_category') {
            $catalogService->changeProductCategory(
                (int) ($_POST['product_id'] ?? 0),
                (int) ($_POST['category_id'] ?? 0)
            );
            header('Location: ' . $redirectUrl($returnTab, $returnPage, ['saved' => 1]));
            exit;
        }

        if ($action === 'restock') {
            $catalogService->restockProduct(
                (int) ($_POST['product_id'] ?? 0),
                (int) ($_POST['add_qty'] ?? 0)
            );
            header('Location: ' . $redirectUrl($returnTab, $returnPage, ['saved' => 1]));
            exit;
        }

        if ($action === 'change_order_status') {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $newStatus = OrderStatus::tryFrom((string) ($_POST['status'] ?? ''));

            if ($orderId <= 0 || $newStatus === null) {
                $error = 'Некоректний статус замовлення.';
            } else {
                $orderStatusService->changeStatus($orderId, $newStatus);
                header('Location: ' . $redirectUrl('orders', null, ['status_updated' => 1]));
                exit;
            }
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['status_updated'])) {
    $notice = 'Статус замовлення оновлено.';
} elseif (isset($_GET['block_saved'])) {
    $notice = 'Секцію сторінки збережено.';
} elseif (isset($_GET['saved'])) {
    $notice = 'Зміни збережено.';
}

$categories = ($isAdmin && $activeTab === 'catalog') ? $categoryRepo->allOrderedById() : [];
$products = ($isAdmin && $activeTab === 'catalog') ? $productRepo->allOrderedById() : [];
$orders = ($isAdmin && $activeTab === 'orders') ? $orderRepo->allWithSummary() : [];

$currentPageMeta = $pageConfig[$activePage];
$currentBlock = ($isAdmin && $activeTab === 'pages')
    ? ($blockRepo->findByKey($currentPageMeta['block_key']) ?? ['title' => '', 'subtitle' => '', 'body' => '', 'mission' => ''])
    : ['title' => '', 'subtitle' => '', 'body' => '', 'mission' => ''];

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Адмінка</title>
    <link rel="stylesheet" href="/assets/admin.css">
</head>
<body>
<div class="admin-topbar">
    <strong>Адмін-панель</strong>
    <div>
        <a href="/">← На вітрину</a>
        <?php if ($isAdmin): ?>
            <a href="/admin.php?logout=1">Вийти</a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-wrap">
<?php if (!$isAdmin): ?>
    <div class="panel">
        <h2>Вхід в адмінку</h2>
        <?php if (!empty($loginError)): ?>
            <p class="badge-zero"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="POST" action="/admin.php" class="form-row">
            <input type="hidden" name="action" value="login">
            <input type="password" name="password" placeholder="Пароль (123)" required>
            <button type="submit">Увійти</button>
        </form>
    </div>
<?php else: ?>
    <div class="panel" style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>">
            Каталог і склад
        </a>
        <a href="<?= htmlspecialchars($redirectUrl('orders'), ENT_QUOTES, 'UTF-8') ?>">
            Замовлення
        </a>
        <a href="<?= htmlspecialchars($redirectUrl('pages', 'home'), ENT_QUOTES, 'UTF-8') ?>">
            Сторінки
        </a>
    </div>

    <?php if ($notice !== null): ?>
        <div class="panel"><p><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p></div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="panel"><p class="badge-zero"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p></div>
    <?php endif; ?>

    <?php if ($activeTab === 'catalog'): ?>
        <div class="panel">
            <h2>Категорії</h2>
            <form method="POST" action="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>" class="form-row" style="margin-bottom:14px;">
                <input type="hidden" name="action" value="add_category">
                <input type="hidden" name="return_tab" value="catalog">
                <input type="text" name="name" placeholder="Назва нової категорії" required>
                <button type="submit">Додати категорію</button>
            </form>

            <div class="form-row" style="gap:10px;">
                <?php foreach ($categories as $cat): ?>
                    <?php $catId = (int) $cat['id']; ?>
                    <div style="display:inline-flex; align-items:center; gap:6px; background:#f8fafc; border:1px solid #cbd5e1; padding:5px 10px; border-radius:6px;">
                        <span>#<?= $catId ?> <strong><?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                        <form method="POST" action="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>" style="margin:0;">
                            <input type="hidden" name="action" value="delete_category">
                            <input type="hidden" name="return_tab" value="catalog">
                            <input type="hidden" name="category_id" value="<?= $catId ?>">
                            <button type="submit" style="background:#dc2626; padding:2px 7px; font-size:12px;">✕</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="panel">
            <h2>Додати товар</h2>
            <form method="POST" action="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>" class="form-row">
                <input type="hidden" name="action" value="add_product">
                <input type="hidden" name="return_tab" value="catalog">
                <input type="text" name="title" placeholder="Назва" required>
                <select name="category_id">
                    <option value="0">Без категорії</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>">
                            <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="price_uah" placeholder="Ціна в грн (напр. 150 або 150.50)" required>
                <input type="number" name="stock" placeholder="Залишок" value="1" required>
                <button type="submit">Додати</button>
            </form>
        </div>

        <div class="panel">
            <h2>Поповнити залишок</h2>
            <form method="POST" action="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>" class="form-row">
                <input type="hidden" name="action" value="restock">
                <input type="hidden" name="return_tab" value="catalog">
                <select name="product_id">
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int) $product['id'] ?>">
                            <?= htmlspecialchars((string) $product['title'], ENT_QUOTES, 'UTF-8') ?> (зараз: <?= (int) $product['stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="add_qty" value="5" min="1" required>
                <button type="submit">Додати на склад</button>
            </form>
        </div>

        <div class="panel">
            <h2>Товари</h2>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Назва</th>
                    <th>Категорія</th>
                    <th>Ціна</th>
                    <th>Залишок</th>
                    <th>Швидке поповнення</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <?php
                    $pid = (int) $product['id'];
                    $stock = (int) $product['stock'];
                    $catId = (int) ($product['category_id'] ?? 0);
                    $priceMoney = new Money((int) $product['price_cents']);
                    ?>
                    <tr>
                        <td>#<?= $pid ?></td>
                        <td><?= htmlspecialchars((string) $product['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="POST" action="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>" class="form-row" style="gap:6px;">
                                <input type="hidden" name="action" value="change_category">
                                <input type="hidden" name="return_tab" value="catalog">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <select name="category_id" onchange="this.form.submit()" style="padding:5px 8px;">
                                    <option value="0" <?= $catId === 0 ? 'selected' : '' ?>>Без категорії</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php $optionId = (int) $cat['id']; ?>
                                        <option value="<?= $optionId ?>" <?= $optionId === $catId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td><?= htmlspecialchars($priceMoney->formatUah(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="<?= $stock === 0 ? 'badge-zero' : '' ?>"><?= $stock ?></td>
                        <td>
                            <form method="POST" action="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>" class="form-row" style="gap:6px;">
                                <input type="hidden" name="action" value="restock">
                                <input type="hidden" name="return_tab" value="catalog">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <input type="number" name="add_qty" value="1" min="1" style="width:70px; padding:5px 8px;">
                                <button type="submit" style="padding:5px 10px;">+ Додати</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="<?= htmlspecialchars($redirectUrl('catalog'), ENT_QUOTES, 'UTF-8') ?>" style="margin:0;">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="return_tab" value="catalog">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <button type="submit" style="background:#dc2626; padding:5px 9px;">Видалити</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($activeTab === 'orders'): ?>
        <div class="panel">
            <h2>Замовлення</h2>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Товари</th>
                    <th>К-сть</th>
                    <th>Сума</th>
                    <th>Статус</th>
                    <th>Дата</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $orderId = (int) $order['id'];
                    $currentStatus = OrderStatus::tryFrom((string) ($order['status'] ?? '')) ?? OrderStatus::Pending;
                    $totalMoney = new Money((int) $order['total_cents']);
                    ?>
                    <tr>
                        <td>#<?= $orderId ?></td>
                        <td><?= htmlspecialchars((string) $order['items_summary'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $order['total_qty'] ?></td>
                        <td><strong><?= htmlspecialchars($totalMoney->formatUah(), ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td>
                            <div style="margin-bottom:6px;">
                                <strong><?= htmlspecialchars($currentStatus->label(), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <form method="POST" action="<?= htmlspecialchars($redirectUrl('orders'), ENT_QUOTES, 'UTF-8') ?>" class="form-row" style="gap:6px;">
                                <input type="hidden" name="action" value="change_order_status">
                                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                <select name="status" style="padding:5px 8px;">
                                    <?php foreach (OrderStatus::cases() as $case): ?>
                                        <option value="<?= htmlspecialchars($case->value, ENT_QUOTES, 'UTF-8') ?>" <?= $case === $currentStatus ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($case->label(), ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" style="padding:5px 10px;">Зберегти</button>
                            </form>
                        </td>
                        <td><?= htmlspecialchars((string) $order['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($activeTab === 'pages'): ?>
        <div class="panel" style="display:flex; gap:10px; flex-wrap:wrap;">
            <?php foreach ($pageConfig as $slug => $meta): ?>
                <a href="<?= htmlspecialchars($redirectUrl('pages', $slug), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="panel">
            <h2><?= htmlspecialchars($currentPageMeta['heading'], ENT_QUOTES, 'UTF-8') ?></h2>
            <form method="POST" action="<?= htmlspecialchars($redirectUrl('pages', $activePage), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="save_site_block">
                <input type="hidden" name="return_tab" value="pages">
                <input type="hidden" name="return_page" value="<?= htmlspecialchars($activePage, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="block_key" value="<?= htmlspecialchars($currentPageMeta['block_key'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-row" style="margin-bottom:10px;">
                    <input
                        type="text"
                        name="title"
                        value="<?= htmlspecialchars((string) ($currentBlock['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Заголовок секції"
                        style="flex:1;"
                    >
                    <button type="submit">Зберегти</button>
                </div>

                <?php if ($activePage === 'about'): ?>
                    <input
                        type="text"
                        name="subtitle"
                        value="<?= htmlspecialchars((string) ($currentBlock['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Підзаголовок (Про нас)"
                        style="width:100%; box-sizing:border-box; padding:8px; margin-bottom:10px;"
                    >
                <?php endif; ?>

                <textarea
                    name="body"
                    rows="5"
                    placeholder="Текст секції"
                    style="width:100%; box-sizing:border-box; padding:8px;"
                ><?= htmlspecialchars((string) ($currentBlock['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

                <?php if ($activePage === 'about'): ?>
                    <textarea
                        name="mission"
                        rows="3"
                        placeholder="Місія / переваги"
                        style="width:100%; box-sizing:border-box; padding:8px; margin-top:10px;"
                    ><?= htmlspecialchars((string) ($currentBlock['mission'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>