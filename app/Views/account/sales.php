<div class="account-page-head">
    <h1>Satış İşlemlerim</h1>
    <p>Satışa çıkardığınız ilanların işlem durumunu takip edin.</p>
</div>

<div class="account-card">
    <div class="section-title">
        <h2>Satıştaki İlanlar</h2>
        <a href="add-listing">İlan Ver</a>
    </div>
    <?php if (empty($listings)): ?>
        <div class="empty-state">Satış işlemi başlatılmış bir ilanınız yok.</div>
    <?php else: ?>
        <div class="account-list">
            <?php foreach ($listings as $listing): ?>
                <?php require base_path('app/Views/account/partials/listing-row.php'); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>


