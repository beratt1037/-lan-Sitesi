<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$money = static function ($value) {
    return number_format((int) $value, 0, ',', '.') . ' TL';
};
?>

<main class="yepy-shell yepy-product-shell">
    <nav class="yepy-breadcrumb">
        <a href="/yepy">Yepy</a>
        <i class="fa-solid fa-chevron-right"></i>
        <a href="/yenilenmis-telefonlar">Yenilenmiş Telefonlar</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span><?= $e($phone['name']) ?></span>
    </nav>

    <section class="product-detail">
        <div class="product-gallery">
            <span class="phone-badge"><?= $e($phone['badge']) ?></span>
            <img src="<?= $e($phone['image']) ?>" alt="<?= $e($phone['name']) ?>">
            <div class="gallery-strip">
                <button type="button" class="is-active"><img src="<?= $e($phone['image']) ?>" alt=""></button>
                <button type="button"><i class="fa-solid fa-shield-halved"></i></button>
                <button type="button"><i class="fa-solid fa-truck-fast"></i></button>
            </div>
        </div>

        <div class="product-summary">
            <p class="product-kicker">Yenilenmiş telefon</p>
            <h1><?= $e($phone['name']) ?> <?= $e($phone['storage']) ?></h1>
            <p class="product-lead"><?= $e($phone['summary']) ?></p>

            <div class="product-meta">
                <span><i class="fa-solid fa-star"></i> <?= $e($phone['condition']) ?></span>
                <span><i class="fa-solid fa-box"></i> <?= $e($phone['stock']) ?></span>
                <span><i class="fa-solid fa-palette"></i> <?= $e($phone['color']) ?></span>
            </div>

            <div class="product-price-box">
                <small>Peşin fiyat</small>
                <strong><?= $money($phone['price']) ?></strong>
                <del><?= $money($phone['oldPrice']) ?></del>
                <span>12 aya varan taksitlerle ayda <?= $e($phone['installment']) ?>'den başlayan seçenekler.</span>
            </div>

            <div class="product-cta">
                <a class="yepy-primary-button" href="/yepy-satin-al?model=<?= urlencode($phone['slug']) ?>">Satın al</a>
                <a class="yepy-secondary-button" href="/yepy-teklif-al?model=<?= urlencode($phone['slug']) ?>">Telefonuma teklif al</a>
            </div>

            <ul class="trust-list">
                <li><i class="fa-solid fa-circle-check"></i> 12 ay garanti</li>
                <li><i class="fa-solid fa-circle-check"></i> Ücretsiz kargo</li>
                <li><i class="fa-solid fa-circle-check"></i> 14 gün iade kolaylığı</li>
            </ul>
        </div>
    </section>

    <section class="product-spec-grid">
        <?php foreach ($phone['specs'] as $label => $value): ?>
            <article>
                <span><?= $e($label) ?></span>
                <strong><?= $e($value) ?></strong>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="product-info-panel">
        <div>
            <h2>Yepy kontrol süreci</h2>
            <p>Cihaz; ekran, kamera, pil, bağlantı, kasa ve yazılım kontrollerinden geçirilir. Satışa uygun cihazlar garanti bilgisiyle listelenir.</p>
        </div>
        <div>
            <h2>Kutudan ne çıkar?</h2>
            <p>Yenilenmiş telefon, şarj kablosu, garanti belgesi ve kargo takip bilgisi kullanıcıya teslim edilir.</p>
        </div>
    </section>

    <section class="renewed-products related-products">
        <div class="yepy-section-head">
            <h2>Benzer yenilenmiş telefonlar</h2>
            <a href="/yenilenmis-telefonlar">Tümünü gör</a>
        </div>
        <div class="phone-row">
            <?php foreach ($phones as $related): ?>
                <article class="phone-card">
                    <a href="/yepy-telefon?model=<?= urlencode($related['slug']) ?>">
                        <span class="phone-badge"><?= $e($related['badge']) ?></span>
                        <img src="<?= $e($related['image']) ?>" alt="<?= $e($related['name']) ?>" loading="lazy">
                        <strong><?= $e($related['name']) ?></strong>
                        <span><?= $e($related['storage']) ?> · <?= $e($related['condition']) ?></span>
                        <b><?= $money($related['price']) ?></b>
                    </a>
                    <a class="phone-buy" href="/yepy-telefon?model=<?= urlencode($related['slug']) ?>">İncele</a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
