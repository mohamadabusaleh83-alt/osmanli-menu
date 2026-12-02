<?php
/**
 * migrate.php - ترحيل قاعدة البيانات وإضافة جداول الأحجام والإضافات (CLI-Only & Non-Destructive)
 * Osmanli Menu Project (1854) - Migration for Multiple Sizes & Add-ons
 */

// 1. حظر التنفيذ عبر الويب/HTTP بالكامل (CLI-only safeguard)
if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit("403 Forbidden: Access via HTTP is disabled. This migration script may only be run from the command line.\n");
}

// 2. اشتراط تمرير راية تأكيد صريحة لمنع التشغيل العرضي
$args = $argv ?? [];
if (!in_array('--confirm-migrate', $args, true)) {
    fwrite(STDERR, "Usage: php migrate.php --confirm-migrate\n");
    fwrite(STDERR, "Safeguard: Refusing to run without explicit --confirm-migrate flag.\n");
    exit(1);
}

require_once __DIR__ . '/db.php';

try {
    $pdo = getDBConnection();

    // 3. إنشاء الجداول فقط إذا لم تكن موجودة مسبقاً (عدم مساس بالبيانات الحالية)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `item_variants` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `item_id` INT NOT NULL,
      `size_name` VARCHAR(100) NOT NULL,
      `price` DECIMAL(10, 2) NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_variant_item` FOREIGN KEY (`item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `item_addons` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `name` VARCHAR(150) NOT NULL,
      `price` DECIMAL(10, 2) NOT NULL,
      `is_available` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    echo "[1/4] Verified item_variants and item_addons tables (non-destructive).\n";

    // 4. قراءة بيانات الأحجام فقط إذا كان تنسيق الملف يطابق الترحيل الأولي
    $variants_file = __DIR__ . '/variants_from_html.json';
    $known_variants = [];
    if (is_file($variants_file)) {
        $data = json_decode(file_get_contents($variants_file), true);
        if (is_array($data)) {
            foreach ($data as $entry) {
                if (is_array($entry) && isset($entry['title'], $entry['prices']) && is_array($entry['prices'])) {
                    $known_variants[$entry['title']] = $entry['prices'];
                }
            }
        }
    }

    // 5. جلب الأصناف التي لا تملك أحجاماً بعد فقط
    $items = $pdo->query("SELECT id, name, price FROM menu_items")->fetchAll();
    $inserted_variants = 0;

    $stmt_insert_var = $pdo->prepare("INSERT INTO item_variants (item_id, size_name, price) VALUES (?, ?, ?)");
    $stmt_check_var = $pdo->prepare("SELECT COUNT(*) FROM item_variants WHERE item_id = ?");

    foreach ($items as $item) {
        $stmt_check_var->execute([$item['id']]);
        $existing_count = (int)$stmt_check_var->fetchColumn();

        if ($existing_count === 0) {
            $name = $item['name'];
            if (isset($known_variants[$name]) && !empty($known_variants[$name])) {
                foreach ($known_variants[$name] as $v) {
                    if (isset($v['size'], $v['price'])) {
                        $stmt_insert_var->execute([$item['id'], $v['size'], $v['price']]);
                        $inserted_variants++;
                    }
                }
            } else {
                $stmt_insert_var->execute([$item['id'], 'سعر موحد', $item['price']]);
                $inserted_variants++;
            }
        }
    }

    echo "[2/4] Added {$inserted_variants} missing variant(s) without overwriting existing variants.\n";

    // 6. زرع الإضافات الافتراضية فقط إذا كان الجدول فارغاً
    $addons_count = (int)$pdo->query("SELECT COUNT(*) FROM item_addons")->fetchColumn();
    if ($addons_count === 0) {
        $default_addons = [
            ['إضافة قطعة قشطة', 2.00],
            ['بوظة فانيلا', 2.00],
            ['بوظة تركية', 5.00],
            ['إضافة نوتيلا', 3.00],
        ];

        $stmt_addon = $pdo->prepare("INSERT INTO item_addons (name, price, is_available) VALUES (?, ?, 1)");
        foreach ($default_addons as $addon) {
            $stmt_addon->execute([$addon[0], $addon[1]]);
        }
        echo "[3/4] Seeded default add-ons.\n";
    } else {
        echo "[3/4] Existing add-ons preserved ({$addons_count} records).\n";
    }

    $total_variants = (int)$pdo->query("SELECT COUNT(*) FROM item_variants")->fetchColumn();
    $total_addons = (int)$pdo->query("SELECT COUNT(*) FROM item_addons")->fetchColumn();

    echo "[4/4] Migration complete: items=" . count($items) . ", variants={$total_variants}, addons={$total_addons}\n";
} catch (Exception $e) {
    fwrite(STDERR, "Migration error: " . $e->getMessage() . "\n");
    exit(1);
}
