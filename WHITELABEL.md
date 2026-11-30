# WHITELABEL.md — Guia Rápido de Lançamento White-Label

Guia prático para clonar esta base e lançar uma nova loja online em minutos, mantendo o código limpo, o design unificado e o painel `/dev` pronto para ser desativado ou migrado.

> Nota de segurança: Todos os ficheiros `*.md` são bloqueados automaticamente ao acesso HTTP pelo `.htaccess`.

---

## 1. Arquitetura White-Label (Modelo Híbrido)

A personalização de cada loja funciona em 3 camadas:

1. **Ambiente e segredos (`.env`)**: Base de dados, chaves Stripe, credenciais SMTP, `APP_URL`, `GOOGLE_SITE_VERIFICATION`, `DEV_PANEL_ENABLED` e `TRUST_CLOUDFLARE`.
2. **Identidade e tema base (`config/brand.php` + `public/css/theme.css`)**: Valores padrão da marca (nome, domínio, contactos, morada, redes, SEO, prefixo de SKU, cores, tipografia e raios).
3. **Overrides dinâmicos de Backoffice (BD)**: As tabelas `header_config`, `footer_config` e `loja_configuracoes` permitem ao administrador ajustar textos, logo e cores em tempo real no painel sem tocar em código.

O backoffice (`/admin` e `/dev`) aplica automaticamente `body.is-backoffice` em `templates/header.php`, mantendo um tema neutro e legível definido em `public/css/theme.css` independentemente das cores da loja pública.

---

## 2. Checklist para Lançar uma Nova Loja

### Passo 1 — Configurar `.env`
Copia `.env.example` para `.env` e preenche:
- **Base de dados:** `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
- **Stripe:** `STRIPE_LIVE_*` e `STRIPE_TEST_*`
- **Email SMTP:** `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USER`, `MAIL_PASS`, `MAIL_FROM_*`, `MAIL_REPLY_TO_*`, `MAIL_STORE_ADDRESS`
- **Domínio e flags:**
  - `APP_URL=https://novaloja.pt`
  - `GOOGLE_SITE_VERIFICATION=` (códigos separados por vírgula, opcional)
  - `DEV_PANEL_ENABLED=true` (ou `false` para desligar o `/dev` nesta loja)
  - `TRUST_CLOUDFLARE=false` (ativa `true` se o site estiver atrás de Cloudflare)

### Passo 2 — Configurar `config/brand.php`
Atualiza o array em `tt_brand_config()` (lido via `brand('chave')`, `brand_url('/caminho')` e exposto no frontend em `window.LOJA_BRAND`):
- **Identidade:** `name`, `legal_name`, `slug`, `locale`, `lang`, `currency`, `currency_symbol`
- **Copy e SEO base:** `tagline`, `description`, `home_description`, `about_fallback`, `google_site_verifications`
- **Assets fallback:** `logo_fallback`, `favicon`
- **Contactos e Email:** `email`, `noreply_email`, `mail_host`, `phone_display`, `phone_raw`
- **Morada e Mapa:** `address.street`, `address.street_lines`, `address.postal_code`, `address.city`, `address.pickup_label`, `map_embed_url`
- **Redes Sociais:** `social.whatsapp`, `social.instagram`, `social.facebook`
- **Operação:** `sku_prefix`, `shipping_free_defaults` (`country`, `cp_min`, `cp_max`)

### Passo 3 — Personalizar `public/css/theme.css` (e Fontes)
Em `public/css/theme.css`, ajusta apenas o bloco `:root` (não é necessário alterar nenhum CSS de página nem tocar em `body.is-backoffice`):
- **Superfícies e texto:** `--cor-fundo-pagina`, `--cor-texto`, `--cor-texto-pagina`, `--cor-texto-pagina-suave`, `--cor-superficie-cartao`, `--cor-borda-cartao`
- **Acento e CTA primário:** `--cor-accent`, `--cor-accent-soft`, `--cor-cta-bg`, `--cor-cta-hover`, `--cor-cta-texto`
- **Tipografia e formas:** `--font-sans`, `--font-serif`, `--font-display`, `--radius-btn`, `--radius-card`, `--radius-input`

Se mudares de fontes Google, atualiza também o `<link>` em `templates/header.php` (linha 117).

### Passo 4 — Assets, `.htaccess` e Cache-Busting
- Substitui o logo e favicon em `public/assets/` (e garante que `logo_fallback`/`favicon` em `config/brand.php` apontam para esses ficheiros).
- Atualiza o domínio canónico e regras HTTPS em `.htaccess` (linhas 48–65).
- Incrementa o número de versão em `config/versao_site.php` sempre que alterares CSS ou JS.

### Passo 5 — Base de Dados Inicial
- Limpa dados da loja anterior (`produtos`, `encomendas`, `clientes`, `carrinhos_abandonados`, logs) ou importa o seed limpo.
- Cria a conta inicial de `superadmin` e revê portes (`portes_pais`), categorias e templates de email em `/admin`.

---

## 3. Isolamento e Futura Migração do Painel `/dev`

A área de programador está isolada para poder ser extraída para um hub central sem quebrar a loja nem o `/admin`:

- **Sem dependências de entrada:** Nenhum ficheiro público ou de `/admin` faz `require`/`include` de `dev/`.
- **Desativação imediata via `.env`:** Definir `DEV_PANEL_ENABLED=false` bloqueia todas as páginas e endpoints de `/dev` (`require_developer()` em `config/auth.php`), esconde links em `templates/header.php` / `templates/footer.php` e serve CSS sem `$devOnlyPartials` (`scope=admin` em `public/css/style.php`).
- **CSS separado:** Os estilos exclusivos de `/dev` estão isolados em `$devOnlyPartials` dentro de `public/css/style.php`.

Quando migrares `/dev` para outro sítio, basta definir `DEV_PANEL_ENABLED=false` ou remover a pasta `dev/` e as entradas `$devOnlyPartials`.

---

## 4. Verificação Rápida Pós-Configuração

1. Abrir a homepage (`/`), catálogo (`/produtos`), ficha de produto (`/produto/...`), carrinho (`/carrinho`), checkout (`/checkout`) e validar cores, fontes, botões `.ui-btn` e partilha (`window.LOJA_BRAND`).
2. Confirmar `/contacto`, `/envios`, `/trocas` e `/404` com os novos textos/contactos de `config/brand.php`.
3. Entrar em `/admin` e confirmar que `body.is-backoffice` mantém a interface neutra e legível.
4. Testar `DEV_PANEL_ENABLED=false` se o painel `/dev` não se destinar a ficar ativo nessa loja.
5. Fazer hard-refresh (ou confirmar `?v=` em `config/versao_site.php`) e enviar um pedido de teste em modo Stripe Test antes de abrir para tráfego real.
