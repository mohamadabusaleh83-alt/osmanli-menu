<?php
/**
 * setup.php - سكريبت تهيئة وزرع قاعدة البيانات الأولي (CLI-Only & Protected)
 * Osmanli Menu Project - Database Installer & Seeder
 */

// 1. حظر التنفيذ عبر الويب/HTTP بالكامل (CLI-only safeguard)
if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit("403 Forbidden: Access via HTTP is disabled. This installer may only be run from the command line.\n");
}

// 2. اشتراط تمرير راية تأكيد صريحة لمنع التشغيل العرضي
$args = $argv ?? [];
if (!in_array('--confirm-install', $args, true)) {
    fwrite(STDERR, "Usage: php setup.php --confirm-install\n");
    fwrite(STDERR, "Safeguard: Refusing to run without explicit --confirm-install flag.\n");
    exit(1);
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'osmanli_db';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    // 3. الاتصال وفحص وجود قاعدة البيانات دون المساس بأي بيانات حالية
    $pdo_root = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $db_exists_stmt = $pdo_root->prepare(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?"
    );
    $db_exists_stmt->execute([$dbname]);
    $existing_table_count = (int)$db_exists_stmt->fetchColumn();

    if ($existing_table_count > 0) {
        fwrite(STDERR, "ABORTED: Database '{$dbname}' already contains {$existing_table_count} table(s).\n");
        fwrite(STDERR, "Safeguard: Existing database contents cannot be overwritten by setup.php.\n");
        exit(2);
    }

    $safe_dbname = str_replace('`', '``', $dbname);
    $pdo_root->exec("CREATE DATABASE IF NOT EXISTS `{$safe_dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    $schema_file = __DIR__ . '/schema.sql';
    if (!is_file($schema_file)) {
        throw new Exception("schema.sql file not found in current directory.");
    }

    $sql = file_get_contents($schema_file);
    $pdo->exec($sql);

    $uploads_dir = __DIR__ . '/uploads';
    if (!is_dir($uploads_dir)) {
        mkdir($uploads_dir, 0755, true);
    }

    echo "OK: Fresh database '{$dbname}' initialized successfully from schema.sql.\n";
    echo "IMPORTANT: Change or verify the admin password immediately before going live.\n";
} catch (Exception $e) {
    fwrite(STDERR, "Setup error: " . $e->getMessage() . "\n");
    exit(1);
}
