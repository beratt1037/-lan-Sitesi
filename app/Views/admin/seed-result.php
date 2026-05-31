<?php $result = $result ?? ['categories' => 0, 'touched' => 0, 'inserted' => 0]; ?>
<section class="admin-card admin-error-card">
    <i class="fa-solid fa-circle-check" style="color:#12844d"></i>
    <h1>Demo ilan havuzu hazırlandı</h1>
    <p>
        <?php if (isset($result['deleted'])): ?>
            <?= (int) $result['deleted'] ?> eski demo ilan silindi.
        <?php endif; ?>
        <?= (int) $result['categories'] ?> alt kategori kontrol edildi.
        <?= (int) $result['touched'] ?> kategoride eksik ilan tamamlandı.
        <?= (int) $result['inserted'] ?> yeni fotoğraflı ilan eklendi.
    </p>
    <a href="/admin/ilanlar?filter=active">İlanları Gör</a>
</section>
