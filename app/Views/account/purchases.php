<div class="account-page-head">
    <h1><?= htmlspecialchars($pageTitle ?? 'Alım İşlemlerim', ENT_QUOTES, 'UTF-8') ?></h1>
    <p>İlan satın alma taleplerinizi, Yepy siparişlerinizi ve admin onay durumlarını buradan takip edin.</p>
</div>

<div class="account-card">
    <div class="section-title">
        <h2>Satın Aldıklarım</h2>
        <a href="/">Alışverişe Devam Et</a>
    </div>
    <?php if (empty($purchases)): ?>
        <div class="account-empty-card">
            <i class="fa-solid fa-bag-shopping"></i>
            <h2>Henüz satın alma yok</h2>
            <p>İlan veya Yepy ürünü için satın alma talebi oluşturduğunuzda burada listelenecek.</p>
            <a href="/">İlanlara Bak</a>
        </div>
    <?php else: ?>
        <div class="purchase-list">
            <?php foreach ($purchases as $order): ?>
                <?php require base_path('app/Views/account/partials/purchase-row.php'); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
