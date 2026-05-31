<?php
$title = $pageTitle ?? 'Hesabım';
$activePage = $activePage ?? '';
$displayName = trim(($_SESSION['user_name'] ?? 'Kullanıcı') . ' ' . ($_SESSION['user_surname'] ?? ''));
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$dropdownMenu = [
    ['key' => 'dashboard', 'href' => 'bana-ozel-ozet', 'icon' => 'fa-file-invoice', 'label' => 'Bana Özel Özet'],
    ['key' => 'listings', 'href' => 'ilanlarim', 'icon' => 'fa-tags', 'label' => 'İlanlarım'],
    ['key' => 'favorites', 'href' => 'favorilerim', 'icon' => 'fa-heart', 'label' => 'Favorilerim'],
    ['key' => 'cart', 'href' => 'sepetim', 'icon' => 'fa-cart-shopping', 'label' => 'Sepetim'],
    ['key' => 'vehicle', 'href' => 's-aracim', 'icon' => 'fa-car', 'label' => 'S-ARACIM'],
    ['key' => 'purchases', 'href' => 'alim-islemlerim', 'icon' => 'fa-arrow-turn-down', 'label' => 'Alım İşlemlerim'],
    ['key' => 'credits', 'href' => 'kredi-basvurularim', 'icon' => 'fa-percent', 'label' => 'Kredi Başvurularım'],
    ['key' => 'sales', 'href' => 'satis-islemlerim', 'icon' => 'fa-arrow-turn-up', 'label' => 'Satış İşlemlerim'],
    ['key' => 'profile', 'href' => 'profil', 'icon' => 'fa-gear', 'label' => 'Hesabım'],
];

$accountGroups = [
    ['title' => null, 'items' => [
        ['key' => 'dashboard', 'href' => 'bana-ozel-ozet', 'icon' => null, 'label' => 'Özet'],
        ['key' => 'listings', 'href' => 'ilanlarim', 'icon' => null, 'label' => 'İlan Yönetimi'],
        ['key' => 'active-listings', 'href' => 'ilanlarim', 'icon' => 'fa-newspaper', 'label' => 'Yayında olanlar'],
        ['key' => 'passive-listings', 'href' => 'ilanlarim', 'icon' => 'fa-newspaper', 'label' => 'Yayında olmayanlar'],
    ]],
    ['title' => 'Favorilerim', 'items' => [
        ['key' => 'favorites', 'href' => 'favorilerim', 'icon' => 'fa-star', 'label' => 'Favori İlanlarım'],
        ['key' => 'favorite-searches', 'href' => 'favorilerim', 'icon' => 'fa-magnifying-glass', 'label' => 'Favori Aramalarım'],
        ['key' => 'favorite-sellers', 'href' => 'favorilerim', 'icon' => 'fa-store', 'label' => 'Favori Satıcılarım'],
    ]],
    ['title' => 'Mesajlaşma', 'items' => [
        ['key' => 'messages', 'href' => 'mesajlar', 'icon' => 'fa-message', 'label' => 'Mesajlar'],
        ['key' => 'questions', 'href' => 'soru-cevap', 'icon' => 'fa-comments', 'label' => 'Soru - Cevap'],
    ]],
    ['title' => 'Alışveriş ve Yepy İşlemlerim', 'items' => [
        ['key' => 'purchases', 'href' => 'alim-islemlerim', 'icon' => 'fa-bag-shopping', 'label' => 'Alım İşlemlerim'],
        ['key' => 'credits', 'href' => 'kredi-basvurularim', 'icon' => 'fa-percent', 'label' => 'Kredi Başvurularım'],
        ['key' => 'secure-payment', 'href' => 's-param-guvende', 'icon' => 'fa-shield-halved', 'label' => 'S-Param Güvende'],
        ['key' => 'secure-commerce', 'href' => 'guvenli-e-ticaret', 'icon' => 'fa-bag-shopping', 'label' => 'Güvenli E-Ticaret'],
        ['key' => 'offers', 'href' => 'alisveris-teklifleri', 'icon' => 'fa-percent', 'label' => 'Alışveriş teklifleri'],
        ['key' => 'yepy', 'href' => 'yepy-islemlerim', 'icon' => 'fa-circle-nodes', 'label' => 'Yepy İşlemlerim'],
    ]],
    ['title' => null, 'items' => [
        ['key' => 'notifications', 'href' => 'bildirimler', 'icon' => null, 'label' => 'Bildirimler'],
        ['key' => 'expertise', 'href' => 'oto-ekspertiz', 'icon' => null, 'label' => 'Oto Ekspertiz'],
        ['key' => 'profile', 'href' => 'hesabim-ve-ayarlar', 'icon' => null, 'label' => 'Hesabım ve Ayarlar'],
    ]],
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
    <link rel="stylesheet" href="public/home.css?v=8">
    <link rel="stylesheet" href="public/account.css?v=7">
</head>
<body>
<header class="site-topbar">
    <div class="topbar-inner">
        <a href="/" class="brand">BeratToraman</a>
        <form action="/" method="GET" class="top-search">
            <input type="text" name="search" placeholder="Kelime, ilan no veya mağaza adı ile ara">
            <button type="submit" aria-label="Ara"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <nav class="top-actions">
            <a href="mesajlar" class="top-icon-action" title="Mesajlar" aria-label="Mesajlar"><i class="fa-solid fa-message"></i></a>
            <a href="bildirimler" class="top-icon-action" title="Bildirimler" aria-label="Bildirimler"><i class="fa-solid fa-bell"></i></a>
            <div class="dropdown">
                <button type="button" onclick="toggleUserMenu()" class="user-button">
                    <i class="fa-solid fa-user"></i>
                    <?= $e($displayName ?: 'Kullanıcı') ?>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div id="userDropdown" class="dropdown-menu">
                    <?php foreach ($dropdownMenu as $item): ?>
                        <a href="<?= $e($item['href']) ?>" class="<?= $activePage === $item['key'] ? 'active-menu-item' : '' ?>">
                            <i class="fa-solid <?= $e($item['icon']) ?>"></i> <?= $e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                    <a href="logout" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Çıkış Yap</a>
                </div>
            </div>
            <a href="add-listing" class="post-button">Ücretsiz İlan Ver</a>
        </nav>
    </div>
</header>

<main class="account-shell">
    <aside class="account-sidebar">
        <nav class="account-menu">
            <?php foreach ($accountGroups as $group): ?>
                <?php if ($group['title']): ?><strong class="account-menu-title"><?= $e($group['title']) ?></strong><?php endif; ?>
                <?php foreach ($group['items'] as $item): ?>
                    <a href="<?= $e($item['href']) ?>" class="<?= $activePage === $item['key'] ? 'is-active' : '' ?>">
                        <?php if ($item['icon']): ?><i class="fa-solid <?= $e($item['icon']) ?>"></i><?php endif; ?>
                        <span><?= $e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
    </aside>

    <section class="account-content">
        <?php require base_path('app/Views/' . $contentView . '.php'); ?>
    </section>
</main>

<script>
function toggleUserMenu() {
    document.getElementById("userDropdown").classList.toggle("show");
}
window.onclick = function(event) {
    if (!event.target.matches(".user-button") && !event.target.closest(".user-button")) {
        var dropdown = document.getElementById("userDropdown");
        if (dropdown) dropdown.classList.remove("show");
    }
}
</script>
<?php require base_path('app/Legacy/ai-widget.php'); ?>
<?php require base_path('app/Legacy/footer.php'); ?>
</body>
</html>
