<?php
declare(strict_types=1);

$configPath = __DIR__ . '/config.php';
if (file_exists($configPath)) {
    require_once $configPath;
}

$storeName = defined('STORE_NAME') ? (string)STORE_NAME : 'WJ CandyMania Gourmet';
$storeWhatsapp = defined('STORE_WHATSAPP') ? preg_replace('/\D+/', '', (string)STORE_WHATSAPP) : '5598900000000';
$storeWhatsappDisplay = defined('STORE_WHATSAPP_DISPLAY') ? (string)STORE_WHATSAPP_DISPLAY : '(98) 90000-0000';
$storeCity = defined('STORE_CITY') ? (string)STORE_CITY : 'São Luís, Maranhão — MA';
$storeHours = defined('STORE_HOURS') ? (string)STORE_HOURS : 'Seg – Sáb: 9h às 21h | Dom: 10h às 20h';
$siteUrl = defined('SITE_URL') && trim((string)SITE_URL) !== '' ? trim((string)SITE_URL) : 'https://wj-menu.page.gd/';
$ogImageUrl = defined('OG_IMAGE_URL') ? trim((string)OG_IMAGE_URL) : '';
$whatsappHref = 'https://wa.me/' . $storeWhatsapp;

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatBrlPhp(float $value): string {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function safeUrlPhp(?string $url): string {
    $fallback = "data:image/svg+xml;charset=UTF-8," . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">'
        . '<rect width="600" height="600" fill="#EAF2F8"/>'
        . '<text x="300" y="295" text-anchor="middle" font-family="Arial" font-size="34" fill="#52708A">Sem imagem</text>'
        . '<text x="300" y="340" text-anchor="middle" font-family="Arial" font-size="22" fill="#7B93A6">Produto</text>'
        . '</svg>'
    );
    if ($url === null || trim($url) === '') {
        return $fallback;
    }
    $url = trim($url);
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return $fallback;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : $fallback;
}

function wjSvgIcon(string $name): string {
    $icons = [
        'iceCream' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 11 4.08 10.35a1 1 0 0 0 1.84 0L17 11"/><path d="M17 7A5 5 0 0 0 7 7"/><path d="M17 7a2 2 0 0 1 0 4H7a2 2 0 0 1 0-4"/></svg>',
        'cart' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>',
        'bag' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
        'trash' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>',
        'close' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
        'search' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
        'plus' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>',
        'star' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5 14.9 8.4l6.5.95-4.7 4.58 1.11 6.47L12 17.35 6.19 20.4l1.11-6.47-4.7-4.58 6.5-.95L12 2.5Z"/></svg>',
        'whatsapp' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.94 9.94 0 0 0-8.46 15.16L2 22l4.98-1.54A9.95 9.95 0 1 0 12.04 2Zm5.78 14.07c-.24.68-1.42 1.3-1.97 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.32-1.72-.63-3.02-1.3-4.99-4.36-5.14-4.56-.15-.2-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.06-2.52.27-.3.6-.38.8-.38h.58c.18 0 .44-.07.68.52.25.6.85 2.08.92 2.23.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.3.32-.13.62.18.3.78 1.29 1.68 2.09 1.15 1.03 2.13 1.35 2.43 1.5.3.15.48.13.65-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.28.1 1.76.83 2.06.98.3.15.5.22.58.35.07.12.07.72-.17 1.4Z"/></svg>',
        'mapPin' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
        'clock' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        'heart' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21.35 10.55 20.03C5.4 15.36 2 12.27 2 8.5 2 5.41 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.08C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.41 22 8.5c0 3.77-3.4 6.86-8.55 11.53L12 21.35Z"/></svg>',
        'info' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
        'chevronRight' => '<svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>',
    ];
    return $icons[$name] ?? '';
}

$ssrProducts = [];
$ssrBannerUrls = [];
$ssrBannerInterval = 5000;
$hasServerData = false;

$placeholders = ['SEU_HOST_MYSQL', 'SEU_BANCO', 'SEU_USUARIO', 'SUA_SENHA_MYSQL', 'SUA_NOVA_SENHA'];
$dbConfigured = defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER') && defined('DB_PASS')
    && !in_array(DB_HOST, $placeholders, true)
    && !in_array(DB_NAME, $placeholders, true)
    && !in_array(DB_USER, $placeholders, true)
    && !in_array(DB_PASS, $placeholders, true);

if ($dbConfigured) {
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $stmt = $pdo->query(
            'SELECT id, name, description, price, promo_price, category, image_url, in_stock, is_featured, sort_order
             FROM products
             ORDER BY is_featured DESC, sort_order ASC, id DESC'
        );
        $ssrProducts = $stmt->fetchAll();

        $bannerRows = $pdo->query('SELECT `key`, `value` FROM banner_settings')->fetchAll();
        $bannerMap = [];
        foreach ($bannerRows as $row) {
            $bannerMap[$row['key']] = $row['value'];
        }
        $decodedUrls = json_decode((string)($bannerMap['banner_urls'] ?? '[]'), true);
        if (is_array($decodedUrls)) {
            $ssrBannerUrls = array_values(array_filter(
                $decodedUrls,
                fn($u): bool => is_string($u) && trim($u) !== '' && filter_var($u, FILTER_VALIDATE_URL)
            ));
        }
        $ssrBannerInterval = max(1000, min(60000, (int)($bannerMap['banner_interval'] ?? 5000)));
        $hasServerData = true;
    } catch (Throwable $e) {
        $hasServerData = false;
    }
}

$categories = ['Todos'];
if ($hasServerData) {
    $cats = [];
    foreach ($ssrProducts as $prod) {
        $cat = trim((string)($prod['category'] ?? ''));
        if ($cat !== '' && !in_array($cat, $cats, true)) {
            $cats[] = $cat;
        }
    }
    usort($cats, fn(string $a, string $b): int => strcoll($a, $b));
    $categories = array_merge(['Todos'], $cats);
}

$initialPayload = [
    'loaded' => $hasServerData,
    'products' => $ssrProducts,
    'banner' => [
        'urls' => $ssrBannerUrls,
        'interval' => $ssrBannerInterval,
    ],
    'store' => [
        'name' => $storeName,
        'whatsapp' => $storeWhatsapp,
        'whatsappDisplay' => $storeWhatsappDisplay,
    ],
];

$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'IceCreamShop',
    'name' => $storeName,
    'url' => $siteUrl,
    'description' => 'Sorvetes, picolés e potes gourmet em São Luís - MA. Peça pelo WhatsApp com entrega rápida.',
    'telephone' => '+' . $storeWhatsapp,
    'areaServed' => $storeCity,
];
if ($ogImageUrl !== '') {
    $jsonLd['image'] = $ogImageUrl;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO básico -->
    <title><?= h($storeName) ?> | Sorvetes e Picolés Gourmet em São Luís - MA</title>
    <meta name="description" content="Sorvetes, picolés e potes gourmet em São Luís - MA. Veja o cardápio completo da <?= h($storeName) ?> e peça pelo WhatsApp com entrega rápida.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= h($siteUrl) ?>">
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= h($storeName) ?>">
    <meta property="og:title" content="<?= h($storeName) ?> | Sorvetes e Picolés Gourmet">
    <meta property="og:description" content="Sorvetes, picolés e potes gourmet em São Luís - MA. Confira o cardápio e peça pelo WhatsApp!">
    <meta property="og:url" content="<?= h($siteUrl) ?>">
    <meta property="og:locale" content="pt_BR">
    <?php if ($ogImageUrl !== ''): ?>
    <meta property="og:image" content="<?= h($ogImageUrl) ?>">
    <?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= h($storeName) ?> | Sorvetes e Picolés Gourmet">
    <meta name="twitter:description" content="Sorvetes, picolés e potes gourmet em São Luís - MA. Confira o cardápio e peça pelo WhatsApp!">
    <?php if ($ogImageUrl !== ''): ?>
    <meta name="twitter:image" content="<?= h($ogImageUrl) ?>">
    <?php endif; ?>

    <!-- Fontes & Estilos -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">

    <script type="application/ld+json"><?= json_encode($jsonLd, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <script id="initial-data" type="application/json"><?= json_encode($initialPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <script src="assets/js/icons.js" defer></script>
    <script src="assets/js/app.js" defer></script>
</head>
<body class="page-body">

    <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <header class="site-header">
        <div class="container header-inner">
            <a href="./" class="brand-link" data-action="go-home">
                <span class="brand-icon"><?= wjSvgIcon('iceCream') ?></span>
                <span class="brand-title"><?= h($storeName) ?></span>
            </a>
            <div class="header-actions">
                <button type="button" class="cart-trigger" data-action="open-cart" aria-label="Abrir carrinho">
                    <?= wjSvgIcon('cart') ?>
                    <span id="cart-count" class="cart-badge hidden">0</span>
                </button>
            </div>
        </div>
    </header>

    <main id="app-root" class="site-main container">
        <?php if ($hasServerData): ?>
            <section id="banner-slider" class="banner-slider" aria-label="Destaques">
                <div class="banner-overlay"></div>
                <div class="banner-content">
                    <span class="banner-badge">Destaques da Casa</span>
                    <h1 class="banner-title">Escolhas especiais para hoje</h1>
                    <p class="banner-subtitle">Confira os destaques do cardápio e monte seu pedido.</p>
                    <button type="button" class="banner-cta" data-action="scroll-menu">Ver cardápio</button>
                </div>
            </section>

            <nav class="category-filters" aria-label="Filtrar por categoria">
                <?php foreach ($categories as $idx => $cat): ?>
                    <button
                        type="button"
                        class="cat-btn<?= $idx === 0 ? ' active' : '' ?>"
                        data-action="select-category"
                        data-cat="<?= h($cat) ?>"
                        aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
                    ><?= h($cat) ?></button>
                <?php endforeach; ?>
            </nav>

            <div class="search-wrap">
                <label class="sr-only" for="catalog-search">Buscar no cardápio</label>
                <span class="search-icon"><?= wjSvgIcon('search') ?></span>
                <input id="catalog-search" type="search" class="search-input" placeholder="Buscar no cardápio..." autocomplete="off">
                <button type="button" id="search-clear-btn" class="search-clear hidden" data-action="clear-search" aria-label="Limpar busca">
                    <?= wjSvgIcon('close') ?>
                </button>
            </div>

            <section id="products-grid" class="products-grid" aria-label="Produtos do cardápio">
                <?php if (empty($ssrProducts)): ?>
                    <div class="empty-state">Nenhum item cadastrado no cardápio ainda.</div>
                <?php else: ?>
                    <?php foreach ($ssrProducts as $p):
                        $id = (int)$p['id'];
                        $name = (string)$p['name'];
                        $regular = (float)$p['price'];
                        $promo = isset($p['promo_price']) ? (float)$p['promo_price'] : 0.0;
                        $isPromo = $promo > 0 && $promo < $regular;
                        $inStock = (int)$p['in_stock'] === 1;
                        $isFeatured = (int)$p['is_featured'] === 1;
                        $imgUrl = safeUrlPhp($p['image_url'] ?? null);
                    ?>
                        <article class="product-card<?= $inStock ? '' : ' out-of-stock' ?>">
                            <div class="product-media" data-action="open-product" data-product-id="<?= $id ?>">
                                <img src="<?= h($imgUrl) ?>" alt="<?= h($name) ?>" class="product-media-img" loading="lazy">
                                <?php if (!$inStock): ?>
                                    <span class="product-badge-left badge-unavailable">Indisponível</span>
                                <?php elseif ($isPromo): ?>
                                    <span class="product-badge-left badge-promo">PROMO</span>
                                <?php endif; ?>
                                <?php if ($isFeatured): ?>
                                    <span class="product-badge-right badge-featured"><?= wjSvgIcon('star') ?> Destaque</span>
                                <?php endif; ?>
                            </div>
                            <div class="product-body">
                                <button type="button" class="product-title-btn" data-action="open-product" data-product-id="<?= $id ?>">
                                    <h2 class="product-title" title="<?= h($name) ?>"><?= h($name) ?></h2>
                                </button>
                                <div class="product-footer">
                                    <div class="price-stack">
                                        <?php if ($isPromo): ?>
                                            <span class="price-old"><?= h(formatBrlPhp($regular)) ?></span>
                                            <span class="price-current price-promo"><?= h(formatBrlPhp($promo)) ?></span>
                                        <?php else: ?>
                                            <span class="price-current"><?= h(formatBrlPhp($regular)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button
                                        type="button"
                                        class="add-circle-btn"
                                        data-action="add-cart"
                                        data-product-id="<?= $id ?>"
                                        aria-label="Adicionar <?= h($name) ?> ao carrinho"
                                        <?= $inStock ? '' : 'disabled' ?>
                                    ><?= wjSvgIcon('plus') ?></button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <div class="loader-wrap">
                <div class="loader" role="status" aria-label="Carregando cardápio"></div>
            </div>
        <?php endif; ?>
    </main>

    <!-- CARRINHO LATERAL -->
    <div id="cart-modal" class="modal-backdrop drawer-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="cart-modal-title" data-modal-backdrop="cart-modal">
        <div id="cart-panel" class="cart-drawer">
            <div class="drawer-header">
                <h2 id="cart-modal-title" class="drawer-title"><?= wjSvgIcon('bag') ?> Seu Carrinho</h2>
                <div class="drawer-actions">
                    <button type="button" class="drawer-clear-btn" data-action="clear-cart" title="Esvaziar carrinho">
                        <?= wjSvgIcon('trash') ?>
                        <span>Esvaziar</span>
                    </button>
                    <button type="button" class="icon-btn" data-action="close-cart" aria-label="Fechar carrinho">
                        <?= wjSvgIcon('close') ?>
                    </button>
                </div>
            </div>
            <div id="cart-items" class="drawer-body"></div>
            <div class="drawer-footer">
                <div class="total-row">
                    <span>Total:</span>
                    <span id="cart-total" class="total-value">R$ 0,00</span>
                </div>
                <button type="button" class="btn btn-whatsapp btn-full" data-action="open-checkout">
                    <?= wjSvgIcon('whatsapp') ?> Finalizar Pedido
                </button>
            </div>
        </div>
    </div>

    <!-- DETALHES DO PRODUTO -->
    <div id="product-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="modal-title" data-modal-backdrop="product-modal">
        <div class="modal-card">
            <div class="modal-media">
                <img id="modal-img" src="" alt="Produto">
                <button type="button" class="icon-btn icon-btn-surface modal-close-floating" data-action="close-product" aria-label="Fechar detalhes do produto">
                    <?= wjSvgIcon('close') ?>
                </button>
            </div>
            <div class="modal-body">
                <div class="modal-product-head">
                    <h2 id="modal-title" class="modal-product-title"></h2>
                    <span id="modal-price" class="modal-product-price"></span>
                </div>
                <p id="modal-desc" class="modal-product-desc"></p>
                <div class="modal-product-actions">
                    <div id="modal-stock-status" class="stock-indicator"></div>
                    <button type="button" id="modal-add-btn" class="btn btn-primary btn-pill">Adicionar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- CHECKOUT / WHATSAPP -->
    <div id="checkout-modal" class="modal-backdrop modal-top hidden" role="dialog" aria-modal="true" aria-labelledby="checkout-modal-title" data-modal-backdrop="checkout-modal">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 id="checkout-modal-title" class="modal-title">Finalizar pedido</h2>
                    <p class="modal-subtitle">Confira os dados antes de abrir o WhatsApp</p>
                </div>
                <button type="button" class="icon-btn" data-action="close-checkout" aria-label="Fechar checkout">
                    <?= wjSvgIcon('close') ?>
                </button>
            </div>
            <form id="checkout-form" class="form-stack">
                <div class="form-field">
                    <label for="checkout-name" class="field-label">Seu nome *</label>
                    <input id="checkout-name" name="customer_name" type="text" maxlength="80" required autocomplete="name" class="field-input" placeholder="Como podemos te chamar?">
                </div>

                <div class="form-grid-2">
                    <div class="form-field">
                        <label for="checkout-type" class="field-label">Recebimento *</label>
                        <select id="checkout-type" name="order_type" required class="field-select">
                            <option value="retirada">Retirada no local</option>
                            <option value="entrega">Entrega</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="checkout-payment" class="field-label">Pagamento *</label>
                        <select id="checkout-payment" name="payment" required class="field-select">
                            <option value="Pix">Pix</option>
                            <option value="Cartão de crédito">Cartão de crédito</option>
                            <option value="Cartão de débito">Cartão de débito</option>
                            <option value="Dinheiro">Dinheiro</option>
                        </select>
                    </div>
                </div>

                <div id="delivery-fields" class="delivery-box hidden">
                    <div class="form-field">
                        <label for="checkout-address" class="field-label">Endereço *</label>
                        <input id="checkout-address" name="address" type="text" maxlength="180" autocomplete="street-address" class="field-input" placeholder="Rua, número e complemento">
                    </div>
                    <div class="form-grid-2">
                        <div class="form-field">
                            <label for="checkout-neighborhood" class="field-label">Bairro *</label>
                            <input id="checkout-neighborhood" name="neighborhood" type="text" maxlength="80" class="field-input">
                        </div>
                        <div class="form-field">
                            <label for="checkout-reference" class="field-label">Referência</label>
                            <input id="checkout-reference" name="reference" type="text" maxlength="120" class="field-input">
                        </div>
                    </div>
                    <p class="delivery-note"><?= wjSvgIcon('info') ?> A taxa e a disponibilidade de entrega são confirmadas pelo atendimento.</p>
                </div>

                <div id="change-field" class="form-field hidden">
                    <label for="checkout-change" class="field-label">Troco para</label>
                    <input id="checkout-change" name="change_for" type="text" maxlength="30" inputmode="decimal" class="field-input" placeholder="Ex.: R$ 50,00">
                </div>

                <div class="form-field">
                    <label for="checkout-notes" class="field-label">Observações</label>
                    <textarea id="checkout-notes" name="notes" maxlength="400" rows="3" class="field-textarea" placeholder="Ex.: retirar ingrediente, preferência de horário..."></textarea>
                </div>

                <div class="summary-box">
                    <span>Total dos itens</span>
                    <span id="checkout-total" class="summary-box-total">R$ 0,00</span>
                </div>

                <button type="submit" class="btn btn-whatsapp btn-full">
                    <?= wjSvgIcon('whatsapp') ?> Enviar pedido pelo WhatsApp
                </button>
            </form>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="site-footer">
        <svg viewBox="0 0 1200 60" preserveAspectRatio="none" class="footer-wave" fill="#BFD7ED" aria-hidden="true">
            <path d="M0,30 C200,60 400,0 600,30 C800,60 1000,0 1200,30 L1200,0 L0,0 Z"/>
        </svg>

        <div class="container footer-inner">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand">
                        <span class="footer-brand-icon"><?= wjSvgIcon('iceCream') ?></span>
                        <span><?= h($storeName) ?></span>
                    </div>
                    <p class="footer-text">
                        Sorvetes e doces gourmet feitos com carinho para adoçar o seu dia. Qualidade premium, sabor inesquecível.
                    </p>
                    <a href="<?= h($whatsappHref) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" class="footer-social-btn">
                        <?= wjSvgIcon('whatsapp') ?>
                    </a>
                </div>

                <div>
                    <h3 class="footer-heading">Navegação</h3>
                    <ul class="footer-list">
                        <li>
                            <button type="button" class="footer-link" data-action="go-home">
                                <?= wjSvgIcon('chevronRight') ?> Ver cardápio
                            </button>
                        </li>
                        <li>
                            <button type="button" class="footer-link" data-action="open-cart">
                                <?= wjSvgIcon('chevronRight') ?> Meu carrinho
                            </button>
                        </li>
                        <li>
                            <a href="<?= h($whatsappHref) ?>" target="_blank" rel="noopener noreferrer" class="footer-link">
                                <?= wjSvgIcon('chevronRight') ?> Falar no WhatsApp
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="footer-heading">Informações</h3>
                    <ul class="footer-list">
                        <li class="footer-list-item">
                            <span class="footer-brand-icon"><?= wjSvgIcon('mapPin') ?></span>
                            <span><?= h($storeCity) ?></span>
                        </li>
                        <li class="footer-list-item">
                            <span><?= wjSvgIcon('whatsapp') ?></span>
                            <a href="<?= h($whatsappHref) ?>" target="_blank" rel="noopener noreferrer" class="footer-link"><?= h($storeWhatsappDisplay) ?></a>
                        </li>
                        <li class="footer-list-item">
                            <span class="footer-brand-icon"><?= wjSvgIcon('clock') ?></span>
                            <span><?= h($storeHours) ?></span>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="footer-heading">Faça seu pedido</h3>
                    <p class="footer-text">Monte seu carrinho e finalize diretamente pelo WhatsApp. Rápido e sem complicação!</p>
                    <button type="button" class="btn btn-yellow" data-action="open-cart">
                        <?= wjSvgIcon('cart') ?> Ver Carrinho
                    </button>
                </div>
            </div>

            <div class="footer-bottom">
                <span>© <?= date('Y') ?> <?= h($storeName) ?>. Todos os direitos reservados.</span>
                <span>Feito com <span class="footer-heart"><?= wjSvgIcon('heart') ?></span> em <?= h($storeCity) ?></span>
            </div>
        </div>
    </footer>
</body>
</html>
