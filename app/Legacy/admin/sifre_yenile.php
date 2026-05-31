<?php
// Veritabanı bağlantısını çağır
require '../db.php';

// --- SENİN BİLGİLERİN ---
$yeni_email = "berat@berattoraman.com.tr"; 
$yeni_sifre = "1234567"; 
// -----------------------

// 1. Şifreyi güvenli hale getir (Hash'le)
$sifreli_hal = password_hash($yeni_sifre, PASSWORD_DEFAULT);

try {
    // 2. Önce eski admin kayıtlarını temizleyelim
    $pdo->exec("DELETE FROM admins");

    // 3. Seni tertemiz bir şekilde ekleyelim
    $sql = "INSERT INTO admins (email, password) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$yeni_email, $sifreli_hal]);

    echo "<div style='font-family:sans-serif; text-align:center; margin-top:50px; border:2px solid green; padding:20px; width:50%; margin-left:auto; margin-right:auto;'>";
    echo "<h1 style='color:green;'>KULLANICI OLUŞTURULDU!</h1>";
    echo "<p>Artık şu bilgilerle giriş yapabilirsin:</p>";
    echo "<p style='font-size:20px'><b>Email:</b> $yeni_email</p>";
    echo "<p style='font-size:20px'><b>Şifre:</b> $yeni_sifre</p>";
    echo "<br><a href='login' style='background:#007bff; color:white; padding:15px 30px; text-decoration:none; border-radius:5px; font-weight:bold;'>GİRİŞ YAPMAYA GİT >></a>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<h1 style='color:red;'>HATA OLUŞTU:</h1> " . $e->getMessage();
}
?>

