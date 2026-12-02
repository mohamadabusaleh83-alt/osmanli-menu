<?php
/**
 * db.php - إعداد والاتصال بقاعدة البيانات باستخدام PDO
 * Osmanli Menu Project (1854) - Database Connection
 */

require_once __DIR__ . '/env_loader.php';

// إعدادات الاتصال (من متغيرات البيئة أو .env، مع بديل محلي للتطوير فقط)
$app_env = strtolower((string)(osmanliEnv('APP_ENV', 'local') ?? 'local'));
$db_host = osmanliEnv('DB_HOST', 'localhost') ?: 'localhost';
$db_port = osmanliEnv('DB_PORT', '3306') ?: '3306';
$db_name = osmanliEnv('DB_NAME', 'osmanli_db') ?: 'osmanli_db';
$db_user = osmanliEnv('DB_USER', 'root') ?: 'root';
$db_pass_raw = osmanliEnv('DB_PASS', '');
$db_pass = $db_pass_raw !== null ? $db_pass_raw : '';

$pdo_options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

$pdo = null;
$db_error = null;

// في بيئة الإنتاج نستخدم المضيف المحدد حصراً؛ محلياً نجرب localhost و127.0.0.1
$hosts_to_try = ($app_env === 'production')
    ? [$db_host]
    : array_values(array_unique([$db_host, 'localhost', '127.0.0.1']));

foreach ($hosts_to_try as $h) {
    try {
        $dsn = "mysql:host={$h};port={$db_port};dbname={$db_name};charset=utf8mb4";
        $pdo = new PDO($dsn, $db_user, $db_pass, $pdo_options);
        $db_host = $h;
        $db_error = null;
        break;
    } catch (PDOException $e) {
        error_log('Osmanli DB connection failed (' . $h . '): ' . $e->getMessage());
        $db_error = 'Database connection unavailable.';
    }
}

/**
 * دالة مساعدة للحصول على كائن PDO والتحقق من سلامة الاتصال
 *
 * @return PDO
 * @throws Exception
 */
function getDBConnection(): PDO {
    global $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    throw new Exception('تعذر الاتصال بقاعدة البيانات حالياً. يرجى المحاولة لاحقاً.');
}
