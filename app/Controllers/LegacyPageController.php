<?php

namespace App\Controllers;

class LegacyPageController
{
    public function render($file)
    {
        $legacyBase = base_path('app/Legacy');
        $target = $legacyBase . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file), DIRECTORY_SEPARATOR);

        if (!is_file($target)) {
            http_response_code(404);
            echo 'Sayfa bulunamadi.';
            return;
        }

        $oldIncludePath = get_include_path();
        set_include_path($legacyBase . PATH_SEPARATOR . $oldIncludePath);

        try {
            require $target;
        } finally {
            set_include_path($oldIncludePath);
        }
    }
}
