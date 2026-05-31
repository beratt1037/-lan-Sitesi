<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<header class="site-topbar">
    <div class="topbar-inner">
        <a href="/" class="brand">BeratToraman</a>
        <form action="/" method="GET" class="top-search">
            <input type="text" name="search" placeholder="Kelime, ilan no veya mağaza adı ile ara" value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" aria-label="Ara"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <nav class="top-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="mesajlar" class="top-icon-action" title="Mesajlar" aria-label="Mesajlar">💬</a>
                <a href="bildirimler" class="top-icon-action" title="Bildirimler" aria-label="Bildirimler">🔔</a>
                <a href="bana-ozel-ozet"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Kullanıcı', ENT_QUOTES, 'UTF-8') ?></a>
            <?php else: ?>
                <a href="login">Giriş Yap</a>
                <a href="register">Üye Ol</a>
            <?php endif; ?>
            <a href="add-listing" class="post-button">Ücretsiz İlan Ver</a>
        </nav>
    </div>
</header>
