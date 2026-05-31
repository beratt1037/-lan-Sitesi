<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login");
    exit;
}
require '../db.php'; // Veritabanı bağlantısı

$admin_id = $_SESSION['admin_id'];

// Form Gönderildiğinde İşlemleri Yakala
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_admin'])) {
    $new_email = trim($_POST['email']);
    $new_password = $_POST['password']; // Veritabanındaki yapına göre şifreyi alıyoruz

    try {
        // Eğer şifre alanı boş bırakılmadıysa hem e-posta hem şifreyi güncelle
        if (!empty($new_password)) {
            $stmt = $pdo->prepare("UPDATE users SET email = ?, password = ? WHERE id = ?");
            $stmt->execute([$new_email, $new_password, $admin_id]);
            $log_mesaj = "Admin e-posta ve şifresini güncelledi.";
        } else {
            // Şifre boşsa sadece e-postayı güncelle
            $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
            $stmt->execute([$new_email, $admin_id]);
            $log_mesaj = "Admin sadece e-posta adresini güncelledi.";
        }

        // Loglara yazalım
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")->execute([$admin_id, $log_mesaj]);

        $success = "Bilgilerin başarıyla güncellendi!";
    } catch (PDOException $e) {
        $error = "Güncelleme sırasında bir hata oluştu: " . $e->getMessage();
    }
}

// Adminin mevcut bilgilerini çekelim ki formda hazır dolsun
$admin_bilgi = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$admin_bilgi->execute([$admin_id]);
$admin = $admin_bilgi->fetch();

// Onay bekleyen ilan sayısını menü için çekelim
$onay_bekleyen = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Ayarlar - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; overflow-x: hidden; }
        .sidebar { background: #1a233a; min-height: 100vh; color: #fff; padding-top: 20px; }
        .sidebar a { color: #a1a8c3; text-decoration: none; padding: 15px 20px; display: block; font-weight: 500; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #27314f; color: #fff; border-left: 4px solid #0d6efd; }
        .settings-card { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <div class="row g-0">
        <div class="col-md-2 sidebar">
            <h4 class="text-center mb-4 text-white">Admin Panel</h4>
            <a href="/"><i class="bi bi-speedometer2 me-2"></i> Özet Tablo</a>
            <a href="ilanlar"><i class="bi bi-tags me-2"></i> İlan Yönetimi
                <?php if($onay_bekleyen > 0): ?> <span class="badge bg-danger float-end"><?= $onay_bekleyen ?></span> <?php endif; ?>
            </a>
            <a href="kullanicilar"><i class="bi bi-people me-2"></i> Kullanıcılar</a>
            <a href="bot"><i class="bi bi-robot me-2"></i> Bot Yönetimi</a>
            <a href="loglar"><i class="bi bi-journal-text me-2"></i> Sistem Logları</a>
            <a href="ayarlar" class="active"><i class="bi bi-gear me-2"></i> Ayarlar</a>
            <a href="logout" class="text-danger mt-5"><i class="bi bi-box-arrow-left me-2"></i> Çıkış Yap</a>
        </div>

        <div class="col-md-10 p-5">
            <h3 class="mb-4">Panel Ayarları ⚙️</h3>

            <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="settings-card">
                        <h5 class="mb-4 text-primary"><i class="bi bi-person-badge me-2"></i> Yönetici Bilgilerini Güncelle</h5>
                        
                        <form method="POST" action="/">
                            <div class="mb-3">
                                <label class="form-label fw-bold">E-Posta Adresi (Giriş için)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold">Yeni Şifre</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                                    <input type="text" name="password" class="form-control" placeholder="Değiştirmek istemiyorsanız boş bırakın">
                                </div>
                                <div class="form-text text-muted">Güvenlik için yeni şifrenizi kimseyle paylaşmayın.</div>
                            </div>
                            
                            <button type="submit" name="update_admin" class="btn btn-primary w-100 fw-bold">
                                <i class="bi bi-save me-2"></i> Bilgileri Kaydet
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="settings-card bg-light border-0">
                        <h5 class="mb-3 text-secondary"><i class="bi bi-info-circle me-2"></i> Sistem Bilgisi</h5>
                        <p class="text-muted">Buradan yönetici giriş e-postanızı ve panel şifrenizi güncelleyebilirsiniz. Şifre değiştirme işlemi anında sisteme etki eder ve güvenlik amaçlı loglara kaydedilir.</p>
                        <hr>
                        <p class="mb-1"><strong>Sistem Versiyonu:</strong> v1.0.0</p>
                        <p class="mb-0"><strong>Geliştirici:</strong> Berat Toraman</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

