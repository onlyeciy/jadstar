<?php

declare(strict_types=1);

/**
 * Muat variabel lingkungan dari file .env di root proyek.
 */
function loadEnv(string $envPath): array
{
    $vars = [];
    if (!is_file($envPath)) {
        return $vars;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $vars;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $value = trim(substr($trimmed, $pos + 1));
        $vars[$key] = $value;
    }

    return $vars;
}

$env = loadEnv(dirname(__DIR__) . '/.env');

$appName = $env['APP_NAME'] ?? 'JADSTAR';
$dbHost = $env['DB_HOST'] ?? '127.0.0.1';
$dbPort = $env['DB_PORT'] ?? '3306';
$dbName = $env['DB_DATABASE'] ?? 'jadstar';
$dbUser = $env['DB_USERNAME'] ?? 'root';
$dbPass = $env['DB_PASSWORD'] ?? '';
$dbCharset = $env['DB_CHARSET'] ?? 'utf8mb4';

$dbStatus = 'Gagal';
$dbMessage = '';

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $dbHost,
        $dbPort,
        $dbName,
        $dbCharset
    );
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    $dbStatus = 'Berhasil';
    $dbMessage = "Terhubung ke database '{$dbName}' (MySQL/MariaDB {$version})";
    http_response_code(200);
} catch (PDOException $e) {
    $dbMessage = $e->getMessage();
    http_response_code(500);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?> - Ready</title>
    <link rel="stylesheet" href="/jadstar/assets/css/app.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 flex items-center justify-center p-6">
    <main class="w-full max-w-lg rounded-xl bg-white p-8 shadow-sm border border-slate-200 space-y-4">
        <h1 class="text-2xl font-bold text-slate-900"><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-sm text-slate-600">Aplikasi kosong berhasil berjalan di XAMPP.</p>
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="py-2 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">HTTP Status</dt>
                <dd class="font-semibold text-emerald-600"><?= http_response_code() ?></dd>
            </div>
            <div class="py-2 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">PHP Version</dt>
                <dd class="font-mono text-slate-800"><?= PHP_VERSION ?></dd>
            </div>
            <div class="py-2 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">PDO MySQL</dt>
                <dd class="font-semibold <?= $dbStatus === 'Berhasil' ? 'text-emerald-600' : 'text-red-600' ?>">
                    <?= htmlspecialchars($dbStatus, ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>
            <div class="py-2">
                <dt class="font-medium text-slate-500 mb-1">Detail Koneksi</dt>
                <dd class="font-mono text-xs text-slate-700 break-all"><?= htmlspecialchars($dbMessage, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
        </dl>
    </main>
</body>
</html>
