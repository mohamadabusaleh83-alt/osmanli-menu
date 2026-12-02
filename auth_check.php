<?php
/**
 * auth_check.php - وسيط حماية الصفحات والتحقق من صلاحيات المشرف وصلاحية الجلسة
 * Osmanli Menu Project - Admin Authentication & Authorization Middleware
 */

require_once __DIR__ . '/security_helpers.php';

initSecureSession();

$is_authenticated = isset($_SESSION['user_id'])
    && !empty($_SESSION['role'])
    && $_SESSION['role'] === 'admin';

$redirectMsg = 'auth_required';

if ($is_authenticated && isSessionExpired()) {
    destroyAdminSession();
    $is_authenticated = false;
    $redirectMsg = 'session_expired';
}

if (!$is_authenticated) {
    // في حال كانت العملية استدعاء برمجياً (AJAX / Fetch API)
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $redirectMsg === 'session_expired'
                ? 'انتهت صلاحية الجلسة. يرجى تسجيل الدخول مجدداً.'
                : 'غير مصرح لك بتنفيذ هذه العملية. يرجى تسجيل الدخول كمسؤول أولاً.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['redirect_after_login'] = getSafeRedirectTarget($_SERVER['REQUEST_URI'] ?? 'admin_menu.php');
    }

    header("Location: login.php?msg=" . $redirectMsg);
    exit;
}

touchSessionActivity();
getCsrfToken();
