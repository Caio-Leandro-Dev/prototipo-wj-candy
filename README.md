# WJ CandyMania Gourmet — Cardápio Digital

Protótipo de loja e cardápio digital para a **WJ CandyMania Gourmet** (sorvetes, picolés, potes gourmet e açaí em São Luís - MA), com carrinho persistente, envio de pedido estruturado via WhatsApp e painel administrativo separado.

---

## Funcionalidades

### Loja Pública (`index.php`)
- **Renderização inicial no servidor (SSR) com hidratação em JS:** o catálogo já é entregue no HTML para carregamento rápido e indexação, com fallback automático via `api.php`.
- **Carrossel de banners (16:9):** até 6 imagens configuráveis no painel, pausa automática ao interagir e transição suave.
- **Filtros e busca sem acentos:** categorias geradas dinamicamente a partir dos produtos cadastrados e busca tolerante a acentuação.
- **Preços promocionais e destaques:** validação de preço promocional menor que o normal, selo de destaque e indicação de indisponibilidade.
- **URL compartilhável por produto:** ao abrir os detalhes de um item, a URL recebe `?produto=ID` e o botão Voltar do navegador fecha o modal.
- **Carrinho persistente:** salva apenas `id` e `qty` no `localStorage` e sincroniza preços e estoque com o catálogo atual.
- **Checkout para WhatsApp:** coleta nome, entrega ou retirada, endereço, forma de pagamento, troco e observações, lembrando os dados do cliente para pedidos seguintes.
- **Acessibilidade:** modais com `role="dialog"`, fechamento via `Esc` ou clique fora e gerenciamento de foco por teclado.

### Painel Administrativo (`admin.php`)
- **Entrada dedicada (`admin.php`):** código administrativo isolado da loja pública.
- **Autenticação segura:** senha protegida com `password_hash`, cookie de sessão `HttpOnly` + `SameSite=Strict`, hash SHA-256 do token no banco, proteção CSRF via `X-CSRF-Token` e limite de tentativas por IP.
- **Gerenciamento de banner:** adição/remoção individual de até 6 URLs, intervalo configurável e pré-visualização em tempo real na proporção `16:9`.
- **CRUD de produtos:** criação, edição, ordenação (`sort_order`), alternância rápida de disponibilidade em estoque, filtro na tabela e exclusão com diálogo de confirmação.

---

## Segurança e Boas Práticas Aplicadas

- **Zero credenciais versionadas:** `config.php` fica fora do controle de versão via `.gitignore`; apenas `config.example.php` vai para o repositório.
- **Consultas SQL preparadas (PDO):** todos os comandos utilizam *prepared statements* com `ATTR_EMULATE_PREPARES => false`.
- **Separação entre instalação e execução:** a criação de tabelas e o cadastro do primeiro administrador acontecem exclusivamente em `install.php` / `database/schema.sql`, sem DDL em tempo de requisição na API.
- **CSP e cabeçalhos HTTP:** `.htaccess` bloqueia arquivos sensíveis (`config.php`, `*.sql`, `*.md`) e aplica `Content-Security-Policy` (`script-src 'self'`), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` e `Permissions-Policy`.
- **Sem frameworks pesados de runtime:** CSS puro responsivo em `assets/css/styles.css` e ícones SVG inline em `assets/js/icons.js`, eliminando CDNs externos de CSS/ícones.

---

## Tecnologias Utilizadas

- **Back-end:** PHP 8+ e MySQL / MariaDB (PDO)
- **Front-end:** HTML5, CSS3 e JavaScript Vanilla (ES6+)
- **Servidor Web:** Apache (`.htaccess`)

---

## Estrutura de Pastas

```text
.
├── .gitignore
├── .htaccess
├── README.md
├── admin.php               # Painel administrativo dedicado
├── api.php                 # API REST (catálogo público e rotas autenticadas)
├── config.example.php      # Modelo de configuração (copiar para config.php)
├── index.php               # Loja pública (SSR + hidratação)
├── install.php             # Instalador único de tabelas e admin inicial
├── robots.txt
├── assets/
│   ├── css/
│   │   └── styles.css      # Estilos responsivos da loja, admin e instalador
│   ├── img/
│   │   └── favicon.svg     # Ícone da loja
│   └── js/
│       ├── admin.js        # Lógica do painel administrativo
│       ├── app.js          # Lógica da loja, carrinho, modais e checkout
│       └── icons.js        # Biblioteca local de ícones SVG
└── database/
    └── schema.sql          # Estrutura oficial das tabelas MySQL
```

---

## Como Instalar e Rodar

1. **Clone o repositório** para a pasta do servidor web (Apache + PHP 8+ + MySQL):
   ```bash
   git clone <url-do-seu-repositorio>
   cd "Prototipo wj-candy"
   ```
2. **Crie o arquivo de configuração local:**
   - Copie `config.example.php` para `config.php`.
   - Preencha `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASS`.
   - Defina `ADMIN_SEED_USERNAME` e uma senha forte em `ADMIN_SEED_PASSWORD` (mínimo de 10 caracteres).
   - Atualize `STORE_WHATSAPP`, `STORE_WHATSAPP_DISPLAY`, `STORE_CITY`, `STORE_HOURS` e `SITE_URL`.
3. **Execute o instalador:**
   - Acesse `http://seu-dominio/install.php` no navegador.
   - Opcionalmente mantenha marcada a opção para inserir 6 produtos de exemplo e clique em **Executar instalação**.
   - *(Alternativa manual: importe `database/schema.sql` diretamente no MySQL.)*
4. **Remova o instalador em produção:**
   - Após concluir, exclua `install.php` do servidor por segurança.
5. **Acesse a loja e o painel:**
   - Loja pública: `index.php`
   - Painel administrativo: `admin.php`

---

## Personalização

Todas as informações principais da marca ficam centralizadas em `config.php` (baseado em `config.example.php`):

| Constante | Descrição |
| --- | --- |
| `STORE_NAME` | Nome exibido no título, cabeçalho, rodapé e mensagem do WhatsApp |
| `STORE_WHATSAPP` | Número de destino do pedido (`DDI + DDD + número`, somente dígitos) |
| `STORE_WHATSAPP_DISPLAY` | Telefone formatado exibido no rodapé |
| `STORE_CITY` | Cidade/região exibida no rodapé e nos dados estruturados (`IceCreamShop`) |
| `STORE_HOURS` | Horário de funcionamento exibido no rodapé |
| `SITE_URL` | URL canônica usada em SEO e Open Graph (`og:url`) |
| `OG_IMAGE_URL` | URL absoluta opcional da imagem de prévia ao compartilhar links |

---

## Próximos Passos Sugeridos

- Variações e adicionais por produto (sabores, tamanhos e coberturas).
- Controle automático de loja aberta/fechada conforme horário configurado.
- Cálculo de taxa de entrega por bairro e valor mínimo de pedido.
- Registro de pedidos no banco antes do redirecionamento para o WhatsApp.
