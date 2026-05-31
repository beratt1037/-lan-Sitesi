<?php
session_start();
require '../db.php';

// Giriş yapmadan gelenleri engelle
if (!isset($_SESSION['gecici_admin_id'])) {
    header("Location: login");
    exit;
}

if (isset($_POST['kod_onayla'])) {
    $kod = $_POST['kod'];
    $admin_id = $_SESSION['gecici_admin_id'];

    // Kod doğru mu ve süresi dolmamış mı?
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ? AND login_code = ? AND code_expiry > NOW()");
    $stmt->execute([$admin_id, $kod]);
    $admin = $stmt->fetch();

    if ($admin) {
        // BAŞARILI! İçeri al.
        $_SESSION['admin_oturum'] = true;
        $_SESSION['admin_email'] = $admin['email'];
        
        // Temizlik
        unset($_SESSION['gecici_admin_id']);
        $pdo->prepare("UPDATE admins SET login_code = NULL WHERE id = ?")->execute([$admin_id]);

        header("Location: ");
        exit;
    } else {
        $hata = "Kod hatalı veya süresi dolmuş!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Doğrulama</title>
    <style>
        body { background-color: #f3f4f6; display: flex; justify-content: center; align-items: center; height: 100vh; font-family: Arial, sans-serif; }
        .kutu { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 350px; text-align: center; }
        input { width: 100%; padding: 15px; margin: 15px 0; border: 2px solid #ddd; border-radius: 4px; text-align: center; font-size: 24px; letter-spacing: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background-color: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
    </style>
</head>
<body>
    <div class="kutu">
        <h3>Güvenlik Kodu</h3>
        <p>Mailinize gelen kodu giriniz.</p>
        <?php if(isset($hata)) echo "<p style='color:red'>$hata</p>"; ?>
        <form method="POST">
            <input type="text" name="kod" maxlength="6" autocomplete="off" required>
            <button type="submit" name="kod_onayla">DOĞRULA</button>
        </form>
    </div>
</body>
</html>

