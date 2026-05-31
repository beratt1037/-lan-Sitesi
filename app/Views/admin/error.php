<section class="admin-card admin-error-card">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <h1>Admin panel veriye erişemedi</h1>
    <p><?= htmlspecialchars($message ?? 'Veritabanı bağlantısını kontrol edin.', ENT_QUOTES, 'UTF-8') ?></p>
    <a href="/admin/login">Giriş Sayfasına Dön</a>
</section>
