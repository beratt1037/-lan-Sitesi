<?php
session_start();
require '../db.php'; // Bağlantı dosyan bir üst klasörde varsayıyoruz

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password']; // Gerçek projede md5 veya password_hash() ile doğrulanmalı

    // Kullanıcıyı bul ve admin mi diye kontrol et (Senin DB yapına göre 'role' veya 'is_admin' olabilir)
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email AND password = :password LIMIT 1");
    $stmt->execute(['email' => $email, 'password' => $password]);
    $admin = $stmt->fetch();

    if ($admin) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name']; // DB'deki ad/soyad sütunu
        
        // Log kaydı tutalım
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")->execute([$admin['id'], "Sisteme giriş yaptı."]);
        
        header("Location: index");
        exit;
    } else {
        $error = "Hatalı e-posta veya şifre!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel Girişi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .bg-primary-dark { background: #1a233a; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="card-header bg-primary-dark text-center py-4">
                        <h4>Yönetim Paneli</h4>
                        <p class="mb-0">Devam etmek için giriş yapın</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if(isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">E-Posta Adresi</label>
                                <input type="email" name="email" class="form-control" required placeholder="admin@siten.com">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Şifre</label>
                                <input type="password" name="password" class="form-control" required placeholder="••••••••">
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2">Giriş Yap</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

