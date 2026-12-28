<?php

declare(strict_types=1);

/**
 * Runner CLI untuk seeder PDO JADSTAR.
 *
 * Penggunaan:
 *   php database/seeders/run.php          # hanya seeder referensi/baku
 *   php database/seeders/run.php --dev    # seeder referensi + dev/uji (diblokir di APP_ENV=production)
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Skrip ini hanya boleh dijalankan melalui PHP CLI.\n");
    exit(1);
}

$rootDir = dirname(__DIR__, 2);
$envFile = $rootDir . DIRECTORY_SEPARATOR . '.env';

if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $trimmed, 2);
            $key = trim($key);
            $value = trim($value);
            if ($key !== '' && getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }
}

$includeDev = in_array('--dev', $argv, true);
$appEnv = strtolower((string) (getenv('APP_ENV') ?: 'local'));

if ($includeDev && $appEnv === 'production') {
    fwrite(STDERR, "DITOLAK: Seeder --dev tidak boleh dijalankan saat APP_ENV=production.\n");
    exit(1);
}

$host = (string) (getenv('DB_HOST') ?: '127.0.0.1');
$port = (string) (getenv('DB_PORT') ?: '3306');
$database = (string) (getenv('DB_DATABASE') ?: 'jadstar');
$username = (string) (getenv('DB_USERNAME') ?: 'root');
$password = (string) (getenv('DB_PASSWORD') ?: '');
$charset = (string) (getenv('DB_CHARSET') ?: 'utf8mb4');

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $database, $charset);

$pdo = new PDO($dsn, $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Muat dan jalankan semua file seeder dalam satu folder secara berurutan (deterministik)
// agar dependensi antar tabel terpenuhi; hentikan lebih awal jika file tidak mengembalikan callable.
$runDir = static function (PDO $pdo, string $dir, string $label): void {
    $files = glob($dir . DIRECTORY_SEPARATOR . '*.php');
    if ($files === false) {
        return;
    }
    sort($files);
    fwrite(STDOUT, "Menjalankan seeder {$label}...\n");
    foreach ($files as $file) {
        $seeder = require $file;
        if (!is_callable($seeder)) {
            throw new RuntimeException('Seeder tidak mengembalikan callable: ' . basename($file));
        }
        $seeder($pdo);
        fwrite(STDOUT, '  [ok] ' . basename($file) . "\n");
    }
};

$pdo->beginTransaction();
try {
    $runDir($pdo, __DIR__ . DIRECTORY_SEPARATOR . 'reference', 'reference');
    if ($includeDev) {
        $runDir($pdo, __DIR__ . DIRECTORY_SEPARATOR . 'dev', 'dev');
    }
    $pdo->commit();
    fwrite(STDOUT, "Selesai.\n");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Gagal menjalankan seeder: ' . $e->getMessage() . "\n");
    exit(1);
}
