<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<section class="admin-page-head">
    <div>
        <h1>İşlem Kayıtları</h1>
        <p>Admin panelde yapılan giriş, ilan onaylama ve reddetme hareketlerini izleyin.</p>
    </div>
</section>

<section class="admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Yönetici</th>
                    <th>İşlem</th>
                    <th>Hedef</th>
                    <th>IP</th>
                    <th>Tarih</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td>#<?= (int) $log['id'] ?></td>
                        <td><?= $e($log['actor_email'] ?? ('Admin #' . ($log['admin_id'] ?? '-'))) ?></td>
                        <td><strong><?= $e($log['action'] ?? '') ?></strong></td>
                        <td><?= $e(trim(($log['target_type'] ?? '') . ' #' . ($log['target_id'] ?? ''), ' #')) ?: '-' ?></td>
                        <td><?= $e($log['ip_address'] ?? '-') ?></td>
                        <td><?= !empty($log['created_at']) ? date('d.m.Y H:i:s', strtotime($log['created_at'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?><tr><td colspan="6" class="admin-empty">Henüz işlem kaydı yok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
