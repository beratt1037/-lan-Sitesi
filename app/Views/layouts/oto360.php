<?php $title = $pageTitle ?? 'Oto360'; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Oto360</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/footer.css?v=5">
    <link rel="stylesheet" href="/public/vehicle-valuation.css?v=6">
</head>
<body class="oto-page">
<header class="oto-topbar">
    <div class="oto-topbar-inner">
        <a href="/" class="oto-brand"><span>S</span> Oto360</a>
        <nav class="oto-nav" aria-label="Oto360 menü">
            <a href="arac-degerleme">Alırken</a>
            <a href="satis-islemlerim">Satarken</a>
            <a href="oto-ekspertiz">Bakım & Onarım</a>
            <a href="kredi-teklifleri">Kredi</a>
            <a href="sifir-arac-dunyasi">Sıfır Araç Dünyası</a>
            <a href="s-aracim">S-Aracım</a>
        </nav>
        <nav class="oto-account" aria-label="Genel">
            <a href="/">Ana Sayfa</a>
        </nav>
    </div>
</header>

<div class="oto-breadcrumb">
    <a href="/">Oto360</a>
    <span>></span>
    <strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></strong>
</div>

<?php require base_path('app/Views/' . $contentView . '.php'); ?>
<?php require base_path('app/Legacy/ai-widget.php'); ?>
</body>
</html>
