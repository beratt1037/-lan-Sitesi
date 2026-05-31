<?php

namespace App\Support;

use PDO;
use Throwable;

class CreditApplicationRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTable();
    }

    public function create(array $data): string
    {
        $applicationNumber = 'KR-' . date('ymdHis') . random_int(100, 999);
        $amount = max(0, (float) ($data['amount'] ?? 0) - (float) ($data['down_payment'] ?? 0));

        $stmt = $this->pdo->prepare("INSERT INTO credit_applications (
            application_number, user_id, loan_type, asset_amount, down_payment, requested_amount,
            maturity, monthly_income, phone, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $applicationNumber,
            $data['user_id'] ?? null,
            $data['loan_type'] ?? 'Taşıt Kredisi',
            $data['amount'] ?? 0,
            $data['down_payment'] ?? 0,
            $amount,
            $data['maturity'] ?? 36,
            $data['monthly_income'] ?? 0,
            $data['phone'] ?? '',
            $data['status'] ?? 'Admin onayı bekliyor',
        ]);

        return $applicationNumber;
    }

    public function forUser(int $userId, ?int $limit = null): array
    {
        $sql = "SELECT * FROM credit_applications WHERE user_id = ? ORDER BY created_at DESC, id DESC";
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, (int) $limit);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function approvedForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT *, (requested_amount - used_amount) AS remaining_amount
            FROM credit_applications
            WHERE user_id = ? AND status = 'Admin onayladı' AND requested_amount > used_amount
            ORDER BY created_at DESC, id DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function all(?int $limit = 250): array
    {
        $sql = "SELECT ca.*, u.first_name, u.last_name, u.email
            FROM credit_applications ca
            LEFT JOIN users u ON u.id = ca.user_id
            ORDER BY ca.created_at DESC, ca.id DESC";

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, (int) $limit);
        }

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM credit_applications WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function updateStatus(int $applicationId, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE credit_applications SET status = ?, reviewed_at = NOW() WHERE id = ?');
        $stmt->execute([$status, $applicationId]);
    }

    public function findApprovedForUser(int $applicationId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT *, (requested_amount - used_amount) AS remaining_amount
            FROM credit_applications
            WHERE id = ? AND user_id = ? AND status = 'Admin onayladı'
            LIMIT 1");
        $stmt->execute([$applicationId, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function markUsed(int $applicationId, float $amount): void
    {
        $stmt = $this->pdo->prepare('UPDATE credit_applications SET used_amount = LEAST(requested_amount, used_amount + ?) WHERE id = ?');
        $stmt->execute([max(0, $amount), $applicationId]);
    }

    private function ensureTable(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS credit_applications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            application_number VARCHAR(40) NOT NULL UNIQUE,
            user_id INT NULL,
            loan_type VARCHAR(80) NOT NULL,
            asset_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            down_payment DECIMAL(12,2) NOT NULL DEFAULT 0,
            requested_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            used_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            maturity INT NOT NULL DEFAULT 36,
            monthly_income DECIMAL(12,2) NOT NULL DEFAULT 0,
            phone VARCHAR(40) NULL,
            status VARCHAR(80) NOT NULL DEFAULT 'Admin onayı bekliyor',
            reviewed_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_credit_applications_user_id (user_id),
            INDEX idx_credit_applications_status (status)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $this->addColumnIfMissing('credit_applications', 'used_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
        $this->addColumnIfMissing('credit_applications', 'reviewed_at', 'DATETIME NULL');
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
            $stmt->execute([$table, $column]);
            if ((int) $stmt->fetchColumn() === 0) {
                $this->pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            }
        } catch (Throwable $ignored) {
        }
    }
}
