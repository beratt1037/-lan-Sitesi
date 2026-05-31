<?php
$dbError = '';
try {
    require 'db.php';
} catch (Throwable $e) {
    $dbError = 'Veritabanı bağlantısı kurulamadı: ' . $e->getMessage();
}

$mesaj = '';
$mesajTuru = '';
$formGoster = false;

$email = trim($_GET['email'] ?? $_POST['email'] ?? '');
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

if ($dbError === '') {
    if ($email === '' || $token === '') {
        $mesaj = 'Hatalı veya eksik bağlantı. Lütfen e-postadaki bağlantıya tekrar tıklayın.';
        $mesajTuru = 'error';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT id, reset_expires FROM users WHERE email = ? AND reset_token = ? LIMIT 1');
            $stmt->execute([$email, $token]);
            $user = $stmt->fetch();

            if (!$user) {
                $mesaj = 'Geçersiz bağlantı. Bu bağlantı daha önce kullanılmış olabilir.';
                $mesajTuru = 'error';
            } elseif (empty($user['reset_expires']) || strtotime($user['reset_expires']) <= time()) {
                $mesaj = 'Bu şifre sıfırlama bağlantısının süresi dolmuş.';
                $mesajTuru = 'error';
            } else {
                $formGoster = true;

                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $pass1 = $_POST['pass1'] ?? '';
                    $pass2 = $_POST['pass2'] ?? '';

                    if (strlen($pass1) < 6) {
                        $mesaj = 'Yeni şifre en az 6 karakter olmalı.';
                        $mesajTuru = 'error';
                    } elseif ($pass1 !== $pass2) {
                        $mesaj = 'Girdiğiniz şifreler birbiriyle uyuşmuyor.';
                        $mesajTuru = 'error';
                    } else {
                        $hashedPassword = password_hash($pass1, PASSWORD_DEFAULT);
                        $update = $pdo->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?');
                        $update->execute([$hashedPassword, $user['id']]);

                        $mesaj = 'Şifreniz başarıyla değiştirildi. Giriş sayfasına yönlendiriliyorsunuz...';
                        $mesajTuru = 'success';
                        $formGoster = false;
                        header('refresh:3;url=login');
                    }
                }
            }
        } catch (Throwable $e) {
            $mesaj = 'Şifre yenileme işlemi tamamlanamadı: ' . $e->getMessage();
            $mesajTuru = 'error';
            $formGoster = false;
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
    <title>Yeni Şifre Belirle | BeratToraman</title>
    <link rel="stylesheet" href="/public/footer.css?v=3">
    <style>
        body { align-items: center; background: #f4f6f9; color: #1f2933; display: flex; font-family: Arial, sans-serif; justify-content: center; margin: 0; min-height: 100vh; padding: 24px; }
        .box { background: #fff; border: 1px solid #d9dee8; box-shadow: 0 12px 32px rgba(31, 41, 55, .08); box-sizing: border-box; max-width: 420px; padding: 32px; width: 100%; }
        h1 { font-size: 24px; margin: 0 0 18px; }
        label { display: block; font-size: 13px; font-weight: 700; margin: 14px 0 7px; }
        input { border: 1px solid #cfd7e3; box-sizing: border-box; font: inherit; height: 42px; padding: 0 12px; width: 100%; }
        input:focus { border-color: #2f9be6; box-shadow: 0 0 0 3px rgba(47, 155, 230, .14); outline: 0; }
        button { background: #2f9be6; border: 0; color: #fff; cursor: pointer; font: inherit; font-weight: 700; height: 42px; margin-top: 18px; width: 100%; }
        button:hover { background: #1f86cf; }
        .alert { border: 1px solid #f1b8b8; background: #fff2f2; color: #a30000; font-size: 13px; line-height: 1.45; margin-bottom: 16px; padding: 10px 12px; }
        .alert.success { background: #effaf3; border-color: #a7dfba; color: #116329; }
        .links { display: grid; gap: 8px; margin-top: 18px; text-align: center; }
        .links a { color: #003399; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <main class="box">
        <h1>Yeni Şifre Belirle</h1>

        <?php if ($dbError): ?>
            <div class="alert"><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($mesaj): ?>
            <div class="alert <?= $mesajTuru === 'success' ? 'success' : '' ?>"><?= htmlspecialchars($mesaj, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($formGoster): ?>
            <form method="POST" action="sifre-sifirla">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                <label for="pass1">Yeni Şifre</label>
                <input type="password" id="pass1" name="pass1" required minlength="6" placeholder="Yeni şifreniz">

                <label for="pass2">Yeni Şifre Tekrar</label>
                <input type="password" id="pass2" name="pass2" required minlength="6" placeholder="Şifrenizi tekrar girin">

                <button type="submit">Şifreyi Güncelle</button>
            </form>
        <?php else: ?>
            <div class="links">
                <a href="sifremi-unuttum">Yeni bağlantı iste</a>
                <a href="login">Giriş Yap</a>
            </div>
        <?php endif; ?>
    </main>
<?php require 'ai-widget.php'; ?>
</body>
</html>
