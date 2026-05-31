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
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesaj = 'Lütfen geçerli bir e-posta adresi yazın.';
        $mesajTuru = 'error';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $mesaj = 'Bu e-posta adresi sistemde kayıtlı değil.';
                $mesajTuru = 'error';
            } else {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $update = $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?');
                $update->execute([$token, $expires, $user['id']]);

                $safeEmail = urlencode($email);
                $safeToken = urlencode($token);
                $link = siteBaseUrl() . "/sifre-sifirla?email={$safeEmail}&token={$safeToken}";
                $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                if ($name === '') {
                    $name = trim($user['name'] ?? '');
                }
                $safeName = htmlspecialchars($name !== '' ? $name : $email, ENT_QUOTES, 'UTF-8');
                $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');

                $icerik = "
                    <div style='background:#f4f6f9;font-family:Arial,sans-serif;padding:32px 18px;color:#1f2933;'>
                        <div style='max-width:620px;margin:0 auto;background:#fff;border:1px solid #d9dee8;border-top:5px solid #ffd200;padding:34px;'>
                            <h2 style='margin:0 0 16px;color:#111827;'>Şifre sıfırlama talebi</h2>
                            <p style='font-size:15px;line-height:1.6;'>Merhaba <strong>{$safeName}</strong>,</p>
                            <p style='font-size:15px;line-height:1.6;'>Hesabın için şifre sıfırlama talebi aldık. Yeni şifreni belirlemek için aşağıdaki butona tıklayabilirsin.</p>
                            <p style='margin:28px 0;'>
                                <a href='{$safeLink}' style='background:#2f9be6;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;display:inline-block;border-radius:4px;'>Şifremi Yenile</a>
                            </p>
                            <p style='font-size:13px;color:#5f6b7a;line-height:1.6;'>Buton çalışmazsa bu bağlantıyı tarayıcına yapıştır:<br><a href='{$safeLink}' style='color:#003399;'>{$safeLink}</a></p>
                            <p style='border-top:1px solid #edf0f5;margin-top:24px;padding-top:18px;font-size:12px;color:#7b8491;'>Bu bağlantı 1 saat geçerlidir. Talebi sen yapmadıysan bu e-postayı yok sayabilirsin.</p>
                        </div>
                    </div>
                ";

                $mailSonuc = mailGonder($email, $name, 'Şifre Sıfırlama Talebi', $icerik);

                if ($mailSonuc === true) {
                    $mesaj = 'Şifre sıfırlama bağlantısı e-posta adresine gönderildi.';
                    $mesajTuru = 'success';
                } else {
                    $mesaj = $mailSonuc;
                    $mesajTuru = 'error';
                }
            }
        } catch (Throwable $e) {
            $mesaj = 'Şifre sıfırlama işlemi hazırlanamadı: ' . $e->getMessage();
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
    <title>Şifremi Unuttum | BeratToraman</title>
    <link rel="stylesheet" href="/public/footer.css?v=3">
    <style>
        body { align-items: center; background: #f4f6f9; color: #1f2933; display: flex; font-family: Arial, sans-serif; justify-content: center; margin: 0; min-height: 100vh; padding: 24px; }
        .box { background: #fff; border: 1px solid #d9dee8; box-shadow: 0 12px 32px rgba(31, 41, 55, .08); box-sizing: border-box; max-width: 420px; padding: 32px; width: 100%; }
        h1 { font-size: 24px; margin: 0 0 10px; }
        p { color: #5f6b7a; font-size: 14px; line-height: 1.55; margin: 0 0 20px; }
        label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 7px; }
        input { border: 1px solid #cfd7e3; box-sizing: border-box; font: inherit; height: 42px; padding: 0 12px; width: 100%; }
        input:focus { border-color: #2f9be6; box-shadow: 0 0 0 3px rgba(47, 155, 230, .14); outline: 0; }
        button { background: #2f9be6; border: 0; color: #fff; cursor: pointer; font: inherit; font-weight: 700; height: 42px; margin-top: 14px; width: 100%; }
        button:hover { background: #1f86cf; }
        .alert { border: 1px solid #f1b8b8; background: #fff2f2; color: #a30000; font-size: 13px; line-height: 1.45; margin-bottom: 16px; padding: 10px 12px; }
        .alert.success { background: #effaf3; border-color: #a7dfba; color: #116329; }
        .links { margin-top: 18px; text-align: center; }
        .links a { color: #003399; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <main class="box">
        <h1>Şifremi Unuttum</h1>
        <p>E-posta adresini yaz, sana güvenli bir şifre yenileme bağlantısı gönderelim.</p>

        <?php if ($dbError): ?>
            <div class="alert"><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($mesaj): ?>
            <div class="alert <?= $mesajTuru === 'success' ? 'success' : '' ?>"><?= htmlspecialchars($mesaj, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="sifremi-unuttum">
            <label for="email">E-posta Adresi</label>
            <input type="email" id="email" name="email" placeholder="mail@ornek.com" required>
            <button type="submit">Bağlantı Gönder</button>
        </form>

        <div class="links">
            <a href="login">Giriş Yap</a>
        </div>
    </main>
<?php require 'ai-widget.php'; ?>
</body>
</html>
