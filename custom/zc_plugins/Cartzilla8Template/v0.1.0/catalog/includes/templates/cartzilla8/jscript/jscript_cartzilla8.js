(() => {
  'use strict';

  const getConfig = () => {
    const meta = document.querySelector('meta[name="cz8-config"]');
    if (!meta) {
      return {};
    }
    try {
      const parsed = JSON.parse(meta.getAttribute('content') || '{}');
      return parsed && typeof parsed === 'object' ? parsed : {};
    } catch {
      return {};
    }
  };

  const config = getConfig();
  const strings = Object.assign(
    {
      addToCart: 'Add to cart',
      adding: 'Adding...',
      added: 'Added',
      viewOptions: 'Select options',
      emptyCart: 'Your shopping cart is empty.',
      emptyCartHint: 'Explore our catalog and add items to your cart.',
      freeShippingUnlocked: 'Congratulations! You have unlocked Free Shipping!',
      freeShippingAway: 'Add %s more to qualify for Free Shipping!',
      searchNoResults: 'No matching products found.',
      searchViewAll: 'View all results',
      inStock: 'In stock',
      outOfStock: 'Out of stock',
      remove: 'Remove',
      decreaseQty: 'Decrease quantity',
      increaseQty: 'Increase quantity',
    },
    config.strings || {}
  );

  // ---------------------------------------------------------------------------
  // 1. Dark Mode Switcher (2-state / 3-state + cross-tab sync)
  // ---------------------------------------------------------------------------
  const initThemeSwitcher = () => {
    const normalizeMode = (val) => (val === 'light' || val === 'dark' || val === 'auto' ? val : null);
    const defaultMode = normalizeMode(config.colorMode) || 'auto';
    const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    const getStoredMode = () => {
      try {
        return normalizeMode(window.localStorage.getItem('theme'));
      } catch {
        return null;
      }
    };

    const setStoredMode = (mode) => {
      try {
        const clean = normalizeMode(mode);
        if (clean) {
          window.localStorage.setItem('theme', clean);
        }
      } catch {
        // Storage unavailable in private mode
      }
    };

    const resolveTheme = (mode) => {
      if (mode === 'light' || mode === 'dark') {
        return mode;
      }
      if (mediaQuery && mediaQuery.matches) {
        return 'dark';
      }
      return 'light';
    };

    const applyTheme = (mode) => {
      const normalized = normalizeMode(mode) || defaultMode;
      const resolved = resolveTheme(normalized);
      document.documentElement.setAttribute('data-bs-theme', resolved);
      const colorSchemeMeta = document.querySelector('meta[name="color-scheme"]');
      if (colorSchemeMeta) {
        colorSchemeMeta.setAttribute('content', normalized === 'auto' ? 'light dark' : resolved);
      }
    };

    const updateSwitcherUI = (mode, focus = false) => {
      const normalized = normalizeMode(mode) || defaultMode;
      const switcherBtn = document.querySelector('.theme-switcher');
      const activeIcon = document.querySelector('.theme-icon-active i');
      const targetBtn = document.querySelector(`[data-bs-theme-value="${normalized}"]`);

      if (!switcherBtn || !targetBtn) {
        return;
      }

      document.querySelectorAll('[data-bs-theme-value]').forEach((btn) => {
        btn.classList.remove('active');
        btn.setAttribute('aria-pressed', 'false');
      });

      targetBtn.classList.add('active');
      targetBtn.setAttribute('aria-pressed', 'true');

      const iconEl = targetBtn.querySelector('.theme-icon i');
      if (activeIcon && iconEl) {
        activeIcon.className = iconEl.className;
      }

      switcherBtn.setAttribute('aria-label', `Toggle theme (${normalized})`);
      if (focus) {
        switcherBtn.focus();
      }
    };

    const initialMode = getStoredMode() || defaultMode;
    applyTheme(initialMode);
    updateSwitcherUI(initialMode);

    document.querySelectorAll('[data-bs-theme-value]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const mode = normalizeMode(btn.getAttribute('data-bs-theme-value')) || 'auto';
        setStoredMode(mode);
        applyTheme(mode);
        updateSwitcherUI(mode, true);
      });
    });

    if (mediaQuery && typeof mediaQuery.addEventListener === 'function') {
      mediaQuery.addEventListener('change', () => {
        const stored = getStoredMode();
        // Never clear a pinned user override ('light' or 'dark') when OS preference changes
        if (stored !== 'light' && stored !== 'dark') {
          const activeMode = stored || defaultMode;
          applyTheme(activeMode);
          updateSwitcherUI(activeMode);
        }
      });
    }

    window.addEventListener('storage', (event) => {
      if (event.key !== 'theme') {
        return;
      }
      const nextMode = normalizeMode(event.newValue) || defaultMode;
      applyTheme(nextMode);
      updateSwitcherUI(nextMode);
    });
  };

  // ---------------------------------------------------------------------------
  // 2. AJAX Helpers & Offcanvas Cart
  // ---------------------------------------------------------------------------
  const postAjax = async (method, params) => {
    const baseUrl = config.ajaxUrl || 'ajax.php';
    const url = `${baseUrl}?act=ajaxCartzilla8&method=${encodeURIComponent(method)}`;
    const body = new URLSearchParams();
    if (config.securityToken) {
      body.set('securityToken', config.securityToken);
    }
    Object.entries(params || {}).forEach(([k, v]) => {
      if (v !== undefined && v !== null) {
        body.set(k, String(v));
      }
    });

    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest',
        ...(config.securityToken ? { 'X-CSRF-Token': config.securityToken } : {}),
      },
      credentials: 'same-origin',
      body: body.toString(),
    });

    const data = await response.json();
    if (data && data.securityToken) {
      config.securityToken = data.securityToken;
    }
    return data;
  };

  const getAjax = async (method, queryParams) => {
    const baseUrl = config.ajaxUrl || 'ajax.php';
    const qs = new URLSearchParams({
      act: 'ajaxCartzilla8',
      method,
      ...queryParams,
    });
    const response = await fetch(`${baseUrl}?${qs.toString()}`, {
      method: 'GET',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
    });
    return response.json();
  };

  const buildCartItemNode = (item) => {
    const row = document.createElement('div');
    row.className = 'd-flex align-items-center';

    const imgLink = document.createElement('a');
    imgLink.className = 'flex-shrink-0';
    imgLink.setAttribute('href', item.url || '#');

    if (item.image) {
      const img = document.createElement('img');
      img.setAttribute('src', item.image);
      img.setAttribute('width', '96');
      img.setAttribute('height', '96');
      img.setAttribute('alt', item.name || '');
      img.className = 'rounded object-fit-contain bg-body-tertiary p-1';
      imgLink.appendChild(img);
    } else {
      const placeholder = document.createElement('span');
      placeholder.className = 'd-inline-flex align-items-center justify-content-center rounded bg-body-tertiary text-body-secondary';
      placeholder.style.width = '96px';
      placeholder.style.height = '96px';
      const icon = document.createElement('i');
      icon.className = 'ci-shopping-bag fs-3';
      placeholder.appendChild(icon);
      imgLink.appendChild(placeholder);
    }
    row.appendChild(imgLink);

    const body = document.createElement('div');
    body.className = 'w-100 min-w-0 ps-3';

    const title = document.createElement('h5');
    title.className = 'd-flex animate-underline mb-2';
    const titleLink = document.createElement('a');
    titleLink.className = 'd-block fs-sm fw-medium text-truncate animate-target';
    titleLink.setAttribute('href', item.url || '#');
    titleLink.textContent = item.name || '';
    title.appendChild(titleLink);
    body.appendChild(title);

    const price = document.createElement('div');
    price.className = 'h6 pb-1 mb-2';
    price.textContent = item.line_total_formatted || item.price_formatted || '';
    body.appendChild(price);

    const actions = document.createElement('div');
    actions.className = 'd-flex align-items-center justify-content-between';

    const countInput = document.createElement('div');
    countInput.className = 'cz8-count-input rounded-2';

    const decBtn = document.createElement('button');
    decBtn.type = 'button';
    decBtn.className = 'btn btn-icon btn-sm';
    decBtn.setAttribute('aria-label', strings.decreaseQty);
    decBtn.setAttribute('data-cz8-qty-dec', '1');
    decBtn.setAttribute('data-uprid', item.uprid || '');
    const minusIcon = document.createElement('i');
    minusIcon.className = 'ci-minus';
    decBtn.appendChild(minusIcon);

    const qtyInput = document.createElement('input');
    qtyInput.type = 'number';
    qtyInput.className = 'form-control form-control-sm';
    qtyInput.value = String(item.qty || 1);
    qtyInput.setAttribute('min', '1');
    qtyInput.setAttribute('readonly', 'readonly');
    qtyInput.setAttribute('data-cz8-qty-input', '1');

    const incBtn = document.createElement('button');
    incBtn.type = 'button';
    incBtn.className = 'btn btn-icon btn-sm';
    incBtn.setAttribute('aria-label', strings.increaseQty);
    incBtn.setAttribute('data-cz8-qty-inc', '1');
    incBtn.setAttribute('data-uprid', item.uprid || '');
    const plusIcon = document.createElement('i');
    plusIcon.className = 'ci-plus';
    incBtn.appendChild(plusIcon);

    countInput.append(decBtn, qtyInput, incBtn);
    actions.appendChild(countInput);

    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn-close fs-sm';
    removeBtn.setAttribute('aria-label', strings.remove);
    removeBtn.setAttribute('data-cz8-cart-remove', '1');
    removeBtn.setAttribute('data-uprid', item.uprid || '');
    actions.appendChild(removeBtn);

    body.appendChild(actions);
    row.appendChild(body);
    return row;
  };

  const renderCartState = (payload) => {
    if (!payload || !payload.cart) {
      return;
    }

    const { cart, shipping_progress: shipping } = payload;

    document.querySelectorAll('[data-cz8-cart-count]').forEach((badge) => {
      const count = Number(cart.count || 0);
      badge.textContent = String(count);
      badge.classList.toggle('d-none', count <= 0);
    });

    document.querySelectorAll('[data-cz8-cart-subtotal]').forEach((el) => {
      el.textContent = cart.subtotal_formatted || '';
    });

    if (shipping) {
      const bar = document.querySelector('[data-cz8-shipping-bar]');
      if (bar) {
        bar.style.width = `${Math.min(100, Math.max(0, Number(shipping.percent || 0)))}%`;
        bar.setAttribute('aria-valuenow', String(shipping.percent || 0));
      }
      const msg = document.querySelector('[data-cz8-shipping-text]');
      if (msg) {
        msg.textContent = shipping.qualified
          ? strings.freeShippingUnlocked
          : strings.freeShippingAway.replace('%s', shipping.remaining_formatted || '');
      }
    }

    const container = document.querySelector('[data-cz8-cart-items]');
    const footer = document.querySelector('[data-cz8-cart-footer]');
    if (!container) {
      return;
    }

    const items = Array.isArray(cart.items) ? cart.items : [];
    if (items.length === 0) {
      const emptyBox = document.createElement('div');
      emptyBox.className = 'text-center py-5';

      const iconWrap = document.createElement('div');
      iconWrap.className = 'mb-3 text-body-secondary';
      const icon = document.createElement('i');
      icon.className = 'ci-shopping-cart fs-1';
      iconWrap.appendChild(icon);

      const h6 = document.createElement('h6');
      h6.className = 'mb-2';
      h6.textContent = strings.emptyCart;

      const p = document.createElement('p');
      p.className = 'fs-sm text-body-secondary mb-0';
      p.textContent = strings.emptyCartHint;

      emptyBox.append(iconWrap, h6, p);
      container.replaceChildren(emptyBox);
      if (footer) {
        footer.classList.add('d-none');
      }
      return;
    }

    const nodes = items.map((item) => buildCartItemNode(item));
    container.replaceChildren(...nodes);
    if (footer) {
      footer.classList.remove('d-none');
    }
  };

  const openCartDrawer = () => {
    if (config.showOffcanvasCart === false) {
      return;
    }
    const drawer = document.getElementById('shoppingCart');
    if (drawer && window.bootstrap && window.bootstrap.Offcanvas) {
      window.bootstrap.Offcanvas.getOrCreateInstance(drawer).show();
    }
  };

  const initCartControllers = () => {
    document.addEventListener('click', async (event) => {
      const addBtn = event.target.closest('[data-cz8-add-to-cart]');
      if (addBtn) {
        event.preventDefault();
        const productId = addBtn.getAttribute('data-product-id');
        if (!productId) {
          return;
        }
        const qty = addBtn.getAttribute('data-qty') || '1';
        addBtn.setAttribute('disabled', 'disabled');
        try {
          const data = await postAjax('cartAdd', {
            products_id: productId,
            cart_quantity: qty,
          });
          if (data && data.requires_attributes && data.redirect_url) {
            window.location.href = data.redirect_url;
            return;
          }
          if (data && data.ok) {
            renderCartState(data);
            openCartDrawer();
          }
        } catch {
          const fallbackUrl = addBtn.getAttribute('data-fallback-url');
          if (fallbackUrl) {
            window.location.href = fallbackUrl;
          }
        } finally {
          addBtn.removeAttribute('disabled');
        }
        return;
      }

      const decBtn = event.target.closest('[data-cz8-qty-dec]');
      if (decBtn) {
        const uprid = decBtn.getAttribute('data-uprid');
        if (uprid) {
          const wrapper = decBtn.closest('.cz8-count-input');
          const input = wrapper ? wrapper.querySelector('[data-cz8-qty-input]') : null;
          const nextQty = Math.max(0, (input ? parseInt(input.value, 10) : 1) - 1);
          const data = await postAjax('cartUpdate', { uprid, qty: nextQty });
          if (data && data.ok) {
            renderCartState(data);
          }
        }
        return;
      }

      const incBtn = event.target.closest('[data-cz8-qty-inc]');
      if (incBtn) {
        const uprid = incBtn.getAttribute('data-uprid');
        if (uprid) {
          const wrapper = incBtn.closest('.cz8-count-input');
          const input = wrapper ? wrapper.querySelector('[data-cz8-qty-input]') : null;
          const nextQty = Math.max(1, (input ? parseInt(input.value, 10) : 1) + 1);
          const data = await postAjax('cartUpdate', { uprid, qty: nextQty });
          if (data && data.ok) {
            renderCartState(data);
          }
        }
        return;
      }

      const removeBtn = event.target.closest('[data-cz8-cart-remove]');
      if (removeBtn) {
        const uprid = removeBtn.getAttribute('data-uprid');
        if (uprid) {
          const data = await postAjax('cartRemove', { uprid });
          if (data && data.ok) {
            renderCartState(data);
          }
        }
      }
    });
  };

  // ---------------------------------------------------------------------------
  // 3. Live Search Dropdown
  // ---------------------------------------------------------------------------
  const initLiveSearch = () => {
    const inputs = document.querySelectorAll('[data-cz8-live-search]');
    inputs.forEach((input) => {
      const wrapper = input.closest('.cz8-search-wrapper');
      const dropdown = wrapper ? wrapper.querySelector('[data-cz8-search-results]') : null;
      if (!dropdown) {
        return;
      }

      let timer = null;
      const renderResults = (items, query) => {
        if (!items || items.length === 0) {
          const empty = document.createElement('div');
          empty.className = 'p-3 fs-sm text-body-secondary text-center';
          empty.textContent = strings.searchNoResults;
          dropdown.replaceChildren(empty);
          dropdown.removeAttribute('hidden');
          return;
        }

        const nodes = items.map((item) => {
          const a = document.createElement('a');
          a.className = 'cz8-search-item';
          a.setAttribute('href', item.url || '#');

          if (item.image) {
            const img = document.createElement('img');
            img.setAttribute('src', item.image);
            img.setAttribute('width', '44');
            img.setAttribute('height', '44');
            img.setAttribute('alt', item.name || '');
            img.className = 'rounded object-fit-contain flex-shrink-0';
            a.appendChild(img);
          }

          const info = document.createElement('div');
          info.className = 'min-w-0 flex-grow-1';

          const title = document.createElement('div');
          title.className = 'fs-sm fw-medium text-truncate';
          title.textContent = item.name || '';

          const price = document.createElement('div');
          price.className = 'fs-xs text-body-secondary';
          price.textContent = item.price_text || '';

          info.append(title, price);
          a.appendChild(info);
          return a;
        });

        const form = input.closest('form');
        if (form && query) {
          const action = form.getAttribute('action') || 'index.php?main_page=search_result';
          const sep = action.includes('?') ? '&' : '?';
          const allLink = document.createElement('a');
          allLink.className = 'd-block text-center py-2 fs-xs fw-semibold text-primary text-decoration-none border-top';
          allLink.setAttribute('href', `${action}${sep}keyword=${encodeURIComponent(query)}`);
          allLink.textContent = strings.searchViewAll;
          nodes.push(allLink);
        }

        dropdown.replaceChildren(...nodes);
        dropdown.removeAttribute('hidden');
      };

      input.addEventListener('input', () => {
        window.clearTimeout(timer);
        const query = input.value.trim();
        if (query.length < 2) {
          dropdown.setAttribute('hidden', 'hidden');
          return;
        }
        timer = window.setTimeout(async () => {
          try {
            const data = await getAjax('liveSearch', { q: query });
            if (data && data.ok) {
              renderResults(data.results || [], query);
            }
          } catch {
            dropdown.setAttribute('hidden', 'hidden');
          }
        }, 250);
      });

      document.addEventListener('click', (event) => {
        if (!wrapper.contains(event.target)) {
          dropdown.setAttribute('hidden', 'hidden');
        }
      });
    });
  };

  // ---------------------------------------------------------------------------
  // 4. Quick View Modal
  // ---------------------------------------------------------------------------
  const initQuickView = () => {
    const modalEl = document.getElementById('cz8QuickViewModal');
    if (!modalEl) {
      return;
    }

    const imgEl = modalEl.querySelector('[data-cz8-qv-image]');
    const titleEl = modalEl.querySelector('[data-cz8-qv-title]');
    const modelEl = modalEl.querySelector('[data-cz8-qv-model]');
    const priceEl = modalEl.querySelector('[data-cz8-qv-price]');
    const stockEl = modalEl.querySelector('[data-cz8-qv-stock]');
    const descEl = modalEl.querySelector('[data-cz8-qv-description]');
    const linkEl = modalEl.querySelector('[data-cz8-qv-link]');
    const addBtn = modalEl.querySelector('[data-cz8-qv-add-btn]');

    document.addEventListener('click', async (event) => {
      const trigger = event.target.closest('[data-cz8-quick-view]');
      if (!trigger) {
        return;
      }
      event.preventDefault();
      const pid = trigger.getAttribute('data-product-id');
      if (!pid) {
        return;
      }

      if (titleEl) titleEl.textContent = '...';
      if (priceEl) priceEl.textContent = '';
      if (descEl) descEl.textContent = '';

      if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }

      try {
        const data = await getAjax('quickView', { products_id: pid });
        if (!data || !data.ok || !data.product) {
          return;
        }
        const p = data.product;
        if (imgEl) {
          if (p.image) {
            imgEl.setAttribute('src', p.image);
            imgEl.setAttribute('alt', p.name || '');
            imgEl.classList.remove('d-none');
          } else {
            imgEl.classList.add('d-none');
          }
        }
        if (titleEl) titleEl.textContent = p.name || '';
        if (modelEl) modelEl.textContent = p.model ? `#${p.model}` : '';
        if (priceEl) priceEl.textContent = p.price_text || '';
        if (stockEl) {
          stockEl.textContent = p.in_stock ? strings.inStock : strings.outOfStock;
          stockEl.className = p.in_stock
            ? 'badge text-bg-success bg-opacity-10 text-success mb-3'
            : 'badge text-bg-danger bg-opacity-10 text-danger mb-3';
        }
        if (descEl) descEl.textContent = p.description_excerpt || '';
        if (linkEl) linkEl.setAttribute('href', p.url || '#');

        if (addBtn) {
          if (p.has_attributes) {
            addBtn.removeAttribute('data-cz8-add-to-cart');
            addBtn.setAttribute('href', p.url || '#');
            addBtn.textContent = strings.viewOptions;
          } else {
            addBtn.setAttribute('data-cz8-add-to-cart', '1');
            addBtn.setAttribute('data-product-id', String(p.id));
            addBtn.setAttribute('data-fallback-url', p.url || '#');
            addBtn.setAttribute('href', '#');
            addBtn.textContent = strings.addToCart;
          }
        }
      } catch {
        // Keep modal safe on network failure
      }
    });
  };

  // ---------------------------------------------------------------------------
  // 5. Optional Vendor Library Hydration (Drift, GLightbox, Swiper, Choices)
  // ---------------------------------------------------------------------------
  const initVendors = () => {
    if (typeof window.GLightbox === 'function' && document.querySelector('[data-glightbox]')) {
      window.GLightbox({ selector: '[data-glightbox]' });
    }

    if (typeof window.Drift === 'function') {
      document.querySelectorAll('[data-zoom]:not([data-zoom-options])').forEach((img) => {
        if (img.dataset.cz8DriftBound) {
          return;
        }
        img.dataset.cz8DriftBound = '1';
        const pane = document.querySelector(img.getAttribute('data-zoom-pane') || '.drift-zoom-pane');
        new window.Drift(img, {
          paneContainer: pane || img.parentElement,
          inlinePane: pane ? false : 900,
          hoverBoundingBox: true,
        });
      });
    }

    if (typeof window.Choices === 'function') {
      document.querySelectorAll('[data-cz8-choices]').forEach((selectEl) => {
        if (selectEl.dataset.cz8ChoicesBound) {
          return;
        }
        selectEl.dataset.cz8ChoicesBound = '1';
        new window.Choices(selectEl, {
          searchEnabled: selectEl.hasAttribute('data-choices-search'),
          itemSelectText: '',
          shouldSort: false,
        });
      });
    }
  };

  // ---------------------------------------------------------------------------
  // 6. Product Detail Quantity Stepper & Popup Window Helpers
  // ---------------------------------------------------------------------------
  const initProductDetailAndPopups = () => {
    document.addEventListener('click', (event) => {
      const closeBtn = event.target.closest('[data-cz8-close-window]');
      if (closeBtn) {
        event.preventDefault();
        window.close();
        return;
      }

      const popupLink = event.target.closest('[data-cz8-popup-window]');
      if (popupLink) {
        const href = popupLink.getAttribute('href');
        if (href && !href.trim().toLowerCase().startsWith('javascript:')) {
          event.preventDefault();
          window.open(href, 'cz8Popup', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=680,height=560');
        }
        return;
      }

      const pdpDec = event.target.closest('[data-cz8-pdp-qty-dec], [data-cz8-cart-qty-dec]');
      const pdpInc = event.target.closest('[data-cz8-pdp-qty-inc], [data-cz8-cart-qty-inc]');
      if (pdpDec || pdpInc) {
        const box = (pdpDec || pdpInc).closest('.cz8-count-input');
        const input = box ? box.querySelector('[data-cz8-pdp-qty], input[name="cart_quantity[]"], input[type="number"], input[type="text"]') : null;
        if (!input) {
          return;
        }
        const isCartPage = Boolean((pdpDec || pdpInc).closest('[data-cz8-cart-qty-dec], [data-cz8-cart-qty-inc]'));
        const defaultMin = isCartPage ? 0 : 1;
        const minAttr = input.getAttribute('min');
        const min = minAttr !== null ? (parseInt(minAttr, 10) || defaultMin) : defaultMin;
        const maxAttr = parseInt(input.getAttribute('max') || '0', 10);
        const max = maxAttr > 0 ? maxAttr : Infinity;
        const current = parseInt(input.value || String(min), 10);
        const safeCurrent = Number.isNaN(current) ? min : current;
        const next = pdpInc ? Math.min(max, safeCurrent + 1) : Math.max(min, safeCurrent - 1);
        input.value = String(next);
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    initThemeSwitcher();
    initCartControllers();
    initLiveSearch();
    initQuickView();
    initVendors();
    initProductDetailAndPopups();
  });
})();
