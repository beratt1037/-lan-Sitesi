<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$money = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
$listingOrders = $listingOrders ?? [];
$creditApplications = $creditApplications ?? [];
$yepyOrders = $yepyOrders ?? [];
?>

<section class="admin-page-head">
    <div>
        <h1>Satın Alma İşlemleri</h1>
        <p>İlan satın alma taleplerini ve Yepy siparişlerini inceleyip onaylayın veya reddedin.</p>
    </div>
</section>

<section class="admin-card">
    <div class="admin-card-head">
        <h2>Kredi Başvuruları</h2>
        <span class="status-pill status-wait"><?= count($creditApplications) ?> kayıt</span>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Başvuru</th>
                    <th>Üye</th>
                    <th>Kredi Türü</th>
                    <th>Tutar</th>
                    <th>Vade / Gelir</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($creditApplications as $application): ?>
                    <?php $memberName = trim(($application['first_name'] ?? '') . ' ' . ($application['last_name'] ?? '')); ?>
                    <tr>
                        <td>
                            <strong><?= $e($application['application_number'] ?? '') ?></strong>
                            <small><?= !empty($application['created_at']) ? date('d.m.Y H:i', strtotime($application['created_at'])) : '-' ?></small>
                        </td>
                        <td>
                            <strong><?= $e($memberName ?: 'Üye') ?></strong>
                            <small><?= $e(($application['email'] ?? '') . ' · ' . ($application['phone'] ?? '')) ?></small>
                        </td>
                        <td><?= $e($application['loan_type'] ?? '') ?></td>
                        <td>
                            <strong><?= $money($application['requested_amount'] ?? 0) ?></strong>
                            <small>Peşinat: <?= $money($application['down_payment'] ?? 0) ?></small>
                        </td>
                        <td>
                            <strong><?= (int) ($application['maturity'] ?? 0) ?> Ay</strong>
                            <small>Gelir: <?= $money($application['monthly_income'] ?? 0) ?></small>
                        </td>
                        <td><span class="status-pill <?= ($application['status'] ?? '') === 'Admin onayladı' ? 'status-ok' : 'status-wait' ?>"><?= $e($application['status'] ?? 'Admin onayı bekliyor') ?></span></td>
                        <td>
                            <div class="moderation-actions">
                                <form method="POST">
                                    <input type="hidden" name="order_type" value="credit">
                                    <input type="hidden" name="order_id" value="<?= (int) $application['id'] ?>">
                                    <button type="submit" name="action" value="approve" class="approve-button">Onayla</button>
                                    <button type="submit" name="action" value="reject" class="reject-button">Reddet</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($creditApplications)): ?><tr><td colspan="7" class="admin-empty">Henüz kredi başvurusu yok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="admin-card">
    <div class="admin-card-head">
        <h2>İlan Satın Alma Talepleri</h2>
        <span class="status-pill status-wait"><?= count($listingOrders) ?> kayıt</span>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>İlan</th>
                    <th>Alıcı</th>
                    <th>Satıcı</th>
                    <th>Tutar</th>
                    <th>Ödeme</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listingOrders as $order): ?>
                    <tr>
                        <td><strong><?= $e($order['order_number'] ?? '') ?></strong></td>
                        <td>
                            <a href="/ilan-detay?id=<?= (int) ($order['listing_id'] ?? 0) ?>"><?= $e($order['listing_title'] ?? 'İlan') ?></a>
                            <small><?= !empty($order['created_at']) ? date('d.m.Y H:i', strtotime($order['created_at'])) : '-' ?></small>
                        </td>
                        <td>
                            <strong><?= $e($order['customer_name'] ?? '') ?></strong>
                            <small><?= $e(($order['customer_email'] ?? '') . ' · ' . ($order['customer_phone'] ?? '')) ?></small>
                        </td>
                        <td><?= $e($order['seller_email'] ?? '-') ?></td>
                        <td><?= $money($order['listing_price'] ?? 0) ?></td>
                        <td><?= $e($order['payment_method'] ?? '') ?></td>
                        <td><span class="status-pill status-wait"><?= $e($order['status'] ?? 'Admin onayı bekliyor') ?></span></td>
                        <td>
                            <div class="moderation-actions">
                                <form method="POST">
                                    <input type="hidden" name="order_type" value="listing">
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <button type="submit" name="action" value="approve" class="approve-button">Onayla</button>
                                    <button type="submit" name="action" value="reject" class="reject-button">Reddet</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($listingOrders)): ?><tr><td colspan="8" class="admin-empty">Henüz ilan satın alma talebi yok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="admin-card">
    <div class="admin-card-head">
        <h2>Yepy Siparişleri</h2>
        <span class="status-pill status-wait"><?= count($yepyOrders) ?> kayıt</span>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Ürün</th>
                    <th>Müşteri</th>
                    <th>Hesap</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                    <th>Tarih</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($yepyOrders as $order): ?>
                    <?php $accountName = trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')); ?>
                    <tr>
                        <td><strong><?= $e($order['order_number'] ?? '') ?></strong></td>
                        <td>
                            <strong><?= $e(trim(($order['product_name'] ?? '') . ' ' . ($order['product_storage'] ?? ''))) ?></strong>
                            <small><?= $e($order['product_condition'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong><?= $e($order['customer_name'] ?? '') ?></strong>
                            <small><?= $e(($order['customer_email'] ?? '') . ' · ' . ($order['customer_phone'] ?? '')) ?></small>
                        </td>
                        <td><?= $e($accountName ?: ($order['account_email'] ?? 'Misafir')) ?></td>
                        <td><?= $money($order['product_price'] ?? 0) ?></td>
                        <td><span class="status-pill status-wait"><?= $e($order['status'] ?? 'Ön talep alındı') ?></span></td>
                        <td><?= !empty($order['created_at']) ? date('d.m.Y H:i', strtotime($order['created_at'])) : '-' ?></td>
                        <td>
                            <div class="moderation-actions">
                                <form method="POST">
                                    <input type="hidden" name="order_type" value="yepy">
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <button type="submit" name="action" value="approve" class="approve-button">Onayla</button>
                                    <button type="submit" name="action" value="reject" class="reject-button">Reddet</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($yepyOrders)): ?><tr><td colspan="8" class="admin-empty">Henüz Yepy siparişi yok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
