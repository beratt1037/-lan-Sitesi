<div class="account-page-head">
    <h1>Favoriler</h1>
    <p>Kaydettiğiniz ilanları tek ekranda görüntüleyin.</p>
</div>

<div class="account-card">
    <div class="section-title">
        <h2>Favori İlanlarım</h2>
        <a href="/">İlanlara Göz At</a>
    </div>
    <?php if (empty($favorites)): ?>
        <div class="empty-state">Henüz favorilere eklediğiniz bir ilan yok.</div>
    <?php else: ?>
        <div class="account-list">
            <?php foreach ($favorites as $listing): ?>
                <?php require base_path('app/Views/account/partials/listing-row.php'); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>


