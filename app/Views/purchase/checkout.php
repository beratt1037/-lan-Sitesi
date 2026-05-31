<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$money = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
$image = trim((string) ($listing['image_url'] ?? ''));
$imageSrc = preg_match('~^https?://~i', $image) ? $image : '/uploads/' . ($image ?: 'no-image.jpg');
$approvedCredits = $approvedCredits ?? [];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Satın Al | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/home.css?v=8">
    <link rel="stylesheet" href="/public/purchase.css?v=2">
</head>
<body>
<?php require base_path('app/Legacy/header-fragment.php'); ?>

<main class="purchase-shell">
    <?php if ($submitted): ?>
        <section class="purchase-success">
            <i class="fa-solid fa-circle-check"></i>
            <h1>Satın alma talebin admin onayına gönderildi</h1>
            <p>Sipariş numaran: <strong><?= $e($orderNumber) ?></strong>. Satıcıyla görüşme ve ödeme süreci admin onayından sonra netleşir.</p>
            <div>
                <a href="/alim-islemlerim">Satın Aldıklarım</a>
                <a href="/ilan-detay?id=<?= (int) $listing['id'] ?>">İlana Dön</a>
            </div>
        </section>
    <?php else: ?>
        <section class="purchase-grid">
            <aside class="purchase-summary">
                <img src="<?= $e($imageSrc) ?>" alt="<?= $e($listing['title']) ?>" onerror="this.src='/uploads/no-image.jpg'">
                <h1><?= $e($listing['title']) ?></h1>
                <strong><?= $money($listing['price']) ?></strong>
                <p>Bu işlem admin onaylı ön satın alma talebidir. Kart bilgisi saklanmaz, gerçek tahsilat yapılmaz.</p>
            </aside>

            <form class="purchase-form" method="POST" action="/satin-al?listing_id=<?= (int) $listing['id'] ?>">
                <h2>Ödeme ve teslimat bilgileri</h2>
                <?php if ($error): ?><div class="purchase-alert"><?= $e($error) ?></div><?php endif; ?>
                <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">

                <label>Ad Soyad<input type="text" name="customer_name" required placeholder="Adınız Soyadınız"></label>
                <label>E-posta<input type="email" name="customer_email" required placeholder="ornek@mail.com"></label>
                <label>Telefon<input type="tel" name="customer_phone" required placeholder="05XX XXX XX XX"></label>
                <label>Teslimat / Görüşme Adresi<textarea name="delivery_address" rows="4" required placeholder="Adres veya görüşme notu"></textarea></label>
                <label>Ödeme Yöntemi
                    <select name="payment_method" required>
                        <?php if (!empty($approvedCredits)): ?>
                            <option value="onayli_kredi">Onaylı kredimi kullan</option>
                        <?php endif; ?>
                        <option value="admin_onayli_kart">Admin onaylı kart ödemesi</option>
                        <option value="havale_eft">Havale / EFT</option>
                        <option value="elden_teslim">Elden teslimde ödeme</option>
                        <option value="s_param_guvende">S-Param Güvende</option>
                    </select>
                </label>
                <?php if (!empty($approvedCredits)): ?>
                    <label>Onaylı Kredi
                        <select name="credit_application_id">
                            <?php foreach ($approvedCredits as $credit): ?>
                                <?php $remaining = max(0, (float) ($credit['requested_amount'] ?? 0) - (float) ($credit['used_amount'] ?? 0)); ?>
                                <option value="<?= (int) $credit['id'] ?>">
                                    <?= $e(($credit['application_number'] ?? '') . ' - ' . number_format($remaining, 0, ',', '.') . ' TL kullanılabilir') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
                <button type="submit">Satın Alma Talebi Oluştur</button>
            </form>
        </section>
    <?php endif; ?>
</main>
<?php require base_path('app/Legacy/ai-widget.php'); ?>
</body>
</html>
