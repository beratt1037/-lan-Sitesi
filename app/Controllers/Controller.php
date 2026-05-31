<?php

namespace App\Controllers;

class Controller
{
    private static $sharedPdo;

    protected function view($view, array $data = [])
    {
        extract($data, EXTR_SKIP);
        require base_path('app/Views/' . $view . '.php');
    }

    protected function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }

    protected function requireUser()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            $this->redirect('login');
        }
    }

    protected function pdo()
    {
        if (self::$sharedPdo) {
            return self::$sharedPdo;
        }

        require base_path('app/Legacy/db.php');
        self::$sharedPdo = $pdo;
        return self::$sharedPdo;
    }
}
