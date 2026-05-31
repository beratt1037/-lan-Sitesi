<?php
session_start();
ob_start(); // Yönlendirme hatası olmaması için

// 1. BAĞLANTIYI DAHİL ET
if (file_exists("../db.php")) {
    include("../db.php");
} elseif (file_exists("db.php")) {
    include("db.php");
} else {
    die("Veritabanı bağlantı dosyası bulunamadı.");
}

// 2. BAĞLANTI DEĞİŞKENİNİ GARANTİLE (Hata almamak için)
if (!isset($db) || !($db instanceof PDO)) {
    if (isset($conn) && $conn instanceof PDO) $db = $conn;
    elseif (isset($pdo) && $pdo instanceof PDO) $db = $pdo;
    elseif (isset($baglanti) && $baglanti instanceof PDO) $db = $baglanti;
}

// 3. İŞLEMİ YAP (Onayla veya Gizle)
if(isset($_GET['id']) && isset($_GET['st']) && isset($db)) {
    $id = $_GET['id'];
    $durum = $_GET['st']; // 1: Yayına Al, 0: Gizle

    try {
        $guncelle = $db->prepare("UPDATE listings SET status = ? WHERE id = ?");
        $guncelle->execute([$durum, $id]);
    } catch (Exception $e) {
        die("Hata oluştu: " . $e->getMessage());
    }
}

// 4. İLANLAR SAYFASINA GERİ DÖN
header("Location: ilanlar");
exit;
?>

