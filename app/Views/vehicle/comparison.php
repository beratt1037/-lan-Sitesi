<?php $dataJson = json_encode($comparisonData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
<main class="compare-shell" data-comparison-data='<?= htmlspecialchars($dataJson, ENT_QUOTES, 'UTF-8') ?>'>
    <header class="compare-title">
        <h1>Araç Karşılaştırma</h1>
        <p>Karşılaştırmak istediğiniz araçları seçin, teknik bilgileri ve tahmini fiyatları yan yana görün.</p>
    </header>

    <section class="compare-cards" id="compareCards" aria-label="Karşılaştırılacak araçlar"></section>

    <section class="compare-result is-hidden" id="compareResult">
        <div class="compare-head">
            <h2>Karşılaştırma Sonucu</h2>
            <button type="button" id="clearCompare">Temizle</button>
        </div>
        <div class="compare-table-wrap">
            <table class="compare-table" id="compareTable"></table>
        </div>
    </section>
</main>

<script>
(function () {
    var shell = document.querySelector(".compare-shell");
    var data = JSON.parse(shell.dataset.comparisonData);
    var cards = document.getElementById("compareCards");
    var result = document.getElementById("compareResult");
    var table = document.getElementById("compareTable");
    var selectedCars = [];
    var fields = [
        {key: "brand", label: "Marka"},
        {key: "model", label: "Model"},
        {key: "year", label: "Yıl"},
        {key: "body", label: "Kasa Tipi"},
        {key: "motor", label: "Motor"},
        {key: "transmission", label: "Vites"},
        {key: "package", label: "Paket"},
        {key: "equipment", label: "Donanım"}
    ];

    function renderCards() {
        cards.innerHTML = "";
        for (var i = 0; i < 3; i++) {
            cards.appendChild(buildCard(i));
        }
    }

    function buildCard(index) {
        var card = document.createElement("article");
        card.className = "compare-card";
        card.innerHTML = "<h2>" + (index + 1) + ". Aracı Ekle</h2><div class='covered-car' aria-hidden='true'></div>";

        fields.forEach(function (field) {
            card.appendChild(buildSelect(field, index));
        });

        var button = document.createElement("button");
        button.type = "button";
        button.className = "compare-add";
        button.textContent = "Ekle";
        button.addEventListener("click", function () {
            addCar(index, card);
        });
        card.appendChild(button);

        return card;
    }

    function buildSelect(field, index) {
        var wrap = document.createElement("label");
        wrap.className = "compare-select";
        wrap.innerHTML = "<span>" + field.label + "</span>";

        var select = document.createElement("select");
        select.name = field.key + "-" + index;
        select.dataset.key = field.key;
        fillOptions(select, field.key, null);

        select.addEventListener("change", function () {
            if (field.key === "brand") {
                var modelSelect = wrap.parentElement.querySelector("select[data-key='model']");
                fillOptions(modelSelect, "model", select.value);
            }
        });

        wrap.appendChild(select);
        return wrap;
    }

    function fillOptions(select, key, brand) {
        var values = [];
        if (key === "brand") values = data.brands;
        if (key === "model") values = data.models[brand] || [];
        if (key === "year") values = data.years;
        if (key === "body") values = data.bodies;
        if (key === "motor") values = data.motors;
        if (key === "transmission") values = data.transmissions;
        if (key === "package") values = data.packages;
        if (key === "equipment") values = data.equipment;

        var label = fields.find(function (field) { return field.key === key; }).label;
        select.innerHTML = "<option value=''>" + label + "</option>" + values.map(function (value) {
            return "<option value='" + value + "'>" + value + "</option>";
        }).join("");
    }

    function addCar(index, card) {
        var car = {};
        fields.forEach(function (field) {
            var select = card.querySelector("select[data-key='" + field.key + "']");
            car[field.key] = select.value;
        });

        if (!car.brand || !car.model || !car.year) {
            alert("En az marka, model ve yıl seçmelisiniz.");
            return;
        }

        car.title = car.brand + " " + car.model;
        car.price = estimatePrice(car);
        selectedCars[index] = car;
        card.classList.add("is-added");
        renderTable();
    }

    function estimatePrice(car) {
        var base = {
            "BMW": 3900000, "Mercedes-Benz": 4200000, "Audi": 3400000, "Volvo": 3100000,
            "Volkswagen": 2100000, "Toyota": 1950000, "Honda": 1750000, "Renault": 1250000,
            "Fiat": 1050000, "Dacia": 980000, "Alfa Romeo": 2300000, "Acura": 2600000
        }[car.brand] || 1350000;
        var age = Math.max(0, new Date().getFullYear() - parseInt(car.year, 10));
        var bodyBoost = car.body === "SUV" ? 0.16 : car.body === "Coupe" ? 0.10 : 0;
        var motorBoost = car.motor === "Elektrik" ? 0.18 : parseFloat(car.motor || "1.0") >= 2 ? 0.12 : 0;
        var packageBoost = data.packages.indexOf(car.package) * 0.025;
        return Math.round(base * (1 - age * 0.052 + bodyBoost + motorBoost + packageBoost) / 100) * 100;
    }

    function renderTable() {
        var cars = selectedCars.filter(Boolean);
        if (!cars.length) {
            result.classList.add("is-hidden");
            return;
        }

        result.classList.remove("is-hidden");
        var rows = [
            ["Araç"].concat(cars.map(function (car) { return car.title; })),
            ["Tahmini Fiyat"].concat(cars.map(function (car) { return formatPrice(car.price); })),
            ["Yıl"].concat(cars.map(function (car) { return car.year || "-"; })),
            ["Kasa Tipi"].concat(cars.map(function (car) { return car.body || "-"; })),
            ["Motor"].concat(cars.map(function (car) { return car.motor || "-"; })),
            ["Vites"].concat(cars.map(function (car) { return car.transmission || "-"; })),
            ["Paket"].concat(cars.map(function (car) { return car.package || "-"; })),
            ["Donanım"].concat(cars.map(function (car) { return car.equipment || "-"; }))
        ];

        table.innerHTML = rows.map(function (row, rowIndex) {
            return "<tr>" + row.map(function (cell, cellIndex) {
                var tag = rowIndex === 0 || cellIndex === 0 ? "th" : "td";
                return "<" + tag + ">" + cell + "</" + tag + ">";
            }).join("") + "</tr>";
        }).join("");
    }

    function formatPrice(value) {
        return value.toLocaleString("tr-TR") + " TL";
    }

    document.getElementById("clearCompare").addEventListener("click", function () {
        selectedCars = [];
        result.classList.add("is-hidden");
        renderCards();
    });

    renderCards();
})();
</script>
