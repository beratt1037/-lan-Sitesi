<?php

namespace App\Controllers;

use App\Support\CreditApplicationRepository;
use Throwable;

class ServicePageController extends Controller
{
    private $pages = [
        'oto-ekspertiz' => [
            'title' => 'Oto Ekspertiz',
            'group' => 'Oto360',
            'type' => 'expertise',
            'icon' => 'fa-car-side',
            'summary' => 'Araç satın almadan önce ekspertiz randevusu planlayın, paket seçin ve kontrol adımlarını görün.',
        ],
        'kredi-teklifleri' => [
            'title' => 'Kredi Teklifleri',
            'group' => 'Finansman',
            'type' => 'credit',
            'icon' => 'fa-percent',
            'summary' => 'Taşıt veya konut için yaklaşık taksit hesaplayın ve başvuru hazırlığını tek ekranda yapın.',
        ],
        'sifir-arac-dunyasi' => [
            'title' => 'Sıfır Araç Dünyası',
            'group' => 'Oto360',
            'type' => 'new-cars',
            'icon' => 'fa-sparkles',
            'summary' => 'Sıfır araçları marka, yakıt tipi ve bütçeye göre listeleyin.',
        ],
        's-aracim' => [
            'title' => 'S-Aracım',
            'group' => 'Oto360',
            'type' => 'garage',
            'icon' => 'fa-house-chimney',
            'summary' => 'Aracınızı kaydedin, bakım, değer değişimi ve satış hazırlığı için kişisel takip kartı oluşturun.',
        ],
        'bana-emlakci-bul' => [
            'title' => 'Bana Emlakçı Bul',
            'group' => 'Emlak360',
            'type' => 'agent',
            'icon' => 'fa-user-group',
            'summary' => 'Aradığınız bölge ve işlem tipine göre size uygun emlakçı önerisi alın.',
        ],
        'emlak-endeksi' => [
            'title' => 'Emlak Endeksi',
            'group' => 'Emlak360',
            'type' => 'estate-index',
            'icon' => 'fa-chart-simple',
            'summary' => 'Bölge, m² ve konut tipine göre yaklaşık piyasa endeksi ve fiyat eğilimi hesaplayın.',
        ],
        'gayrimenkul-endeksi' => [
            'title' => 'Gayrimenkul Endeksi',
            'group' => 'Emlak360',
            'type' => 'property-valuation',
            'icon' => 'fa-clipboard-check',
            'summary' => 'Gayrimenkulünüz için yaklaşık değer aralığı ve pazarlama notları oluşturun.',
        ],
        'emlak-alim-rehberi' => [
            'title' => 'Emlak Alım Rehberi',
            'group' => 'Emlak360',
            'type' => 'guide-buy',
            'icon' => 'fa-map',
            'summary' => 'Satın alma sürecindeki kontrol adımlarını bütçenize ve konut tipine göre planlayın.',
        ],
        'emlak-kiralama-rehberi' => [
            'title' => 'Emlak Kiralama Rehberi',
            'group' => 'Emlak360',
            'type' => 'guide-rent',
            'icon' => 'fa-map',
            'summary' => 'Kiralama sürecinde sözleşme, depozito ve teslim kontrol listenizi oluşturun.',
        ],
        'emlak-satis-rehberi' => [
            'title' => 'Emlak Satış Rehberi',
            'group' => 'Emlak360',
            'type' => 'guide-sell',
            'icon' => 'fa-map',
            'summary' => 'Emlak ilanınızı satışa hazırlamak için fiyat, fotoğraf ve açıklama adımlarını planlayın.',
        ],
        'hizmetler' => [
            'title' => 'Popüler Hizmetler',
            'group' => 'Hizmetler',
            'type' => 'services-directory',
            'icon' => 'fa-screwdriver-wrench',
            'summary' => 'Boyacıdan nakliyeye, tesisattan oto ekspertize kadar sık aranan hizmetleri tek sayfadan bulun.',
        ],
        'is-ilanlari' => [
            'title' => 'Popüler İş İlanları',
            'group' => 'İş İlanları',
            'type' => 'jobs-directory',
            'icon' => 'fa-briefcase',
            'summary' => 'Sık aranan pozisyonları inceleyin, ilanlara gidin veya kendi iş ilanınızı yayınlayın.',
        ],
    ];

    public function show(string $slug)
    {
        if ($slug === 'gayrimenkul-ekspertiz') {
            $slug = 'gayrimenkul-endeksi';
        }

        $page = $this->pages[$slug] ?? null;

        if (!$page) {
            http_response_code(404);
            $page = [
                'title' => 'Sayfa Bulunamadı',
                'group' => 'Bilgilendirme',
                'type' => 'missing',
                'icon' => 'fa-circle-question',
                'summary' => 'Aradığınız servis sayfası bulunamadı.',
            ];
        }

        $page['slug'] = $slug;
        $feedback = '';
        $feedbackType = '';
        $applicationNumber = '';

        if ($page['type'] === 'credit' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (empty($_SESSION['user_id'])) {
                $this->redirect('login');
            }

            try {
                $applicationNumber = (new CreditApplicationRepository($this->pdo()))->create([
                    'user_id' => (int) $_SESSION['user_id'],
                    'loan_type' => $_POST['loanType'] ?? 'Taşıt Kredisi',
                    'amount' => (float) ($_POST['amount'] ?? 0),
                    'down_payment' => (float) ($_POST['downPayment'] ?? 0),
                    'maturity' => (int) ($_POST['maturity'] ?? 36),
                    'monthly_income' => (float) ($_POST['income'] ?? 0),
                    'phone' => trim($_POST['phone'] ?? ''),
                ]);
                $feedback = 'Kredi başvurunuz alındı. Hesabım bölümünden durumunu takip edebilirsiniz.';
                $feedbackType = 'success';
            } catch (Throwable $e) {
                $feedback = 'Kredi başvurusu oluşturulamadı: ' . $e->getMessage();
                $feedbackType = 'error';
            }
        }

        $this->view('layouts/static', [
            'pageTitle' => $page['title'],
            'page' => $page,
            'newCars' => $this->newCars(),
            'feedback' => $feedback,
            'feedbackType' => $feedbackType,
            'applicationNumber' => $applicationNumber,
            'contentView' => 'services/show',
        ]);
    }

    private function newCars(): array
    {
        return [
            ['brand' => 'Renault', 'model' => 'Clio', 'fuel' => 'Benzin / Hybrid', 'body' => 'Hatchback', 'price' => '1.795.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3b/Renault_Clio_%28V%2C_Facelift%29_%E2%80%93_f_02092025.jpg/330px-Renault_Clio_%28V%2C_Facelift%29_%E2%80%93_f_02092025.jpg', 'years' => ['2026 Evolution', '2026 Techno Esprit Alpine', '2025 Icon']],
            ['brand' => 'Renault', 'model' => 'Austral', 'fuel' => 'Benzin / Hybrid', 'body' => 'SUV', 'price' => '2.626.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/12/Renault_Austral_1X7A6753.jpg/330px-Renault_Austral_1X7A6753.jpg', 'years' => ['2026 Techno', '2026 Esprit Alpine', '2025 Iconic']],
            ['brand' => 'Renault', 'model' => 'Captur', 'fuel' => 'Benzin / Hybrid', 'body' => 'SUV', 'price' => '2.156.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/03/2024_Renault_Captur_II_Automesse_Ludwigsburg_2024_IMG_1506.jpg/330px-2024_Renault_Captur_II_Automesse_Ludwigsburg_2024_IMG_1506.jpg', 'years' => ['2026 Evolution', '2026 Techno', '2025 Icon']],
            ['brand' => 'Renault', 'model' => 'Megane E-Tech', 'fuel' => 'Elektrik', 'body' => 'Hatchback', 'price' => '2.386.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/42/Renault_M%C3%A9gane_E-Tech_IMG_4064.jpg/330px-Renault_M%C3%A9gane_E-Tech_IMG_4064.jpg', 'years' => ['2026 Techno EV60', '2026 Esprit Alpine EV60', '2025 Techno']],

            ['brand' => 'Honda', 'model' => 'Civic', 'fuel' => 'Benzin / Hybrid', 'body' => 'Sedan', 'price' => '2.150.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1a/Honda_Civic_e-HEV_Sport_%28XI%29_%E2%80%93_f_30062024.jpg/330px-Honda_Civic_e-HEV_Sport_%28XI%29_%E2%80%93_f_30062024.jpg', 'years' => ['2026 Civic Elegance', '2026 Civic Executive+', '2025 e:HEV']],
            ['brand' => 'Honda', 'model' => 'City', 'fuel' => 'Benzin', 'body' => 'Sedan', 'price' => '1.470.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a9/2022_Honda_City_ZX_i-VTEC_%28India%29_front_view_%28cropped%29.jpg/330px-2022_Honda_City_ZX_i-VTEC_%28India%29_front_view_%28cropped%29.jpg', 'years' => ['2026 City Elegance', '2026 City Executive', '2025 City']],
            ['brand' => 'Honda', 'model' => 'HR-V', 'fuel' => 'Hybrid', 'body' => 'SUV', 'price' => '2.390.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/71/2023_Honda_HR-V_Advance_i-MMD_CVT_1.5.jpg/330px-2023_Honda_HR-V_Advance_i-MMD_CVT_1.5.jpg', 'years' => ['2026 HR-V e:HEV', '2026 Advance', '2025 Elegance']],
            ['brand' => 'Honda', 'model' => 'CR-V', 'fuel' => 'Hybrid', 'body' => 'SUV', 'price' => '4.250.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1b/Honda_CR-V_e-HEV_Elegance_AWD_%28VI%29_%E2%80%93_f_14072024.jpg/330px-Honda_CR-V_e-HEV_Elegance_AWD_%28VI%29_%E2%80%93_f_14072024.jpg', 'years' => ['2026 CR-V e:HEV', '2026 Advance AWD', '2025 Executive']],

            ['brand' => 'Toyota', 'model' => 'Corolla', 'fuel' => 'Benzin / Hybrid', 'body' => 'Sedan', 'price' => '1.894.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/fe/Toyota_Corolla_Hybrid_%28E210%29_IMG_4338.jpg/330px-Toyota_Corolla_Hybrid_%28E210%29_IMG_4338.jpg', 'years' => ['2026 Dream', '2026 Flame X-Pack', '2025 Hybrid Passion']],
            ['brand' => 'Toyota', 'model' => 'Yaris Cross', 'fuel' => 'Hybrid', 'body' => 'SUV', 'price' => '2.294.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f4/Toyota_Yaris_Cross_Hybrid_%28XP210%29_1X7A1846.jpg/330px-Toyota_Yaris_Cross_Hybrid_%28XP210%29_1X7A1846.jpg', 'years' => ['2026 Dream', '2026 Flame X-Pack', '2025 Passion']],
            ['brand' => 'Toyota', 'model' => 'Toyota C-HR', 'fuel' => 'Hybrid', 'body' => 'SUV', 'price' => '2.443.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a8/Toyota_C-HR_Hybrid_%28AX20%29_DSC_7239.jpg/330px-Toyota_C-HR_Hybrid_%28AX20%29_DSC_7239.jpg', 'years' => ['2026 Passion', '2026 GR Sport', '2025 Flame X-Pack']],
            ['brand' => 'Toyota', 'model' => 'RAV4', 'fuel' => 'Hybrid', 'body' => 'SUV', 'price' => '3.950.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/62/Toyota_RAV4_XLE_%28facelift%29_%28front%29.jpg/330px-Toyota_RAV4_XLE_%28facelift%29_%28front%29.jpg', 'years' => ['2026 Hybrid', '2026 Plug-in Hybrid', '2025 Hybrid']],

            ['brand' => 'BMW', 'model' => '3 Serisi', 'fuel' => 'Benzin / Dizel', 'body' => 'Sedan', 'price' => '4.250.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/91/BMW_G20_%282022%29_IMG_7316_%282%29.jpg/330px-BMW_G20_%282022%29_IMG_7316_%282%29.jpg', 'years' => ['2026 320i', '2026 320d xDrive', '2025 M Sport']],
            ['brand' => 'BMW', 'model' => 'X1', 'fuel' => 'Benzin / Hibrit', 'body' => 'SUV', 'price' => '3.650.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/bc/BMW_U11_1X7A6826.jpg/330px-BMW_U11_1X7A6826.jpg', 'years' => ['2026 sDrive20i', '2026 xDrive25e', '2025 M Sport']],
            ['brand' => 'BMW', 'model' => 'iX1', 'fuel' => 'Elektrik', 'body' => 'SUV', 'price' => '4.150.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/65/2022_BMW_X1_sDrive18d_M_Sport_MHEV_Automatic_2.0.jpg/330px-2022_BMW_X1_sDrive18d_M_Sport_MHEV_Automatic_2.0.jpg', 'years' => ['2026 eDrive20', '2026 xDrive30', '2025 M Sport']],
            ['brand' => 'BMW', 'model' => 'X3', 'fuel' => 'Benzin / Dizel', 'body' => 'SUV', 'price' => '5.200.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/72/BMW_G45_20_IMG_3794.jpg/330px-BMW_G45_20_IMG_3794.jpg', 'years' => ['2026 X3 20', '2026 X3 20d xDrive', '2025 X3 M Sport']],

            ['brand' => 'Opel', 'model' => 'Corsa', 'fuel' => 'Benzin / Elektrik', 'body' => 'Hatchback', 'price' => '1.420.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e9/Opel_Corsa-e_at_IAA_2019_IMG_0738.jpg/330px-Opel_Corsa-e_at_IAA_2019_IMG_0738.jpg', 'years' => ['2026 Edition', '2026 GS', '2025 Elektrik']],
            ['brand' => 'Opel', 'model' => 'Astra', 'fuel' => 'Benzin / Elektrik', 'body' => 'Hatchback', 'price' => '1.850.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4c/Opel_Astra_1.2_Turbo_Ultimate_%28L%29_%E2%80%93_f_13122024.jpg/330px-Opel_Astra_1.2_Turbo_Ultimate_%28L%29_%E2%80%93_f_13122024.jpg', 'years' => ['2026 Edition', '2026 GS', '2025 Ultimate']],
            ['brand' => 'Opel', 'model' => 'Mokka', 'fuel' => 'Benzin / Elektrik', 'body' => 'SUV', 'price' => '1.780.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c2/Opel_Mokka-e_IMG_6111.jpg/330px-Opel_Mokka-e_IMG_6111.jpg', 'years' => ['2026 Mokka', '2026 Mokka Elektrik', '2025 GS']],
            ['brand' => 'Opel', 'model' => 'Grandland', 'fuel' => 'Benzin / Elektrik', 'body' => 'SUV', 'price' => '2.420.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/cf/Opel_Grandland_Hybrid4_Automesse_Ludwigsburg_2022_1X7A5911.jpg/330px-Opel_Grandland_Hybrid4_Automesse_Ludwigsburg_2022_1X7A5911.jpg', 'years' => ['2026 Grandland', '2026 Grandland Elektrik AWD', '2025 Ultimate']],

            ['brand' => 'Mercedes-Benz', 'model' => 'A-Serisi', 'fuel' => 'Benzin', 'body' => 'Sedan', 'price' => '3.350.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f7/2018_Mercedes-Benz_A200_AMG_Line_Premium_Automatic_1.3_Front.jpg/330px-2018_Mercedes-Benz_A200_AMG_Line_Premium_Automatic_1.3_Front.jpg', 'years' => ['2026 A 200 Sedan', '2026 AMG Line', '2025 Progressive']],
            ['brand' => 'Mercedes-Benz', 'model' => 'C-Serisi', 'fuel' => 'Benzin / Hibrit', 'body' => 'Sedan', 'price' => '4.950.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/be/Mercedes-Benz_W206_IMG_6380.jpg/330px-Mercedes-Benz_W206_IMG_6380.jpg', 'years' => ['2026 C 200 4MATIC', '2026 AMG Line', '2025 Avantgarde']],
            ['brand' => 'Mercedes-Benz', 'model' => 'GLC', 'fuel' => 'Benzin / Elektrik', 'body' => 'SUV', 'price' => '6.200.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/2c/Mercedes-Benz_X254_1X7A6343.jpg/330px-Mercedes-Benz_X254_1X7A6343.jpg', 'years' => ['2026 GLC 300', '2026 GLC EQ Technology', '2025 AMG Line']],
            ['brand' => 'Mercedes-Benz', 'model' => 'E-Serisi', 'fuel' => 'Benzin / Hibrit', 'body' => 'Sedan', 'price' => '6.750.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/fd/Mercedes-Benz_W214_1X7A1841.jpg/330px-Mercedes-Benz_W214_1X7A1841.jpg', 'years' => ['2026 E 180', '2026 E 200 4MATIC', '2025 Exclusive']],

            ['brand' => 'Fiat', 'model' => 'Egea', 'fuel' => 'Benzin / Dizel', 'body' => 'Sedan', 'price' => '1.180.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/10/Fiat_Tipo_Sedan_Facelift_Leonberg_2022_1X7A0412.jpg/330px-Fiat_Tipo_Sedan_Facelift_Leonberg_2022_1X7A0412.jpg', 'years' => ['2026 Easy', '2026 Urban', '2025 Cross']],
            ['brand' => 'Fiat', 'model' => '500e', 'fuel' => 'Elektrik', 'body' => 'Hatchback', 'price' => '1.510.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/bb/Fiat_500_%282007%29_02.JPG/330px-Fiat_500_%282007%29_02.JPG', 'years' => ['2026 500e', '2026 La Prima', '2025 Icon']],
            ['brand' => 'Fiat', 'model' => 'Doblo', 'fuel' => 'Dizel / Elektrik', 'body' => 'Combi', 'price' => '1.350.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/aa/Fiat_Doblo_%2822707961995%29.jpg/330px-Fiat_Doblo_%2822707961995%29.jpg', 'years' => ['2026 Doblo Combi', '2026 E-Doblo', '2025 Premio']],
            ['brand' => 'Fiat', 'model' => 'Fiorino', 'fuel' => 'Dizel', 'body' => 'Panelvan', 'price' => '1.020.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e3/Fiat_Fiorino_2008_front.jpg/330px-Fiat_Fiorino_2008_front.jpg', 'years' => ['2026 Cargo', '2026 Combi', '2025 Premio']],

            ['brand' => 'Audi', 'model' => 'A3', 'fuel' => 'Benzin', 'body' => 'Sedan', 'price' => '2.980.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1d/Audi_A3_8Y_Sedan_IMG_5936.jpg/330px-Audi_A3_8Y_Sedan_IMG_5936.jpg', 'years' => ['2026 A3 Sedan', '2026 A3 allstreet', '2025 Sportback']],
            ['brand' => 'Audi', 'model' => 'A5', 'fuel' => 'Benzin / Dizel', 'body' => 'Sedan', 'price' => '4.480.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/35/Audi_A4_B9_sedans_%28FL%29_1X7A2441.jpg/330px-Audi_A4_B9_sedans_%28FL%29_1X7A2441.jpg', 'years' => ['2026 A5 Sedan', '2026 Advanced', '2025 S line']],
            ['brand' => 'Audi', 'model' => 'Q3', 'fuel' => 'Benzin', 'body' => 'SUV', 'price' => '3.650.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3a/Audi_Q3_F3_DSC_7494.jpg/330px-Audi_Q3_F3_DSC_7494.jpg', 'years' => ['2026 Q3', '2026 Sportback', '2025 S line']],
            ['brand' => 'Audi', 'model' => 'Q5', 'fuel' => 'Benzin / Dizel', 'body' => 'SUV', 'price' => '5.150.000 TL', 'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6d/Audi_Q5_2.0_TDI_quattro_S_line_%28GU%29_%E2%80%93_f_13102025.jpg/330px-Audi_Q5_2.0_TDI_quattro_S_line_%28GU%29_%E2%80%93_f_13102025.jpg', 'years' => ['2026 Q5', '2026 quattro', '2025 S line']],
        ];
    }
}
