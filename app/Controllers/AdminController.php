<?php

namespace App\Controllers;

use PDO;
use App\Support\CreditApplicationRepository;
use App\Support\DemoListingSeeder;
use App\Support\MessageRepository;
use App\Support\PurchaseOrderRepository;
use App\Support\YepyOrderRepository;
use Throwable;

class AdminController extends Controller
{
    public function login()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['admin_logged_in'])) {
            $this->redirect('/admin');
        }

        $error = '';
        $setupUser = [
            'email' => 'admin@berattoraman.com',
            'password' => 'Admin123!',
        ];

        try {
            $pdo = $this->pdo();
            $this->ensureSchema($pdo);
        } catch (Throwable $e) {
            $this->view('admin/login', [
                'error' => 'Veritabanı bağlantısı kurulamadı: ' . $e->getMessage(),
                'setupUser' => $setupUser,
            ]);
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $stmt = $pdo->prepare('SELECT * FROM admin_accounts WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_name'] = $admin['name'];
                $pdo->prepare('UPDATE admin_accounts SET last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
                $this->log($pdo, 'Admin panele giriş yaptı.', 'admin_account', (int) $admin['id']);
                $this->redirect('/admin');
            }

            $error = 'E-posta adresi veya şifre hatalı.';
        }

        $this->view('admin/login', [
            'error' => $error,
            'setupUser' => $setupUser,
        ]);
    }

    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['admin_logged_in'])) {
            try {
                $pdo = $this->pdo();
                $this->ensureSchema($pdo);
                $this->log($pdo, 'Admin panelden çıkış yaptı.', 'admin_account', (int) ($_SESSION['admin_id'] ?? 0));
            } catch (Throwable $e) {
                // Session still closes even if database logging fails.
            }
        }

        unset($_SESSION['admin_logged_in'], $_SESSION['admin_id'], $_SESSION['admin_email'], $_SESSION['admin_name']);
        $this->redirect('/admin/login');
    }

    public function dashboard()
    {
        $pdo = $this->adminPdo();
        if (!$pdo) {
            return;
        }

        new PurchaseOrderRepository($pdo);
        new CreditApplicationRepository($pdo);
        new MessageRepository($pdo);

        $stats = [
            'users' => $this->count($pdo, 'SELECT COUNT(*) FROM users'),
            'listings' => $this->count($pdo, 'SELECT COUNT(*) FROM listings'),
            'pending' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE status = 0'),
            'active' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE status = 1'),
            'rejected' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE status = 2'),
            'orders' => $this->count($pdo, 'SELECT COUNT(*) FROM yepy_orders') + $this->count($pdo, 'SELECT COUNT(*) FROM purchase_orders') + $this->count($pdo, 'SELECT COUNT(*) FROM credit_applications'),
        ];

        $recentListings = $this->rows($pdo, "SELECT l.id, l.title, l.price, l.status, l.created_at, l.image_url,
                u.first_name, u.last_name, u.email
            FROM listings l
            LEFT JOIN users u ON u.id = l.user_id
            ORDER BY l.id DESC
            LIMIT 6");

        $recentUsers = $this->rows($pdo, "SELECT id, first_name, last_name, email, phone, is_verified, created_at
            FROM users
            ORDER BY id DESC
            LIMIT 6");

        $recentOrders = array_merge(
            $this->rows($pdo, "SELECT id, order_number, product_name, product_storage, product_price, status, created_at, customer_email, 'yepy' AS order_type
                FROM yepy_orders
                ORDER BY id DESC
                LIMIT 6"),
            $this->rows($pdo, "SELECT id, order_number, listing_title AS product_name, '' AS product_storage, listing_price AS product_price, status, created_at, customer_email, 'listing' AS order_type
                FROM purchase_orders
                ORDER BY id DESC
                LIMIT 6")
        );
        usort($recentOrders, static function ($a, $b) {
            return strtotime($b['created_at'] ?? '') <=> strtotime($a['created_at'] ?? '');
        });
        $recentOrders = array_slice($recentOrders, 0, 6);

        $this->adminView('admin/dashboard', [
            'pageTitle' => 'Admin Panel',
            'activePage' => 'dashboard',
            'stats' => $stats,
            'recentListings' => $recentListings,
            'recentUsers' => $recentUsers,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function listings()
    {
        $pdo = $this->adminPdo();
        if (!$pdo) {
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $listingAction = $_POST['bulk_action'] ?? ($_POST['action'] ?? '');

            if (in_array($listingAction, ['delete_selected', 'delete_demo', 'refresh_demo'], true)) {
                $this->bulkListingAction($pdo, $listingAction);
                return;
            }

            $this->moderateListing($pdo);
            return;
        }

        $filter = $_GET['filter'] ?? 'all';
        $conditions = [];
        $params = [];

        if ($filter === 'pending') {
            $conditions[] = 'l.status = 0';
        } elseif ($filter === 'active') {
            $conditions[] = 'l.status = 1';
        } elseif ($filter === 'rejected') {
            $conditions[] = 'l.status = 2';
        } elseif ($filter === 'sold') {
            $conditions[] = 'l.status = 3';
        }

        $userId = (int) ($_GET['user_id'] ?? 0);
        if ($userId > 0) {
            $conditions[] = 'l.user_id = ?';
            $params[] = $userId;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $listings = $this->rows($pdo, "SELECT l.*, u.first_name, u.last_name, u.email,
                c.title AS category_name, city.title AS city_name, d.title AS district_name
            FROM listings l
            LEFT JOIN users u ON u.id = l.user_id
            LEFT JOIN categories c ON c.id = l.category_id
            LEFT JOIN cities city ON city.id = l.city_id
            LEFT JOIN districts d ON d.id = l.district_id
            $where
            ORDER BY l.id DESC
            LIMIT 200", $params);

        $this->adminView('admin/listings', [
            'pageTitle' => 'İlan Denetimi',
            'activePage' => 'listings',
            'filter' => $filter,
            'listings' => $listings,
            'counts' => [
                'all' => $this->count($pdo, 'SELECT COUNT(*) FROM listings'),
                'pending' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE status = 0'),
                'active' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE status = 1'),
                'rejected' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE status = 2'),
                'sold' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE status = 3'),
            ],
        ]);
    }

    public function users()
    {
        $pdo = $this->adminPdo();
        if (!$pdo) {
            return;
        }

        new PurchaseOrderRepository($pdo);
        new CreditApplicationRepository($pdo);

        $users = $this->rows($pdo, "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.is_verified, u.created_at,
                COUNT(DISTINCT l.id) AS listing_count,
                (COUNT(DISTINCT yo.id) + COUNT(DISTINCT po.id) + COUNT(DISTINCT ca.id)) AS order_count
            FROM users u
            LEFT JOIN listings l ON l.user_id = u.id
            LEFT JOIN yepy_orders yo ON yo.user_id = u.id
            LEFT JOIN purchase_orders po ON po.buyer_id = u.id
            LEFT JOIN credit_applications ca ON ca.user_id = u.id
            GROUP BY u.id, u.first_name, u.last_name, u.email, u.phone, u.is_verified, u.created_at
            ORDER BY u.id DESC
            LIMIT 250");

        $this->adminView('admin/users', [
            'pageTitle' => 'Üye Yönetimi',
            'activePage' => 'users',
            'users' => $users,
        ]);
    }

    public function orders()
    {
        $pdo = $this->adminPdo();
        if (!$pdo) {
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->moderateOrder($pdo);
            return;
        }

        $listingOrders = (new PurchaseOrderRepository($pdo))->all(250);
        $creditApplications = (new CreditApplicationRepository($pdo))->all(250);
        $yepyOrders = $this->rows($pdo, "SELECT yo.*, u.first_name, u.last_name, u.email AS account_email
            FROM yepy_orders yo
            LEFT JOIN users u ON u.id = yo.user_id
            ORDER BY yo.id DESC
            LIMIT 250");

        $this->adminView('admin/orders', [
            'pageTitle' => 'Satın Alma İşlemleri',
            'activePage' => 'orders',
            'listingOrders' => $listingOrders,
            'creditApplications' => $creditApplications,
            'yepyOrders' => $yepyOrders,
        ]);
    }

    public function logs()
    {
        $pdo = $this->adminPdo();
        if (!$pdo) {
            return;
        }

        $logs = $this->rows($pdo, "SELECT *
            FROM admin_logs
            ORDER BY id DESC
            LIMIT 200");

        $this->adminView('admin/logs', [
            'pageTitle' => 'İşlem Kayıtları',
            'activePage' => 'logs',
            'logs' => $logs,
        ]);
    }

    public function seedDemoListings()
    {
        $pdo = $this->adminPdo();
        if (!$pdo) {
            return;
        }

        $seeder = new DemoListingSeeder($pdo);
        $deleted = $seeder->purgeDemoListings();
        $result = $seeder->seed(10);
        $result['deleted'] = $deleted;
        $this->log($pdo, 'Demo ilan havuzu oluşturuldu. Eklenen ilan: ' . $result['inserted'], 'demo_seed', null);
        $this->adminView('admin/seed-result', [
            'pageTitle' => 'Demo İlan Oluşturma',
            'activePage' => 'listings',
            'result' => $result,
        ]);
    }

    private function bulkListingAction(PDO $pdo, string $action): void
    {
        if ($action === 'delete_selected') {
            $ids = array_map('intval', (array) ($_POST['listing_ids'] ?? []));
            $deleted = $this->deleteListings($pdo, $ids);
            $this->log($pdo, "Toplu ilan silme yapıldı. Silinen ilan: $deleted", 'listing_bulk_delete', null);
            $this->redirect('/admin/ilanlar');
        }

        $seeder = new DemoListingSeeder($pdo);
        $deleted = $seeder->purgeDemoListings();
        $this->log($pdo, "Demo ilanlar silindi. Silinen ilan: $deleted", 'demo_seed', null);

        if ($action === 'refresh_demo') {
            $result = $seeder->seed(10);
            $result['deleted'] = $deleted;
            $this->log($pdo, 'Demo ilan havuzu yenilendi. Silinen ilan: ' . $deleted . ', eklenen ilan: ' . $result['inserted'], 'demo_seed', null);
            $this->adminView('admin/seed-result', [
                'pageTitle' => 'Demo İlan Yenileme',
                'activePage' => 'listings',
                'result' => $result,
            ]);
            return;
        }

        $this->redirect('/admin/ilanlar');
    }

    private function deleteListings(PDO $pdo, array $ids): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (!$ids) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        foreach (['listing_images', 'favorites', 'purchase_orders', 'listing_details'] as $table) {
            try {
                $pdo->prepare("DELETE FROM `$table` WHERE listing_id IN ($placeholders)")->execute($ids);
            } catch (Throwable $e) {
                // Optional legacy tables may not exist.
            }
        }

        $stmt = $pdo->prepare("DELETE FROM listings WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        return $stmt->rowCount();
    }

    private function moderateListing(PDO $pdo): void
    {
        $listingId = (int) ($_POST['listing_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        if ($listingId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
            $this->redirect('/admin/ilanlar');
        }

        $status = $action === 'approve' ? 1 : 2;
        $statusText = $action === 'approve' ? 'onaylandı' : 'reddedildi';

        $stmt = $pdo->prepare('UPDATE listings SET status = ? WHERE id = ?');
        $stmt->execute([$status, $listingId]);

        $message = "İlan $statusText. İlan ID: $listingId";
        if ($reason !== '') {
            $message .= " | Not: $reason";
        }

        $this->log($pdo, $message, 'listing', $listingId);
        $this->redirect('/admin/ilanlar?filter=' . ($status === 1 ? 'active' : 'rejected'));
    }

    private function moderateOrder(PDO $pdo): void
    {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $orderType = $_POST['order_type'] ?? '';
        $action = $_POST['action'] ?? '';

        if ($orderId <= 0 || !in_array($orderType, ['listing', 'yepy', 'credit'], true) || !in_array($action, ['approve', 'reject'], true)) {
            $this->redirect('/admin/satin-almalar');
        }

        $status = $action === 'approve' ? 'Admin onayladı' : 'Admin reddetti';

        if ($orderType === 'listing') {
            $orders = new PurchaseOrderRepository($pdo);
            $order = $orders->find($orderId);
            $orders->updateStatus($orderId, $status);

            if ($action === 'approve' && $order) {
                $pdo->prepare('UPDATE listings SET status = 3 WHERE id = ? AND status = 1')->execute([(int) ($order['listing_id'] ?? 0)]);

                if ((int) ($order['credit_application_id'] ?? 0) > 0) {
                    (new CreditApplicationRepository($pdo))->markUsed((int) $order['credit_application_id'], (float) ($order['listing_price'] ?? 0));
                }
            }
        } elseif ($orderType === 'credit') {
            (new CreditApplicationRepository($pdo))->updateStatus($orderId, $status);
        } else {
            (new YepyOrderRepository($pdo))->updateStatus($orderId, $status);
        }

        $this->log($pdo, 'Satın alma işlemi ' . ($action === 'approve' ? 'onaylandı' : 'reddedildi') . ". Tür: $orderType, ID: $orderId", 'order', $orderId);
        $this->redirect('/admin/satin-almalar');
    }

    private function adminPdo(): ?PDO
    {
        $this->requireAdmin();

        try {
            $pdo = $this->pdo();
            $this->ensureSchema($pdo);
            return $pdo;
        } catch (Throwable $e) {
            $this->adminView('admin/error', [
                'pageTitle' => 'Veritabanı Hatası',
                'activePage' => '',
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function requireAdmin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['admin_logged_in'])) {
            $this->redirect('/admin/login');
        }
    }

    private function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login_at DATETIME NULL
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_accounts')->fetchColumn();
        if ($adminCount === 0) {
            $stmt = $pdo->prepare('INSERT INTO admin_accounts (name, email, password) VALUES (?, ?, ?)');
            $stmt->execute(['Site Yöneticisi', 'admin@berattoraman.com', password_hash('Admin123!', PASSWORD_DEFAULT)]);
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT NULL,
            actor_email VARCHAR(160) NULL,
            action TEXT NOT NULL,
            target_type VARCHAR(80) NULL,
            target_id INT NULL,
            ip_address VARCHAR(64) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admin_logs_admin_id (admin_id),
            INDEX idx_admin_logs_created_at (created_at)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $this->addColumnIfMissing($pdo, 'admin_logs', 'actor_email', 'VARCHAR(160) NULL');
        $this->addColumnIfMissing($pdo, 'admin_logs', 'target_type', 'VARCHAR(80) NULL');
        $this->addColumnIfMissing($pdo, 'admin_logs', 'target_id', 'INT NULL');
        $this->addColumnIfMissing($pdo, 'admin_logs', 'ip_address', 'VARCHAR(64) NULL');

        $pdo->exec("CREATE TABLE IF NOT EXISTS yepy_orders (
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

        new PurchaseOrderRepository($pdo);
        new CreditApplicationRepository($pdo);
        new MessageRepository($pdo);
    }

    private function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void
    {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
            $stmt->execute([$table, $column]);
            if ((int) $stmt->fetchColumn() === 0) {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            }
        } catch (Throwable $e) {
            // Older or restricted MySQL setups may block INFORMATION_SCHEMA; panel can continue without optional columns.
        }
    }

    private function log(PDO $pdo, string $action, ?string $targetType = null, ?int $targetId = null): void
    {
        try {
            $stmt = $pdo->prepare('INSERT INTO admin_logs (admin_id, actor_email, action, target_type, target_id, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $_SESSION['admin_id'] ?? null,
                $_SESSION['admin_email'] ?? null,
                $action,
                $targetType,
                $targetId,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            // Logging must never block moderation.
        }
    }

    private function adminView(string $view, array $data): void
    {
        $data['contentView'] = $view;
        $data['pendingCount'] = isset($data['stats']['pending'])
            ? (int) $data['stats']['pending']
            : $this->safePendingCount();

        $this->view('layouts/admin', $data);
    }

    private function safePendingCount(): int
    {
        try {
            return $this->count($this->pdo(), 'SELECT COUNT(*) FROM listings WHERE status = 0');
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function count(PDO $pdo, string $sql, array $params = []): int
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function rows(PDO $pdo, string $sql, array $params = []): array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
