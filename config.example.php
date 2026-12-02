<?php
/**
 * Modelo de configuração do sistema — WJ CandyMania Gourmet.
 *
 * INSTRUÇÕES:
 * 1. Copie este arquivo para `config.php` no servidor (ou ambiente local).
 * 2. Preencha as credenciais do banco de dados MySQL e os dados da loja.
 * 3. Nunca envie o arquivo `config.php` preenchido para repositórios públicos.
 */

// Banco de dados MySQL
define('DB_HOST', 'SEU_HOST_MYSQL');
define('DB_NAME', 'SEU_BANCO');
define('DB_USER', 'SEU_USUARIO');
define('DB_PASS', 'SUA_SENHA_MYSQL');

// Credenciais iniciais usadas apenas pelo instalador (`install.php`) quando não há admin cadastrado.
define('ADMIN_SEED_USERNAME', 'admin');
define('ADMIN_SEED_PASSWORD', 'TROQUE_POR_UMA_SENHA_FORTE');

// Dados públicos da loja
define('STORE_NAME', 'WJ CandyMania Gourmet');
define('STORE_WHATSAPP', '5598900000000'); // DDI + DDD + número, somente dígitos
define('STORE_WHATSAPP_DISPLAY', '(98) 90000-0000');
define('STORE_CITY', 'São Luís, Maranhão — MA');
define('STORE_HOURS', 'Seg – Sáb: 9h às 21h | Dom: 10h às 20h');
define('SITE_URL', 'https://wj-menu.page.gd/');
define('OG_IMAGE_URL', ''); // Opcional: URL absoluta (https://...) da imagem de prévia para redes sociais

// Caso no futuro você separe front-end e API em domínios distintos, liste os domínios autorizados aqui.
define('ALLOWED_ORIGINS', []);
