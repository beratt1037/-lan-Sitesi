<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$money = static function ($value) {
    return number_format((int) $value, 0, ',', '.') . ' TL';
};
?>

<main class="yepy-shell">
    <section class="yepy-hero">
        <p>Telefonunu en iyi teklifle sat</p>
        <h1>yenisini taksitle al</h1>
        <span>Telefonunu güvenli ve zahmetsiz şekilde değerlendir, yenilenmiş telefonlara uygun fiyatla ulaş.</span>
    </section>

    <section class="yepy-action-grid">
        <article class="yepy-action-card" id="telefon-sat">
            <div class="yepy-illustration box-phone">
                <i class="fa-solid fa-box-open"></i>
                <i class="fa-solid fa-mobile-screen-button"></i>
            </div>
            <div>
                <h2>Eski telefonuna en iyi teklifi verelim</h2>
                <ul>
                    <li><i class="fa-solid fa-circle-check"></i> 3 dakikada teklif al</li>
                    <li><i class="fa-solid fa-circle-check"></i> Ücretsiz gönder</li>
                    <li><i class="fa-solid fa-circle-check"></i> Para hızlıca hesabına geçsin</li>
                </ul>
                <a href="/yepy-teklif-al">Hemen teklif al</a>
            </div>
        </article>

        <article class="yepy-action-card" id="telefon-al">
            <div class="yepy-illustration hand-phone">
                <span>yepy</span>
                <i class="fa-solid fa-mobile-screen"></i>
            </div>
            <div>
                <h2>Yenilenmişini taksitlerle satın al</h2>
                <ul>
                    <li><i class="fa-solid fa-circle-check"></i> 12 aya varan taksit</li>
                    <li><i class="fa-solid fa-circle-check"></i> Kontrol edilmiş cihazlar</li>
                    <li><i class="fa-solid fa-circle-check"></i> 1 yıl garanti</li>
                </ul>
                <a href="#yenilenmis-telefonlar">Satın al</a>
            </div>
        </article>
    </section>

    <section class="renewed-products" id="yenilenmis-telefonlar">
        <div class="yepy-section-head">
            <h2>Popüler yenilenmiş telefonlar</h2>
            <div>
                <button type="button" data-scroll-products="-1" aria-label="Önceki ürünler"><i class="fa-solid fa-chevron-left"></i></button>
                <button type="button" data-scroll-products="1" aria-label="Sonraki ürünler"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
        </div>

        <div class="phone-row" id="phoneRow">
            <?php foreach ($phones as $phone): ?>
                <article class="phone-card">
                    <a href="/yepy-telefon?model=<?= urlencode($phone['slug']) ?>">
                        <span class="phone-badge"><?= $e($phone['badge']) ?></span>
                        <img src="<?= $e($phone['image']) ?>" alt="<?= $e($phone['name']) ?>" loading="lazy">
                        <strong><?= $e($phone['name']) ?></strong>
                        <span><?= $e($phone['storage']) ?> · <?= $e($phone['condition']) ?></span>
                        <b><?= $money($phone['price']) ?></b>
                    </a>
                    <div class="phone-actions">
                        <a class="phone-buy" href="/yepy-telefon?model=<?= urlencode($phone['slug']) ?>">İncele</a>
                        <a class="phone-buy phone-buy-alt" href="/yepy-satin-al?model=<?= urlencode($phone['slug']) ?>">Satın al</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="yepy-banner">
        <div>
            <strong>Telefonunu Yepy ile hızlı ve zahmetsizce sat!</strong>
            <a href="/yepy-teklif-al">Hemen teklif al</a>
        </div>
        <div class="banner-phone">
            <i class="fa-solid fa-mobile-screen-button"></i>
            <span>yepy</span>
        </div>
    </section>

    <section class="info-split">
        <div>
            <h2>Yenilenmiş cep telefonu ne demek?</h2>
            <p>Ticaret Bakanlığı onaylı yenileme merkezlerinde test edilen, onarılan ve garantiyle satışa sunulan telefonlara yenilenmiş cep telefonu denir.</p>
            <div class="phone-photo-stack">
                <span></span><span></span><span></span>
            </div>
        </div>
        <div class="benefit-list">
            <article><i class="fa-solid fa-shield-halved"></i><strong>Test edilmiş ürün</strong><p>Telefonun donanım ve yazılım kontrolleri yapılır.</p></article>
            <article><i class="fa-solid fa-rotate"></i><strong>Yeni batarya seçeneği</strong><p>Uygun cihazlarda batarya performansı yenilenir.</p></article>
            <article><i class="fa-solid fa-leaf"></i><strong>Uygun fiyat ve sürdürülebilirlik</strong><p>Daha az atık, daha erişilebilir telefon deneyimi sağlar.</p></article>
        </div>
    </section>

    <section class="sell-steps">
        <div class="steps-card">
            <h2>Neden Yepy'e satmalıyım?</h2>
            <ol>
                <li><strong>Yepy ile 3 adımda sat!</strong><span>Modelini seç, durumunu belirt ve teklif al.</span></li>
                <li><strong>Ücretsiz gönder</strong><span>Kargo adımlarını kolayca takip et.</span></li>
                <li><strong>Ödeme hesabına geçsin</strong><span>Kontrol sonrası tutar hesabına aktarılsın.</span></li>
            </ol>
            <a href="/yepy-teklif-al">Hemen teklif al</a>
        </div>
        <button type="button" class="yepy-video" data-yepy-video>
            <i class="fa-solid fa-play"></i>
            <span>Yepy sürecini izle</span>
        </button>
    </section>

    <section class="eco-card">
        <i class="fa-solid fa-feather"></i>
        <h2>Çevre dostu bir gelecek</h2>
        <p>Telefonunu yeniden ekonomiye kazandırarak elektronik atığın azalmasına destek ol.</p>
        <a href="#sss">Daha fazla bilgi</a>
    </section>

    <section class="faq-section" id="sss">
        <h2>Sıkça sorulan sorular</h2>
        <details>
            <summary>Satın aldığım yenilenmiş telefon garanti kapsamında mıdır?</summary>
            <p>Evet, yenilenmiş telefonlar kontrol edilmiş ve garanti bilgisiyle satışa sunulmuş cihazlar olarak listelenir.</p>
        </details>
        <details>
            <summary>Satmak istediğim telefonun teklifini nasıl öğrenirim?</summary>
            <p>Telefon modelini ve cihaz durumunu belirterek hızlı teklif akışına başlayabilirsin.</p>
        </details>
        <details>
            <summary>Almak istediğim telefonun ödeme seçenekleri nelerdir?</summary>
            <p>Ürün detayından satın alma sayfasına giderek teslimat ve ödeme tercihlerini seçebilirsin.</p>
        </details>
        <a href="yardim-ve-islem-rehberi">Daha fazla bilgi edin</a>
    </section>
</main>

<script>
(function () {
    var row = document.getElementById("phoneRow");
    document.querySelectorAll("[data-scroll-products]").forEach(function (button) {
        button.addEventListener("click", function () {
            if (!row) return;
            row.scrollBy({left: Number(button.dataset.scrollProducts) * 190, behavior: "smooth"});
        });
    });

    var video = document.querySelector("[data-yepy-video]");
    if (video) {
        video.addEventListener("click", function () {
            video.classList.toggle("is-playing");
            video.querySelector("span").textContent = video.classList.contains("is-playing") ? "Video oynatılıyor" : "Yepy sürecini izle";
        });
    }
})();
</script>
