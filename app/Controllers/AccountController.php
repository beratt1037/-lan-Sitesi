<?php

namespace App\Controllers;

use App\Support\MessageRepository;
use App\Support\CreditApplicationRepository;
use App\Support\PurchaseOrderRepository;
use App\Support\YepyOrderRepository;
use PDO;
use PDOException;
use Throwable;

class AccountController extends Controller
{
    public function dashboard(): void
    {
        $this->requireUser();
        $pdo = $this->pdo();
        $userId = (int) $_SESSION['user_id'];
        $yepyOrders = $this->yepyOrders($pdo);
        $purchaseOrders = new PurchaseOrderRepository($pdo);
        $creditApplications = new CreditApplicationRepository($pdo);
        $messages = new MessageRepository($pdo);

        $summary = [
            'listings' => $this->count($pdo, 'SELECT COUNT(*) FROM listings WHERE user_id = ?', [$userId]),
            'active' => $this->count($pdo, "SELECT COUNT(*) FROM listings WHERE user_id = ? AND CAST(status AS CHAR) IN ('1','aktif')", [$userId]),
            'pending' => $this->count($pdo, "SELECT COUNT(*) FROM listings WHERE user_id = ? AND CAST(status AS CHAR) IN ('0','pasif')", [$userId]),
            'favorites' => $this->count($pdo, 'SELECT COUNT(*) FROM favorites WHERE user_id = ?', [$userId]),
            'purchases' => $yepyOrders->countForUser($userId) + $purchaseOrders->countForUser($userId),
            'credits' => $creditApplications->countForUser($userId),
            'messages' => $messages->countForUser($userId),
        ];

        $recentListings = $this->rows($pdo, 'SELECT id, title, price, status, image_url, created_at FROM listings WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$userId]);
        $recentPurchases = $this->combinedPurchases($pdo, $userId, 4);

        $this->accountView('account/dashboard', [
            'pageTitle' => 'Bana Özel Özet',
            'activePage' => 'dashboard',
            'summary' => $summary,
            'recentListings' => $recentListings,
            'recentPurchases' => $recentPurchases,
        ]);
    }

    public function listings(): void
    {
        $this->requireUser();
        $pdo = $this->pdo();
        $listings = $this->rows($pdo, 'SELECT l.*, city.title as city_name, d.title as district_name FROM listings l LEFT JOIN cities city ON l.city_id = city.id LEFT JOIN districts d ON l.district_id = d.id WHERE l.user_id = ? ORDER BY l.id DESC', [$_SESSION['user_id']]);

        $this->accountView('account/listings', [
            'pageTitle' => 'İlanlarım',
            'activePage' => 'listings',
            'listings' => $listings,
        ]);
    }

    public function favorites(): void
    {
        $this->requireUser();
        $pdo = $this->pdo();
        $favorites = $this->rows($pdo, 'SELECT l.*, f.created_at as favorited_at, city.title as city_name, d.title as district_name FROM favorites f JOIN listings l ON f.listing_id = l.id LEFT JOIN cities city ON l.city_id = city.id LEFT JOIN districts d ON l.district_id = d.id WHERE f.user_id = ? ORDER BY f.created_at DESC', [$_SESSION['user_id']]);

        $this->accountView('account/favorites', [
            'pageTitle' => 'Favoriler',
            'activePage' => 'favorites',
            'favorites' => $favorites,
        ]);
    }

    public function cart(): void
    {
        $this->infoPage('Sepetim', 'cart', 'fa-cart-shopping', 'Sepetinizde şu anda işlem bekleyen bir hizmet bulunmuyor.', 'Ücretsiz İlan Ver', 'add-listing');
    }

    public function vehicle(): void
    {
        $this->infoPage('S-ARACIM', 'vehicle', 'fa-car', 'Araç takip, ekspertiz ve favori araç notlarınızı bu bölümde toplayacağız.', 'Araç İlanlarına Bak', 'index.php?cat=2');
    }

    public function purchases(): void
    {
        $this->requireUser();
        $pdo = $this->pdo();

        $this->accountView('account/purchases', [
            'pageTitle' => 'Alım İşlemlerim',
            'activePage' => 'purchases',
            'purchases' => $this->combinedPurchases($pdo, (int) $_SESSION['user_id']),
        ]);
    }

    public function creditApplications(): void
    {
        $this->requireUser();
        $repo = new CreditApplicationRepository($this->pdo());

        $this->accountView('account/credit-applications', [
            'pageTitle' => 'Kredi Başvurularım',
            'activePage' => 'credits',
            'applications' => $repo->forUser((int) $_SESSION['user_id']),
        ]);
    }

    public function sales(): void
    {
        $this->requireUser();
        $pdo = $this->pdo();
        $listings = $this->rows($pdo, 'SELECT id, title, price, status, image_url, created_at FROM listings WHERE user_id = ? ORDER BY id DESC LIMIT 6', [$_SESSION['user_id']]);

        $this->accountView('account/sales', [
            'pageTitle' => 'Satış İşlemlerim',
            'activePage' => 'sales',
            'listings' => $listings,
        ]);
    }

    public function profile(): void
    {
        $this->requireUser();
        $pdo = $this->pdo();
        $message = '';
        $messageType = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            try {
                $stmt = $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?');
                $stmt->execute([$firstName, $lastName, $phone, $_SESSION['user_id']]);
                $this->updateLegacyName($pdo, trim($firstName . ' ' . $lastName), (int) $_SESSION['user_id']);
                $_SESSION['user_name'] = $firstName;
                $_SESSION['user_surname'] = $lastName;
                $message = 'Profil bilgileriniz başarıyla güncellendi.';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'Güncelleme sırasında bir hata oluştu.';
                $messageType = 'error';
            }
        }

        $user = $this->currentUser($pdo);

        $this->accountView('account/profile', [
            'pageTitle' => 'Hesap Ayarlarım',
            'activePage' => 'profile',
            'user' => $user,
            'message' => $message,
            'messageType' => $messageType,
            'recentPurchases' => $this->combinedPurchases($pdo, (int) $_SESSION['user_id'], 5),
            'approvedCredits' => (new CreditApplicationRepository($pdo))->approvedForUser((int) $_SESSION['user_id']),
        ]);
    }

    public function messageCenter(): void
    {
        $this->requireUser();
        $pdo = $this->pdo();
        $userId = (int) $_SESSION['user_id'];
        $repo = new MessageRepository($pdo);
        $user = $this->currentUser($pdo);
        $feedback = '';
        $feedbackType = '';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = $_POST['action'] ?? 'reply';

            if ($action === 'offer_status') {
                $messageId = (int) ($_POST['message_id'] ?? 0);
                $status = $_POST['status'] ?? '';

                if ($repo->updateOfferStatus($messageId, $userId, $status)) {
                    $feedback = $status === 'accepted' ? 'Teklif kabul edildi. Görüşmeye devam edebilirsiniz.' : 'Teklif reddedildi.';
                    $feedbackType = 'success';
                } else {
                    $feedback = 'Teklif durumu güncellenemedi.';
                    $feedbackType = 'error';
                }
            } else {
                $messageId = (int) ($_POST['message_id'] ?? 0);
                $body = trim($_POST['reply_body'] ?? '');
                $original = $repo->findForUser($messageId, $userId);

                if (!$original || $body === '') {
                    $feedback = 'Yanıt gönderilemedi. Mesajı ve yanıt metnini kontrol edin.';
                    $feedbackType = 'error';
                } else {
                    $receiverId = ((int) ($original['sender_id'] ?? 0) === $userId)
                        ? (int) ($original['receiver_id'] ?? 0)
                        : (int) ($original['sender_id'] ?? 0);

                    if ($receiverId <= 0) {
                        $feedback = 'Karşı taraf misafir kullanıcı olduğu için sistem içinden yanıt verilemiyor.';
                        $feedbackType = 'error';
                    } else {
                        $repo->send([
                            'listing_id' => $original['listing_id'] ?? null,
                            'sender_id' => $userId,
                            'receiver_id' => $receiverId,
                            'sender_name' => $this->displayName($user),
                            'sender_email' => $user['email'] ?? '',
                            'body' => $body,
                            'parent_id' => $original['id'] ?? null,
                            'conversation_key' => $original['conversation_key'] ?? null,
                            'message_type' => 'message',
                        ]);
                        $feedback = 'Yanıtınız gönderildi.';
                        $feedbackType = 'success';
                    }
                }
            }
        }

        $messages = $repo->inboxForUser($userId);
        $repo->markReadForUser($userId);

        $this->accountView('account/messages', [
            'pageTitle' => 'Mesajlar',
            'activePage' => 'messages',
            'messages' => $messages,
            'feedback' => $feedback,
            'feedbackType' => $feedbackType,
        ]);
    }

    public function questionCenter(): void
    {
        $this->infoPage('Soru - Cevap', 'questions', 'fa-comments', 'Alıcı ve satıcı sorularını tek ekrandan takip edeceğiniz alan.', 'İlanlara Göz At', 'index.php');
    }

    public function securePayment(): void
    {
        $this->infoPage('S-Param Güvende', 'secure-payment', 'fa-shield-halved', 'Ödeme ve teslimat süreçlerini daha kontrollü yönetmek için güvenli işlem alanı.', 'Güvenli e-Ticaret', 'guvenli-e-ticaret');
    }

    public function secureCommerce(): void
    {
        $this->infoPage('Güvenli e-Ticaret', 'secure-commerce', 'fa-bag-shopping', 'Alışveriş sürecinde ödeme, teslimat ve iade adımlarını takip edebileceğiniz alan.', 'Güvenli Alışveriş İpuçları', 'guvenli-alisveris-ipuclari');
    }

    public function shoppingOffers(): void
    {
        $this->requireUser();
        $repo = new MessageRepository($this->pdo());

        $this->accountView('account/offers', [
            'pageTitle' => 'Alışveriş Teklifleri',
            'activePage' => 'offers',
            'offers' => $repo->offersForUser((int) $_SESSION['user_id']),
        ]);
    }

    public function yepy(): void
    {
        $this->requireUser();
        $orders = $this->yepyOrders($this->pdo());

        $this->accountView('account/purchases', [
            'pageTitle' => 'Yepy İşlemlerim',
            'activePage' => 'yepy',
            'purchases' => $orders->forUser((int) $_SESSION['user_id']),
        ]);
    }

    public function notifications(): void
    {
        $this->infoPage('Bildirimler', 'notifications', 'fa-bell', 'Favori ilan, mesaj ve işlem bildirimlerinizi tek ekranda görüntüleyin.', 'Bana Özel Özet', 'bana-ozel-ozet');
    }

    public function expertise(): void
    {
        $this->infoPage('Oto Ekspertiz', 'expertise', 'fa-car-side', 'Araç alımında ekspertiz ve kontrol adımlarınızı planlayabileceğiniz alan.', 'Araç İlanları', 'index.php?cat=2');
    }

    private function infoPage(string $title, string $activePage, string $icon, string $message, string $actionText, string $actionHref): void
    {
        $this->requireUser();
        $this->accountView('account/simple', [
            'pageTitle' => $title,
            'activePage' => $activePage,
            'icon' => $icon,
            'heading' => $title,
            'message' => $message,
            'actionHref' => $actionHref,
            'actionText' => $actionText,
        ]);
    }

    private function accountView(string $view, array $data): void
    {
        $data['contentView'] = $view;
        $this->view('layouts/account', $data);
    }

    private function yepyOrders(PDO $pdo): YepyOrderRepository
    {
        $orders = new YepyOrderRepository($pdo);

        if (!empty($_SESSION['guest_yepy_order_numbers']) && !empty($_SESSION['user_id'])) {
            $orders->attachOrdersToUser((int) $_SESSION['user_id'], (array) $_SESSION['guest_yepy_order_numbers']);
            unset($_SESSION['guest_yepy_order_numbers']);
        }

        return $orders;
    }

    private function combinedPurchases(PDO $pdo, int $userId, ?int $limit = null): array
    {
        $items = [];

        foreach ($this->yepyOrders($pdo)->forUser($userId) as $order) {
            $order['order_type'] = 'yepy';
            $items[] = $order;
        }

        foreach ((new PurchaseOrderRepository($pdo))->forUser($userId) as $order) {
            $order['order_type'] = 'listing';
            $items[] = $order;
        }

        usort($items, static function ($a, $b) {
            return strtotime($b['created_at'] ?? '') <=> strtotime($a['created_at'] ?? '');
        });

        return $limit === null ? $items : array_slice($items, 0, $limit);
    }

    private function currentUser(PDO $pdo): array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function displayName(array $user): string
    {
        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));

        return $name !== '' ? $name : trim($user['name'] ?? 'Kullanıcı');
    }

    private function updateLegacyName(PDO $pdo, string $name, int $userId): void
    {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'name'");
            $stmt->execute();

            if ((int) $stmt->fetchColumn() > 0) {
                $update = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
                $update->execute([$name, $userId]);
            }
        } catch (Throwable $ignored) {
        }
    }

    private function count(PDO $pdo, string $sql, array $params): int
    {
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function rows(PDO $pdo, string $sql, array $params): array
    {
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }
}
