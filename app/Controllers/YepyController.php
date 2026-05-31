<?php

namespace App\Controllers;

use App\Support\YepyOrderRepository;

class YepyController extends Controller
{
    public function index()
    {
        $this->render('Yepy Yenilenmiş Telefonlar', 'yepy/index', [
            'phones' => $this->phones(),
        ]);
    }

    public function detail()
    {
        $phone = $this->phoneFromRequest();

        if (!$phone) {
            http_response_code(404);
            echo 'Telefon bulunamadı.';
            return;
        }

        $this->render($phone['name'] . ' Detay', 'yepy/detail', [
            'phone' => $phone,
            'phones' => $this->relatedPhones($phone['slug']),
        ]);
    }

    public function offer()
    {
        $phones = $this->phones();
        $phone = $this->phoneFromRequest() ?: $phones[0];
        $result = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $postedPhone = $this->findPhone($_POST['model'] ?? '');
            $phone = $postedPhone ?: $phone;
            $result = $this->calculateOffer($phone, $_POST);
        }

        $this->render('Yepy Teklif Al', 'yepy/offer', [
            'phones' => $phones,
            'phone' => $phone,
            'result' => $result,
        ]);
    }

    public function checkout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $phone = $this->phoneFromRequest();

        if (!$phone) {
            http_response_code(404);
            echo 'Telefon bulunamadı.';
            return;
        }

        $submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        $orderNumber = null;
        $orderSaved = false;
        $orderAttachedToAccount = !empty($_SESSION['user_id']);
        $orderError = '';

        if ($submitted) {
            try {
                $orders = new YepyOrderRepository($this->pdo());
                $orderNumber = $orders->create([
                    'user_id' => $_SESSION['user_id'] ?? null,
                    'product_slug' => $phone['slug'],
                    'product_name' => $phone['name'],
                    'product_storage' => $phone['storage'],
                    'product_condition' => $phone['condition'],
                    'product_price' => $phone['price'],
                    'product_image' => $phone['image'],
                    'customer_name' => trim($_POST['full_name'] ?? ''),
                    'customer_email' => trim($_POST['email'] ?? ''),
                    'customer_phone' => trim($_POST['phone'] ?? ''),
                    'delivery_address' => trim($_POST['address'] ?? ''),
                    'payment_method' => $_POST['payment'] ?? 'card',
                ]);
                $orderSaved = true;
                if (!$orderAttachedToAccount) {
                    $_SESSION['guest_yepy_order_numbers'] = $_SESSION['guest_yepy_order_numbers'] ?? [];
                    $_SESSION['guest_yepy_order_numbers'][] = $orderNumber;
                }
            } catch (\Throwable $e) {
                $orderNumber = 'YPY-' . date('ymdHis');
                $orderError = 'Satın alma ön talebi oluşturuldu fakat hesap hareketlerine yazılamadı.';
            }
        }

        $this->render($phone['name'] . ' Satın Al', 'yepy/checkout', [
            'phone' => $phone,
            'submitted' => $submitted,
            'orderNumber' => $orderNumber,
            'orderSaved' => $orderSaved,
            'orderAttachedToAccount' => $orderAttachedToAccount,
            'orderError' => $orderError,
        ]);
    }

    private function render($title, $contentView, array $data = [])
    {
        $this->view('layouts/yepy', array_merge([
            'pageTitle' => $title,
            'contentView' => $contentView,
        ], $data));
    }

    private function phoneFromRequest()
    {
        $slug = $_GET['model'] ?? $_POST['model'] ?? '';
        return $this->findPhone($slug);
    }

    private function findPhone($slug)
    {
        foreach ($this->phones() as $phone) {
            if ($phone['slug'] === $slug) {
                return $phone;
            }
        }

        return null;
    }

    private function relatedPhones($currentSlug)
    {
        return array_values(array_filter($this->phones(), function ($phone) use ($currentSlug) {
            return $phone['slug'] !== $currentSlug;
        }));
    }

    private function calculateOffer(array $phone, array $input)
    {
        $condition = $input['condition'] ?? 'cok-iyi';
        $battery = $input['battery'] ?? '85-89';
        $accessory = $input['accessory'] ?? 'tam';

        $conditionRates = [
            'mukemmel' => 0.66,
            'cok-iyi' => 0.61,
            'iyi' => 0.55,
            'orta' => 0.46,
        ];

        $batteryRates = [
            '95-100' => 1.04,
            '90-94' => 1.00,
            '85-89' => 0.96,
            '80-84' => 0.90,
        ];

        $accessoryRates = [
            'tam' => 1.02,
            'kutu' => 1.00,
            'cihaz' => 0.96,
        ];

        $base = (int) $phone['price'];
        $offer = (int) round($base * ($conditionRates[$condition] ?? 0.55) * ($batteryRates[$battery] ?? 1) * ($accessoryRates[$accessory] ?? 1), -2);

        return [
            'amount' => $offer,
            'low' => (int) round($offer * 0.94, -2),
            'high' => (int) round($offer * 1.06, -2),
            'conditionLabel' => $this->labelFor($condition, [
                'mukemmel' => 'Mükemmel',
                'cok-iyi' => 'Çok iyi',
                'iyi' => 'İyi',
                'orta' => 'Orta',
            ]),
            'batteryLabel' => $this->labelFor($battery, [
                '95-100' => '%95 - %100',
                '90-94' => '%90 - %94',
                '85-89' => '%85 - %89',
                '80-84' => '%80 - %84',
            ]),
        ];
    }

    private function labelFor($value, array $labels)
    {
        return $labels[$value] ?? $value;
    }

    private function phones()
    {
        return [
            [
                'slug' => 'iphone-13-128-gb',
                'brand' => 'Apple',
                'name' => 'iPhone 13',
                'storage' => '128 GB',
                'color' => 'Gece Yarısı',
                'condition' => 'Çok iyi',
                'price' => 22499,
                'oldPrice' => 24999,
                'installment' => '2.099 TL',
                'badge' => 'Çok satan',
                'stock' => 'Stokta 7 ürün',
                'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/0c/IPhone_13_vector.svg/330px-IPhone_13_vector.svg.png',
                'summary' => 'A15 Bionic işlemcili, güçlü kamera sistemine sahip yenilenmiş iPhone 13.',
                'specs' => [
                    'Ekran' => '6.1 inç Super Retina XDR',
                    'Kamera' => '12 MP çift kamera',
                    'İşlemci' => 'A15 Bionic',
                    'Pil' => 'En az %85 pil sağlığı',
                    'Garanti' => '12 ay Yepy garantisi',
                    'Kargo' => 'Ücretsiz kargo',
                ],
            ],
            [
                'slug' => 'iphone-se-2-nesil-64-gb',
                'brand' => 'Apple',
                'name' => 'iPhone SE 2. Nesil',
                'storage' => '64 GB',
                'color' => 'Beyaz',
                'condition' => 'İyi',
                'price' => 9799,
                'oldPrice' => 11499,
                'installment' => '899 TL',
                'badge' => 'Uygun fiyat',
                'stock' => 'Stokta 11 ürün',
                'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9d/IPhone_SE_%282nd_generation%29_white_vector.svg/330px-IPhone_SE_%282nd_generation%29_white_vector.svg.png',
                'summary' => 'Kompakt tasarım, Touch ID ve günlük kullanım için hızlı performans.',
                'specs' => [
                    'Ekran' => '4.7 inç Retina HD',
                    'Kamera' => '12 MP geniş kamera',
                    'İşlemci' => 'A13 Bionic',
                    'Pil' => 'En az %85 pil sağlığı',
                    'Garanti' => '12 ay Yepy garantisi',
                    'Kargo' => 'Ücretsiz kargo',
                ],
            ],
            [
                'slug' => 'iphone-11-128-gb',
                'brand' => 'Apple',
                'name' => 'iPhone 11',
                'storage' => '128 GB',
                'color' => 'Beyaz',
                'condition' => 'Çok iyi',
                'price' => 16999,
                'oldPrice' => 18999,
                'installment' => '1.549 TL',
                'badge' => 'Popüler',
                'stock' => 'Stokta 9 ürün',
                'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/54/IPhone_11_White.svg/330px-IPhone_11_White.svg.png',
                'summary' => 'Geniş ekran, çift kamera ve uzun pil deneyimiyle yenilenmiş iPhone 11.',
                'specs' => [
                    'Ekran' => '6.1 inç Liquid Retina HD',
                    'Kamera' => '12 MP çift kamera',
                    'İşlemci' => 'A13 Bionic',
                    'Pil' => 'En az %85 pil sağlığı',
                    'Garanti' => '12 ay Yepy garantisi',
                    'Kargo' => 'Ücretsiz kargo',
                ],
            ],
            [
                'slug' => 'iphone-xr-64-gb',
                'brand' => 'Apple',
                'name' => 'iPhone XR',
                'storage' => '64 GB',
                'color' => 'Mavi',
                'condition' => 'İyi',
                'price' => 12499,
                'oldPrice' => 13999,
                'installment' => '1.149 TL',
                'badge' => 'Fırsat',
                'stock' => 'Stokta 6 ürün',
                'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e9/IPhone_XR_Blue.svg/330px-IPhone_XR_Blue.svg.png',
                'summary' => 'Renkli tasarım, Face ID ve dengeli performans arayanlar için yenilenmiş iPhone XR.',
                'specs' => [
                    'Ekran' => '6.1 inç Liquid Retina HD',
                    'Kamera' => '12 MP geniş kamera',
                    'İşlemci' => 'A12 Bionic',
                    'Pil' => 'En az %85 pil sağlığı',
                    'Garanti' => '12 ay Yepy garantisi',
                    'Kargo' => 'Ücretsiz kargo',
                ],
            ],
            [
                'slug' => 'iphone-12-pro-256-gb',
                'brand' => 'Apple',
                'name' => 'iPhone 12 Pro',
                'storage' => '256 GB',
                'color' => 'Altın',
                'condition' => 'Mükemmel',
                'price' => 24999,
                'oldPrice' => 27999,
                'installment' => '2.299 TL',
                'badge' => 'Premium',
                'stock' => 'Stokta 4 ürün',
                'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3e/IPhone_12_Pro_Gold.svg/330px-IPhone_12_Pro_Gold.svg.png',
                'summary' => 'Pro kamera sistemi, paslanmaz çelik kasa ve yüksek depolama alanı.',
                'specs' => [
                    'Ekran' => '6.1 inç Super Retina XDR',
                    'Kamera' => '12 MP Pro kamera sistemi',
                    'İşlemci' => 'A14 Bionic',
                    'Pil' => 'En az %85 pil sağlığı',
                    'Garanti' => '12 ay Yepy garantisi',
                    'Kargo' => 'Ücretsiz kargo',
                ],
            ],
        ];
    }
}
