<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$money = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
$applications = $applications ?? [];
?>

<div class="account-page-head">
    <h1>Kredi Başvurularım</h1>
    <p>Kredi başvurularınızı ve admin onay durumlarını buradan takip edin. Onaylanan kredi profilinizde görünür.</p>
</div>

<div class="account-card">
    <div class="section-title">
        <h2>Başvuru Listesi</h2>
        <a href="kredi-teklifleri">Yeni Başvuru Yap</a>
    </div>

    <?php if (empty($applications)): ?>
        <div class="account-empty-card">
            <i class="fa-solid fa-percent"></i>
            <h2>Henüz kredi başvurunuz yok</h2>
            <p>Kredi başvurusu yaptığınızda durumunu buradan takip edebilirsiniz.</p>
            <a href="kredi-teklifleri">Kredi Başvurusu Yap</a>
        </div>
    <?php else: ?>
        <div class="credit-application-list">
            <?php foreach ($applications as $application): ?>
                <?php $remaining = max(0, (float) ($application['requested_amount'] ?? 0) - (float) ($application['used_amount'] ?? 0)); ?>
                <article class="credit-application-row">
                    <div>
                        <strong><?= $e($application['loan_type'] ?? 'Kredi Başvurusu') ?></strong>
                        <small><?= $e($application['application_number'] ?? '') ?> · <?= !empty($application['created_at']) ? date('d.m.Y H:i', strtotime($application['created_at'])) : '-' ?></small>
                    </div>
                    <div>
                        <span><?= $money($application['requested_amount'] ?? 0) ?></span>
                        <small>Kalan: <?= $money($remaining) ?></small>
                    </div>
                    <b class="status-pill <?= ($application['status'] ?? '') === 'Admin onayladı' ? 'status-ok' : 'status-wait' ?>">
                        <?= $e($application['status'] ?? 'Admin onayı bekliyor') ?>
                    </b>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
