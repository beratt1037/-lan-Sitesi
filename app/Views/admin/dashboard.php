<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$money = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
?>

<section class="admin-stat-grid">
    <article class="admin-stat-card">
        <i class="fa-solid fa-users"></i>
        <span>Toplam Üye</span>
        <strong><?= (int) $stats['users'] ?></strong>
    </article>
    <article class="admin-stat-card">
        <i class="fa-solid fa-tags"></i>
        <span>Toplam İlan</span>
        <strong><?= (int) $stats['listings'] ?></strong>
    </article>
    <article class="admin-stat-card warning">
        <i class="fa-solid fa-hourglass-half"></i>
        <span>Onay Bekleyen</span>
        <strong><?= (int) $stats['pending'] ?></strong>
    </article>
    <article class="admin-stat-card">
        <i class="fa-solid fa-bag-shopping"></i>
        <span>Satın Alma</span>
        <strong><?= (int) $stats['orders'] ?></strong>
    </article>
</section>

<section class="admin-card admin-seed-card">
    <div>
        <h2>Demo ilan havuzu</h2>
        <p>Her alt kategoride en az 10 adet, kategoriye uygun 4 fotoğraflı demo ilan oluşturur. Eski demo ilanları temizleyip farklı fotoğraflarla yeniden basar.</p>
    </div>
    <form method="POST" action="/admin/demo-ilan-olustur">
        <button type="submit" onclick="return confirm('Demo ilanlar silinip farklı fotoğraflarla yeniden oluşturulsun mu?')">Demo İlanları Yenile</button>
    </form>
</section>

<section class="admin-grid two">
    <div class="admin-card">
        <div class="admin-card-head">
            <h2>Son İlanlar</h2>
            <a href="/admin/ilanlar">Tümünü Gör</a>
        </div>
        <div class="admin-mini-list">
            <?php foreach ($recentListings as $listing): ?>
                <article>
                    <div>
                        <strong><?= $e($listing['title'] ?? 'İlan') ?></strong>
                        <span><?= $e(trim(($listing['first_name'] ?? '') . ' ' . ($listing['last_name'] ?? ''))) ?: $e($listing['email'] ?? 'Üye') ?></span>
                    </div>
                    <b class="status-pill status-<?= (int) ($listing['status'] ?? 0) ?>"><?= (int) ($listing['status'] ?? 0) === 1 ? 'Yayında' : ((int) ($listing['status'] ?? 0) === 2 ? 'Reddedildi' : 'Onay Bekliyor') ?></b>
                </article>
            <?php endforeach; ?>
            <?php if (empty($recentListings)): ?><p class="admin-empty">Henüz ilan yok.</p><?php endif; ?>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-head">
            <h2>Son Üyeler</h2>
            <a href="/admin/kullanicilar">Üyeleri Gör</a>
        </div>
        <div class="admin-mini-list">
            <?php foreach ($recentUsers as $user): ?>
                <article>
                    <div>
                        <strong><?= $e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?: 'İsimsiz Üye' ?></strong>
                        <span><?= $e($user['email'] ?? '') ?></span>
                    </div>
                    <b class="status-pill <?= !empty($user['is_verified']) ? 'status-ok' : 'status-wait' ?>"><?= !empty($user['is_verified']) ? 'Doğrulandı' : 'Doğrulanmadı' ?></b>
                </article>
            <?php endforeach; ?>
            <?php if (empty($recentUsers)): ?><p class="admin-empty">Henüz üye yok.</p><?php endif; ?>
        </div>
    </div>
</section>

<section class="admin-card">
    <div class="admin-card-head">
        <h2>Son Satın Alma İşlemleri</h2>
        <a href="/admin/satin-almalar">Satın Almaları Gör</a>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Ürün / İlan</th>
                    <th>Müşteri</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentOrders as $order): ?>
                    <tr>
                        <td><?= $e($order['order_number'] ?? '') ?></td>
                        <td><?= $e(trim(($order['product_name'] ?? '') . ' ' . ($order['product_storage'] ?? ''))) ?></td>
                        <td><?= $e($order['customer_email'] ?? '') ?></td>
                        <td><?= $money($order['product_price'] ?? 0) ?></td>
                        <td><span class="status-pill status-wait"><?= $e($order['status'] ?? 'Ön talep alındı') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recentOrders)): ?><tr><td colspan="5" class="admin-empty">Henüz satın alma kaydı yok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
