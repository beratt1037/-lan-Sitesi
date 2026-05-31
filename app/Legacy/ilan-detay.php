<?php
session_start(); 
require 'db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// İlanı Çek
$stmt = $pdo->prepare("SELECT l.*, c.title as cat_title, c.parent_id, city.title as city, d.title as dist, u.first_name, u.last_name, u.email, u.phone
                       FROM listings l 
                       JOIN categories c ON l.category_id=c.id 
                       JOIN cities city ON l.city_id=city.id 
                       JOIN districts d ON l.district_id=d.id 
                       LEFT JOIN users u ON l.user_id = u.id
                       WHERE l.id = ?");
$stmt->execute([$id]);
$ilan = $stmt->fetch(PDO::FETCH_ASSOC);

$isOwner = $ilan && isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === (int) ($ilan['user_id'] ?? 0);
$isAdminPreview = !empty($_SESSION['admin_logged_in']);
$statusValue = (string) ($ilan['status'] ?? '');
$isPublished = $ilan && (in_array($statusValue, ['1', 'aktif'], true) || (int) ($ilan['status'] ?? 0) === 1);
$isSold = $ilan && (int) ($ilan['status'] ?? 0) === 3;
$isBuyerWithOrder = false;

if ($ilan && $isSold && isset($_SESSION['user_id'])) {
    try {
        $buyerStmt = $pdo->prepare("SELECT COUNT(*) FROM purchase_orders WHERE listing_id = ? AND buyer_id = ? AND status = 'Admin onayladı'");
        $buyerStmt->execute([(int) $ilan['id'], (int) $_SESSION['user_id']]);
        $isBuyerWithOrder = (int) $buyerStmt->fetchColumn() > 0;
    } catch (Throwable $ignored) {
        $isBuyerWithOrder = false;
    }
}

if(!$ilan) die("İlan bulunamadı.");

// --- HİT SAYACI BAŞLANGIÇ ---
if (!$isPublished && !$isOwner && !$isAdminPreview && !$isBuyerWithOrder) {
    http_response_code(404);
    die("İlan yayında değil.");
}

$hit_sql = "UPDATE listings SET hit = hit + 1 WHERE id = ?";
$hit_stmt = $pdo->prepare($hit_sql);
if ($isPublished) {
    $hit_stmt->execute([$id]);
    $guncel_hit = $ilan['hit'] + 1;
} else {
    $guncel_hit = $ilan['hit'] ?? 0;
}
// --- HİT SAYACI BİTİŞ ---

// --- FAVORİ KONTROLÜ ---
$isFav = false;
if (isset($_SESSION['user_id'])) {
    $favCheck = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND listing_id = ?");
    $favCheck->execute([$_SESSION['user_id'], $id]);
    if ($favCheck->fetch()) {
        $isFav = true;
    }
}
// --------------------------------------

// --- RESİM MANTIĞI ---
$pdo->exec("CREATE TABLE IF NOT EXISTS listing_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id INT NOT NULL,
    image_url TEXT NOT NULL,
    is_main TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_listing_images_listing_id (listing_id)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$imageStmt = $pdo->prepare("SELECT * FROM listing_images WHERE listing_id = ?");
$imageStmt->execute([$id]);
$ek_resimler = $imageStmt->fetchAll(PDO::FETCH_ASSOC);

$all_images = [];
if (!empty($ilan['image_url'])) {
    $all_images[] = $ilan['image_url'];
}
foreach ($ek_resimler as $img) {
    $all_images[] = $img['image_url'];
}
if (empty($all_images)) {
    $all_images[] = 'no-image.jpg';
}

function listingImageSrc($image) {
    $image = trim((string)$image);
    if ($image === '') {
        return 'uploads/no-image.jpg';
    }

    if (preg_match('~^https?://~i', $image)) {
        return $image;
    }

    return 'uploads/' . $image;
}

// Kategori Tespiti
$main_cat = $ilan['parent_id'] == 0 ? $ilan['category_id'] : $ilan['parent_id'];
$isVasita = ($main_cat == 2);
$isEmlak = ($main_cat == 1);

// Özel Tipler
$isArsa = (strpos($ilan['cat_title'], 'Arsa') !== false);
$isDevremulk = (strpos($ilan['cat_title'], 'Devre Mülk') !== false);
$isTuristik = (strpos($ilan['cat_title'], 'Turistik') !== false || strpos($ilan['cat_title'], 'Otel') !== false);

$listing_details = [];
try {
    $detailStmt = $pdo->prepare("SELECT field_label, field_value FROM listing_details WHERE listing_id = ? ORDER BY sort_order ASC, id ASC");
    $detailStmt->execute([$id]);
    $listing_details = $detailStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $listing_details = [];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($ilan['title']) ?></title>

<?php
// WhatsApp ve Twitter'ın resmi bulabilmesi için sitenin tam adresini dinamik olarak oluşturuyoruz
$protokol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$site_tam_url = $protokol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
// Eğer alt dizinde değilse '//uploads' olmasın diye kontrol
$site_tam_url = rtrim($site_tam_url, '/'); 
$og_resim = $site_tam_url . "/uploads/logo.png";
$og_link = $protokol . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

// Açıklama kısmına Fiyat ve Şehir yazdıralım ki çok tık alsın
$og_aciklama = number_format($ilan['price'], 0, ',', '.') . " TL - " . $ilan['city'] . " / " . $ilan['dist'];
?>
<meta name="description" content="<?= htmlspecialchars($og_aciklama) ?>">

<meta property="og:title" content="<?= htmlspecialchars($ilan['title']) ?>">
<meta property="og:description" content="<?= htmlspecialchars($og_aciklama) ?>">
<meta property="og:image" content="<?= $og_resim ?>">
<meta property="og:url" content="<?= $og_link ?>">
<meta property="og:type" content="website">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($ilan['title']) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($og_aciklama) ?>">
<meta name="twitter:image" content="<?= $og_resim ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="public/home.css?v=8">
<link rel="stylesheet" href="public/style.css?v=2">
<style>
    body{background:#f4f4f4;font-family:sans-serif;}
    .container{max-width:1150px;margin:20px auto;background:#fff;padding:20px;display:flex;gap:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05);}
    .left{flex:2;} .right{flex:1;}
    
    /* GALERİ STİLLERİ */
    .gallery-box { width: 100%; margin-bottom: 20px; }
    .main-img-container {
        width: 100%;
        height: 450px;
        background: #000;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #ddd;
        border-radius:5px;
        overflow:hidden;
    }
    .main-img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    .thumb-row {
        display: flex;
        gap: 10px;
        margin-top: 10px;
        overflow-x: auto;
        padding-bottom: 5px;
    }
    .thumb {
        width: 80px;
        height: 60px;
        object-fit: cover;
        cursor: pointer;
        opacity: 0.6;
        border: 2px solid transparent;
        transition: 0.3s;
        border-radius:4px;
    }
    .thumb:hover {
        opacity: 1;
        border-color: #003399;
    }
    
    /* FAVORİ BUTON STİLİ */
    .fav-btn {
        width: 100%;
        background: white;
        border: 1px solid #ccc;
        padding: 12px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: 0.3s;
        margin-bottom: 20px;
        font-weight: 600;
        color: #555;
    }
    .fav-btn:hover { background: #f9f9f9; border-color: #bbb; }
    
    .fav-btn.active {
        border-color: #d00;
        color: #d00;
        background: #fff0f0;
    }
    .fav-btn i { font-size: 18px; transition: 0.3s; }

    .info-list li{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #eee;font-size:14px;}
    .price{font-size:26px;color:#003399;font-weight:bold;}
    .sold-notice {
        align-items: center;
        background: #eef2f7;
        border: 1px solid #d8dee8;
        border-radius: 6px;
        color: #475467;
        display: flex;
        font-weight: 800;
        gap: 8px;
        margin: 10px 0 14px;
        padding: 10px 12px;
    }
    
    /* BENZER İLAN KARTI STİLİ */
    .benzer-kart {
        text-decoration: none; color: inherit; border: 1px solid #eee; padding: 10px; width: calc(25% - 15px); background: #fff; transition: 0.3s; border-radius: 8px; box-sizing:border-box;
    }
    .benzer-kart:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.1); transform: translateY(-2px); border-color:#003399; }
</style>

</head>
<body>
<?php include 'header.php'; ?>

<div class="container">
    <div class="left">
        <h1 style="font-size:24px;margin-top:0; color:#333;"><?= htmlspecialchars($ilan['title']) ?></h1>
        
        <div class="gallery-box">
            <div class="main-img-container">
                <img id="currentImage" src="<?= htmlspecialchars(listingImageSrc($all_images[0]), ENT_QUOTES, 'UTF-8') ?>" class="main-img" onerror="this.src='uploads/no-image.jpg'">
            </div>

            <?php if(count($all_images) > 1): ?>
            <div class="thumb-row">
                <?php foreach($all_images as $img): ?>
                    <?php $thumbSrc = listingImageSrc($img); ?>
                    <img src="<?= htmlspecialchars($thumbSrc, ENT_QUOTES, 'UTF-8') ?>" class="thumb" onclick="changeImage('<?= htmlspecialchars($thumbSrc, ENT_QUOTES, 'UTF-8') ?>')" onerror="this.src='uploads/no-image.jpg'">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <div style="margin-top:20px;background:#fcfcfc;padding:20px;border:1px solid #eee; border-radius:5px;">
            <h3 style="margin-top:0; color:#003399; border-bottom:2px solid #003399; display:inline-block; padding-bottom:5px;">İlan Açıklaması</h3>
            <p style="line-height:1.6; color:#444; margin-top:15px;"><?= nl2br(htmlspecialchars($ilan['description'])) ?></p>
        </div>

        <div style="margin-top:20px;background:#fcfcfc;padding:20px;border:1px solid #eee; border-radius:5px;">
            <h3 style="margin-top:0; color:#003399; border-bottom:2px solid #003399; display:inline-block; padding-bottom:5px;">Konum</h3>
            <div style="margin-top:15px; color:#555; font-weight:bold; margin-bottom:10px;">
                <i class="fa-solid fa-map-location-dot"></i> <?= $ilan['city'] ?> / <?= $ilan['dist'] ?>
            </div>
            <iframe
                width="100%"
                height="350"
                style="border:0; border-radius:5px;"
                loading="lazy"
                allowfullscreen
                referrerpolicy="no-referrer-when-downgrade"
                src="https://www.google.com/maps?q=<?= urlencode($ilan['dist'] . ', ' . $ilan['city'] . ', Türkiye') ?>&output=embed">
            </iframe>
        </div>
    </div>

    <div class="right">
        <div class="price"><?= number_format($ilan['price'], 0, ',', '.') ?> TL</div>
        <?php if ($isSold): ?>
            <div class="sold-notice"><i class="fa-solid fa-circle-check"></i> Bu ilan satıldı.</div>
        <?php endif; ?>
        <div style="color:#666; font-size:15px; margin-bottom:20px; margin-top:5px;">
            <i class="fa-solid fa-location-dot"></i> <?= $ilan['city'] ?> / <?= $ilan['dist'] ?>
        </div>

        <button onclick="toggleFavori(<?= $ilan['id'] ?>)" class="fav-btn <?= $isFav ? 'active' : '' ?>">
            <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i> 
            <span id="favText"><?= $isFav ? 'Favorilerden Çıkar' : 'Favorilere Ekle' ?></span>
        </button>
        
        <ul class="info-list" style="list-style:none;padding:0; margin:0;">
            <li><strong>İlan No</strong> <span style="color:#d00; font-weight:bold;"><?= 100000+$ilan['id'] ?></span></li>
            <li><strong>İlan Tarihi</strong> <span><?= date("d.m.Y", strtotime($ilan['created_at'])) ?></span></li>
            <li><strong>Görüntülenme</strong> <span><i class="fa-solid fa-eye" style="color:#888;"></i> <?= $guncel_hit ?></span></li>
            <li><strong>Kategori</strong> <span><?= $ilan['cat_title'] ?></span></li>

            <?php if (!empty($listing_details)): ?>
                <?php foreach ($listing_details as $detail): ?>
                    <?php if (trim((string) $detail['field_value']) !== ''): ?>
                        <li><strong><?= htmlspecialchars($detail['field_label']) ?></strong> <span><?= htmlspecialchars($detail['field_value']) ?></span></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php elseif ($isTuristik): ?>
                <li><strong>Yıldız Sayısı</strong> <span><?= $ilan['star_count'] ?></span></li>
                <?php elseif ($isArsa): ?>
                <li><strong>İmar</strong> <span><?= $ilan['zoning_status'] ?></span></li>
                <li><strong>m²</strong> <span><?= $ilan['m2_gross'] ?></span></li>
            <?php elseif ($isVasita): ?>
                <li><strong>Marka/Model</strong> <span><?= $ilan['brand'] ?> <?= $ilan['model'] ?></span></li>
                <li><strong>Yıl</strong> <span><?= $ilan['year'] ?></span></li>
                <li><strong>KM</strong> <span><?= number_format($ilan['km'] ?? 0, 0, ',', '.') ?></span></li>
            <?php endif; ?>

            <li><strong>Kimden</strong> <span>Sahibinden</span></li>
        </ul>

        <div style="margin-top:20px;padding:20px;background:#f0f4f8; border-radius:8px; border:1px solid #dce4ec; text-align:center;">
            <div style="width:60px; height:60px; background:#ccc; border-radius:50%; margin:0 auto 10px auto; display:flex; align-items:center; justify-content:center; font-size:24px; color:#fff;">
                <i class="fa-solid fa-user"></i>
            </div>
            
            <strong style="font-size:16px; color:#333;">
                <?php 
                if (!empty($ilan['first_name'])) {
                    echo htmlspecialchars($ilan['first_name'] . ' ' . $ilan['last_name']);
                } else {
                    echo 'Bilinmeyen Satıcı';
                }
                ?>
            </strong><br>
            
            <div style="margin-top:10px; font-size:18px; color:#003399; font-weight:bold;">
                <i class="fa-solid fa-phone"></i> 
                <?= !empty($ilan['phone']) ? htmlspecialchars($ilan['phone']) : 'Telefon Belirtilmemiş' ?>
            </div>

            <?php if(!empty($ilan['email'])): ?>
            <div style="margin-top:5px; font-size:14px; color:#666;">
                <i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($ilan['email']) ?>
            </div>
            <?php endif; ?>

            <?php if ($isPublished): ?>
                <div style="display:grid; gap:8px; margin-top:16px;">
                    <a href="satin-al?listing_id=<?= (int) $ilan['id'] ?>" style="background:#0b63ce;color:#fff;text-decoration:none;border-radius:6px;font-weight:800;padding:12px 14px;display:block;">Satın Al</a>
                    <a href="mesaj-gonder?listing_id=<?= (int) $ilan['id'] ?>&type=offer" style="background:#ffd200;color:#172033;text-decoration:none;border-radius:6px;font-weight:900;padding:12px 14px;display:block;">Fiyat Teklifi Ver</a>
                    <a href="mesaj-gonder?listing_id=<?= (int) $ilan['id'] ?>" style="background:#fff;color:#0b63ce;text-decoration:none;border:1px solid #cfd8e6;border-radius:6px;font-weight:800;padding:12px 14px;display:block;">Satıcıya Mesaj Gönder</a>
                </div>
            <?php endif; ?>
             
        </div>
    </div>
</div>

<div class="container" style="display: block; margin-top: 10px;">
    <h3 style="border-bottom: 2px solid #003399; padding-bottom: 10px; margin-top:0; color:#333;">
        Bu İlana Bakanlar Bunlara da Baktı
    </h3>
    <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-top:15px;">
        <?php
        $benzer_sql = "SELECT id, title, price, image_url, hit FROM listings WHERE category_id = ? AND id != ? AND status = 1 LIMIT 4";
        $benzer_stmt = $pdo->prepare($benzer_sql);
        $benzer_stmt->execute([$ilan['category_id'], $id]);
        $benzer_ilanlar = $benzer_stmt->fetchAll(PDO::FETCH_ASSOC);

        if(count($benzer_ilanlar) > 0) {
            foreach($benzer_ilanlar as $benzer) {
                $b_img = !empty($benzer['image_url']) ? listingImageSrc($benzer['image_url']) : "uploads/no-image.jpg";
                
                echo "<a href='ilan-detay?id=" . $benzer['id'] . "' class='benzer-kart'>";
                echo "<img src='" . htmlspecialchars($b_img) . "' style='width: 100%; height: 140px; object-fit: cover; border-radius: 4px;' onerror=\"this.src='uploads/no-image.jpg'\">";
                echo "<h4 style='font-size: 14px; margin: 10px 0; color:#333; line-height:1.4;'>" . mb_substr($benzer['title'], 0, 30) . "...</h4>";
                echo "<strong style='color: #003399; font-size: 16px;'>" . number_format($benzer['price'], 0, ',', '.') . " TL</strong><br>";
                echo "<small style='color: #888; display:block; margin-top:8px;'><i class='fa-solid fa-eye'></i> " . ($benzer['hit'] ?? 0) . " kez incelendi</small>";
                echo "</a>";
            }
        } else {
            echo "<p style='color: #666; width:100%; text-align:center; padding:20px;'>Bu kategoride henüz başka benzer ilan bulunmuyor.</p>";
        }
        ?>
    </div>
</div>
<script>
    function changeImage(src) {
        document.getElementById('currentImage').src = src;
    }

    function toggleFavori(ilanId) {
        <?php if(!isset($_SESSION['user_id'])): ?>
            alert("Favorilere eklemek için lütfen giriş yapınız.");
            window.location.href = 'login';
            return;
        <?php endif; ?>

        let btn = document.querySelector('.fav-btn');
        let icon = btn.querySelector('i');
        let text = document.getElementById('favText');
        
        let formData = new FormData();
        formData.append('id', ilanId);

        fetch('ajax_favori', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'added') {
                btn.classList.add('active');
                icon.classList.remove('fa-regular');
                icon.classList.add('fa-solid');
                text.innerText = 'Favorilerden Çıkar';
            } else if (data.status === 'removed') {
                btn.classList.remove('active');
                icon.classList.remove('fa-solid');
                icon.classList.add('fa-regular');
                text.innerText = 'Favorilere Ekle';
            } else if (data.status === 'error') {
                alert(data.message);
            }
        })
        .catch(error => {
            console.error('Hata:', error);
            alert("Bir hata oluştu.");
        });
    }
</script>

<?php include 'footer.php'; ?>
