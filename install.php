<?php
/**
 * Instalador único — WJ CandyMania Gourmet.
 *
 * Cria as tabelas do banco de dados, migra colunas antigas se necessário,
 * registra o primeiro administrador e opcionalmente insere produtos de exemplo.
 *
 * IMPORTANTE: Após concluir a instalação, exclua este arquivo do servidor.
 */

declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['install_csrf'];

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function renderInstallPage(string $title, string $bodyHtml, int $status = 200): void {
    http_response_code($status);
    echo '<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>' . h($title) . ' — WJ CandyMania Gourmet</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="page-body">
    <header class="site-header">
        <div class="container header-inner">
            <a href="./" class="brand-link">
                <span class="brand-title">WJ CandyMania Gourmet</span>
            </a>
            <span class="badge badge-info">Instalador</span>
        </div>
    </header>
    <main class="container install-main">
        <section class="admin-card install-card">
            ' . $bodyHtml . '
        </section>
    </main>
</body>
</html>';
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    renderInstallPage(
        'Configuração pendente',
        '<h1 class="section-title">Configuração pendente</h1>
        <p class="text-muted">O arquivo <code>config.php</code> ainda não foi criado.</p>
        <div class="alert alert-warning">
            <p><strong>Passo a passo:</strong></p>
            <ol class="install-list">
                <li>Copie <code>config.example.php</code> para <code>config.php</code>.</li>
                <li>Preencha <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code> e <code>DB_PASS</code> com os dados do seu MySQL.</li>
                <li>Defina <code>ADMIN_SEED_USERNAME</code> e uma senha forte em <code>ADMIN_SEED_PASSWORD</code> (mínimo de 10 caracteres).</li>
                <li>Recarregue esta página para criar as tabelas e o usuário administrador.</li>
            </ol>
        </div>',
        503
    );
}

require_once $configPath;

$placeholders = ['SEU_HOST_MYSQL', 'SEU_BANCO', 'SEU_USUARIO', 'SUA_SENHA_MYSQL', 'SUA_NOVA_SENHA'];
if (
    in_array(DB_HOST, $placeholders, true) ||
    in_array(DB_NAME, $placeholders, true) ||
    in_array(DB_USER, $placeholders, true) ||
    in_array(DB_PASS, $placeholders, true)
) {
    renderInstallPage(
        'Credenciais não configuradas',
        '<h1 class="section-title">Credenciais do banco pendentes</h1>
        <p class="text-muted">Substitua os valores de exemplo em <code>config.php</code> pelas credenciais reais do MySQL antes de executar a instalação.</p>',
        503
    );
}

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $conn = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    renderInstallPage(
        'Erro de conexão',
        '<h1 class="section-title">Não foi possível conectar ao MySQL</h1>
        <p class="text-muted">Verifique host, banco, usuário e senha informados em <code>config.php</code>.</p>',
        500
    );
}

// Verifica se o sistema já foi instalado (tabela admins existente com ao menos 1 usuário)
$alreadyInstalled = false;
try {
    $tableCheck = $conn->query("SHOW TABLES LIKE 'admins'")->fetchColumn();
    if ($tableCheck) {
        $adminCount = (int)$conn->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        $alreadyInstalled = $adminCount > 0;
    }
} catch (PDOException $e) {
    $alreadyInstalled = false;
}

if ($alreadyInstalled) {
    renderInstallPage(
        'Instalação já concluída',
        '<h1 class="section-title">Sistema já instalado</h1>
        <div class="alert alert-warning">
            <p>Já existe um administrador cadastrado neste banco de dados. Por segurança, o instalador foi bloqueado.</p>
            <p><strong>Ação recomendada:</strong> exclua o arquivo <code>install.php</code> do servidor e acesse o <a href="admin.php" class="text-link">Painel Administrativo</a> ou a <a href="./" class="text-link">Loja</a>.</p>
        </div>',
        403
    );
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedCsrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $postedCsrf)) {
        $errors[] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    }

    if (!defined('ADMIN_SEED_PASSWORD') || ADMIN_SEED_PASSWORD === 'TROQUE_POR_UMA_SENHA_FORTE' || strlen(ADMIN_SEED_PASSWORD) < 10) {
        $errors[] = 'Defina uma senha administrativa forte (mínimo 10 caracteres) em ADMIN_SEED_PASSWORD no arquivo config.php.';
    }

    $seedUsername = defined('ADMIN_SEED_USERNAME') ? trim((string)ADMIN_SEED_USERNAME) : '';
    if ($seedUsername === '' || mb_strlen($seedUsername) > 100) {
        $errors[] = 'Defina um nome de usuário válido em ADMIN_SEED_USERNAME no arquivo config.php.';
    }

    $schemaPath = __DIR__ . '/database/schema.sql';
    if (!file_exists($schemaPath)) {
        $errors[] = 'Arquivo database/schema.sql não encontrado.';
    }

    if (empty($errors)) {
        try {
            $sqlRaw = (string)file_get_contents($schemaPath);
            $lines = preg_split('/\R/', $sqlRaw) ?: [];
            $cleanLines = array_filter($lines, fn(string $line): bool => !preg_match('/^\s*--/', $line));
            $statements = array_filter(
                array_map('trim', explode(';', implode("\n", $cleanLines))),
                fn(string $stmt): bool => $stmt !== ''
            );

            foreach ($statements as $stmtSql) {
                $conn->exec($stmtSql);
            }

            // Migração segura caso exista tabela products antiga sem sort_order
            $sortCol = $conn->query("SHOW COLUMNS FROM products LIKE 'sort_order'")->fetch();
            if (!$sortCol) {
                $conn->exec('ALTER TABLE products ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER is_featured');
            }

            // Migração segura caso exista admin_sessions no formato antigo (coluna token sem token_hash)
            $hashCol = $conn->query("SHOW COLUMNS FROM admin_sessions LIKE 'token_hash'")->fetch();
            if (!$hashCol) {
                $conn->exec('DROP TABLE admin_sessions');
                $conn->exec("CREATE TABLE admin_sessions (
                    token_hash CHAR(64) PRIMARY KEY,
                    admin_id INT NOT NULL,
                    csrf_token CHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_expires (expires_at),
                    INDEX idx_admin (admin_id),
                    CONSTRAINT fk_admin_sessions_admin
                        FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }

            // Cria administrador inicial
            $insertAdmin = $conn->prepare('INSERT INTO admins (username, password_hash) VALUES (:u, :p)');
            $insertAdmin->execute([
                ':u' => $seedUsername,
                ':p' => password_hash(ADMIN_SEED_PASSWORD, PASSWORD_DEFAULT),
            ]);

            // Insere produtos de exemplo se solicitado e a tabela estiver vazia
            $seedProducts = !empty($_POST['seed_products']);
            $seededCount = 0;
            if ($seedProducts) {
                $existingCount = (int)$conn->query('SELECT COUNT(*) FROM products')->fetchColumn();
                if ($existingCount === 0) {
                    $samples = [
                        [
                            'name' => 'Picolé Gourmet Ninho com Nutella',
                            'description' => 'Casquinha cremosa de leite Ninho recheada com creme de avelã artesanal.',
                            'price' => '12.00',
                            'promo_price' => '9.90',
                            'category' => 'Picolés Gourmet',
                            'image_url' => '',
                            'in_stock' => 1,
                            'is_featured' => 1,
                            'sort_order' => 1,
                        ],
                        [
                            'name' => 'Pote 500ml Pistache Premium',
                            'description' => 'Sorvete cremoso de pistache selecionado com pedacinhos crocantes.',
                            'price' => '34.90',
                            'promo_price' => null,
                            'category' => 'Potes Gourmet',
                            'image_url' => '',
                            'in_stock' => 1,
                            'is_featured' => 1,
                            'sort_order' => 2,
                        ],
                        [
                            'name' => 'Picolé de Maracujá com Chocolate Meio Amargo',
                            'description' => 'Contraste refrescante da fruta com cobertura crocante de chocolate 55%.',
                            'price' => '11.50',
                            'promo_price' => null,
                            'category' => 'Picolés Gourmet',
                            'image_url' => '',
                            'in_stock' => 1,
                            'is_featured' => 0,
                            'sort_order' => 3,
                        ],
                        [
                            'name' => 'Açaí Cremoso na Tigela 400ml',
                            'description' => 'Açaí batido com banana, acompanha leite em pó e granola crocante.',
                            'price' => '22.00',
                            'promo_price' => '18.90',
                            'category' => 'Açaí',
                            'image_url' => '',
                            'in_stock' => 1,
                            'is_featured' => 1,
                            'sort_order' => 4,
                        ],
                        [
                            'name' => 'Paleta Mexicana Morango com Leite Condensado',
                            'description' => 'Morangos frescos selecionados com recheio cremoso de leite condensado.',
                            'price' => '13.00',
                            'promo_price' => null,
                            'category' => 'Paletas',
                            'image_url' => '',
                            'in_stock' => 1,
                            'is_featured' => 0,
                            'sort_order' => 5,
                        ],
                        [
                            'name' => 'Pote 1L Chocolate Belga',
                            'description' => 'Sorvete intenso de chocolate belga para compartilhar em família.',
                            'price' => '48.00',
                            'promo_price' => null,
                            'category' => 'Potes Gourmet',
                            'image_url' => '',
                            'in_stock' => 1,
                            'is_featured' => 0,
                            'sort_order' => 6,
                        ],
                    ];

                    $insertProd = $conn->prepare(
                        'INSERT INTO products (name, description, price, promo_price, category, image_url, in_stock, is_featured, sort_order)
                         VALUES (:name, :description, :price, :promo_price, :category, :image_url, :in_stock, :is_featured, :sort_order)'
                    );
                    foreach ($samples as $sample) {
                        $insertProd->execute([
                            ':name' => $sample['name'],
                            ':description' => $sample['description'],
                            ':price' => $sample['price'],
                            ':promo_price' => $sample['promo_price'],
                            ':category' => $sample['category'],
                            ':image_url' => $sample['image_url'],
                            ':in_stock' => $sample['in_stock'],
                            ':is_featured' => $sample['is_featured'],
                            ':sort_order' => $sample['sort_order'],
                        ]);
                        $seededCount++;
                    }
                }
            }

            $seedMsg = $seededCount > 0 ? " e {$seededCount} produtos de exemplo cadastrados" : '';
            renderInstallPage(
                'Instalação concluída',
                '<h1 class="section-title">Instalação concluída!</h1>
                <div class="alert alert-success">
                    <p>Tabelas criadas, administrador <strong>' . h($seedUsername) . '</strong> configurado' . h($seedMsg) . '.</p>
                </div>
                <div class="alert alert-warning">
                    <p><strong>Segurança:</strong> exclua o arquivo <code>install.php</code> do servidor agora que a instalação foi finalizada.</p>
                </div>
                <div class="install-actions">
                    <a href="./" class="btn btn-primary">Abrir loja</a>
                    <a href="admin.php" class="btn btn-secondary">Acessar painel admin</a>
                </div>'
            );
        } catch (Throwable $e) {
            $errors[] = 'Erro ao executar a instalação no banco de dados: ' . $e->getMessage();
        }
    }
}

$errorHtml = '';
if (!empty($errors)) {
    $items = implode('', array_map(fn(string $err): string => '<li>' . h($err) . '</li>', $errors));
    $errorHtml = '<div class="alert alert-danger"><ul class="install-list">' . $items . '</ul></div>';
}

renderInstallPage(
    'Instalação inicial',
    '<h1 class="section-title">Instalação inicial</h1>
    <p class="text-muted">Este assistente cria as tabelas definidas em <code>database/schema.sql</code> e cadastra o usuário administrador definido em <code>config.php</code>.</p>
    ' . $errorHtml . '
    <form method="POST" class="install-form">
        <input type="hidden" name="csrf_token" value="' . h($csrfToken) . '">
        <div class="install-summary">
            <div><strong>Host:</strong> <code>' . h((string)DB_HOST) . '</code></div>
            <div><strong>Banco:</strong> <code>' . h((string)DB_NAME) . '</code></div>
            <div><strong>Admin inicial:</strong> <code>' . h(defined('ADMIN_SEED_USERNAME') ? (string)ADMIN_SEED_USERNAME : '') . '</code></div>
        </div>
        <label class="checkbox-label">
            <input type="checkbox" name="seed_products" value="1" checked>
            <span>Inserir 6 produtos de exemplo (WJ CandyMania) se o catálogo estiver vazio</span>
        </label>
        <button type="submit" class="btn btn-primary btn-full">Executar instalação</button>
    </form>'
);
