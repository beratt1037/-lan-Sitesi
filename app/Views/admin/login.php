<?php
$error = $error ?? '';
$setupUser = $setupUser ?? ['email' => '', 'password' => ''];
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Girişi | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/admin.css?v=1">
</head>
<body class="admin-login-page">
<main class="admin-login-shell">
    <section class="admin-login-intro">
        <a href="/" class="admin-brand"><span>B</span> Admin</a>
        <h1>İlan denetimi, üye takibi ve işlem kayıtları tek panelde.</h1>
        <p>Uygunsuz ilanları yayına çıkmadan inceleyin, üyelerin ilan ve satın alma hareketlerini takip edin.</p>
        <div class="admin-login-features">
            <span><i class="fa-solid fa-check"></i> İlan onay/red akışı</span>
            <span><i class="fa-solid fa-users"></i> Üye ve aktivite görünümü</span>
            <span><i class="fa-solid fa-clock-rotate-left"></i> Admin işlem kayıtları</span>
        </div>
    </section>

    <section class="admin-login-card">
        <h2>Admin Girişi</h2>
        <p>Yönetim paneline devam etmek için giriş yapın.</p>

        <?php if ($error): ?>
            <div class="admin-alert"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/admin/login">
            <label>
                E-posta
                <input type="email" name="email" required placeholder="admin@berattoraman.com">
            </label>
            <label>
                Şifre
                <input type="password" name="password" required placeholder="Şifreniz">
            </label>
            <button type="submit">Giriş Yap</button>
        </form>

        <div class="admin-setup-note">
            <strong>İlk kurulum hesabı</strong>
            <span><?= $e($setupUser['email'] ?? '') ?> / <?= $e($setupUser['password'] ?? '') ?></span>
            <small>Panel açıldıktan sonra bu bilgileri canlı ortamda değiştirin.</small>
        </div>
    </section>
</main>
</body>
</html>
