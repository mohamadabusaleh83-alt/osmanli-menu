<?php
/**
 * ====================================================================
 * Project: OSMANLI - ABU SEIR 1854 (عصملي) | Digital Restaurant Menu
 * Developer: Mohamad Abu Saleh
 * Phone / WhatsApp: +972598600230 (https://wa.me/972598600230)
 * Email: mohamadabusaleh83@gmail.com
 * LinkedIn: https://www.linkedin.com/in/mohamad-abu-saleh-598255350
 * ====================================================================
 * 
 * index.php - الواجهة العامة لمنيو عصملي - أبو سير 1854
 */

require_once __DIR__ . '/security_helpers.php';
sendSecurityHeaders();
require_once __DIR__ . '/db.php';

$db_items = [];
$db_variants = [];
$db_addons = [];
$db_trays = [];
$db_load_error = null;

try {
    $pdo = getDBConnection();
    // جلب الأصناف المتوفرة فقط مرتبة بحسب ترتيب الأقسام (sort_order ASC, id ASC)
    $stmt = $pdo->query("SELECT * FROM menu_items WHERE is_available = 1 ORDER BY sort_order ASC, id ASC");
    $db_items = $stmt->fetchAll();

    // جلب الأحجام والأسعار لكل صنف
    $varStmt = $pdo->query("SELECT * FROM item_variants ORDER BY item_id ASC, price ASC, id ASC");
    $raw_variants = $varStmt->fetchAll();
    foreach ($raw_variants as $v) {
        $db_variants[$v['item_id']][] = $v;
    }

    // جلب الإضافات المتوفرة (is_available = 1)
    $addStmt = $pdo->query("SELECT * FROM item_addons WHERE is_available = 1 ORDER BY id ASC");
    $db_addons = $addStmt->fetchAll();

    // جلب صواني التواصي ورهنها (is_active = 1)
    try {
        $trayStmt = $pdo->query("SELECT id, tray_label, deposit_amount, notes, sort_order FROM tray_deposits WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
        $db_trays = $trayStmt->fetchAll();
    } catch (PDOException $e) {
        $db_trays = [];
    }
} catch (Exception $e) {
    error_log('Osmanli menu load error: ' . $e->getMessage());
    $db_load_error = 'تعذر جلب أحدث بيانات المنيو مؤقتاً. يرجى المحاولة بعد قليل.';
}

// الترتيب الرسمي المعتمد للأقسام
$categories_order = [
    'الكنافة',
    'حلويات شرقية وتركية وشامية',
    'البوكسات والمشكل',
    'النثريات والإضافات (البوظة، القشطة، النواشف)',
    'المشاريب'
];

// تجميع الأصناف أولاً
$raw_grouped = [];
foreach ($db_items as $item) {
    $cat = $item['category'];
    if (!isset($raw_grouped[$cat])) {
        $raw_grouped[$cat] = [];
    }
    $raw_grouped[$cat][] = $item;
}

// بناء مصفوفة العرض بحسب التسلسل الدقيق المطلوب
$grouped_menu = [];
foreach ($categories_order as $cat_name) {
    if (isset($raw_grouped[$cat_name])) {
        $grouped_menu[$cat_name] = $raw_grouped[$cat_name];
        unset($raw_grouped[$cat_name]);
    }
}
// إضافة أي أقسام أخرى إن وجدت
foreach ($raw_grouped as $cat_name => $items) {
    $grouped_menu[$cat_name] = $items;
}

// أيقونات الأقسام المعتمدة
$category_icons = [
    'الكنافة' => 'fa-fire-burner',
    'حلويات شرقية وتركية وشامية' => 'fa-gem',
    'البوكسات والمشكل' => 'fa-box-open',
    'النثريات والإضافات (البوظة، القشطة، النواشف)' => 'fa-ice-cream',
    'المشاريب' => 'fa-bottle-water',
    'كنافة' => 'fa-fire-burner',
    'حلويات شرقية وتركية' => 'fa-gem',
    'نثريات ومعمول' => 'fa-box-archive',
    'مشروبات' => 'fa-bottle-water',
];

// وصف فرعي لكل قسم
$category_subtitles = [
    'الكنافة' => 'أصالة الكنافة النابلسية بالسمن البلدي والجبنة البلدية الفاخرة على جمر الفحم',
    'حلويات شرقية وتركية وشامية' => 'تشكيلة الحلويات التراثية والتركية الفاخرة بأجود المكونات',
    'البوكسات والمشكل' => 'تشكيلات مشكلة وهدايا فاخرة لكافة المناسبات والزيارات',
    'النثريات والإضافات (البوظة، القشطة، النواشف)' => 'معمول العيد، بوظة فاخرة، قشطة بلدية ونواشف طازجة',
    'المشاريب' => 'مشروبات باردة ومنعشة',
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>عصملي - OSMANLI (ABU SEIR 1854) | منيو الحلويات والكنافة - نابلس</title>
  
  <!-- Meta & Branding -->
  <meta name="description" content="عصملي - OSMANLI (ABU SEIR 1854) - منيو الكنافة والحلويات الشامية والتراثية - نابلس - رفيديا - مقابل الأكاديمية">
  <meta name="theme-color" content="#0e2a22">

  <!-- Google Fonts: Cairo, Amiri, Cinzel -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,700;1,400&family=Cairo:wght@300;400;600;700;800;900&family=Cinzel:wght@700;800;900&display=swap" rel="stylesheet">
  
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <link rel="stylesheet" href="style.css?v=<?= @filemtime(__DIR__ . '/style.css') ?: '20261208' ?>">
  <style>
    .db-warning-banner {
      background: rgba(220, 53, 69, 0.2);
      border: 1px solid #dc3545;
      color: #ff8b94;
      padding: 15px;
      border-radius: 12px;
      margin: 20px auto;
      max-width: 900px;
      text-align: center;
      font-size: 0.95rem;
    }
  </style>
</head>
<body>

  <!-- Top Announcement Bar -->
  <aside class="top-announcement" aria-label="معلومات المحل والدوام">
    <div class="container announcement-content">
      <div class="announcement-left">
        <span><i class="fa-solid fa-crown gold-icon"></i> <strong>عصملي - OSMANLI (ABU SEIR 1854)</strong></span>
        <span class="location-badge"><i class="fa-solid fa-location-dot"></i> نابلس - رفيديا - مقابل الأكاديمية</span>
      </div>
      <div class="announcement-right">
        <span class="hours-badge"><i class="fa-regular fa-clock"></i> 11:00 صباحاً – 12:00 منتصف الليل</span>
        <a href="tel:0598001608" class="contact-pill" title="اتصال هاتفي مباشر"><i class="fa-solid fa-phone"></i> <span dir="ltr">0598001608</span></a>
        <a href="https://wa.me/970598001608" target="_blank" rel="noopener noreferrer" class="contact-pill whatsapp-pill" title="محادثة واتساب"><i class="fa-brands fa-whatsapp"></i> واتساب</a>
      </div>
    </div>
  </aside>

  <!-- Main Header -->
  <header class="main-header" role="banner">
    <div class="container header-container">
      <div class="brand">
        <div class="brand-logo-icon">
          <i class="fa-solid fa-crown"></i>
        </div>
        <div class="brand-text">
          <div class="brand-title-wrap">
            <h1 class="brand-title">OSMANLI</h1>
            <span class="brand-arabic-badge">عَصْمَلِي</span>
          </div>
          <span class="brand-since">ABU SEIR 1854</span>
          <span class="brand-subtitle"><i class="fa-solid fa-location-dot gold-icon"></i> نابلس - رفيديا - مقابل الأكاديمية</span>
        </div>
      </div>

      <div class="header-actions">
        <button type="button" class="btn-action-header btn-share-header" id="btnShareMenu" title="شارك المنيو مع أحبابك">
          <i class="fa-solid fa-share-nodes"></i>
          <span class="btn-text-desktop">شارك المنيو 🔗</span>
        </button>
        <button type="button" class="btn-action-header btn-feedback-trigger" onclick="openFeedbackModal()" title="شاركنا رأيك في عصملي">
          <i class="fa-solid fa-star gold-icon"></i>
          <span class="btn-text-desktop">شاركنا رأيك ⭐</span>
        </button>
        <a href="https://www.instagram.com/osmanlipal/" target="_blank" rel="noopener noreferrer" class="btn-insta-header" title="تابعنا على إنستغرام @osmanlipal">
          <i class="fa-brands fa-instagram"></i>
          <span class="btn-text-desktop">@osmanlipal</span>
        </a>
        <a href="tel:0598001608" class="btn-call-header" title="اتصال هاتفي">
          <i class="fa-solid fa-phone"></i>
          <span class="btn-text-desktop">اتصال</span>
        </a>
      </div>
    </div>
  </header>

  <!-- Section 2: Heritage Hero Banner (Owner Spotlight) -->
  <section class="owner-spotlight-hero" aria-label="خبرة تتناقلها الأجيال">
    <div class="container">
      <div class="spotlight-frame">
        <div class="spotlight-image-container">
          <img src="images/owner_hero.jpg" alt="عصملي أبو سير 1854 - خبرة تتناقلها الأجيال" class="spotlight-img">
        </div>
        <div class="spotlight-content">
          <span class="spotlight-badge"><i class="fa-solid fa-crown gold-icon"></i> أصالة تمتد لأكثر من 170 عاماً</span>
          <h2 class="spotlight-title">خبرة تتناقلها الأجيال</h2>
          <p class="spotlight-quote">"من 1854 والحكاية مكملة... وصفات حافظت على أصالتها"</p>
          <div class="spotlight-meta">
            <span><i class="fa-solid fa-location-dot gold-icon"></i> نابلس - رفيديا - مقابل الأكاديمية</span>
            <span class="dot">•</span>
            <span><i class="fa-regular fa-clock gold-icon"></i> 11:00 ص – 12:00 منتصف الليل</span>
            <span class="dot">•</span>
            <span><i class="fa-solid fa-phone gold-icon"></i> <a href="tel:0598001608" dir="ltr">0598001608</a></span>
          </div>
        </div>
      </div>

      <!-- Heritage Story Parchment Card -->
      <div class="heritage-parchment-card" id="heritage-story">
        <div class="parchment-inner">
          <div class="parchment-header">
            <i class="fa-solid fa-scroll parchment-icon"></i>
            <div>
              <h3 class="parchment-title">عصملي – أصالة نابلس منذ عام 1854</h3>
            </div>
          </div>
          <div class="parchment-body">
            <p>
              من قلب مدينة نابلس، بدأت حكاية عائلة أبو سير مع صناعة الكنافة والحلويات عام 1854، لتنتقل هذه الحرفة عبر الأجيال وتحافظ على مكانتها في التراث النابلسي.
            </p>
            <p class="parchment-highlight">
              واليوم، تواصل عصملي هذه المسيرة، محافظةً على إرثها العريق ومقدمةً تجربة تجمع بين الأصالة وجودة الحلويات.
            </p>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- تنبيه في حال تعذر الاتصال بالقاعدة -->
  <?php if ($db_load_error): ?>
    <div class="container">
      <div class="db-warning-banner">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <strong>تنبيه:</strong> <?= htmlspecialchars($db_load_error) ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Sticky Categories Navigation -->
  <?php if (!empty($grouped_menu) || !empty($db_trays)): ?>
    <nav class="categories-nav-wrapper" id="sticky-categories-nav" aria-label="أقسام المنيو">
      <div class="container">
        <ul class="categories-list">
          <?php $idx = 0; foreach ($grouped_menu as $category_name => $cat_items): $idx++; ?>
            <?php 
              $icon = $category_icons[$category_name] ?? 'fa-utensils';
              $section_id = 'cat-section-' . md5($category_name);
            ?>
            <li>
              <a href="#<?= $section_id ?>" class="category-nav-link <?= $idx === 1 ? 'active' : '' ?>">
                <i class="fa-solid <?= $icon ?>"></i> <?= htmlspecialchars($category_name) ?>
              </a>
            </li>
          <?php endforeach; ?>
          <?php if (!empty($db_trays)): ?>
            <li>
              <a href="#cat-section-trays" class="category-nav-link <?= $idx === 0 ? 'active' : '' ?>">
                <i class="fa-solid fa-crown"></i> تواصي الكنافة بالصينية
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </nav>
  <?php endif; ?>

  <!-- Main Menu Showcase (Dynamic from MySQL) -->
  <main class="menu-main-content">
    <div class="container">

      <?php if (empty($grouped_menu) && !$db_load_error): ?>
        <div style="text-align: center; padding: 60px 20px; color: #b3c2be;">
          <i class="fa-solid fa-store-slash" style="font-size: 3rem; color: var(--color-gold); margin-bottom: 15px;"></i>
          <h3>المنيو قيد التحديث حالياً</h3>
          <p>يرجى مراجعة إدارة المطعم لتفعيل الأصناف.</p>
        </div>
      <?php else: ?>

        <?php foreach ($grouped_menu as $category_name => $items): ?>
          <?php 
            $icon = $category_icons[$category_name] ?? 'fa-utensils';
            $section_id = 'cat-section-' . md5($category_name);
            $count = count($items);
          ?>
          <section id="<?= $section_id ?>" class="menu-section">
            <div class="section-header">
              <div class="section-title-wrap">
                <i class="fa-solid <?= $icon ?> section-icon"></i>
                <div>
                  <h2 class="section-title"><?= htmlspecialchars($category_name) ?></h2>
                  <span class="section-subtitle"><?= htmlspecialchars($category_subtitles[$category_name] ?? 'تشكيلة عصملي أبو سير 1854 الفاخرة') ?></span>
                </div>
              </div>
              <span class="section-counter"><?= $count ?> صنفاً</span>
            </div>

            <div class="menu-grid">
              <?php foreach ($items as $item): ?>
                <?php
                  $variants = $db_variants[$item['id']] ?? [];
                  $raw_img = trim((string)($item['image_url'] ?? ''));
                  $has_valid_img = false;
                  if ($raw_img !== '') {
                      $has_valid_img = preg_match('#^https?://#i', $raw_img)
                          ? true
                          : is_file(__DIR__ . '/' . ltrim($raw_img, '/'));
                  }
                  $default_desc = ($category_name === 'المشاريب')
                      ? 'مشروب بارد ومنعش.'
                      : 'محضر طازجاً على الأصول التراثية بالسمن البلدي والقطر المعطر.';
                ?>
                <article class="menu-card">
                  <?php if ($has_valid_img): ?>
                    <div class="card-media-wrapper">
                      <img src="<?= htmlspecialchars($raw_img) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="card-img" loading="lazy" decoding="async" data-fallback-icon="<?= htmlspecialchars($icon) ?>" data-fallback-name="<?= htmlspecialchars($item['name']) ?>" onerror="handleCardImageError(this)">
                      <span class="card-badge"><i class="fa-solid <?= $icon ?>"></i> <?= htmlspecialchars($category_name) ?></span>
                    </div>
                  <?php else: ?>
                    <div class="card-media-wrapper card-media-pattern">
                      <div class="ottoman-pattern-art">
                        <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                        <span class="pattern-item-name"><?= htmlspecialchars($item['name']) ?></span>
                      </div>
                      <span class="card-badge"><i class="fa-solid <?= $icon ?>"></i> <?= htmlspecialchars($category_name) ?></span>
                    </div>
                  <?php endif; ?>
                  <div class="card-body">
                    <h3 class="card-title"><?= htmlspecialchars($item['name']) ?></h3>
                    <p class="card-desc"><?= htmlspecialchars($item['description'] ?: $default_desc) ?></p>
                    
                    <?php if (count($variants) > 1): ?>
                      <!-- متعدد الأحجام والأسعار (Multiple Sizes & Dynamic Pricing) -->
                      <div class="dynamic-card-pricing" data-item-id="<?= $item['id'] ?>">
                        <div class="pricing-top-row">
                          <span class="pricing-label"><i class="fa-solid fa-tags"></i> السعر:</span>
                          <div class="selected-price-display" title="السعر الحالي للحجم المحدد">
                            <span class="price-val" id="price-display-<?= $item['id'] ?>"><?= number_format($variants[0]['price'], 0) ?></span>
                            <span class="price-curr">₪</span>
                          </div>
                        </div>
                        <div class="size-chips-wrapper" role="radiogroup" aria-label="أحجام <?= htmlspecialchars($item['name']) ?>">
                          <?php foreach ($variants as $v_idx => $v): ?>
                            <button type="button" 
                                    class="size-choice-chip <?= $v_idx === 0 ? 'active' : '' ?>" 
                                    data-price="<?= number_format($v['price'], 0) ?>" 
                                    data-target="price-display-<?= $item['id'] ?>"
                                    title="<?= htmlspecialchars($v['size_name']) ?>: <?= number_format($v['price'], 0) ?> ₪"
                                    aria-pressed="<?= $v_idx === 0 ? 'true' : 'false' ?>">
                              <span class="chip-size-title"><?= htmlspecialchars($v['size_name']) ?></span>
                              <span class="chip-size-cost"><?= number_format($v['price'], 0) ?> ₪</span>
                            </button>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    <?php elseif (count($variants) === 1): ?>
                      <!-- حجم وسعر واحد محدد (Single Variant) -->
                      <div class="pricing-container">
                        <span class="pricing-label"><i class="fa-solid fa-tag"></i> السعر:</span>
                        <div class="pricing-grid">
                          <div class="price-pill">
                            <span class="size"><?= htmlspecialchars($variants[0]['size_name']) ?></span>
                            <span class="price"><?= number_format($variants[0]['price'], 0) ?> ₪</span>
                          </div>
                        </div>
                      </div>
                    <?php else: ?>
                      <!-- احتياطي: السعر الافتراضي من الصنف -->
                      <div class="pricing-container">
                        <span class="pricing-label"><i class="fa-solid fa-tag"></i> السعر:</span>
                        <div class="pricing-grid">
                          <div class="price-pill">
                            <span class="size">شخصي / طلب</span>
                            <span class="price"><?= number_format($item['price'], 0) ?> ₪</span>
                          </div>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>

            <?php if (mb_strpos($category_name, 'كنافة') !== false && !empty($db_addons)): ?>
              <?php $addons_rendered = true; ?>
              <!-- بطاقة إضافات الكنافة والحلويات الاختيارية -->
              <div class="addons-card" id="addons-section">
                <div class="addons-title">
                  <i class="fa-solid fa-ice-cream gold-icon" style="font-size: 1.4rem;"></i>
                  <h3>إضافات الكنافة والحلويات (اختيارية)</h3>
                </div>
                <div class="addons-content">
                  <p>أضف لمستك الخاصة لمذاق الكنافة الأصيل مع إضافاتنا الطازجة والفاخرة:</p>
                  <div class="addons-grid">
                    <?php foreach ($db_addons as $addon): ?>
                      <div class="addon-chip">
                        <span class="addon-name"><i class="fa-solid fa-plus gold-icon"></i> <?= htmlspecialchars($addon['name']) ?></span>
                        <span class="addon-price"><?= number_format($addon['price'], 0) ?> ₪</span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </section>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (empty($addons_rendered) && !empty($db_addons)): ?>
        <!-- بطاقة إضافات الكنافة والحلويات الاختيارية -->
        <div class="addons-card" id="addons-section" style="margin-top: 2rem;">
          <div class="addons-title">
            <i class="fa-solid fa-ice-cream gold-icon" style="font-size: 1.4rem;"></i>
            <h3>إضافات الكنافة والحلويات (اختيارية)</h3>
          </div>
          <div class="addons-content">
            <p>أضف لمستك الخاصة لمذاق الكنافة الأصيل مع إضافاتنا الطازجة والفاخرة:</p>
            <div class="addons-grid">
              <?php foreach ($db_addons as $addon): ?>
                <div class="addon-chip">
                  <span class="addon-name"><i class="fa-solid fa-plus gold-icon"></i> <?= htmlspecialchars($addon['name']) ?></span>
                  <span class="addon-price"><?= number_format($addon['price'], 0) ?> ₪</span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($db_trays)): ?>
        <!-- قسم تواصي الكنافة بالصينية -->
        <section id="cat-section-trays" class="menu-section trays-section" aria-label="تواصي الكنافة بالصينية">
          <div class="section-header">
            <div class="section-title-wrap">
              <i class="fa-solid fa-crown section-icon"></i>
              <div>
                <h2 class="section-title">تواصي الكنافة بالصينية</h2>
                <span class="section-subtitle">لكافة أنواع الكنافة النابلسية والخاصة</span>
              </div>
            </div>
            <span class="section-counter"><?= count($db_trays) ?> أحجام</span>
          </div>

          <p class="trays-notice-bar">
            <i class="fa-solid fa-circle-info gold-icon" aria-hidden="true"></i>
            <span>تبدأ التواصي من 2 كيلو – رهن الصينية مسترد بالكامل عند إرجاعها للمحل</span>
          </p>

          <div class="trays-grid" id="traysGrid">
            <?php foreach ($db_trays as $tray): ?>
              <?php $is_wide_tray = (mb_strpos((string)$tray['tray_label'], 'صدر كبير') !== false); ?>
              <button type="button"
                      class="tray-deposit-card <?= $is_wide_tray ? 'tray-card-wide' : '' ?>"
                      data-tray-label="<?= htmlspecialchars($tray['tray_label']) ?>"
                      data-deposit="<?= number_format((float)$tray['deposit_amount'], 0) ?>"
                      aria-pressed="false">
                <div class="tray-card-top">
                  <span class="tray-card-title"><?= htmlspecialchars($tray['tray_label']) ?></span>
                  <span class="tray-refund-badge">مسترد</span>
                </div>
                <div class="tray-card-bottom">
                  <span class="tray-deposit-label">قيمة الرهن</span>
                  <span class="tray-deposit-amount"><?= number_format((float)$tray['deposit_amount'], 0) ?> ₪</span>
                </div>
              </button>
            <?php endforeach; ?>
          </div>

          <div class="tray-order-panel" id="trayOrderPanel" hidden>
            <div class="tray-selected-summary" id="traySelectedSummary"></div>
            <div class="tray-type-selector">
              <span class="tray-type-label">اختر نوع الكنافة:</span>
              <div class="tray-type-chips" role="radiogroup" aria-label="نوع الكنافة للتواصي">
                <button type="button" class="knafeh-type-chip active" data-knafeh-type="ناعمة" aria-pressed="true">ناعمة</button>
                <button type="button" class="knafeh-type-chip" data-knafeh-type="خشنة" aria-pressed="false">خشنة</button>
                <button type="button" class="knafeh-type-chip" data-knafeh-type="بين نارين" aria-pressed="false">بين نارين</button>
                <button type="button" class="knafeh-type-chip" data-knafeh-type="أخرى" aria-pressed="false">أخرى</button>
              </div>
              <div class="tray-custom-type-wrap" id="trayCustomTypeWrap" hidden>
                <input type="text" id="trayCustomTypeInput" class="tray-custom-type-input" maxlength="80" placeholder="اكتب نوع الكنافة المطلوب (اختياري)...">
              </div>
            </div>
            <a href="https://wa.me/970598001608"
               target="_blank"
               rel="noopener noreferrer"
               class="btn-tray-whatsapp"
               id="trayWhatsappBtn">
              <i class="fa-brands fa-whatsapp"></i>
              <span>اطلب تواصي عبر واتساب</span>
            </a>
          </div>
        </section>
      <?php endif; ?>

    </div>
  </main>

  <!-- Section: Private Customer Feedback Banner -->
  <section class="feedback-banner" id="feedback-banner" aria-label="شاركنا رأيك في عصملي">
    <div class="container">
      <div class="feedback-cta-card">
        <div class="feedback-cta-content">
          <span class="feedback-cta-badge"><i class="fa-solid fa-star gold-icon"></i> رضاكم هو سر أصالتنا منذ 1854</span>
          <h2 class="feedback-cta-title">شاركنا رأيك في عصملي ⭐</h2>
          <p class="feedback-cta-desc">
            نسعد ونعتز دائماً برأيك وملاحظاتك حول جودة الكنافة، سرعة الخدمة، ومذاق الحلويات. تقييمك سري ومباشر للإدارة للمساهمة في تقديم أفضل تجربة تراثية تليق بكم.
          </p>
        </div>
        <div class="feedback-cta-action">
          <button type="button" class="btn-feedback-cta" onclick="openFeedbackModal()">
            <i class="fa-solid fa-comment-dots"></i>
            <span>أرسل رأيك وتقييمك الآن</span>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- Instagram & Social Showcase Banner -->
  <section class="instagram-banner" id="instagram-section" aria-label="متابعة إنستغرام">
    <div class="container">
      <div class="instagram-card">
        <div class="instagram-info">
          <div class="insta-badge">
            <i class="fa-brands fa-instagram"></i>
            <span>حسابنا الرسمي الموثق</span>
          </div>
          <h2 class="instagram-title">تابع أحدث صواني الكنافة والحلويات على إنستغرام</h2>
          <p class="instagram-desc">
            فيديوهات سحب الجبنة الساخنة، صواني الفحم المباشرة، ويوميات عصملي أبو سير 1854 في رفيديا. شاركنا لحظاتك الحلوة عبر وسم <strong>#عصملي_1854</strong>
          </p>
          <div class="instagram-actions">
            <a href="https://www.instagram.com/osmanlipal/" target="_blank" rel="noopener noreferrer" class="btn-instagram-cta">
              <i class="fa-brands fa-instagram"></i>
              <span>تابعنا على إنستغرام (@osmanlipal)</span>
            </a>
            <a href="https://wa.me/970598001608" target="_blank" rel="noopener noreferrer" class="btn-whatsapp-cta">
              <i class="fa-brands fa-whatsapp"></i>
              <span>تواصل عبر الواتساب (<span dir="ltr">+970598001608</span>)</span>
            </a>
          </div>
        </div>

        <div class="instagram-qr-block">
          <div class="insta-qr-frame">
            <div class="insta-qr-header">
              <i class="fa-brands fa-instagram"></i>
              <span>امسح بكاميرا هاتفك</span>
            </div>
            <div class="insta-qr-image-wrapper">
              <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=https://www.instagram.com/osmanlipal/" onerror="this.src='insta_qr.png'" alt="رمز QR لحساب إنستغرام @osmanlipal" class="insta-qr-img" width="160" height="160" loading="lazy">
            </div>
            <div class="insta-qr-footer">
              <strong>@osmanlipal</strong>
              <small>نابلس - رفيديا - مقابل الأكاديمية</small>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="main-footer">
    <div class="container footer-content">
      <div class="footer-brand">
        <div class="footer-brand-header">
          <h3>OSMANLI</h3>
          <span class="footer-brand-badge">عَصْمَلِي</span>
        </div>
        <p class="footer-since">ABU SEIR 1854 • نابلس</p>
        <p class="footer-quote">"خبرة تتناقلها الأجيال... من 1854 والحكاية مكملة"</p>
        <p class="footer-location"><i class="fa-solid fa-location-dot gold-icon"></i> <strong>نابلس - رفيديا - مقابل الأكاديمية</strong></p>
      </div>

      <div class="footer-contact">
        <h4>الدوام ومعلومات التواصل</h4>
        <p><i class="fa-regular fa-clock gold-icon"></i> <strong>ساعات الدوام:</strong> 11:00 صباحاً – 12:00 منتصف الليل <span dir="ltr">(11:00 AM - 12:00 AM)</span></p>
        <p><i class="fa-solid fa-phone gold-icon"></i> <strong>الاتصال المباشر:</strong> <a href="tel:0598001608" class="footer-link" dir="ltr">0598001608</a></p>
        <p><i class="fa-brands fa-whatsapp gold-icon"></i> <strong>الواتساب:</strong> <a href="https://wa.me/970598001608" target="_blank" rel="noopener noreferrer" class="footer-link" dir="ltr">+970598001608</a></p>
        <p><i class="fa-brands fa-instagram gold-icon"></i> <strong>إنستغرام:</strong> <a href="https://www.instagram.com/osmanlipal/" target="_blank" rel="noopener noreferrer" class="footer-link" dir="ltr">@osmanlipal</a></p>
      </div>
    </div>
    
    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>© 2026 جميع الحقوق محفوظة لـ <strong>عصملي - OSMANLI (ABU SEIR 1854)</strong> • نابلس - رفيديا - مقابل الأكاديمية</p>
        <div class="developer-signature">
          <span class="dev-text">
            تم التطوير بواسطة 
            <a href="https://www.linkedin.com/in/mohamad-abu-saleh-598255350" target="_blank" rel="noopener noreferrer" class="dev-link" title="حساب LinkedIn للمطور محمد أبو صالح">
              <i class="fa-brands fa-linkedin"></i> محمد أبو صالح
            </a>
            <span class="dev-sep">|</span>
            Developed by 
            <a href="https://www.linkedin.com/in/mohamad-abu-saleh-598255350" target="_blank" rel="noopener noreferrer" class="dev-link" title="LinkedIn Profile: Mohamad Abu Saleh">
              Mohamad Abu Saleh
            </a>
          </span>
        </div>
      </div>
    </div>
  </footer>

  <!-- ========================================================
       نافذة نظام توجيه التقييمات الذكي (Smart Review Funneling Modal)
       ======================================================== -->
  <div class="feedback-modal-overlay" id="feedbackModalOverlay" style="display: none;" onclick="if(event.target === this) closeFeedbackModal();">
    <div class="feedback-modal-dialog">
      <div class="feedback-modal-header">
        <div class="feedback-modal-title-wrap">
          <i class="fa-solid fa-crown gold-icon"></i>
          <h3 id="feedbackModalMainTitle">شاركنا رأيك في عصملي ⭐</h3>
        </div>
        <button type="button" class="feedback-close-btn" onclick="closeFeedbackModal()">&times;</button>
      </div>

      <div class="feedback-modal-body">
        <!-- 1. شريط اختيار عدد النجوم (1 إلى 5) -->
        <div class="feedback-rating-step">
          <label class="feedback-form-label">كيف تقيّم تجربتك ومذاق الحلويات في عصملي؟ <span style="color:#ff6b6b;">*</span></label>
          <div class="star-rating-selector" id="starRatingSelector">
            <button type="button" class="star-btn active" data-rating="1" title="نجمة واحدة"><i class="fa-solid fa-star"></i></button>
            <button type="button" class="star-btn active" data-rating="2" title="نجمتان"><i class="fa-solid fa-star"></i></button>
            <button type="button" class="star-btn active" data-rating="3" title="3 نجوم"><i class="fa-solid fa-star"></i></button>
            <button type="button" class="star-btn active" data-rating="4" title="4 نجوم"><i class="fa-solid fa-star"></i></button>
            <button type="button" class="star-btn active" data-rating="5" title="5 نجوم (ممتاز)"><i class="fa-solid fa-star"></i></button>
          </div>
          <input type="hidden" id="selectedRating" name="rating" value="5">
          <span class="rating-text-hint" id="ratingTextHint">ممتاز (5 من 5) ⭐</span>
        </div>

        <!-- 2. المسار الإيجابي (4 أو 5 نجوم): التوجيه لخرائط جوجل -->
        <div class="funnel-container funnel-positive" id="positiveFeedbackFunnel">
          <div class="funnel-positive-card">
            <div class="funnel-badge-wrap">
              <span class="funnel-positive-badge"><i class="fa-solid fa-heart gold-icon"></i> سعداء جداً بتجربتك!</span>
            </div>
            <h4 class="funnel-card-title">يسعدنا مشاركة تقييمك الرائع على خرائط جوجل لدعمنا ⭐</h4>
            <p class="funnel-card-desc">
              رأيك الجميل يمنحنا طاقة للاستمرار، ويساعد زوار نابلس وعشاق الكنافة والحلويات على اكتشاف نكهتنا التراثية الأصلية.
            </p>
            
            <a href="https://maps.google.com" 
               target="_blank" 
               rel="noopener noreferrer" 
               class="btn-google-maps-cta" 
               id="btnGoogleReviewLink"
               onclick="handleGoogleReviewClick()">
              <i class="fa-brands fa-google"></i>
              <span>تقييم عصملي على خرائط Google ⭐⭐⭐⭐⭐</span>
              <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>

            <div class="funnel-thanks-row">
              <button type="button" class="btn-cancel-feedback" onclick="closeFeedbackModal()">تم، شكراً لكم ❤️</button>
            </div>
          </div>
        </div>

        <!-- 3. المسار المنخفض (1 أو 2 أو 3 نجوم): ملاحظات سرية داخلية للإدارة -->
        <div class="funnel-container funnel-negative" id="negativeFeedbackFunnel" style="display: none;">
          <form id="negativeFeedbackForm" onsubmit="submitNegativeFeedbackForm(event)">
            <div class="funnel-negative-card">
              <div class="funnel-badge-wrap">
                <span class="funnel-negative-badge"><i class="fa-solid fa-hand-holding-heart"></i> نعتذر لعدم رضاك التام</span>
              </div>
              <p class="funnel-negative-intro">
                <strong>نأسف لعدم رضاك التام</strong>، يهمنا جداً سماع ملاحظتك لتحسين الخدمة فوراً.
              </p>
              <div class="feedback-confidential-banner">
                <i class="fa-solid fa-user-shield"></i>
                <span>ملاحظتك سرية وخاصة 100%، وتصل مباشرة إلى الإدارة العليا لمعالجتها دون أي نشر للعامة.</span>
              </div>

              <div class="feedback-form-group">
                <label for="negativeCustName" class="feedback-form-label">اسمك الكريم (اختياري):</label>
                <input type="text" id="negativeCustName" class="feedback-input" maxlength="100" placeholder="اسمك الكريم (اختياري)">
              </div>

              <div class="feedback-form-group">
                <label for="negativeCustComment" class="feedback-form-label">ملاحظتك أو سبب عدم الرضا: <span style="color:#ff6b6b;">*</span></label>
                <textarea id="negativeCustComment" class="feedback-textarea" rows="4" minlength="3" maxlength="1000" placeholder="نأسف لعدم رضاك التام، يهمنا جداً سماع ملاحظتك لتحسين الخدمة فوراً..." required></textarea>
              </div>

              <div class="feedback-status-msg" id="negativeFeedbackStatusMsg" style="display: none;"></div>

              <div class="feedback-modal-footer-inside">
                <button type="button" class="btn-cancel-feedback" onclick="closeFeedbackModal()">إلغاء</button>
                <button type="submit" class="btn-submit-feedback" id="btnSubmitNegativeFeedback">
                  <span>إرسال الملاحظة سراً للإدارة</span>
                  <i class="fa-solid fa-paper-plane"></i>
                </button>
              </div>
            </div>
          </form>
        </div>

      </div>
    </div>
  </div>

  <!-- صندوق الإشعارات والتنبيهات السريعة (Toast Notification) -->
  <div class="toast-notification" id="toastNotification" style="display: none;">
    <i class="fa-solid fa-circle-check" id="toastIcon"></i>
    <span id="toastMsg">تمت العملية بنجاح!</span>
  </div>

  <script src="app.js?v=<?= @filemtime(__DIR__ . '/app.js') ?: '20261208' ?>"></script>
</body>
</html>
