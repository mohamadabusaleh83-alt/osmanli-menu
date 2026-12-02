<?php
/**
 * config.php - ملف الإعدادات العامة لمشروع عصملي (OSMANLI Configuration)
 */

require_once __DIR__ . '/env_loader.php';

if (!defined('DB_HOST')) define('DB_HOST', osmanliEnv('DB_HOST', 'localhost') ?: 'localhost');
if (!defined('DB_USER')) define('DB_USER', osmanliEnv('DB_USER', 'root') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', osmanliEnv('DB_PASS', '') ?? '');
if (!defined('DB_NAME')) define('DB_NAME', osmanliEnv('DB_NAME', 'osmanli_db') ?: 'osmanli_db');
if (!defined('DB_PORT')) define('DB_PORT', (int)(osmanliEnv('DB_PORT', '3306') ?: 3306));
if (!defined('APP_NAME')) define('APP_NAME', 'عصملي - أبو سير 1854');
if (!defined('BASE_URL')) define('BASE_URL', osmanliEnv('BASE_URL', '/asmali/') ?: '/asmali/');

require_once __DIR__ . '/db.php';
