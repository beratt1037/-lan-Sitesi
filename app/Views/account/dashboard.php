<div class="account-summary-grid">
    <article class="summary-card">
        <i class="fa-regular fa-rectangle-list"></i>
        <div>
            <span>Yayında olan<br>ilan adedi</span>
            <strong><?= (int) $summary['active'] ?></strong>
        </div>
    </article>
    <article class="summary-card">
        <i class="fa-regular fa-star"></i>
        <div>
            <span>Favorilerinize<br>eklediğiniz ilan adedi</span>
            <strong><?= (int) $summary['favorites'] ?></strong>
        </div>
    </article>
    <article class="summary-card">
        <i class="fa-regular fa-envelope"></i>
        <div>
            <span>İlan ve alışveriş<br>mesaj adedi</span>
            <strong><?= (int) ($summary['messages'] ?? 0) ?></strong>
            <small>tüm görüşmeler</small>
        </div>
    </article>
    <article class="summary-card">
        <i class="fa-solid fa-bag-shopping"></i>
        <div>
            <span>Satın alma<br>işlemleri</span>
            <strong><?= (int) ($summary['purchases'] ?? 0) ?></strong>
        </div>
    </article>
</div>

<section class="quick-post-card">
    <i class="fa-regular fa-square-plus"></i>
    <div>
        <h2>Hemen İlan Ver</h2>
        <p>İlanınız admin onayından sonra yayına alınır; böylece uygunsuz ilanların önüne geçilir.</p>
    </div>
    <a href="add-listing">İlan Vermek İstiyorum</a>
</section>

<section class="account-card account-purchase-section">
    <div class="section-title">
        <h2>Son Satın Aldıklarım</h2>
        <a href="alim-islemlerim">Tümünü Gör</a>
    </div>
    <?php if (empty($recentPurchases)): ?>
        <div class="empty-state">Henüz satın alma talebiniz yok.</div>
    <?php else: ?>
        <div class="purchase-list">
            <?php foreach ($recentPurchases as $order): ?>
                <?php require base_path('app/Views/account/partials/purchase-row.php'); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="account-info-grid">
    <a href="favorilerim" class="info-card">
        <i class="fa-solid fa-star"></i>
        <div>
            <h2>Favori İlanlar</h2>
            <p>İlgilendiğiniz ilanları favorilere ekleyin, fiyat değişikliği olduğunda haberdar olun.</p>
        </div>
    </a>
    <a href="mesajlar" class="info-card">
        <i class="fa-solid fa-message"></i>
        <div>
            <h2>Mesajlar ve Teklifler</h2>
            <p>Alıcı ve satıcı görüşmelerinizi, teklif ve soru-cevap akışlarını tek merkezden takip edin.</p>
        </div>
    </a>
</div>
