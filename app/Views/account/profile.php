<div class="account-page-head">
    <h1>Hesap Ayarlarım</h1>
    <p>İletişim ve profil bilgilerinizi güncel tutun. Satın aldıklarınız profilinizde de görünür.</p>
</div>

<div class="profile-layout">
    <div class="account-card">
        <?php if (!empty($message)): ?>
            <div class="account-alert <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="POST" class="account-form">
            <label>E-posta Adresi</label>
            <input type="email" value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" disabled>

            <label>Adınız</label>
            <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>

            <label>Soyadınız</label>
            <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>

            <label>Telefon Numaranız</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="05XX XXX XX XX">

            <button type="submit">Bilgilerimi Güncelle</button>
        </form>
    </div>

    <section class="account-card profile-purchases">
        <div class="section-title">
            <h2>Onaylı Kredilerim</h2>
            <a href="kredi-basvurularim">Tümünü Gör</a>
        </div>
        <?php if (empty($approvedCredits)): ?>
            <div class="empty-state">Onaylanmış kullanılabilir krediniz yok.</div>
        <?php else: ?>
            <div class="credit-application-list compact">
                <?php foreach ($approvedCredits as $credit): ?>
                    <?php $remaining = max(0, (float) ($credit['requested_amount'] ?? 0) - (float) ($credit['used_amount'] ?? 0)); ?>
                    <article class="credit-application-row">
                        <div>
                            <strong><?= htmlspecialchars($credit['loan_type'] ?? 'Kredi', ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($credit['application_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                        </div>
                        <div>
                            <span><?= number_format($remaining, 0, ',', '.') ?> TL</span>
                            <small>Kullanılabilir kredi</small>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="account-card profile-purchases">
        <div class="section-title">
            <h2>Satın Aldıklarım</h2>
            <a href="alim-islemlerim">Tümünü Gör</a>
        </div>
        <?php if (empty($recentPurchases)): ?>
            <div class="empty-state">Profilinizde gösterilecek satın alma işlemi yok.</div>
        <?php else: ?>
            <div class="purchase-list compact">
                <?php foreach ($recentPurchases as $order): ?>
                    <?php require base_path('app/Views/account/partials/purchase-row.php'); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
