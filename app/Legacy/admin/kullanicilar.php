<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login");
    exit;
}
require '../db.php'; // Veritabanı bağlantısı

// İşlem Yakalayıcı (Kullanıcı Silme)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    $admin_id = $_SESSION['admin_id'];

    // Kendini silmesini engelleyelim
    if ($action == 'delete' && $id != $admin_id) {
        // Önce kullanıcının ilanlarını silelim (Opsiyonel ama veritabanını temiz tutar)
        $pdo->prepare("DELETE FROM listings WHERE user_id = ?")->execute([$id]);
        
        // Sonra kullanıcıyı silelim
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        
        // Log kaydı
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")->execute([$admin_id, "Kullanıcı silindi (Kullanıcı ID: $id)"]);
    }
    
    // İşlem bitince sayfayı yenile
    header("Location: kullanicilar");
    exit;
}

// Tüm kullanıcıları çekelim (En yeniler en üstte)
$stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
$kullanicilar = $stmt->fetchAll();

// Onay bekleyen ilan sayısını menü için çekelim
$onay_bekleyen = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kullanıcı Yönetimi - Admin Panel</title>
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
            <a href="kullanicilar" class="active"><i class="bi bi-people me-2"></i> Kullanıcılar</a>
            <a href="bot"><i class="bi bi-robot me-2"></i> Bot Yönetimi</a>
            <a href="loglar"><i class="bi bi-journal-text me-2"></i> Sistem Logları</a>
            <a href="ayarlar"><i class="bi bi-gear me-2"></i> Ayarlar</a>
            <a href="logout" class="text-danger mt-5"><i class="bi bi-box-arrow-left me-2"></i> Çıkış Yap</a>
        </div>

        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Kullanıcı Yönetimi</h3>
                <span class="badge bg-primary fs-6">Toplam: <?= count($kullanicilar) ?> Kullanıcı</span>
            </div>
            
            <div class="table-wrapper">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>İsim / Ad Soyad</th>
                            <th>E-Posta Adresi</th>
                            <th>Kayıt Tarihi</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($kullanicilar as $kullanici): ?>
                        <tr>
                            <td>#<?= $kullanici['id'] ?></td>
                            <td><?= htmlspecialchars($kullanici['name'] ?? $kullanici['username'] ?? 'İsimsiz Kullanıcı') ?></td>
                            <td><?= htmlspecialchars($kullanici['email']) ?></td>
                            <td><?= isset($kullanici['created_at']) ? date('d.m.Y H:i', strtotime($kullanici['created_at'])) : '-' ?></td>
                            <td>
                                <?php if($kullanici['id'] != $_SESSION['admin_id']): ?>
                                    <a href="?action=delete&id=<?= $kullanici['id'] ?>" class="btn btn-sm btn-danger" title="Kullanıcıyı Sil" onclick="return confirm('Bu kullanıcıyı ve ona ait tüm ilanları silmek istediğinize emin misiniz? Bu işlem geri alınamaz!');"><i class="bi bi-trash"></i></a>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Sen (Admin)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($kullanicilar)): ?>
                            <tr><td colspan="5" class="text-center">Sistemde henüz hiç kullanıcı yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>


