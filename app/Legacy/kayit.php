<?php
$dbError = '';
try {
    require 'db.php';
} catch (Throwable $e) {
    $dbError = 'Veritabanı bağlantısı kurulamadı: ' . $e->getMessage();
}

$mesaj = '';
$mesajTuru = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === '') {
    $ad = trim($_POST['first_name'] ?? '');
    $soyad = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['phone'] ?? '');
    $plainPassword = $_POST['password'] ?? '';

    if ($ad === '' || $soyad === '' || $email === '' || $telefon === '' || $plainPassword === '') {
        $mesaj = 'Lütfen tüm alanları doldurun.';
        $mesajTuru = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesaj = 'Lütfen geçerli bir e-posta adresi yazın.';
        $mesajTuru = 'error';
    } elseif (strlen($plainPassword) < 6) {
        $mesaj = 'Şifre en az 6 karakter olmalı.';
        $mesajTuru = 'error';
    } else {
        $sifre = password_hash($plainPassword, PASSWORD_DEFAULT);
        $dogrulamaKodu = (string) random_int(100000, 999999);

        try {
            $kontrol = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $kontrol->execute([$email]);

            if ($kontrol->fetch()) {
                $mesaj = 'Bu e-posta adresi zaten sistemde kayıtlı. Giriş yapmayı deneyebilirsin.';
                $mesajTuru = 'error';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (first_name, last_name, email, phone, password, verification_code, is_verified) VALUES (?, ?, ?, ?, ?, ?, 0)');
                $stmt->execute([$ad, $soyad, $email, $telefon, $sifre, $dogrulamaKodu]);
                $newUserId = (int) $pdo->lastInsertId();

                if ($newUserId > 0 && userColumnExists($pdo, 'name')) {
                    try {
                        $nameUpdate = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
                        $nameUpdate->execute([trim($ad . ' ' . $soyad), $newUserId]);
                    } catch (Throwable $ignored) {
                    }
                }

                $safeAd = htmlspecialchars($ad, ENT_QUOTES, 'UTF-8');
                $safeSoyad = htmlspecialchars($soyad, ENT_QUOTES, 'UTF-8');
                $mailIcerik = "
                    <div style='background:#f4f6f9;font-family:Arial,sans-serif;padding:32px 18px;color:#1f2933;'>
                        <div style='max-width:620px;margin:0 auto;background:#fff;border:1px solid #d9dee8;border-top:5px solid #ffd200;padding:34px;'>
                            <h2 style='margin:0 0 16px;color:#111827;'>Hesap doğrulama kodun</h2>
                            <p style='font-size:15px;line-height:1.6;'>Merhaba <strong>{$safeAd} {$safeSoyad}</strong>,</p>
                            <p style='font-size:15px;line-height:1.6;'>BeratToraman hesabını aktif etmek için aşağıdaki 6 haneli kodu doğrulama ekranına gir.</p>
                            <div style='background:#f3f5f8;border:1px solid #d9dee8;color:#111827;font-size:30px;font-weight:bold;letter-spacing:7px;margin:24px 0;padding:16px;text-align:center;'>{$dogrulamaKodu}</div>
                            <p style='font-size:13px;color:#5f6b7a;'>Bu işlemi sen yapmadıysan bu e-postayı yok sayabilirsin.</p>
                        </div>
                    </div>
                ";

                $mailSonuc = mailGonder($email, "$ad $soyad", 'Hesap Doğrulama Kodu', $mailIcerik);

                if ($mailSonuc === true) {
                    header('Location: dogrula?email=' . urlencode($email));
                    exit;
                }

                $mesaj = 'Kayıt oluşturuldu ancak doğrulama e-postası gönderilemedi. Hata: ' . $mailSonuc;
                $mesajTuru = 'error';
            }
        } catch (Throwable $e) {
            $mesaj = 'Kayıt işlemi tamamlanamadı: ' . $e->getMessage();
            $mesajTuru = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Üye Ol | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/home.css?v=8">
    <link rel="stylesheet" href="/public/footer.css?v=3">
    <link rel="stylesheet" href="/public/auth_style.css?v=5">
</head>
<body class="auth-page">
<?php require 'header-fragment.php'; ?>

<main class="auth-shell">
    <section class="auth-intro">
        <h1>Ücretsiz üye ol, ilan dünyasına hemen katıl.</h1>
        <p>İlan ver, favorilerini kaydet, mesajlarını takip et ve güvenli alışveriş adımlarını tek panelden yönet.</p>
        <div class="auth-benefits">
            <span><i class="fa-solid fa-plus"></i> Ücretsiz ilan yayınla</span>
            <span><i class="fa-solid fa-envelope"></i> Alıcılarla kolayca mesajlaş</span>
            <span><i class="fa-solid fa-chart-line"></i> İlan performansını takip et</span>
        </div>
    </section>

    <section class="auth-card">
        <h2>Üye Ol</h2>
        <p>Hesabını oluşturmak için bilgilerini gir.</p>

        <?php if ($mesaj !== ''): ?>
            <div class="auth-alert <?= $mesajTuru === 'success' ? 'success' : '' ?>"><?= htmlspecialchars($mesaj, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($dbError): ?>
            <div class="auth-alert"><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form action="kayit" method="POST">
            <div class="input-group">
                <label>Adınız</label>
                <input type="text" name="first_name" required>
            </div>
            <div class="input-group">
                <label>Soyadınız</label>
                <input type="text" name="last_name" required>
            </div>
            <div class="input-group">
                <label>E-posta Adresi</label>
                <input type="email" name="email" required>
            </div>
            <div class="input-group">
                <label>Telefon Numarası</label>
                <input type="tel" name="phone" placeholder="05XX XXX XX XX" required>
            </div>
            <div class="input-group">
                <label>Şifre</label>
                <input type="password" name="password" minlength="6" required>
            </div>

            <button type="submit" class="btn-submit">Üye Ol</button>
        </form>

        <div class="auth-footer">
            Zaten hesabın var mı? <a href="login">Giriş Yap</a>
        </div>
    </section>
</main>

<?php require 'ai-widget.php'; ?>
</body>
</html>
