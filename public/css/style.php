<?php
header("Content-Type: text/css; charset=UTF-8");
header("Cache-Control: public, max-age=31536000, immutable");

// Versão mantida por compatibilidade (cache-busting feito via ?v= no <link> do header).
$v = isset($_GET['v']) ? preg_replace('/[^0-9]/', '', $_GET['v']) : '1';
$rawScope = $_GET['scope'] ?? 'full';
$scope = in_array($rawScope, ['public', 'admin', 'full'], true) ? $rawScope : 'full';

// Parciais exclusivamente usados no backoffice (/admin) ou por admins em modo de edição
$adminOnlyPartials = [
    'layout/_admin-layout.css'         => true,
    'components/_admin-table.css'      => true,
    'components/_admin-ui.css'         => true,
    'components/_context-menu.css'     => true,
    'components/_editable-content.css' => true,
    'pages/_gerir-atributos.css'       => true,
    'pages/_dashboard.css'             => true,
    'pages/_encomendas.css'            => true,
    'pages/_gestor-emails.css'         => true,
    'pages/_form-produto.css'          => true,
    'pages/_mensagens.css'             => true,
    'pages/_editar-admin.css'          => true,
    'pages/_portes.css'                => true,
    'pages/_admin-produtos.css'        => true,
    'pages/_gerir_categorias.css'      => true,
    'pages/_home-editor.css'           => true,
    'pages/_guia-tamanhos.css'         => true,
];

// Parciais exclusivamente usados pelo painel de programador (/dev) — isolados para futura extração
$devOnlyPartials = [
    'pages/_uso-armazenamento.css'     => true,
    'pages/_login-logs.css'            => true,
    'pages/_ver-logs.css'              => true,
    'pages/_galeria-imagens.css'       => true,
];

/* ==========================================================================
   FICHEIRO MESTRE - STOREFRONT + BACKOFFICE (BUNDLE)
   Os parciais são concatenados num ÚNICO ficheiro: 1 pedido, sem a cascata
   de @import (que era render-blocking). Todos os botões usam .ui-btn.
   ========================================================================== */

$partials = [
    // 1. Base & Tema White-Label
    'base/_variables.css',
    'theme.css',
    'base/_reset.css',
    'base/_typography.css',
    'base/_utilities.css',
    // 1.5 Biblioteca Mínima de Componentes (DESIGN.md)
    'ui/_primitives.css',
    // 2. Layout
    'layout/_main.css',
    'layout/_grid.css',
    'layout/_header.css',
    'layout/_footer.css',
    'layout/_forms.css',
    'layout/_admin-layout.css',
    // 3. Components
    'components/_close-button.css',
    'components/_product-card.css',
    'components/_modal.css',
    'components/_popup.css',
    'components/_admin-table.css',
    'components/_side-cart.css',
    'components/_back-to-top.css',
    'components/_pagination.css',
    'components/_form-components.css',
    'components/_admin-ui.css',
    'components/_quick-edit.css',
    'components/_context-menu.css',
    'components/_editable-content.css',
    'components/_switch.css',
    'components/_cart-ui.css',
    'components/_unified-cart-item.css',
    // 4. Pages
    'pages/_home.css',
    'pages/_home-editor.css',
    'pages/_products.css',
    'pages/_contact.css',
    'pages/_cart.css',
    'pages/_gerir-atributos.css',
    'pages/_dashboard.css',
    'pages/_info-page.css',
    'pages/_product-page.css',
    'pages/_encomendas.css',
    'pages/_gestor-emails.css',
    'pages/_form-produto.css',
    'pages/_mensagens.css',
    'pages/_uso-armazenamento.css',
    'pages/_guia-tamanhos.css',
    'pages/_editar-admin.css',
    'pages/_login-logs.css',
    'pages/_portes.css',
    'pages/_admin-produtos.css',
    'pages/_galeria-imagens.css',
    'pages/_gerir_categorias.css',
    'pages/_ver-logs.css',
    'pages/_estado-encomenda.css',
    'pages/_sucesso.css',
    'pages/_404.css',
    'pages/_checkout.css',
    'pages/_cliente.css',
];

$baseDir = __DIR__ . '/';
foreach ($partials as $rel) {
    if ($scope === 'public' && (isset($adminOnlyPartials[$rel]) || isset($devOnlyPartials[$rel]))) {
        continue;
    }
    if ($scope === 'admin' && isset($devOnlyPartials[$rel])) {
        continue;
    }
    $path = $baseDir . $rel;
    if (is_file($path)) {
        echo "\n/* === " . $rel . " === */\n";
        readfile($path);
    }
}
?>

/*
 * Sistema de contraste para superfícies elevadas.
 * As caixas permanecem claras e legíveis, independentemente
 * da cor global escolhida para o fundo da página.
 */
.produto,
.cart-summary-card,
.stat-card,
.nav-card,
.info-bloco,
.contacto-grid,
.cliente-card,
.form-card,
.palette-card,
.palette-preview-card,
.country-card,
.tracking-box,
.entrega-info,
.msg-item {
    border-color: var(--cor-borda-cartao);
    color: var(--cor-texto);
}
