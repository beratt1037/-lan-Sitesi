<?php

namespace App\Support;

use PDO;
use Throwable;

class PurchaseOrderRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTable();
        $this->ensureListingImageColumn();
        $this->ensureCreditApplicationColumn();
    }

    public function create(array $data): string
    {
        $orderNumber = 'BT-' . date('ymdHis') . random_int(100, 999);
        $stmt = $this->pdo->prepare("INSERT INTO purchase_orders (
            order_number, listing_id, buyer_id, seller_id, listing_title, listing_price,
            customer_name, customer_email, customer_phone, delivery_address, payment_method, credit_application_id, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $orderNumber,
            $data['listing_id'],
            $data['buyer_id'] ?? null,
            $data['seller_id'] ?? null,
            $data['listing_title'],
            $data['listing_price'],
            $data['customer_name'],
            $data['customer_email'],
            $data['customer_phone'],
            $data['delivery_address'],
            $data['payment_method'],
            $data['credit_application_id'] ?? null,
            $data['status'] ?? 'Admin onayı bekliyor',
        ]);

        return $orderNumber;
    }

    public function countForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM purchase_orders WHERE buyer_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function forUser(int $userId, ?int $limit = null): array
    {
        $sql = "SELECT po.*, l.image_url
            FROM purchase_orders po
            LEFT JOIN listings l ON l.id = po.listing_id
            WHERE po.buyer_id = ?
            ORDER BY po.created_at DESC, po.id DESC";

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, (int) $limit);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function all(?int $limit = 250): array
    {
        $sql = "SELECT po.*, l.image_url, buyer.email AS buyer_email, seller.email AS seller_email
            FROM purchase_orders po
            LEFT JOIN listings l ON l.id = po.listing_id
            LEFT JOIN users buyer ON buyer.id = po.buyer_id
            LEFT JOIN users seller ON seller.id = po.seller_id
            ORDER BY po.created_at DESC, po.id DESC";

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, (int) $limit);
        }

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatus(int $orderId, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE purchase_orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
    }

    public function find(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM purchase_orders WHERE id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function ensureTable(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS purchase_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_number VARCHAR(40) NOT NULL UNIQUE,
            listing_id INT NOT NULL,
            buyer_id INT NULL,
            seller_id INT NULL,
            listing_title VARCHAR(220) NOT NULL,
            listing_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            customer_name VARCHAR(160) NOT NULL,
            customer_email VARCHAR(160) NOT NULL,
            customer_phone VARCHAR(40) NOT NULL,
            delivery_address TEXT NULL,
            payment_method VARCHAR(80) NOT NULL,
            credit_application_id INT NULL,
            status VARCHAR(80) NOT NULL DEFAULT 'Admin onayı bekliyor',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_purchase_orders_buyer_id (buyer_id),
            INDEX idx_purchase_orders_listing_id (listing_id)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    private function ensureListingImageColumn(): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listings' AND COLUMN_NAME = 'image_url'");
            $stmt->execute();

            if ((int) $stmt->fetchColumn() === 0) {
                $this->pdo->exec('ALTER TABLE listings ADD COLUMN image_url TEXT NULL');
            }
        } catch (Throwable $e) {
            // Purchase listing can still continue; image is optional.
        }
    }

    private function ensureCreditApplicationColumn(): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_orders' AND COLUMN_NAME = 'credit_application_id'");
            $stmt->execute();

            if ((int) $stmt->fetchColumn() === 0) {
                $this->pdo->exec('ALTER TABLE purchase_orders ADD COLUMN credit_application_id INT NULL');
            }
        } catch (Throwable $e) {
            // Older installs can continue without the optional credit link.
        }
    }
}
