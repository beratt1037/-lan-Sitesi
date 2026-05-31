<?php

require dirname(__DIR__) . '/app/Support/bootstrap.php';

chdir(BASE_PATH);

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$router = require base_path('routes/web.php');
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
