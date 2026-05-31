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
                <a href="mesajlar" class="top-icon-action" title="Mesajlar" aria-label="Mesajlar"><i class="fa-solid fa-message"></i></a>
                <a href="bildirimler" class="top-icon-action" title="Bildirimler" aria-label="Bildirimler"><i class="fa-solid fa-bell"></i></a>
                <div class="dropdown">
                    <button type="button" onclick="toggleMenu()" class="user-button">
                        <i class="fa-solid fa-user"></i>
                        <?= htmlspecialchars($_SESSION['user_name'] ?? 'Kullanıcı', ENT_QUOTES, 'UTF-8') ?>
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <div id="myDropdown" class="dropdown-menu">
                        <a href="bana-ozel-ozet"><i class="fa-solid fa-file-invoice"></i> Bana Özel Özet</a>
                        <a href="ilanlarim"><i class="fa-solid fa-tags"></i> İlanlarım</a>
                        <a href="favorilerim"><i class="fa-solid fa-heart"></i> Favoriler</a>
                        <a href="sepetim"><i class="fa-solid fa-cart-shopping"></i> Sepetim</a>
                        <a href="s-aracim"><i class="fa-solid fa-car"></i> S-ARACIM</a>
                        <a href="alim-islemlerim"><i class="fa-solid fa-arrow-turn-down"></i> Alım İşlemlerim</a>
                        <a href="satis-islemlerim"><i class="fa-solid fa-arrow-turn-up"></i> Satış İşlemlerim</a>
                        <a href="profil"><i class="fa-solid fa-gear"></i> Hesap Ayarlarım</a>
                        <a href="logout" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Çıkış Yap</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login">Giriş Yap</a>
                <a href="register">Üye Ol</a>
            <?php endif; ?>
            <a href="add-listing" class="post-button">Ücretsiz İlan Ver</a>
        </nav>
    </div>
</header>

<script>
function toggleMenu() {
    document.getElementById("myDropdown").classList.toggle("show");
}
window.addEventListener("click", function(event) {
    if (!event.target.matches(".user-button") && !event.target.closest(".user-button")) {
        var dropdown = document.getElementById("myDropdown");
        if (dropdown) dropdown.classList.remove("show");
    }
});
</script>
