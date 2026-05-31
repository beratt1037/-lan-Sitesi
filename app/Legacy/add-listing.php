<?php

if (!function_exists('base_path')) {
    require dirname(__DIR__) . '/Support/bootstrap.php';
}

(new \App\Controllers\ListingController())->create();
