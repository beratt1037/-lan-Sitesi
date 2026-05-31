<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login");
    exit;
}
require '../db.php'; // Veritabanı bağlantısı

// HATA ÇÖZÜLDÜ: u.name sütunu tablonda olmadığı için sorgudan çıkarıldı. Sadece email çekiyoruz.
$sql = "SELECT al.*, u.email 
        FROM admin_logs al 
        LEFT JOIN users u ON al.admin_id = u.id 
        ORDER BY al.created_at DESC 
        LIMIT 100";
$stmt = $pdo->query($sql);
$loglar = $stmt->fetchAll();

// Onay bekleyen ilan sayısını menü için çekelim
$onay_bekleyen = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sistem Logları - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; overflow-x: hidden; }
        .sidebar { background: #1a233a; min-height: 100vh; color: #fff; padding-top: 20px; }
        .sidebar a { color: #a1a8c3; text-decoration: none; padding: 15px 20px; display: block; font-weight: 500; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #27314f; color: #fff; border-left: 4px solid #0d6efd; }
        .table-wrapper { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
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
            <a href="loglar" class="active"><i class="bi bi-journal-text me-2"></i> Sistem Logları</a>
            <a href="ayarlar"><i class="bi bi-gear me-2"></i> Ayarlar</a>
            <a href="logout" class="text-danger mt-5"><i class="bi bi-box-arrow-left me-2"></i> Çıkış Yap</a>
        </div>

        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Sistem Logları (Kayıtlar)</h3>
                <span class="badge bg-secondary fs-6">Son 100 İşlem Gösteriliyor</span>
            </div>
            
            <div class="table-wrapper">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Log ID</th>
                            <th>Yönetici</th>
                            <th>Yapılan İşlem</th>
                            <th>Tarih / Saat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($loglar as $log): ?>
                        <tr>
                            <td>#<?= $log['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($log['email'] ?? 'Silinmiş/Bilinmeyen Admin') ?></strong>
                            </td>
                            <td>
                                <?php 
                                    // İşleme göre ikon ve renk ekleyelim
                                    $action = htmlspecialchars($log['action']);
                                    if (strpos($action, 'giriş') !== false) {
                                        echo "<span class='text-primary'><i class='bi bi-box-arrow-in-right'></i> $action</span>";
                                    } elseif (strpos($action, 'onaylandı') !== false) {
                                        echo "<span class='text-success'><i class='bi bi-check-circle'></i> $action</span>";
                                    } elseif (strpos($action, 'reddedildi') !== false) {
                                        echo "<span class='text-warning text-dark'><i class='bi bi-x-circle'></i> $action</span>";
                                    } elseif (strpos($action, 'silindi') !== false) {
                                        echo "<span class='text-danger'><i class='bi bi-trash'></i> $action</span>";
                                    } else {
                                        echo "<span class='text-secondary'><i class='bi bi-info-circle'></i> $action</span>";
                                    }
                                ?>
                            </td>
                            <td><?= date('d.m.Y H:i:s', strtotime($log['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($loglar)): ?>
                            <tr><td colspan="4" class="text-center py-4">Sistemde henüz kaydedilmiş bir işlem yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>


