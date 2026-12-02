<?php
/**
 * security_helpers.php - دوال الأمان المشتركة للجلسات، CSRF، التوجيه الآمن، والحد من محاولات الدخول
 * Osmanli Menu Project (1854) - Shared Security Middleware Helpers
 */

if (!defined('OSMANLI_SESSION_IDLE_TIMEOUT')) {
    define('OSMANLI_SESSION_IDLE_TIMEOUT', 1800); // 30 دقيقة من عدم النشاط
}
if (!defined('OSMANLI_SESSION_ABS_TIMEOUT')) {
    define('OSMANLI_SESSION_ABS_TIMEOUT', 28800); // 8 ساعات كحد أقصى لعمر الجلسة
}
if (!defined('OSMANLI_LOGIN_MAX_ATTEMPTS')) {
    define('OSMANLI_LOGIN_MAX_ATTEMPTS', 5);
}
if (!defined('OSMANLI_LOGIN_WINDOW_SEC')) {
    define('OSMANLI_LOGIN_WINDOW_SEC', 300); // نافذة 5 دقائق
}
if (!defined('OSMANLI_LOGIN_COOLDOWN_SEC')) {
    define('OSMANLI_LOGIN_COOLDOWN_SEC', 120); // تهدئة مؤقتة لمدة دقيقتين (دون إغلاق دائم)
}

/**
 * إرسال ترويسات الأمان القياسية عبر HTTP عندما لا تكون الترويسات قد أُرسلت بعد.
 */
function sendSecurityHeaders(): void {
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * تحديد ما إذا كان الاتصال الحالي يتم عبر HTTPS.
 */
function isHttpsRequest(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

/**
 * تهيئة الجلسة بإعدادات كوكيز آمنة (HttpOnly, SameSite, Secure عند HTTPS).
 */
function initSecureSession(): void {
    sendSecurityHeaders();
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * إنهاء الجلسة وتدميرها مع حذف الكوكي من المتصفح بأمان.
 */
function destroyAdminSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        initSecureSession();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?? '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => (bool)($params['secure'] ?? isHttpsRequest()),
            'httponly' => true,
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * التحقق من انتهاء صلاحية الجلسة (مهلة عدم النشاط أو الحد الأقصى المطلق).
 */
function isSessionExpired(
    int $idleTimeout = OSMANLI_SESSION_IDLE_TIMEOUT,
    int $absTimeout = OSMANLI_SESSION_ABS_TIMEOUT
): bool {
    $now = time();
    $loggedInAt = isset($_SESSION['logged_in_time']) ? (int)$_SESSION['logged_in_time'] : 0;
    $lastActivity = isset($_SESSION['last_activity']) ? (int)$_SESSION['last_activity'] : $loggedInAt;

    if ($loggedInAt <= 0 || ($now - $loggedInAt) > $absTimeout) {
        return true;
    }
    if ($lastActivity <= 0 || ($now - $lastActivity) > $idleTimeout) {
        return true;
    }
    return false;
}

/**
 * تحديث وقت آخر نشاط في الجلسة.
 */
function touchSessionActivity(): void {
    $_SESSION['last_activity'] = time();
}

/**
 * الحصول على رمز CSRF الحالي في الجلسة أو توليده بأمان.
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * التحقق من صحة رمز CSRF باستخدام مقارنة آمنة زمنياً (hash_equals).
 */
function verifyCsrfToken(?string $submittedToken): bool {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submittedToken);
}

/**
 * التحقق من أمان رابط إعادة التوجيه بعد تسجيل الدخول لمنع Open Redirect.
 */
function getSafeRedirectTarget(?string $rawTarget, string $default = 'admin_menu.php'): string {
    if (!is_string($rawTarget)) {
        return $default;
    }

    $target = trim($rawTarget);
    if ($target === '' || preg_match('/[\r\n\0]/', $target)) {
        return $default;
    }

    // رفض المخططات الخارجية، الروابط النسبية للبروتوكول //، أو الشرطات المائلة العكسية
    if (
        strpos($target, '//') !== false ||
        strpos($target, '\\') !== false ||
        preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $target)
    ) {
        return $default;
    }

    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return $default;
    }

    $path = $parts['path'] ?? '';
    $basename = basename($path);
    $allowedBasenames = ['admin_menu.php'];

    if (!in_array($basename, $allowedBasenames, true)) {
        return $default;
    }

    // ضمان أن المسار محلي ضمن مسار التطبيق أو نسبي مباشر
    if ($path !== 'admin_menu.php' && !preg_match('#^/[a-zA-Z0-9_-]+/admin_menu\.php$#', $path) && $path !== '/admin_menu.php') {
        return $default;
    }

    return isset($parts['query']) && $parts['query'] !== ''
        ? $path . '?' . $parts['query']
        : $path;
}

/**
 * تحديد مجلد آمن لتخزين ملفات التقييد المؤقتة مع دعم قيود open_basedir.
 */
function getRateLimitStorageDir(): string {
    $sysTmp = rtrim((string)@sys_get_temp_dir(), DIRECTORY_SEPARATOR);
    if ($sysTmp !== '' && @is_dir($sysTmp) && @is_writable($sysTmp)) {
        return $sysTmp;
    }

    $localDir = __DIR__ . DIRECTORY_SEPARATOR . 'tmp_rl';
    if (!@is_dir($localDir)) {
        @mkdir($localDir, 0750, true);
    }
    $htaccess = $localDir . DIRECTORY_SEPARATOR . '.htaccess';
    if (@is_dir($localDir) && !@is_file($htaccess)) {
        @file_put_contents($htaccess, "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
    }
    return $localDir;
}

/**
 * مسار ملف تتبع محاولات تسجيل الدخول الفاشلة (مؤقت خارج جذر الويب أو محمي بـ .htaccess).
 */
function getLoginThrottleFile(string $clientKey): string {
    $safeHash = hash('sha256', 'osmanli_login_' . $clientKey);
    return getRateLimitStorageDir() . DIRECTORY_SEPARATOR . 'osmanli_rl_' . $safeHash . '.json';
}

function getLoginClientKey(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/**
 * قراءة وكتابة ملفات التقييد المؤقت (JSON) بشكل مشترك بين الحماية من التخمين والسبام.
 */
function readTempRateLimitJson(string $file): ?array {
    if (!is_file($file)) {
        return null;
    }
    $raw = @file_get_contents($file);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($decoded) ? $decoded : null;
}

function writeTempRateLimitJson(string $file, array $data): void {
    @file_put_contents($file, json_encode($data), LOCK_EX);
}

/**
 * تنقية قائمة الطوابع الزمنية أو السجلات ضمن النافذة الزمنية المحددة.
 */
function pruneTimestampList(array $timestamps, int $now, int $windowSec): array {
    return array_values(array_filter(
        array_map('intval', $timestamps),
        static fn(int $ts): bool => ($now - $ts) <= $windowSec
    ));
}

function pruneWindowEntries(array $entries, int $now, int $windowSec): array {
    return array_values(array_filter(
        $entries,
        static fn($e): bool => is_array($e) && isset($e['ts']) && ($now - (int)$e['ts']) <= $windowSec
    ));
}

/**
 * فحص ما إذا كان العميل في فترة تهدئة مؤقتة بسبب كثرة المحاولات الفاشلة.
 */
function checkLoginThrottle(
    string $clientKey,
    int $maxAttempts = OSMANLI_LOGIN_MAX_ATTEMPTS,
    int $windowSec = OSMANLI_LOGIN_WINDOW_SEC,
    int $cooldownSec = OSMANLI_LOGIN_COOLDOWN_SEC
): array {
    $data = readTempRateLimitJson(getLoginThrottleFile($clientKey));
    if ($data === null) {
        return ['blocked' => false, 'retry_after' => 0, 'attempts' => 0];
    }

    $now = time();
    $blockedUntil = (int)($data['blocked_until'] ?? 0);
    if ($blockedUntil > $now) {
        return [
            'blocked'     => true,
            'retry_after' => $blockedUntil - $now,
            'attempts'    => count($data['failures'] ?? []),
        ];
    }

    $failures = pruneTimestampList($data['failures'] ?? [], $now, $windowSec);
    if (count($failures) >= $maxAttempts) {
        return ['blocked' => true, 'retry_after' => $cooldownSec, 'attempts' => count($failures)];
    }

    return ['blocked' => false, 'retry_after' => 0, 'attempts' => count($failures)];
}

/**
 * تسجيل محاولة دخول فاشلة وتفعيل فترة تهدئة مؤقتة عند تجاوز الحد.
 */
function recordFailedLogin(
    string $clientKey,
    int $maxAttempts = OSMANLI_LOGIN_MAX_ATTEMPTS,
    int $windowSec = OSMANLI_LOGIN_WINDOW_SEC,
    int $cooldownSec = OSMANLI_LOGIN_COOLDOWN_SEC
): array {
    $file = getLoginThrottleFile($clientKey);
    $now = time();
    $data = readTempRateLimitJson($file) ?? ['failures' => [], 'blocked_until' => 0];

    $failures = pruneTimestampList($data['failures'] ?? [], $now, $windowSec);
    $failures[] = $now;

    $blockedUntil = 0;
    if (count($failures) >= $maxAttempts) {
        $blockedUntil = $now + $cooldownSec;
        $failures = []; // تصفير العداد بعد التهدئة لعدم حظر الحساب بشكل دائم
    }

    writeTempRateLimitJson($file, [
        'failures'      => $failures,
        'blocked_until' => $blockedUntil,
    ]);

    return [
        'blocked'     => $blockedUntil > $now,
        'retry_after' => $blockedUntil > $now ? ($blockedUntil - $now) : 0,
        'attempts'    => count($failures),
    ];
}

/**
 * مسح سجل المحاولات الفاشلة عند نجاح تسجيل الدخول.
 */
function clearLoginThrottle(string $clientKey): void {
    $file = getLoginThrottleFile($clientKey);
    if (is_file($file)) {
        @unlink($file);
    }
}

if (!defined('OSMANLI_FEEDBACK_MAX_SUBMISSIONS')) {
    define('OSMANLI_FEEDBACK_MAX_SUBMISSIONS', 3);
}
if (!defined('OSMANLI_FEEDBACK_WINDOW_SEC')) {
    define('OSMANLI_FEEDBACK_WINDOW_SEC', 300); // نافذة 5 دقائق
}

/**
 * مسار ملف تتبع إرسال التقييمات والملاحظات للوقاية من الإغراق والتكرار.
 */
function getFeedbackRateLimitFile(string $clientKey): string {
    $safeHash = hash('sha256', 'osmanli_feedback_' . $clientKey);
    return getRateLimitStorageDir() . DIRECTORY_SEPARATOR . 'osmanli_fb_rl_' . $safeHash . '.json';
}

/**
 * فحص حد الإرسال المتكرر والتقييمات المكررة من نفس العميل.
 */
function checkFeedbackRateLimit(
    string $clientKey,
    string $contentHash = '',
    int $maxSubmissions = OSMANLI_FEEDBACK_MAX_SUBMISSIONS,
    int $windowSec = OSMANLI_FEEDBACK_WINDOW_SEC
): array {
    $data = readTempRateLimitJson(getFeedbackRateLimitFile($clientKey));
    if ($data === null) {
        return ['blocked' => false, 'reason' => '', 'retry_after' => 0];
    }

    $now = time();
    $entries = pruneWindowEntries($data['entries'] ?? [], $now, $windowSec);

    if ($contentHash !== '') {
        foreach ($entries as $entry) {
            if (($entry['hash'] ?? '') === $contentHash) {
                $wait = max(1, $windowSec - ($now - (int)$entry['ts']));
                return ['blocked' => true, 'reason' => 'duplicate', 'retry_after' => $wait];
            }
        }
    }

    if (count($entries) >= $maxSubmissions) {
        $oldestTs = (int)$entries[0]['ts'];
        $wait = max(1, $windowSec - ($now - $oldestTs));
        return ['blocked' => true, 'reason' => 'rate_limit', 'retry_after' => $wait];
    }

    return ['blocked' => false, 'reason' => '', 'retry_after' => 0];
}

/**
 * تسجيل إرسال تقييم ناجح ضمن سجل الحد من التكرار.
 */
function recordFeedbackSubmission(
    string $clientKey,
    string $contentHash,
    int $windowSec = OSMANLI_FEEDBACK_WINDOW_SEC
): void {
    $file = getFeedbackRateLimitFile($clientKey);
    $now = time();
    $decoded = readTempRateLimitJson($file);
    $entries = is_array($decoded['entries'] ?? null)
        ? pruneWindowEntries($decoded['entries'], $now, $windowSec)
        : [];

    $entries[] = ['ts' => $now, 'hash' => $contentHash];
    writeTempRateLimitJson($file, ['entries' => $entries]);
}

/**
 * مسح سجل حد إرسال التقييمات (للاختبارات المعزولة).
 */
function clearFeedbackRateLimit(string $clientKey): void {
    $file = getFeedbackRateLimitFile($clientKey);
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * تطبيع أصل URL (scheme://host[:port]) لمطابقة قائمة CORS المصرح بها بصرامة.
 */
function normalizeOriginHeader(?string $origin): ?string {
    if (!is_string($origin) || trim($origin) === '') {
        return null;
    }
    $parts = parse_url(trim($origin));
    if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
        return null;
    }
    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    $host = strtolower($parts['host']);
    $port = '';
    if (isset($parts['port'])) {
        $portNum = (int)$parts['port'];
        $isDefaultPort = ($scheme === 'http' && $portNum === 80) || ($scheme === 'https' && $portNum === 443);
        if (!$isDefaultPort) {
            $port = ':' . $portNum;
        }
    }
    return $scheme . '://' . $host . $port;
}

/**
 * التحقق من أن طلب Origin يطابق نفس الأصل الكامل (scheme+host+port) أو CORS_ALLOWED_ORIGINS.
 */
function resolveAuthorizedRequestOrigin(): ?array {
    $rawOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (!is_string($rawOrigin) || trim($rawOrigin) === '') {
        return ['present' => false, 'allowed' => true, 'same_host' => true, 'origin' => null];
    }

    $normalizedOrigin = normalizeOriginHeader($rawOrigin);
    if ($normalizedOrigin === null) {
        return ['present' => true, 'allowed' => false, 'same_host' => false, 'origin' => null];
    }

    $serverHostHeader = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($serverHostHeader !== '') {
        $serverScheme = isHttpsRequest() ? 'https' : 'http';
        $serverOrigin = normalizeOriginHeader($serverScheme . '://' . $serverHostHeader);
        if ($serverOrigin !== null && hash_equals($serverOrigin, $normalizedOrigin)) {
            return ['present' => true, 'allowed' => true, 'same_host' => true, 'origin' => $normalizedOrigin];
        }
    }

    require_once __DIR__ . '/env_loader.php';
    foreach (osmanliEnvList('CORS_ALLOWED_ORIGINS') as $allowedRaw) {
        $allowedNorm = normalizeOriginHeader($allowedRaw);
        if ($allowedNorm !== null && hash_equals($allowedNorm, $normalizedOrigin)) {
            return ['present' => true, 'allowed' => true, 'same_host' => false, 'origin' => $normalizedOrigin];
        }
    }

    return ['present' => true, 'allowed' => false, 'same_host' => false, 'origin' => $normalizedOrigin];
}

/**
 * تطبيق رؤوس CORS الصارمة لأصل معتمد صراحة فقط (دون استخدام wildcard *).
 */
function applyStrictCorsHeaders(string $origin, string $allowedMethods = 'GET, POST, OPTIONS'): void {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: ' . $allowedMethods);
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
}
