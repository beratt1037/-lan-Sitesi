<?php

namespace App\Controllers;

use App\Support\PurchaseOrderRepository;
use App\Support\CreditApplicationRepository;
use Throwable;

class PurchaseController extends Controller
{
    public function checkout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->requireUser();

        $pdo = $this->pdo();
        $listingId = (int) ($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT l.*, u.email AS seller_email, u.first_name AS seller_first_name, u.last_name AS seller_last_name
            FROM listings l
            LEFT JOIN users u ON u.id = l.user_id
            WHERE l.id = ? AND l.status = 1");
        $stmt->execute([$listingId]);
        $listing = $stmt->fetch();

        if (!$listing) {
            http_response_code(404);
            echo 'Satın alınabilir ilan bulunamadı.';
            return;
        }

        $submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        $orderNumber = null;
        $error = '';
        $creditRepo = new CreditApplicationRepository($pdo);
        $approvedCredits = $creditRepo->approvedForUser((int) ($_SESSION['user_id'] ?? 0));

        if ($submitted) {
            try {
                $paymentMethod = $_POST['payment_method'] ?? 'admin_onayli_kart';
                $creditApplicationId = null;

                if ($paymentMethod === 'onayli_kredi') {
                    $creditApplicationId = (int) ($_POST['credit_application_id'] ?? 0);
                    $credit = $creditRepo->findApprovedForUser($creditApplicationId, (int) $_SESSION['user_id']);

                    if (!$credit || (float) ($credit['remaining_amount'] ?? 0) < (float) $listing['price']) {
                        throw new \RuntimeException('Bu ilan için yeterli onaylı kredi bulunamadı.');
                    }
                }

                $orders = new PurchaseOrderRepository($pdo);
                $orderNumber = $orders->create([
                    'listing_id' => (int) $listing['id'],
                    'buyer_id' => $_SESSION['user_id'] ?? null,
                    'seller_id' => $listing['user_id'] ?? null,
                    'listing_title' => $listing['title'],
                    'listing_price' => $listing['price'],
                    'customer_name' => trim($_POST['customer_name'] ?? ''),
                    'customer_email' => trim($_POST['customer_email'] ?? ''),
                    'customer_phone' => trim($_POST['customer_phone'] ?? ''),
                    'delivery_address' => trim($_POST['delivery_address'] ?? ''),
                    'payment_method' => $paymentMethod,
                    'credit_application_id' => $creditApplicationId,
                ]);
            } catch (Throwable $e) {
                $error = 'Satın alma talebi oluşturulamadı: ' . $e->getMessage();
            }
        }

        $this->view('purchase/checkout', [
            'pageTitle' => 'Satın Al',
            'listing' => $listing,
            'submitted' => $submitted && !$error,
            'orderNumber' => $orderNumber,
            'error' => $error,
            'approvedCredits' => $approvedCredits,
        ]);
    }
}
