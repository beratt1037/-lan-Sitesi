<?php

namespace App\Support;

use PDO;

class DemoListingSeeder
{
    private PDO $pdo;

    private array $imagePools = [
        'real_estate' => [
            'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=900&q=80',
        ],
        'vehicle' => [
            'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1549924231-f129b911e442?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=900&q=80',
        ],
        'vehicle_part' => [
            'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1625047509168-a7026f36de04?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1581092334651-ddf26d9a09d0?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1619642751034-765dfdf7c58e?auto=format&fit=crop&w=900&q=80',
        ],
        'phone' => [
            'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1598327105666-5b89351aff97?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1605236453806-6ff36851218e?auto=format&fit=crop&w=900&q=80',
        ],
        'shopping' => [
            'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1560343090-f0409e92791a?auto=format&fit=crop&w=900&q=80',
        ],
        'service' => [
            'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1621905251918-48416bd8575a?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1504917595217-d4dc5ebe6122?auto=format&fit=crop&w=900&q=80',
        ],
        'job' => [
            'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=900&q=80',
        ],
        'pet' => [
            'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1425082661705-1834bfd09dca?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1546182990-dffeafbe841d?auto=format&fit=crop&w=900&q=80',
        ],
        'education' => [
            'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1513258496099-48168024aec0?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1523580846011-d3a5bc25702b?auto=format&fit=crop&w=900&q=80',
        ],
        'industrial' => [
            'https://images.unsplash.com/photo-1581093458791-9d42cc030c88?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1504917595217-d4dc5ebe6122?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1565008447742-97f6f38c985c?auto=format&fit=crop&w=900&q=80',
        ],
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTables();
    }

    public function seed(int $perCategory = 10): array
    {
        $categories = $this->pdo->query('SELECT id, title, parent_id FROM categories ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
        $leafCategories = $this->leafCategories($categories);
        $demoUserId = $this->demoUserId();
        $inserted = 0;
        $touched = 0;

        foreach ($leafCategories as $category) {
            $currentCount = $this->countActiveListings((int) $category['id']);
            $missing = max(0, $perCategory - $currentCount);

            if ($missing === 0) {
                continue;
            }

            $touched++;
            for ($i = 1; $i <= $missing; $i++) {
                $this->insertListing($demoUserId, $category, $currentCount + $i);
                $inserted++;
            }
        }

        return [
            'categories' => count($leafCategories),
            'touched' => $touched,
            'inserted' => $inserted,
        ];
    }

    public function purgeDemoListings(): int
    {
        $demoUserId = $this->demoUserId();
        $stmt = $this->pdo->prepare('SELECT id FROM listings WHERE user_id = ?');
        $stmt->execute([$demoUserId]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        if (!$ids) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        foreach (['listing_images', 'favorites', 'purchase_orders', 'listing_details'] as $table) {
            try {
                $this->pdo->prepare("DELETE FROM `$table` WHERE listing_id IN ($placeholders)")->execute($ids);
            } catch (\Throwable $e) {
                // Optional legacy tables may not exist.
            }
        }

        $delete = $this->pdo->prepare("DELETE FROM listings WHERE id IN ($placeholders)");
        $delete->execute($ids);
        return $delete->rowCount();
    }

    private function leafCategories(array $categories): array
    {
        $parentIds = [];
        foreach ($categories as $category) {
            $parentIds[(int) ($category['parent_id'] ?? 0)] = true;
        }

        return array_values(array_filter($categories, function ($category) use ($parentIds) {
            return !isset($parentIds[(int) $category['id']]);
        }));
    }

    private function insertListing(int $userId, array $category, int $index): void
    {
        $type = $this->categoryType((string) $category['title']);
        $location = $this->locationFor($type, $index);
        $title = $this->titleFor($type, (string) $category['title'], $index);
        $price = $this->priceFor($type, $index);
        $images = $this->imagesFor($type, (int) $category['id'], $index);
        $columns = $this->columnsFor($type, $index);

        $sql = "INSERT INTO listings (
            user_id, category_id, city_id, district_id, title, description, price,
            brand, model, year, fuel, gear, km,
            m2_gross, m2_net, room_count, building_age, floor_location, heating, furnished, balcony,
            zoning_status, ada_no, parsel_no, period, title_deed_status, credit_suitable, swap,
            star_count, bed_count, floor_count, open_area, closed_area, ground_survey, building_status,
            image_url, status, is_featured
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $userId,
            (int) $category['id'],
            $location['city_id'],
            $location['district_id'],
            $title,
            $this->descriptionFor($category['title'], $location['city_name'], $location['district_name']),
            $price,
            $columns['brand'],
            $columns['model'],
            $columns['year'],
            $columns['fuel'],
            $columns['gear'],
            $columns['km'],
            $columns['m2_gross'],
            $columns['m2_net'],
            $columns['room_count'],
            $columns['building_age'],
            $columns['floor_location'],
            $columns['heating'],
            $columns['furnished'],
            $columns['balcony'],
            $columns['zoning_status'],
            $columns['ada_no'],
            $columns['parsel_no'],
            $columns['period'],
            $columns['title_deed_status'],
            $columns['credit_suitable'],
            $columns['swap'],
            $columns['star_count'],
            $columns['bed_count'],
            $columns['floor_count'],
            $columns['open_area'],
            $columns['closed_area'],
            $columns['ground_survey'],
            $columns['building_status'],
            $images[0],
            $index % 4 === 0 ? 1 : 0,
        ]);

        $listingId = (int) $this->pdo->lastInsertId();
        $imageStmt = $this->pdo->prepare('INSERT INTO listing_images (listing_id, image_url, is_main) VALUES (?, ?, ?)');
        foreach (array_slice($images, 1) as $image) {
            $imageStmt->execute([$listingId, $image, 0]);
        }
    }

    private function categoryType(string $title): string
    {
        $title = $this->lower($title);
        if ($this->contains($title, ['emlak', 'konut', 'arsa', 'bina', 'devre', 'turistik', 'iş yeri', 'isyeri'])) return 'real_estate';
        if ($this->contains($title, ['yedek parça', 'aksesuar', 'donanım', 'otomotiv ekipmanları', 'motosiklet ekipmanları'])) return 'vehicle_part';
        if ($this->contains($title, ['vasıta', 'otomobil', 'arazi', 'pickup', 'motosiklet', 'minivan', 'ticari', 'araç', 'deniz araçları'])) return 'vehicle';
        if ($this->contains($title, ['telefon', 'cep telefonu', 'yenilenmiş cihaz'])) return 'phone';
        if ($this->contains($title, ['usta', 'hizmet', 'nakliye', 'tadilat', 'servis', 'yardımcı'])) return 'service';
        if ($this->contains($title, ['iş ilan', 'avukat', 'satış', 'insan kaynakları', 'müşteri hizmetleri'])) return 'job';
        if ($this->contains($title, ['hayvan', 'mama', 'akvaryum', 'kuş', 'kedi', 'köpek'])) return 'pet';
        if ($this->contains($title, ['ders', 'üniversite', 'okul', 'yabancı dil', 'eğitim'])) return 'education';
        if ($this->contains($title, ['makine', 'sanayi', 'tarım', 'elektrik', 'enerji'])) return 'industrial';
        return 'shopping';
    }

    private function titleFor(string $type, string $categoryTitle, int $index): string
    {
        $sets = [
            'real_estate' => ['Site içinde ferah daire', 'Merkezi konumda yatırım fırsatı', 'Aileye uygun geniş yaşam alanı', 'Yeni projede teslim avantajı'],
            'vehicle' => ['Bakımlı ve ekspertizli araç', 'Düşük kilometre temiz kullanım', 'Yetkili servis bakımlı model', 'Aile kullanımına uygun araç'],
            'vehicle_part' => ['Uyumlu ve temiz yedek parça', 'Servis çıkması kontrol edilmiş ürün', 'Garantili aksesuar fırsatı', 'Montaja hazır ekipman'],
            'phone' => ['Garantili yenilenmiş telefon', 'Temiz kullanılmış akıllı telefon', 'Kutulu ve faturalı cihaz', 'Pil sağlığı yüksek telefon'],
            'service' => ['Aynı gün profesyonel hizmet', 'Garantili usta ve servis desteği', 'Randevulu hızlı çözüm', 'Kurumsal hizmet ekibi'],
            'job' => ['Deneyimli ekip arkadaşı aranıyor', 'Tam zamanlı pozisyon fırsatı', 'Büyüyen ekip için yeni rol', 'Yan hakları güçlü iş ilanı'],
            'pet' => ['Sağlıklı ve bakımlı ilan', 'Aşıları takipli özel ilan', 'Güvenli sahiplendirme ilanı', 'Bakımı yapılmış ilan'],
            'education' => ['Birebir özel ders programı', 'Sınava hazırlık destek paketi', 'Online ve yüz yüze eğitim', 'Deneyimli eğitmenden ders'],
            'industrial' => ['Bakımlı iş ekipmanı', 'Sanayi kullanımına hazır ürün', 'Profesyonel üretim ekipmanı', 'Servis bakımlı makine'],
            'shopping' => ['Temiz kullanılmış ürün', 'Uygun fiyatlı fırsat ürünü', 'Kutulu ve bakımlı ürün', 'Hızlı teslim avantajlı ilan'],
        ];

        $items = $sets[$type] ?? $sets['shopping'];
        return $categoryTitle . ' - ' . $items[($index - 1) % count($items)] . ' #' . $index;
    }

    private function descriptionFor(string $categoryTitle, string $city, string $district): string
    {
        return "$city / $district konumunda $categoryTitle kategorisine uygun, fotoğrafları ve bilgileri özenle hazırlanmış demo ilandır. Kategoriye uygun özellikler ve gerçekçi fiyatlandırma ile vitrin doluluğu için oluşturulmuştur.";
    }

    private function priceFor(string $type, int $index): int
    {
        $ranges = [
            'real_estate' => [1450000, 12500000],
            'vehicle' => [420000, 3850000],
            'vehicle_part' => [850, 180000],
            'phone' => [6500, 56000],
            'service' => [1200, 45000],
            'job' => [22000, 85000],
            'pet' => [750, 28000],
            'education' => [600, 18000],
            'industrial' => [35000, 1250000],
            'shopping' => [350, 95000],
        ];

        [$min, $max] = $ranges[$type] ?? $ranges['shopping'];
        return (int) round($min + (($max - $min) / 10) * (($index - 1) % 10), -2);
    }

    private function columnsFor(string $type, int $index): array
    {
        $base = [
            'brand' => '', 'model' => '', 'year' => '', 'fuel' => '', 'gear' => '', 'km' => '',
            'm2_gross' => '', 'm2_net' => '', 'room_count' => '', 'building_age' => '', 'floor_location' => '', 'heating' => '', 'furnished' => '', 'balcony' => '',
            'zoning_status' => '', 'ada_no' => '', 'parsel_no' => '', 'period' => '', 'title_deed_status' => '', 'credit_suitable' => '', 'swap' => '',
            'star_count' => '', 'bed_count' => '', 'floor_count' => '', 'open_area' => '', 'closed_area' => '', 'ground_survey' => '', 'building_status' => '',
        ];

        if ($type === 'vehicle') {
            $brands = ['Renault', 'Toyota', 'BMW', 'Mercedes-Benz', 'Fiat', 'Volkswagen', 'Honda', 'Opel', 'Audi', 'Hyundai'];
            $models = ['Clio', 'Corolla', '3 Serisi', 'C Serisi', 'Egea', 'Golf', 'Civic', 'Astra', 'A3', 'i20'];
            return array_merge($base, [
                'brand' => $brands[($index - 1) % count($brands)],
                'model' => $models[($index - 1) % count($models)],
                'year' => (string) (2026 - (($index - 1) % 6)),
                'fuel' => $index % 3 === 0 ? 'Dizel' : ($index % 2 === 0 ? 'Benzin & LPG' : 'Benzin'),
                'gear' => $index % 2 === 0 ? 'Otomatik' : 'Manuel',
                'km' => (string) (15000 + ($index * 8500)),
            ]);
        }

        if ($type === 'real_estate') {
            return array_merge($base, [
                'm2_gross' => (string) (85 + ($index * 9)),
                'm2_net' => (string) (70 + ($index * 8)),
                'room_count' => ['1+1', '2+1', '3+1', '4+1'][($index - 1) % 4],
                'building_age' => (string) (($index - 1) % 12),
                'floor_location' => (string) (1 + ($index % 9)),
                'heating' => $index % 2 === 0 ? 'Kombi' : 'Merkezi',
                'furnished' => $index % 3 === 0 ? 'Evet' : 'Hayır',
                'balcony' => $index % 2 === 0 ? 'Var' : 'Yok',
                'credit_suitable' => 'Evet',
                'swap' => 'Hayır',
            ]);
        }

        if ($type === 'industrial') {
            return array_merge($base, [
                'brand' => 'ProMachine',
                'model' => 'Seri ' . $index,
                'year' => (string) (2020 + ($index % 6)),
            ]);
        }

        return $base;
    }

    private function locationFor(string $type, int $index): array
    {
        $cityNames = [
            'real_estate' => ['İstanbul', 'Ankara', 'İzmir', 'Antalya', 'Bursa'],
            'vehicle' => ['İstanbul', 'Bursa', 'Ankara', 'İzmir', 'Kocaeli'],
            'job' => ['İstanbul', 'Ankara', 'İzmir', 'Bursa', 'Antalya'],
            'service' => ['İstanbul', 'Ankara', 'İzmir', 'Antalya', 'Adana'],
            'industrial' => ['Kocaeli', 'Bursa', 'İstanbul', 'Konya', 'Ankara'],
        ];

        $names = $cityNames[$type] ?? ['İstanbul', 'Ankara', 'İzmir', 'Bursa', 'Antalya'];
        $preferred = $names[($index - 1) % count($names)];
        $city = $this->findCity($preferred) ?: $this->firstCity();
        $district = $this->firstDistrict((int) $city['id']);

        return [
            'city_id' => (int) $city['id'],
            'city_name' => $city['title'],
            'district_id' => (int) ($district['id'] ?? 0),
            'district_name' => $district['title'] ?? '',
        ];
    }

    private function imagesFor(string $type, int $categoryId, int $index): array
    {
        $query = $this->imageQueryFor($type);
        $images = [];

        for ($i = 0; $i < 4; $i++) {
            $lock = abs(($categoryId * 1000) + ($index * 11) + ($i * 137));
            $images[] = "https://loremflickr.com/900/650/$query?lock=$lock";
        }

        return $images;
    }

    private function imageQueryFor(string $type): string
    {
        $queries = [
            'real_estate' => 'apartment,interior,home',
            'vehicle' => 'car,automobile',
            'vehicle_part' => 'auto,parts,engine',
            'phone' => 'smartphone,iphone',
            'shopping' => 'product,shopping',
            'service' => 'repair,tools,service',
            'job' => 'office,business',
            'pet' => 'pet,cat,dog',
            'education' => 'classroom,school',
            'industrial' => 'machine,industry',
        ];

        return $queries[$type] ?? $queries['shopping'];
    }

    private function demoUserId(): int
    {
        $email = 'demo@sahibinden.test';
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $existing = $stmt->fetchColumn();

        if ($existing) {
            return (int) $existing;
        }

        $stmt = $this->pdo->prepare('INSERT INTO users (first_name, last_name, email, phone, password, verification_code, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(['Demo', 'Satıcı', $email, '0555 000 00 00', password_hash('Demo123!', PASSWORD_DEFAULT), '000000', 1]);
        return (int) $this->pdo->lastInsertId();
    }

    private function countActiveListings(int $categoryId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM listings WHERE category_id = ? AND status = 1');
        $stmt->execute([$categoryId]);
        return (int) $stmt->fetchColumn();
    }

    private function findCity(string $name): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, title FROM cities WHERE title = ? LIMIT 1');
        $stmt->execute([$name]);
        $city = $stmt->fetch(PDO::FETCH_ASSOC);
        return $city ?: null;
    }

    private function firstCity(): array
    {
        return $this->pdo->query('SELECT id, title FROM cities ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: ['id' => 0, 'title' => ''];
    }

    private function firstDistrict(int $cityId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, title FROM districts WHERE city_id = ? ORDER BY id ASC LIMIT 1');
        $stmt->execute([$cityId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => 0, 'title' => ''];
    }

    private function ensureTables(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS listing_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            image_url TEXT NOT NULL,
            is_main TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_listing_images_listing_id (listing_id)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    private function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    private function contains(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (strpos($haystack, $this->lower($needle)) !== false) {
                return true;
            }
        }

        return false;
    }
}
