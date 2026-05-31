<?php
$order = $order ?? [];
$isListingOrder = ($order['order_type'] ?? '') === 'listing' || isset($order['listing_title']);
$image = $isListingOrder ? ($order['image_url'] ?? '') : ($order['product_image'] ?? '');
if ($isListingOrder && $image && !preg_match('~^https?://~i', (string) $image)) {
    $image = 'uploads/' . ltrim((string) $image, '/');
}
$title = $isListingOrder
    ? ($order['listing_title'] ?? 'İlan satın alma talebi')
    : trim(($order['product_name'] ?? 'Yepy ürünü') . ' ' . ($order['product_storage'] ?? ''));
$price = $isListingOrder ? ($order['listing_price'] ?? 0) : ($order['product_price'] ?? 0);
$detailUrl = $isListingOrder
    ? 'ilan-detay?id=' . (int) ($order['listing_id'] ?? 0)
    : (!empty($order['product_slug']) ? 'yepy-telefon?model=' . urlencode($order['product_slug']) : 'yepy');
$paymentLabels = [
    'card' => 'Kart ile ödeme',
    'transfer' => 'Havale / EFT',
    'installment' => 'Taksit seçenekleri',
    'admin_onayli_kart' => 'Admin onaylı kart ödemesi',
    'havale_eft' => 'Havale / EFT',
    'elden_teslim' => 'Elden teslimde ödeme',
    's_param_guvende' => 'S-Param Güvende',
    'onayli_kredi' => 'Onaylı kredi',
];
$paymentLabel = $paymentLabels[$order['payment_method'] ?? ''] ?? ($order['payment_method'] ?? 'Ödeme tercihi');
?>
<article class="purchase-row">
    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="purchase-image">
        <?php if ($image): ?>
            <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
        <?php else: ?>
            <i class="fa-solid <?= $isListingOrder ? 'fa-tag' : 'fa-mobile-screen-button' ?>"></i>
        <?php endif; ?>
    </a>
    <div class="purchase-body">
        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="purchase-title">
            <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
        </a>
        <span><?= number_format((float) $price, 0, ',', '.') ?> TL</span>
        <small><?= htmlspecialchars($order['order_number'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($paymentLabel, ENT_QUOTES, 'UTF-8') ?></small>
    </div>
    <div class="purchase-status">
        <strong><?= htmlspecialchars($order['status'] ?? 'Admin onayı bekliyor', ENT_QUOTES, 'UTF-8') ?></strong>
        <?php if (!empty($order['created_at'])): ?>
            <small><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></small>
        <?php endif; ?>
    </div>
</article>
