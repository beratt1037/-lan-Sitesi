<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login");
    exit;
}
require '../db.php'; // Veritabanı bağlantısı

$admin_id = $_SESSION['admin_id'];

// Bot Çalıştırma İşlemi Yakalayıcı
if (isset($_GET['action']) && $_GET['action'] == 'run_bot') {
    // Bota rastgele ilan ürettiriyoruz
    $basliklar = ['Temiz Aile Arabası', 'Sahibinden Hatasız', 'Acil Satılık Kırmızı Şimşek', 'Doktordan Masrafsız', 'Garaj Arabası', 'Boya Değişen Yok'];
    
    try {
        for ($i = 0; $i < 3; $i++) {
            $title = $basliklar[array_rand($basliklar)] . " " . rand(2010, 2024);
            $price = rand(400000, 2500000);
            $status = 0; // 0: Onay Bekliyor statüsünde düşsün
            
            // user_id zorunluysa adminin ID'sini ekleyelim
            $pdo->prepare("INSERT INTO listings (user_id, title, price, status) VALUES (?, ?, ?, ?)")->execute([$admin_id, $title, $price, $status]);
        }
        
        // Log kaydı atalım
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")->execute([$admin_id, "Oto-Bot çalıştırıldı: 3 rastgele test ilanı eklendi."]);
        
        header("Location: bot?success=1");
        exit;
    } catch (PDOException $e) {
        $error = "Bot çalışırken hata oluştu: " . $e->getMessage();
    }
}

// Onay bekleyen ilan sayısını menü için çekelim
$onay_bekleyen = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Bot Yönetimi - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; overflow-x: hidden; }
        .sidebar { background: #1a233a; min-height: 100vh; color: #fff; padding-top: 20px; }
        .sidebar a { color: #a1a8c3; text-decoration: none; padding: 15px 20px; display: block; font-weight: 500; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #27314f; color: #fff; border-left: 4px solid #0d6efd; }
        .bot-card { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 5px solid #0dcaf0; text-align: center;}
        .bot-icon { font-size: 4rem; color: #0dcaf0; mb-3; }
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
            <a href="bot" class="active"><i class="bi bi-robot me-2"></i> Bot Yönetimi</a>
            <a href="loglar"><i class="bi bi-journal-text me-2"></i> Sistem Logları</a>
            <a href="ayarlar"><i class="bi bi-gear me-2"></i> Ayarlar</a>
            <a href="logout" class="text-danger mt-5"><i class="bi bi-box-arrow-left me-2"></i> Çıkış Yap</a>
        </div>

        <div class="col-md-10 p-5">
            <h3 class="mb-4">Oto-İlan Botu Yönetimi</h3>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <strong>Harika!</strong> Bot başarıyla çalıştı ve sisteme 3 adet rastgele test ilanı pompaladı. <a href="ilanlar" class="alert-link">İlanlara gidip onaylayabilirsin.</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= $error ?>
                </div>
            <?php endif; ?>
            
            <div class="row justify-content-center mt-5">
                <div class="col-md-6">
                    <div class="bot-card">
                        <i class="bi bi-robot bot-icon d-block mb-3"></i>
                        <h4>İlan Simülatörü</h4>
                        <p class="text-muted">Bu bot, sistemi test edebilmen için tek tuşla veritabanına "Onay Bekleyen" statüsünde rastgele 3 adet araç ilanı ekler. Botu çalıştırdıktan sonra "İlan Yönetimi" sayfasına giderek ilanları onaylayabilir veya reddedebilirsin.</p>
                        <hr>
                        <a href="?action=run_bot" class="btn btn-info btn-lg text-white w-100 fw-bold shadow-sm" onclick="return confirm('Botu çalıştırıp sisteme 3 adet test ilanı eklemek istediğinize emin misiniz?');">
                            <i class="bi bi-play-circle-fill me-2"></i> BOTU ÇALIŞTIR VE İLAN BAS
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

