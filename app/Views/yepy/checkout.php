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
        <a href="/yepy-telefon?model=<?= urlencode($phone['slug']) ?>"><?= $e($phone['name']) ?></a>
        <i class="fa-solid fa-chevron-right"></i>
        <span>Satın Al</span>
    </nav>

    <?php if ($submitted): ?>
        <section class="order-success">
            <i class="fa-solid fa-circle-check"></i>
            <h1>Satın alma ön talebin oluşturuldu</h1>
            <p>Sipariş numaran: <strong><?= $e($orderNumber) ?></strong>. Bu demo akışta ödeme alınmaz; ürün, teslimat ve ödeme tercihleri ön bilgi olarak kaydedilir.</p>
            <?php if (!empty($orderSaved) && !empty($orderAttachedToAccount)): ?>
                <p class="order-note">Bu satın alma artık hesap özetinde, alım işlemlerinde ve profilinde görünecek.</p>
            <?php elseif (!empty($orderSaved)): ?>
                <p class="order-note">Giriş yaptığınızda bu satın alma aynı oturum üzerinden hesabınıza bağlanacak.</p>
            <?php elseif (!empty($orderError)): ?>
                <p class="order-note order-note-warning"><?= $e($orderError) ?></p>
            <?php endif; ?>
            <div>
                <a class="yepy-primary-button" href="/yepy">Yepy ana sayfasına dön</a>
                <a class="yepy-secondary-button" href="/bana-ozel-ozet">Hesap özetine git</a>
                <a class="yepy-secondary-button" href="/yepy-telefon?model=<?= urlencode($phone['slug']) ?>">Ürüne dön</a>
            </div>
        </section>
    <?php else: ?>
        <section class="checkout-grid">
            <aside class="checkout-summary">
                <img src="<?= $e($phone['image']) ?>" alt="<?= $e($phone['name']) ?>">
                <span class="phone-badge"><?= $e($phone['badge']) ?></span>
                <h1><?= $e($phone['name']) ?> <?= $e($phone['storage']) ?></h1>
                <p><?= $e($phone['condition']) ?> · <?= $e($phone['color']) ?> · 12 ay garanti</p>
                <strong><?= $money($phone['price']) ?></strong>
                <small>Ayda <?= $e($phone['installment']) ?>'den başlayan taksit seçenekleri.</small>
                <a href="/yepy-teklif-al?model=<?= urlencode($phone['slug']) ?>">Eski telefonuma teklif al</a>
            </aside>

            <form class="yepy-form-card checkout-form" method="post" action="/yepy-satin-al?model=<?= urlencode($phone['slug']) ?>">
                <h2>Teslimat ve ödeme tercihi</h2>

                <label>
                    Ad Soyad
                    <input type="text" name="full_name" placeholder="Adınızı ve soyadınızı yazın" required>
                </label>

                <label>
                    Telefon
                    <input type="tel" name="phone" placeholder="05XX XXX XX XX" required>
                </label>

                <label>
                    E-posta
                    <input type="email" name="email" placeholder="ornek@mail.com" required>
                </label>

                <label>
                    Teslimat adresi
                    <textarea name="address" rows="4" placeholder="Mahalle, cadde, bina, daire ve il/ilçe bilgisi" required></textarea>
                </label>

                <label>
                    Ödeme tercihi
                    <select name="payment" required>
                        <option value="card">Kart ile ödeme</option>
                        <option value="transfer">Havale / EFT ön bilgisi</option>
                        <option value="installment">Taksit seçeneklerini görmek istiyorum</option>
                    </select>
                </label>

                <button type="submit">Satın alma ön talebi oluştur</button>
            </form>
        </section>
    <?php endif; ?>
</main>
