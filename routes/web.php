<?php

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\LegacyPageController;
use App\Controllers\ListingController;
use App\Controllers\MessageController;
use App\Controllers\PurchaseController;
use App\Controllers\ServicePageController;
use App\Controllers\StaticPageController;
use App\Controllers\VehicleComparisonController;
use App\Controllers\VehicleValuationController;
use App\Controllers\YepyController;
use App\Core\Router;

$router = new Router();
$legacy = new LegacyPageController();
$account = new AccountController();
$admin = new AdminController();
$listing = new ListingController();
$messages = new MessageController();
$purchase = new PurchaseController();
$service = new ServicePageController();
$static = new StaticPageController();
$vehicleComparison = new VehicleComparisonController();
$vehicleValuation = new VehicleValuationController();
$yepy = new YepyController();

function route_page($router, $path, $handler) {
    $router->any('/' . $path, $handler);
    $router->any('/' . $path . '.php', $handler);
}

route_page($router, 'admin', function () use ($admin) { $admin->dashboard(); });
$router->any('/admin/', function () use ($admin) { $admin->dashboard(); });
route_page($router, 'admin/index', function () use ($admin) { $admin->dashboard(); });
route_page($router, 'admin/login', function () use ($admin) { $admin->login(); });
route_page($router, 'admin/logout', function () use ($admin) { $admin->logout(); });
route_page($router, 'admin/ilanlar', function () use ($admin) { $admin->listings(); });
route_page($router, 'admin/listings', function () use ($admin) { $admin->listings(); });
route_page($router, 'admin/kullanicilar', function () use ($admin) { $admin->users(); });
route_page($router, 'admin/users', function () use ($admin) { $admin->users(); });
route_page($router, 'admin/satin-almalar', function () use ($admin) { $admin->orders(); });
route_page($router, 'admin/orders', function () use ($admin) { $admin->orders(); });
route_page($router, 'admin/loglar', function () use ($admin) { $admin->logs(); });
route_page($router, 'admin/logs', function () use ($admin) { $admin->logs(); });
route_page($router, 'admin/demo-ilan-olustur', function () use ($admin) { $admin->seedDemoListings(); });

route_page($router, 'bana-ozel-ozet', function () use ($account) {
    $account->dashboard();
});
route_page($router, 'ilanlarim', function () use ($account) {
    $account->listings();
});
route_page($router, 'favorilerim', function () use ($account) {
    $account->favorites();
});
route_page($router, 'sepetim', function () use ($account) {
    $account->cart();
});
route_page($router, 's-aracim', function () use ($service) {
    $service->show('s-aracim');
});
route_page($router, 'alim-islemlerim', function () use ($account) {
    $account->purchases();
});
route_page($router, 'kredi-basvurularim', function () use ($account) {
    $account->creditApplications();
});
route_page($router, 'satis-islemlerim', function () use ($account) {
    $account->sales();
});
route_page($router, 'profil', function () use ($account) {
    $account->profile();
});
route_page($router, 'mesajlar', function () use ($account) {
    $account->messageCenter();
});
route_page($router, 'soru-cevap', function () use ($account) {
    $account->questionCenter();
});
route_page($router, 's-param-guvende', function () use ($account) {
    $account->securePayment();
});
route_page($router, 'guvenli-e-ticaret', function () use ($account) {
    $account->secureCommerce();
});
route_page($router, 'alisveris-teklifleri', function () use ($account) {
    $account->shoppingOffers();
});
route_page($router, 'yepy-islemlerim', function () use ($account) {
    $account->yepy();
});
route_page($router, 'bildirimler', function () use ($account) {
    $account->notifications();
});
route_page($router, 'oto-ekspertiz', function () use ($service) { $service->show('oto-ekspertiz'); });
route_page($router, 'kredi-teklifleri', function () use ($service) { $service->show('kredi-teklifleri'); });
route_page($router, 'kredi-teklifi', function () use ($service) { $service->show('kredi-teklifleri'); });
route_page($router, 'sifir-arac-dunyasi', function () use ($service) { $service->show('sifir-arac-dunyasi'); });
route_page($router, 'bana-emlakci-bul', function () use ($service) { $service->show('bana-emlakci-bul'); });
route_page($router, 'emlak-endeksi', function () use ($service) { $service->show('emlak-endeksi'); });
route_page($router, 'gayrimenkul-endeksi', function () use ($service) { $service->show('gayrimenkul-endeksi'); });
route_page($router, 'gayrimenkul-ekspertiz', function () use ($service) { $service->show('gayrimenkul-endeksi'); });
route_page($router, 'emlak-alim-rehberi', function () use ($service) { $service->show('emlak-alim-rehberi'); });
route_page($router, 'emlak-kiralama-rehberi', function () use ($service) { $service->show('emlak-kiralama-rehberi'); });
route_page($router, 'emlak-satis-rehberi', function () use ($service) { $service->show('emlak-satis-rehberi'); });
route_page($router, 'hizmetler', function () use ($service) { $service->show('hizmetler'); });
route_page($router, 'populer-hizmetler', function () use ($service) { $service->show('hizmetler'); });
route_page($router, 'is-ilanlari', function () use ($service) { $service->show('is-ilanlari'); });
route_page($router, 'populer-is-ilanlari', function () use ($service) { $service->show('is-ilanlari'); });
route_page($router, 'hesabim-ve-ayarlar', function () use ($account) {
    $account->profile();
});
route_page($router, 'arac-degerleme', function () use ($vehicleValuation) {
    $vehicleValuation->index();
});
route_page($router, 'arac-karsilastirma', function () use ($vehicleComparison) {
    $vehicleComparison->index();
});
route_page($router, 'add-listing', function () use ($listing) {
    $listing->create();
});
route_page($router, 'mobil-fotograf-yukle', function () use ($listing) {
    $listing->mobileUpload();
});
route_page($router, 'ajax-mobile-images', function () use ($listing) {
    $listing->mobileUploadStatus();
});
route_page($router, 'satin-al', function () use ($purchase) {
    $purchase->checkout();
});
route_page($router, 'mesaj-gonder', function () use ($messages) {
    $messages->compose();
});
route_page($router, 'yepy', function () use ($yepy) {
    $yepy->index();
});
route_page($router, 'yenilenmis-telefonlar', function () use ($yepy) {
    $yepy->index();
});
route_page($router, 'yepy-telefon', function () use ($yepy) {
    $yepy->detail();
});
route_page($router, 'yepy-teklif-al', function () use ($yepy) {
    $yepy->offer();
});
route_page($router, 'yepy-satin-al', function () use ($yepy) {
    $yepy->checkout();
});

$staticPages = [
    'hakkimizda', 'surdurulebilirlik', 'insan-kaynaklari', 'haberler', 'site-haritasi', 'iletisim',
    'doping', 's-param-guvende-bilgi', 'guvenli-e-ticaret-bilgi', 'reklam', 'mobil', 'oto-king',
    'magazam', 'neden-magaza', 'magaza-acmak-istiyorum',
    'guvenli-alisveris-ipuclari', 'sozlesmeler-ve-kurallar', 'hesap-sozlesmesi', 'kullanim-kosullari',
    'kisisel-verilerin-korunmasi', 'yardim-ve-islem-rehberi',
    'sahiblog', 'facebook', 'x', 'linkedin', 'instagram', 'youtube',
    'arac-hasar-sorgulama',
    'hikayeni-paylas', 'efsane-ilanlar', 'ilginc-ilanlar'
];

foreach ($staticPages as $slug) {
    route_page($router, $slug, function () use ($static, $slug) {
        $static->show($slug);
    });
}

$legacyPages = [
    '/' => 'index.php',
    '/index' => 'index.php',
    '/index.php' => 'index.php',
    '/ajax_districts' => 'ajax_districts.php',
    '/ajax_districts.php' => 'ajax_districts.php',
    '/ajax_favori' => 'ajax_favori.php',
    '/ajax_favori.php' => 'ajax_favori.php',
    '/bot_api' => 'bot_api.php',
    '/bot_api.php' => 'bot_api.php',
    '/dogrula' => 'dogrula.php',
    '/dogrula.php' => 'dogrula.php',
    '/ilan-detay' => 'ilan-detay.php',
    '/ilan-detay.php' => 'ilan-detay.php',
    '/kayit' => 'kayit.php',
    '/kayit.php' => 'kayit.php',
    '/login' => 'login.php',
    '/login.php' => 'login.php',
    '/logout' => 'logout.php',
    '/logout.php' => 'logout.php',
    '/register' => 'register.php',
    '/register.php' => 'register.php',
    '/sifre-sifirla' => 'sifre-sifirla.php',
    '/sifre-sifirla.php' => 'sifre-sifirla.php',
    '/sifremi-unuttum' => 'sifremi-unuttum.php',
    '/sifremi-unuttum.php' => 'sifremi-unuttum.php',
    '/admin' => 'admin/index.php',
    '/admin/' => 'admin/index.php',
    '/admin/index' => 'admin/index.php',
    '/admin/index.php' => 'admin/index.php',
    '/admin/login' => 'admin/login.php',
    '/admin/login.php' => 'admin/login.php',
    '/admin/ayarlar' => 'admin/ayarlar.php',
    '/admin/ayarlar.php' => 'admin/ayarlar.php',
    '/admin/bot' => 'admin/bot.php',
    '/admin/bot.php' => 'admin/bot.php',
    '/admin/dogrula' => 'admin/dogrula.php',
    '/admin/dogrula.php' => 'admin/dogrula.php',
    '/admin/durum_degistir' => 'admin/durum_degistir.php',
    '/admin/durum_degistir.php' => 'admin/durum_degistir.php',
    '/admin/ilanlar' => 'admin/ilanlar.php',
    '/admin/ilanlar.php' => 'admin/ilanlar.php',
    '/admin/kullanicilar' => 'admin/kullanicilar.php',
    '/admin/kullanicilar.php' => 'admin/kullanicilar.php',
    '/admin/loglar' => 'admin/loglar.php',
    '/admin/loglar.php' => 'admin/loglar.php',
    '/admin/sifre_yenile' => 'admin/sifre_yenile.php',
    '/admin/sifre_yenile.php' => 'admin/sifre_yenile.php',
    '/admin/tablo_guncelle' => 'admin/tablo_guncelle',
];

foreach ($legacyPages as $path => $file) {
    $router->any($path, function () use ($legacy, $file) {
        $legacy->render($file);
    });
}

$router->fallback(function ($path) use ($legacy) {
    $legacyFile = ltrim($path, '/');

    if (strpos($legacyFile, 'admin/') === 0 && is_file(base_path('app/Legacy/' . $legacyFile))) {
        $legacy->render($legacyFile);
        return;
    }

    http_response_code(404);
    echo 'Sayfa bulunamadi.';
});

return $router;
