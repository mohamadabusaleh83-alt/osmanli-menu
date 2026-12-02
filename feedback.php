<?php
/**
 * feedback.php - نقطة نهاية محمية لاستقبال تقييمات وملاحظات الزبائن من نفس النطاق
 * Private Customer Feedback Submission Endpoint
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/security_helpers.php';
sendSecurityHeaders();
require_once __DIR__ . '/db.php';

// التحقق من Origin (نفس النطاق أو أصل مصرح به صراحة في CORS_ALLOWED_ORIGINS دون wildcard *)
$originCheck = resolveAuthorizedRequestOrigin();
if (!$originCheck['allowed']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'طلب مرفوض: المصدر غير مصرح به.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($originCheck['present'] && !$originCheck['same_host'] && $originCheck['origin'] !== null) {
    applyStrictCorsHeaders($originCheck['origin'], 'POST, OPTIONS');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'طريقة الطلب غير مسموح بها.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * إرسال استجابة JSON موحدة مع رمز حالة HTTP وإغلاق التنفيذ.
 */
function sendFeedbackJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * تنظيف النصوص من محارف التحكم غير المرئية مع الإبقاء على الأسطر الجديدة.
 */
function normalizeFeedbackText(string $text, bool $allowNewlines = true): string {
    $cleaned = $allowNewlines
        ? preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text)
        : preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text);
    return trim((string)$cleaned);
}

$raw_input = file_get_contents('php://input');
if (!is_string($raw_input)) {
    $raw_input = '';
}
if (strlen($raw_input) > 16384) {
    sendFeedbackJson(413, ['success' => false, 'error' => 'حجم البيانات المرسلة كبير جداً.']);
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
$isJsonRequest = strpos($contentType, 'application/json') !== false || ($raw_input !== '' && empty($_POST));

if ($isJsonRequest) {
    $json_data = json_decode($raw_input, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($json_data)) {
        sendFeedbackJson(400, ['success' => false, 'error' => 'تنسيق بيانات الطلب غير صالح.']);
    }
    $raw_rating = $json_data['rating'] ?? null;
    $raw_comment = $json_data['comment'] ?? '';
    $raw_name = $json_data['customer_name'] ?? '';
} else {
    $raw_rating = $_POST['rating'] ?? null;
    $raw_comment = $_POST['comment'] ?? '';
    $raw_name = $_POST['customer_name'] ?? '';
}

// التحقق الصارم من نوع وقيمة التقييم (عدد صحيح بين 1 و 5 فقط)
if (is_bool($raw_rating) || is_array($raw_rating) || is_object($raw_rating)) {
    sendFeedbackJson(400, ['success' => false, 'error' => 'قيمة التقييم غير صالحة.']);
}
$rating = filter_var($raw_rating, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 5]
]);
if ($rating === false) {
    sendFeedbackJson(400, ['success' => false, 'error' => 'يرجى اختيار تقييم صحيح من 1 إلى 5 نجوم.']);
}

// التحقق من أنواع النصوص قبل المعالجة
if ($raw_comment !== null && !is_string($raw_comment)) {
    sendFeedbackJson(400, ['success' => false, 'error' => 'صيغة نص الملاحظة غير صالحة.']);
}
if ($raw_name !== null && !is_string($raw_name)) {
    sendFeedbackJson(400, ['success' => false, 'error' => 'صيغة الاسم غير صالحة.']);
}

$comment = normalizeFeedbackText((string)($raw_comment ?? ''), true);
$customer_name = normalizeFeedbackText((string)($raw_name ?? ''), false);

if ($rating <= 3) {
    $commentLen = mb_strlen($comment, 'UTF-8');
    if ($commentLen === 0) {
        sendFeedbackJson(400, ['success' => false, 'error' => 'يرجى كتابة ملاحظتك لمساعدتنا على تحسين الخدمة.']);
    }
    if ($commentLen < 3) {
        sendFeedbackJson(400, ['success' => false, 'error' => 'يرجى كتابة ملاحظة واضحة (3 أحرف على الأقل).']);
    }
    if ($commentLen > 1000) {
        sendFeedbackJson(400, ['success' => false, 'error' => 'نص الملاحظة طويل جداً (الحد الأقصى 1000 حرف).']);
    }
} else {
    if ($comment === '') {
        $comment = 'تقييم إيجابي ممتاز (تم التوجيه لخرائط جوجل)';
    } elseif (mb_strlen($comment, 'UTF-8') > 1000) {
        sendFeedbackJson(400, ['success' => false, 'error' => 'نص الملاحظة طويل جداً (الحد الأقصى 1000 حرف).']);
    }
}

if (mb_strlen($customer_name, 'UTF-8') > 100) {
    sendFeedbackJson(400, ['success' => false, 'error' => 'الاسم طويل جداً (الحد الأقصى 100 حرف).']);
}
if ($customer_name === '') {
    $customer_name = 'زبون عصملي';
}

// فحص حد الإرسال والتكرار لمنع السبام والإغراق
$clientKey = getLoginClientKey();
$contentHash = hash('sha256', $rating . '|' . mb_strtolower($comment, 'UTF-8'));
$rateStatus = checkFeedbackRateLimit($clientKey, $contentHash);
if ($rateStatus['blocked']) {
    $msg = $rateStatus['reason'] === 'duplicate'
        ? 'تم استلام هذه الملاحظة مسبقاً. شكراً لتواصلك معنا.'
        : "تم إرسال عدة تقييمات مؤخراً. يرجى الانتظار {$rateStatus['retry_after']} ثانية قبل الإرسال مجدداً.";
    sendFeedbackJson(429, ['success' => false, 'error' => $msg]);
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO customer_feedback (rating, comment, customer_name) VALUES (?, ?, ?)");
    $stmt->execute([$rating, $comment, $customer_name]);
    $insertedId = (int)$pdo->lastInsertId();

    if ($stmt->rowCount() !== 1 || $insertedId <= 0) {
        throw new RuntimeException('Insert confirmation failed.');
    }

    recordFeedbackSubmission($clientKey, $contentHash);

    sendFeedbackJson(200, [
        'success'     => true,
        'feedback_id' => $insertedId,
        'message'     => 'شكراً جزيلاً لك! رأيك يهمنا ويسعدنا دائماً في عصملي ❤️'
    ]);
} catch (Exception $e) {
    error_log('Osmanli feedback submission error: ' . $e->getMessage());
    sendFeedbackJson(500, ['success' => false, 'error' => 'تعذر حفظ التقييم حالياً. يرجى المحاولة لاحقاً.']);
}
