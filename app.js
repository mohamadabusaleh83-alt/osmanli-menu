/**
 * ====================================================================
 * Project: OSMANLI - ABU SEIR 1854 (عصملي) | Digital Restaurant Menu
 * Developer: Mohamad Abu Saleh
 * Phone / WhatsApp: +972598600230 (https://wa.me/972598600230)
 * Email: mohamadabusaleh83@gmail.com
 * LinkedIn: https://www.linkedin.com/in/mohamad-abu-saleh-598255350
 * ====================================================================
 */

// رابط تقييم خرائط Google لفرع عصملي - نابلس (ثابت لسهولة التحديث)
const GOOGLE_MAPS_REVIEW_URL = "https://maps.google.com"; // رابط مؤقت سهل الاستبدال
const SHARE_COPY_SUCCESS_MSG = "تم نسخ رابط المنيو بنجاح! 🔗 شاركه الآن مع أحبابك";

function getApiBaseUrl() {
  const cfg = (typeof window !== "undefined" && window.OSMANLI_API_CONFIG) ? window.OSMANLI_API_CONFIG : null;
  if (!cfg || typeof cfg.apiBaseUrl !== "string") {
    return "";
  }
  return cfg.apiBaseUrl.trim().replace(/\/+$/, "");
}

function getApiEndpoint(relativePath) {
  const base = getApiBaseUrl();
  const cleanPath = String(relativePath || "").replace(/^\/+/, "");
  return base ? `${base}/${cleanPath}` : cleanPath;
}

const RATING_HINTS = {
  1: "بحاجة لتحسين (1 من 5)",
  2: "مقبول (2 من 5)",
  3: "جيد (3 من 5)",
  4: "جيد جداً (4 من 5) ⭐",
  5: "ممتاز (5 من 5) ⭐"
};

function applyRatingSelection(rating) {
  const parsed = Number.isInteger(rating) ? rating : parseInt(rating, 10);
  const val = (parsed >= 1 && parsed <= 5) ? parsed : 5;

  const starBtns = document.querySelectorAll("#starRatingSelector .star-btn");
  const ratingInput = document.getElementById("selectedRating");
  const ratingHint = document.getElementById("ratingTextHint");
  const positiveFunnel = document.getElementById("positiveFeedbackFunnel");
  const negativeFunnel = document.getElementById("negativeFeedbackFunnel");

  if (ratingInput) ratingInput.value = val;
  if (ratingHint) ratingHint.textContent = RATING_HINTS[val] || `${val} من 5`;

  starBtns.forEach(b => {
    const bVal = parseInt(b.getAttribute("data-rating"), 10);
    if (bVal <= val) {
      b.classList.add("active");
    } else {
      b.classList.remove("active");
    }
  });

  // 4 أو 5 نجوم (تقييم إيجابي) -> مسار خرائط جوجل
  // 1 أو 2 أو 3 نجوم (تقييم منخفض) -> صندوق الملاحظات الخاص بالإدارة
  if (val >= 4) {
    if (positiveFunnel) positiveFunnel.style.display = "block";
    if (negativeFunnel) negativeFunnel.style.display = "none";
  } else {
    if (positiveFunnel) positiveFunnel.style.display = "none";
    if (negativeFunnel) negativeFunnel.style.display = "block";
  }
}

function resetNegativeFeedbackFields() {
  const commentField = document.getElementById("negativeCustComment");
  const nameField = document.getElementById("negativeCustName");
  const statusMsg = document.getElementById("negativeFeedbackStatusMsg");

  if (commentField) commentField.value = "";
  if (nameField) nameField.value = "";
  if (statusMsg) {
    statusMsg.style.display = "none";
    statusMsg.textContent = "";
  }
}

function handleCardImageError(img) {
  if (!img || (img.dataset && img.dataset.fallbackApplied === "1")) return;
  if (img.dataset) img.dataset.fallbackApplied = "1";
  const wrapper = typeof img.closest === "function" ? img.closest(".card-media-wrapper") : null;
  if (!wrapper) {
    img.style.display = "none";
    return;
  }
  wrapper.classList.add("card-media-pattern");
  const iconClass = img.getAttribute("data-fallback-icon") || "fa-utensils";
  const itemName = img.getAttribute("data-fallback-name") || img.alt || "";
  const art = document.createElement("div");
  art.className = "ottoman-pattern-art";
  const iconEl = document.createElement("i");
  iconEl.className = "fa-solid " + iconClass;
  iconEl.setAttribute("aria-hidden", "true");
  const nameSpan = document.createElement("span");
  nameSpan.className = "pattern-item-name";
  nameSpan.textContent = itemName;
  art.append(iconEl, nameSpan);
  if (typeof img.replaceWith === "function") {
    img.replaceWith(art);
  }
}

(function initOsmanliMenu() {
  document.addEventListener("DOMContentLoaded", () => {
    setupCategoryNav();
    setupDynamicSizeChips();
    setupTrayDepositsOrder();
    setupShareMenu();
    setupFeedbackSystem();
    setupPhoneLinks();
    setupLivePublicMenuSync();
  });

  // ========================================================
  // 1.5 تفاعل قسم تواصي الكنافة بالصينية وطلب الواتساب
  // ========================================================
  function setupTrayDepositsOrder() {
    let selectedTrayLabel = "";
    let selectedDeposit = "";
    let selectedType = "ناعمة";

    function updateTrayOrderPanel() {
      const panel = document.getElementById("trayOrderPanel");
      const summary = document.getElementById("traySelectedSummary");
      const waBtn = document.getElementById("trayWhatsappBtn");
      const customWrap = document.getElementById("trayCustomTypeWrap");
      const customInput = document.getElementById("trayCustomTypeInput");
      if (!panel || !waBtn || !selectedTrayLabel) return;

      if (customWrap) {
        customWrap.hidden = selectedType !== "أخرى";
      }

      const customText = (selectedType === "أخرى" && customInput && customInput.value.trim() !== "")
        ? "أخرى (" + customInput.value.trim() + ")"
        : selectedType;

      if (summary) {
        summary.textContent = "المحدد: " + selectedTrayLabel + " | رهن الصينية: " + selectedDeposit + " ₪ (مسترد)";
      }

      const msg = [
        "السلام عليكم، أود طلب تواصي كنافة بالصينية:",
        "- الحجم: " + selectedTrayLabel,
        "- نوع الكنافة: " + customText,
        "- رهن الصينية: " + selectedDeposit + " ₪ (مسترد بالكامل عند الإرجاع)"
      ].join("\n");

      waBtn.href = "https://wa.me/970598001608?text=" + encodeURIComponent(msg);
      panel.hidden = false;
    }

    document.addEventListener("click", (e) => {
      const trayCard = e.target.closest(".tray-deposit-card");
      if (trayCard) {
        document.querySelectorAll(".tray-deposit-card").forEach(card => {
          card.classList.remove("selected");
          card.setAttribute("aria-pressed", "false");
        });
        trayCard.classList.add("selected");
        trayCard.setAttribute("aria-pressed", "true");
        selectedTrayLabel = trayCard.getAttribute("data-tray-label") || "";
        selectedDeposit = trayCard.getAttribute("data-deposit") || "0";
        updateTrayOrderPanel();
        return;
      }

      const typeChip = e.target.closest(".knafeh-type-chip");
      if (typeChip) {
        const container = typeChip.closest(".tray-type-chips");
        if (container) {
          container.querySelectorAll(".knafeh-type-chip").forEach(btn => {
            btn.classList.remove("active");
            btn.setAttribute("aria-pressed", "false");
          });
        }
        typeChip.classList.add("active");
        typeChip.setAttribute("aria-pressed", "true");
        selectedType = typeChip.getAttribute("data-knafeh-type") || "ناعمة";
        updateTrayOrderPanel();
      }
    });

    document.addEventListener("input", (e) => {
      if (e.target && e.target.id === "trayCustomTypeInput") {
        updateTrayOrderPanel();
      }
    });
  }

  // ========================================================
  // 1. إدارة الأحجام والأسعار الديناميكية (Dynamic Size Chips)
  // ========================================================
  function setupDynamicSizeChips() {
    document.addEventListener("click", (e) => {
      const chip = e.target.closest(".size-choice-chip");
      if (!chip) return;

      const wrapper = chip.closest(".size-chips-wrapper");
      if (!wrapper) return;

      wrapper.querySelectorAll(".size-choice-chip").forEach(c => {
        c.classList.remove("active");
        c.setAttribute("aria-pressed", "false");
      });

      chip.classList.add("active");
      chip.setAttribute("aria-pressed", "true");

      const targetId = chip.getAttribute("data-target");
      const newPrice = chip.getAttribute("data-price");
      if (targetId && newPrice) {
        const displayEl = document.getElementById(targetId);
        if (displayEl) {
          displayEl.style.transition = "transform 0.15s ease, opacity 0.15s ease";
          displayEl.style.transform = "scale(1.18)";
          displayEl.style.opacity = "0.7";
          setTimeout(() => {
            displayEl.textContent = newPrice;
            displayEl.style.transform = "scale(1)";
            displayEl.style.opacity = "1";
          }, 120);
        }
      }
    });
  }

  // ========================================================
  // 2. شريط التنقل السريع بين الأقسام (Sticky Category Nav & ScrollSpy)
  // ========================================================
  function setupCategoryNav() {
    document.addEventListener("click", (e) => {
      const link = e.target.closest(".category-nav-link");
      if (!link) return;

      e.preventDefault();
      const targetId = link.getAttribute("href");
      const targetSection = targetId ? document.querySelector(targetId) : null;
      if (targetSection) {
        document.querySelectorAll(".category-nav-link").forEach(l => l.classList.remove("active"));
        link.classList.add("active");

        const headerOffset = 130;
        const elementPosition = targetSection.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.scrollY - headerOffset;

        window.scrollTo({
          top: offsetPosition,
          behavior: "smooth"
        });
      }
    });

    window.addEventListener("scroll", () => {
      const sections = document.querySelectorAll(".menu-section");
      const navLinks = document.querySelectorAll(".category-nav-link");
      let current = "";
      const currentScrollY = window.scrollY;

      sections.forEach(section => {
        const sectionTop = section.offsetTop - 160;
        const sectionHeight = section.offsetHeight;
        if (currentScrollY >= sectionTop && currentScrollY < sectionTop + sectionHeight) {
          current = section.getAttribute("id");
        }
      });

      if (current) {
        navLinks.forEach(link => {
          link.classList.remove("active");
          if (link.getAttribute("href") === `#${current}`) {
            link.classList.add("active");
          }
        });
      }
    }, { passive: true });
  }

  // ========================================================
  // 3. زر مشاركة المنيو السريع (Quick Share Menu Button)
  // ========================================================
  function setupShareMenu() {
    const shareBtn = document.getElementById("btnShareMenu");
    if (!shareBtn) return;

    shareBtn.addEventListener("click", async () => {
      const shareUrl = window.location.href.split("#")[0];
      const shareData = {
        title: "عصملي - OSMANLI (ABU SEIR 1854)",
        text: "تصفح منيو حلويات عصملي الفاخرة (الكنافة والحلويات الشامية والتراثية) واختر ما يناسبك:",
        url: shareUrl
      };

      if (navigator.share) {
        try {
          await navigator.share(shareData);
          return;
        } catch (err) {
          if (err.name === "AbortError") {
            return;
          }
        }
      }

      copyShareLinkToClipboard(shareUrl);
    });
  }

  function copyShareLinkToClipboard(url) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url)
        .then(() => {
          showToast(SHARE_COPY_SUCCESS_MSG, "success");
        })
        .catch(() => {
          fallbackCopyExec(url);
        });
    } else {
      fallbackCopyExec(url);
    }
  }

  function fallbackCopyExec(url) {
    const dummy = document.createElement("input");
    dummy.value = url;
    dummy.style.position = "fixed";
    dummy.style.left = "-9999px";
    dummy.style.opacity = "0";
    document.body.appendChild(dummy);
    dummy.select();
    try {
      document.execCommand("copy");
      showToast(SHARE_COPY_SUCCESS_MSG, "success");
    } catch (e) {
      showToast("رابط المنيو: " + url, "info");
    }
    document.body.removeChild(dummy);
  }

  // ========================================================
  // 3.5 فحص وإصلاح روابط الاتصال المباشر (Phone Call Links)
  // ========================================================
  function setupPhoneLinks() {
    const phoneLinks = document.querySelectorAll('a[href^="tel:"]');
    phoneLinks.forEach(link => {
      const href = link.getAttribute("href");
      if (!href || href === "tel:" || href.includes("invalid")) {
        link.setAttribute("href", "tel:0598001608");
      }
    });
  }

  // ========================================================
  // 4. تهيئة نظام توجيه التقييمات الذكي (Review Funneling System)
  // ========================================================
  function setupFeedbackSystem() {
    const starBtns = document.querySelectorAll("#starRatingSelector .star-btn");
    const googleReviewLink = document.getElementById("btnGoogleReviewLink");

    if (googleReviewLink) {
      googleReviewLink.href = GOOGLE_MAPS_REVIEW_URL;
    }

    starBtns.forEach(btn => {
      btn.addEventListener("click", () => {
        const val = parseInt(btn.getAttribute("data-rating"), 10);
        applyRatingSelection(val);
      });
    });

    applyRatingSelection(5);
  }

  // ========================================================
  // 4.5 مزامنة المنيو الحي من خادم PHP/MySQL عند ضبط apiBaseUrl
  // ========================================================
  async function setupLivePublicMenuSync() {
    if (!getApiBaseUrl()) return;
    const mainContainer = document.querySelector(".menu-main-content > .container");
    if (!mainContainer) return;

    try {
      const res = await fetch(getApiEndpoint("menu_api.php"), {
        method: "GET",
        cache: "no-store"
      });
      const contentType = (res.headers.get("content-type") || "").toLowerCase();
      if (!res.ok || !contentType.includes("application/json")) return;

      const data = await res.json().catch(() => null);
      if (!data || data.success !== true || !Array.isArray(data.items) || data.items.length === 0) {
        return;
      }

      renderPublicMenuFromApi(data, mainContainer);
    } catch (e) {
      // في حال تعذر الوصول للخادم مؤقتاً، تبقى النسخة الثابتة ظاهرة دون انقطاع
    }
  }

  function createEl(tag, className, textContent) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (textContent !== undefined && textContent !== null) el.textContent = textContent;
    return el;
  }

  function formatApiPrice(val) {
    const num = Number(val);
    return Number.isFinite(num) ? String(Math.round(num)) : "0";
  }

  function buildAddonsCardElement(addons) {
    const card = createEl("div", "addons-card");
    card.id = "addons-section";

    const titleWrap = createEl("div", "addons-title");
    const icon = createEl("i", "fa-solid fa-ice-cream gold-icon");
    icon.style.fontSize = "1.4rem";
    const h3 = createEl("h3", null, "إضافات الكنافة والحلويات (اختيارية)");
    titleWrap.append(icon, h3);

    const content = createEl("div", "addons-content");
    const intro = createEl("p", null, "أضف لمستك الخاصة لمذاق الكنافة الأصيل مع إضافاتنا الطازجة والفاخرة:");
    const grid = createEl("div", "addons-grid");

    addons.forEach(addon => {
      const chip = createEl("div", "addon-chip");
      const nameSpan = createEl("span", "addon-name");
      nameSpan.append(createEl("i", "fa-solid fa-plus gold-icon"), " " + String(addon.name || ""));
      const priceSpan = createEl("span", "addon-price", formatApiPrice(addon.price) + " ₪");
      chip.append(nameSpan, priceSpan);
      grid.appendChild(chip);
    });

    content.append(intro, grid);
    card.append(titleWrap, content);
    return card;
  }

  function buildMenuCardElement(item, categoryName, catIcon) {
    const article = createEl("article", "menu-card");

    const rawImg = item.image_url ? String(item.image_url).trim() : "";
    const mediaWrap = createEl("div", rawImg ? "card-media-wrapper" : "card-media-wrapper card-media-pattern");
    if (rawImg) {
      const img = createEl("img", "card-img");
      img.src = rawImg;
      img.alt = String(item.name || "");
      img.loading = "lazy";
      img.decoding = "async";
      img.setAttribute("data-fallback-icon", catIcon);
      img.setAttribute("data-fallback-name", String(item.name || ""));
      img.addEventListener("error", () => {
        handleCardImageError(img);
      }, { once: true });
      mediaWrap.appendChild(img);
    } else {
      const art = createEl("div", "ottoman-pattern-art");
      const iconEl = createEl("i", "fa-solid " + catIcon);
      iconEl.setAttribute("aria-hidden", "true");
      const nameSpan = createEl("span", "pattern-item-name", String(item.name || ""));
      art.append(iconEl, nameSpan);
      mediaWrap.appendChild(art);
    }
    const badge = createEl("span", "card-badge");
    badge.append(createEl("i", "fa-solid " + catIcon), " " + categoryName);
    mediaWrap.appendChild(badge);

    const body = createEl("div", "card-body");
    const title = createEl("h3", "card-title", String(item.name || ""));
    const defaultDesc = categoryName === "المشاريب"
      ? "مشروب بارد ومنعش."
      : "محضر طازجاً على الأصول التراثية بالسمن البلدي والقطر المعطر.";
    const descText = (item.description && String(item.description).trim() !== "")
      ? String(item.description)
      : defaultDesc;
    const desc = createEl("p", "card-desc", descText);
    body.append(title, desc);

    const variants = Array.isArray(item.variants) ? item.variants : [];
    if (variants.length > 1) {
      const dynWrap = createEl("div", "dynamic-card-pricing");
      dynWrap.setAttribute("data-item-id", String(item.id));

      const topRow = createEl("div", "pricing-top-row");
      const label = createEl("span", "pricing-label");
      label.append(createEl("i", "fa-solid fa-tags"), " السعر:");

      const priceDisplay = createEl("div", "selected-price-display");
      priceDisplay.title = "السعر الحالي للحجم المحدد";
      const priceVal = createEl("span", "price-val", formatApiPrice(variants[0].price));
      priceVal.id = "price-display-" + item.id;
      const priceCurr = createEl("span", "price-curr", "₪");
      priceDisplay.append(priceVal, " ", priceCurr);
      topRow.append(label, priceDisplay);

      const chipsWrap = createEl("div", "size-chips-wrapper");
      chipsWrap.setAttribute("role", "radiogroup");
      chipsWrap.setAttribute("aria-label", "أحجام " + String(item.name || ""));

      variants.forEach((v, idx) => {
        const formatted = formatApiPrice(v.price);
        const btn = createEl("button", "size-choice-chip" + (idx === 0 ? " active" : ""));
        btn.type = "button";
        btn.setAttribute("data-price", formatted);
        btn.setAttribute("data-target", "price-display-" + item.id);
        btn.title = String(v.size_name || "") + ": " + formatted + " ₪";
        btn.setAttribute("aria-pressed", idx === 0 ? "true" : "false");
        btn.append(
          createEl("span", "chip-size-title", String(v.size_name || "")),
          createEl("span", "chip-size-cost", formatted + " ₪")
        );
        chipsWrap.appendChild(btn);
      });

      dynWrap.append(topRow, chipsWrap);
      body.appendChild(dynWrap);
    } else {
      const singleSize = variants.length === 1 ? String(variants[0].size_name || "سعر موحد") : "شخصي / طلب";
      const singlePrice = variants.length === 1 ? variants[0].price : item.price;

      const pricingCont = createEl("div", "pricing-container");
      const label = createEl("span", "pricing-label");
      label.append(createEl("i", "fa-solid fa-tag"), " السعر:");
      const grid = createEl("div", "pricing-grid");
      const pill = createEl("div", "price-pill");
      pill.append(
        createEl("span", "size", singleSize),
        createEl("span", "price", formatApiPrice(singlePrice) + " ₪")
      );
      grid.appendChild(pill);
      pricingCont.append(label, grid);
      body.appendChild(pricingCont);
    }

    article.append(mediaWrap, body);
    return article;
  }

  function buildTraysSectionElement(trays) {
    const section = createEl("section", "menu-section trays-section");
    section.id = "cat-section-trays";
    section.setAttribute("aria-label", "تواصي الكنافة بالصينية");

    const secHeader = createEl("div", "section-header");
    const titleWrap = createEl("div", "section-title-wrap");
    titleWrap.appendChild(createEl("i", "fa-solid fa-crown section-icon"));
    const textWrap = document.createElement("div");
    textWrap.append(
      createEl("h2", "section-title", "تواصي الكنافة بالصينية"),
      createEl("span", "section-subtitle", "لكافة أنواع الكنافة النابلسية والخاصة")
    );
    titleWrap.appendChild(textWrap);
    secHeader.append(titleWrap, createEl("span", "section-counter", trays.length + " أحجام"));
    section.appendChild(secHeader);

    const notice = createEl("p", "trays-notice-bar");
    const noticeIcon = createEl("i", "fa-solid fa-circle-info gold-icon");
    noticeIcon.setAttribute("aria-hidden", "true");
    notice.append(noticeIcon, " ", createEl("span", null, "تبدأ التواصي من 2 كيلو – رهن الصينية مسترد بالكامل عند إرجاعها للمحل"));
    section.appendChild(notice);

    const grid = createEl("div", "trays-grid");
    grid.id = "traysGrid";
    trays.forEach(tr => {
      const label = String(tr.tray_label || "");
      const deposit = formatApiPrice(tr.deposit_amount);
      const isWide = label.includes("صدر كبير");
      const btn = createEl("button", "tray-deposit-card" + (isWide ? " tray-card-wide" : ""));
      btn.type = "button";
      btn.setAttribute("data-tray-label", label);
      btn.setAttribute("data-deposit", deposit);
      btn.setAttribute("aria-pressed", "false");

      const top = createEl("div", "tray-card-top");
      top.append(createEl("span", "tray-card-title", label), createEl("span", "tray-refund-badge", "مسترد"));
      const bottom = createEl("div", "tray-card-bottom");
      bottom.append(createEl("span", "tray-deposit-label", "قيمة الرهن"), createEl("span", "tray-deposit-amount", deposit + " ₪"));
      btn.append(top, bottom);
      grid.appendChild(btn);
    });
    section.appendChild(grid);

    const panel = createEl("div", "tray-order-panel");
    panel.id = "trayOrderPanel";
    panel.hidden = true;
    const summary = createEl("div", "tray-selected-summary");
    summary.id = "traySelectedSummary";

    const typeSel = createEl("div", "tray-type-selector");
    typeSel.appendChild(createEl("span", "tray-type-label", "اختر نوع الكنافة:"));
    const chips = createEl("div", "tray-type-chips");
    chips.setAttribute("role", "radiogroup");
    chips.setAttribute("aria-label", "نوع الكنافة للتواصي");
    ["ناعمة", "خشنة", "بين نارين", "أخرى"].forEach((tName, idx) => {
      const chip = createEl("button", "knafeh-type-chip" + (idx === 0 ? " active" : ""), tName);
      chip.type = "button";
      chip.setAttribute("data-knafeh-type", tName);
      chip.setAttribute("aria-pressed", idx === 0 ? "true" : "false");
      chips.appendChild(chip);
    });
    const customWrap = createEl("div", "tray-custom-type-wrap");
    customWrap.id = "trayCustomTypeWrap";
    customWrap.hidden = true;
    const customInput = createEl("input", "tray-custom-type-input");
    customInput.type = "text";
    customInput.id = "trayCustomTypeInput";
    customInput.maxLength = 80;
    customInput.placeholder = "اكتب نوع الكنافة المطلوب (اختياري)...";
    customWrap.appendChild(customInput);
    typeSel.append(chips, customWrap);

    const waBtn = createEl("a", "btn-tray-whatsapp");
    waBtn.id = "trayWhatsappBtn";
    waBtn.href = "https://wa.me/970598001608";
    waBtn.target = "_blank";
    waBtn.rel = "noopener noreferrer";
    waBtn.append(createEl("i", "fa-brands fa-whatsapp"), " ", createEl("span", null, "اطلب تواصي عبر واتساب"));

    panel.append(summary, typeSel, waBtn);
    section.appendChild(panel);
    return section;
  }

  function renderPublicMenuFromApi(data, mainContainer) {
    const grouped = new Map();
    data.items.forEach(item => {
      const cat = String(item.category || "");
      if (!grouped.has(cat)) grouped.set(cat, []);
      grouped.get(cat).push(item);
    });

    const orderedCategories = [];
    if (Array.isArray(data.categories_order)) {
      data.categories_order.forEach(cat => {
        if (grouped.has(cat)) orderedCategories.push(cat);
      });
    }
    grouped.forEach((_, cat) => {
      if (!orderedCategories.includes(cat)) orderedCategories.push(cat);
    });

    const trays = Array.isArray(data.tray_deposits) ? data.tray_deposits : [];
    const iconMap = data.category_icons || {};
    const subtitleMap = data.category_subtitles || {};
    const navList = document.querySelector("#sticky-categories-nav .categories-list");
    if (navList) {
      const navFragment = document.createDocumentFragment();
      orderedCategories.forEach((cat, idx) => {
        const firstItem = grouped.get(cat)[0];
        const secId = firstItem && firstItem.section_id ? String(firstItem.section_id) : ("cat-dyn-" + idx);
        const icon = iconMap[cat] || "fa-utensils";
        const li = document.createElement("li");
        const a = createEl("a", "category-nav-link" + (idx === 0 ? " active" : ""));
        a.href = "#" + secId;
        a.append(createEl("i", "fa-solid " + icon), " " + cat);
        li.appendChild(a);
        navFragment.appendChild(li);
      });
      if (trays.length > 0) {
        const li = document.createElement("li");
        const a = createEl("a", "category-nav-link");
        a.href = "#cat-section-trays";
        a.append(createEl("i", "fa-solid fa-crown"), " تواصي الكنافة بالصينية");
        li.appendChild(a);
        navFragment.appendChild(li);
      }
      navList.replaceChildren(navFragment);
    }

    const sectionsFragment = document.createDocumentFragment();
    const addons = Array.isArray(data.addons) ? data.addons : [];
    let addonsRendered = false;

    orderedCategories.forEach((cat, idx) => {
      const items = grouped.get(cat);
      const secId = items[0] && items[0].section_id ? String(items[0].section_id) : ("cat-dyn-" + idx);
      const icon = iconMap[cat] || "fa-utensils";

      const section = createEl("section", "menu-section");
      section.id = secId;

      const secHeader = createEl("div", "section-header");
      const titleWrap = createEl("div", "section-title-wrap");
      titleWrap.appendChild(createEl("i", "fa-solid " + icon + " section-icon"));
      const textWrap = document.createElement("div");
      textWrap.append(
        createEl("h2", "section-title", cat),
        createEl("span", "section-subtitle", subtitleMap[cat] || "تشكيلة عصملي أبو سير 1854 الفاخرة")
      );
      titleWrap.appendChild(textWrap);
      secHeader.append(titleWrap, createEl("span", "section-counter", items.length + " صنفاً"));
      section.appendChild(secHeader);

      const grid = createEl("div", "menu-grid");
      items.forEach(item => {
        grid.appendChild(buildMenuCardElement(item, cat, icon));
      });
      section.appendChild(grid);

      if (cat.includes("كنافة") && addons.length > 0) {
        addonsRendered = true;
        section.appendChild(buildAddonsCardElement(addons));
      }

      sectionsFragment.appendChild(section);
    });

    if (!addonsRendered && addons.length > 0) {
      const addonsWrap = buildAddonsCardElement(addons);
      addonsWrap.style.marginTop = "2rem";
      sectionsFragment.appendChild(addonsWrap);
    }

    if (trays.length > 0) {
      sectionsFragment.appendChild(buildTraysSectionElement(trays));
    }

    mainContainer.replaceChildren(sectionsFragment);
  }
})();

function openFeedbackModal() {
  const modal = document.getElementById("feedbackModalOverlay");
  if (modal) {
    modal.style.display = "flex";
    document.body.style.overflow = "hidden";
    applyRatingSelection(5);
    resetNegativeFeedbackFields();
  }
}

function closeFeedbackModal() {
  const modal = document.getElementById("feedbackModalOverlay");
  if (modal) {
    modal.style.display = "none";
    document.body.style.overflow = "";
  }
}

function handleGoogleReviewClick() {
  const ratingInput = document.getElementById("selectedRating");
  const parsedRating = ratingInput ? parseInt(ratingInput.value, 10) : 5;
  const rating = (parsedRating >= 4 && parsedRating <= 5) ? parsedRating : 5;

  // تسجيل إحصائي اختياري عند توفر خادم PHP فقط، دون التأثير على فتح خرائط جوجل أو ادعاء الحفظ عند تعطله
  fetch(getApiEndpoint("feedback.php"), {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-Requested-With": "XMLHttpRequest"
    },
    body: JSON.stringify({
      rating: rating,
      comment: "تقييم إيجابي ممتاز (تم التوجيه لخرائط جوجل)",
      customer_name: "زبون عصملي"
    })
  })
    .then(async (res) => {
      const ct = (res.headers.get("content-type") || "").toLowerCase();
      if (!res.ok || !ct.includes("application/json")) return;
      await res.json().catch(() => null);
    })
    .catch(() => {});

  showToast("سعداء جداً بتجربتك! نشكرك على دعم عصملي عبر خرائط Google ⭐", "success");
  setTimeout(() => {
    closeFeedbackModal();
  }, 1000);
}

function showNegativeFeedbackError(inlineMsg, toastText) {
  const statusMsg = document.getElementById("negativeFeedbackStatusMsg");
  if (statusMsg) {
    statusMsg.style.display = "block";
    statusMsg.className = "feedback-status-msg error";
    statusMsg.textContent = inlineMsg;
  }
  showToast(toastText || inlineMsg, "error");
}

async function submitNegativeFeedbackForm(event) {
  event.preventDefault();
  const ratingInput = document.getElementById("selectedRating");
  const rating = ratingInput ? parseInt(ratingInput.value, 10) : 3;
  const commentEl = document.getElementById("negativeCustComment");
  const nameEl = document.getElementById("negativeCustName");
  const submitBtn = document.getElementById("btnSubmitNegativeFeedback");
  const statusMsg = document.getElementById("negativeFeedbackStatusMsg");

  const comment = commentEl ? commentEl.value.trim() : "";
  const customerName = nameEl ? nameEl.value.trim() : "";

  if (statusMsg) {
    statusMsg.style.display = "none";
    statusMsg.textContent = "";
  }

  if (!Number.isInteger(rating) || rating < 1 || rating > 5) {
    showNegativeFeedbackError("يرجى اختيار تقييم صحيح من 1 إلى 5 نجوم.", "يرجى اختيار تقييم صحيح.");
    return;
  }

  if (!comment || comment.length < 3) {
    showNegativeFeedbackError(
      "يرجى كتابة ملاحظتك بوضوح (3 أحرف على الأقل) لمساعدتنا على تحسين الخدمة فوراً.",
      "يرجى كتابة ملاحظة واضحة."
    );
    return;
  }

  if (comment.length > 1000) {
    showNegativeFeedbackError(
      "نص الملاحظة طويل جداً (الحد الأقصى 1000 حرف).",
      "الملاحظة تجاوزت الحد المسموح."
    );
    return;
  }

  if (customerName.length > 100) {
    showNegativeFeedbackError(
      "الاسم طويل جداً (الحد الأقصى 100 حرف).",
      "الاسم طويل جداً."
    );
    return;
  }

  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>جارٍ إرسال الملاحظة للإدارة...</span>';
  }

  try {
    const res = await fetch(getApiEndpoint("feedback.php"), {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest"
      },
      body: JSON.stringify({
        rating: rating,
        comment: comment,
        customer_name: customerName || "زبون عصملي"
      })
    });

    const contentType = (res.headers.get("content-type") || "").toLowerCase();
    if (!contentType.includes("application/json")) {
      const rawText = await res.text().catch(() => "");
      const isStaticPhpFallback = rawText.trim().startsWith("<?php") || res.status === 404 || res.status === 405;
      const unavailableMsg = isStaticPhpFallback
        ? "عذراً، إرسال الملاحظات مباشرة غير مدعوم على الاستضافة الثابتة حالياً ولم يتم حفظ ملاحظتك. يمكنك التواصل معنا مباشرة عبر واتساب (+970598001608) أو الاتصال على 0598001608."
        : "تعذر تأكيد استلام الملاحظة بسبب استجابة غير صالحة من الخادم. لم يتم حفظ الملاحظة.";
      showNegativeFeedbackError(unavailableMsg, "تعذر إرسال الملاحظة: الخدمة غير متاحة حالياً.");
      return;
    }

    let data = null;
    try {
      data = await res.json();
    } catch (parseErr) {
      showNegativeFeedbackError(
        "تعذر قراءة استجابة الخادم، ولم يتم تأكيد حفظ الملاحظة. يرجى المحاولة لاحقاً.",
        "استجابة غير صالحة من الخادم."
      );
      return;
    }

    if (res.ok && data && data.success === true && Number(data.feedback_id) > 0) {
      closeFeedbackModal();
      showToast("شكراً لملاحظتك، تم إرسالها وحفظها مباشرة للإدارة لمتابعتها 🤝", "success");
      resetNegativeFeedbackFields();
    } else {
      showNegativeFeedbackError(
        (data && data.error) ? data.error : "تعذر حفظ الملاحظة في الخادم. يرجى المحاولة مرة أخرى.",
        (data && data.error) ? data.error : "فشل حفظ الملاحظة."
      );
    }
  } catch (err) {
    showNegativeFeedbackError(
      "تعذر الاتصال بالخادم حالياً، ولم يتم حفظ ملاحظتك. يرجى المحاولة مجدداً أو مراسلتنا عبر واتساب (+970598001608).",
      "تعذر الاتصال بالخادم، لم يتم إرسال الملاحظة."
    );
  } finally {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<span>إرسال الملاحظة سراً للإدارة</span> <i class="fa-solid fa-paper-plane"></i>';
    }
  }
}

// توافق رجعي لأي استدعاءات خارجية
window.submitFeedbackForm = submitNegativeFeedbackForm;
window.submitNegativeFeedbackForm = submitNegativeFeedbackForm;
window.handleGoogleReviewClick = handleGoogleReviewClick;
window.openFeedbackModal = openFeedbackModal;
window.closeFeedbackModal = closeFeedbackModal;

// ========================================================
// 5. التنبيه العائم السريع (Toast Notification Utility)
// ========================================================
const showToast = (function () {
  let toastTimer = null;
  const TOAST_ICONS = {
    info: "fa-solid fa-circle-info",
    error: "fa-solid fa-circle-exclamation",
    success: "fa-solid fa-circle-check"
  };

  return function showToast(msg, type = "success") {
    const toast = document.getElementById("toastNotification");
    const toastMsg = document.getElementById("toastMsg");
    const toastIcon = document.getElementById("toastIcon");

    if (!toast || !toastMsg) {
      alert(msg);
      return;
    }

    toastMsg.textContent = msg;

    if (toastIcon) {
      toastIcon.className = TOAST_ICONS[type] || TOAST_ICONS.success;
    }

    toast.style.display = "flex";
    toast.classList.remove("fade-out");
    toast.classList.add("show");

    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.remove("show");
      toast.classList.add("fade-out");
      setTimeout(() => {
        toast.style.display = "none";
      }, 300);
    }, 3500);
  };
})();
