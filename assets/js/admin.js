(() => {
    'use strict';

    const API_URL = 'api.php';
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
        show(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            const iconWrap = document.createElement('span');
            iconWrap.innerHTML = type === 'remove' ? icon('alert') : type === 'add' ? icon('check') : icon('info');
            const textEl = document.createElement('span');
            textEl.textContent = String(message);
            toast.append(iconWrap, textEl);
            container.appendChild(toast);

            window.setTimeout(() => {
                toast.classList.add('toast-out');
                window.setTimeout(() => toast.remove(), 260);
            }, 2600);
        },
    };

    const ConfirmDialog = {
        resolver: null,
        lastTrigger: null,

        ask(message, title = 'Confirmar exclusão') {
            const modal = document.getElementById('confirm-modal');
            const titleEl = document.getElementById('confirm-modal-title');
            const msgEl = document.getElementById('confirm-modal-message');
            if (!modal || !titleEl || !msgEl) return Promise.resolve(false);

            this.lastTrigger = document.activeElement;
            titleEl.textContent = title;
            msgEl.textContent = message;
            modal.classList.remove('hidden');
            document.body.classList.add('modal-open');
            document.getElementById('confirm-cancel-btn')?.focus();

            return new Promise((resolve) => {
                this.resolver = resolve;
            });
        },

        close(result) {
            const modal = document.getElementById('confirm-modal');
            if (modal) modal.classList.add('hidden');
            document.body.classList.remove('modal-open');
            if (this.lastTrigger && typeof this.lastTrigger.focus === 'function' && document.contains(this.lastTrigger)) {
                this.lastTrigger.focus();
            }
            if (this.resolver) {
                const fn = this.resolver;
                this.resolver = null;
                fn(Boolean(result));
            }
        },
    };

    const AdminApp = {
        state: {
            authenticated: false,
            username: '',
            csrfToken: '',
            products: [],
            categories: [],
            bannerUrls: [],
            bannerInterval: 5000,
            tableFilter: '',
            previewTimer: null,
            previewIndex: 0,
        },

        async init() {
            this.bindEvents();
            await this.checkSession();
        },

        async apiFetch(action, options = {}) {
            const url = action ? `${API_URL}?action=${encodeURIComponent(action)}` : API_URL;
            const headers = { ...(options.headers || {}) };
            if (options.body && !headers['Content-Type']) {
                headers['Content-Type'] = 'application/json';
            }
            if (this.state.csrfToken && (options.method || 'GET').toUpperCase() !== 'GET') {
                headers['X-CSRF-Token'] = this.state.csrfToken;
            }
            const res = await fetch(url, {
                ...options,
                headers,
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (res.status === 401 && action !== 'login' && action !== 'session') {
                this.state.authenticated = false;
                this.state.csrfToken = '';
                this.state.username = '';
                Toast.show('Sessão expirada. Faça login novamente.', 'remove');
                this.renderLogin();
                throw new Error('Sessão expirada.');
            }
            return res;
        },

        async checkSession() {
            try {
                const res = await this.apiFetch('session');
                if (!res.ok) {
                    this.state.authenticated = false;
                    this.renderLogin();
                    return;
                }
                const data = await res.json();
                if (data && data.success) {
                    this.state.authenticated = true;
                    this.state.username = data.username || '';
                    this.state.csrfToken = data.csrf_token || '';
                    await this.loadDashboardData();
                } else {
                    this.renderLogin();
                }
            } catch (_) {
                this.renderLogin('Não foi possível verificar a sessão com o servidor.');
            }
        },

        async loadDashboardData() {
            try {
                const [prodRes, bannerRes] = await Promise.all([
                    this.apiFetch(''),
                    this.apiFetch('get_banner'),
                ]);

                const prodData = await prodRes.json();
                if (!prodRes.ok || !Array.isArray(prodData)) {
                    throw new Error(prodData?.message || 'Erro ao carregar produtos.');
                }
                this.state.products = prodData;
                this.state.categories = [
                    ...new Set(prodData.map((p) => String(p.category || '').trim()).filter(Boolean)),
                ].sort((a, b) => a.localeCompare(b, 'pt-BR'));

                if (bannerRes.ok) {
                    const bannerData = await bannerRes.json();
                    if (bannerData && bannerData.success && bannerData.data) {
                        this.state.bannerUrls = Array.isArray(bannerData.data.banner_urls)
                            ? bannerData.data.banner_urls
                            : [];
                        this.state.bannerInterval = Number(bannerData.data.banner_interval) || 5000;
                    }
                }

                this.renderDashboard();
            } catch (err) {
                const root = document.getElementById('admin-root');
                if (!root) return;
                root.innerHTML = `
                    <div class="state-card">
                        <h2>Erro ao carregar painel</h2>
                        <p class="text-muted">${escapeHtml(err.message || 'Verifique a conexão com a API.')}</p>
                    </div>`;
            }
        },

        renderLogin(errorMsg = '') {
            const root = document.getElementById('admin-root');
            if (!root) return;
            this.stopPreviewTimer();

            root.innerHTML = `
                <section class="admin-card admin-login-card">
                    <h1 class="section-title">Acesso Administrativo</h1>
                    <p class="text-muted">Entre com suas credenciais para gerenciar o cardápio e os banners.</p>
                    <div id="login-error-box" class="alert alert-danger${errorMsg ? '' : ' hidden'}">${escapeHtml(errorMsg)}</div>
                    <form id="admin-login-form" class="install-form">
                        <div class="form-field">
                            <label for="login-username" class="field-label">Usuário</label>
                            <input id="login-username" name="username" type="text" autocomplete="username" required class="field-input">
                        </div>
                        <div class="form-field">
                            <label for="login-password" class="field-label">Senha</label>
                            <input id="login-password" name="password" type="password" autocomplete="current-password" required class="field-input">
                        </div>
                        <button type="submit" id="login-submit-btn" class="btn btn-primary btn-full">Entrar</button>
                    </form>
                </section>`;
        },

        async handleLogin(form) {
            const btn = document.getElementById('login-submit-btn');
            const errBox = document.getElementById('login-error-box');
            if (errBox) errBox.classList.add('hidden');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `${icon('spinner')} Entrando...`;
            }

            try {
                const res = await this.apiFetch('login', {
                    method: 'POST',
                    body: JSON.stringify({
                        username: form.username.value.trim(),
                        password: form.password.value,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data?.message || 'Credenciais inválidas.');
                }
                this.state.authenticated = true;
                this.state.username = data.username || '';
                this.state.csrfToken = data.csrf_token || '';
                Toast.show('Login realizado com sucesso!', 'add');
                await this.loadDashboardData();
            } catch (err) {
                if (errBox) {
                    errBox.textContent = err.message || 'Falha ao autenticar.';
                    errBox.classList.remove('hidden');
                }
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Entrar';
                }
            }
        },

        async handleLogout() {
            try {
                await this.apiFetch('logout', { method: 'POST', body: '{}' });
            } catch (_) {
                // Ignora erro de rede ao encerrar sessão local
            }
            this.state.authenticated = false;
            this.state.csrfToken = '';
            this.state.username = '';
            Toast.show('Sessão encerrada.', 'info');
            this.renderLogin();
        },

        bannerRowsHtml() {
            const urls = this.state.bannerUrls.length > 0 ? this.state.bannerUrls : [''];
            return urls
                .map(
                    (url, idx) => `
                <div class="banner-url-row" data-banner-row="${idx}">
                    <input
                        type="url"
                        class="field-input banner-url-input"
                        data-banner-idx="${idx}"
                        value="${escapeHtml(url)}"
                        maxlength="500"
                        placeholder="https://exemplo.com/banner-${idx + 1}.jpg"
                        aria-label="URL do banner ${idx + 1}"
                    >
                    <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        data-admin-action="remove-banner-row"
                        data-banner-idx="${idx}"
                        aria-label="Remover URL ${idx + 1}"
                        title="Remover imagem"
                    >${icon('trash')}</button>
                </div>`
                )
                .join('');
        },

        stopPreviewTimer() {
            if (this.state.previewTimer !== null) {
                window.clearInterval(this.state.previewTimer);
                this.state.previewTimer = null;
            }
        },

        renderBannerPreview() {
            const container = document.getElementById('banner-preview-container');
            if (!container) return;

            this.stopPreviewTimer();
            const urls = this.state.bannerUrls.map((u) => u.trim()).filter(Boolean);
            const intervalMs = Math.max(1000, Number(this.state.bannerInterval) || 5000);

            if (urls.length === 0) {
                container.innerHTML = '<div class="banner-preview-empty">Adicione ao menos uma URL 16:9 para pré-visualizar</div>';
                return;
            }

            this.state.previewIndex = 0;
            const slidesHtml = urls
                .map(
                    (url, idx) =>
                        `<div class="banner-slide${idx === 0 ? ' active' : ''}" data-preview-slide="${idx}"><img src="${escapeHtml(safeImageUrl(url))}" alt="Prévia ${idx + 1}" class="banner-slide-img"></div>`
                )
                .join('');

            const dotsHtml = urls.length > 1
                ? `<div class="banner-dots">${urls
                      .map((_, idx) => `<button type="button" class="banner-dot${idx === 0 ? ' active' : ''}" data-admin-action="preview-dot" data-slide="${idx}" aria-label="Slide ${idx + 1}"></button>`)
                      .join('')}</div>`
                : '';

            container.innerHTML = `
                ${slidesHtml}
                <div class="banner-overlay"></div>
                <div class="banner-content">
                    <span class="banner-badge">Destaques da Casa</span>
                    <div class="banner-title">Escolhas especiais</div>
                </div>
                ${dotsHtml}
            `;

            if (urls.length > 1) {
                this.state.previewTimer = window.setInterval(() => {
                    this.setPreviewSlide((this.state.previewIndex + 1) % urls.length);
                }, intervalMs);
            }
        },

        setPreviewSlide(idx) {
            const container = document.getElementById('banner-preview-container');
            if (!container) return;
            const slides = container.querySelectorAll('[data-preview-slide]');
            const dots = container.querySelectorAll('.banner-dot');
            slides.forEach((el, i) => el.classList.toggle('active', i === idx));
            dots.forEach((el, i) => el.classList.toggle('active', i === idx));
            this.state.previewIndex = idx;
        },

        collectBannerInputs() {
            const inputs = Array.from(document.querySelectorAll('.banner-url-input'));
            this.state.bannerUrls = inputs.map((input) => input.value.trim());
            const intervalEl = document.getElementById('banner-interval-input');
            const secs = Math.max(1, Math.min(60, parseFloat(intervalEl?.value || '5') || 5));
            this.state.bannerInterval = Math.round(secs * 1000);
        },

        addBannerRow() {
            this.collectBannerInputs();
            if (this.state.bannerUrls.length >= 6) {
                Toast.show('Limite máximo de 6 imagens no banner.', 'remove');
                return;
            }
            this.state.bannerUrls.push('');
            const list = document.getElementById('banner-url-list');
            if (list) list.innerHTML = this.bannerRowsHtml();
            this.updateBannerAddButton();
        },

        removeBannerRow(idx) {
            this.collectBannerInputs();
            this.state.bannerUrls.splice(idx, 1);
            if (this.state.bannerUrls.length === 0) {
                this.state.bannerUrls = [''];
            }
            const list = document.getElementById('banner-url-list');
            if (list) list.innerHTML = this.bannerRowsHtml();
            this.updateBannerAddButton();
            this.renderBannerPreview();
        },

        updateBannerAddButton() {
            const btn = document.getElementById('add-banner-row-btn');
            if (!btn) return;
            btn.disabled = this.state.bannerUrls.length >= 6;
        },

        async saveBanner() {
            this.collectBannerInputs();
            const urls = this.state.bannerUrls.filter(Boolean);
            const btn = document.getElementById('save-banner-btn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `${icon('spinner')} Salvando...`;
            }

            try {
                const res = await this.apiFetch('save_banner', {
                    method: 'POST',
                    body: JSON.stringify({
                        banner_urls: urls,
                        banner_interval: this.state.bannerInterval,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data?.message || 'Erro ao salvar banner.');
                }
                this.state.bannerUrls = data.data?.banner_urls || urls;
                this.state.bannerInterval = data.data?.banner_interval || this.state.bannerInterval;
                const list = document.getElementById('banner-url-list');
                if (list) list.innerHTML = this.bannerRowsHtml();
                this.updateBannerAddButton();
                this.renderBannerPreview();
                Toast.show(data.message || 'Banner atualizado.', 'add');
            } catch (err) {
                if (err.message !== 'Sessão expirada.') {
                    Toast.show(err.message || 'Erro ao salvar banner.', 'remove');
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = `${icon('save')} Salvar Banner`;
                }
            }
        },

        filteredProducts() {
            const query = normalizeText(this.state.tableFilter.trim());
            if (!query) return this.state.products;
            return this.state.products.filter((p) => {
                const text = normalizeText(`${p.name || ''} ${p.category || ''} ${p.description || ''}`);
                return text.includes(query);
            });
        },

        renderProductRows() {
            const tbody = document.getElementById('admin-products-tbody');
            if (!tbody) return;
            const rows = this.filteredProducts();
            if (rows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-muted">Nenhum produto encontrado.</td></tr>';
                return;
            }

            tbody.innerHTML = rows
                .map((p) => {
                    const id = Number(p.id);
                    const regular = Number(p.price) || 0;
                    const promo = Number(p.promo_price) || 0;
                    const hasPromo = promo > 0 && promo < regular;
                    const inStock = Number(p.in_stock) === 1;
                    const isFeatured = Number(p.is_featured) === 1;
                    const sortOrder = Number(p.sort_order) || 0;

                    return `
                    <tr>
                        <td><img src="${escapeHtml(safeImageUrl(p.image_url))}" alt="${escapeHtml(p.name)}" class="table-thumb"></td>
                        <td>
                            <div><strong>${escapeHtml(p.name)}</strong> ${isFeatured ? `<span class="badge badge-featured">${icon('star')} Destaque</span>` : ''}</div>
                            <div class="text-muted">${escapeHtml(p.category)}</div>
                        </td>
                        <td class="hide-mobile">
                            ${hasPromo ? `<span class="price-promo"><strong>${formatBRL(promo)}</strong></span> <span class="price-old">${formatBRL(regular)}</span>` : formatBRL(regular)}
                        </td>
                        <td class="hide-mobile">${sortOrder}</td>
                        <td class="hide-mobile">
                            <button type="button" class="stock-toggle-btn ${inStock ? 'in-stock' : 'out-stock'}" data-admin-action="toggle-stock" data-product-id="${id}">
                                ${inStock ? 'Disponível' : 'Indisponível'}
                            </button>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-sm" data-admin-action="edit-product" data-product-id="${id}" aria-label="Editar ${escapeHtml(p.name)}" title="Editar">
                                    ${icon('edit')}
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" data-admin-action="delete-product" data-product-id="${id}" aria-label="Excluir ${escapeHtml(p.name)}" title="Excluir">
                                    ${icon('trash')}
                                </button>
                            </div>
                        </td>
                    </tr>`;
                })
                .join('');
        },

        renderDashboard() {
            const root = document.getElementById('admin-root');
            if (!root) return;

            const datalist = this.state.categories.map((c) => `<option value="${escapeHtml(c)}"></option>`).join('');

            root.innerHTML = `
                <section class="admin-card">
                    <div class="admin-topbar">
                        <div>
                            <h1 class="section-title">Gerenciamento do Cardápio</h1>
                            <p class="text-muted">Conectado como <strong>${escapeHtml(this.state.username || 'admin')}</strong></p>
                        </div>
                        <div class="admin-user-bar">
                            <button type="button" class="btn btn-secondary btn-sm" data-admin-action="logout">
                                ${icon('logout')} Sair
                            </button>
                        </div>
                    </div>

                    <!-- BANNER -->
                    <section class="admin-section" aria-labelledby="banner-section-title">
                        <h2 id="banner-section-title" class="admin-section-title">${icon('images')} Imagens do Banner (até 6 URLs, 16:9)</h2>
                        <p class="text-muted">Adicione URLs diretas de imagens (https://...) e ajuste o tempo de transição.</p>

                        <div class="banner-editor-grid">
                            <div>
                                <div id="banner-url-list" class="banner-url-list">${this.bannerRowsHtml()}</div>
                                <div class="banner-controls-row">
                                    <button type="button" id="add-banner-row-btn" class="btn btn-secondary btn-sm" data-admin-action="add-banner-row">
                                        ${icon('plus')} Adicionar imagem
                                    </button>
                                    <label class="field-label" for="banner-interval-input">Tempo (seg):</label>
                                    <input id="banner-interval-input" type="number" min="1" max="60" step="0.5" value="${(this.state.bannerInterval / 1000).toFixed(1)}" class="field-input" style="width: 5.5rem;">
                                    <button type="button" id="save-banner-btn" class="btn btn-primary btn-sm" data-admin-action="save-banner">
                                        ${icon('save')} Salvar Banner
                                    </button>
                                </div>
                            </div>
                            <div>
                                <p class="field-label">Pré-visualização (16:9)</p>
                                <div id="banner-preview-container" class="banner-preview-box"></div>
                            </div>
                        </div>
                    </section>

                    <!-- FORMULÁRIO DE PRODUTO -->
                    <section class="admin-section" aria-labelledby="product-form-title">
                        <h2 id="product-form-title" class="admin-section-title">Adicionar / Editar Produto</h2>
                        <form id="product-form" class="form-grid-2">
                            <input type="hidden" name="id" id="form-id">

                            <div class="form-field">
                                <label for="form-name" class="field-label">Nome *</label>
                                <input type="text" name="name" id="form-name" maxlength="120" required class="field-input" placeholder="Ex.: Picolé Ninho com Nutella">
                            </div>

                            <div class="form-field">
                                <label for="form-category" class="field-label">Categoria *</label>
                                <input type="text" name="category" id="form-category" list="category-options" maxlength="80" required class="field-input" placeholder="Ex.: Sorvetes, Picolés, Potes Gourmet, Açaí">
                                <datalist id="category-options">${datalist}</datalist>
                            </div>

                            <div class="form-field form-col-span-2">
                                <label for="form-image" class="field-label">URL da Imagem</label>
                                <div class="product-image-preview-row">
                                    <img id="form-image-preview" src="${escapeHtml(FALLBACK_IMAGE)}" alt="Prévia do produto" class="product-thumb-preview">
                                    <input type="url" name="image_url" id="form-image" maxlength="500" class="field-input" placeholder="https://exemplo.com/imagem.jpg">
                                </div>
                            </div>

                            <div class="form-field form-col-span-2">
                                <label for="form-desc" class="field-label">Descrição</label>
                                <textarea name="description" id="form-desc" maxlength="1000" rows="2" class="field-textarea"></textarea>
                            </div>

                            <div class="form-field">
                                <label for="form-price" class="field-label">Preço (R$) *</label>
                                <input type="number" min="0.01" step="0.01" name="price" id="form-price" required class="field-input">
                            </div>

                            <div class="form-field">
                                <label for="form-promo" class="field-label">Preço Promocional (Opcional)</label>
                                <input type="number" min="0.01" step="0.01" name="promo_price" id="form-promo" class="field-input">
                            </div>

                            <div class="form-field">
                                <label for="form-sort" class="field-label">Ordem de exibição</label>
                                <input type="number" min="-9999" max="9999" step="1" name="sort_order" id="form-sort" value="0" class="field-input">
                            </div>

                            <div class="form-field" style="justify-content: flex-end;">
                                <div class="banner-controls-row">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="in_stock" id="form-stock" checked> Em Estoque
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="is_featured" id="form-featured"> Destaque Especial
                                    </label>
                                </div>
                            </div>

                            <div class="form-col-span-2 admin-form-actions">
                                <button type="submit" id="save-product-btn" class="btn btn-primary">${icon('save')} Salvar Produto</button>
                                <button type="button" class="btn btn-secondary" data-admin-action="clear-form">Cancelar</button>
                            </div>
                        </form>
                    </section>

                    <!-- TABELA DE PRODUTOS -->
                    <section aria-labelledby="products-table-title">
                        <div class="admin-table-toolbar">
                            <h2 id="products-table-title" class="admin-section-title">Produtos Cadastrados (${this.state.products.length})</h2>
                            <div style="min-width: 14rem; flex: 0 1 20rem;">
                                <label for="admin-table-filter" class="sr-only">Filtrar produtos</label>
                                <input id="admin-table-filter" type="search" class="field-input" placeholder="Filtrar produtos..." value="${escapeHtml(this.state.tableFilter)}">
                            </div>
                        </div>

                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Imagem</th>
                                        <th>Produto</th>
                                        <th class="hide-mobile">Preço</th>
                                        <th class="hide-mobile">Ordem</th>
                                        <th class="hide-mobile">Estoque</th>
                                        <th style="text-align: right;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="admin-products-tbody"></tbody>
                            </table>
                        </div>
                    </section>
                </section>`;

            this.updateBannerAddButton();
            this.renderBannerPreview();
            this.renderProductRows();
        },

        clearForm() {
            const form = document.getElementById('product-form');
            if (form) form.reset();
            const idInput = document.getElementById('form-id');
            if (idInput) idInput.value = '';
            const sortInput = document.getElementById('form-sort');
            if (sortInput) sortInput.value = '0';
            const stockInput = document.getElementById('form-stock');
            if (stockInput) stockInput.checked = true;
            const preview = document.getElementById('form-image-preview');
            if (preview) {
                delete preview.dataset.fallbackApplied;
                preview.src = FALLBACK_IMAGE;
            }
            const title = document.getElementById('product-form-title');
            if (title) title.textContent = 'Adicionar / Editar Produto';
        },

        editProduct(id) {
            const product = this.state.products.find((p) => Number(p.id) === Number(id));
            if (!product) return;
            document.getElementById('form-id').value = product.id;
            document.getElementById('form-name').value = product.name || '';
            document.getElementById('form-category').value = product.category || '';
            document.getElementById('form-image').value = product.image_url || '';
            document.getElementById('form-desc').value = product.description || '';
            document.getElementById('form-price').value = product.price || '';
            document.getElementById('form-promo').value = product.promo_price || '';
            document.getElementById('form-sort').value = product.sort_order ?? 0;
            document.getElementById('form-stock').checked = Number(product.in_stock) === 1;
            document.getElementById('form-featured').checked = Number(product.is_featured) === 1;

            const preview = document.getElementById('form-image-preview');
            if (preview) {
                delete preview.dataset.fallbackApplied;
                preview.src = safeImageUrl(product.image_url);
            }

            const formTitle = document.getElementById('product-form-title');
            if (formTitle) {
                formTitle.textContent = `Editando: ${product.name}`;
                formTitle.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        async saveProduct(form) {
            if (!form.reportValidity()) return;

            const price = parseFloat(form.price.value);
            const promoVal = form.promo_price.value.trim();
            const promo = promoVal === '' ? null : parseFloat(promoVal);
            if (promo !== null && (Number.isNaN(promo) || promo <= 0 || promo >= price)) {
                Toast.show('O preço promocional deve ser maior que zero e menor que o preço normal.', 'remove');
                return;
            }

            const payload = {
                id: form.id.value,
                name: form.name.value.trim(),
                category: form.category.value.trim(),
                image_url: form.image_url.value.trim(),
                description: form.description.value.trim(),
                price: form.price.value,
                promo_price: promoVal,
                sort_order: form.sort_order.value === '' ? 0 : Number(form.sort_order.value),
                in_stock: form.in_stock.checked,
                is_featured: form.is_featured.checked,
            };

            const btn = document.getElementById('save-product-btn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `${icon('spinner')} Salvando...`;
            }

            try {
                const res = await this.apiFetch('save', {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                const result = await res.json();
                if (!res.ok || !result.success) {
                    throw new Error(result?.message || 'Erro ao salvar produto.');
                }
                Toast.show(result.message || 'Produto salvo!', 'add');
                this.clearForm();
                await this.loadDashboardData();
            } catch (err) {
                if (err.message !== 'Sessão expirada.') {
                    Toast.show(err.message || 'Erro ao salvar produto.', 'remove');
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = `${icon('save')} Salvar Produto`;
                }
            }
        },

        async toggleStock(id) {
            try {
                const res = await this.apiFetch('toggle_stock', {
                    method: 'POST',
                    body: JSON.stringify({ id }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data?.message || 'Erro ao atualizar estoque.');
                }
                const target = this.state.products.find((p) => Number(p.id) === Number(id));
                if (target) target.in_stock = data.in_stock;
                this.renderProductRows();
                Toast.show(data.message || 'Estoque atualizado.', 'add');
            } catch (err) {
                if (err.message !== 'Sessão expirada.') {
                    Toast.show(err.message || 'Erro ao atualizar estoque.', 'remove');
                }
            }
        },

        async deleteProduct(id) {
            const product = this.state.products.find((p) => Number(p.id) === Number(id));
            const label = product ? `"${product.name}"` : 'este produto';
            const confirmed = await ConfirmDialog.ask(`Tem certeza que deseja excluir ${label}? Esta ação não pode ser desfeita.`);
            if (!confirmed) return;

            try {
                const res = await this.apiFetch('delete', {
                    method: 'POST',
                    body: JSON.stringify({ id }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data?.message || 'Erro ao excluir produto.');
                }
                Toast.show(data.message || 'Produto excluído.', 'remove');
                await this.loadDashboardData();
            } catch (err) {
                if (err.message !== 'Sessão expirada.') {
                    Toast.show(err.message || 'Erro ao excluir produto.', 'remove');
                }
            }
        },

        bindEvents() {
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

            document.addEventListener('keydown', (event) => {
                const modal = document.getElementById('confirm-modal');
                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    event.preventDefault();
                    ConfirmDialog.close(false);
                }
            });

            document.getElementById('confirm-cancel-btn')?.addEventListener('click', () => ConfirmDialog.close(false));
            document.getElementById('confirm-cancel-x')?.addEventListener('click', () => ConfirmDialog.close(false));
            document.getElementById('confirm-ok-btn')?.addEventListener('click', () => ConfirmDialog.close(true));

            document.addEventListener('click', (event) => {
                const backdrop = event.target.closest('[data-modal-backdrop="confirm-modal"]');
                if (backdrop && event.target === backdrop) {
                    ConfirmDialog.close(false);
                    return;
                }

                const btn = event.target.closest('[data-admin-action]');
                if (!btn) return;
                const action = btn.dataset.adminAction;

                switch (action) {
                    case 'logout':
                        this.handleLogout();
                        break;
                    case 'add-banner-row':
                        this.addBannerRow();
                        break;
                    case 'remove-banner-row':
                        this.removeBannerRow(Number(btn.dataset.bannerIdx || 0));
                        break;
                    case 'save-banner':
                        this.saveBanner();
                        break;
                    case 'preview-dot':
                        this.setPreviewSlide(Number(btn.dataset.slide || 0));
                        break;
                    case 'clear-form':
                        this.clearForm();
                        break;
                    case 'edit-product':
                        this.editProduct(Number(btn.dataset.productId));
                        break;
                    case 'toggle-stock':
                        this.toggleStock(Number(btn.dataset.productId));
                        break;
                    case 'delete-product':
                        this.deleteProduct(Number(btn.dataset.productId));
                        break;
                    default:
                        break;
                }
            });

            document.addEventListener('input', (event) => {
                const target = event.target;
                if (!target) return;
                if (target.id === 'admin-table-filter') {
                    this.state.tableFilter = target.value || '';
                    this.renderProductRows();
                } else if (target.id === 'form-image') {
                    const preview = document.getElementById('form-image-preview');
                    if (preview) {
                        delete preview.dataset.fallbackApplied;
                        preview.src = safeImageUrl(target.value);
                    }
                } else if (target.classList.contains('banner-url-input') || target.id === 'banner-interval-input') {
                    this.collectBannerInputs();
                    this.renderBannerPreview();
                }
            });

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!form) return;
                if (form.id === 'admin-login-form') {
                    event.preventDefault();
                    this.handleLogin(form);
                } else if (form.id === 'product-form') {
                    event.preventDefault();
                    this.saveProduct(form);
                }
            });
        },
    };

    document.addEventListener('DOMContentLoaded', () => AdminApp.init());
})();
