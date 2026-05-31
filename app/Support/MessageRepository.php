<?php

namespace App\Support;

use PDO;
use Throwable;

class MessageRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTables();
    }

    public function send(array $data): int
    {
        $conversationKey = $data['conversation_key'] ?? $this->conversationKey(
            (int) ($data['listing_id'] ?? 0),
            (int) ($data['sender_id'] ?? 0),
            (int) ($data['receiver_id'] ?? 0),
            (string) ($data['sender_email'] ?? '')
        );

        $messageType = $data['message_type'] ?? 'message';
        $offerStatus = $messageType === 'offer' ? ($data['offer_status'] ?? 'pending') : null;

        $stmt = $this->pdo->prepare("INSERT INTO messages
            (listing_id, sender_id, receiver_id, sender_name, sender_email, body, parent_id, conversation_key, message_type, offer_amount, offer_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['listing_id'] ?? null,
            $data['sender_id'] ?? null,
            $data['receiver_id'] ?? null,
            $data['sender_name'] ?? 'Kullanıcı',
            $data['sender_email'] ?? '',
            $data['body'] ?? '',
            $data['parent_id'] ?? null,
            $conversationKey,
            $messageType,
            $data['offer_amount'] ?? null,
            $offerStatus,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function inboxForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT m.*, l.title AS listing_title, l.price AS listing_price,
                seller.first_name AS seller_first_name, seller.last_name AS seller_last_name, seller.name AS seller_name,
                sender.first_name AS account_sender_first_name, sender.last_name AS account_sender_last_name, sender.name AS account_sender_name,
                receiver.first_name AS receiver_first_name, receiver.last_name AS receiver_last_name, receiver.name AS receiver_name
            FROM messages m
            LEFT JOIN listings l ON l.id = m.listing_id
            LEFT JOIN users seller ON seller.id = l.user_id
            LEFT JOIN users sender ON sender.id = m.sender_id
            LEFT JOIN users receiver ON receiver.id = m.receiver_id
            WHERE m.receiver_id = ? OR m.sender_id = ?
            ORDER BY m.created_at ASC, m.id ASC
            LIMIT 300");
        $stmt->execute([$userId, $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function offersForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT m.*, l.title AS listing_title, l.price AS listing_price,
                l.user_id AS seller_id, sender.first_name AS account_sender_first_name, sender.last_name AS account_sender_last_name,
                sender.name AS account_sender_name, receiver.first_name AS receiver_first_name, receiver.last_name AS receiver_last_name,
                receiver.name AS receiver_name
            FROM messages m
            LEFT JOIN listings l ON l.id = m.listing_id
            LEFT JOIN users sender ON sender.id = m.sender_id
            LEFT JOIN users receiver ON receiver.id = m.receiver_id
            WHERE (m.receiver_id = ? OR m.sender_id = ?) AND m.message_type = 'offer'
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT 100");
        $stmt->execute([$userId, $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? OR sender_id = ?');
        $stmt->execute([$userId, $userId]);

        return (int) $stmt->fetchColumn();
    }

    public function countUnreadForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }

    public function findForUser(int $messageId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT m.*, l.title AS listing_title
            FROM messages m
            LEFT JOIN listings l ON l.id = m.listing_id
            WHERE m.id = ? AND (m.receiver_id = ? OR m.sender_id = ?)
            LIMIT 1");
        $stmt->execute([$messageId, $userId, $userId]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);

        return $message ?: null;
    }

    public function updateOfferStatus(int $messageId, int $userId, string $status): bool
    {
        if (!in_array($status, ['accepted', 'rejected'], true)) {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE messages
            SET offer_status = ?
            WHERE id = ? AND receiver_id = ? AND message_type = 'offer' AND offer_status = 'pending'");
        $stmt->execute([$status, $messageId, $userId]);

        return $stmt->rowCount() > 0;
    }

    public function markReadForUser(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE messages SET is_read = 1 WHERE receiver_id = ?');
        $stmt->execute([$userId]);
    }

    private function conversationKey(int $listingId, int $senderId, int $receiverId, string $senderEmail): string
    {
        $participants = array_filter([$senderId, $receiverId], static function ($id) {
            return $id > 0;
        });
        sort($participants);
        $identity = $participants ? implode('-', $participants) : md5(strtolower(trim($senderEmail)));

        return 'listing-' . $listingId . '-users-' . $identity;
    }

    private function ensureTables(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NULL,
            sender_id INT NULL,
            receiver_id INT NULL,
            sender_name VARCHAR(160) NOT NULL,
            sender_email VARCHAR(160) NOT NULL,
            body TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            parent_id INT NULL,
            conversation_key VARCHAR(190) NULL,
            message_type VARCHAR(30) NOT NULL DEFAULT 'message',
            offer_amount DECIMAL(12,2) NULL,
            offer_status VARCHAR(30) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_messages_receiver_id (receiver_id),
            INDEX idx_messages_sender_id (sender_id),
            INDEX idx_messages_listing_id (listing_id),
            INDEX idx_messages_conversation_key (conversation_key),
            INDEX idx_messages_message_type (message_type)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $columns = [
            'parent_id' => 'INT NULL',
            'conversation_key' => 'VARCHAR(190) NULL',
            'message_type' => "VARCHAR(30) NOT NULL DEFAULT 'message'",
            'offer_amount' => 'DECIMAL(12,2) NULL',
            'offer_status' => 'VARCHAR(30) NULL',
            'is_read' => 'TINYINT(1) NOT NULL DEFAULT 0',
        ];

        foreach ($columns as $column => $definition) {
            $this->ensureColumn($column, $definition);
        }
    }

    private function ensureColumn(string $column, string $definition): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages' AND COLUMN_NAME = ?");
            $stmt->execute([$column]);

            if ((int) $stmt->fetchColumn() === 0) {
                $this->pdo->exec("ALTER TABLE messages ADD COLUMN `$column` $definition");
            }
        } catch (Throwable $e) {
            // The table exists and the core flow can continue without blocking the user.
        }
    }
}
