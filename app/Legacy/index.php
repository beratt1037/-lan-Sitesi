<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db.php';

function categoryTreeIds($categories, $parentId) {
    $ids = [$parentId];
    foreach ($categories as $cat) {
        if ((int)$cat['parent_id'] === (int)$parentId) {
            $ids[] = $cat['id'];
            $ids = array_merge($ids, categoryTreeIds($categories, (int)$cat['id']));
        }
    }
    return array_values(array_unique(array_map('intval', $ids)));
}

function listingImage($listing) {
    $resolve = static function ($image) {
        $image = trim((string)$image);
        if ($image === '') {
            return '';
        }

        if (preg_match('~^https?://~i', $image)) {
            return $image;
        }

        return 'uploads/' . $image;
    };

    if (!empty($listing['image'])) {
        return $resolve($listing['image']);
    }

    if (!empty($listing['image_url'])) {
        return $resolve($listing['image_url']);
    }

    return 'uploads/no-image.jpg';
}

function shortText($text, $length = 22) {
    $text = trim((string)$text);
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $length) {
        return mb_substr($text, 0, $length, 'UTF-8') . '...';
    }

    if (strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }

    return $text;
}

function categoryListingTotal($categories, $directCounts, $parentId) {
    $total = (int)($directCounts[(int)$parentId] ?? 0);

    foreach ($categories as $cat) {
        if ((int)$cat['parent_id'] === (int)$parentId) {
            $total += categoryListingTotal($categories, $directCounts, (int)$cat['id']);
        }
    }

    return $total;
}

function findCategoryIdByWords($categories, $words) {
    foreach ($categories as $cat) {
        $title = function_exists('mb_strtolower') ? mb_strtolower((string)$cat['title'], 'UTF-8') : strtolower((string)$cat['title']);
        foreach ($words as $word) {
            $needle = function_exists('mb_strtolower') ? mb_strtolower($word, 'UTF-8') : strtolower($word);
            $found = function_exists('mb_strpos') ? mb_strpos($title, $needle) : strpos($title, $needle);
            if ($found !== false) {
                return (int)$cat['id'];
            }
        }
    }

    return 0;
}

function listingSearchUrl($categoryId, $search) {
    $query = [];
    if ($categoryId > 0) {
        $query['cat'] = $categoryId;
    }
    if ($search !== '') {
        $query['search'] = $search;
    }

    return '/?' . http_build_query($query);
}

$cities = $pdo->query("SELECT * FROM cities ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);
$allCategories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$catFilter = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$cityFilter = $_GET['city_id'] ?? null;
$districtFilter = $_GET['district_id'] ?? null;
$sort = $_GET['sort'] ?? 'newest';
$autoSeedResult = null;

try {
    $seedLock = base_path('storage/demo-listings-seeded.lock');
    $seedIsFresh = is_file($seedLock) && (time() - filemtime($seedLock) < 600);
    $visibleCount = 0;

    if ($catFilter > 0) {
        $seedTargetIds = categoryTreeIds($allCategories, $catFilter);
        $placeholders = implode(',', array_fill(0, count($seedTargetIds), '?'));
        $seedCountStmt = $pdo->prepare("SELECT COUNT(*) FROM listings WHERE status = 1 AND category_id IN ($placeholders)");
        $seedCountStmt->execute($seedTargetIds);
        $visibleCount = (int)$seedCountStmt->fetchColumn();
    } else {
        $visibleCount = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status = 1")->fetchColumn();
    }

    if (!$seedIsFresh || $visibleCount < 10) {
        $autoSeedResult = (new \App\Support\DemoListingSeeder($pdo))->seed(10);
        @touch($seedLock);
    }
} catch (Throwable $e) {
    $autoSeedResult = ['error' => $e->getMessage()];
}

try {
    $categoryCountRows = $pdo->query("SELECT category_id, COUNT(*) AS total FROM listings WHERE status = 1 GROUP BY category_id")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categoryCountRows = [];
}

$categoryCounts = [];
foreach ($categoryCountRows as $row) {
    $categoryCounts[(int)$row['category_id']] = (int)$row['total'];
}

$sql = "SELECT l.*, c.title as cat_name, city.title as city_name, d.title as district_name
        FROM listings l
        LEFT JOIN categories c ON l.category_id = c.id
        LEFT JOIN cities city ON l.city_id = city.id
        LEFT JOIN districts d ON l.district_id = d.id
        WHERE l.status = 1";
$params = [];

if ($catFilter > 0) {
    $targetIds = categoryTreeIds($allCategories, $catFilter);
    $sql .= " AND l.category_id IN (" . implode(',', array_fill(0, count($targetIds), '?')) . ")";
    $params = array_merge($params, $targetIds);
}

if ($cityFilter) {
    $sql .= " AND l.city_id = ?";
    $params[] = $cityFilter;
}

if ($districtFilter) {
    $sql .= " AND l.district_id = ?";
    $params[] = $districtFilter;
}

if (!empty($_GET['search'])) {
    $search = trim($_GET['search']);
    $conditions = [];

    if (is_numeric($search)) {
        $conditions[] = "l.id = ?";
        $params[] = ((int)$search >= 100000) ? ((int)$search - 100000) : (int)$search;
    }

    $conditions[] = "l.title LIKE ?";
    $conditions[] = "l.description LIKE ?";
    $conditions[] = "city.title LIKE ?";
    $conditions[] = "c.title LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $sql .= " AND (" . implode(' OR ', $conditions) . ")";
}

if ($sort === 'price_asc') {
    $sql .= " ORDER BY l.price ASC, l.is_featured DESC, l.id DESC";
} elseif ($sort === 'price_desc') {
    $sql .= " ORDER BY l.price DESC, l.is_featured DESC, l.id DESC";
} elseif ($sort === 'popular') {
    $sql .= " ORDER BY l.hit DESC, l.is_featured DESC, l.id DESC";
} else {
    $sql .= " ORDER BY l.is_featured DESC, l.id DESC";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $listings = [];
}

$mainCategories = array_values(array_filter($allCategories, function ($cat) {
    return (int)$cat['parent_id'] === 0;
}));

$sidebarColors = ['#f6a623', '#ef3340', '#13a7b5', '#6c63ff', '#8cc63f', '#28a9e0', '#ff7a21', '#48b071'];
$shoppingCategoryId = findCategoryIdByWords($allCategories, ['Alışveriş', 'İkinci El']);
$serviceCategoryId = findCategoryIdByWords($allCategories, ['Hizmet', 'Usta']);
$jobCategoryId = findCategoryIdByWords($allCategories, ['İş İlan']);
$vehicleCategoryId = findCategoryIdByWords($allCategories, ['Vasıta', 'Araç']);
$services = [
    ['icon' => 'fa-chart-line', 'label' => 'Araç Değerleme', 'href' => 'arac-degerleme'],
    ['icon' => 'fa-right-left', 'label' => 'Araç Karşılaştırma', 'href' => 'arac-karsilastirma'],
    ['icon' => 'fa-wrench', 'label' => 'Araç Hasar Sorgulama', 'href' => 'arac-hasar-sorgulama'],
    ['icon' => 'fa-car-side', 'label' => 'Oto Ekspertiz', 'href' => 'oto-ekspertiz'],
    ['icon' => 'fa-percent', 'label' => 'Kredi Teklifleri', 'href' => 'kredi-teklifleri'],
    ['icon' => 'fa-sparkles', 'label' => 'Sıfır Araç Dünyası', 'href' => 'sifir-arac-dunyasi'],
    ['icon' => 'fa-house-chimney', 'label' => 'S-Aracım', 'href' => 's-aracim'],
];
$emlakServices = [
    ['icon' => 'fa-user-group', 'label' => 'Bana Emlakçı Bul', 'href' => 'bana-emlakci-bul'],
    ['icon' => 'fa-chart-simple', 'label' => 'Emlak Endeksi', 'href' => 'emlak-endeksi'],
    ['icon' => 'fa-clipboard-check', 'label' => 'Gayrimenkul Endeksi', 'href' => 'gayrimenkul-endeksi'],
    ['icon' => 'fa-percent', 'label' => 'Kredi Teklifleri', 'href' => 'kredi-teklifleri'],
    ['icon' => 'fa-map', 'label' => 'Emlak Alım Rehberi', 'href' => 'emlak-alim-rehberi'],
    ['icon' => 'fa-map', 'label' => 'Emlak Kiralama Rehberi', 'href' => 'emlak-kiralama-rehberi'],
    ['icon' => 'fa-map', 'label' => 'Emlak Satış Rehberi', 'href' => 'emlak-satis-rehberi'],
];
$popularSearches = [
    ['label' => 'iphone 14', 'href' => listingSearchUrl($shoppingCategoryId, 'iphone 14')],
    ['label' => 'Togg', 'href' => listingSearchUrl($vehicleCategoryId, 'Togg')],
    ['label' => 'Yenilenmiş Telefonlar', 'href' => listingSearchUrl($shoppingCategoryId, 'Yenilenmiş Telefonlar')],
    ['label' => 'Yenilenmiş iPhone 14', 'href' => listingSearchUrl($shoppingCategoryId, 'Yenilenmiş iPhone 14')],
    ['label' => 'Elektrikli Bisiklet', 'href' => listingSearchUrl($shoppingCategoryId, 'Elektrikli Bisiklet')],
    ['label' => 'iphone 15 pro', 'href' => listingSearchUrl($shoppingCategoryId, 'iphone 15 pro')],
    ['label' => 'Bisiklet', 'href' => listingSearchUrl($shoppingCategoryId, 'Bisiklet')],
    ['label' => 'Laptop', 'href' => listingSearchUrl($shoppingCategoryId, 'Laptop')],
    ['label' => 'Oyuncu Koltuğu', 'href' => listingSearchUrl($shoppingCategoryId, 'Oyuncu Koltuğu')],
];
$vehicleSearches = [
    ['label' => 'Renault', 'href' => 'sifir-arac-dunyasi?brand=Renault'],
    ['label' => 'Honda', 'href' => 'sifir-arac-dunyasi?brand=Honda'],
    ['label' => 'BMW', 'href' => 'sifir-arac-dunyasi?brand=BMW'],
    ['label' => 'Opel', 'href' => 'sifir-arac-dunyasi?brand=Opel'],
    ['label' => 'Mercedes-Benz', 'href' => 'sifir-arac-dunyasi?brand=Mercedes-Benz'],
    ['label' => 'Fiat', 'href' => 'sifir-arac-dunyasi?brand=Fiat'],
    ['label' => 'Audi', 'href' => 'sifir-arac-dunyasi?brand=Audi'],
    ['label' => 'Toyota', 'href' => 'sifir-arac-dunyasi?brand=Toyota'],
];
$popularServices = [
    ['label' => 'Boyacı', 'href' => 'hizmetler?service=Boyac%C4%B1'],
    ['label' => 'Evden Eve Nakliye', 'href' => 'hizmetler?service=Evden%20Eve%20Nakliye'],
    ['label' => 'Mantolama', 'href' => 'hizmetler?service=Mantolama'],
    ['label' => 'Su Tesisatı', 'href' => 'hizmetler?service=Su%20Tesisat%C4%B1'],
    ['label' => 'Doğal Gaz Tesisatı', 'href' => 'hizmetler?service=Do%C4%9Fal%20Gaz%20Tesisat%C4%B1'],
    ['label' => 'Periyodik Bakım', 'href' => 'hizmetler?service=Periyodik%20Bak%C4%B1m'],
    ['label' => 'Oto Ekspertiz', 'href' => 'oto-ekspertiz'],
    ['label' => 'Elektrikçi', 'href' => 'hizmetler?service=Elektrik%C3%A7i'],
    ['label' => 'Çilingir', 'href' => 'hizmetler?service=%C3%87ilingir'],
    ['label' => 'Mutfak Yenileme', 'href' => 'hizmetler?service=Mutfak%20Yenileme'],
];
$popularJobs = [
    ['label' => 'Satış Danışmanı', 'href' => 'is-ilanlari?job=Sat%C4%B1%C5%9F%20Dan%C4%B1%C5%9Fman%C4%B1'],
    ['label' => 'Müşteri Hizmetleri', 'href' => 'is-ilanlari?job=M%C3%BC%C5%9Fteri%20Hizmetleri'],
    ['label' => 'Muhasebe Elemanı', 'href' => 'is-ilanlari?job=Muhasebe%20Eleman%C4%B1'],
    ['label' => 'Kurye', 'href' => 'is-ilanlari?job=Kurye'],
    ['label' => 'Garson', 'href' => 'is-ilanlari?job=Garson'],
    ['label' => 'Yazılım Geliştirici', 'href' => 'is-ilanlari?job=Yaz%C4%B1l%C4%B1m%20Geli%C5%9Ftirici'],
    ['label' => 'Depo Personeli', 'href' => 'is-ilanlari?job=Depo%20Personeli'],
    ['label' => 'Grafik Tasarımcı', 'href' => 'is-ilanlari?job=Grafik%20Tasar%C4%B1mc%C4%B1'],
];
$brands = [
    ['label' => 'adidas', 'href' => listingSearchUrl($shoppingCategoryId, 'adidas')],
    ['label' => 'fislibol', 'href' => listingSearchUrl($shoppingCategoryId, 'fislibol')],
    ['label' => 'NIKE', 'href' => listingSearchUrl($shoppingCategoryId, 'NIKE')],
    ['label' => 'mi', 'href' => listingSearchUrl($shoppingCategoryId, 'mi')],
    ['label' => 'dyson', 'href' => listingSearchUrl($shoppingCategoryId, 'dyson')],
    ['label' => 'IKEA', 'href' => listingSearchUrl($shoppingCategoryId, 'IKEA')],
    ['label' => 'ROLEX', 'href' => listingSearchUrl($shoppingCategoryId, 'ROLEX')],
    ['label' => 'Hot Wheels', 'href' => listingSearchUrl($shoppingCategoryId, 'Hot Wheels')],
    ['label' => 'SEIKO', 'href' => listingSearchUrl($shoppingCategoryId, 'SEIKO')],
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BeratToraman - İlan ve Alışveriş Platformu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/home.css?v=8">
</head>
<body>
<header class="site-topbar">
    <div class="topbar-inner">
        <a href="/" class="brand">BeratToraman</a>
        <form action="/" method="GET" class="top-search">
            <input type="text" name="search" placeholder="Kelime, ilan no veya mağaza adı ile ara" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <nav class="top-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="mesajlar" class="top-icon-action" title="Mesajlar" aria-label="Mesajlar"><i class="fa-solid fa-message"></i></a>
                <a href="bildirimler" class="top-icon-action" title="Bildirimler" aria-label="Bildirimler"><i class="fa-solid fa-bell"></i></a>
                <div class="dropdown">
                    <button type="button" onclick="toggleUserMenu()" class="user-button">
                        <i class="fa-solid fa-user"></i>
                        <?= htmlspecialchars($_SESSION['user_name'] ?? 'Kullanıcı') ?>
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <div id="userDropdown" class="dropdown-menu">
                        <a href="bana-ozel-ozet"><i class="fa-solid fa-file-invoice"></i> Bana Özel Özet</a>
                        <a href="ilanlarim"><i class="fa-solid fa-tags"></i> İlanlarım</a>
                        <a href="favorilerim"><i class="fa-solid fa-heart"></i> Favoriler</a>
                        <a href="sepetim"><i class="fa-solid fa-cart-shopping"></i> Sepetim</a>
                        <a href="s-aracim"><i class="fa-solid fa-car"></i> S-ARACIM</a>
                        <a href="alim-islemlerim"><i class="fa-solid fa-arrow-turn-down"></i> Alım İşlemlerim</a>
                        <a href="satis-islemlerim"><i class="fa-solid fa-arrow-turn-up"></i> Satış İşlemlerim</a>
                        <a href="profil"><i class="fa-solid fa-gear"></i> Hesap Ayarlarım</a>
                        <a href="logout" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Çıkış Yap</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login">Giriş Yap</a>
                <a href="register">Üye Ol</a>
            <?php endif; ?>
            <a href="add-listing" class="post-button">Ücretsiz İlan Ver</a>
        </nav>
    </div>
</header>

<div class="page-shell">
    <aside class="left-rail">
        <div class="quick-links">
            <a href="?search=acil"><span>!!</span> Acil Acil</a>
            <a href="/"><span><i class="fa-solid fa-clock"></i></span> Son 48 Saat / 1 Hafta / 1 Ay</a>
        </div>

        <section class="category-block yepy-sidebar-block">
            <a href="yepy" class="category-title">
                <span class="category-icon yepy-icon"><i class="fa-solid fa-mobile-screen-button"></i></span>
                <strong>Yepy</strong>
            </a>
            <a href="yenilenmis-telefonlar" class="sub-link">Yenilenmiş Telefonlar</a>
        </section>

        <?php foreach ($mainCategories as $index => $mainCat): ?>
            <?php
            $subCats = array_values(array_filter($allCategories, function ($cat) use ($mainCat) {
                return (int)$cat['parent_id'] === (int)$mainCat['id'];
            }));
            $color = $sidebarColors[$index % count($sidebarColors)];
            $mainTotal = categoryListingTotal($allCategories, $categoryCounts, (int)$mainCat['id']);
            ?>
            <section class="category-block">
                <a href="?cat=<?= (int)$mainCat['id'] ?>" class="category-title">
                    <span class="category-icon" style="background: <?= $color ?>"><i class="fa-solid <?= htmlspecialchars($mainCat['icon'] ?? 'fa-folder') ?>"></i></span>
                    <strong><?= htmlspecialchars($mainCat['title']) ?></strong>
                    <?php if ($mainTotal > 0): ?><small>(<?= number_format($mainTotal, 0, ',', '.') ?>)</small><?php endif; ?>
                </a>
                <?php foreach (array_slice($subCats, 0, 8) as $subCat): ?>
                    <?php $subTotal = categoryListingTotal($allCategories, $categoryCounts, (int)$subCat['id']); ?>
                    <a href="?cat=<?= (int)$subCat['id'] ?>" class="sub-link">
                        <?= htmlspecialchars($subCat['title']) ?>
                        <?php if ($subTotal > 0): ?><small>(<?= number_format($subTotal, 0, ',', '.') ?>)</small><?php endif; ?>
                    </a>
                <?php endforeach; ?>
                <?php if (count($subCats) > 8): ?>
                    <a href="?cat=<?= (int)$mainCat['id'] ?>" class="show-all">Tümünü Göster <i class="fa-solid fa-chevron-down"></i></a>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <section class="category-block picks">
            <h3>Seçtiklerimiz</h3>
            <a href="hikayeni-paylas"><span class="round orange"><i class="fa-solid fa-comment-dots"></i></span> Hikayeni Paylaş</a>
            <a href="efsane-ilanlar"><span class="round green"><i class="fa-solid fa-face-smile"></i></span> Efsane İlanlar</a>
            <a href="ilginc-ilanlar"><span class="round blue"><i class="fa-solid fa-star"></i></span> İlginç İlanlar</a>
        </section>
    </aside>

    <main class="home-content">
        <section class="home-filter-bar">
            <form action="/" method="GET">
                <?php if ($catFilter > 0): ?><input type="hidden" name="cat" value="<?= (int) $catFilter ?>"><?php endif; ?>
                <?php if (!empty($_GET['search'])): ?><input type="hidden" name="search" value="<?= htmlspecialchars($_GET['search'], ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                <label>
                    <span>İl</span>
                    <select name="city_id" id="homeCity">
                        <option value="">Tüm Türkiye</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= (int) $city['id'] ?>" <?= (string) $cityFilter === (string) $city['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($city['title'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>İlçe</span>
                    <select name="district_id" id="homeDistrict" data-selected="<?= htmlspecialchars((string) $districtFilter, ENT_QUOTES, 'UTF-8') ?>">
                        <option value="">Tüm ilçeler</option>
                    </select>
                </label>
                <label>
                    <span>Sıralama</span>
                    <select name="sort">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>En yeni ilanlar</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Fiyat artan</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Fiyat azalan</option>
                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Çok görüntülenen</option>
                    </select>
                </label>
                <button type="submit"><i class="fa-solid fa-filter"></i> Filtrele</button>
                <?php if ($catFilter || $cityFilter || $districtFilter || !empty($_GET['search'])): ?>
                    <a href="/" class="clear-filter">Temizle</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="vitrine">
            <div class="section-head">
                <h2>Anasayfa Vitrini</h2>
                <a href="/">Tüm vitrin ilanlarını göster</a>
            </div>
            <?php if (empty($listings)): ?>
                <div class="home-empty-state">
                    <i class="fa-regular fa-rectangle-list"></i>
                    <strong>Aramanıza uygun ilan bulunamadı</strong>
                    <span>Filtreleri genişleterek tekrar deneyebilir veya yeni ilan verebilirsiniz.</span>
                    <a href="add-listing">Ücretsiz İlan Ver</a>
                </div>
            <?php else: ?>
                <div class="vitrine-grid">
                    <?php foreach (array_slice($listings, 0, 56) as $listing): ?>
                        <a href="ilan-detay?id=<?= (int)$listing['id'] ?>" class="vitrine-card">
                            <img src="<?= htmlspecialchars(listingImage($listing)) ?>" alt="<?= htmlspecialchars($listing['title']) ?>" onerror="this.src='uploads/no-image.jpg'">
                            <span><?= htmlspecialchars(shortText($listing['title'], 21)) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="service-strip">
            <h2>Oto360</h2>
            <div class="service-list">
                <?php foreach ($services as $item): ?>
                    <a href="<?= htmlspecialchars($item['href']) ?>"><i class="fa-solid <?= $item['icon'] ?>"></i><?= $item['label'] ?></a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="service-strip">
            <h2>Emlak360</h2>
            <div class="service-list">
                <?php foreach ($emlakServices as $item): ?>
                    <a href="<?= htmlspecialchars($item['href']) ?>"><i class="fa-solid <?= $item['icon'] ?>"></i><?= $item['label'] ?></a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="project-section">
            <div class="section-head">
                <h2>Konut Projeleri</h2>
                <a href="?cat=1">Tüm Projeleri göster</a>
            </div>
            <div class="project-grid">
                <?php foreach (array_slice($listings, 0, 2) as $i => $listing): ?>
                    <a href="ilan-detay?id=<?= (int)$listing['id'] ?>" class="project-card">
                        <img src="<?= htmlspecialchars(listingImage($listing)) ?>" alt="<?= htmlspecialchars($listing['title']) ?>" onerror="this.src='uploads/no-image.jpg'">
                        <strong><?= htmlspecialchars(shortText($listing['title'], 24)) ?></strong>
                        <span><?= htmlspecialchars(($listing['city_name'] ?? '') . ' / ' . ($listing['district_name'] ?? '')) ?></span>
                        <em><?= $i === 0 ? 'Mart 2027 Teslim' : 'Eylül 2027 Teslim' ?></em>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="mini-section">
            <div class="section-head">
                <h2>İlginç İlanlar</h2>
                <a href="/">Tüm ilginç ilanları göster</a>
            </div>
            <div class="mini-grid">
                <?php foreach (array_slice($listings, 8, 7) as $listing): ?>
                    <a href="ilan-detay?id=<?= (int)$listing['id'] ?>">
                        <img src="<?= htmlspecialchars(listingImage($listing)) ?>" alt="">
                        <span><?= htmlspecialchars(shortText($listing['title'], 17)) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="brand-section">
            <h2>Popüler Alışveriş Markaları</h2>
            <div class="brand-grid">
                <?php foreach ($brands as $brand): ?>
                    <a href="<?= htmlspecialchars($brand['href']) ?>"><?= htmlspecialchars($brand['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="tag-section">
            <h2>Popüler Aramalar</h2>
            <div class="tag-list">
                <?php foreach ($popularSearches as $tag): ?><a href="<?= htmlspecialchars($tag['href']) ?>"><?= htmlspecialchars($tag['label']) ?></a><?php endforeach; ?>
            </div>
        </section>

        <section class="tag-section">
            <h2>Sıfır Araçlar Dünyası</h2>
            <div class="tag-list">
                <?php foreach ($vehicleSearches as $tag): ?><a href="<?= htmlspecialchars($tag['href']) ?>"><?= htmlspecialchars($tag['label']) ?></a><?php endforeach; ?>
            </div>
        </section>

        <section class="tag-section">
            <h2>Popüler Hizmetler</h2>
            <div class="tag-list">
                <?php foreach ($popularServices as $tag): ?><a href="<?= htmlspecialchars($tag['href']) ?>"><?= htmlspecialchars($tag['label']) ?></a><?php endforeach; ?>
            </div>
        </section>

        <section class="tag-section">
            <h2>Popüler İş İlanları</h2>
            <div class="tag-list">
                <?php foreach ($popularJobs as $tag): ?><a href="<?= htmlspecialchars($tag['href']) ?>"><?= htmlspecialchars($tag['label']) ?></a><?php endforeach; ?>
            </div>
        </section>
    </main>
</div>

<script>
function toggleUserMenu() {
    var menu = document.getElementById('userDropdown');
    if (menu) menu.classList.toggle('show');
}

var homeCity = document.getElementById("homeCity");
var homeDistrict = document.getElementById("homeDistrict");
function loadHomeDistricts() {
    if (!homeCity || !homeDistrict) return;
    var cityId = homeCity.value;
    var selectedDistrict = homeDistrict.dataset.selected || "";
    if (!cityId) {
        homeDistrict.innerHTML = '<option value="">Tüm ilçeler</option>';
        return;
    }
    homeDistrict.innerHTML = '<option value="">Yükleniyor...</option>';
    fetch("ajax_districts?city_id=" + encodeURIComponent(cityId))
        .then(function (response) { return response.text(); })
        .then(function (html) {
            homeDistrict.innerHTML = '<option value="">Tüm ilçeler</option>' + html;
            if (selectedDistrict) homeDistrict.value = selectedDistrict;
        })
        .catch(function () {
            homeDistrict.innerHTML = '<option value="">İlçeler alınamadı</option>';
        });
}
if (homeCity) {
    homeCity.addEventListener("change", function () {
        if (homeDistrict) homeDistrict.dataset.selected = "";
        loadHomeDistricts();
    });
    if (homeCity.value) loadHomeDistricts();
}
window.onclick = function(event) {
    if (!event.target.matches('.user-button') && !event.target.closest('.user-button')) {
        var menu = document.getElementById('userDropdown');
        if (menu) menu.classList.remove('show');
    }
}
</script>
<?php include 'footer.php'; ?>
