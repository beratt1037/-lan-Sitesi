<?php
$dbError = '';
try {
    require 'db.php';
} catch (Throwable $e) {
    $dbError = 'Veritabanı bağlantısı kurulamadı: ' . $e->getMessage();
}

$mesaj = '';
$durum = '';
$gelenEmail = trim($_GET['email'] ?? $_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === '') {
    $email = trim($_POST['email'] ?? '');
    $girilenKod = trim($_POST['kod'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $girilenKod)) {
        $durum = 'error';
        $mesaj = 'Lütfen e-posta adresini ve 6 haneli doğrulama kodunu kontrol edin.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND verification_code = ? LIMIT 1');
            $stmt->execute([$email, $girilenKod]);
            $user = $stmt->fetch();

            if ($user) {
                $update = $pdo->prepare('UPDATE users SET is_verified = 1, verification_code = NULL WHERE id = ?');
                $update->execute([$user['id']]);

                $durum = 'success';
                $mesaj = 'Hesabınız doğrulandı. Giriş sayfasına yönlendiriliyorsunuz...';
                header('refresh:2;url=login');
            } else {
                $durum = 'error';
                $mesaj = 'Kod hatalı veya süresi geçmiş. Lütfen e-postanı kontrol edip tekrar dene.';
            }
        } catch (Throwable $e) {
            $durum = 'error';
            $mesaj = 'Doğrulama işlemi tamamlanamadı: ' . $e->getMessage();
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
    <title>Hesap Doğrulama | BeratToraman</title>
    <link rel="stylesheet" href="/public/footer.css?v=3">
    <style>
        body { align-items: center; background: #f4f6f9; color: #1f2933; display: flex; font-family: Arial, sans-serif; justify-content: center; margin: 0; min-height: 100vh; padding: 24px; }
        .box { background: #fff; border: 1px solid #d9dee8; box-shadow: 0 12px 32px rgba(31, 41, 55, .08); box-sizing: border-box; max-width: 420px; padding: 32px; text-align: center; width: 100%; }
        h1 { font-size: 24px; margin: 0 0 10px; }
        p { color: #5f6b7a; font-size: 14px; line-height: 1.55; margin: 0 0 20px; }
        input[type="text"] { border: 1px solid #cfd7e3; box-sizing: border-box; font: inherit; font-size: 22px; height: 48px; letter-spacing: 7px; padding: 0 12px; text-align: center; width: 100%; }
        input[type="text"]:focus { border-color: #2f9be6; box-shadow: 0 0 0 3px rgba(47, 155, 230, .14); outline: 0; }
        button { background: #2f9be6; border: 0; color: #fff; cursor: pointer; font: inherit; font-weight: 700; height: 42px; margin-top: 14px; width: 100%; }
        button:hover { background: #1f86cf; }
        .alert { border: 1px solid #f1b8b8; background: #fff2f2; color: #a30000; font-size: 13px; line-height: 1.45; margin-bottom: 16px; padding: 10px 12px; }
        .alert.success { background: #effaf3; border-color: #a7dfba; color: #116329; }
        a { color: #003399; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <main class="box">
        <h1>Hesap Doğrulama</h1>
        <p><?= $gelenEmail ? htmlspecialchars($gelenEmail, ENT_QUOTES, 'UTF-8') . ' adresine' : 'E-posta adresine' ?> gelen 6 haneli kodu gir.</p>

        <?php if ($dbError): ?>
            <div class="alert"><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($mesaj): ?>
            <div class="alert <?= $durum === 'success' ? 'success' : '' ?>"><?= htmlspecialchars($mesaj, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($durum !== 'success'): ?>
            <form method="POST" action="dogrula">
                <input type="hidden" name="email" value="<?= htmlspecialchars($gelenEmail, ENT_QUOTES, 'UTF-8') ?>">
                <input type="text" name="kod" placeholder="123456" maxlength="6" inputmode="numeric" required>
                <button type="submit">Doğrula</button>
            </form>
        <?php else: ?>
            <a href="login">Beklemek istemiyorsan giriş yap</a>
        <?php endif; ?>
    </main>
<?php require 'ai-widget.php'; ?>
</body>
</html>
