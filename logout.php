<?php
/**
 * logout.php - تسجيل الخروج وتدمير الجلسة بالكامل بأمان
 * Osmanli Menu Project - Admin Logout
 */

require_once __DIR__ . '/security_helpers.php';

destroyAdminSession();

header("Location: login.php?msg=logged_out");
exit;
