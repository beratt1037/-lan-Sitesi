<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<section class="admin-page-head">
    <div>
        <h1>Üye Yönetimi</h1>
        <p>Üyeleri, ilan sayılarını, Yepy satın almalarını ve doğrulama durumlarını takip edin.</p>
    </div>
</section>

<section class="admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Üye</th>
                    <th>İletişim</th>
                    <th>Doğrulama</th>
                    <th>İlan</th>
                    <th>Yepy Satın Alma</th>
                    <th>Kayıt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'İsimsiz Üye'; ?>
                    <tr>
                        <td>
                            <strong>#<?= (int) $user['id'] ?> · <?= $e($name) ?></strong>
                        </td>
                        <td>
                            <strong><?= $e($user['email'] ?? '') ?></strong>
                            <small><?= $e($user['phone'] ?? '') ?></small>
                        </td>
                        <td><span class="status-pill <?= !empty($user['is_verified']) ? 'status-ok' : 'status-wait' ?>"><?= !empty($user['is_verified']) ? 'Doğrulandı' : 'Doğrulanmadı' ?></span></td>
                        <td><a href="/admin/ilanlar?user_id=<?= (int) $user['id'] ?>"><?= (int) ($user['listing_count'] ?? 0) ?> ilan</a></td>
                        <td><a href="/admin/satin-almalar"><?= (int) ($user['order_count'] ?? 0) ?> işlem</a></td>
                        <td><?= !empty($user['created_at']) ? date('d.m.Y H:i', strtotime($user['created_at'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?><tr><td colspan="6" class="admin-empty">Henüz üye yok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
