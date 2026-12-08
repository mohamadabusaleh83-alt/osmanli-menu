<?php
/**
 * admin_service.php - طبقة الخدمات وعمليات قاعدة البيانات للوحة تحكم المنيو
 * Osmanli Menu Project (1854) - Admin CRUD & Dashboard Data Service
 */

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Render the hidden CSRF token field for admin POST forms.
 */
function renderCsrfField(string $csrfToken): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Send HTTP 403 and terminate when an admin POST request fails CSRF verification.
 */
function rejectInvalidAdminCsrf(): void {
    error_log('Osmanli admin CSRF validation failed for action: ' . ($_POST['action'] ?? 'unknown'));
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>طلب غير مصرح به (403)</title></head><body style="font-family:Tajawal,sans-serif;background:#071712;color:#fff;text-align:center;padding:60px 20px;">';
    echo '<h2 style="color:#ff6b6b;">403 - فشل التحقق الأمني (CSRF)</h2>';
    echo '<p>انتهت صلاحية الجلسة أو رمز الأمان غير صالح. يرجى تحديث الصفحة وإعادة المحاولة.</p>';
    echo '<a href="admin_menu.php" style="display:inline-block;margin-top:15px;padding:10px 22px;background:#d4af37;color:#071712;border-radius:8px;text-decoration:none;font-weight:bold;">العودة إلى لوحة التحكم</a>';
    echo '</body></html>';
    exit;
}

/**
 * Resolve display sort order for a menu category.
 */
function getCategorySortOrder(string $category): int {
    $map = [
        'الكنافة' => 1,
        'حلويات شرقية وتركية وشامية' => 2,
        'البوكسات والمشكل' => 3,
        'النثريات والإضافات (البوظة، القشطة، النواشف)' => 4,
        'المشاريب' => 5
    ];
    return $map[$category] ?? 1;
}

/**
 * Safely delete an uploaded file located inside the uploads directory.
 */
function deleteUploadedImageIfManaged(?string $imagePath): void {
    if (!$imagePath || strpos($imagePath, 'uploads/') !== 0 || strpos($imagePath, '..') !== false) {
        return;
    }
    $fullPath = __DIR__ . '/' . $imagePath;
    if (file_exists($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Validate and store an uploaded dish image, returning its relative path.
 * Optionally defers deletion of $existingPath so callers can delete only after DB commit.
 */
function handleImageUpload($file, ?string $existingPath = null, bool $deletePrevious = true): string {
    if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $existingPath !== null ? $existingPath : '';
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new Exception("خطأ أثناء رفع الصورة: رمز الخطأ " . (int)($file['error'] ?? -1));
    }

    if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
        throw new Exception("حجم الصورة كبير جداً، الحد الأقصى المسموح به هو 10 ميغابايت.");
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || (PHP_SAPI !== 'cli' && !is_uploaded_file($tmpName)) || !is_file($tmpName)) {
        throw new Exception("الملف المرفوع غير صالح.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif'
    ];

    if (!is_string($mime) || !array_key_exists($mime, $allowedMimes)) {
        throw new Exception("صيغة الصورة غير مدعومة. الصيغ المسموحة: JPG, PNG, WEBP, GIF.");
    }

    $imgInfo = @getimagesize($tmpName);
    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1]) || ($imgInfo['mime'] ?? '') !== $mime) {
        throw new Exception("الملف المرفوع لا يطابق صورة صالحة أو أبعاده غير سليمة.");
    }

    $ext = $allowedMimes[$mime];
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'dish_' . uniqid('', true) . '_' . time() . '.' . $ext;
    $filename = str_replace('.', '', pathinfo($filename, PATHINFO_FILENAME)) . '.' . $ext;
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        throw new Exception("فشل نقل الملف المرفوع إلى مجلد uploads.");
    }

    if ($deletePrevious) {
        deleteUploadedImageIfManaged($existingPath);
    }

    return 'uploads/' . $filename;
}

/**
 * Extract size variants and prices submitted in the menu item POST form.
 */
function extractVariantsFromPost(): array {
    $names = $_POST['size_names'] ?? [];
    $prices = $_POST['size_prices'] ?? [];
    $variants = [];

    if (is_array($names) && is_array($prices)) {
        for ($i = 0; $i < count($names); $i++) {
            $sname = trim((string)($names[$i] ?? ''));
            $sprice = trim((string)($prices[$i] ?? ''));
            if ($sname !== '' && is_numeric($sprice) && floatval($sprice) >= 0) {
                $variants[] = [
                    'size_name' => $sname,
                    'price'     => floatval($sprice)
                ];
            }
        }
    }

    if (empty($variants)) {
        $singlePrice = floatval($_POST['single_price'] ?? 0);
        $variants[] = [
            'size_name' => 'سعر موحد',
            'price'     => $singlePrice
        ];
    }

    return $variants;
}

/**
 * Parse menu item fields and computed base price from the current POST payload.
 */
function extractMenuItemPayloadFromPost(): array {
    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    $customCategory = trim((string)($_POST['custom_category'] ?? ''));
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;

    if (!empty($customCategory)) {
        $category = $customCategory;
    }

    $variants = extractVariantsFromPost();
    $basePrice = min(array_column($variants, 'price'));

    return [
        'name'         => $name,
        'description'  => $description,
        'category'     => $category,
        'is_available' => $isAvailable,
        'variants'     => $variants,
        'base_price'   => $basePrice
    ];
}

/**
 * Persist item size variants, optionally clearing previous variants first.
 */
function saveItemVariants(PDO $pdo, int $itemId, array $variants, bool $replaceExisting = false): void {
    if ($replaceExisting) {
        $delStmt = $pdo->prepare("DELETE FROM item_variants WHERE item_id = ?");
        $delStmt->execute([$itemId]);
    }

    $insertStmt = $pdo->prepare("INSERT INTO item_variants (item_id, size_name, price) VALUES (?, ?, ?)");
    foreach ($variants as $v) {
        $insertStmt->execute([$itemId, $v['size_name'], $v['price']]);
    }
}

/**
 * Redirect back to admin_menu.php with an optional fragment anchor.
 */
function redirectToAdminDashboard(string $anchor = ''): void {
    $location = 'admin_menu.php' . $anchor;
    header('Location: ' . $location);
    exit;
}

/**
 * Handle creation of a new menu item and its size variants.
 */
function handleAdminAddItem(PDO $pdo): void {
    $payload = extractMenuItemPayloadFromPost();

    if (empty($payload['name'])) {
        $_SESSION['flash_error'] = 'يرجى إدخال اسم الصنف.';
    } elseif (empty($payload['category'])) {
        $_SESSION['flash_error'] = 'يرجى اختيار أو إدخال قسم للصنف.';
    } else {
        $uploadedNewImage = null;
        try {
            $imageUrl = handleImageUpload($_FILES['image'] ?? null, null, false);
            if (strpos($imageUrl, 'uploads/') === 0) {
                $uploadedNewImage = $imageUrl;
            }

            $pdo->beginTransaction();

            $sortOrder = getCategorySortOrder($payload['category']);
            $stmt = $pdo->prepare("INSERT INTO menu_items (name, description, price, category, sort_order, image_url, is_available) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $payload['name'],
                $payload['description'],
                $payload['base_price'],
                $payload['category'],
                $sortOrder,
                $imageUrl,
                $payload['is_available']
            ]);
            $newItemId = (int) $pdo->lastInsertId();

            saveItemVariants($pdo, $newItemId, $payload['variants'], false);

            $pdo->commit();
            $_SESSION['flash_success'] = "تمت إضافة الصنف [{$payload['name']}] مع " . count($payload['variants']) . " خيارات حجم وسعر بنجاح!";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            deleteUploadedImageIfManaged($uploadedNewImage);
            error_log('Admin add item DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "فشلت الإضافة بسبب خطأ في قاعدة البيانات.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            deleteUploadedImageIfManaged($uploadedNewImage);
            $_SESSION['flash_error'] = "فشلت الإضافة: " . $e->getMessage();
        }
    }

    redirectToAdminDashboard();
}

/**
 * Handle editing an existing menu item and replacing its size variants.
 */
function handleAdminEditItem(PDO $pdo): void {
    $id = intval($_POST['id'] ?? 0);
    $payload = extractMenuItemPayloadFromPost();

    if ($id <= 0 || empty($payload['name'])) {
        $_SESSION['flash_error'] = 'بيانات التعديل غير مكتملة.';
    } else {
        $uploadedNewImage = null;
        try {
            $imgStmt = $pdo->prepare("SELECT image_url FROM menu_items WHERE id = ?");
            $imgStmt->execute([$id]);
            $dbExistingImage = $imgStmt->fetchColumn();
            $existingImage = is_string($dbExistingImage) ? trim($dbExistingImage) : '';

            $imageUrl = handleImageUpload($_FILES['image'] ?? null, $existingImage, false);
            if ($imageUrl !== $existingImage && strpos($imageUrl, 'uploads/') === 0) {
                $uploadedNewImage = $imageUrl;
            }

            $pdo->beginTransaction();

            $sortOrder = getCategorySortOrder($payload['category']);
            $stmt = $pdo->prepare("UPDATE menu_items SET name = ?, description = ?, price = ?, category = ?, sort_order = ?, image_url = ?, is_available = ? WHERE id = ?");
            $stmt->execute([
                $payload['name'],
                $payload['description'],
                $payload['base_price'],
                $payload['category'],
                $sortOrder,
                $imageUrl,
                $payload['is_available'],
                $id
            ]);

            saveItemVariants($pdo, $id, $payload['variants'], true);

            $pdo->commit();
            if ($uploadedNewImage !== null) {
                deleteUploadedImageIfManaged($existingImage);
            }
            $_SESSION['flash_success'] = "تم تحديث بيانات وأسعار الصنف [{$payload['name']}] بنجاح (" . count($payload['variants']) . " أحجام)!";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            deleteUploadedImageIfManaged($uploadedNewImage);
            error_log('Admin edit item DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "فشل التعديل بسبب خطأ في قاعدة البيانات.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            deleteUploadedImageIfManaged($uploadedNewImage);
            $_SESSION['flash_error'] = "فشل التعديل: " . $e->getMessage();
        }
    }

    redirectToAdminDashboard();
}

/**
 * Handle deleting a menu item and any managed uploaded image atomically.
 */
function handleAdminDeleteItem(PDO $pdo): void {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT name, image_url FROM menu_items WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch();

            if ($item) {
                $delStmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
                $delStmt->execute([$id]);
                $pdo->commit();
                deleteUploadedImageIfManaged($item['image_url']);
                $_SESSION['flash_success'] = "تم حذف الصنف [{$item['name']}] نهائياً مع كافة أحجامه.";
            } else {
                $pdo->commit();
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin delete item DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "فشل الحذف بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard();
}

/**
 * Handle toggling availability status for a menu item.
 */
function handleAdminToggleItemStatus(PDO $pdo): void {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE menu_items SET is_available = 1 - is_available WHERE id = ?");
            $stmt->execute([$id]);

            $fetchStmt = $pdo->prepare("SELECT name, is_available FROM menu_items WHERE id = ?");
            $fetchStmt->execute([$id]);
            $row = $fetchStmt->fetch();

            if ($row) {
                $statusText = $row['is_available'] ? 'متوفر حالياً للزبائن' : 'غير متوفر (مخفي من المنيو العام)';
                $_SESSION['flash_success'] = "تم تغيير حالة الصنف [{$row['name']}] إلى: {$statusText}.";
            }
        } catch (PDOException $e) {
            error_log('Admin toggle status DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "فشل تبديل الحالة بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard();
}

/**
 * Handle adding an optional menu addon.
 */
function handleAdminAddAddon(PDO $pdo): void {
    $addonName = trim((string)($_POST['addon_name'] ?? ''));
    $addonPrice = floatval($_POST['addon_price'] ?? 0);
    if (!empty($addonName) && $addonPrice >= 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO item_addons (name, price, is_available) VALUES (?, ?, 1)");
            $stmt->execute([$addonName, $addonPrice]);
            $_SESSION['flash_success'] = "تمت إضافة الإضافة [{$addonName}] بسعر {$addonPrice} ₪ بنجاح!";
        } catch (PDOException $e) {
            error_log('Admin add addon DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "تعذر إضافة الإضافة بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard('#addons-section');
}

/**
 * Handle toggling availability for an optional menu addon.
 */
function handleAdminToggleAddon(PDO $pdo): void {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        try {
            $pdo->prepare("UPDATE item_addons SET is_available = 1 - is_available WHERE id = ?")->execute([$id]);
            $_SESSION['flash_success'] = "تم تغيير حالة توفر الإضافة بنجاح.";
        } catch (PDOException $e) {
            error_log('Admin toggle addon DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "تعذر تحديث الإضافة بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard('#addons-section');
}

/**
 * Handle deleting an optional menu addon.
 */
function handleAdminDeleteAddon(PDO $pdo): void {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        try {
            $pdo->prepare("DELETE FROM item_addons WHERE id = ?")->execute([$id]);
            $_SESSION['flash_success'] = "تم حذف الإضافة بنجاح.";
        } catch (PDOException $e) {
            error_log('Admin delete addon DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "تعذر حذف الإضافة بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard('#addons-section');
}

/**
 * Handle deleting a customer feedback entry.
 */
function handleAdminDeleteFeedback(PDO $pdo): void {
    $fid = intval($_POST['feedback_id'] ?? 0);
    if ($fid > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM customer_feedback WHERE id = ?");
            $stmt->execute([$fid]);
            $_SESSION['flash_success'] = "تم حذف ملاحظة الزبون بنجاح.";
        } catch (PDOException $e) {
            error_log('Admin delete feedback DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "تعذر حذف الملاحظة بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard('#feedback-section');
}

/**
 * Parse tray deposit payload fields from POST input.
 */
function extractTrayPayloadFromPost(): array {
    $label = trim((string)($_POST['tray_label'] ?? ''));
    $amountRaw = trim((string)($_POST['deposit_amount'] ?? '0'));
    $amount = is_numeric($amountRaw) ? floatval($amountRaw) : -1.0;
    $notes = trim((string)($_POST['notes'] ?? ''));
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    return [
        'tray_label'     => $label,
        'deposit_amount' => $amount,
        'notes'          => $notes !== '' ? $notes : null,
        'sort_order'     => $sortOrder,
        'is_active'      => $isActive,
    ];
}

/**
 * Handle adding a tray deposit option inside a PDO transaction.
 */
function handleAdminAddTray(PDO $pdo): void {
    $payload = extractTrayPayloadFromPost();
    if ($payload['tray_label'] === '' || $payload['deposit_amount'] < 0) {
        $_SESSION['flash_error'] = 'يرجى إدخال اسم الصينية وقيمة رهن صالحة.';
        redirectToAdminDashboard('#trays-section');
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO tray_deposits (tray_label, deposit_amount, notes, sort_order, is_active) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $payload['tray_label'],
            $payload['deposit_amount'],
            $payload['notes'],
            $payload['sort_order'],
            $payload['is_active'],
        ]);
        $pdo->commit();
        $_SESSION['flash_success'] = "تمت إضافة حجم التواصي [{$payload['tray_label']}] برهن {$payload['deposit_amount']} ₪ بنجاح.";
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin add tray DB error: ' . $e->getMessage());
        $_SESSION['flash_error'] = "تعذر إضافة الصينية بسبب خطأ في قاعدة البيانات.";
    }

    redirectToAdminDashboard('#trays-section');
}

/**
 * Handle editing an existing tray deposit option inside a PDO transaction.
 */
function handleAdminEditTray(PDO $pdo): void {
    $id = intval($_POST['tray_id'] ?? 0);
    $payload = extractTrayPayloadFromPost();
    if ($id <= 0 || $payload['tray_label'] === '' || $payload['deposit_amount'] < 0) {
        $_SESSION['flash_error'] = 'بيانات تعديل الصينية غير مكتملة.';
        redirectToAdminDashboard('#trays-section');
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE tray_deposits SET tray_label = ?, deposit_amount = ?, notes = ?, sort_order = ?, is_active = ? WHERE id = ?");
        $stmt->execute([
            $payload['tray_label'],
            $payload['deposit_amount'],
            $payload['notes'],
            $payload['sort_order'],
            $payload['is_active'],
            $id,
        ]);
        $pdo->commit();
        $_SESSION['flash_success'] = "تم تحديث حجم التواصي [{$payload['tray_label']}] بنجاح.";
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin edit tray DB error: ' . $e->getMessage());
        $_SESSION['flash_error'] = "تعذر تعديل الصينية بسبب خطأ في قاعدة البيانات.";
    }

    redirectToAdminDashboard('#trays-section');
}

/**
 * Handle toggling active state for a tray deposit option inside a PDO transaction.
 */
function handleAdminToggleTray(PDO $pdo): void {
    $id = intval($_POST['tray_id'] ?? 0);
    if ($id > 0) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE tray_deposits SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
            $pdo->commit();
            $_SESSION['flash_success'] = "تم تحديث حالة توفر الصينية بنجاح.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin toggle tray DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "تعذر تحديث حالة الصينية بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard('#trays-section');
}

/**
 * Handle deleting a tray deposit option inside a PDO transaction.
 */
function handleAdminDeleteTray(PDO $pdo): void {
    $id = intval($_POST['tray_id'] ?? 0);
    if ($id > 0) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM tray_deposits WHERE id = ?")->execute([$id]);
            $pdo->commit();
            $_SESSION['flash_success'] = "تم حذف الصينية من قائمة التواصي بنجاح.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin delete tray DB error: ' . $e->getMessage());
            $_SESSION['flash_error'] = "تعذر حذف الصينية بسبب خطأ في قاعدة البيانات.";
        }
    }
    redirectToAdminDashboard('#trays-section');
}

/**
 * Verify CSRF token and dispatch state-changing admin POST actions.
 */
function handleAdminPostRequest(PDO $pdo): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $submittedCsrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!verifyCsrfToken(is_string($submittedCsrf) ? $submittedCsrf : null)) {
        rejectInvalidAdminCsrf();
    }

    $action = $_POST['action'] ?? '';
    switch ($action) {
        case 'add':
            handleAdminAddItem($pdo);
            break;
        case 'edit':
            handleAdminEditItem($pdo);
            break;
        case 'delete':
            handleAdminDeleteItem($pdo);
            break;
        case 'toggle_status':
            handleAdminToggleItemStatus($pdo);
            break;
        case 'add_addon':
            handleAdminAddAddon($pdo);
            break;
        case 'toggle_addon':
            handleAdminToggleAddon($pdo);
            break;
        case 'delete_addon':
            handleAdminDeleteAddon($pdo);
            break;
        case 'add_tray':
            handleAdminAddTray($pdo);
            break;
        case 'edit_tray':
            handleAdminEditTray($pdo);
            break;
        case 'toggle_tray':
            handleAdminToggleTray($pdo);
            break;
        case 'delete_tray':
            handleAdminDeleteTray($pdo);
            break;
        case 'delete_feedback':
            handleAdminDeleteFeedback($pdo);
            break;
    }
}

/**
 * Fetch KPI metrics, filtered menu items with variants, addons, trays, and customer feedback.
 */
function fetchAdminDashboardData(PDO $pdo, string $filterCategory, string $filterStatus, string $searchQuery): array {
    $stats = $pdo->query("SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN is_available = 1 THEN 1 ELSE 0 END) AS available_count,
        SUM(CASE WHEN is_available = 0 THEN 1 ELSE 0 END) AS hidden_count,
        COUNT(DISTINCT category) AS categories_count
    FROM menu_items")->fetch();

    $variantsTotalCount = $pdo->query("SELECT COUNT(*) FROM item_variants")->fetchColumn();
    $addonsTotalCount = $pdo->query("SELECT COUNT(*) FROM item_addons")->fetchColumn();

    $feedbackStats = $pdo->query("SELECT 
        COUNT(*) AS total_feedback,
        COALESCE(AVG(rating), 0) AS avg_rating
    FROM customer_feedback")->fetch();

    $feedbackItems = $pdo->query("SELECT * FROM customer_feedback ORDER BY created_at DESC")->fetchAll();
    $categoriesList = $pdo->query("SELECT category FROM menu_items GROUP BY category ORDER BY MIN(sort_order) ASC, category ASC")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('المشاريب', $categoriesList, true)) {
        $categoriesList[] = 'المشاريب';
    }

    $sql = "SELECT * FROM menu_items WHERE 1=1";
    $params = [];

    if (!empty($filterCategory)) {
        $sql .= " AND category = ?";
        $params[] = $filterCategory;
    }

    if ($filterStatus === 'available') {
        $sql .= " AND is_available = 1";
    } elseif ($filterStatus === 'hidden') {
        $sql .= " AND is_available = 0";
    }

    if (!empty($searchQuery)) {
        $sql .= " AND (name LIKE ? OR description LIKE ?)";
        $params[] = "%{$searchQuery}%";
        $params[] = "%{$searchQuery}%";
    }

    $sql .= " ORDER BY sort_order ASC, id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    $allVariants = $pdo->query("SELECT * FROM item_variants ORDER BY price ASC")->fetchAll();
    $variantsByItem = [];
    foreach ($allVariants as $v) {
        $variantsByItem[$v['item_id']][] = $v;
    }

    foreach ($items as &$item) {
        $item['variants'] = $variantsByItem[$item['id']] ?? [];
    }
    unset($item);

    $addons = $pdo->query("SELECT * FROM item_addons ORDER BY id ASC")->fetchAll();

    $trayDeposits = [];
    try {
        $trayDeposits = $pdo->query("SELECT * FROM tray_deposits ORDER BY sort_order ASC, id ASC")->fetchAll();
    } catch (PDOException $e) {
        $trayDeposits = [];
    }

    return [
        'stats'                => $stats,
        'variants_total_count' => $variantsTotalCount,
        'addons_total_count'   => $addonsTotalCount,
        'feedback_stats'       => $feedbackStats,
        'feedback_items'       => $feedbackItems,
        'categories_list'      => $categoriesList,
        'items'                => $items,
        'addons'               => $addons,
        'tray_deposits'        => $trayDeposits
    ];
}
