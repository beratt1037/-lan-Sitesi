<?php
$image = !empty($listing['image_url']) ? 'uploads/' . $listing['image_url'] : 'uploads/no-image.jpg';
$statusText = 'Onay Bekliyor';
$statusClass = 'pending';
if ((int)($listing['status'] ?? 0) === 1) {
    $statusText = 'Yayında';
    $statusClass = 'active';
} elseif ((int)($listing['status'] ?? 0) === 2) {
    $statusText = 'Reddedildi';
    $statusClass = 'rejected';
} elseif ((int)($listing['status'] ?? 0) === 3) {
    $statusText = 'Satıldı';
    $statusClass = 'sold';
}
?>
<article class="account-list-row">
    <a href="ilan-detay?id=<?= (int) $listing['id'] ?>" class="row-image">
        <img src="<?= htmlspecialchars($image) ?>" alt="İlan görseli" onerror="this.src='uploads/no-image.jpg'">
    </a>
    <div class="row-body">
        <a href="ilan-detay?id=<?= (int) $listing['id'] ?>" class="row-title"><?= htmlspecialchars($listing['title'] ?? 'İlan') ?></a>
        <span><?= number_format((float)($listing['price'] ?? 0), 0, ',', '.') ?> TL</span>
        <?php if (!empty($listing['city_name']) || !empty($listing['district_name'])): ?>
            <small><?= htmlspecialchars(trim(($listing['city_name'] ?? '') . ' / ' . ($listing['district_name'] ?? ''), ' /')) ?></small>
        <?php endif; ?>
    </div>
    <div class="row-status <?= $statusClass ?>"><?= $statusText ?></div>
</article>

