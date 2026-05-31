<?php
session_start();
require 'db.php';

// Kullanıcı giriş yapmamışsa işlem yapma
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Giriş yapmalısınız']);
    exit;
}

$user_id = $_SESSION['user_id'];
$listing_id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($listing_id > 0) {
    // 1. Önce bu ilan favorilerde var mı kontrol et
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND listing_id = ?");
    $stmt->execute([$user_id, $listing_id]);
    $fav = $stmt->fetch();

    if ($fav) {
        // VARSA -> ÇIKAR (Sil)
        $del = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
        $del->execute([$fav['id']]);
        echo json_encode(['status' => 'removed']);
    } else {
        // YOKSA -> EKLE
        $add = $pdo->prepare("INSERT INTO favorites (user_id, listing_id) VALUES (?, ?)");
        $add->execute([$user_id, $listing_id]);
        echo json_encode(['status' => 'added']);
    }
}
?>

