<?php $title = $pageTitle ?? 'Yepy'; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/public/yepy.css?v=4">
    <link rel="stylesheet" href="/public/footer.css?v=5">
</head>
<body class="yepy-page">
<header class="yepy-topbar">
    <div class="yepy-topbar-inner">
        <a href="/" class="yepy-brand"><span>S</span> yepy</a>
        <nav class="yepy-nav">
            <a href="/yepy-teklif-al">Cihaz sat</a>
            <a href="/yenilenmis-telefonlar#yenilenmis-telefonlar">Cihaz al</a>
        </nav>
        <nav class="yepy-account">
            <a href="/">Ana Sayfa</a>
        </nav>
    </div>
</header>

<?php require base_path('app/Views/' . $contentView . '.php'); ?>
<?php require base_path('app/Legacy/ai-widget.php'); ?>
</body>
</html>
