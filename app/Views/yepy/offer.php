<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$money = static function ($value) {
    return number_format((int) $value, 0, ',', '.') . ' TL';
};
?>

<main class="yepy-shell yepy-flow-shell">
    <nav class="yepy-breadcrumb">
        <a href="/yepy">Yepy</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span>Teklif Al</span>
    </nav>

    <section class="flow-hero">
        <div>
            <p>Telefonunu sat</p>
            <h1>Telefonuna hızlıca teklif al</h1>
            <span>Modeli ve cihaz durumunu seç, Yepy tahmini teklif aralığını hemen göstersin.</span>
        </div>
        <img src="<?= $e($phone['image']) ?>" alt="<?= $e($phone['name']) ?>">
    </section>

    <section class="flow-grid">
        <form class="yepy-form-card" method="post" action="/yepy-teklif-al">
            <h2>Cihaz bilgileri</h2>

            <label>
                Telefon modeli
                <select name="model" required>
                    <?php foreach ($phones as $item): ?>
                        <option value="<?= $e($item['slug']) ?>" <?= $item['slug'] === $phone['slug'] ? 'selected' : '' ?>>
                            <?= $e($item['name']) ?> <?= $e($item['storage']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Cihaz durumu
                <select name="condition" required>
                    <option value="mukemmel">Mükemmel - çiziksiz ve sorunsuz</option>
                    <option value="cok-iyi" selected>Çok iyi - küçük kullanım izleri var</option>
                    <option value="iyi">İyi - görünür izler var</option>
                    <option value="orta">Orta - yoğun kullanım izi var</option>
                </select>
            </label>

            <label>
                Pil sağlığı
                <select name="battery" required>
                    <option value="95-100">%95 - %100</option>
                    <option value="90-94">%90 - %94</option>
                    <option value="85-89" selected>%85 - %89</option>
                    <option value="80-84">%80 - %84</option>
                </select>
            </label>

            <label>
                Kutu ve aksesuar
                <select name="accessory" required>
                    <option value="tam">Kutu, kablo ve adaptör var</option>
                    <option value="kutu">Kutu veya kablo var</option>
                    <option value="cihaz">Sadece cihaz var</option>
                </select>
            </label>

            <label>
                Ek not
                <textarea name="note" rows="4" placeholder="Örn: Ekranda çizik yok, kasada küçük iz var"></textarea>
            </label>

            <button type="submit">Teklifi Hesapla</button>
        </form>

        <aside class="offer-panel">
            <?php if ($result): ?>
                <span class="phone-badge">Tahmini teklif</span>
                <h2><?= $e($phone['name']) ?> için teklif</h2>
                <strong><?= $money($result['amount']) ?></strong>
                <p><?= $e($result['conditionLabel']) ?> durum ve <?= $e($result['batteryLabel']) ?> pil sağlığına göre tahmini aralık:</p>
                <div class="offer-range">
                    <span><?= $money($result['low']) ?></span>
                    <i></i>
                    <span><?= $money($result['high']) ?></span>
                </div>
                <a class="yepy-primary-button" href="/yepy-satin-al?model=<?= urlencode($phone['slug']) ?>">Bu teklifle yenisini incele</a>
                <a class="yepy-secondary-button" href="/yepy-telefon?model=<?= urlencode($phone['slug']) ?>">Ürün detayına dön</a>
            <?php else: ?>
                <span class="phone-badge">3 dakikada teklif</span>
                <h2>Teklif burada görünecek</h2>
                <p>Bilgileri doldurduğunda tahmini teklif, alt ve üst aralıkla birlikte hesaplanır.</p>
                <div class="offer-preview-phone">
                    <img src="<?= $e($phone['image']) ?>" alt="<?= $e($phone['name']) ?>">
                    <strong><?= $e($phone['name']) ?> <?= $e($phone['storage']) ?></strong>
                    <span><?= $e($phone['condition']) ?> · <?= $money($phone['price']) ?></span>
                </div>
            <?php endif; ?>
        </aside>
    </section>
</main>
