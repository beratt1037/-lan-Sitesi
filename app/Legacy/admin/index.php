<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login");
    exit;
}
require '../db.php';

// İstatistikleri Çekelim
$toplam_kullanici = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$toplam_ilan = $pdo->query("SELECT COUNT(*) FROM listings")->fetchColumn();
// Status 0: Onay bekleyenler, Status 1: Yayında olanlar
$onay_bekleyen = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 0")->fetchColumn(); 
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; overflow-x: hidden; }
        .sidebar { background: #1a233a; min-height: 100vh; color: #fff; padding-top: 20px; }
        .sidebar a { color: #a1a8c3; text-decoration: none; padding: 15px 20px; display: block; font-weight: 500; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #27314f; color: #fff; border-left: 4px solid #0d6efd; }
        .stat-card { border: none; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .stat-icon { font-size: 2.5rem; opacity: 0.8; }
    </style>
</head>
<body>
    <div class="row g-0">
        <div class="col-md-2 sidebar">
            <h4 class="text-center mb-4 text-white">Admin Panel</h4>
            <a href="/" class="active"><i class="bi bi-speedometer2 me-2"></i> Özet Tablo</a>
            <a href="ilanlar"><i class="bi bi-tags me-2"></i> İlan Yönetimi
                <?php if($onay_bekleyen > 0): ?> <span class="badge bg-danger float-end"><?= $onay_bekleyen ?></span> <?php endif; ?>
            </a>
            <a href="kullanicilar"><i class="bi bi-people me-2"></i> Kullanıcılar</a>
            <a href="bot"><i class="bi bi-robot me-2"></i> Bot Yönetimi</a>
            <a href="loglar"><i class="bi bi-journal-text me-2"></i> Sistem Logları</a>
            <a href="ayarlar"><i class="bi bi-gear me-2"></i> Ayarlar</a>
            <a href="logout" class="text-danger mt-5"><i class="bi bi-box-arrow-left me-2"></i> Çıkış Yap</a>
        </div>

        <div class="col-md-10 p-5">
            <h2 class="mb-4">Hoş Geldin, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Yönetici') ?>!</h2>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card stat-card bg-primary text-white p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-uppercase mb-1">Toplam Kullanıcı</h6>
                                <h2 class="mb-0"><?= $toplam_kullanici ?></h2>
                            </div>
                            <i class="bi bi-people stat-icon"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card stat-card bg-success text-white p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-uppercase mb-1">Toplam İlan</h6>
                                <h2 class="mb-0"><?= $toplam_ilan ?></h2>
                            </div>
                            <i class="bi bi-check-circle stat-icon"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card stat-card bg-warning text-dark p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-uppercase mb-1">Onay Bekleyen</h6>
                                <h2 class="mb-0"><?= $onay_bekleyen ?></h2>
                            </div>
                            <i class="bi bi-hourglass-split stat-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</body>
</html>

