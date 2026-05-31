<?php
$dataJson = json_encode($vehicleData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<main class="valuation-shell" data-vehicle-data='<?= htmlspecialchars($dataJson, ENT_QUOTES, 'UTF-8') ?>'>
    <section class="valuation-card valuation-hero" id="valuationHero">
        <div class="valuation-intro">
            <h1>Araç Değerleme</h1>
            <p>Almak veya satmak istediğiniz aracın tahmini piyasa değerini araç bilgilerini girerek öğrenin.</p>
            <button type="button" class="primary-action" id="startValuation">Araç Değerle</button>
            <small>Araç değerleme servisinde gösterilen bilgiler tahmini piyasa değeridir. Hesaplamada marka, model, yıl, yakıt, kasa tipi, kilometre ve donanım bilgileri dikkate alınır.</small>
        </div>

        <div class="gauge-preview" aria-hidden="true">
            <div class="gauge-label top">Piyasa Ortalaması<br><strong>950.000 - 980.000 TL</strong></div>
            <div class="gauge-label left">Ortalama Altı<br><strong>933.000 - 950.000 TL</strong></div>
            <div class="gauge-label right">Ortalama Üstü<br><strong>980.000 - 996.000 TL</strong></div>
            <div class="gauge">
                <span class="gauge-seg seg-low"></span>
                <span class="gauge-seg seg-mid"></span>
                <span class="gauge-seg seg-high"></span>
                <span class="gauge-needle"></span>
            </div>
        </div>
    </section>

    <section class="valuation-card selector-card is-hidden" id="valuationSelector">
        <header class="valuation-title">
            <h1>Araç Değerleme</h1>
            <p>İlgilendiğiniz aracı aşağıdan seçin.</p>
            <div class="selection-path" id="selectionPath">Seçim yapmaya araç tipi ile başlayın.</div>
        </header>

        <div class="selector-scroll">
            <div class="selector-columns" id="selectorColumns"></div>
        </div>
        <div class="selector-note">Yıldız (*) işaretli seçenekler için yeterli araç verisi bulunmadığından hesaplama yapılamamaktadır.</div>
    </section>

    <section class="valuation-card result-card is-hidden" id="valuationResult">
        <div class="result-left">
            <h1>Araç Değerleme</h1>
            <p>İlgilendiğiniz aracın tahmini piyasa değerini aşağıda görebilirsiniz.</p>
            <div class="vehicle-badge" id="brandBadge">BT</div>
            <h2 id="resultTitle">Araç</h2>
            <p id="resultMeta">Model bilgileri</p>
            <button type="button" class="primary-action" id="restartValuation">Başka Araç Değerle</button>
            <a href="/" id="listingLink">Aynı marka ve modelin ilanlarını listele</a>
        </div>

        <div class="result-gauge">
            <aside class="s-car-box">
                <strong><span>S</span> Oto360</strong>
                <p>Bu aracı <b>S-Aracım'a</b> ekleyip fiyat değişimlerini takip edebilirsiniz.</p>
                <a href="s-aracim">S-Aracım'a Ekle</a>
            </aside>
            <div class="gauge-stage">
                <div class="market-title">Piyasa Ortalaması<br><strong id="marketAverage">-</strong></div>
                <div class="range-callout range-low">Ortalama Altı<br><strong id="belowRange">-</strong></div>
                <div class="range-callout range-high">Ortalama Üstü<br><strong id="aboveRange">-</strong></div>
                <div class="gauge big">
                    <span class="gauge-seg seg-low"></span>
                    <span class="gauge-seg seg-mid"></span>
                    <span class="gauge-seg seg-high"></span>
                    <span class="gauge-needle"></span>
                </div>
                <div class="price-ranges">
                    <span>Düşük Fiyat<br><strong id="lowRange">-</strong></span>
                    <span>Yüksek Fiyat<br><strong id="highRange">-</strong></span>
                </div>
            </div>
            <p class="result-disclaimer">15 Mart - 15 Nisan 2026 tarihleri arasındaki güncel verilerdir. Araç değerleme servisinde gösterilen bilgiler tahmini piyasa değeridir. Hesaplamada aracın boya, hasar durumu ve ek donanım özellikleri ayrıca değişiklik gösterebilir.</p>
        </div>
    </section>

    <section class="valuation-info">
        <h2>Detaylı Bilgiler</h2>
        <div class="info-grid">
            <article>
                <h3>Araç Değerleme Nedir?</h3>
                <p>Araç Değerleme, güncel ilan verilerini kullanarak her araç için belli bir fiyat aralığı öneren servistir.</p>
            </article>
            <article>
                <h3>Nasıl Hesaplıyoruz?</h3>
                <p>Marka, seri, üretim yılı, yakıt tipi, vites türü, kasa tipi, kilometre ve donanım bilgilerine göre tahmini fiyat oluşturulur.</p>
            </article>
            <article>
                <h3>Önemli Bilgilendirme</h3>
                <p>Gösterilen değerler bilgilendirme amaçlıdır. Gerçek alım satım fiyatı aracın boya, hasar, bakım ve pazarlık durumuna göre değişebilir.</p>
            </article>
        </div>
    </section>
</main>

<script>
(function () {
    var shell = document.querySelector(".valuation-shell");
    var data = JSON.parse(shell.dataset.vehicleData);
    var hero = document.getElementById("valuationHero");
    var selector = document.getElementById("valuationSelector");
    var result = document.getElementById("valuationResult");
    var columns = document.getElementById("selectorColumns");
    var path = document.getElementById("selectionPath");
    var selection = {};

    var steps = [
        {key: "type", title: "Araç Tipi Seçimi", values: function () { return data.types; }},
        {key: "year", title: "Model Yılı", values: function () { return data.years; }},
        {key: "brand", title: "Marka", values: function () { return data.brands; }},
        {key: "series", title: "Seri", values: function () { return data.series[selection.brand] || ["Standart Seri"]; }},
        {key: "fuel", title: "Yakıt Tipi", values: function () { return filteredFuels(); }},
        {key: "body", title: "Kasa Tipi", values: function () { return filteredBodies(); }},
        {key: "model", title: "Model", values: function () { return buildModels(); }},
        {key: "package", title: "Donanım", values: function () { return data.packages; }},
        {key: "variant", title: "Araç Bilgisi", values: function () { return ["variant-table"]; }}
    ];

    document.getElementById("startValuation").addEventListener("click", function () {
        hero.classList.add("is-hidden");
        selector.classList.remove("is-hidden");
        render();
    });

    document.getElementById("restartValuation").addEventListener("click", function () {
        selection = {};
        result.classList.add("is-hidden");
        selector.classList.remove("is-hidden");
        render();
        window.scrollTo({top: 80, behavior: "smooth"});
    });

    function filteredFuels() {
        if (selection.brand === "Tesla" || selection.brand === "BYD") return ["Elektrik"];
        if (["Toyota", "Honda", "Hyundai", "Kia"].indexOf(selection.brand) >= 0) return ["Benzin", "Hibrit", "Benzin & LPG"];
        return data.fuels;
    }

    function filteredBodies() {
        if (selection.type === "Arazi, SUV & Pickup") return ["SUV", "Pickup"];
        if (selection.type === "Minivan & Panelvan") return ["Panelvan", "Minivan"];
        return data.bodies.filter(function (item) { return ["Pickup", "Panelvan"].indexOf(item) === -1; });
    }

    function buildModels() {
        var base = selection.series || "Model";
        if (selection.brand === "BMW" && selection.series === "3 Serisi") return ["316i", "318i", "320i", "320d", "330i"];
        if (selection.brand === "Mercedes-Benz") return [base + " 180", base + " 200", base + " 220 d", base + " 300"];
        if (selection.brand === "Volkswagen") return [base + " 1.0 TSI", base + " 1.5 TSI", base + " 2.0 TDI"];
        if (selection.brand === "Renault") return [base + " Joy", base + " Touch", base + " Icon"];
        return [base + " 1.0", base + " 1.4", base + " 1.5", base + " 2.0"];
    }

    function render() {
        columns.innerHTML = "";
        updatePath();

        var activeSteps = visibleSteps();
        activeSteps.forEach(function (step) {
            var col = document.createElement("div");
            col.className = "selector-col";
            col.innerHTML = "<strong>" + step.title + "</strong>";

            if (step.key === "variant") {
                col.classList.add("variant-col");
                col.appendChild(buildVariantTable());
            } else {
                step.values().forEach(function (value, index) {
                    var button = document.createElement("button");
                    button.type = "button";
                    button.textContent = value;
                    button.className = selection[step.key] == value ? "is-selected" : "";
                    if (index > 6 && step.key === "series") button.classList.add("is-muted");
                    button.addEventListener("click", function () {
                        choose(step.key, value);
                    });
                    col.appendChild(button);
                });
            }

            columns.appendChild(col);
        });
    }

    function visibleSteps() {
        var visible = [];
        for (var i = 0; i < steps.length; i++) {
            visible.push(steps[i]);
            if (!selection[steps[i].key] && steps[i].key !== "variant") break;
            if (steps[i].key === "variant") break;
        }
        return visible;
    }

    function choose(key, value) {
        var index = steps.findIndex(function (step) { return step.key === key; });
        steps.slice(index).forEach(function (step) { delete selection[step.key]; });
        selection[key] = value;
        render();
    }

    function buildVariantTable() {
        var wrap = document.createElement("div");
        wrap.className = "variant-table";
        wrap.innerHTML =
            "<table><thead><tr><th>Alt Model</th><th>Yakıt Tipi</th><th>Kasa Tipi</th><th>Motor Gücü</th><th>Motor Hacmi</th><th>Vites</th><th>Üretim Yılları</th></tr></thead>" +
            "<tbody><tr><td><span class='radio-dot'></span>" + selection.series + " " + selection.model + " " + selection.package + "</td><td>" + selection.fuel + "</td><td>" + selection.body + "</td><td>" + motorPower() + " HP</td><td>" + motorVolume() + "</td><td>Otomatik</td><td>" + selection.year + " - " + selection.year + "</td></tr></tbody></table>";
        wrap.appendChild(buildKmInput());
        return wrap;
    }

    function buildKmInput() {
        var wrap = document.createElement("div");
        wrap.className = "km-box";
        wrap.innerHTML = "<label for='kmValue'>Kilometre</label><div class='km-row'><input type='number' min='0' step='1000' id='kmValue' placeholder='Örn: 85000'><button type='button'>Aracın Değerini Göster</button></div>";
        wrap.querySelector("button").addEventListener("click", function () {
            var km = parseInt(document.getElementById("kmValue").value || "0", 10);
            if (isNaN(km) || km < 0) km = 0;
            selection.km = km;
            showResult();
        });
        return wrap;
    }

    function updatePath() {
        var values = ["type", "year", "brand", "series", "fuel", "body", "model", "package"].map(function (key) {
            return selection[key];
        }).filter(Boolean);
        path.textContent = values.length ? values.join(" > ") : "Seçim yapmaya araç tipi ile başlayın.";
    }

    function motorPower() {
        if (selection.fuel === "Elektrik") return 204;
        if ((selection.model || "").indexOf("320") >= 0) return 170;
        if ((selection.model || "").indexOf("2.0") >= 0) return 190;
        return 130 + ((selection.brand || "").length % 6) * 10;
    }

    function motorVolume() {
        if (selection.fuel === "Elektrik") return "-";
        if ((selection.model || "").indexOf("2.0") >= 0 || (selection.model || "").indexOf("320") >= 0) return "1597 cm3";
        return "1498 cm3";
    }

    function showResult() {
        var value = calculateValue();
        var low = Math.round(value * 0.95 / 100) * 100;
        var below = Math.round(value * 0.982 / 100) * 100;
        var above = Math.round(value * 1.032 / 100) * 100;
        var high = Math.round(value * 1.068 / 100) * 100;

        document.getElementById("brandBadge").textContent = (selection.brand || "BT").slice(0, 2).toUpperCase();
        document.getElementById("resultTitle").textContent = selection.brand + " " + selection.series + " " + selection.model;
        document.getElementById("resultMeta").textContent = selection.package + " · " + selection.year + " · Otomatik · " + formatKm(selection.km);
        document.getElementById("marketAverage").textContent = formatPrice(below) + " - " + formatPrice(above);
        document.getElementById("lowRange").textContent = formatPrice(low) + " - " + formatPrice(below);
        document.getElementById("belowRange").textContent = formatPrice(below) + " - " + formatPrice(value);
        document.getElementById("aboveRange").textContent = formatPrice(value) + " - " + formatPrice(above);
        document.getElementById("highRange").textContent = formatPrice(above) + " - " + formatPrice(high);
        document.getElementById("listingLink").href = "/?search=" + encodeURIComponent(selection.brand + " " + selection.series);

        selector.classList.add("is-hidden");
        result.classList.remove("is-hidden");
        window.scrollTo({top: 80, behavior: "smooth"});
    }

    function calculateValue() {
        var currentYear = new Date().getFullYear();
        var brandBase = {
            "BMW": 4200000, "Mercedes-Benz": 4300000, "Audi": 3600000, "Tesla": 3900000, "Volvo": 3400000,
            "Volkswagen": 2200000, "Toyota": 2100000, "Honda": 1900000, "Hyundai": 1600000, "Renault": 1250000,
            "Fiat": 1050000, "Dacia": 980000, "Peugeot": 1450000, "Opel": 1400000, "Ford": 1500000
        };
        var base = brandBase[selection.brand] || 1350000 + ((selection.brand || "").length * 32000);
        var age = Math.max(0, currentYear - parseInt(selection.year, 10));
        var kmPenalty = Math.min(0.38, (selection.km || 0) / 650000);
        var agePenalty = Math.min(0.42, age * 0.055);
        var packageBoost = (data.packages.indexOf(selection.package) + 1) * 0.018;
        var fuelBoost = selection.fuel === "Elektrik" ? 0.16 : selection.fuel === "Hibrit" ? 0.08 : selection.fuel === "Dizel" ? 0.03 : 0;
        var bodyBoost = selection.body === "SUV" ? 0.13 : selection.body === "Pickup" ? 0.10 : 0;
        return Math.max(250000, Math.round(base * (1 - agePenalty - kmPenalty + packageBoost + fuelBoost + bodyBoost) / 100) * 100);
    }

    function formatPrice(value) {
        return value.toLocaleString("tr-TR") + " TL";
    }

    function formatKm(value) {
        return value.toLocaleString("tr-TR") + " KM";
    }
})();
</script>
