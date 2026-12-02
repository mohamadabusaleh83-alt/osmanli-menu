<?php
/**
 * env_loader.php - محمل متغيرات البيئة الآمن من ملف .env دون كشف الأسرار
 * Osmanli Menu Project (1854) - Safe Environment Configuration Loader
 */

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Load key=value pairs from .env into $_ENV and putenv (when enabled).
 */
function loadOsmanliEnv(): void {
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $candidates = [
        __DIR__ . DIRECTORY_SEPARATOR . '.env',
        dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env',
    ];

    foreach ($candidates as $envPath) {
        if (!@is_file($envPath) || !@is_readable($envPath)) {
            continue;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            break;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false || $eqPos === 0) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));

            if (preg_match('/^"(.*)"$/', $val, $m) || preg_match("/^'(.*)'$/", $val, $m)) {
                $val = $m[1];
            }

            if ($key === '' || getenv($key) !== false || array_key_exists($key, $_ENV)) {
                continue;
            }

            $_ENV[$key] = $val;
            @putenv($key . '=' . $val);
        }
        break;
    }
}

/**
 * Read a single environment setting from server env, $_ENV, or $_SERVER.
 */
function osmanliEnv(string $key, ?string $default = null): ?string {
    loadOsmanliEnv();
    $val = getenv($key);
    if ($val !== false) {
        return $val;
    }
    if (array_key_exists($key, $_ENV)) {
        return (string)$_ENV[$key];
    }
    if (array_key_exists($key, $_SERVER)) {
        return (string)$_SERVER[$key];
    }
    return $default;
}

/**
 * Read a comma-separated environment setting into an array of trimmed values.
 */
function osmanliEnvList(string $key): array {
    $raw = osmanliEnv($key, '');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    return array_values(array_filter(array_map('trim', explode(',', $raw)), static fn(string $v): bool => $v !== ''));
}

loadOsmanliEnv();
