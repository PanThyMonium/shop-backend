<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/db.php';

use Shop\Repository\SiteBlockRepository;

$pdo = getDbConnection();
$blockRepo = new SiteBlockRepository($pdo);

$about = $blockRepo->findByKey('about_story') ?? [
    'title' => 'Про нас',
    'subtitle' => '',
    'body' => '',
    'mission' => '',
];

$subtitle = (string) ($about['subtitle'] ?? '');
$mission = (string) ($about['mission'] ?? '');

$pageTitle = 'Про нас';
require_once __DIR__ . '/../templates/header.php';
?>

<main class="container">
    <section class="about-section" style="padding:24px 0;">
        <h1><?= htmlspecialchars((string) ($about['title'] ?? 'Про нас'), ENT_QUOTES, 'UTF-8') ?></h1>

        <?php if ($subtitle !== ''): ?>
            <p><strong><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>

        <p><?= nl2br(htmlspecialchars((string) ($about['body'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>

        <?php if ($mission !== ''): ?>
            <div style="margin-top:16px;">
                <p><?= nl2br(htmlspecialchars($mission, ENT_QUOTES, 'UTF-8')) ?></p>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php
require_once __DIR__ . '/../templates/footer.php';