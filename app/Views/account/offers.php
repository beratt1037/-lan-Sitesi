<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$formatMoney = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
$statusLabels = [
    'pending' => 'Yanıt bekliyor',
    'accepted' => 'Kabul edildi',
    'rejected' => 'Reddedildi',
];
$statusClasses = [
    'pending' => 'pending',
    'accepted' => 'accepted',
    'rejected' => 'rejected',
];
?>

<div class="account-page-head">
    <h1>Alışveriş Teklifleri</h1>
    <p>İlanlara verdiğiniz ve ilanlarınıza gelen fiyat tekliflerini buradan takip edin.</p>
</div>

<section class="account-card">
    <div class="section-title">
        <h2>Teklifler</h2>
        <a href="mesajlar">Görüşmelere Git</a>
    </div>

    <?php if (empty($offers)): ?>
        <div class="account-empty-card">
            <i class="fa-solid fa-percent"></i>
            <h2>Henüz teklif yok</h2>
            <p>Bir ilana fiyat teklifi verdiğinizde veya ilanınıza teklif geldiğinde burada görünecek.</p>
            <a href="/">İlanlara Bak</a>
        </div>
    <?php else: ?>
        <div class="offer-list">
            <?php foreach ($offers as $offer): ?>
                <?php
                $sentByMe = (int) ($offer['sender_id'] ?? 0) === $currentUserId;
                $status = $offer['offer_status'] ?? 'pending';
                ?>
                <article class="offer-row">
                    <div>
                        <strong><?= $formatMoney($offer['offer_amount'] ?? 0) ?></strong>
                        <span class="offer-status <?= $e($statusClasses[$status] ?? 'pending') ?>"><?= $e($statusLabels[$status] ?? $status) ?></span>
                    </div>
                    <div>
                        <a href="ilan-detay?id=<?= (int) ($offer['listing_id'] ?? 0) ?>"><?= $e($offer['listing_title'] ?? 'İlan') ?></a>
                        <small><?= $sentByMe ? 'Gönderdiğiniz teklif' : 'İlanınıza gelen teklif' ?> · <?= !empty($offer['created_at']) ? date('d.m.Y H:i', strtotime($offer['created_at'])) : '' ?></small>
                    </div>
                    <a href="mesajlar" class="offer-open">Görüşmeyi Aç</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
