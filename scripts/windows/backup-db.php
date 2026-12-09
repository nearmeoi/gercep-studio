<?php

declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Usage: php backup-db.php <source.sqlite> <destination.sqlite>\n");
    exit(1);
}

$source = $argv[1];
$destination = $argv[2];

if (! is_file($source)) {
    fwrite(STDERR, "Database tidak ditemukan: {$source}\n");
    exit(1);
}

if (file_exists($destination)) {
    unlink($destination);
}

try {
    $pdo = new PDO('sqlite:'.$source);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('VACUUM INTO '.$pdo->quote($destination));
} catch (Throwable $e) {
    fwrite(STDERR, "Backup gagal: {$e->getMessage()}\n");
    exit(1);
}

echo "Database backup dibuat: {$destination}\n";
