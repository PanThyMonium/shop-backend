<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart = $_SESSION['cart'] ?? [];
$cartCount = 0;
foreach ($cart as $qty) {
    $cartCount += (int) $qty;
}

$pageTitle = $pageTitle ?? 'Магазин';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/">Shop</a>
        <nav class="nav">
            <a href="/">Головна</a>
            <a href="/about">Про нас</a>
            <a href="/contacts">Контакти</a>
            <a href="/admin">Адмінка</a>
            <a class="cart-link" href="/cart">Кошик (<?= $cartCount ?>)</a>
        </nav>
    </div>
</header>
<main class="container">