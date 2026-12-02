(() => {
    'use strict';

    const API_URL = 'api.php';
    const CART_STORAGE_KEY = 'wj_candymania_cart_v2';
    const CUSTOMER_STORAGE_KEY = 'wj_candymania_customer_v1';
    const FALLBACK_IMAGE = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">'
        + '<rect width="600" height="600" fill="#EAF2F8"/>'
        + '<text x="300" y="295" text-anchor="middle" font-family="Arial" font-size="34" fill="#52708A">Sem imagem</text>'
        + '<text x="300" y="340" text-anchor="middle" font-family="Arial" font-size="22" fill="#7B93A6">Produto</text>'
        + '</svg>'
    );

    const Icons = window.WJIcons || {};
    const icon = (name) => (typeof Icons[name] === 'function' ? Icons[name]() : '');

    const escapeHtml = (value = '') => String(value).replace(/[&<>'"]/g, (ch) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        "'": '&#39;',
        '"': '&quot;',
    })[ch]);

    const normalizeText = (value = '') =>
        String(value)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();

    const safeImageUrl = (value = '') => {
        if (!value || !String(value).trim()) return FALLBACK_IMAGE;
        try {
            const url = new URL(String(value).trim(), window.location.href);
            if (!['http:', 'https:'].includes(url.protocol)) return FALLBACK_IMAGE;
            return url.href;
        } catch (_) {
            return FALLBACK_IMAGE;
        }
    };

    const formatBRL = (value) =>
        new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(value) || 0);

    const Toast = {
        show(message, type = 'add') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            const iconWrap = document.createElement('span');
            iconWrap.innerHTML = type === 'remove' ? icon('trash') : type === 'info' ? icon('info') : icon('cart');
            const textEl = document.createElement('span');
            textEl.textContent = String(message);
            toast.append(iconWrap, textEl);
            container.appendChild(toast);

            window.setTimeout(() => {
                toast.classList.add('toast-out');
                window.setTimeout(() => toast.remove(), 260);
            }, 2300);
        },
    };

    const Banner = {
        slides: [],
        current: 0,
        interval: 5000,
        timer: null,
        paused: false,

        init(urls = [], interval = 5000) {
            this.slides = Array.isArray(urls) ? urls.filter((u) => typeof u === 'string' && u.trim() !== '') : [];
            if (this.slides.length === 0) this.slides = [''];
            this.interval = Math.max(1000, Number(interval) || 5000);
            this.current = 0;
            this.render();
            this.stopAuto();
            if (this.slides.length > 1) this.startAuto();
        },

        render() {
            const container = document.getElementById('banner-slider');
            if (!container) return;

            const slidesHtml = this.slides
                .map((url, idx) => {
                    const active = idx === 0 ? ' active' : '';
                    if (!url) {
                        return `<div class="banner-slide${active}" data-index="${idx}"></div>`;
                    }
                    return `<div class="banner-slide${active}" data-index="${idx}"><img src="${escapeHtml(safeImageUrl(url))}" alt="Destaque ${idx + 1}" class="banner-slide-img" loading="${idx === 0 ? 'eager' : 'lazy'}"></div>`;
                })
                .join('');

            const dotsHtml = this.slides.length > 1
                ? `<div class="banner-dots">${this.slides
                      .map((_, idx) => `<button type="button" class="banner-dot${idx === 0 ? ' active' : ''}" data-action="banner-goto" data-slide="${idx}" aria-label="Ir para banner ${idx + 1}"></button>`)
                      .join('')}</div>`
                : '';

            const arrowsHtml = this.slides.length > 1
                ? `<button type="button" class="banner-arrow prev" data-action="banner-prev" aria-label="Banner anterior">${icon('chevronLeft')}</button>`
                  + `<button type="button" class="banner-arrow next" data-action="banner-next" aria-label="Próximo banner">${icon('chevronRight')}</button>`
                : '';

            container.innerHTML = `
                ${slidesHtml}
                <div class="banner-overlay"></div>
                <div class="banner-content">
                    <span class="banner-badge">Destaques da Casa</span>
                    <h1 class="banner-title">Escolhas especiais para hoje</h1>
                    <p class="banner-subtitle">Confira os destaques do cardápio e monte seu pedido.</p>
                    <button type="button" class="banner-cta" data-action="scroll-menu">Ver cardápio</button>
                </div>
                ${dotsHtml}
                ${arrowsHtml}
            `;
        },

        goTo(index) {
            const container = document.getElementById('banner-slider');
            if (!container || this.slides.length === 0) return;
            const slideEls = container.querySelectorAll('.banner-slide');
            const dotEls = container.querySelectorAll('.banner-dot');
            slideEls[this.current]?.classList.remove('active');
            dotEls[this.current]?.classList.remove('active');
            this.current = (index + this.slides.length) % this.slides.length;
            slideEls[this.current]?.classList.add('active');
            dotEls[this.current]?.classList.add('active');
        },

        prev() {
            this.goTo(this.current - 1);
        },

        next() {
            this.goTo(this.current + 1);
        },

        startAuto() {
            this.stopAuto();
            if (this.slides.length <= 1 || this.paused) return;
            this.timer = window.setInterval(() => this.next(), this.interval);
        },

        stopAuto() {
            if (this.timer !== null) {
                window.clearInterval(this.timer);
                this.timer = null;
            }
        },
    };

    const ModalManager = {
        stack: [],
        triggers: new Map(),

        focusables(modal) {
            return Array.from(
                modal.querySelectorAll(
                    'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                )
            ).filter((el) => el.offsetParent !== null || el === document.activeElement);
        },

        open(id, triggerEl = null) {
            const modal = document.getElementById(id);
            if (!modal) return;
            if (!this.stack.includes(id)) {
                this.triggers.set(id, triggerEl || document.activeElement);
                this.stack.push(id);
            }
            modal.classList.remove('hidden');
            document.body.classList.add('modal-open');

            if (id === 'cart-modal') {
                const panel = document.getElementById('cart-panel');
                window.requestAnimationFrame(() => panel?.classList.add('is-open'));
            }

            window.requestAnimationFrame(() => {
                const items = this.focusables(modal);
                if (items.length > 0) items[0].focus();
            });
        },

        close(id, onAfterClose = null) {
            const modal = document.getElementById(id);
            if (!modal || modal.classList.contains('hidden')) return;

            this.stack = this.stack.filter((item) => item !== id);
            const finalize = () => {
                modal.classList.add('hidden');
                if (this.stack.length === 0) {
                    document.body.classList.remove('modal-open');
                }
                const trigger = this.triggers.get(id);
                this.triggers.delete(id);
                if (trigger && typeof trigger.focus === 'function' && document.contains(trigger)) {
                    trigger.focus();
                }
                if (typeof onAfterClose === 'function') onAfterClose();
            };

            if (id === 'cart-modal') {
                const panel = document.getElementById('cart-panel');
                panel?.classList.remove('is-open');
                window.setTimeout(finalize, 260);
            } else {
                finalize();
            }
        },

        top() {
            return this.stack.length > 0 ? this.stack[this.stack.length - 1] : null;
        },

        handleKeydown(event) {
            const topId = this.top();
            if (!topId) return;
            const modal = document.getElementById(topId);
            if (!modal) return;

            if (event.key === 'Escape') {
                event.preventDefault();
                if (topId === 'product-modal') {
                    StoreApp.closeProductModal();
                } else {
                    this.close(topId);
                }
                return;
            }

            if (event.key === 'Tab') {
                const items = this.focusables(modal);
                if (items.length === 0) return;
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        },
    };

    const StoreApp = {
        state: {
            products: [],
            cart: [],
            categories: ['Todos'],
            activeCategory: 'Todos',
            searchQuery: '',
            bannerUrls: [],
            bannerInterval: 5000,
            store: {
                name: 'WJ CandyMania Gourmet',
                whatsapp: '5598900000000',
                whatsappDisplay: '(98) 90000-0000',
            },
            hasDomScaffold: false,
            pushedProductUrl: false,
        },

        init() {
            this.loadInitialData();
            this.loadCart();
            this.bindGlobalEvents();
            this.syncCartWithProducts();
            this.renderCartIcon();

            if (this.state.hasDomScaffold) {
                Banner.init(this.state.bannerUrls, this.state.bannerInterval);
                this.openProductFromUrl();
            } else {
                this.fetchBannerSettings();
                this.fetchProducts();
            }
        },

        loadInitialData() {
            const el = document.getElementById('initial-data');
            if (!el) return;
            try {
                const data = JSON.parse(el.textContent || '{}');
                if (data.store) {
                    this.state.store = {
                        name: data.store.name || this.state.store.name,
                        whatsapp: String(data.store.whatsapp || this.state.store.whatsapp).replace(/\D+/g, ''),
                        whatsappDisplay: data.store.whatsappDisplay || this.state.store.whatsappDisplay,
                    };
                }
                if (data.banner) {
                    this.state.bannerUrls = Array.isArray(data.banner.urls) ? data.banner.urls : [];
                    this.state.bannerInterval = Number(data.banner.interval) || 5000;
                }
                if (data.loaded && Array.isArray(data.products)) {
                    this.state.products = data.products;
                    this.state.hasDomScaffold = Boolean(document.getElementById('products-grid'));
                    this.refreshCategories();
                }
            } catch (_) {
                // Ignora payload malformado e busca via API
            }
        },

        loadCart() {
            try {
                const raw =
                    localStorage.getItem(CART_STORAGE_KEY) ||
                    localStorage.getItem('menu_demo_cart_v2') ||
                    localStorage.getItem('wj_cart') ||
                    '[]';
                const parsed = JSON.parse(raw);
                localStorage.removeItem('menu_demo_cart_v2');
                localStorage.removeItem('wj_cart');
                if (!Array.isArray(parsed)) {
                    this.state.cart = [];
                    return;
                }
                this.state.cart = parsed
                    .map((item) => ({ id: Number(item.id), qty: Math.min(99, Math.max(1, Number(item.qty) || 1)) }))
                    .filter((item) => Number.isInteger(item.id) && item.id > 0);
                this.saveCart();
            } catch (_) {
                this.state.cart = [];
            }
        },

        saveCart() {
            const minimal = this.state.cart.map((item) => ({
                id: Number(item.id),
                qty: Math.min(99, Math.max(1, Number(item.qty) || 1)),
            }));
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(minimal));
            this.renderCartIcon();
        },

        getProduct(id) {
            return this.state.products.find((p) => Number(p.id) === Number(id)) || null;
        },

        getProductPrice(product) {
            if (!product) return 0;
            const regular = Number(product.price) || 0;
            const promo = Number(product.promo_price) || 0;
            return promo > 0 && promo < regular ? promo : regular;
        },

        getCartTotal() {
            return this.state.cart.reduce((sum, item) => {
                const product = this.getProduct(item.id);
                return sum + this.getProductPrice(product) * item.qty;
            }, 0);
        },

        syncCartWithProducts() {
            if (this.state.products.length === 0) return;
            const before = this.state.cart.length;
            this.state.cart = this.state.cart.filter((item) => {
                const product = this.getProduct(item.id);
                return product && Number(product.in_stock) === 1;
            });
            if (this.state.cart.length !== before) this.saveCart();
        },

        refreshCategories() {
            const cats = [
                ...new Set(this.state.products.map((p) => String(p.category || '').trim()).filter(Boolean)),
            ].sort((a, b) => a.localeCompare(b, 'pt-BR'));
            this.state.categories = ['Todos', ...cats];
            if (!this.state.categories.includes(this.state.activeCategory)) {
                this.state.activeCategory = 'Todos';
            }
        },

        productMatches(product) {
            const query = normalizeText(this.state.searchQuery.trim());
            const matchesCat =
                this.state.activeCategory === 'Todos' || String(product.category || '').trim() === this.state.activeCategory;
            if (!matchesCat) return false;
            if (!query) return true;
            const searchable = normalizeText(`${product.name || ''} ${product.description || ''} ${product.category || ''}`);
            return searchable.includes(query);
        },

        async fetchBannerSettings() {
            try {
                const res = await fetch(`${API_URL}?action=get_banner`);
                const data = await res.json();
                if (data && data.success && data.data) {
                    this.state.bannerUrls = Array.isArray(data.data.banner_urls) ? data.data.banner_urls : [];
                    this.state.bannerInterval = Number(data.data.banner_interval) || 5000;
                    if (document.getElementById('banner-slider')) {
                        Banner.init(this.state.bannerUrls, this.state.bannerInterval);
                    }
                }
            } catch (_) {
                // Mantém banner padrão em caso de falha
            }
        },

        async fetchProducts() {
            try {
                const res = await fetch(API_URL, { cache: 'no-store' });
                const data = await res.json();
                if (!res.ok || !Array.isArray(data)) {
                    throw new Error(data?.message || 'Falha ao carregar cardápio.');
                }
                this.state.products = data;
                this.refreshCategories();
                this.syncCartWithProducts();
                this.renderCartIcon();
                this.renderScaffold();
                this.openProductFromUrl();
            } catch (err) {
                const root = document.getElementById('app-root');
                if (!root) return;
                root.innerHTML = `
                    <div class="state-card">
                        <h2>Cardápio temporariamente indisponível</h2>
                        <p class="text-muted">${escapeHtml(err.message || 'Verifique a configuração do banco de dados.')}</p>
                    </div>`;
            }
        },

        renderScaffold() {
            const root = document.getElementById('app-root');
            if (!root) return;

            const categoriesHtml = this.state.categories
                .map((cat) => {
                    const active = this.state.activeCategory === cat;
                    return `<button type="button" class="cat-btn${active ? ' active' : ''}" data-action="select-category" data-cat="${escapeHtml(cat)}" aria-pressed="${active ? 'true' : 'false'}">${escapeHtml(cat)}</button>`;
                })
                .join('');

            root.innerHTML = `
                <section id="banner-slider" class="banner-slider" aria-label="Destaques"></section>
                <nav class="category-filters" aria-label="Filtrar por categoria">${categoriesHtml}</nav>
                <div class="search-wrap">
                    <label class="sr-only" for="catalog-search">Buscar no cardápio</label>
                    <span class="search-icon">${icon('search')}</span>
                    <input id="catalog-search" type="search" class="search-input" placeholder="Buscar no cardápio..." autocomplete="off" value="${escapeHtml(this.state.searchQuery)}">
                    <button type="button" id="search-clear-btn" class="search-clear${this.state.searchQuery ? '' : ' hidden'}" data-action="clear-search" aria-label="Limpar busca">${icon('close')}</button>
                </div>
                <section id="products-grid" class="products-grid" aria-label="Produtos do cardápio"></section>
            `;

            this.renderProductsOnly();
            Banner.init(this.state.bannerUrls, this.state.bannerInterval);
        },

        productCardHtml(product) {
            const id = Number(product.id);
            const name = String(product.name || '');
            const regular = Number(product.price) || 0;
            const promo = Number(product.promo_price) || 0;
            const isPromo = promo > 0 && promo < regular;
            const inStock = Number(product.in_stock) === 1;
            const isFeatured = Number(product.is_featured) === 1;
            const imgUrl = safeImageUrl(product.image_url);

            const priceHtml = isPromo
                ? `<span class="price-old">${formatBRL(regular)}</span><span class="price-current price-promo">${formatBRL(promo)}</span>`
                : `<span class="price-current">${formatBRL(regular)}</span>`;

            const leftBadge = !inStock
                ? '<span class="product-badge-left badge-unavailable">Indisponível</span>'
                : isPromo
                    ? '<span class="product-badge-left badge-promo">PROMO</span>'
                    : '';

            const rightBadge = isFeatured
                ? `<span class="product-badge-right badge-featured">${icon('star')} Destaque</span>`
                : '';

            return `
                <article class="product-card${inStock ? '' : ' out-of-stock'}">
                    <div class="product-media" data-action="open-product" data-product-id="${id}">
                        <img src="${escapeHtml(imgUrl)}" alt="${escapeHtml(name)}" class="product-media-img" loading="lazy">
                        ${leftBadge}${rightBadge}
                    </div>
                    <div class="product-body">
                        <button type="button" class="product-title-btn" data-action="open-product" data-product-id="${id}">
                            <h2 class="product-title" title="${escapeHtml(name)}">${escapeHtml(name)}</h2>
                        </button>
                        <div class="product-footer">
                            <div class="price-stack">${priceHtml}</div>
                            <button type="button" class="add-circle-btn" data-action="add-cart" data-product-id="${id}" aria-label="Adicionar ${escapeHtml(name)} ao carrinho" ${inStock ? '' : 'disabled'}>
                                ${icon('plus')}
                            </button>
                        </div>
                    </div>
                </article>`;
        },

        renderProductsOnly() {
            const grid = document.getElementById('products-grid');
            if (!grid) return;
            const filtered = this.state.products.filter((p) => this.productMatches(p));
            grid.innerHTML = filtered.length > 0
                ? filtered.map((p) => this.productCardHtml(p)).join('')
                : '<div class="empty-state">Nenhum item encontrado para essa busca ou categoria.</div>';
        },

        setCategory(cat) {
            this.state.activeCategory = cat;
            document.querySelectorAll('[data-action="select-category"]').forEach((btn) => {
                const isActive = btn.dataset.cat === cat;
                btn.classList.toggle('active', isActive);
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
            this.renderProductsOnly();
        },

        setSearch(query) {
            this.state.searchQuery = query;
            const clearBtn = document.getElementById('search-clear-btn');
            if (clearBtn) clearBtn.classList.toggle('hidden', query.trim() === '');
            this.renderProductsOnly();
        },

        addToCart(id, btnEl = null) {
            const product = this.getProduct(id);
            if (!product || Number(product.in_stock) !== 1) {
                Toast.show('Este item não está disponível no momento.', 'remove');
                return;
            }
            const existing = this.state.cart.find((item) => Number(item.id) === Number(id));
            if (existing) {
                existing.qty = Math.min(99, existing.qty + 1);
            } else {
                this.state.cart.push({ id: Number(id), qty: 1 });
            }
            this.saveCart();
            Toast.show(`${product.name} adicionado!`, 'add');

            if (btnEl) {
                window.clearTimeout(btnEl._resetTimer);
                btnEl.innerHTML = icon('check');
                btnEl.classList.add('is-added');
                btnEl._resetTimer = window.setTimeout(() => {
                    btnEl.innerHTML = icon('plus');
                    btnEl.classList.remove('is-added');
                }, 800);
            }
        },

        updateQty(id, delta) {
            const item = this.state.cart.find((i) => Number(i.id) === Number(id));
            if (!item) return;
            const nextQty = item.qty + Number(delta || 0);
            if (nextQty <= 0) {
                this.removeFromCart(id);
                return;
            }
            item.qty = Math.min(99, nextQty);
            this.saveCart();
            this.renderCartItems();
        },

        removeFromCart(id) {
            const product = this.getProduct(id);
            if (product) Toast.show(`${product.name} removido`, 'remove');
            this.state.cart = this.state.cart.filter((item) => Number(item.id) !== Number(id));
            this.saveCart();
            this.renderCartItems();
        },

        clearCart() {
            if (this.state.cart.length === 0) return;
            this.state.cart = [];
            this.saveCart();
            this.renderCartItems();
            Toast.show('Carrinho esvaziado', 'remove');
        },

        renderCartIcon() {
            const count = this.state.cart.reduce((sum, item) => sum + (Number(item.qty) || 0), 0);
            const badge = document.getElementById('cart-count');
            if (!badge) return;
            badge.textContent = String(count);
            badge.classList.toggle('hidden', count <= 0);
        },

        renderCartItems() {
            const container = document.getElementById('cart-items');
            const totalEl = document.getElementById('cart-total');
            if (!container || !totalEl) return;

            this.syncCartWithProducts();

            if (this.state.cart.length === 0) {
                container.innerHTML = `
                    <div class="drawer-empty">
                        <div class="drawer-empty-icon">${icon('bag')}</div>
                        <p>Seu carrinho está vazio</p>
                    </div>`;
                totalEl.textContent = formatBRL(0);
                return;
            }

            container.innerHTML = this.state.cart
                .map((item) => {
                    const product = this.getProduct(item.id);
                    if (!product) return '';
                    const price = this.getProductPrice(product);
                    return `
                        <div class="cart-item">
                            <div class="cart-item-info">
                                <h3 class="cart-item-name">${escapeHtml(product.name)}</h3>
                                <div class="cart-item-price">${formatBRL(price)} × ${item.qty}</div>
                            </div>
                            <div class="cart-qty-controls">
                                <button type="button" class="qty-btn" data-action="qty-dec" data-product-id="${Number(item.id)}" aria-label="Diminuir quantidade">−</button>
                                <span class="qty-value">${item.qty}</span>
                                <button type="button" class="qty-btn qty-btn-plus" data-action="qty-inc" data-product-id="${Number(item.id)}" aria-label="Aumentar quantidade">+</button>
                                <button type="button" class="qty-btn qty-btn-remove" data-action="remove-cart" data-product-id="${Number(item.id)}" aria-label="Remover ${escapeHtml(product.name)}">${icon('trash')}</button>
                            </div>
                        </div>`;
                })
                .join('');

            totalEl.textContent = formatBRL(this.getCartTotal());
        },

        openCart(triggerEl = null) {
            this.renderCartItems();
            ModalManager.open('cart-modal', triggerEl);
        },

        closeCart() {
            ModalManager.close('cart-modal');
        },

        openProductModal(id, triggerEl = null, syncUrl = true) {
            const product = this.getProduct(id);
            if (!product) return;

            const regular = Number(product.price) || 0;
            const price = this.getProductPrice(product);
            const isPromo = price < regular;

            const imgEl = document.getElementById('modal-img');
            const titleEl = document.getElementById('modal-title');
            const descEl = document.getElementById('modal-desc');
            const priceEl = document.getElementById('modal-price');
            const statusEl = document.getElementById('modal-stock-status');
            const addBtn = document.getElementById('modal-add-btn');

            if (imgEl) {
                delete imgEl.dataset.fallbackApplied;
                imgEl.src = safeImageUrl(product.image_url);
                imgEl.alt = product.name || 'Produto';
            }
            if (titleEl) titleEl.textContent = product.name || '';
            if (descEl) descEl.textContent = product.description || 'Sem descrição cadastrada.';
            if (priceEl) {
                priceEl.innerHTML = isPromo
                    ? `<span class="price-old">${formatBRL(regular)}</span> ${formatBRL(price)}`
                    : formatBRL(price);
            }

            const inStock = Number(product.in_stock) === 1;
            if (statusEl) {
                statusEl.innerHTML = inStock
                    ? `<span class="stock-indicator stock-ok">${icon('check')} Disponível</span>`
                    : `<span class="stock-indicator stock-no">${icon('close')} Indisponível</span>`;
            }

            if (addBtn) {
                addBtn.disabled = !inStock;
                addBtn.textContent = inStock ? 'Adicionar' : 'Indisponível';
                addBtn.dataset.productId = String(product.id);
            }

            if (syncUrl) {
                const url = new URL(window.location.href);
                if (url.searchParams.get('produto') !== String(product.id)) {
                    url.searchParams.set('produto', String(product.id));
                    window.history.pushState({ productId: Number(product.id) }, '', url);
                    this.state.pushedProductUrl = true;
                }
            }

            ModalManager.open('product-modal', triggerEl);
        },

        closeProductModal(fromPopState = false) {
            ModalManager.close('product-modal', () => {
                if (!fromPopState) {
                    const url = new URL(window.location.href);
                    if (url.searchParams.has('produto')) {
                        if (this.state.pushedProductUrl) {
                            this.state.pushedProductUrl = false;
                            window.history.back();
                        } else {
                            url.searchParams.delete('produto');
                            window.history.replaceState({}, '', url);
                        }
                    }
                }
            });
        },

        openProductFromUrl() {
            const params = new URLSearchParams(window.location.search);
            const rawId = params.get('produto');
            if (!rawId) return;
            const id = Number(rawId);
            if (Number.isInteger(id) && id > 0 && this.getProduct(id)) {
                this.openProductModal(id, null, false);
            }
        },

        loadCustomerPrefs() {
            const form = document.getElementById('checkout-form');
            if (!form) return;
            try {
                const saved = JSON.parse(localStorage.getItem(CUSTOMER_STORAGE_KEY) || '{}');
                if (saved && typeof saved === 'object') {
                    if (saved.customer_name && form.customer_name) form.customer_name.value = saved.customer_name;
                    if (saved.order_type && form.order_type) form.order_type.value = saved.order_type;
                    if (saved.address && form.address) form.address.value = saved.address;
                    if (saved.neighborhood && form.neighborhood) form.neighborhood.value = saved.neighborhood;
                    if (saved.reference && form.reference) form.reference.value = saved.reference;
                }
            } catch (_) {
                // Ignora preferências inválidas
            }
            this.updateCheckoutType(form.order_type?.value || 'retirada');
            this.updatePaymentFields(form.payment?.value || 'Pix');
        },

        saveCustomerPrefs(data) {
            try {
                localStorage.setItem(
                    CUSTOMER_STORAGE_KEY,
                    JSON.stringify({
                        customer_name: data.customer_name || '',
                        order_type: data.order_type || 'retirada',
                        address: data.address || '',
                        neighborhood: data.neighborhood || '',
                        reference: data.reference || '',
                    })
                );
            } catch (_) {
                // Ignora erro de quota
            }
        },

        openCheckout(triggerEl = null) {
            this.syncCartWithProducts();
            if (this.state.cart.length === 0) {
                Toast.show('Adicione pelo menos um item ao carrinho.', 'remove');
                return;
            }
            this.renderCartItems();
            this.loadCustomerPrefs();
            const totalEl = document.getElementById('checkout-total');
            if (totalEl) totalEl.textContent = formatBRL(this.getCartTotal());
            ModalManager.open('checkout-modal', triggerEl);
        },

        closeCheckout() {
            ModalManager.close('checkout-modal');
        },

        updateCheckoutType(value) {
            const deliveryFields = document.getElementById('delivery-fields');
            const address = document.getElementById('checkout-address');
            const neighborhood = document.getElementById('checkout-neighborhood');
            const isDelivery = value === 'entrega';
            deliveryFields?.classList.toggle('hidden', !isDelivery);
            if (address) address.required = isDelivery;
            if (neighborhood) neighborhood.required = isDelivery;
        },

        updatePaymentFields(value) {
            document.getElementById('change-field')?.classList.toggle('hidden', value !== 'Dinheiro');
        },

        submitCheckout(form) {
            this.syncCartWithProducts();
            if (this.state.cart.length === 0) {
                this.closeCheckout();
                Toast.show('Seu carrinho ficou vazio.', 'remove');
                return;
            }
            if (!form.reportValidity()) return;

            const data = Object.fromEntries(new FormData(form).entries());
            this.saveCustomerPrefs(data);

            const total = this.getCartTotal();
            const orderLabel = data.order_type === 'entrega' ? 'Entrega' : 'Retirada no local';

            let message = `Olá! Gostaria de fazer um pedido na ${this.state.store.name}.\n\n`;
            message += `*Cliente:* ${data.customer_name}\n`;
            message += `*Recebimento:* ${orderLabel}\n`;
            if (data.order_type === 'entrega') {
                message += `*Endereço:* ${data.address}\n`;
                message += `*Bairro:* ${data.neighborhood}\n`;
                if (data.reference) message += `*Referência:* ${data.reference}\n`;
            }
            message += `*Pagamento:* ${data.payment}\n`;
            if (data.payment === 'Dinheiro' && data.change_for) {
                message += `*Troco para:* ${data.change_for}\n`;
            }

            message += '\n*Itens:*\n';
            this.state.cart.forEach((item) => {
                const product = this.getProduct(item.id);
                if (!product) return;
                const subtotal = this.getProductPrice(product) * item.qty;
                message += `• ${item.qty}x ${product.name} — ${formatBRL(subtotal)}\n`;
            });

            message += `\n*Total dos itens: ${formatBRL(total)}*`;
            if (data.order_type === 'entrega') {
                message += '\n_Taxa de entrega a confirmar._';
            }
            if (data.notes) {
                message += `\n\n*Observações:* ${data.notes}`;
            }
            message += '\n\nPode confirmar a disponibilidade e o pedido, por favor?';

            const waUrl = `https://wa.me/${this.state.store.whatsapp}?text=${encodeURIComponent(message)}`;
            window.open(waUrl, '_blank', 'noopener,noreferrer');
            this.closeCheckout();
            this.closeCart();
            Toast.show('Abrindo pedido no WhatsApp...', 'info');
        },

        bindGlobalEvents() {
            // Fallback global para imagens quebradas sem usar onerror inline
            document.addEventListener(
                'error',
                (event) => {
                    const target = event.target;
                    if (target && target.tagName === 'IMG' && !target.dataset.fallbackApplied) {
                        target.dataset.fallbackApplied = '1';
                        target.src = FALLBACK_IMAGE;
                    }
                },
                true
            );

            // Fechar modais com Esc e manter foco preso dentro do modal
            document.addEventListener('keydown', (event) => ModalManager.handleKeydown(event));

            // Botão voltar do navegador fecha o modal do produto
            window.addEventListener('popstate', () => {
                const productModal = document.getElementById('product-modal');
                const params = new URLSearchParams(window.location.search);
                if (params.has('produto')) {
                    this.openProductFromUrl();
                } else if (productModal && !productModal.classList.contains('hidden')) {
                    this.state.pushedProductUrl = false;
                    this.closeProductModal(true);
                }
            });

            // Pausar rotação automática do banner ao passar o mouse ou focar
            document.addEventListener('mouseenter', (e) => {
                if (e.target && e.target.closest && e.target.closest('#banner-slider')) {
                    Banner.paused = true;
                    Banner.stopAuto();
                }
            }, true);

            document.addEventListener('mouseleave', (e) => {
                if (e.target && e.target.closest && e.target.closest('#banner-slider')) {
                    Banner.paused = false;
                    Banner.startAuto();
                }
            }, true);

            // Delegação de cliques
            document.addEventListener('click', (event) => {
                const backdrop = event.target.closest('[data-modal-backdrop]');
                if (backdrop && event.target === backdrop) {
                    const id = backdrop.dataset.modalBackdrop;
                    if (id === 'product-modal') this.closeProductModal();
                    else ModalManager.close(id);
                    return;
                }

                const trigger = event.target.closest('[data-action]');
                if (!trigger) return;

                const action = trigger.dataset.action;
                switch (action) {
                    case 'go-home': {
                        if (window.location.pathname.endsWith('index.php') || window.location.pathname.endsWith('/')) {
                            event.preventDefault();
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                        break;
                    }
                    case 'open-cart':
                        this.openCart(trigger);
                        break;
                    case 'close-cart':
                        this.closeCart();
                        break;
                    case 'clear-cart':
                        this.clearCart();
                        break;
                    case 'open-checkout':
                        this.openCheckout(trigger);
                        break;
                    case 'close-checkout':
                        this.closeCheckout();
                        break;
                    case 'open-product':
                        this.openProductModal(Number(trigger.dataset.productId), trigger);
                        break;
                    case 'close-product':
                        this.closeProductModal();
                        break;
                    case 'add-cart':
                        event.stopPropagation();
                        this.addToCart(Number(trigger.dataset.productId), trigger);
                        break;
                    case 'qty-dec':
                        this.updateQty(Number(trigger.dataset.productId), -1);
                        break;
                    case 'qty-inc':
                        this.updateQty(Number(trigger.dataset.productId), 1);
                        break;
                    case 'remove-cart':
                        this.removeFromCart(Number(trigger.dataset.productId));
                        break;
                    case 'select-category':
                        this.setCategory(trigger.dataset.cat || 'Todos');
                        break;
                    case 'clear-search': {
                        const input = document.getElementById('catalog-search');
                        if (input) {
                            input.value = '';
                            input.focus();
                        }
                        this.setSearch('');
                        break;
                    }
                    case 'scroll-menu':
                        document.getElementById('products-grid')?.scrollIntoView({ behavior: 'smooth' });
                        break;
                    case 'banner-prev':
                        Banner.prev();
                        Banner.startAuto();
                        break;
                    case 'banner-next':
                        Banner.next();
                        Banner.startAuto();
                        break;
                    case 'banner-goto':
                        Banner.goTo(Number(trigger.dataset.slide || 0));
                        Banner.startAuto();
                        break;
                    default:
                        break;
                }
            });

            // Botão "Adicionar" dentro do modal de detalhes do produto
            document.getElementById('modal-add-btn')?.addEventListener('click', (event) => {
                const id = Number(event.currentTarget.dataset.productId);
                if (!id) return;
                this.addToCart(id, null);
                this.closeProductModal();
            });

            // Busca e campos de checkout
            document.addEventListener('input', (event) => {
                if (event.target && event.target.id === 'catalog-search') {
                    this.setSearch(event.target.value || '');
                }
            });

            document.addEventListener('change', (event) => {
                if (!event.target) return;
                if (event.target.id === 'checkout-type') {
                    this.updateCheckoutType(event.target.value);
                } else if (event.target.id === 'checkout-payment') {
                    this.updatePaymentFields(event.target.value);
                }
            });

            document.getElementById('checkout-form')?.addEventListener('submit', (event) => {
                event.preventDefault();
                this.submitCheckout(event.currentTarget);
            });
        },
    };

    document.addEventListener('DOMContentLoaded', () => StoreApp.init());
})();
