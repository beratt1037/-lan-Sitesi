<?php

namespace App\Controllers;

use PDO;
use PDOException;
use Throwable;

class ListingController extends Controller
{
    public function create()
    {
        $this->requireUser();

        $pdo = $this->pdo();
        $currentCategoryId = max(0, (int) ($_GET['cat_id'] ?? 0));
        $subCategories = $this->subCategories($pdo, $currentCategoryId);
        $categoryPath = $currentCategoryId > 0 ? $this->categoryPath($pdo, $currentCategoryId) : [];
        $currentCategory = $categoryPath ? $categoryPath[count($categoryPath) - 1] : null;
        $showForm = $currentCategoryId > 0 && $currentCategory && count($subCategories) === 0;
        $fieldGroups = $showForm ? $this->fieldGroupsFor($categoryPath) : [];
        $cities = $showForm ? $pdo->query("SELECT * FROM cities ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC) : [];
        $mobileUploadToken = $showForm ? $this->createMobileUploadToken((int) ($_SESSION['user_id'] ?? 0)) : '';
        $mobileUploadUrl = $mobileUploadToken !== '' ? $this->absoluteUrl('mobil-fotograf-yukle?token=' . urlencode($mobileUploadToken)) : '';
        $error = '';

        if ($showForm && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $error = $this->store($pdo, $currentCategoryId, $fieldGroups);
        }

        $this->view('listing/create', [
            'currentCategoryId' => $currentCategoryId,
            'subCategories' => $subCategories,
            'categoryPath' => $categoryPath,
            'currentCategory' => $currentCategory,
            'showForm' => $showForm,
            'fieldGroups' => $fieldGroups,
            'cities' => $cities,
            'error' => $error,
            'mobileUploadToken' => $mobileUploadToken,
            'mobileUploadUrl' => $mobileUploadUrl,
        ]);
    }

    public function mobileUpload(): void
    {
        $token = preg_replace('/[^a-f0-9]/', '', strtolower((string) ($_GET['token'] ?? $_POST['token'] ?? '')));
        $data = $this->readMobileUploadData($token);
        $message = '';
        $messageType = '';

        if (!$data) {
            http_response_code(404);
            echo 'Geçersiz veya süresi dolmuş fotoğraf yükleme bağlantısı.';
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $saved = $this->saveMobileUploadFiles($token, $data);
            $message = $saved > 0
                ? $saved . ' fotoğraf bilgisayardaki ilan formuna gönderildi.'
                : 'Fotoğraf yüklenemedi. JPG, PNG veya WEBP seçtiğinizden emin olun.';
            $messageType = $saved > 0 ? 'success' : 'error';
        }

        $count = count($this->readMobileUploadData($token)['images'] ?? []);
        $safeToken = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $messageClass = htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8');

        echo <<<HTML
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telefondan Fotoğraf Yükle | BeratToraman</title>
    <style>
        * { box-sizing: border-box; }
        body { background: #f3f5f8; color: #1f2937; font-family: Arial, sans-serif; margin: 0; padding: 18px; }
        main { background: #fff; border: 1px solid #dce3ee; border-radius: 10px; margin: 0 auto; max-width: 520px; padding: 22px; }
        h1 { font-size: 24px; margin: 0 0 8px; }
        p { color: #667085; line-height: 1.5; }
        label { border: 2px dashed #b9c7d8; border-radius: 10px; display: grid; gap: 10px; margin: 18px 0; padding: 28px 18px; text-align: center; }
        input { width: 100%; }
        button { background: #ffd200; border: 0; border-radius: 7px; color: #172033; font: inherit; font-weight: 900; min-height: 48px; width: 100%; }
        .notice { border-radius: 7px; font-weight: 800; margin: 14px 0; padding: 12px; }
        .notice.success { background: #e8f6ee; color: #116329; }
        .notice.error { background: #fff0f0; color: #b42318; }
        .count { background: #edf6ff; border-radius: 999px; color: #0b63ce; display: inline-flex; font-weight: 900; padding: 8px 12px; }
    </style>
</head>
<body>
<main>
    <h1>Fotoğrafları telefondan ekle</h1>
    <p>Galerinizden fotoğrafları seçip yükleyin. Yüklenen fotoğraflar bilgisayardaki açık ilan formuna otomatik düşer.</p>
    <span class="count">Yüklenen fotoğraf: {$count}</span>
HTML;

        if ($message !== '') {
            echo "<div class=\"notice {$messageClass}\">{$safeMessage}</div>";
        }

        echo <<<HTML
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="token" value="{$safeToken}">
        <label>
            <strong>Galeriden fotoğraf seç</strong>
            <input type="file" name="images[]" accept="image/*" multiple required>
        </label>
        <button type="submit">Bilgisayardaki ilana gönder</button>
    </form>
</main>
</body>
</html>
HTML;
    }

    public function mobileUploadStatus(): void
    {
        $token = preg_replace('/[^a-f0-9]/', '', strtolower((string) ($_GET['token'] ?? '')));
        $data = $this->readMobileUploadData($token);

        header('Content-Type: application/json; charset=UTF-8');
        if (!$data) {
            echo json_encode(['ok' => false, 'images' => []], JSON_UNESCAPED_UNICODE);
            return;
        }

        $images = [];
        foreach (($data['images'] ?? []) as $image) {
            $file = basename((string) $image);
            if ($file !== '' && is_file(base_path('uploads/' . $file))) {
                $images[] = [
                    'file' => $file,
                    'url' => '/uploads/' . rawurlencode($file),
                ];
            }
        }

        echo json_encode(['ok' => true, 'images' => $images], JSON_UNESCAPED_UNICODE);
    }

    private function store(PDO $pdo, int $categoryId, array $fieldGroups): string
    {
        $title = trim($_POST['title'] ?? '');
        $price = (float) str_replace(',', '.', (string) ($_POST['price'] ?? 0));
        $cityId = (int) ($_POST['city_id'] ?? 0);
        $districtId = (int) ($_POST['district_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $details = is_array($_POST['details'] ?? null) ? $_POST['details'] : [];

        if ($title === '' || $price <= 0 || $cityId <= 0 || $districtId <= 0) {
            return 'Lütfen ilan başlığı, fiyat, il ve ilçe alanlarını doldurun.';
        }

        $columns = $this->listingColumnValues($details);
        $detailRows = $this->detailRows($fieldGroups, $details);

        try {
            $pdo->beginTransaction();
            $this->ensureDetailsTable($pdo);

            $sql = "INSERT INTO listings (
                user_id, category_id, city_id, district_id, title, description, price,
                brand, model, year, fuel, gear, km,
                m2_gross, m2_net, room_count, building_age, floor_location, heating, furnished, balcony,
                zoning_status, ada_no, parsel_no, period, title_deed_status, credit_suitable, swap,
                star_count, bed_count, floor_count, open_area, closed_area, ground_survey, building_status, image_url, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', 0)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_SESSION['user_id'],
                $categoryId,
                $cityId,
                $districtId,
                $title,
                $description,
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
            ]);

            $listingId = (int) $pdo->lastInsertId();
            $this->storeDetails($pdo, $listingId, $detailRows);
            $this->storeImages($pdo, $listingId);

            $pdo->commit();
            $this->redirect('ilan-detay?id=' . $listingId);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            return 'İlan kaydedilemedi: ' . $e->getMessage();
        }

        return '';
    }

    private function listingColumnValues(array $details): array
    {
        return [
            'brand' => trim((string) ($details['brand'] ?? '')),
            'model' => trim((string) ($details['model'] ?? '')),
            'year' => (int) ($details['year'] ?? 0),
            'fuel' => trim((string) ($details['fuel'] ?? '')),
            'gear' => trim((string) ($details['gear'] ?? '')),
            'km' => (int) ($details['km'] ?? 0),
            'm2_gross' => (int) ($details['m2_gross'] ?? 0),
            'm2_net' => (int) ($details['m2_net'] ?? 0),
            'room_count' => trim((string) ($details['room_count'] ?? '')),
            'building_age' => trim((string) ($details['building_age'] ?? '')),
            'floor_location' => trim((string) ($details['floor_location'] ?? '')),
            'heating' => trim((string) ($details['heating'] ?? '')),
            'furnished' => isset($details['furnished']) ? 1 : 0,
            'balcony' => isset($details['balcony']) ? 1 : 0,
            'zoning_status' => trim((string) ($details['zoning_status'] ?? '')),
            'ada_no' => trim((string) ($details['ada_no'] ?? '')),
            'parsel_no' => trim((string) ($details['parsel_no'] ?? '')),
            'period' => trim((string) ($details['period'] ?? '')),
            'title_deed_status' => trim((string) ($details['title_deed_status'] ?? '')),
            'credit_suitable' => isset($details['credit_suitable']) ? 1 : 0,
            'swap' => isset($details['swap']) ? 1 : 0,
            'star_count' => trim((string) ($details['star_count'] ?? '')),
            'bed_count' => (int) ($details['bed_count'] ?? 0),
            'floor_count' => (int) ($details['floor_count'] ?? 0),
            'open_area' => (int) ($details['open_area'] ?? 0),
            'closed_area' => (int) ($details['closed_area'] ?? 0),
            'ground_survey' => isset($details['ground_survey']) ? 1 : 0,
            'building_status' => trim((string) ($details['building_status'] ?? '')),
        ];
    }

    private function detailRows(array $fieldGroups, array $postedDetails): array
    {
        $rows = [];
        $order = 1;

        foreach ($this->flattenFields($fieldGroups) as $field) {
            $key = $field['key'];
            $value = $this->fieldValue($field, $postedDetails);

            if ($value === '') {
                continue;
            }

            $rows[] = [
                'key' => $key,
                'label' => $field['label'],
                'value' => $value,
                'order' => $order++,
            ];
        }

        return $rows;
    }

    private function fieldValue(array $field, array $postedDetails): string
    {
        if (($field['type'] ?? 'text') === 'checkbox') {
            return isset($postedDetails[$field['key']]) ? 'Evet' : '';
        }

        $value = $postedDetails[$field['key']] ?? '';
        if (is_array($value)) {
            $value = implode(', ', array_filter(array_map('trim', $value)));
        }

        return trim((string) $value);
    }

    private function storeDetails(PDO $pdo, int $listingId, array $detailRows): void
    {
        if (!$detailRows) {
            return;
        }

        $stmt = $pdo->prepare("INSERT INTO listing_details (listing_id, field_key, field_label, field_value, sort_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($detailRows as $row) {
            $stmt->execute([$listingId, $row['key'], $row['label'], $row['value'], $row['order']]);
        }
    }

    private function storeImages(PDO $pdo, int $listingId): void
    {
        $uploadDir = base_path('uploads');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $savedCount = 0;

        if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
            $totalFiles = count($_FILES['images']['name']);

            for ($i = 0; $i < $totalFiles; $i++) {
                if (($_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }

                $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) {
                    continue;
                }

                $newName = uniqid('ilan_', true) . '_' . $i . '.' . $ext;
                $target = $uploadDir . DIRECTORY_SEPARATOR . $newName;

                if (!move_uploaded_file($_FILES['images']['tmp_name'][$i], $target)) {
                    continue;
                }

                $this->attachListingImage($pdo, $listingId, $newName, $savedCount);
            }
        }

        $mobileImages = array_unique(array_map('basename', (array) ($_POST['mobile_images'] ?? [])));
        foreach ($mobileImages as $image) {
            $ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true) || !is_file($uploadDir . DIRECTORY_SEPARATOR . $image)) {
                continue;
            }

            $this->attachListingImage($pdo, $listingId, $image, $savedCount);
        }
    }

    private function attachListingImage(PDO $pdo, int $listingId, string $image, int &$savedCount): void
    {
        $isMain = $savedCount === 0 ? 1 : 0;
        $pdo->prepare("INSERT INTO listing_images (listing_id, image_url, is_main) VALUES (?, ?, ?)")->execute([$listingId, $image, $isMain]);

        if ($isMain) {
            $pdo->prepare("UPDATE listings SET image_url = ? WHERE id = ?")->execute([$image, $listingId]);
        }

        $savedCount++;
    }

    private function ensureDetailsTable(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS listing_details (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            field_key VARCHAR(100) NOT NULL,
            field_label VARCHAR(150) NOT NULL,
            field_value TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_listing_details_listing_id (listing_id)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    private function createMobileUploadToken(int $userId): string
    {
        $dir = $this->mobileUploadDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $token = bin2hex(random_bytes(16));
        $this->writeMobileUploadData($token, [
            'user_id' => $userId,
            'images' => [],
            'created_at' => time(),
        ]);

        return $token;
    }

    private function mobileUploadDir(): string
    {
        return base_path('storage/mobile-uploads');
    }

    private function mobileUploadPath(string $token): string
    {
        return $this->mobileUploadDir() . DIRECTORY_SEPARATOR . $token . '.json';
    }

    private function readMobileUploadData(string $token): ?array
    {
        if ($token === '' || strlen($token) !== 32) {
            return null;
        }

        $path = $this->mobileUploadPath($token);
        if (!is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            return null;
        }

        return $data;
    }

    private function writeMobileUploadData(string $token, array $data): void
    {
        $dir = $this->mobileUploadDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        file_put_contents($this->mobileUploadPath($token), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    private function saveMobileUploadFiles(string $token, array $data): int
    {
        if (empty($_FILES['images']) || !is_array($_FILES['images']['name'])) {
            return 0;
        }

        $uploadDir = base_path('uploads');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $images = array_values(array_filter((array) ($data['images'] ?? [])));
        $saved = 0;
        $totalFiles = count($_FILES['images']['name']);

        for ($i = 0; $i < $totalFiles; $i++) {
            if (($_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }

            $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                continue;
            }

            $newName = 'mobile_' . substr($token, 0, 10) . '_' . uniqid('', true) . '.' . $ext;
            if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $uploadDir . DIRECTORY_SEPARATOR . $newName)) {
                $images[] = $newName;
                $saved++;
            }
        }

        $data['images'] = array_values(array_unique($images));
        $data['updated_at'] = time();
        $this->writeMobileUploadData($token, $data);

        return $saved;
    }

    private function absoluteUrl(string $path): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        return $scheme . '://' . $host . '/' . ltrim($path, '/');
    }

    private function subCategories(PDO $pdo, int $parentId): array
    {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id = ? ORDER BY title ASC");
        $stmt->execute([$parentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function categoryPath(PDO $pdo, int $categoryId): array
    {
        $path = [];
        $currentId = $categoryId;

        while ($currentId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->execute([$currentId]);
            $category = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$category) {
                break;
            }

            array_unshift($path, $category);
            $currentId = (int) $category['parent_id'];
        }

        return $path;
    }

    private function fieldGroupsFor(array $categoryPath): array
    {
        $rootTitle = $categoryPath[0]['title'] ?? '';
        $fullTitle = implode(' ', array_column($categoryPath, 'title'));
        $rootSlug = $this->slug($rootTitle);
        $fullSlug = $this->slug($fullTitle);

        if ($this->containsAny($rootSlug, ['emlak'])) {
            return $this->realEstateFields($fullSlug);
        }

        if ($this->containsAny($rootSlug, ['vasita'])) {
            return $this->vehicleFields($fullSlug);
        }

        if ($this->containsAny($rootSlug, ['yedek-parca', 'aksesuar', 'donanim'])) {
            return $this->sparePartFields();
        }

        if ($this->containsAny($rootSlug, ['ikinci-el', 'sifir-alisveris'])) {
            return $this->shoppingFields($fullSlug);
        }

        if ($this->containsAny($rootSlug, ['ustalar', 'hizmetler'])) {
            return $this->serviceFields();
        }

        if ($this->containsAny($rootSlug, ['yenilenmis-cihazlar'])) {
            return $this->refurbishedDeviceFields();
        }

        if ($this->containsAny($rootSlug, ['ozel-ders'])) {
            return $this->lessonFields();
        }

        if ($this->containsAny($rootSlug, ['is-ilanlari'])) {
            return $this->jobFields();
        }

        if ($this->containsAny($rootSlug, ['is-makineleri', 'sanayi'])) {
            return $this->machineryFields();
        }

        if ($this->containsAny($rootSlug, ['hayvanlar'])) {
            return $this->petFields();
        }

        if ($this->containsAny($rootSlug, ['yardimci-arayanlar'])) {
            return $this->helperFields();
        }

        return $this->genericProductFields();
    }

    private function realEstateFields(string $fullSlug): array
    {
        if ($this->containsAny($fullSlug, ['arsa', 'tarla', 'bahce'])) {
            return [
                $this->group('Arsa Bilgileri', [
                    $this->field('m2_gross', 'm²', 'number'),
                    $this->field('zoning_status', 'İmar Durumu', 'select', ['Konut', 'Ticari', 'Sanayi', 'Tarla', 'Bağ & Bahçe', 'Plansız']),
                    $this->field('ada_no', 'Ada No'),
                    $this->field('parsel_no', 'Parsel No'),
                    $this->field('title_deed_status', 'Tapu Durumu', 'select', ['Müstakil Tapulu', 'Hisseli Tapu', 'Tahsis', 'Zilliyet']),
                    $this->field('ground_survey', 'Zemin Etüdü Var', 'checkbox'),
                    $this->field('credit_suitable', 'Krediye Uygun', 'checkbox'),
                    $this->field('swap', 'Takas Olur', 'checkbox'),
                ]),
            ];
        }

        if ($this->containsAny($fullSlug, ['devre-mulk', 'devremulk'])) {
            return [
                $this->group('Devre Mülk Bilgileri', [
                    $this->field('period', 'Dönem', 'select', ['Yaz', 'Kış', 'Bahar', 'Tüm Yıl']),
                    $this->field('m2_gross', 'm²', 'number'),
                    $this->field('room_count', 'Oda Sayısı', 'select', ['1+0', '1+1', '2+1', '3+1', '4+1']),
                    $this->field('bed_count', 'Yatak Kapasitesi', 'number'),
                    $this->field('heating', 'Isıtma', 'select', ['Klima', 'Merkezi', 'Kombi', 'Yok']),
                    $this->field('furnished', 'Eşyalı', 'checkbox'),
                    $this->field('title_deed_status', 'Tapu Durumu', 'select', ['Kat Mülkiyetli', 'Kat İrtifaklı', 'Devre Mülk Tapulu']),
                ]),
            ];
        }

        if ($this->containsAny($fullSlug, ['turistik', 'otel', 'pansiyon', 'apart'])) {
            return [
                $this->group('Turistik Tesis Bilgileri', [
                    $this->field('star_count', 'Yıldız Sayısı', 'select', ['Butik', '1 Yıldız', '2 Yıldız', '3 Yıldız', '4 Yıldız', '5 Yıldız']),
                    $this->field('room_count', 'Oda Sayısı', 'number'),
                    $this->field('bed_count', 'Yatak Kapasitesi', 'number'),
                    $this->field('open_area', 'Açık Alan m²', 'number'),
                    $this->field('closed_area', 'Kapalı Alan m²', 'number'),
                    $this->field('building_status', 'Tesis Durumu', 'select', ['Faal', 'Sezonluk', 'Tadilat Gerekli', 'Yeni']),
                ]),
            ];
        }

        return [
            $this->group('Konut / İş Yeri Bilgileri', [
                $this->field('m2_gross', 'm² Brüt', 'number'),
                $this->field('m2_net', 'm² Net', 'number'),
                $this->field('room_count', 'Oda Sayısı', 'select', ['Stüdyo', '1+0', '1+1', '2+1', '3+1', '4+1', '5+1 ve üzeri']),
                $this->field('building_age', 'Bina Yaşı', 'select', ['0', '1-5', '6-10', '11-15', '16-20', '21 ve üzeri']),
                $this->field('floor_location', 'Bulunduğu Kat'),
                $this->field('floor_count', 'Kat Sayısı', 'number'),
                $this->field('heating', 'Isıtma', 'select', ['Kombi', 'Merkezi', 'Klima', 'Yerden Isıtma', 'Soba', 'Yok']),
                $this->field('furnished', 'Eşyalı', 'checkbox'),
                $this->field('balcony', 'Balkon', 'checkbox'),
                $this->field('credit_suitable', 'Krediye Uygun', 'checkbox'),
                $this->field('swap', 'Takas Olur', 'checkbox'),
            ]),
        ];
    }

    private function vehicleFields(string $fullSlug): array
    {
        if ($this->containsAny($fullSlug, ['deniz'])) {
            return [
                $this->group('Deniz Aracı Bilgileri', [
                    $this->field('brand', 'Marka'),
                    $this->field('model', 'Model'),
                    $this->field('year', 'Üretim Yılı', 'number'),
                    $this->field('fuel', 'Yakıt', 'select', ['Benzin', 'Dizel', 'Elektrik', 'Hibrit']),
                    $this->field('engine_power', 'Motor Gücü'),
                    $this->field('length', 'Uzunluk'),
                    $this->field('building_status', 'Durum', 'select', ['Sıfır', 'İkinci El', 'Bakımlı', 'Hasarlı']),
                ]),
            ];
        }

        if ($this->containsAny($fullSlug, ['kiralik'])) {
            return [
                $this->group('Kiralık Araç Bilgileri', [
                    $this->field('brand', 'Marka'),
                    $this->field('model', 'Model'),
                    $this->field('year', 'Yıl', 'number'),
                    $this->field('fuel', 'Yakıt', 'select', ['Benzin', 'Dizel', 'Elektrik', 'Hibrit', 'LPG']),
                    $this->field('gear', 'Vites', 'select', ['Otomatik', 'Manuel', 'Yarı Otomatik']),
                    $this->field('rental_period', 'Kiralama Tipi', 'select', ['Günlük', 'Haftalık', 'Aylık', 'Uzun Dönem']),
                    $this->field('deposit', 'Depozito'),
                    $this->field('km_limit', 'Kilometre Sınırı'),
                ]),
            ];
        }

        return [
            $this->group('Araç Bilgileri', [
                $this->field('brand', 'Marka'),
                $this->field('model', 'Model'),
                $this->field('year', 'Yıl', 'number'),
                $this->field('km', 'Kilometre', 'number'),
                $this->field('fuel', 'Yakıt', 'select', ['Benzin', 'Dizel', 'LPG', 'Benzin & LPG', 'Elektrik', 'Hibrit']),
                $this->field('gear', 'Vites', 'select', ['Otomatik', 'Manuel', 'Yarı Otomatik']),
                $this->field('body_type', 'Kasa Tipi', 'select', ['Sedan', 'Hatchback', 'SUV', 'Station Wagon', 'Coupe', 'Panelvan']),
                $this->field('engine_power', 'Motor Gücü'),
            ]),
        ];
    }

    private function sparePartFields(): array
    {
        return [
            $this->group('Parça Bilgileri', [
                $this->field('brand', 'Marka'),
                $this->field('model', 'Uyumlu Model'),
                $this->field('part_type', 'Parça Tipi'),
                $this->field('building_status', 'Durum', 'select', ['Sıfır', 'İkinci El', 'Yenilenmiş']),
                $this->field('warranty', 'Garanti Durumu', 'select', ['Var', 'Yok']),
                $this->field('cargo', 'Kargo', 'select', ['Alıcı Öder', 'Satıcı Öder', 'Elden Teslim']),
            ]),
        ];
    }

    private function shoppingFields(string $fullSlug): array
    {
        $groupTitle = $this->containsAny($fullSlug, ['telefon', 'bilgisayar', 'elektronik']) ? 'Cihaz Bilgileri' : 'Ürün Bilgileri';

        return [
            $this->group($groupTitle, [
                $this->field('brand', 'Marka'),
                $this->field('model', 'Model'),
                $this->field('building_status', 'Durum', 'select', ['Sıfır', 'İkinci El', 'Az Kullanılmış', 'Yenilenmiş']),
                $this->field('warranty', 'Garanti', 'select', ['Var', 'Yok']),
                $this->field('invoice', 'Fatura', 'select', ['Var', 'Yok']),
                $this->field('cargo', 'Teslimat', 'select', ['Kargo', 'Elden Teslim', 'Kargo veya Elden']),
            ]),
        ];
    }

    private function refurbishedDeviceFields(): array
    {
        return [
            $this->group('Yenilenmiş Cihaz Bilgileri', [
                $this->field('brand', 'Marka'),
                $this->field('model', 'Model'),
                $this->field('storage', 'Hafıza'),
                $this->field('battery_health', 'Pil Sağlığı'),
                $this->field('building_status', 'Kozmetik Durum', 'select', ['Çok İyi', 'İyi', 'Orta']),
                $this->field('warranty', 'Garanti Süresi'),
            ]),
        ];
    }

    private function serviceFields(): array
    {
        return [
            $this->group('Hizmet Bilgileri', [
                $this->field('service_type', 'Hizmet Türü'),
                $this->field('experience', 'Tecrübe'),
                $this->field('service_area', 'Hizmet Verilen Bölge'),
                $this->field('availability', 'Uygunluk', 'select', ['Hafta içi', 'Hafta sonu', '7/24', 'Randevulu']),
                $this->field('warranty', 'İşçilik Garantisi', 'select', ['Var', 'Yok']),
            ]),
        ];
    }

    private function lessonFields(): array
    {
        return [
            $this->group('Ders Bilgileri', [
                $this->field('subject', 'Ders / Alan'),
                $this->field('level', 'Seviye', 'select', ['İlkokul', 'Ortaokul', 'Lise', 'Üniversite', 'Yetişkin']),
                $this->field('lesson_type', 'Ders Tipi', 'select', ['Yüz yüze', 'Online', 'Yüz yüze veya Online']),
                $this->field('experience', 'Tecrübe'),
                $this->field('duration', 'Ders Süresi'),
            ]),
        ];
    }

    private function jobFields(): array
    {
        return [
            $this->group('İş İlanı Bilgileri', [
                $this->field('position', 'Pozisyon'),
                $this->field('work_type', 'Çalışma Şekli', 'select', ['Tam Zamanlı', 'Yarı Zamanlı', 'Dönemsel', 'Uzaktan', 'Hibrit']),
                $this->field('experience', 'Deneyim', 'select', ['Deneyimsiz', '1-3 Yıl', '3-5 Yıl', '5 Yıl ve üzeri']),
                $this->field('education', 'Eğitim Seviyesi'),
                $this->field('salary', 'Maaş Aralığı'),
            ]),
        ];
    }

    private function machineryFields(): array
    {
        return [
            $this->group('Makine / Sanayi Bilgileri', [
                $this->field('brand', 'Marka'),
                $this->field('model', 'Model'),
                $this->field('year', 'Üretim Yılı', 'number'),
                $this->field('fuel', 'Yakıt / Enerji', 'select', ['Dizel', 'Benzin', 'Elektrik', 'Hidrolik', 'Diğer']),
                $this->field('working_hours', 'Çalışma Saati'),
                $this->field('capacity', 'Kapasite'),
                $this->field('building_status', 'Durum', 'select', ['Sıfır', 'İkinci El', 'Bakımlı', 'Revizyonlu']),
            ]),
        ];
    }

    private function petFields(): array
    {
        return [
            $this->group('Hayvan Bilgileri', [
                $this->field('species', 'Tür'),
                $this->field('breed', 'Irk'),
                $this->field('age', 'Yaş'),
                $this->field('gender', 'Cinsiyet', 'select', ['Erkek', 'Dişi', 'Bilinmiyor']),
                $this->field('vaccination', 'Aşı Durumu', 'select', ['Tam', 'Eksik', 'Bilinmiyor']),
                $this->field('pedigree', 'Şecere', 'select', ['Var', 'Yok']),
            ]),
        ];
    }

    private function helperFields(): array
    {
        return [
            $this->group('Yardımcı Arayan Bilgileri', [
                $this->field('work_type', 'İş Türü'),
                $this->field('schedule', 'Çalışma Günleri'),
                $this->field('experience', 'Deneyim Beklentisi'),
                $this->field('salary', 'Ücret Aralığı'),
                $this->field('live_in', 'Yatılı', 'checkbox'),
            ]),
        ];
    }

    private function genericProductFields(): array
    {
        return [
            $this->group('İlan Detayları', [
                $this->field('brand', 'Marka'),
                $this->field('model', 'Model'),
                $this->field('building_status', 'Durum', 'select', ['Sıfır', 'İkinci El', 'Az Kullanılmış']),
                $this->field('warranty', 'Garanti', 'select', ['Var', 'Yok']),
            ]),
        ];
    }

    private function group(string $title, array $fields): array
    {
        return ['title' => $title, 'fields' => $fields];
    }

    private function field(string $key, string $label, string $type = 'text', array $options = [], string $placeholder = ''): array
    {
        return compact('key', 'label', 'type', 'options', 'placeholder');
    }

    private function flattenFields(array $groups): array
    {
        $fields = [];
        foreach ($groups as $group) {
            foreach ($group['fields'] as $field) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    private function containsAny(string $value, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (strpos($value, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    private function slug(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = strtr($value, [
            'ç' => 'c',
            'ğ' => 'g',
            'ı' => 'i',
            'i̇' => 'i',
            'ö' => 'o',
            'ş' => 's',
            'ü' => 'u',
            'â' => 'a',
            'î' => 'i',
            'û' => 'u',
        ]);
        $value = preg_replace('/[^a-z0-9]+/u', '-', $value);
        return trim($value, '-');
    }
}
