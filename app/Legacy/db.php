<?php

use PHPMailer\PHPMailer\PHPMailer;

date_default_timezone_set('Europe/Istanbul');

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

$charset = 'utf8mb4';
$dbCandidates = [
    [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'db' => getenv('DB_NAME') ?: 'berateuy_sahibinden',
        'user' => getenv('DB_USER') ?: 'berateuy_php',
        'pass' => getenv('DB_PASS') ?: 'berateuy_php_database',
    ],
];

if (!getenv('DB_HOST') && !getenv('DB_NAME') && !getenv('DB_USER') && !getenv('DB_PASS')) {
    $dbCandidates[] = [
        'host' => 'localhost',
        'db' => 'sahibinden_clone',
        'user' => 'root',
        'pass' => '',
    ];
    $dbCandidates[] = [
        'host' => 'localhost',
        'db' => 'berateuy_sahibinden',
        'user' => 'root',
        'pass' => '',
    ];
}

try {
    $pdo = null;
    $lastConnectionError = null;

    foreach ($dbCandidates as $candidate) {
        try {
            $pdo = new PDO("mysql:host={$candidate['host']};dbname={$candidate['db']};charset=$charset", $candidate['user'], $candidate['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            break;
        } catch (PDOException $e) {
            $lastConnectionError = $e;
        }
    }

    if (!$pdo) {
        throw $lastConnectionError ?: new PDOException('Veritabanı bağlantısı kurulamadı.');
    }

    ensureUserMailColumns($pdo);
} catch (PDOException $e) {
    throw $e;
}

function ensureUserMailColumns(PDO $pdo)
{
    $columns = [
        'name' => 'VARCHAR(200) NULL',
        'first_name' => 'VARCHAR(100) NULL',
        'last_name' => 'VARCHAR(100) NULL',
        'verification_code' => 'VARCHAR(20) NULL',
        'is_verified' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'reset_token' => 'VARCHAR(128) NULL',
        'reset_expires' => 'DATETIME NULL',
    ];

    foreach ($columns as $column => $definition) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = ?");
            $stmt->execute([$column]);

            if ((int) $stmt->fetchColumn() === 0) {
                $pdo->exec("ALTER TABLE users ADD COLUMN `$column` $definition");

                if ($column === 'first_name') {
                    try {
                        $pdo->exec("UPDATE users SET first_name = name WHERE first_name IS NULL AND name IS NOT NULL");
                    } catch (Throwable $ignored) {
                    }
                }
            }
        } catch (Throwable $e) {
            mailLog('Kullanıcı mail kolon kontrolü atlandı: ' . $e->getMessage());
        }
    }
}

function userColumnExists(PDO $pdo, string $column): bool
{
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = ?");
        $stmt->execute([$column]);

        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function siteBaseUrl(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');

    return $scheme . '://' . $host;
}

function mailLog(string $message)
{
    $logDir = dirname(__DIR__, 2) . '/storage/logs';

    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }

    @file_put_contents($logDir . '/mail.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
}

function mailGonder($aliciEmail, $aliciAdi, $konu, $mesaj)
{
    $host = getenv('MAIL_HOST') ?: 'mail.berattoraman.com.tr';
    $requestedPort = (int) (getenv('MAIL_PORT') ?: 587);
    $username = getenv('MAIL_USERNAME') ?: 'sistem@berattoraman.com.tr';
    $password = getenv('MAIL_PASSWORD') ?: '@5259=12@Be';
    $fromName = getenv('MAIL_FROM_NAME') ?: 'BeratToraman';

    $smtpProfiles = [
        [
            'host' => $host,
            'port' => $requestedPort,
            'secure' => $requestedPort === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS,
        ],
        [
            'host' => $host,
            'port' => 465,
            'secure' => PHPMailer::ENCRYPTION_SMTPS,
        ],
        [
            'host' => $host,
            'port' => 587,
            'secure' => PHPMailer::ENCRYPTION_STARTTLS,
        ],
    ];

    $lastError = '';

    foreach ($smtpProfiles as $profile) {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $profile['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->SMTPSecure = $profile['secure'];
            $mail->Port = $profile['port'];
            $mail->Timeout = 20;
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->isHTML(true);
            $mail->setFrom($username, $fromName);
            $mail->addAddress($aliciEmail, $aliciAdi ?: $aliciEmail);
            $mail->Subject = $konu;
            $mail->Body = $mesaj;
            $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], PHP_EOL, $mesaj)));
            $mail->send();

            mailLog("Mail gönderildi: {$aliciEmail} | {$konu} | {$profile['host']}:{$profile['port']}");
            return true;
        } catch (Throwable $e) {
            $lastError = $mail->ErrorInfo ?: $e->getMessage();
            mailLog("Mail gönderilemedi: {$aliciEmail} | {$konu} | {$profile['host']}:{$profile['port']} | {$lastError}");
        }
    }

    return 'Mail gönderilemedi. Son hata: ' . $lastError;
}
