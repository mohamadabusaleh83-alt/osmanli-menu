<?php
/**
 * menu_api.php - نقطة نهاية عامة للقراءة فقط لعرض المنيو الحي من MySQL
 * Read-Only Public Menu JSON Endpoint for Vercel Static Frontend Integration
 * Osmanli Menu Project (1854)
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/security_helpers.php';
sendSecurityHeaders();
require_once __DIR__ . '/db.php';

$originCheck = resolveAuthorizedRequestOrigin();
if (!$originCheck['allowed']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'طلب مرفوض: المصدر غير مصرح به.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($originCheck['present'] && !$originCheck['same_host'] && $originCheck['origin'] !== null) {
    applyStrictCorsHeaders($originCheck['origin'], 'GET, OPTIONS');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'طريقة الطلب غير مسموح بها.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Resolve stored image paths so cross-origin clients (e.g., Vercel) load backend uploads directly.
 */
function resolveMenuAssetUrl(string $rawPath): string {
    $path = ltrim(trim($rawPath), '/');
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    $configuredBase = rtrim((string)(osmanliEnv('ASSET_BASE_URL', '') ?? ''), '/');
    if ($configuredBase === '') {
        $scheme = isHttpsRequest() ? 'https' : 'http';
        $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        $scriptDir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        if ($host !== '') {
            $configuredBase = $scheme . '://' . $host . ($scriptDir !== '' && $scriptDir !== '.' ? $scriptDir : '');
        }
    }

    return $configuredBase !== '' ? ($configuredBase . '/' . $path) : $path;
}

try {
    $pdo = getDBConnection();

    $itemsStmt = $pdo->query("SELECT id, name, description, price, category, sort_order, image_url FROM menu_items WHERE is_available = 1 ORDER BY sort_order ASC, id ASC");
    $rawItems = $itemsStmt->fetchAll();

    $varStmt = $pdo->query("SELECT item_id, size_name, price FROM item_variants ORDER BY item_id ASC, price ASC, id ASC");
    $variantsByItem = [];
    foreach ($varStmt->fetchAll() as $v) {
        $variantsByItem[(int)$v['item_id']][] = [
            'size_name' => (string)$v['size_name'],
            'price'     => (float)$v['price'],
        ];
    }

    $addStmt = $pdo->query("SELECT id, name, price FROM item_addons WHERE is_available = 1 ORDER BY id ASC");
    $addons = [];
    foreach ($addStmt->fetchAll() as $a) {
        $addons[] = [
            'id'    => (int)$a['id'],
            'name'  => (string)$a['name'],
            'price' => (float)$a['price'],
        ];
    }

    $categoriesOrder = [
        'الكنافة',
        'حلويات شرقية وتركية وشامية',
        'البوكسات والمشكل',
        'النثريات والإضافات (البوظة، القشطة، النواشف)',
        'المشروبات'
    ];

    $categorySubtitles = [
        'الكنافة' => 'أصالة الكنافة النابلسية بالسمن البلدي والجبنة البلدية الفاخرة على جمر الفحم',
        'حلويات شرقية وتركية وشامية' => 'تشكيلة الحلويات التراثية والتركية الفاخرة بأجود المكونات',
        'البوكسات والمشكل' => 'تشكيلات مشكلة وهدايا فاخرة لكافة المناسبات والزيارات',
        'النثريات والإضافات (البوظة، القشطة، النواشف)' => 'معمول العيد، بوظة فاخرة، قشطة بلدية ونواشف طازجة',
        'المشروبات' => 'مشروبات باردة ومنعشة',
    ];

    $categoryIcons = [
        'الكنافة' => 'fa-fire-burner',
        'حلويات شرقية وتركية وشامية' => 'fa-gem',
        'البوكسات والمشكل' => 'fa-box-open',
        'النثريات والإضافات (البوظة، القشطة، النواشف)' => 'fa-ice-cream',
        'المشروبات' => 'fa-bottle-water',
    ];

    $trayDeposits = [];
    try {
        $trayStmt = $pdo->query("SELECT id, tray_label, deposit_amount, notes, sort_order FROM tray_deposits WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
        foreach ($trayStmt->fetchAll() as $tr) {
            $trayDeposits[] = [
                'id'             => (int)$tr['id'],
                'tray_label'     => (string)$tr['tray_label'],
                'deposit_amount' => (float)$tr['deposit_amount'],
                'notes'          => $tr['notes'] !== null ? (string)$tr['notes'] : null,
                'sort_order'     => (int)$tr['sort_order'],
            ];
        }
    } catch (PDOException $e) {
        $trayDeposits = [];
    }

    $items = [];
    foreach ($rawItems as $row) {
        $id = (int)$row['id'];
        $cat = (string)$row['category'];
        $items[] = [
            'id'          => $id,
            'name'        => (string)$row['name'],
            'description' => (string)($row['description'] ?? ''),
            'price'       => (float)$row['price'],
            'category'    => $cat,
            'section_id'  => 'cat-section-' . md5($cat),
            'sort_order'  => (int)$row['sort_order'],
            'image_url'   => resolveMenuAssetUrl((string)$row['image_url']),
            'variants'    => $variantsByItem[$id] ?? [],
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success'            => true,
        'generated_at'       => gmdate('c'),
        'categories_order'   => $categoriesOrder,
        'category_subtitles' => $categorySubtitles,
        'category_icons'     => $categoryIcons,
        'items'              => $items,
        'addons'             => $addons,
        'tray_deposits'      => $trayDeposits,
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('Osmanli menu_api error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'تعذر جلب بيانات المنيو حالياً. يرجى المحاولة لاحقاً.',
    ], JSON_UNESCAPED_UNICODE);
}
