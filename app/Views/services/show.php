<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$serviceLinks = [
    ['href' => 'oto-ekspertiz', 'label' => 'Oto Ekspertiz', 'group' => 'Oto360'],
    ['href' => 'kredi-teklifleri', 'label' => 'Kredi Teklifleri', 'group' => 'Finansman'],
    ['href' => 'sifir-arac-dunyasi', 'label' => 'Sıfır Araç Dünyası', 'group' => 'Oto360'],
    ['href' => 's-aracim', 'label' => 'S-Aracım', 'group' => 'Oto360'],
    ['href' => 'bana-emlakci-bul', 'label' => 'Bana Emlakçı Bul', 'group' => 'Emlak360'],
    ['href' => 'emlak-endeksi', 'label' => 'Emlak Endeksi', 'group' => 'Emlak360'],
    ['href' => 'gayrimenkul-endeksi', 'label' => 'Gayrimenkul Endeksi', 'group' => 'Emlak360'],
    ['href' => 'emlak-alim-rehberi', 'label' => 'Alım Rehberi', 'group' => 'Emlak360'],
    ['href' => 'emlak-kiralama-rehberi', 'label' => 'Kiralama Rehberi', 'group' => 'Emlak360'],
    ['href' => 'emlak-satis-rehberi', 'label' => 'Satış Rehberi', 'group' => 'Emlak360'],
    ['href' => 'hizmetler', 'label' => 'Popüler Hizmetler', 'group' => 'Hizmetler'],
    ['href' => 'is-ilanlari', 'label' => 'İş İlanları', 'group' => 'İş İlanları'],
];
?>

<nav class="static-breadcrumb">
    <a href="/">Ana Sayfa</a>
    <i class="fa-solid fa-chevron-right"></i>
    <span><?= $e($page['group']) ?></span>
</nav>

<section class="service-hero">
    <div class="service-hero-icon"><i class="fa-solid <?= $e($page['icon']) ?>"></i></div>
    <div>
        <p><?= $e($page['group']) ?></p>
        <h1><?= $e($page['title']) ?></h1>
        <span><?= $e($page['summary']) ?></span>
    </div>
</section>

<section class="service-nav">
    <?php foreach ($serviceLinks as $link): ?>
        <a href="<?= $e($link['href']) ?>" class="<?= $link['href'] === $page['slug'] ? 'active' : '' ?>">
            <small><?= $e($link['group']) ?></small>
            <?= $e($link['label']) ?>
        </a>
    <?php endforeach; ?>
</section>

<?php if ($page['type'] === 'expertise'): ?>
    <section class="service-workbench" data-service-type="expertise">
        <form class="service-form" data-service-form>
            <h2>Ekspertiz Randevusu Planla</h2>
            <div class="service-grid">
                <label><span>Marka</span><input name="brand" placeholder="BMW, Renault, Toyota"></label>
                <label><span>Model</span><input name="model" placeholder="320i, Clio, Corolla"></label>
                <label><span>Yıl</span><input name="year" type="number" value="2021"></label>
                <label><span>İl</span><select name="city"><option>İstanbul</option><option>Ankara</option><option>İzmir</option><option>Bursa</option></select></label>
                <label><span>Paket</span><select name="package"><option>Standart Kontrol</option><option>Full Ekspertiz</option><option>Kaporta + Mekanik</option></select></label>
                <label><span>Randevu Günü</span><input name="date" type="date"></label>
            </div>
            <button type="submit">Randevu Özeti Oluştur</button>
        </form>
        <aside class="service-result" data-service-result>
            <h3>Ekspertiz özeti</h3>
            <p>Bilgileri girip randevu özeti oluşturun.</p>
        </aside>
    </section>
<?php elseif ($page['type'] === 'credit'): ?>
    <section class="service-workbench" data-service-type="credit">
        <form class="service-form" data-service-form method="POST" action="kredi-teklifleri">
            <h2>Kredi Başvurusu Yap</h2>
            <?php if (!empty($feedback)): ?>
                <div class="service-feedback <?= $e($feedbackType ?? '') ?>">
                    <?= $e($feedback) ?>
                    <?php if (!empty($applicationNumber)): ?><strong><?= $e($applicationNumber) ?></strong><?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="service-grid">
                <label><span>Kredi Türü</span><select name="loanType"><option>Taşıt Kredisi</option><option>Konut Kredisi</option></select></label>
                <label><span>Araç / Konut Bedeli</span><input name="amount" type="number" value="1250000"></label>
                <label><span>Peşinat</span><input name="downPayment" type="number" value="250000"></label>
                <label><span>Vade</span><select name="maturity"><option value="12">12 Ay</option><option value="24">24 Ay</option><option value="36" selected>36 Ay</option><option value="48">48 Ay</option><option value="60">60 Ay</option></select></label>
                <label><span>Aylık Gelir</span><input name="income" type="number" value="65000"></label>
                <label><span>Telefon</span><input name="phone" placeholder="05XX XXX XX XX"></label>
            </div>
            <button type="submit">Başvuruyu Gönder</button>
        </form>
        <aside class="service-result" data-service-result>
            <h3>Kredi özeti</h3>
            <p>Başvuru admin onayına gider. Onaylanınca kredi profilinizde görünür ve ilan satın alırken ödeme yöntemi olarak kullanılabilir.</p>
            <a href="kredi-basvurularim">Başvurularımı Takip Et</a>
        </aside>
    </section>
<?php elseif ($page['type'] === 'new-cars'): ?>
    <?php
    $selectedBrand = trim((string)($_GET['brand'] ?? ''));
    $brandList = array_values(array_unique(array_map(static fn($car) => $car['brand'], $newCars ?? [])));
    $visibleCars = array_values(array_filter($newCars ?? [], static function ($car) use ($selectedBrand) {
        return $selectedBrand === '' || strcasecmp($car['brand'], $selectedBrand) === 0;
    }));
    ?>
    <section class="new-car-board" data-service-type="new-cars">
        <div class="brand-filter">
            <a href="sifir-arac-dunyasi" class="<?= $selectedBrand === '' ? 'active' : '' ?>">Tüm Markalar</a>
            <?php foreach ($brandList as $brand): ?>
                <a href="sifir-arac-dunyasi?brand=<?= urlencode($brand) ?>" class="<?= strcasecmp($selectedBrand, $brand) === 0 ? 'active' : '' ?>"><?= $e($brand) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="new-car-grid">
            <?php foreach ($visibleCars as $index => $car): ?>
                <article class="new-car-card">
                    <button type="button" class="new-car-toggle" data-car-toggle>
                        <img src="<?= $e($car['image']) ?>" alt="<?= $e($car['brand'] . ' ' . $car['model']) ?>" loading="lazy">
                        <span><?= $e($car['brand']) ?></span>
                        <strong><?= $e($car['model']) ?></strong>
                        <em><?= $e($car['fuel']) ?> · <?= $e($car['body']) ?></em>
                        <b><?= $e($car['price']) ?> başlangıç</b>
                    </button>
                    <div class="model-year-panel">
                        <h3>2026 - 2025 Modelleri</h3>
                        <?php foreach ($car['years'] as $yearModel): ?>
                            <a href="kredi-teklifleri?model=<?= urlencode($car['brand'] . ' ' . $yearModel) ?>">
                                <span><?= $e($yearModel) ?></span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php elseif ($page['type'] === 'services-directory'): ?>
    <?php
    $services = [
        ['name' => 'Boyacı', 'icon' => 'fa-paint-roller', 'desc' => 'Ev, ofis ve iş yeri boya badana hizmetleri.'],
        ['name' => 'Evden Eve Nakliye', 'icon' => 'fa-truck-moving', 'desc' => 'Şehir içi ve şehirler arası taşıma ekipleri.'],
        ['name' => 'Mantolama', 'icon' => 'fa-temperature-low', 'desc' => 'Isı yalıtımı ve dış cephe uygulamaları.'],
        ['name' => 'Su Tesisatı', 'icon' => 'fa-faucet-drip', 'desc' => 'Kaçak, arıza ve tesisat yenileme işleri.'],
        ['name' => 'Doğal Gaz Tesisatı', 'icon' => 'fa-fire-flame-simple', 'desc' => 'Kombi, petek ve doğalgaz tesisat hizmetleri.'],
        ['name' => 'Periyodik Bakım', 'icon' => 'fa-screwdriver-wrench', 'desc' => 'Araç ve cihaz bakım hizmetleri.'],
        ['name' => 'Oto Ekspertiz', 'icon' => 'fa-car-side', 'desc' => 'Araç alım öncesi kontrol ve raporlama.'],
        ['name' => 'Elektrikçi', 'icon' => 'fa-bolt', 'desc' => 'Elektrik arızası, pano ve aydınlatma işleri.'],
        ['name' => 'Çilingir', 'icon' => 'fa-key', 'desc' => 'Kapı, kilit ve anahtar çözümleri.'],
        ['name' => 'Mutfak Yenileme', 'icon' => 'fa-kitchen-set', 'desc' => 'Dolap, tezgah ve tadilat işleri.'],
    ];
    ?>
    <section class="directory-board">
        <div class="directory-grid">
            <?php foreach ($services as $service): ?>
                <article class="directory-card">
                    <i class="fa-solid <?= $e($service['icon']) ?>"></i>
                    <h2><?= $e($service['name']) ?></h2>
                    <p><?= $e($service['desc']) ?></p>
                    <div>
                        <a href="/?search=<?= urlencode($service['name']) ?>">İlanlara Git</a>
                        <a href="add-listing">Hizmet İlanı Ver</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php elseif ($page['type'] === 'jobs-directory'): ?>
    <?php
    $jobs = [
        ['name' => 'Satış Danışmanı', 'desc' => 'Mağaza, otomotiv ve saha satış pozisyonları.', 'work' => 'Tam zamanlı'],
        ['name' => 'Müşteri Hizmetleri', 'desc' => 'Çağrı merkezi ve destek ekipleri.', 'work' => 'Vardiyalı'],
        ['name' => 'Muhasebe Elemanı', 'desc' => 'Ön muhasebe, fatura ve cari takip işleri.', 'work' => 'Tam zamanlı'],
        ['name' => 'Kurye', 'desc' => 'Paket teslimatı ve operasyon işleri.', 'work' => 'Tam / yarı zamanlı'],
        ['name' => 'Garson', 'desc' => 'Restoran, kafe ve otel servis pozisyonları.', 'work' => 'Vardiyalı'],
        ['name' => 'Yazılım Geliştirici', 'desc' => 'Web, mobil ve backend geliştirme ilanları.', 'work' => 'Uzaktan / hibrit'],
        ['name' => 'Depo Personeli', 'desc' => 'Stok, sevkiyat ve depo operasyonları.', 'work' => 'Tam zamanlı'],
        ['name' => 'Grafik Tasarımcı', 'desc' => 'Sosyal medya, katalog ve marka tasarımı.', 'work' => 'Hibrit'],
    ];
    ?>
    <section class="directory-board job-board">
        <div class="directory-grid">
            <?php foreach ($jobs as $job): ?>
                <article class="directory-card">
                    <i class="fa-solid fa-briefcase"></i>
                    <h2><?= $e($job['name']) ?></h2>
                    <p><?= $e($job['desc']) ?></p>
                    <small><?= $e($job['work']) ?></small>
                    <div>
                        <a href="/?search=<?= urlencode($job['name']) ?>">İş İlanlarına Git</a>
                        <a href="add-listing">İş İlanı Ver</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php elseif ($page['type'] === 'garage'): ?>
    <section class="service-workbench" data-service-type="garage">
        <form class="service-form" data-service-form>
            <h2>Aracımı Kaydet</h2>
            <div class="service-grid">
                <label><span>Plaka</span><input name="plate" placeholder="34 ABC 123"></label>
                <label><span>Marka</span><input name="brand" placeholder="BMW"></label>
                <label><span>Model</span><input name="model" placeholder="3 Serisi"></label>
                <label><span>Yıl</span><input name="year" type="number" value="2020"></label>
                <label><span>Kilometre</span><input name="km" type="number" value="85000"></label>
                <label><span>Not</span><input name="note" placeholder="Bakım, lastik, muayene notu"></label>
            </div>
            <button type="submit">S-Aracım Kartı Oluştur</button>
        </form>
        <aside class="service-result" data-service-result>
            <h3>Araç takip kartı</h3>
            <p>Aracınızı kaydedince bakım ve değer takip özeti burada oluşur.</p>
        </aside>
    </section>
<?php elseif ($page['type'] === 'agent'): ?>
    <section class="service-workbench" data-service-type="agent">
        <form class="service-form" data-service-form>
            <h2>Emlakçı Önerisi Al</h2>
            <div class="service-grid">
                <label><span>İl</span><select name="city"><option>İstanbul</option><option>Ankara</option><option>İzmir</option><option>Antalya</option></select></label>
                <label><span>İlçe</span><input name="district" placeholder="Kadıköy, Çankaya, Konak"></label>
                <label><span>İşlem</span><select name="operation"><option>Satın Almak</option><option>Kiralamak</option><option>Satmak</option><option>Kiraya Vermek</option></select></label>
                <label><span>Emlak Tipi</span><select name="propertyType"><option>Konut</option><option>İş Yeri</option><option>Arsa</option><option>Turistik Tesis</option></select></label>
                <label><span>Bütçe</span><input name="budget" type="number" value="3000000"></label>
                <label><span>Telefon</span><input name="phone" placeholder="05XX XXX XX XX"></label>
            </div>
            <button type="submit">Uygun Emlakçıları Göster</button>
        </form>
        <aside class="service-result" data-service-result>
            <h3>Emlakçı eşleşmesi</h3>
            <p>Bölge ve işlem tipini seçerek öneri alın.</p>
        </aside>
    </section>
<?php elseif ($page['type'] === 'estate-index'): ?>
    <section class="service-workbench" data-service-type="estate-index">
        <form class="service-form" data-service-form>
            <h2>Bölge Endeksi Hesapla</h2>
            <div class="service-grid">
                <label><span>İl</span><select name="city"><option>İstanbul</option><option>Ankara</option><option>İzmir</option><option>Bursa</option></select></label>
                <label><span>İlçe</span><input name="district" placeholder="Örn: Kadıköy"></label>
                <label><span>Emlak Tipi</span><select name="propertyType"><option>Konut</option><option>İş Yeri</option><option>Arsa</option></select></label>
                <label><span>m²</span><input name="m2" type="number" value="120"></label>
            </div>
            <button type="submit">Endeksi Göster</button>
        </form>
        <aside class="service-result" data-service-result>
            <h3>Bölge endeksi</h3>
            <p>Yaklaşık m² fiyatı ve eğilimi hesaplamak için bilgileri girin.</p>
        </aside>
    </section>
<?php elseif ($page['type'] === 'property-valuation'): ?>
    <section class="service-workbench" data-service-type="property-valuation">
        <form class="service-form" data-service-form>
            <h2>Gayrimenkul Değeri Hesapla</h2>
            <div class="service-grid">
                <label><span>İl</span><select name="city"><option>İstanbul</option><option>Ankara</option><option>İzmir</option><option>Antalya</option></select></label>
                <label><span>Emlak Tipi</span><select name="propertyType"><option>Konut</option><option>İş Yeri</option><option>Arsa</option></select></label>
                <label><span>m²</span><input name="m2" type="number" value="110"></label>
                <label><span>Oda Sayısı</span><select name="rooms"><option>1+1</option><option>2+1</option><option selected>3+1</option><option>4+1</option></select></label>
                <label><span>Bina Yaşı</span><input name="age" type="number" value="5"></label>
                <label><span>Kat</span><input name="floor" placeholder="3. Kat"></label>
            </div>
            <button type="submit">Değer Aralığını Göster</button>
        </form>
        <aside class="service-result" data-service-result>
            <h3>Gayrimenkul özeti</h3>
            <p>Tahmini değer aralığı için bilgileri girin.</p>
        </aside>
    </section>
<?php else: ?>
    <section class="service-workbench" data-service-type="guide">
        <form class="service-form" data-service-form>
            <h2><?= $e($page['title']) ?> Planı</h2>
            <div class="service-grid">
                <label><span>Emlak Tipi</span><select name="propertyType"><option>Konut</option><option>İş Yeri</option><option>Arsa</option></select></label>
                <label><span>Bütçe / Hedef Fiyat</span><input name="budget" type="number" value="2500000"></label>
                <label><span>İl / İlçe</span><input name="location" placeholder="İstanbul / Kadıköy"></label>
                <label><span>Süreç Durumu</span><select name="stage"><option>Araştırma</option><option>Görüşme</option><option>Pazarlık</option><option>Sözleşme</option></select></label>
            </div>
            <button type="submit">Kontrol Listesi Oluştur</button>
        </form>
        <aside class="service-result" data-service-result>
            <h3>Rehber kontrol listesi</h3>
            <p>Bilgileri girin, bu süreç için takip edilecek adımlar oluşsun.</p>
        </aside>
    </section>
<?php endif; ?>

<section class="service-info-grid">
    <article>
        <i class="fa-solid fa-lock"></i>
        <h3>Güvenli işlem</h3>
        <p>Formlar kullanıcıyı doğru bilgiye yönlendirir, nihai işlem öncesinde ilan ve kişi bilgileri ayrıca kontrol edilmelidir.</p>
    </article>
    <article>
        <i class="fa-solid fa-list-check"></i>
        <h3>Adım adım ilerleme</h3>
        <p>Her sayfa kendi kategorisine göre farklı alanlar ve sonuç kartları kullanır.</p>
    </article>
    <article>
        <i class="fa-solid fa-arrow-right"></i>
        <h3>Sonraki işlem</h3>
        <p>Sonuç ekranından ilgili ilana, kredi sayfasına veya ilan verme akışına geçebilirsiniz.</p>
    </article>
</section>

<script>
(function () {
    var workbench = document.querySelector("[data-service-type]");
    if (!workbench) return;

    var form = workbench.querySelector("[data-service-form]");
    var result = workbench.querySelector("[data-service-result]");
    var type = workbench.dataset.serviceType;

    if (type === "new-cars") {
        workbench.querySelectorAll("[data-car-toggle]").forEach(function (button) {
            button.addEventListener("click", function () {
                var card = button.closest(".new-car-card");
                if (card) card.classList.toggle("is-open");
            });
        });
        return;
    }

    if (!form || !result) return;

    function money(value) {
        return Math.max(0, Math.round(value)).toLocaleString("tr-TR") + " TL";
    }

    function value(name) {
        var input = form.querySelector("[name='" + name + "']");
        return input ? input.value : "";
    }

    function numberValue(name, fallback) {
        var parsed = parseFloat(value(name));
        return isNaN(parsed) ? fallback : parsed;
    }

    function setResult(html) {
        result.innerHTML = html;
        result.classList.add("is-ready");
    }

    form.addEventListener("submit", function (event) {
        if (type === "credit") {
            return;
        }

        event.preventDefault();

        if (type === "expertise") {
            var packageName = value("package") || "Standart Kontrol";
            var price = packageName.indexOf("Full") >= 0 ? 8500 : packageName.indexOf("Kaporta") >= 0 ? 5200 : 3500;
            setResult("<h3>Randevu hazır</h3><strong>" + (value("brand") || "Araç") + " " + (value("model") || "") + "</strong><p>" + value("city") + " için " + packageName + " paketi önerildi.</p><div class='result-metric'><span>Tahmini ücret</span><b>" + money(price) + "</b></div><a href='add-listing?cat_id=2'>Araç ilanı ver</a>");
            return;
        }

        if (type === "credit") {
            var principal = Math.max(0, numberValue("amount", 0) - numberValue("downPayment", 0));
            var maturity = numberValue("maturity", 36);
            var rate = value("loanType").indexOf("Konut") >= 0 ? 0.029 : 0.035;
            var monthly = principal * rate * Math.pow(1 + rate, maturity) / (Math.pow(1 + rate, maturity) - 1);
            setResult("<h3>Teklif özeti</h3><p>" + value("loanType") + " için yaklaşık ödeme planı.</p><div class='result-metric'><span>Kredi tutarı</span><b>" + money(principal) + "</b></div><div class='result-metric'><span>Aylık taksit</span><b>" + money(monthly) + "</b></div><a href='bana-ozel-ozet'>Başvurularımı takip et</a>");
            return;
        }

        if (type === "new-cars") {
            var budget = numberValue("budget", 0);
            var cars = [
                ["Renault Austral", "Hibrit · SUV", 2240000],
                ["Toyota Corolla", "Benzin · Sedan", 1680000],
                ["Volkswagen Golf", "Benzin · Hatchback", 1920000],
                ["BMW iX1", "Elektrik · SUV", 3480000]
            ].filter(function (car) { return budget <= 0 || car[2] <= budget; });
            result.innerHTML = cars.map(function (car) {
                return "<article><strong>" + car[0] + "</strong><span>" + car[1] + "</span><b>" + money(car[2]) + "</b><a href='kredi-teklifleri'>Kredi Teklifi Al</a></article>";
            }).join("") || "<article><strong>Sonuç bulunamadı</strong><span>Bütçeyi artırarak tekrar deneyin.</span></article>";
            return;
        }

        if (type === "garage") {
            var km = numberValue("km", 0);
            var nextService = km + 10000;
            setResult("<h3>S-Aracım kartı</h3><strong>" + (value("plate") || "Plaka girilmedi") + "</strong><p>" + (value("brand") || "Araç") + " " + (value("model") || "") + " için takip kartı oluşturuldu.</p><div class='result-metric'><span>Sıradaki bakım</span><b>" + nextService.toLocaleString("tr-TR") + " KM</b></div><a href='arac-degerleme'>Aracın değerini öğren</a>");
            return;
        }

        if (type === "agent") {
            setResult("<h3>3 uygun emlakçı bulundu</h3><p>" + value("city") + " / " + (value("district") || "Merkez") + " bölgesinde " + value("operation").toLowerCase() + " işlemi için öneriler hazır.</p><div class='agent-list'><span>BT Emlak Danışmanlığı</span><span>Güven Konut Ofisi</span><span>Merkez Bölge Uzmanı</span></div><a href='add-listing?cat_id=1'>Emlak ilanı ver</a>");
            return;
        }

        if (type === "estate-index") {
            var m2 = numberValue("m2", 100);
            var unit = value("city") === "İstanbul" ? 62000 : value("city") === "İzmir" ? 43000 : 36000;
            setResult("<h3>Bölge endeksi</h3><p>" + value("city") + " / " + (value("district") || "seçilen bölge") + " için tahmini m² fiyatı.</p><div class='result-metric'><span>m² ortalaması</span><b>" + money(unit) + "</b></div><div class='result-metric'><span>Tahmini toplam</span><b>" + money(unit * m2) + "</b></div>");
            return;
        }

        if (type === "property-valuation") {
            var size = numberValue("m2", 100);
            var age = numberValue("age", 0);
            var base = value("city") === "İstanbul" ? 65000 : value("city") === "Antalya" ? 48000 : 39000;
            var estimate = base * size * Math.max(0.72, 1 - age * 0.012);
            setResult("<h3>Değer aralığı</h3><p>" + value("propertyType") + " için yaklaşık piyasa değeri.</p><div class='result-metric'><span>Ortalama</span><b>" + money(estimate) + "</b></div><div class='result-metric'><span>Aralık</span><b>" + money(estimate * .94) + " - " + money(estimate * 1.08) + "</b></div><a href='emlak-satis-rehberi'>Satış rehberine git</a>");
            return;
        }

        var title = document.querySelector(".service-hero h1").textContent;
        setResult("<h3>" + title + " kontrol listesi</h3><ol><li>Bütçe ve bölge sınırlarını netleştir.</li><li>Tapu, sözleşme ve ödeme adımlarını belgeyle kontrol et.</li><li>İlan açıklaması, fotoğraf ve iletişim bilgilerini güncel tut.</li><li>Son karar öncesi güvenli işlem kurallarını tekrar gözden geçir.</li></ol><a href='add-listing?cat_id=1'>Emlak ilanı ver</a>");
    });
})();
</script>
