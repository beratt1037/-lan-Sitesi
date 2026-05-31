<?php
$dbError = '';
try {
    require 'db.php';
} catch (Throwable $e) {
    $dbError = 'Veritabanı bağlantısı kurulamadı: ' . $e->getMessage();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$returnUrl = $_GET['return'] ?? $_POST['return'] ?? '';
if ($returnUrl !== '' && !preg_match('~^/[A-Za-z0-9_\-/?=&.%]+$~', $returnUrl)) {
    $returnUrl = '';
}

if (isset($_SESSION['user_id'])) {
    header('Location: bana-ozel-ozet');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === '') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email !== '' && $password !== '') {
        try {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'] ?? $user['name'] ?? 'Kullanıcı';
                $_SESSION['user_surname'] = $user['last_name'] ?? '';
                $_SESSION['user_email'] = $user['email'];

                header('Location: ' . ($returnUrl !== '' ? $returnUrl : 'bana-ozel-ozet'));
                exit;
            }

            $error = 'E-posta adresi veya şifre hatalı.';
        } catch (Throwable $e) {
            $error = 'Giriş işlemi tamamlanamadı: ' . $e->getMessage();
        }
    } else {
        $error = 'Lütfen tüm alanları doldurun.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap | BeratToraman</title>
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
        <h1>Hesabına giriş yap, ilanlarını tek yerden yönet.</h1>
        <p>Favorilerini, mesajlarını, satış ve alış işlemlerini sade panelden takip et.</p>
        <div class="auth-benefits">
            <span><i class="fa-solid fa-bell"></i> İlan mesajlarını hızlıca gör</span>
            <span><i class="fa-solid fa-star"></i> Favori ilan ve aramalarını sakla</span>
            <span><i class="fa-solid fa-shield-halved"></i> Güvenli alışveriş adımlarını izle</span>
        </div>
    </section>

    <section class="auth-card">
        <h2>Giriş Yap</h2>
        <p>BeratToraman hesabınla devam et.</p>

        <?php if ($error): ?>
            <div class="auth-alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($dbError): ?>
            <div class="auth-alert"><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form action="login<?= $returnUrl !== '' ? '?return=' . urlencode($returnUrl) : '' ?>" method="POST">
            <input type="hidden" name="return" value="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
            <div class="input-group">
                <label>E-posta Adresi</label>
                <input type="email" name="email" placeholder="mail@ornek.com" required>
            </div>

            <div class="input-group">
                <label>Şifre</label>
                <input type="password" name="password" placeholder="Şifreniz" required>
            </div>

            <button type="submit" class="btn-submit">Giriş Yap</button>
            <div class="auth-meta">
                <span></span>
                <a href="sifremi-unuttum">Şifremi unuttum</a>
            </div>
        </form>

        <div class="auth-footer">
            Henüz üye değil misin? <a href="register">Üye Ol</a>
        </div>
    </section>
</main>

<?php require 'ai-widget.php'; ?>
</body>
</html>
