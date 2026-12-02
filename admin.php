<?php
declare(strict_types=1);

$configPath = __DIR__ . '/config.php';
if (file_exists($configPath)) {
    require_once $configPath;
}

$storeName = defined('STORE_NAME') ? (string)STORE_NAME : 'WJ CandyMania Gourmet';

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Painel Administrativo — <?= h($storeName) ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
    <script src="assets/js/icons.js" defer></script>
    <script src="assets/js/admin.js" defer></script>
</head>
<body class="page-body">

    <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <header class="site-header">
        <div class="container header-inner">
            <a href="admin.php" class="brand-link">
                <span class="brand-icon">
                    <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 11 4.08 10.35a1 1 0 0 0 1.84 0L17 11"/><path d="M17 7A5 5 0 0 0 7 7"/><path d="M17 7a2 2 0 0 1 0 4H7a2 2 0 0 1 0-4"/></svg>
                </span>
                <span class="brand-title"><?= h($storeName) ?></span>
                <span class="badge badge-info">Admin</span>
            </a>
            <div class="header-actions">
                <a href="./" class="btn btn-secondary btn-sm">
                    <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                    <span>Ver loja</span>
                </a>
            </div>
        </div>
    </header>

    <main id="admin-root" class="site-main container">
        <div class="loader-wrap">
            <div class="loader" role="status" aria-label="Carregando painel"></div>
        </div>
    </main>

    <!-- MODAL DE CONFIRMAÇÃO -->
    <div id="confirm-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title" data-modal-backdrop="confirm-modal">
        <div class="modal-card modal-card-sm">
            <div class="modal-header">
                <h2 id="confirm-modal-title" class="modal-title">Confirmar ação</h2>
                <button type="button" class="icon-btn" id="confirm-cancel-x" aria-label="Fechar">
                    <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <div class="confirm-body">
                <p id="confirm-modal-message" class="text-muted"></p>
                <div class="confirm-actions">
                    <button type="button" id="confirm-cancel-btn" class="btn btn-secondary">Cancelar</button>
                    <button type="button" id="confirm-ok-btn" class="btn btn-danger">Confirmar</button>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
