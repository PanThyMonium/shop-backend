<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/db.php';

use Shop\Repository\SiteBlockRepository;

$pdo = getDbConnection();
$blockRepo = new SiteBlockRepository($pdo);

$contacts = $blockRepo->findByKey('contacts_info') ?? [
    'title' => 'Контакти',
    'body' => '',
];

$pageTitle = 'Контакти';
require_once __DIR__ . '/../templates/header.php';
?>

<main class="container">
    <section class="contacts-section" style="padding:24px 0;">
        <h1><?= htmlspecialchars($contacts['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= nl2br(htmlspecialchars($contacts['body'], ENT_QUOTES, 'UTF-8')) ?></p>
    </section>
</main>

<?php
require_once __DIR__ . '/../templates/footer.php';