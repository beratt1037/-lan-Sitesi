<?php

namespace App\Controllers;

use App\Support\MessageRepository;
use PDO;

class MessageController extends Controller
{
    public function compose(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            $return = urlencode($_SERVER['REQUEST_URI'] ?? '/mesajlar');
            $this->redirect('login?return=' . $return);
        }

        $pdo = $this->pdo();
        $repo = new MessageRepository($pdo);
        $listingId = (int) ($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
        $mode = ($_GET['type'] ?? $_POST['message_type'] ?? '') === 'offer' ? 'offer' : 'message';

        $stmt = $pdo->prepare("SELECT l.id, l.title, l.price, l.user_id,
                u.first_name, u.last_name, u.name, u.email
            FROM listings l
            LEFT JOIN users u ON u.id = l.user_id
            WHERE l.id = ? AND CAST(l.status AS CHAR) IN ('1','aktif')
            LIMIT 1");
        $stmt->execute([$listingId]);
        $listing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$listing) {
            http_response_code(404);
            echo 'Mesaj gönderilecek ilan bulunamadı.';
            return;
        }

        if ((int) ($listing['user_id'] ?? 0) === (int) $_SESSION['user_id']) {
            $this->view('messages/compose', [
                'listing' => $listing,
                'sent' => false,
                'error' => 'Kendi ilanınıza mesaj veya teklif gönderemezsiniz.',
                'mode' => $mode,
                'blocked' => true,
            ]);
            return;
        }

        $sent = false;
        $error = '';
        $user = $this->currentUser($pdo, (int) $_SESSION['user_id']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $name = trim($_POST['sender_name'] ?? '');
            $email = trim($_POST['sender_email'] ?? '');
            $body = trim($_POST['body'] ?? '');
            $offerAmount = $this->moneyToFloat($_POST['offer_amount'] ?? null);
            $messageType = ($_POST['message_type'] ?? $mode) === 'offer' ? 'offer' : 'message';

            if ($name === '') {
                $name = $this->userDisplayName($user);
            }

            if ($email === '') {
                $email = $user['email'] ?? '';
            }

            if ($messageType === 'offer') {
                if ($offerAmount <= 0) {
                    $error = 'Lütfen geçerli bir teklif tutarı girin.';
                } elseif ($body === '') {
                    $body = number_format($offerAmount, 0, ',', '.') . ' TL teklif veriyorum. Uygunsa görüşebiliriz.';
                }
            }

            if ($error === '' && ($name === '' || $email === '' || $body === '')) {
                $error = 'Lütfen tüm alanları doldurun.';
            }

            if ($error === '') {
                $repo->send([
                    'listing_id' => (int) $listing['id'],
                    'sender_id' => (int) $_SESSION['user_id'],
                    'receiver_id' => (int) ($listing['user_id'] ?? 0),
                    'sender_name' => $name,
                    'sender_email' => $email,
                    'body' => $body,
                    'message_type' => $messageType,
                    'offer_amount' => $messageType === 'offer' ? $offerAmount : null,
                    'offer_status' => $messageType === 'offer' ? 'pending' : null,
                ]);
                $sent = true;
                $mode = $messageType;
            }
        }

        $this->view('messages/compose', [
            'listing' => $listing,
            'sent' => $sent,
            'error' => $error,
            'mode' => $mode,
            'blocked' => false,
            'currentUser' => $user,
        ]);
    }

    private function currentUser(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function userDisplayName(array $user): string
    {
        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));

        return $name !== '' ? $name : trim($user['name'] ?? 'Kullanıcı');
    }

    private function moneyToFloat($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        $normalized = str_replace(['.', ' ', 'TL', 'tl'], ['', '', '', ''], (string) $value);
        $normalized = str_replace(',', '.', $normalized);

        return max(0.0, (float) $normalized);
    }
}
