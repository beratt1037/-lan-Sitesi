<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$formatMoney = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . ' TL';
};
$statusLabels = [
    'pending' => 'Yanıt bekliyor',
    'accepted' => 'Kabul edildi',
    'rejected' => 'Reddedildi',
];
$statusClasses = [
    'pending' => 'pending',
    'accepted' => 'accepted',
    'rejected' => 'rejected',
];

$threads = [];
foreach ($messages as $message) {
    $key = $message['conversation_key'] ?: ('message-' . (int) $message['id']);
    if (!isset($threads[$key])) {
        $threads[$key] = [
            'listing_title' => $message['listing_title'] ?? 'İlan',
            'listing_id' => (int) ($message['listing_id'] ?? 0),
            'listing_price' => $message['listing_price'] ?? null,
            'messages' => [],
            'last_at' => $message['created_at'] ?? '',
        ];
    }
    $threads[$key]['messages'][] = $message;
    $threads[$key]['last_at'] = $message['created_at'] ?? $threads[$key]['last_at'];
}

uasort($threads, static function ($a, $b) {
    return strtotime($b['last_at'] ?? '') <=> strtotime($a['last_at'] ?? '');
});

$senderName = static function (array $message) {
    $accountName = trim(($message['account_sender_first_name'] ?? '') . ' ' . ($message['account_sender_last_name'] ?? ''));
    if ($accountName !== '') {
        return $accountName;
    }
    if (!empty($message['account_sender_name'])) {
        return $message['account_sender_name'];
    }
    return $message['sender_name'] ?? 'Kullanıcı';
};
?>

<div class="account-page-head">
    <h1>Mesajlar</h1>
    <p>Alıcı ve satıcı görüşmelerinizi, fiyat tekliflerini ve yanıtları buradan takip edin.</p>
</div>

<?php if (!empty($feedback)): ?>
    <div class="account-alert <?= $e($feedbackType ?: 'success') ?>"><?= $e($feedback) ?></div>
<?php endif; ?>

<section class="account-card">
    <div class="section-title">
        <h2>Görüşmeler</h2>
        <a href="alisveris-teklifleri">Teklifleri Gör</a>
    </div>

    <?php if (empty($threads)): ?>
        <div class="account-empty-card">
            <i class="fa-regular fa-message"></i>
            <h2>Henüz mesaj yok</h2>
            <p>Bir alıcı satıcıya mesaj gönderdiğinde veya siz ilan sahibiyle görüştüğünüzde burada listelenecek.</p>
            <a href="/">İlanlara Bak</a>
        </div>
    <?php else: ?>
        <div class="thread-list">
            <?php foreach ($threads as $thread): ?>
                <?php
                $lastMessage = end($thread['messages']);
                reset($thread['messages']);
                $replyTarget = $lastMessage;
                ?>
                <article class="thread-card">
                    <div class="thread-head">
                        <div>
                            <a href="ilan-detay?id=<?= (int) $thread['listing_id'] ?>" class="message-listing"><?= $e($thread['listing_title']) ?></a>
                            <?php if ($thread['listing_price'] !== null): ?>
                                <small>İlan fiyatı: <?= $formatMoney($thread['listing_price']) ?></small>
                            <?php endif; ?>
                        </div>
                        <span><?= !empty($thread['last_at']) ? date('d.m.Y H:i', strtotime($thread['last_at'])) : '' ?></span>
                    </div>

                    <div class="thread-messages">
                        <?php foreach ($thread['messages'] as $message): ?>
                            <?php
                            $sentByMe = (int) ($message['sender_id'] ?? 0) === $currentUserId;
                            $isOffer = ($message['message_type'] ?? 'message') === 'offer';
                            $offerStatus = $message['offer_status'] ?? 'pending';
                            ?>
                            <div class="message-bubble <?= $sentByMe ? 'sent' : 'received' ?> <?= !$sentByMe && empty($message['is_read']) ? 'is-unread' : '' ?>">
                                <div class="bubble-meta">
                                    <strong><?= $sentByMe ? 'Siz' : $e($senderName($message)) ?></strong>
                                    <span><?= !empty($message['created_at']) ? date('d.m.Y H:i', strtotime($message['created_at'])) : '' ?></span>
                                </div>

                                <?php if ($isOffer): ?>
                                    <div class="offer-inline">
                                        <i class="fa-solid fa-handshake"></i>
                                        <div>
                                            <strong><?= $formatMoney($message['offer_amount'] ?? 0) ?></strong>
                                            <span class="offer-status <?= $e($statusClasses[$offerStatus] ?? 'pending') ?>"><?= $e($statusLabels[$offerStatus] ?? $offerStatus) ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <p><?= nl2br($e($message['body'] ?? '')) ?></p>

                                <?php if ($isOffer && !$sentByMe && $offerStatus === 'pending'): ?>
                                    <form method="POST" class="offer-action-form">
                                        <input type="hidden" name="action" value="offer_status">
                                        <input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
                                        <button type="submit" name="status" value="accepted">Teklifi Kabul Et</button>
                                        <button type="submit" name="status" value="rejected">Reddet</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php
                    $replyReceiver = ((int) ($replyTarget['sender_id'] ?? 0) === $currentUserId)
                        ? (int) ($replyTarget['receiver_id'] ?? 0)
                        : (int) ($replyTarget['sender_id'] ?? 0);
                    ?>
                    <?php if ($replyReceiver > 0): ?>
                        <form method="POST" class="message-reply-form thread-reply">
                            <input type="hidden" name="message_id" value="<?= (int) $replyTarget['id'] ?>">
                            <textarea name="reply_body" rows="2" placeholder="Mesajınızı yazın, fiyatta anlaşmak için görüşmeye devam edin" required></textarea>
                            <button type="submit">Gönder</button>
                        </form>
                    <?php else: ?>
                        <small class="message-note">Bu kullanıcı misafir olarak mesaj gönderdi. Yanıt için e-posta: <?= $e($replyTarget['sender_email'] ?? '') ?></small>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
