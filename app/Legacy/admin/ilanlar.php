<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login");
    exit;
}
require '../db.php'; // Veritabanı bağlantısı

// İşlem Yakalayıcı (Onayla, Reddet, Sil)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    $admin_id = $_SESSION['admin_id'];

    if ($action == 'approve') {
        $pdo->prepare("UPDATE listings SET status = 1 WHERE id = ?")->execute([$id]);
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")->execute([$admin_id, "İlan onaylandı (İlan ID: $id)"]);
    } elseif ($action == 'reject') {
        $pdo->prepare("UPDATE listings SET status = 2 WHERE id = ?")->execute([$id]); // Status 2 = Reddedildi
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")->execute([$admin_id, "İlan reddedildi (İlan ID: $id)"]);
    } elseif ($action == 'delete') {
        $pdo->prepare("DELETE FROM listings WHERE id = ?")->execute([$id]);
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")->execute([$admin_id, "İlan kalıcı olarak silindi (İlan ID: $id)"]);
    }
    
    // İşlem bitince kendi sayfasına (ilanlar) geri dönsün
    header("Location: ilanlar");
    exit;
}

// Tüm ilanları çekelim (En yeniler en üstte)
$stmt = $pdo->query("SELECT * FROM listings ORDER BY created_at DESC");
$ilanlar = $stmt->fetchAll();

// Onay bekleyen sayısını menü için çekelim
$onay_bekleyen = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>İlan Yönetimi - Admin Panel</title>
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
            <a href="ilanlar" class="active"><i class="bi bi-tags me-2"></i> İlan Yönetimi
                <?php if($onay_bekleyen > 0): ?> <span class="badge bg-danger float-end"><?= $onay_bekleyen ?></span> <?php endif; ?>
            </a>
            <a href="kullanicilar"><i class="bi bi-people me-2"></i> Kullanıcılar</a>
            <a href="bot"><i class="bi bi-robot me-2"></i> Bot Yönetimi</a>
            <a href="loglar"><i class="bi bi-journal-text me-2"></i> Sistem Logları</a>
            <a href="ayarlar"><i class="bi bi-gear me-2"></i> Ayarlar</a>
            
            <a href="logout" class="text-danger mt-5"><i class="bi bi-box-arrow-left me-2"></i> Çıkış Yap</a>
        </div>

        <div class="col-md-10 p-4">
            <h3 class="mb-4">İlan Yönetimi</h3>
            
            <div class="table-wrapper">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Görsel</th>
                            <th>Başlık</th>
                            <th>Fiyat</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($ilanlar as $ilan): ?>
                        <tr>
                            <td>#<?= $ilan['id'] ?></td>
                            <td>
                                <img src="../uploads/<?= htmlspecialchars($ilan['image_url'] ?? 'no-image.jpg') ?>" alt="İlan" style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                            </td>
                            <td><?= htmlspecialchars($ilan['title']) ?></td>
                            <td><?= number_format($ilan['price'], 0, ',', '.') ?> ₺</td>
                            <td>
                                <?php if($ilan['status'] == 1): ?>
                                    <span class="badge bg-success">Yayında</span>
                                <?php elseif($ilan['status'] == 2): ?>
                                    <span class="badge bg-danger">Reddedildi</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Onay Bekliyor</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($ilan['status'] == 0 || $ilan['status'] == 2): ?>
                                    <a href="?action=approve&id=<?= $ilan['id'] ?>" class="btn btn-sm btn-success" title="Onayla"><i class="bi bi-check-circle"></i></a>
                                <?php endif; ?>
                                
                                <?php if($ilan['status'] == 0 || $ilan['status'] == 1): ?>
                                    <a href="?action=reject&id=<?= $ilan['id'] ?>" class="btn btn-sm btn-warning" title="Reddet"><i class="bi bi-x-circle"></i></a>
                                <?php endif; ?>

                                <a href="?action=delete&id=<?= $ilan['id'] ?>" class="btn btn-sm btn-danger" title="Kalıcı Sil" onclick="return confirm('Bu ilanı tamamen silmek istediğinize emin misiniz?');"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($ilanlar)): ?>
                            <tr><td colspan="6" class="text-center">Sistemde henüz hiç ilan yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>


