<?php $title = $pageTitle ?? 'Bilgilendirme'; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> | BeratToraman</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/home.css?v=8">
    <link rel="stylesheet" href="public/static.css?v=2">
    <link rel="stylesheet" href="/public/service-pages.css?v=3">
</head>
<body>
<?php require base_path('app/Legacy/header-fragment.php'); ?>
<main class="static-shell">
    <?php require base_path('app/Views/' . $contentView . '.php'); ?>
</main>
<?php require base_path('app/Legacy/footer.php'); ?>


