<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$money = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
$statusLabel = static function ($status) {
    $status = (int) $status;
    return $status === 1 ? 'Yayında' : ($status === 2 ? 'Reddedildi' : ($status === 3 ? 'Satıldı' : 'Onay Bekliyor'));
};
$imageSrc = static function ($image) {
    $image = trim((string) $image);
    if ($image === '') {
        return '/uploads/no-image.jpg';
    }
    return preg_match('~^https?://~i', $image) ? $image : '/uploads/' . $image;
};
?>

<section class="admin-page-head">
    <div>
        <h1>İlan Denetimi</h1>
        <p>Yeni ilanları yayına çıkmadan inceleyin, uygunsuz olanları reddedin veya toplu silin.</p>
    </div>
    <a href="/admin/ilanlar?filter=pending" class="admin-primary-link">Onay Bekleyenleri Göster</a>
</section>

<nav class="admin-filter-tabs">
    <?php foreach (['all' => 'Tümü', 'pending' => 'Onay Bekleyen', 'active' => 'Yayında', 'rejected' => 'Reddedildi', 'sold' => 'Satıldı'] as $key => $label): ?>
        <a href="/admin/ilanlar?filter=<?= $key ?>" class="<?= $filter === $key ? 'is-active' : '' ?>">
            <?= $label ?> <span><?= (int) ($counts[$key] ?? 0) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<section class="admin-card admin-bulk-toolbar">
    <form id="bulkListingForm" method="POST" action="/admin/ilanlar">
        <button type="submit" name="bulk_action" value="delete_selected" class="admin-danger-button" onclick="return confirm('Seçili ilanlar silinsin mi?')">
            Seçilen İlanları Sil
        </button>
        <button type="submit" name="bulk_action" value="delete_demo" class="admin-muted-button" onclick="return confirm('Demo kullanıcısına ait tüm ilanlar silinsin mi?')">
            Demo İlanları Sil
        </button>
        <button type="submit" name="bulk_action" value="refresh_demo" class="admin-primary-button" onclick="return confirm('Demo ilanlar silinip farklı fotoğraflarla yeniden oluşturulsun mu?')">
            Demo İlanları Yenile
        </button>
    </form>
    <p>“Demo İlanları Yenile” eski aynı fotoğraflı demo ilanları temizler ve her ilana farklı görsel URL’siyle yeniden 10’ar ilan üretir.</p>
</section>

<section class="admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table listing-table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAllListings" aria-label="Tüm ilanları seç"></th>
                    <th>İlan</th>
                    <th>Üye</th>
                    <th>Kategori / Konum</th>
                    <th>Fiyat</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listings as $listing): ?>
                    <?php
                    $image = $imageSrc($listing['image_url'] ?? '');
                    $owner = trim(($listing['first_name'] ?? '') . ' ' . ($listing['last_name'] ?? '')) ?: ($listing['email'] ?? 'Üye');
                    $location = trim(($listing['city_name'] ?? '') . ' / ' . ($listing['district_name'] ?? ''), ' /');
                    ?>
                    <tr>
                        <td>
                            <input type="checkbox" class="listing-check" name="listing_ids[]" value="<?= (int) $listing['id'] ?>" form="bulkListingForm" aria-label="İlan seç">
                        </td>
                        <td>
                            <div class="admin-listing-cell">
                                <img src="<?= $e($image) ?>" alt="İlan görseli" onerror="this.src='/uploads/no-image.jpg'">
                                <div>
                                    <a href="/ilan-detay?id=<?= (int) $listing['id'] ?>" target="_blank"><?= $e($listing['title'] ?? 'İlan') ?></a>
                                    <small>#<?= (int) $listing['id'] ?> · <?= !empty($listing['created_at']) ? date('d.m.Y H:i', strtotime($listing['created_at'])) : '-' ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <strong><?= $e($owner) ?></strong>
                            <small><?= $e($listing['email'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong><?= $e($listing['category_name'] ?? '-') ?></strong>
                            <small><?= $e($location ?: '-') ?></small>
                        </td>
                        <td><?= $money($listing['price'] ?? 0) ?></td>
                        <td><span class="status-pill status-<?= (int) ($listing['status'] ?? 0) ?>"><?= $statusLabel($listing['status'] ?? 0) ?></span></td>
                        <td>
                            <div class="moderation-actions">
                                <?php if ((int) ($listing['status'] ?? 0) !== 1): ?>
                                    <form method="POST" action="/admin/ilanlar">
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="approve-button">Onayla</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ((int) ($listing['status'] ?? 0) !== 2): ?>
                                    <form method="POST" action="/admin/ilanlar">
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="text" name="reason" placeholder="Red notu">
                                        <button type="submit" class="reject-button">Reddet</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($listings)): ?><tr><td colspan="7" class="admin-empty">Bu filtrede ilan bulunamadı.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
var selectAll = document.getElementById("selectAllListings");
if (selectAll) {
    selectAll.addEventListener("change", function () {
        document.querySelectorAll(".listing-check").forEach(function (item) {
            item.checked = selectAll.checked;
        });
    });
}
</script>
