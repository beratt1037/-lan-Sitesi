<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$seller = trim(($listing['first_name'] ?? '') . ' ' . ($listing['last_name'] ?? ''));
if ($seller === '') {
    $seller = $listing['name'] ?? 'Satıcı';
}
$mode = $mode ?? 'message';
$isOffer = $mode === 'offer';
$userName = trim(($_SESSION['user_name'] ?? '') . ' ' . ($_SESSION['user_surname'] ?? ''));
$userEmail = $_SESSION['user_email'] ?? ($currentUser['email'] ?? '');
$formatMoney = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isOffer ? 'Fiyat Teklifi Ver' : 'Satıcıya Mesaj Gönder' ?> | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/home.css?v=8">
    <link rel="stylesheet" href="/public/purchase.css?v=3">
</head>
<body>
<?php require base_path('app/Legacy/header-fragment.php'); ?>
<main class="purchase-shell">
    <?php if ($sent): ?>
        <section class="purchase-success">
            <i class="fa-solid <?= $isOffer ? 'fa-handshake' : 'fa-paper-plane' ?>"></i>
            <h1><?= $isOffer ? 'Teklifin satıcıya gönderildi' : 'Mesajın satıcıya gönderildi' ?></h1>
            <p><?= $e($listing['title']) ?> ilanı için görüşme mesajlar bölümüne kaydedildi. Satıcı panelinden yanıtlayabilir.</p>
            <div>
                <a href="/mesajlar">Mesajlarıma Git</a>
                <a href="/ilan-detay?id=<?= (int) $listing['id'] ?>">İlana Dön</a>
            </div>
        </section>
    <?php else: ?>
        <form class="purchase-form" method="POST" action="/mesaj-gonder?listing_id=<?= (int) $listing['id'] ?>&type=<?= $isOffer ? 'offer' : 'message' ?>" style="max-width:760px;margin:0 auto;">
            <h2><?= $isOffer ? 'Fiyat Teklifi Ver' : 'Satıcıya Mesaj Gönder' ?></h2>
            <p><strong><?= $e($seller) ?></strong> adlı satıcıya <strong><?= $e($listing['title']) ?></strong> ilanı için yazıyorsunuz.</p>
            <?php if (!empty($listing['price'])): ?>
                <p class="compose-price">İlan fiyatı: <strong><?= $formatMoney($listing['price']) ?></strong></p>
            <?php endif; ?>
            <?php if ($error): ?><div class="purchase-alert"><?= $e($error) ?></div><?php endif; ?>
            <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
            <input type="hidden" name="message_type" value="<?= $isOffer ? 'offer' : 'message' ?>">

            <?php if (empty($blocked)): ?>
                <label>Ad Soyad<input type="text" name="sender_name" required value="<?= $e($userName) ?>"></label>
                <label>E-posta<input type="email" name="sender_email" required value="<?= $e($userEmail) ?>" placeholder="ornek@mail.com"></label>

                <?php if ($isOffer): ?>
                    <label>Teklif Tutarı<input type="text" name="offer_amount" required inputmode="decimal" placeholder="Örn: 850.000"></label>
                <?php endif; ?>

                <label>Mesaj<textarea name="body" rows="6" <?= $isOffer ? '' : 'required' ?> placeholder="<?= $isOffer ? 'Teklifinize not ekleyebilirsiniz.' : 'Merhaba, ilanınız hakkında bilgi almak istiyorum.' ?>"></textarea></label>
                <button type="submit"><?= $isOffer ? 'Teklifi Gönder' : 'Mesaj Gönder' ?></button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</main>
<?php require base_path('app/Legacy/ai-widget.php'); ?>
</body>
</html>
