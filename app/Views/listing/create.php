<?php
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$postedDetail = static function ($key, $default = '') {
    return $_POST['details'][$key] ?? $default;
};

$posted = static function ($key, $default = '') {
    return $_POST[$key] ?? $default;
};
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ücretsiz İlan Ver | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/home.css?v=8">
    <link rel="stylesheet" href="/public/add-listing.css?v=3">
</head>
<body class="listing-create-body">
<?php require base_path('app/Legacy/header.php'); ?>

<main class="listing-create-page">
    <section class="listing-create-hero">
        <div>
            <span class="hero-kicker">Ücretsiz ilan ver</span>
            <h1><?= $showForm ? 'İlan bilgilerini gir' : 'Kategori seç' ?></h1>
            <p>Seçtiğin kategoriye göre yalnızca ilgili ilan detaylarını gösteriyoruz. Emlakta kilometre, araçta oda sayısı gibi alakasız alanlar artık çıkmaz.</p>
        </div>
        <a href="add-listing" class="change-category-link">Baştan seç</a>
    </section>

    <?php if ($categoryPath): ?>
        <nav class="listing-breadcrumb" aria-label="Kategori yolu">
            <a href="add-listing">Kategori</a>
            <?php foreach ($categoryPath as $category): ?>
                <span>></span>
                <a href="add-listing?cat_id=<?= (int) $category['id'] ?>"><?= $e($category['title']) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if (!$showForm): ?>
        <section class="category-picker">
            <div class="section-heading">
                <h2><?= $currentCategory ? $e($currentCategory['title']) . ' alt kategorileri' : 'İlan kategorisi seçiniz' ?></h2>
                <p>İlan formu, en son alt kategoriyi seçtiğinde otomatik olarak hazırlanır.</p>
            </div>

            <?php if (!$subCategories): ?>
                <div class="empty-state">Bu kategori için alt kategori bulunamadı.</div>
            <?php endif; ?>

            <div class="category-grid">
                <?php foreach ($subCategories as $category): ?>
                    <a class="category-card" href="add-listing?cat_id=<?= (int) $category['id'] ?>">
                        <span class="category-card-icon"><i class="fa-solid <?= $e($category['icon'] ?: 'fa-folder') ?>"></i></span>
                        <strong><?= $e($category['title']) ?></strong>
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <form class="listing-form" method="POST" enctype="multipart/form-data">
            <input type="hidden" id="mobileUploadToken" value="<?= $e($mobileUploadToken ?? '') ?>">
            <?php if ($error): ?>
                <div class="form-alert"><?= $e($error) ?></div>
            <?php endif; ?>

            <section class="form-panel">
                <div class="panel-title">
                    <h2>Temel Bilgiler</h2>
                    <span><?= $e($currentCategory['title'] ?? '') ?></span>
                </div>

                <div class="form-grid two">
                    <label class="field wide">
                        <span>İlan Başlığı</span>
                        <input type="text" name="title" required value="<?= $e($posted('title')) ?>" placeholder="Örn: Sahibinden satılık temiz daire">
                    </label>
                    <label class="field">
                        <span>Fiyat (TL)</span>
                        <input type="number" name="price" min="0" step="1" required value="<?= $e($posted('price')) ?>" placeholder="Örn: 1250000">
                    </label>
                </div>
            </section>

            <?php foreach ($fieldGroups as $group): ?>
                <section class="form-panel">
                    <div class="panel-title">
                        <h2><?= $e($group['title']) ?></h2>
                    </div>

                    <div class="form-grid two">
                        <?php foreach ($group['fields'] as $field): ?>
                            <?php if (($field['type'] ?? 'text') === 'checkbox'): ?>
                                <label class="checkbox-field">
                                    <input type="checkbox" name="details[<?= $e($field['key']) ?>]" value="1" <?= isset($_POST['details'][$field['key']]) ? 'checked' : '' ?>>
                                    <span><?= $e($field['label']) ?></span>
                                </label>
                            <?php elseif (($field['type'] ?? 'text') === 'select'): ?>
                                <label class="field">
                                    <span><?= $e($field['label']) ?></span>
                                    <select name="details[<?= $e($field['key']) ?>]">
                                        <option value="">Seçiniz</option>
                                        <?php foreach ($field['options'] as $option): ?>
                                            <option value="<?= $e($option) ?>" <?= (string) $postedDetail($field['key']) === (string) $option ? 'selected' : '' ?>>
                                                <?= $e($option) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                            <?php else: ?>
                                <label class="field">
                                    <span><?= $e($field['label']) ?></span>
                                    <input
                                        type="<?= $e($field['type'] ?? 'text') ?>"
                                        name="details[<?= $e($field['key']) ?>]"
                                        value="<?= $e($postedDetail($field['key'])) ?>"
                                        placeholder="<?= $e($field['placeholder'] ?? '') ?>"
                                    >
                                </label>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <section class="form-panel">
                <div class="panel-title">
                    <h2>Konum</h2>
                </div>
                <div class="form-grid two">
                    <label class="field">
                        <span>İl</span>
                        <select name="city_id" id="city" required>
                            <option value="">Seçiniz</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= (int) $city['id'] ?>" <?= (string) $posted('city_id') === (string) $city['id'] ? 'selected' : '' ?>>
                                    <?= $e($city['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>İlçe</span>
                        <select name="district_id" id="district" required data-selected="<?= $e($posted('district_id')) ?>">
                            <option value="">Önce il seçiniz</option>
                        </select>
                    </label>
                </div>
            </section>

            <section class="form-panel">
                <div class="panel-title">
                    <h2>Açıklama ve Fotoğraflar</h2>
                </div>
                <label class="field">
                    <span>Açıklama</span>
                    <textarea name="description" rows="6" placeholder="İlanın durumunu, öne çıkan özelliklerini ve iletişim notlarını yazın."><?= $e($posted('description')) ?></textarea>
                </label>

                <label for="fileInput" class="image-upload-wrapper">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <strong>Fotoğrafları seçmek için tıklayın</strong>
                    <span>JPG, PNG veya WEBP formatında birden fazla fotoğraf seçebilirsiniz.</span>
                    <input type="file" name="images[]" id="fileInput" multiple accept="image/*">
                </label>
                <div id="preview-container" class="preview-container"></div>

                <?php if (!empty($mobileUploadUrl)): ?>
                    <div class="mobile-upload-panel">
                        <div class="mobile-upload-copy">
                            <h3>Telefondan Fotoğraf Ekle</h3>
                            <p>QR kodu telefonunuzla okutun, galeriden fotoğrafları seçin. Yüklenen fotoğraflar bu forma otomatik gelir.</p>
                            <a href="<?= $e($mobileUploadUrl) ?>" target="_blank" rel="noopener">Mobil yükleme linkini aç</a>
                            <span id="mobileUploadStatus">Telefon fotoğrafı bekleniyor...</span>
                        </div>
                        <img
                            src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=<?= urlencode($mobileUploadUrl) ?>"
                            alt="Telefondan fotoğraf yükleme QR kodu"
                        >
                    </div>
                    <div id="mobile-images-container"></div>
                <?php endif; ?>
            </section>

            <div class="form-actions">
                <a href="add-listing?cat_id=<?= (int) $currentCategoryId ?>" class="secondary-action">Formu Temizle</a>
                <button type="submit">İlanı Yayınla</button>
            </div>
        </form>
    <?php endif; ?>
</main>

<script>
(function () {
    var city = document.getElementById("city");
    var district = document.getElementById("district");
    var fileInput = document.getElementById("fileInput");
    var previewContainer = document.getElementById("preview-container");
    var mobileUploadToken = document.getElementById("mobileUploadToken");
    var mobileImagesContainer = document.getElementById("mobile-images-container");
    var mobileUploadStatus = document.getElementById("mobileUploadStatus");
    var mobileImageFiles = {};

    function loadDistricts() {
        if (!city || !district) return;
        var cityId = city.value;
        var selectedDistrict = district.dataset.selected || "";

        if (!cityId) {
            district.innerHTML = '<option value="">Önce il seçiniz</option>';
            return;
        }

        district.innerHTML = '<option value="">Yükleniyor...</option>';
        fetch("ajax_districts?city_id=" + encodeURIComponent(cityId))
            .then(function (response) { return response.text(); })
            .then(function (html) {
                district.innerHTML = html;
                if (selectedDistrict) {
                    district.value = selectedDistrict;
                }
            })
            .catch(function () {
                district.innerHTML = '<option value="">İlçeler alınamadı</option>';
            });
    }

    if (city) {
        city.addEventListener("change", function () {
            if (district) district.dataset.selected = "";
            loadDistricts();
        });
        if (city.value) loadDistricts();
    }

    if (fileInput && previewContainer) {
        fileInput.addEventListener("change", function (event) {
            Array.prototype.slice.call(previewContainer.querySelectorAll(".preview-box-local")).forEach(function (box) {
                box.remove();
            });
            Array.prototype.forEach.call(event.target.files || [], function (file) {
                if (!file.type.match("image.*")) return;
                var reader = new FileReader();
                reader.onload = function (readerEvent) {
                    var box = document.createElement("div");
                    box.className = "preview-box preview-box-local";
                    box.innerHTML = '<img src="' + readerEvent.target.result + '" alt="">';
                    previewContainer.appendChild(box);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    function renderMobileImages(images) {
        if (!previewContainer || !mobileImagesContainer) return;

        images.forEach(function (image) {
            if (!image.file || mobileImageFiles[image.file]) return;
            mobileImageFiles[image.file] = true;

            var hidden = document.createElement("input");
            hidden.type = "hidden";
            hidden.name = "mobile_images[]";
            hidden.value = image.file;
            mobileImagesContainer.appendChild(hidden);

            var box = document.createElement("div");
            box.className = "preview-box preview-box-mobile";
            box.innerHTML = '<img src="' + image.url + '" alt=""><span>Telefon</span>';
            previewContainer.appendChild(box);
        });

        if (mobileUploadStatus) {
            var count = Object.keys(mobileImageFiles).length;
            mobileUploadStatus.textContent = count > 0
                ? count + " telefon fotoğrafı forma eklendi."
                : "Telefon fotoğrafı bekleniyor...";
        }
    }

    function pollMobileImages() {
        if (!mobileUploadToken || !mobileUploadToken.value) return;

        fetch("ajax-mobile-images?token=" + encodeURIComponent(mobileUploadToken.value))
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                if (payload && payload.ok) renderMobileImages(payload.images || []);
            })
            .catch(function () {});
    }

    if (mobileUploadToken && mobileUploadToken.value) {
        pollMobileImages();
        window.setInterval(pollMobileImages, 3500);
    }
})();
</script>

<?php require base_path('app/Legacy/footer.php'); ?>
