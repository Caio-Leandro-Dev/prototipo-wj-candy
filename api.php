<?php
/**
 * API REST — WJ CandyMania Gourmet.
 *
 * Rotas públicas (GET):
 *   - api.php                 Lista produtos do cardápio
 *   - api.php?action=get_banner Configurações do banner
 *
 * Rotas administrativas (sessão via cookie HttpOnly + token CSRF):
 *   - GET  ?action=session
 *   - POST ?action=login
 *   - POST ?action=logout
 *   - POST ?action=save_banner
 *   - POST ?action=save
 *   - POST ?action=toggle_stock
 *   - POST ?action=delete
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

function respond(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    respond([
        'success' => false,
        'message' => 'Configuração ausente. Copie config.example.php para config.php e execute install.php.',
    ], 503);
}

require_once $configPath;

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && defined('ALLOWED_ORIGINS') && is_array(ALLOWED_ORIGINS) && in_array($origin, ALLOWED_ORIGINS, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-Requested-With');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$action = (string)($_GET['action'] ?? '');
$isPublicGet = $method === 'GET' && ($action === '' || $action === 'get_banner');
if ($isPublicGet) {
    header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
} else {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}

const SESSION_COOKIE_NAME = 'wj_admin_session';
const SESSION_TTL_SECONDS = 28800; // 8 horas

function cookiePath(): string {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if ($dir === '.' || $dir === '/' || $dir === '') {
        return '/';
    }
    return rtrim($dir, '/') . '/';
}

function isHttps(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function setSessionCookie(string $token, int $expiresTs): void {
    setcookie(SESSION_COOKIE_NAME, $token, [
        'expires' => $expiresTs,
        'path' => cookiePath(),
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

function clearSessionCookie(): void {
    setcookie(SESSION_COOKIE_NAME, '', [
        'expires' => time() - 3600,
        'path' => cookiePath(),
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

function readJsonBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        respond(['success' => false, 'message' => 'JSON inválido.'], 400);
    }
    return $data;
}

function validHttpUrl(?string $url): bool {
    if ($url === null || trim($url) === '') {
        return true;
    }
    $url = trim($url);
    if (strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

function csrfHeader(): string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    foreach ($headers as $key => $val) {
        if (strtolower((string)$key) === 'x-csrf-token') {
            return trim((string)$val);
        }
    }
    return trim((string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
}

function requireAuth(PDO $conn, bool $requireCsrf = false): array {
    $rawToken = trim((string)($_COOKIE[SESSION_COOKIE_NAME] ?? ''));
    if ($rawToken === '' || !preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
        respond(['success' => false, 'message' => 'Não autorizado.'], 401);
    }

    $tokenHash = hash('sha256', $rawToken);
    $stmt = $conn->prepare(
        'SELECT s.admin_id, s.csrf_token, a.username
         FROM admin_sessions s
         INNER JOIN admins a ON a.id = s.admin_id
         WHERE s.token_hash = :hash AND s.expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([':hash' => $tokenHash]);
    $session = $stmt->fetch();

    if (!$session) {
        clearSessionCookie();
        respond(['success' => false, 'message' => 'Sessão expirada. Faça login novamente.'], 401);
    }

    if ($requireCsrf) {
        $provided = csrfHeader();
        if ($provided === '' || !hash_equals((string)$session['csrf_token'], $provided)) {
            respond(['success' => false, 'message' => 'Token CSRF inválido. Recarregue a página.'], 403);
        }
    }

    return [
        'admin_id' => (int)$session['admin_id'],
        'username' => (string)$session['username'],
        'csrf_token' => (string)$session['csrf_token'],
    ];
}

function clientIpHash(): string {
    return hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}

function assertLoginRateLimit(PDO $conn): void {
    $ipHash = clientIpHash();
    $stmt = $conn->prepare('SELECT attempts, window_start, blocked_until FROM login_rate_limit WHERE ip_hash = :ip LIMIT 1');
    $stmt->execute([':ip' => $ipHash]);
    $row = $stmt->fetch();

    if (!$row) {
        return;
    }
    if (!empty($row['blocked_until']) && strtotime((string)$row['blocked_until']) > time()) {
        respond(['success' => false, 'message' => 'Muitas tentativas. Aguarde alguns minutos e tente novamente.'], 429);
    }
    if (time() - strtotime((string)$row['window_start']) > 900) {
        $del = $conn->prepare('DELETE FROM login_rate_limit WHERE ip_hash = :ip');
        $del->execute([':ip' => $ipHash]);
    }
}

function recordFailedLogin(PDO $conn): void {
    $ipHash = clientIpHash();
    $stmt = $conn->prepare('SELECT attempts, window_start FROM login_rate_limit WHERE ip_hash = :ip LIMIT 1');
    $stmt->execute([':ip' => $ipHash]);
    $row = $stmt->fetch();

    if (!$row || time() - strtotime((string)$row['window_start']) > 900) {
        $upsert = $conn->prepare(
            'INSERT INTO login_rate_limit (ip_hash, attempts, window_start, blocked_until)
             VALUES (:ip, 1, NOW(), NULL)
             ON DUPLICATE KEY UPDATE attempts = 1, window_start = NOW(), blocked_until = NULL'
        );
        $upsert->execute([':ip' => $ipHash]);
        return;
    }

    $attempts = (int)$row['attempts'] + 1;
    $blockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 600) : null;
    $upd = $conn->prepare('UPDATE login_rate_limit SET attempts = :attempts, blocked_until = :blocked WHERE ip_hash = :ip');
    $upd->execute([':attempts' => $attempts, ':blocked' => $blockedUntil, ':ip' => $ipHash]);
}

function clearFailedLogin(PDO $conn): void {
    $stmt = $conn->prepare('DELETE FROM login_rate_limit WHERE ip_hash = :ip');
    $stmt->execute([':ip' => clientIpHash()]);
}

$placeholders = ['SEU_HOST_MYSQL', 'SEU_BANCO', 'SEU_USUARIO', 'SUA_SENHA_MYSQL', 'SUA_NOVA_SENHA'];
if (
    in_array(DB_HOST, $placeholders, true) ||
    in_array(DB_NAME, $placeholders, true) ||
    in_array(DB_USER, $placeholders, true) ||
    in_array(DB_PASS, $placeholders, true)
) {
    respond(['success' => false, 'message' => 'Banco de dados ainda não configurado. Preencha config.php no servidor.'], 503);
}

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $conn = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    respond(['success' => false, 'message' => 'Não foi possível conectar ao banco de dados.'], 500);
}

// Limpeza eventual de sessões e bloqueios expirados (sem executar DDL).
if (random_int(1, 20) === 1) {
    try {
        $conn->exec('DELETE FROM admin_sessions WHERE expires_at <= NOW()');
        $conn->exec('DELETE FROM login_rate_limit WHERE window_start < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    } catch (PDOException $e) {
        // Ignora caso o instalador ainda não tenha criado as tabelas.
    }
}

$input = in_array($method, ['POST', 'PUT', 'PATCH'], true) ? readJsonBody() : [];

// Catálogo público
if ($method === 'GET' && $action === '') {
    try {
        $stmt = $conn->query(
            'SELECT id, name, description, price, promo_price, category, image_url, in_stock, is_featured, sort_order
             FROM products
             ORDER BY is_featured DESC, sort_order ASC, id DESC'
        );
        echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            respond(['success' => false, 'message' => 'Banco de dados não inicializado. Execute install.php primeiro.'], 503);
        }
        respond(['success' => false, 'message' => 'Erro ao consultar produtos.'], 500);
    }
}

// Banner público
if ($method === 'GET' && $action === 'get_banner') {
    try {
        $rows = $conn->query('SELECT `key`, `value` FROM banner_settings')->fetchAll();
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            respond([
                'success' => true,
                'data' => [
                    'banner_urls' => [],
                    'banner_interval' => 5000,
                ],
            ]);
        }
        respond(['success' => false, 'message' => 'Erro ao consultar banner.'], 500);
    }

    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['key']] = $row['value'];
    }

    $urls = json_decode((string)($settings['banner_urls'] ?? '[]'), true);
    if (!is_array($urls)) {
        $urls = [];
    }
    $urls = array_values(array_filter($urls, fn($u): bool => is_string($u) && trim($u) !== '' && validHttpUrl($u)));

    respond([
        'success' => true,
        'data' => [
            'banner_urls' => $urls,
            'banner_interval' => max(1000, min(60000, (int)($settings['banner_interval'] ?? 5000))),
        ],
    ]);
}

// Verificação de sessão administrativa
if ($method === 'GET' && $action === 'session') {
    $auth = requireAuth($conn, false);
    respond([
        'success' => true,
        'username' => $auth['username'],
        'csrf_token' => $auth['csrf_token'],
    ]);
}

// Login administrativo
if ($method === 'POST' && $action === 'login') {
    try {
        $adminCount = (int)$conn->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($adminCount === 0) {
            respond(['success' => false, 'message' => 'Nenhum administrador configurado. Execute install.php primeiro.'], 503);
        }
    } catch (PDOException $e) {
        respond(['success' => false, 'message' => 'Sistema ainda não instalado. Execute install.php primeiro.'], 503);
    }

    assertLoginRateLimit($conn);

    $username = trim((string)($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');
    if ($username === '' || $password === '') {
        respond(['success' => false, 'message' => 'Informe usuário e senha.'], 422);
    }

    $stmt = $conn->prepare('SELECT id, username, password_hash FROM admins WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
        recordFailedLogin($conn);
        usleep(350000);
        respond(['success' => false, 'message' => 'Credenciais inválidas.'], 401);
    }

    clearFailedLogin($conn);
    $conn->prepare('DELETE FROM admin_sessions WHERE admin_id = :id OR expires_at <= NOW()')->execute([':id' => $admin['id']]);

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $csrfToken = bin2hex(random_bytes(32));
    $expiresTs = time() + SESSION_TTL_SECONDS;
    $expiresAt = date('Y-m-d H:i:s', $expiresTs);

    $insert = $conn->prepare(
        'INSERT INTO admin_sessions (token_hash, admin_id, csrf_token, expires_at)
         VALUES (:hash, :admin, :csrf, :expires)'
    );
    $insert->execute([
        ':hash' => $tokenHash,
        ':admin' => $admin['id'],
        ':csrf' => $csrfToken,
        ':expires' => $expiresAt,
    ]);

    setSessionCookie($rawToken, $expiresTs);
    respond([
        'success' => true,
        'username' => (string)$admin['username'],
        'csrf_token' => $csrfToken,
    ]);
}

// Logout administrativo
if ($method === 'POST' && $action === 'logout') {
    $rawToken = trim((string)($_COOKIE[SESSION_COOKIE_NAME] ?? ''));
    if ($rawToken !== '' && preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
        $tokenHash = hash('sha256', $rawToken);
        $stmt = $conn->prepare('SELECT csrf_token FROM admin_sessions WHERE token_hash = :hash LIMIT 1');
        $stmt->execute([':hash' => $tokenHash]);
        $storedCsrf = $stmt->fetchColumn();
        if ($storedCsrf) {
            $provided = csrfHeader();
            if ($provided === '' || !hash_equals((string)$storedCsrf, $provided)) {
                respond(['success' => false, 'message' => 'Token CSRF inválido.'], 403);
            }
            $del = $conn->prepare('DELETE FROM admin_sessions WHERE token_hash = :hash');
            $del->execute([':hash' => $tokenHash]);
        }
    }
    clearSessionCookie();
    respond(['success' => true]);
}

// Salvar configurações de banner
if ($method === 'POST' && $action === 'save_banner') {
    requireAuth($conn, true);

    $urls = $input['banner_urls'] ?? [];
    if (!is_array($urls)) {
        respond(['success' => false, 'message' => 'Lista de banners inválida.'], 422);
    }

    $urls = array_slice(
        array_values(array_unique(array_filter(array_map(fn($u): string => trim((string)$u), $urls)))),
        0,
        6
    );
    foreach ($urls as $url) {
        if (!validHttpUrl($url)) {
            respond(['success' => false, 'message' => 'Uma das URLs do banner é inválida.'], 422);
        }
    }

    $interval = (int)($input['banner_interval'] ?? 5000);
    $interval = max(1000, min(60000, $interval));
    $jsonUrls = json_encode($urls, JSON_UNESCAPED_SLASHES);

    $stmt = $conn->prepare(
        "INSERT INTO banner_settings (`key`, `value`) VALUES ('banner_urls', :urls), ('banner_interval', :interval)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)"
    );
    $stmt->execute([':urls' => $jsonUrls, ':interval' => (string)$interval]);
    respond([
        'success' => true,
        'message' => 'Banner atualizado com sucesso.',
        'data' => [
            'banner_urls' => $urls,
            'banner_interval' => $interval,
        ],
    ]);
}

// Criar ou atualizar produto
if ($method === 'POST' && $action === 'save') {
    requireAuth($conn, true);

    $id = isset($input['id']) && $input['id'] !== '' ? filter_var($input['id'], FILTER_VALIDATE_INT) : null;
    if ($id === false) {
        respond(['success' => false, 'message' => 'ID do produto inválido.'], 422);
    }

    $name = trim((string)($input['name'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $category = trim((string)($input['category'] ?? ''));
    $imageUrl = trim((string)($input['image_url'] ?? ''));
    $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $promoRaw = $input['promo_price'] ?? null;
    $promoPrice = ($promoRaw === '' || $promoRaw === null) ? null : filter_var($promoRaw, FILTER_VALIDATE_FLOAT);
    $inStock = !empty($input['in_stock']) ? 1 : 0;
    $isFeatured = !empty($input['is_featured']) ? 1 : 0;
    $sortOrder = isset($input['sort_order']) && $input['sort_order'] !== ''
        ? max(-9999, min(9999, (int)$input['sort_order']))
        : 0;

    if ($name === '' || mb_strlen($name) > 120) {
        respond(['success' => false, 'message' => 'Informe um nome válido de até 120 caracteres.'], 422);
    }
    if (mb_strlen($description) > 1000) {
        respond(['success' => false, 'message' => 'A descrição pode ter no máximo 1000 caracteres.'], 422);
    }
    if ($category === '' || mb_strlen($category) > 80) {
        respond(['success' => false, 'message' => 'Informe uma categoria válida de até 80 caracteres.'], 422);
    }
    if ($price === false || $price <= 0 || $price > 999999.99) {
        respond(['success' => false, 'message' => 'Informe um preço maior que zero.'], 422);
    }
    if ($promoPrice !== null && ($promoPrice === false || $promoPrice <= 0 || $promoPrice >= $price)) {
        respond(['success' => false, 'message' => 'O preço promocional deve ser maior que zero e menor que o preço normal.'], 422);
    }
    if (!validHttpUrl($imageUrl)) {
        respond(['success' => false, 'message' => 'A URL da imagem deve começar com http:// ou https:// (máx. 500 caracteres).'], 422);
    }

    $params = [
        ':name' => $name,
        ':description' => $description,
        ':price' => number_format((float)$price, 2, '.', ''),
        ':promo_price' => $promoPrice === null ? null : number_format((float)$promoPrice, 2, '.', ''),
        ':category' => $category,
        ':image_url' => $imageUrl,
        ':in_stock' => $inStock,
        ':is_featured' => $isFeatured,
        ':sort_order' => $sortOrder,
    ];

    if ($id) {
        $params[':id'] = $id;
        $stmt = $conn->prepare(
            'UPDATE products
             SET name = :name, description = :description, price = :price, promo_price = :promo_price,
                 category = :category, image_url = :image_url, in_stock = :in_stock,
                 is_featured = :is_featured, sort_order = :sort_order
             WHERE id = :id'
        );
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO products (name, description, price, promo_price, category, image_url, in_stock, is_featured, sort_order)
             VALUES (:name, :description, :price, :promo_price, :category, :image_url, :in_stock, :is_featured, :sort_order)'
        );
    }
    $stmt->execute($params);
    respond(['success' => true, 'message' => 'Produto salvo com sucesso.']);
}

// Alternar disponibilidade rapidamente
if ($method === 'POST' && $action === 'toggle_stock') {
    requireAuth($conn, true);

    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) {
        respond(['success' => false, 'message' => 'Produto inválido.'], 422);
    }

    $stmt = $conn->prepare('SELECT in_stock FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $current = $stmt->fetchColumn();
    if ($current === false) {
        respond(['success' => false, 'message' => 'Produto não encontrado.'], 404);
    }

    $next = ((int)$current === 1) ? 0 : 1;
    $upd = $conn->prepare('UPDATE products SET in_stock = :stock WHERE id = :id');
    $upd->execute([':stock' => $next, ':id' => $id]);

    respond([
        'success' => true,
        'in_stock' => $next,
        'message' => $next === 1 ? 'Produto marcado como disponível.' : 'Produto marcado como indisponível.',
    ]);
}

// Excluir produto
if ($method === 'POST' && $action === 'delete') {
    requireAuth($conn, true);

    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) {
        respond(['success' => false, 'message' => 'Produto inválido.'], 422);
    }

    $stmt = $conn->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    respond(['success' => true, 'message' => 'Produto excluído.']);
}

respond(['success' => false, 'message' => 'Rota não encontrada.'], 404);
