<?php
require 'db.php'; // Veritabanı bağlantı dosyan

if (isset($_GET['city_id'])) {
    $city_id = intval($_GET['city_id']);

    // Tablo adının 'districts' olduğundan eminiz (önceki adımlarda kullandık)
    // Sütunların 'city_id', 'id' ve 'title' olduğunu varsayıyoruz.
    $stmt = $pdo->prepare("SELECT * FROM districts WHERE city_id = :city_id ORDER BY title ASC");
    $stmt->execute([':city_id' => $city_id]);
    $ilceler = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($ilceler) > 0) {
        echo '<option value="">İlçe Seçiniz</option>';
        foreach ($ilceler as $ilce) {
            echo '<option value="' . $ilce['id'] . '">' . $ilce['title'] . '</option>';
        }
    } else {
        echo '<option value="">İlçe bulunamadı</option>';
    }
}
?>

