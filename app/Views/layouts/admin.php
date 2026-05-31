<?php
$title = $pageTitle ?? 'Admin Panel';
$activePage = $activePage ?? '';
$pendingCount = (int) ($pendingCount ?? 0);
$adminName = $_SESSION['admin_name'] ?? 'Yönetici';
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$navItems = [
    ['key' => 'dashboard', 'href' => '/admin', 'icon' => 'fa-gauge-high', 'label' => 'Özet'],
    ['key' => 'listings', 'href' => '/admin/ilanlar', 'icon' => 'fa-tags', 'label' => 'İlan Denetimi', 'count' => $pendingCount],
    ['key' => 'users', 'href' => '/admin/kullanicilar', 'icon' => 'fa-users', 'label' => 'Üyeler'],
    ['key' => 'orders', 'href' => '/admin/satin-almalar', 'icon' => 'fa-bag-shopping', 'label' => 'Satın Almalar'],
    ['key' => 'logs', 'href' => '/admin/loglar', 'icon' => 'fa-clock-rotate-left', 'label' => 'İşlem Kayıtları'],
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title) ?> | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/admin.css?v=3">
</head>
<body class="admin-page">
<aside class="admin-sidebar">
    <a href="/admin" class="admin-brand"><span>B</span> Admin</a>
    <nav class="admin-nav">
        <?php foreach ($navItems as $item): ?>
            <a href="<?= $e($item['href']) ?>" class="<?= $activePage === $item['key'] ? 'is-active' : '' ?>">
                <i class="fa-solid <?= $e($item['icon']) ?>"></i>
                <span><?= $e($item['label']) ?></span>
                <?php if (!empty($item['count'])): ?><b><?= (int) $item['count'] ?></b><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-footer">
        <a href="/" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> Siteyi Aç</a>
        <a href="/admin/logout"><i class="fa-solid fa-right-from-bracket"></i> Çıkış Yap</a>
    </div>
</aside>

<main class="admin-main">
    <header class="admin-topbar">
        <div>
            <span>Yönetim Paneli</span>
            <strong><?= $e($title) ?></strong>
        </div>
        <div class="admin-user-chip">
            <i class="fa-solid fa-user-shield"></i>
            <?= $e($adminName) ?>
        </div>
    </header>

    <?php require base_path('app/Views/' . $contentView . '.php'); ?>
</main>
</body>
</html>
