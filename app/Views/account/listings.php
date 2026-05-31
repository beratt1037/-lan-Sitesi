<div class="account-page-head">
    <h1>İlanlarım</h1>
    <p>Yayındaki, onay bekleyen ve reddedilen ilanlarınızı buradan takip edin.</p>
</div>

<div class="account-card">
    <div class="section-title">
        <h2>İlan Listesi</h2>
        <a href="add-listing">Yeni İlan Ver</a>
    </div>
    <?php if (empty($listings)): ?>
        <div class="empty-state">Henüz ilanınız yok.</div>
    <?php else: ?>
        <div class="account-list">
            <?php foreach ($listings as $listing): ?>
                <?php require base_path('app/Views/account/partials/listing-row.php'); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>


