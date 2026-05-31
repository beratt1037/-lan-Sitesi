<?php

namespace App\Support;

use PDO;

class YepyOrderRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTable();
    }

    public function create(array $data): string
    {
        $orderNumber = $data['order_number'] ?? $this->newOrderNumber();

        $stmt = $this->pdo->prepare("INSERT INTO yepy_orders (
            user_id, order_number, product_slug, product_name, product_storage,
            product_condition, product_price, product_image, customer_name,
            customer_email, customer_phone, delivery_address, payment_method, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $data['user_id'] ?? null,
            $orderNumber,
            $data['product_slug'] ?? '',
            $data['product_name'] ?? '',
            $data['product_storage'] ?? '',
            $data['product_condition'] ?? '',
            $data['product_price'] ?? 0,
            $data['product_image'] ?? '',
            $data['customer_name'] ?? '',
            $data['customer_email'] ?? '',
            $data['customer_phone'] ?? '',
            $data['delivery_address'] ?? '',
            $data['payment_method'] ?? 'card',
            $data['status'] ?? 'Ön talep alındı',
        ]);

        return $orderNumber;
    }

    public function countForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM yepy_orders WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function forUser(int $userId, ?int $limit = null): array
    {
        $sql = 'SELECT * FROM yepy_orders WHERE user_id = ? ORDER BY created_at DESC, id DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, (int) $limit);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function attachOrdersToUser(int $userId, array $orderNumbers): void
    {
        $orderNumbers = array_values(array_unique(array_filter(array_map('trim', $orderNumbers))));

        if (!$orderNumbers) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($orderNumbers), '?'));
        $params = array_merge([$userId], $orderNumbers);
        $stmt = $this->pdo->prepare("UPDATE yepy_orders SET user_id = ? WHERE user_id IS NULL AND order_number IN ($placeholders)");
        $stmt->execute($params);
    }

    public function updateStatus(int $orderId, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE yepy_orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
    }

    private function ensureTable(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS yepy_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            order_number VARCHAR(40) NOT NULL UNIQUE,
            product_slug VARCHAR(120) NOT NULL,
            product_name VARCHAR(160) NOT NULL,
            product_storage VARCHAR(80) NOT NULL,
            product_condition VARCHAR(80) NOT NULL,
            product_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            product_image TEXT NULL,
            customer_name VARCHAR(160) NULL,
            customer_email VARCHAR(160) NULL,
            customer_phone VARCHAR(40) NULL,
            delivery_address TEXT NULL,
            payment_method VARCHAR(60) NOT NULL DEFAULT 'card',
            status VARCHAR(80) NOT NULL DEFAULT 'Ön talep alındı',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_yepy_orders_user_id (user_id)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    private function newOrderNumber(): string
    {
        return 'YPY-' . date('ymdHis') . random_int(100, 999);
    }
}
