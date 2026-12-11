/* BorneoKraf storefront interactions.
   Connect PRODUCT_API_URL to the team's JSON endpoint when the backend is ready.
   Expected response: an array of products, or { products: [...] }.
*/
(() => {
  'use strict';

  const PRODUCT_API_URL = './api/products.php';
  // New endpoints and bounds for cart sync, checkout flow, and stock/price limits
  const CART_API_URL = './api/cart.php';
  const CHECKOUT_PAGE_URL = './checkout.php';
  const LOGIN_PAGE_URL = './login.php';
  const CRAFT_SHEET_IMAGE = './assets/images/BorneoKraf-craft-sheet.png';
  const SARAWAK_CRAFTS_IMAGE = CRAFT_SHEET_IMAGE;
  const MAX_PRICE_CENTS = 9999999; // RM99,999.99 upper bound
  const MAX_STOCK_UNITS = 9999;    // Whole-number stock upper bound

  // Demo catalog keeps search and filters usable while the team API is being built.
  const demoProducts = [
    { id: 'bk-101', name: 'Pua Kumbu Table Runner', category: 'Textiles', maker: 'Rumah Gare Weavers', price: 189.90, stock: 8, availability: 'available', badge: 'Artisan pick', description: 'A handwoven Iban textile runner, rich with traditional ikat motifs. Each piece carries the rhythm and patience of the loom.', image: CRAFT_SHEET_IMAGE, tile: 0, tags: ['woven', 'ikat', 'iban', 'runner', 'fabric'] },
    { id: 'bk-102', name: 'Borneo Rattan Basket', category: 'Weaving', maker: 'Kapit Craft Collective', price: 128.00, stock: 12, availability: 'available', badge: 'Bestseller', description: 'A sturdy, beautifully patterned basket woven from natural fibres by skilled Sarawak makers. Made to be used every day.', image: CRAFT_SHEET_IMAGE, tile: 1, tags: ['basket', 'rattan', 'woven', 'storage'] },
    { id: 'bk-103', name: 'Beaded Heritage Necklace', category: 'Beadwork', maker: 'Lina Anak Jabu', price: 96.00, stock: 6, availability: 'available', badge: 'Small batch', description: 'Bright glass beads are patiently arranged into a striking statement piece inspired by Sarawak ceremonial beadwork.', image: CRAFT_SHEET_IMAGE, tile: 2, tags: ['beads', 'necklace', 'accessory', 'jewellery'] },
    { id: 'bk-104', name: 'Ukir Hornbill Keepsake', category: 'Woodcraft', maker: 'Batu Lintang Wood Studio', price: 215.00, stock: 4, availability: 'available', badge: 'Hand-carved', description: 'A small hornbill keepsake carved and finished by hand, celebrating a much-loved symbol of Sarawak.', image: CRAFT_SHEET_IMAGE, tile: 3, tags: ['carving', 'wood', 'hornbill', 'sculpture'] },
    { id: 'bk-105', name: 'Tajau Clay Vessel', category: 'Pottery', maker: 'Siti Pottery House', price: 245.00, stock: 3, availability: 'available', badge: 'One of a kind', description: 'A decorative earthenware vessel inspired by the traditional tajau jars of Borneo, shaped and finished by hand.', image: CRAFT_SHEET_IMAGE, tile: 4, tags: ['clay', 'ceramic', 'vessel', 'jar'] },
    { id: 'bk-106', name: 'Woven Market Tote', category: 'Weaving', maker: 'Sungai Asap Makers', price: 79.00, stock: 15, availability: 'available', badge: '', description: 'A light, durable woven tote for market mornings and everyday errands. Every one is made with care in Sarawak.', image: CRAFT_SHEET_IMAGE, tile: 1, tags: ['bag', 'basket', 'tote', 'woven'] },
    { id: 'bk-107', name: 'Iban Motif Cushion Cover', category: 'Textiles', maker: 'Rumah Gare Weavers', price: 155.00, stock: 9, availability: 'available', badge: '', description: 'A soft cotton cushion cover finished with a bold woven panel inspired by Iban textile patterns.', image: CRAFT_SHEET_IMAGE, tile: 0, tags: ['cushion', 'textile', 'fabric', 'home'] },
    { id: 'bk-108', name: 'Little Beadwork Pouch', category: 'Beadwork', maker: 'Lina Anak Jabu', price: 68.00, stock: 0, availability: 'unavailable', badge: 'Sold out', description: 'A compact keepsake pouch with colourful bead details, made in small batches by a local artisan.', image: CRAFT_SHEET_IMAGE, tile: 2, tags: ['beads', 'pouch', 'bag', 'accessory'] },
    { id: 'bk-109', name: 'Belian Wood Coaster Set', category: 'Woodcraft', maker: 'Batu Lintang Wood Studio', price: 54.00, stock: 21, availability: 'available', badge: '', description: 'A set of four smooth-finished wooden coasters, carved from sustainably sourced local timber.', image: CRAFT_SHEET_IMAGE, tile: 3, tags: ['wood', 'coaster', 'home', 'carved'] },
    { id: 'bk-110', name: 'Hand-thrown Spice Bowl', category: 'Pottery', maker: 'Siti Pottery House', price: 72.00, stock: 11, availability: 'available', badge: '', description: 'A small stoneware bowl with a natural glaze, made for spices, snacks or little things worth keeping close.', image: CRAFT_SHEET_IMAGE, tile: 4, tags: ['pottery', 'ceramic', 'bowl', 'clay'] },
    { id: 'bk-111', name: 'Sarawak Keepsake Postcard Set', category: 'Souvenirs', maker: 'BorneoKraf Studio', price: 24.00, stock: 30, availability: 'available', badge: 'Gift-ready', description: 'A set of illustrated keepsake cards celebrating the craft, colour and landscapes of Sarawak.', image: CRAFT_SHEET_IMAGE, tile: 5, tags: ['gift', 'souvenir', 'postcard', 'illustrated'] },
    { id: 'bk-112', name: 'Mini Woven Gift Tray', category: 'Souvenirs', maker: 'Kapit Craft Collective', price: 45.00, stock: 2, availability: 'available', badge: 'Last few', description: 'A little handwoven tray for keepsakes, keys or a thoughtful gift. Made in a small artisan batch.', image: CRAFT_SHEET_IMAGE, tile: 5, tags: ['woven', 'tray', 'gift', 'souvenir'] }
  ];

  const byId = (id) => document.getElementById(id);
  // Null-safe DOM helpers so missing elements in a view don't throw
  const setText = (id, text) => {
    const el = byId(id);
    if (el) el.textContent = text;
  };
  const setHidden = (id, hidden) => {
    const el = byId(id);
    if (el) el.hidden = Boolean(hidden);
  };

  const productGrid = byId('product-grid');
  const featuredGrid = byId('featured-grid');
  const searchInput = byId('search-input');
  const themeToggle = byId('theme-toggle');
  const themeIcon = byId('theme-icon');
  const minInput = byId('price-min');
  const maxInput = byId('price-max');
  const rangeInput = byId('price-range');
  const toast = byId('toast');
  const pageSize = 6;
  let activeRoute = { page: 'home', category: '', productId: '' };
  let toastTimer;

  // Integer-cent helpers prevent floating-point rounding bugs in currency math
  function toCents(amount) {
    const parsed = Number(amount);
    if (!Number.isFinite(parsed) || parsed <= 0) return 0;
    const cents = Math.round(parsed * 100);
    return Math.min(cents, MAX_PRICE_CENTS);
  }
  function formatCents(cents) {
    const safeCents = Math.max(0, Math.min(MAX_PRICE_CENTS, Math.round(Number(cents) || 0)));
    const ringgit = Math.floor(safeCents / 100);
    const sen = String(safeCents % 100).padStart(2, '0');
    return `RM${ringgit.toLocaleString('en-MY')}.${sen}`;
  }
  function money(value) {
    return formatCents(toCents(value));
  }
  // Enforces both availability status and positive stock count
  function isProductAvailable(product) {
    return Boolean(product) && product.availability !== 'unavailable' && product.stock > 0;
  }

  // Sanitizes and merges duplicate cart entries into positive integer quantities
  function sanitizeCartItems(rawItems) {
    if (!Array.isArray(rawItems)) return [];
    const merged = new Map();
    rawItems.forEach((entry) => {
      if (!entry || typeof entry !== 'object') return;
      const id = String(entry.id ?? entry.product_id ?? '').trim();
      const rawQty = Number(entry.quantity ?? entry.qty ?? 0);
      if (!id || !Number.isInteger(rawQty) || rawQty < 1) return;
      merged.set(id, (merged.get(id) || 0) + rawQty);
    });
    return [...merged.entries()].map(([id, quantity]) => ({ id, quantity }));
  }
  function readCart() {
    try { return sanitizeCartItems(JSON.parse(localStorage.getItem('BorneoKraf-cart') || '[]')); }
    catch { return []; }
  }
  function saveCart() {
    try { localStorage.setItem('BorneoKraf-cart', JSON.stringify(state.cart)); } catch { /* Storage can be disabled; session cart remains active. */ }
  }
  function cloneCart(cart) {
    return cart.map((item) => ({ id: String(item.id), quantity: Number(item.quantity) }));
  }

  const state = {
    products: [],
    visibleProducts: [],
    categories: new Set(),
    search: '',
    minPrice: null,
    maxPrice: null,
    sort: 'featured',
    page: 1,
    cart: readCart(),
    favorites: new Set(),
    loading: false,
    // Tracks catalog source and cart API sync availability
    catalogSource: 'demo',
    catalogNotice: '',
    cartSyncing: false,
    cartApiUnavailable: false
  };

  function applyTheme(theme, persist = false) {
    const selectedTheme = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.dataset.theme = selectedTheme;
    const darkMode = selectedTheme === 'dark';
    if (themeIcon) themeIcon.textContent = darkMode ? '☀️' : '🌙';
    if (themeToggle) {
      themeToggle.setAttribute('aria-label', darkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode');
      themeToggle.title = darkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode';
      themeToggle.setAttribute('aria-pressed', String(darkMode));
    }
    const themeColor = document.querySelector('meta[name="theme-color"]');
    if (themeColor) themeColor.content = darkMode ? '#17231b' : '#f6f3eb';
    if (persist) {
      try { localStorage.setItem('BorneoKraf-theme', selectedTheme); } catch { /* Theme still applies for this session. */ }
    }
  }

  let savedTheme = 'light';
  try { savedTheme = localStorage.getItem('BorneoKraf-theme') === 'dark' ? 'dark' : 'light'; } catch { /* Defaults to light mode. */ }
  applyTheme(savedTheme);

  // Some third-party hosts block direct image embedding. Keep a known-working
  // craft photo in place so a failed source never leaves a blank product tile.
  document.addEventListener('error', (event) => {
    const image = event.target;
    if (image instanceof HTMLImageElement && !image.dataset.imageFallback) {
      image.dataset.imageFallback = 'true';
      const fallback = document.createElement('div');
      const tile = Math.min(5, Math.max(0, Number(image.dataset.tile) || 0));
      fallback.className = `${image.className} contact-sheet tile-${tile}`;
      fallback.setAttribute('role', 'img');
      fallback.setAttribute('aria-label', image.alt || 'Sarawak handmade craft');
      image.replaceWith(fallback);
    }
  }, true);

  // Syncs cart updates with ./api/cart.php and rolls back local state on error
  async function syncCart(action, payload = {}, previousCart = null) {
    if (state.cartApiUnavailable) return true;
    state.cartSyncing = true;
    try {
      const response = await fetch(CART_API_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json'
        },
        body: JSON.stringify({
          action,
          items: state.cart,
          ...payload
        })
      });

      if (response.status === 404 || response.status === 405) {
        state.cartApiUnavailable = true;
        return true;
      }

      const data = await response.json().catch(() => ({}));
      if (!response.ok || data.ok === false) {
        throw new Error(data.message || `Cart request failed (${response.status})`);
      }

      const serverItems = Array.isArray(data.items)
        ? data.items
        : Array.isArray(data.cart)
          ? data.cart
          : Array.isArray(data.cart_items)
            ? data.cart_items
            : null;

      if (serverItems) {
        state.cart = sanitizeCartItems(serverItems);
        saveCart();
        renderCart();
      }
      return true;
    } catch (error) {
      if (Array.isArray(previousCart)) {
        state.cart = sanitizeCartItems(previousCart);
        saveCart();
        renderCart();
      }
      showToast(error.message || 'Could not sync bag changes with the server.');
      return false;
    } finally {
      state.cartSyncing = false;
    }
  }

  function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
  }
  function safeImage(url) {
    const value = String(url || '').trim();
    return value === CRAFT_SHEET_IMAGE || /^(https:\/\/|\.\.\/|\.\/|\/)/i.test(value) ? value : SARAWAK_CRAFTS_IMAGE;
  }
  function productPhoto(product, className, altText) {
    const tile = Math.min(5, Math.max(0, Number(product.tile) || 0));
    if (product.image === CRAFT_SHEET_IMAGE) {
      return `<div class="${className} contact-sheet tile-${tile}" role="img" aria-label="${escapeHTML(altText)}" data-tile="${tile}"></div>`;
    }
    return `<img class="${className}" src="${escapeHTML(safeImage(product.image))}" alt="${escapeHTML(altText)}" data-tile="${tile}" loading="lazy">`;
  }
  // Normalizes product records and clamps stock (0-9999) and price cents
  function normalizeProduct(product, index) {
    const priceCents = toCents(product.price);
    const rawStock = Number(product.stock ?? product.quantity ?? 0);
    const stock = Number.isFinite(rawStock) ? Math.max(0, Math.min(MAX_STOCK_UNITS, Math.floor(rawStock))) : 0;
    const rawAvailability = String(product.availability ?? '').toLowerCase();
    const availability = rawAvailability === 'unavailable' || stock <= 0 ? 'unavailable' : 'available';
    return {
      id: String(product.id ?? product.product_id ?? `product-${index + 1}`),
      name: String(product.name ?? product.product_name ?? 'Handmade Sarawak craft'),
      category: String(product.category ?? product.category_name ?? 'Souvenirs'),
      maker: String(product.maker ?? product.artisan ?? 'Sarawak artisan'),
      price: priceCents / 100,
      priceCents,
      stock,
      availability,
      badge: String(product.badge ?? ''),
      description: String(product.description ?? 'A thoughtful piece, made by hand in Sarawak.'),
      image: safeImage(product.image ?? product.image_url ?? product.image_path ?? ''),
      tile: Math.min(5, Math.max(0, Number(product.tile ?? index % 6) || 0)),
      tags: Array.isArray(product.tags) ? product.tags.map(String) : []
    };
  }

  async function loadProducts() {
    state.loading = true;
    state.catalogNotice = '';
    if (productGrid) productGrid.setAttribute('aria-busy', 'true');
    setText('results-count', 'Finding handmade pieces...');
    try {
      const response = await fetch(PRODUCT_API_URL, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error(`Product endpoint returned ${response.status}`);
      const payload = await response.json();
      const rows = Array.isArray(payload) ? payload : payload.products;
      if (!Array.isArray(rows)) throw new Error('The product endpoint did not return a products array');
      state.products = rows.map(normalizeProduct);
      state.catalogSource = 'api';
    } catch (error) {
      console.info('BorneoKraf is using its fallback catalog until the product endpoint is available.', error.message);
      state.products = demoProducts.map(normalizeProduct);
      state.catalogSource = 'demo';
      state.catalogNotice = 'Showing sample catalog';
    }
    state.loading = false;
    updateFilterCounts();
    renderProducts();
    renderCart();
    renderView(activeRoute.page, activeRoute.category, activeRoute.productId);
  }

  function updateFilterCounts() {
    document.querySelectorAll('[data-category-count]').forEach((count) => {
      const category = count.dataset.categoryCount;
      count.textContent = `(${state.products.filter((product) => product.category.toLowerCase() === category.toLowerCase()).length})`;
    });
  }
  function matchesFilters(product) {
    if (activeRoute.page === 'category' && product.category.toLowerCase() !== activeRoute.category.toLowerCase()) return false;
    const query = state.search.trim().toLowerCase();
    const haystack = [product.name, product.category, product.maker, product.description, ...product.tags].join(' ').toLowerCase();
    if (query && !haystack.includes(query)) return false;
    if (state.categories.size && ![...state.categories].some((category) => category.toLowerCase() === product.category.toLowerCase())) return false;
    if (state.minPrice !== null && product.price < state.minPrice) return false;
    if (state.maxPrice !== null && product.price > state.maxPrice) return false;
    return true;
  }
  function getVisibleProducts() {
    const result = state.products.filter(matchesFilters);
    if (state.sort === 'name-asc') result.sort((a, b) => a.name.localeCompare(b.name));
    if (state.sort === 'price-asc') result.sort((a, b) => a.priceCents - b.priceCents);
    if (state.sort === 'price-desc') result.sort((a, b) => b.priceCents - a.priceCents);
    return result;
  }
  function renderProducts() {
    const products = getVisibleProducts();
    state.visibleProducts = products;
    const countLabel = `${products.length} ${products.length === 1 ? 'handmade find' : 'handmade finds'}`;
    setText('results-count', state.catalogNotice ? `${countLabel} · ${state.catalogNotice}` : countLabel);
    if (productGrid) {
      productGrid.setAttribute('aria-busy', 'false');
      productGrid.hidden = products.length === 0;
    }
    setHidden('empty-state', products.length !== 0);
    setHidden('catalog-footnote', products.length === 0);
    const pageCount = Math.max(1, Math.ceil(products.length / pageSize));
    state.page = Math.min(state.page, pageCount);
    const pageProducts = products.slice((state.page - 1) * pageSize, state.page * pageSize);
    if (productGrid) productGrid.innerHTML = pageProducts.map(renderProductCard).join('');
    renderPagination(pageCount);
    if (featuredGrid) featuredGrid.innerHTML = state.products.slice(0, 3).map(renderProductCard).join('');
    renderActiveFilters();
  }

  function renderProductCard(product) {
    const soldOut = !isProductAvailable(product);
    const badge = product.badge || (soldOut ? 'Sold out' : '');
    const isFavorite = state.favorites.has(product.id);
    return `<article class="product-card" data-product-id="${escapeHTML(product.id)}">
      <div class="product-image-wrap" data-open-product="${escapeHTML(product.id)}" tabindex="0" role="button" aria-label="View ${escapeHTML(product.name)} details">
        ${productPhoto(product, 'product-image', `${product.name} — ${product.category} craft from Sarawak`)}
        ${badge ? `<span class="product-badge">${escapeHTML(badge)}</span>` : ''}
        <button class="favorite-button${isFavorite ? ' is-favorite' : ''}" type="button" data-favorite="${escapeHTML(product.id)}" aria-label="${isFavorite ? 'Remove from' : 'Add to'} favourites" aria-pressed="${isFavorite}">${isFavorite ? '♥' : '♡'}</button>
        <button class="quick-add" type="button" data-add="${escapeHTML(product.id)}" ${soldOut ? 'disabled' : ''}>${soldOut ? 'Currently unavailable' : 'Add to bag  +'}</button>
      </div>
      <div class="product-info"><div class="product-meta"><span class="product-category">${escapeHTML(product.category)}</span><span class="product-maker">${escapeHTML(product.maker)}</span></div>
        <h3 class="product-name" data-open-product="${escapeHTML(product.id)}" tabindex="0">${escapeHTML(product.name)}</h3>
        <div class="product-bottom"><span class="product-price">${formatCents(product.priceCents)}</span><span class="product-stock${soldOut ? ' sold-out' : ''}">${soldOut ? 'Sold out' : `${product.stock} in stock`}</span></div>
      </div>
    </article>`;
  }
  function renderPagination(pageCount) {
    const pagination = byId('pagination');
    if (!pagination) return;
    pagination.hidden = pageCount < 2;
    pagination.innerHTML = pageCount < 2 ? '' : `<button type="button" data-page="${state.page - 1}" ${state.page === 1 ? 'disabled' : ''} aria-label="Previous page">←</button>${Array.from({ length: pageCount }, (_, index) => `<button type="button" data-page="${index + 1}" class="${state.page === index + 1 ? 'is-current' : ''}" aria-current="${state.page === index + 1 ? 'page' : 'false'}">${index + 1}</button>`).join('')}<button type="button" data-page="${state.page + 1}" ${state.page === pageCount ? 'disabled' : ''} aria-label="Next page">→</button>`;
  }
  function renderActiveFilters() {
    const activeFiltersEl = byId('active-filters');
    if (!activeFiltersEl) return;
    const chips = [];
    if (state.search) chips.push({ label: `Search: ${state.search}`, action: 'search' });
    state.categories.forEach((category) => chips.push({ label: category, action: `category:${category}` }));
    if (state.minPrice !== null || state.maxPrice !== null) chips.push({ label: `RM${state.minPrice ?? 0}–${state.maxPrice ?? 'any'}`, action: 'price' });
    activeFiltersEl.innerHTML = chips.map((chip) => `<button class="filter-chip" type="button" data-remove-filter="${escapeHTML(chip.action)}">${escapeHTML(chip.label)} <span aria-hidden="true">×</span></button>`).join('');
  }
  function syncPriceInputs() {
    if (minInput) minInput.value = state.minPrice ?? '';
    if (maxInput) maxInput.value = state.maxPrice ?? '';
    if (rangeInput) {
      const limit = Number(rangeInput.max) || 500;
      rangeInput.value = String(Math.min(state.maxPrice ?? limit, limit));
      setText('range-max-label', `RM${rangeInput.value}${Number(rangeInput.value) >= limit ? '+' : ''}`);
    }
  }
  function clearFilters() {
    state.search = '';
    state.categories.clear();
    state.minPrice = null;
    state.maxPrice = null;
    state.page = 1;
    if (searchInput) searchInput.value = '';
    document.querySelectorAll('#category-options input').forEach((input) => { input.checked = false; });
    syncPriceInputs();
    renderProducts();
  }
  function findProduct(id) { return state.products.find((product) => product.id === String(id)); }
  function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('visible'), 2500);
  }

  // Adds item up to available stock and triggers backend cart sync
  async function addToCart(id) {
    const product = findProduct(id);
    if (!isProductAvailable(product)) {
      showToast('This piece is currently unavailable.');
      return;
    }
    const previousCart = cloneCart(state.cart);
    const existing = state.cart.find((item) => item.id === product.id);
    if (existing) {
      if (existing.quantity >= product.stock) {
        showToast('That is all the available stock for now.');
        return;
      }
      existing.quantity += 1;
    } else {
      state.cart.push({ id: product.id, quantity: 1 });
    }
    saveCart();
    renderCart();
    showToast(`${product.name} added to your bag`);
    await syncCart('add', { productId: product.id, quantity: 1 }, previousCart);
  }

  // Updates cart quantity while enforcing stock limits and removing zero-quantity items
  async function changeQuantity(id, change) {
    const delta = Number(change);
    if (!Number.isInteger(delta) || delta === 0) return;
    const item = state.cart.find((entry) => entry.id === String(id));
    const product = findProduct(id);
    if (!item || !product) return;
    const previousCart = cloneCart(state.cart);
    const next = item.quantity + delta;
    if (next < 1) {
      state.cart = state.cart.filter((entry) => entry.id !== String(id));
    } else if (!isProductAvailable(product)) {
      state.cart = state.cart.filter((entry) => entry.id !== String(id));
      showToast(`${product.name} is no longer available and was removed.`);
    } else if (next <= product.stock) {
      item.quantity = next;
    } else {
      showToast('That is all the available stock for now.');
      return;
    }
    saveCart();
    renderCart();
    await syncCart('update', { productId: product.id, quantity: Math.max(0, next) }, previousCart);
  }

  async function removeFromCart(id) {
    const targetId = String(id);
    const previousCart = cloneCart(state.cart);
    state.cart = state.cart.filter((item) => item.id !== targetId);
    saveCart();
    renderCart();
    showToast('Removed from your bag');
    await syncCart('remove', { productId: targetId }, previousCart);
  }

  function renderCart() {
    const validItems = state.cart.filter((item) => findProduct(item.id));
    state.cart = validItems;
    const quantity = validItems.reduce((sum, item) => sum + item.quantity, 0);
    setText('bag-count', quantity > 99 ? '99+' : String(quantity));
    setText('cart-page-count', `${quantity} ${quantity === 1 ? 'item' : 'items'}`);
    setHidden('cart-page-empty', quantity !== 0);
    setHidden('cart-page-summary', quantity === 0);

    let subtotalCents = 0;
    const cartItemsEl = byId('cart-page-items');
    if (cartItemsEl) {
      cartItemsEl.innerHTML = validItems.map((item) => {
        const product = findProduct(item.id);
        const lineTotalCents = product.priceCents * item.quantity;
        subtotalCents += lineTotalCents;
        const atStockLimit = item.quantity >= product.stock || !isProductAvailable(product);
        // Keep + clickable at stock limit so clicking it triggers the stock-limit toast on the cart page
        return `<article class="bag-item">${productPhoto(product, 'bag-photo', product.name)}<div class="bag-item-info"><h3>${escapeHTML(product.name)}</h3><p>${escapeHTML(product.category)}</p><div class="quantity-control"><button type="button" data-quantity="${escapeHTML(product.id)}" data-change="-1" aria-label="Decrease quantity">−</button><span>${item.quantity}</span><button type="button" data-quantity="${escapeHTML(product.id)}" data-change="1" aria-label="Increase quantity" data-at-limit="${atStockLimit}">+</button></div><button type="button" class="remove-item" data-remove-item="${escapeHTML(product.id)}">Remove</button></div><strong class="bag-item-price">${formatCents(lineTotalCents)}</strong></article>`;
      }).join('');
    } else {
      subtotalCents = validItems.reduce((sum, item) => sum + (findProduct(item.id).priceCents * item.quantity), 0);
    }
    setText('cart-page-subtotal', formatCents(subtotalCents));
    saveCart();
  }

  // Session and route helpers for checkout and login redirection
  function isAuthenticatedSession() {
    return document.body?.dataset?.authenticated === 'true' || window.BORNEOKRAF_AUTH?.loggedIn === true;
  }

  async function routeExists(url) {
    if (window.location.protocol === 'file:') return false;
    try {
      const response = await fetch(url, { method: 'HEAD', credentials: 'same-origin' });
      return response.ok;
    } catch {
      return false;
    }
  }

  // Validates cart before checkout and redirects unauthenticated users to login
  async function handleCheckoutClick() {
    if (!state.cart.length) {
      showToast('Your bag is empty. Add a piece before continuing to checkout.');
      return;
    }
    const subtotalCents = state.cart.reduce((sum, item) => {
      const product = findProduct(item.id);
      return sum + (product ? product.priceCents * item.quantity : 0);
    }, 0);
    const payload = { items: cloneCart(state.cart), subtotalCents };

    document.dispatchEvent(new CustomEvent('borneokraf:checkout', { detail: payload }));
    if (typeof window.BorneoKrafOpenCheckout === 'function') {
      window.BorneoKrafOpenCheckout(payload);
      return;
    }

    if (!isAuthenticatedSession()) {
      document.dispatchEvent(new CustomEvent('borneokraf:require-auth', { detail: { next: CHECKOUT_PAGE_URL, ...payload } }));
      if (await routeExists(LOGIN_PAGE_URL)) {
        window.location.href = `${LOGIN_PAGE_URL}?redirect=${encodeURIComponent(CHECKOUT_PAGE_URL)}`;
      } else {
        showToast('Please sign in to continue to checkout.');
      }
      return;
    }

    if (await routeExists(CHECKOUT_PAGE_URL)) {
      window.location.href = CHECKOUT_PAGE_URL;
    } else {
      showToast('Checkout is not available yet.');
    }
  }

  function openProductDetail(id) {
    const product = findProduct(id);
    if (!product) return;
    renderView('product', '', product.id);
  }

  function renderView(page, category = '', productId = '') {
    const previousPage = activeRoute.page;
    activeRoute = { page, category, productId };
    if (activeRoute.page === 'product' && !findProduct(activeRoute.productId)) activeRoute = { page: 'shop', category: '', productId: '' };
    if (activeRoute.page === 'category' || (previousPage === 'category' && activeRoute.page === 'shop')) {
      state.categories.clear();
      document.querySelectorAll('#category-options input').forEach((input) => { input.checked = false; });
    }
    if (previousPage !== activeRoute.page || activeRoute.page === 'category') state.page = 1;
    const visiblePage = activeRoute.page === 'category' ? 'shop' : activeRoute.page;
    document.querySelectorAll('[data-view]').forEach((view) => { view.hidden = view.dataset.view !== visiblePage; });
    const categoryFilter = document.querySelector('.category-filter');
    if (categoryFilter) categoryFilter.hidden = activeRoute.page === 'category';
    if (activeRoute.page === 'category') {
      setText('shop-kicker', 'SHOP BY CATEGORY');
      setText('shop-title', activeRoute.category);
      setText('shop-intro', `Handmade ${activeRoute.category.toLowerCase()} pieces from Sarawak artisans.`);
    } else if (activeRoute.page === 'shop') {
      setText('shop-kicker', 'THE BorneoKraf EDIT');
      const titleEl = byId('shop-title');
      const introEl = byId('shop-intro');
      if (titleEl) titleEl.innerHTML = 'Find something <em>meaningful.</em>';
      if (introEl) introEl.innerHTML = 'Woven, carved and crafted with care.<br>Every piece has a place to call home.';
    }
    document.querySelectorAll('.primary-nav .nav-link').forEach((link) => {
      const isCategory = link.dataset.categoryLink && activeRoute.page === 'category' && link.dataset.categoryLink.toLowerCase() === activeRoute.category.toLowerCase();
      const isPage = link.dataset.pageLink === activeRoute.page || (link.textContent.trim().toLowerCase() === 'shop all' && activeRoute.page === 'shop');
      link.classList.toggle('active', Boolean(isCategory || isPage));
      if (isCategory || isPage) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
    });
    if (activeRoute.page === 'product') renderProductPage(findProduct(activeRoute.productId));
    if (activeRoute.page === 'cart') renderCart();
    if (activeRoute.page === 'shop' || activeRoute.page === 'category') renderProducts();
    window.scrollTo({ top: 0, behavior: 'instant' });
    const selectedProduct = findProduct(activeRoute.productId);
    document.title = activeRoute.page === 'product' && selectedProduct
      ? `${selectedProduct.name} — BorneoKraf`
      : `${activeRoute.page === 'category' ? activeRoute.category : activeRoute.page[0].toUpperCase() + activeRoute.page.slice(1)} — BorneoKraf`;
  }
  function renderProductPage(product) {
    const pageEl = byId('product-page-content');
    if (!pageEl || !product) return;
    const available = isProductAvailable(product);
    pageEl.innerHTML = `<div class="product-detail-layout">${productPhoto(product, 'detail-photo', product.name)}<div class="product-detail-copy"><p class="eyebrow eyebrow-dark">${escapeHTML(product.category)} · MADE IN SARAWAK</p><h1 id="product-page-title">${escapeHTML(product.name)}</h1><p class="detail-maker">Made by ${escapeHTML(product.maker)}</p><p class="detail-price">${formatCents(product.priceCents)}</p><p class="detail-description">${escapeHTML(product.description)}</p><p class="detail-stock">${available ? `${product.stock} pieces available` : 'This piece is currently sold out.'}</p><button class="button button-dark" type="button" data-detail-add="${escapeHTML(product.id)}" ${!available ? 'disabled' : ''}>${!available ? 'Currently unavailable' : 'Add to Cart'} <span aria-hidden="true">→</span></button></div></div>`;
  }

  document.addEventListener('click', (event) => {
    const viewLink = event.target.closest('[data-view-target]');
    if (viewLink) {
      event.preventDefault();
      if (viewLink.hasAttribute('data-focus-main')) {
        const mainEl = byId('main');
        if (mainEl) mainEl.focus();
        return;
      }
      const page = viewLink.dataset.viewTarget;
      const categoryLink = viewLink.closest('[data-category-link]');
      renderView(page, page === 'category' && categoryLink ? categoryLink.dataset.categoryLink : '', '');
      return;
    }
    const pageButton = event.target.closest('[data-page]');
    if (pageButton && !pageButton.disabled) { state.page = Number(pageButton.dataset.page); renderProducts(); return; }
    const add = event.target.closest('[data-add]');
    if (add) { event.stopPropagation(); addToCart(add.dataset.add); return; }
    const favorite = event.target.closest('[data-favorite]');
    if (favorite) {
      const id = favorite.dataset.favorite;
      if (state.favorites.has(id)) { state.favorites.delete(id); showToast('Removed from favourites'); }
      else { state.favorites.add(id); showToast('Saved to your favourites'); }
      renderProducts(); return;
    }
    const detailAdd = event.target.closest('[data-detail-add]');
    if (detailAdd) { addToCart(detailAdd.dataset.detailAdd); return; }
    const open = event.target.closest('[data-open-product]');
    if (open && !event.target.closest('button')) { openProductDetail(open.dataset.openProduct); return; }
    const removeFilter = event.target.closest('[data-remove-filter]');
    if (removeFilter) {
      const action = removeFilter.dataset.removeFilter;
      if (action === 'search') { state.search = ''; if (searchInput) searchInput.value = ''; }
      if (action === 'price') { state.minPrice = null; state.maxPrice = null; syncPriceInputs(); }
      if (action.startsWith('category:')) {
        const category = action.slice('category:'.length);
        state.categories.delete(category);
        const input = [...document.querySelectorAll('#category-options input')].find((checkbox) => checkbox.value === category);
        if (input) input.checked = false;
      }
      state.page = 1; renderProducts(); return;
    }
    const quantityButton = event.target.closest('[data-quantity]');
    if (quantityButton) { changeQuantity(quantityButton.dataset.quantity, Number(quantityButton.dataset.change)); return; }
    const removeItem = event.target.closest('[data-remove-item]');
    if (removeItem) { removeFromCart(removeItem.dataset.removeItem); }
  });
  document.addEventListener('keydown', (event) => {
    const open = event.target.closest('[data-open-product]');
    if (open && event.target.matches('[data-open-product]') && (event.key === 'Enter' || event.key === ' ')) { event.preventDefault(); openProductDetail(open.dataset.openProduct); }
  });

  byId('search-form')?.addEventListener('submit', (event) => { event.preventDefault(); state.search = searchInput ? searchInput.value : ''; state.page = 1; renderProducts(); });
  searchInput?.addEventListener('input', () => { state.search = searchInput.value; state.page = 1; renderProducts(); });
  document.querySelectorAll('#category-options input').forEach((input) => input.addEventListener('change', () => {
    if (input.checked) state.categories.add(input.value); else state.categories.delete(input.value);
    state.page = 1;
    renderProducts();
  }));
  byId('sort-select')?.addEventListener('change', (event) => { state.sort = event.target.value; state.page = 1; renderProducts(); });
  function applyPriceInputs() {
    const min = !minInput || minInput.value.trim() === '' ? null : Math.max(0, Number(minInput.value));
    const max = !maxInput || maxInput.value.trim() === '' ? null : Math.max(0, Number(maxInput.value));
    if (min !== null && max !== null && min > max) {
      state.minPrice = max; state.maxPrice = min;
      minInput.value = String(max); maxInput.value = String(min);
    } else { state.minPrice = min; state.maxPrice = max; }
    state.page = 1; renderProducts();
  }
  minInput?.addEventListener('change', applyPriceInputs);
  maxInput?.addEventListener('change', applyPriceInputs);
  rangeInput?.addEventListener('input', () => {
    const maximum = Number(rangeInput.max) || 500;
    state.maxPrice = Number(rangeInput.value) >= maximum ? null : Number(rangeInput.value);
    if (maxInput) maxInput.value = state.maxPrice ?? '';
    setText('range-max-label', `RM${rangeInput.value}${Number(rangeInput.value) >= maximum ? '+' : ''}`);
    state.page = 1;
    renderProducts();
  });
  byId('clear-filters')?.addEventListener('click', clearFilters);
  byId('empty-clear')?.addEventListener('click', clearFilters);
  themeToggle?.addEventListener('click', () => {
    applyTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark', true);
  });
  byId('bag-button')?.addEventListener('click', () => renderView('cart'));
  // Uses handleCheckoutClick instead of a placeholder toast
  byId('checkout-button')?.addEventListener('click', handleCheckoutClick);
  byId('menu-toggle')?.addEventListener('click', () => {
    const nav = byId('primary-nav');
    const toggle = byId('menu-toggle');
    if (!nav || !toggle) return;
    const isOpen = nav.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(isOpen));
    toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
  });
  byId('primary-nav')?.addEventListener('click', () => {
    const nav = byId('primary-nav');
    const toggle = byId('menu-toggle');
    if (nav) nav.classList.remove('is-open');
    if (toggle) toggle.setAttribute('aria-expanded', 'false');
  });
  byId('newsletter-form')?.addEventListener('submit', (event) => {
    event.preventDefault();
    const email = byId('newsletter-email');
    if (!email) return;
    if (!email.checkValidity()) { email.reportValidity(); return; }
    byId('newsletter-message').textContent = 'Thanks for joining us. Newsletter sign-up is saved for this demo.';
    setText('newsletter-message', 'Thanks for joining us. Newsletter sign-up is saved for this demo.');
    event.currentTarget.reset();
  });
  setText('year', String(new Date().getFullYear()));
  syncPriceInputs();
  if (location.hash) {
  }
  renderView('home');
  loadProducts();
})();