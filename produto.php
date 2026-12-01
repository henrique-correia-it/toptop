<?php
include __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/brand.php';
require_once __DIR__ . '/config/url_helpers.php';

$currency_symbol = (string)brand('currency_symbol', '€');
$currency_symbol_esc = htmlspecialchars($currency_symbol, ENT_QUOTES, 'UTF-8');

// --- PASSO A: Funções e Lógica de Dados (MOVIDO PARA O TOPO) ---
// Extrai o caminho do URL e o ID
$url_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$slug_url = basename($url_path);
$partes_slug = explode('-', $slug_url);
$produto_id = (int)end($partes_slug);

$produto = null;
if ($produto_id > 0) {
    $stmt = $conn->prepare("SELECT p.*, (SELECT SUM(pv.quantidade) FROM produto_variacoes pv WHERE pv.produto_id = p.id) as stock_total FROM produtos p WHERE p.id = ? AND p.ativo = 1");
    $stmt->bind_param("i", $produto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $produto = $result->fetch_assoc();
    $stmt->close();
}

// --- PASSO B: Definir Título, Meta Description, Canonical e Open Graph de Produto ---
if ($produto) {
    $slug_produto = criar_slug($produto['nome'] . '-' . $produto['id']);
    if ($slug_url !== $slug_produto) {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        // Remove parâmetro interno 'slug' vindo do rewrite do .htaccess
        parse_str($qs, $qs_arr);
        unset($qs_arr['slug']);
        $redirect_target = '/produto/' . $slug_produto . (!empty($qs_arr) ? '?' . http_build_query($qs_arr) : '');
        header('Location: ' . $redirect_target, true, 301);
        exit;
    }
    $canonical_url = '/produto/' . $slug_produto;
    $preco_normal = (float)$produto['preco'];
    $preco_promo  = !empty($produto['preco_promocional']) ? (float)$produto['preco_promocional'] : 0.0;
    $em_promocao  = ($preco_promo > 0 && $preco_promo < $preco_normal);
    $preco_seo    = $em_promocao ? $preco_promo : $preco_normal;
    $preco_seo_fmt = number_format($preco_seo, 2, '.', '');
    $stock_para_js = (int)($produto['stock_total'] ?? 0);

    $titulo_pagina = $produto['nome'];
    $desc_limpa = trim(preg_replace('/\s+/', ' ', strip_tags((string)($produto['descricao'] ?? ''))));
    if ($desc_limpa !== '') {
        $descricao_pagina = $desc_limpa;
    } else {
        $descricao_pagina = 'Compra ' . $produto['nome'] . ' na ' . brand('name') . ' por ' . $currency_symbol . number_format($preco_seo, 2, ',', '.') . '. Envio rápido e entrega garantida.';
    }

    $head_extra  = '    <meta property="product:price:amount" content="' . $preco_seo_fmt . '">' . "\n";
    $head_extra .= '    <meta property="product:price:currency" content="' . htmlspecialchars((string)brand('currency', 'EUR'), ENT_QUOTES, 'UTF-8') . '">' . "\n";
    $head_extra .= '    <meta property="product:availability" content="' . ($stock_para_js > 0 ? 'in stock' : 'out of stock') . '">' . "\n";
    $head_extra .= '    <meta property="product:brand" content="' . htmlspecialchars((string)brand('name'), ENT_QUOTES, 'UTF-8') . '">' . "\n";
} else {
    http_response_code(404);
    $noindex = true;
    $titulo_pagina = "Produto não encontrado";
}

// --- PASSO C: Só AGORA incluímos o header ---
include __DIR__ . '/templates/header.php';

if (!$produto) {
    echo '<main class="pagina-produto-detalhe pagina-produto-detalhe--nao-encontrado">';
    echo ui_empty_state('Ups! O produto que procura não foi encontrado.', [
        'cta_label' => 'Voltar aos produtos',
        'cta_href'  => '/produtos',
    ]);
    echo '</main>';
    include __DIR__ . '/templates/footer.php';
    exit;
}

$imagens = [];
$foto_principal_segura = !empty($produto['foto_principal']) ? (string)$produto['foto_principal'] : 'default.jpg';
$stmt_img = $conn->prepare("SELECT nome_ficheiro FROM produto_imagens WHERE produto_id = ? ORDER BY FIELD(nome_ficheiro, ?) DESC, id ASC");
$stmt_img->bind_param("is", $produto['id'], $foto_principal_segura);
$stmt_img->execute();
$result_img = $stmt_img->get_result();
while($img_row = $result_img->fetch_assoc()){
    if (!empty($img_row['nome_ficheiro'])) {
        $imagens[] = $img_row['nome_ficheiro'];
    }
}
$stmt_img->close();
$fotos_json = htmlspecialchars(json_encode($imagens), ENT_QUOTES, 'UTF-8');
$atributos_json_html = htmlspecialchars((string)($produto['atributos'] ?? '{}'), ENT_QUOTES, 'UTF-8');

// Capturamos todos os parâmetros GET para passar ao JavaScript
$filtros_url = [];
$query_string = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
if ($query_string) {
    parse_str($query_string, $params);
    $filtros_url = $params;
}
$filtros_url_json = htmlspecialchars(json_encode($filtros_url), ENT_QUOTES, 'UTF-8');
?>

<main class="pagina-produto-detalhe"
    data-id="<?php echo $produto['id']; ?>" data-slug="<?php echo $slug_produto; ?>" data-categoria="<?php echo htmlspecialchars((string)($produto['categoria'] ?? '')); ?>"
    data-referencia="<?php echo htmlspecialchars((string)($produto['referencia'] ?? '')); ?>" data-nome="<?php echo htmlspecialchars((string)($produto['nome'] ?? '')); ?>"
    data-preco="<?php echo $produto['preco']; ?>" data-descricao="<?php echo htmlspecialchars((string)($produto['descricao'] ?? '')); ?>"
    data-fotos='<?php echo $fotos_json; ?>' data-preco-promocional="<?php echo $produto['preco_promocional'] ?? ''; ?>"
    data-atributos='<?php echo $atributos_json_html; ?>' data-quantidade="<?php echo $stock_para_js; ?>"
    data-guia-tamanho-id="<?php echo $produto['guia_tamanho_id'] ?? ''; ?>"
    data-peso="<?php echo $produto['peso_gramas'] ?? 0; ?>"
    data-filtros-url='<?php echo $filtros_url_json; ?>'>

    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="/">Início</a>
        <span class="separador" aria-hidden="true">/</span>
        <a href="/produtos">Produtos</a>
        <?php if (!empty($produto['categoria'])): ?>
            <span class="separador" aria-hidden="true">/</span>
            <a href="/produtos?categorias%5B%5D=<?php echo rawurlencode((string)$produto['categoria']); ?>"><?php echo htmlspecialchars((string)$produto['categoria'], ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endif; ?>
        <span class="separador" aria-hidden="true">/</span>
        <span class="atual" aria-current="page"><?php echo htmlspecialchars((string)($produto['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
    </nav>

    <div class="produto-detalhe-container">
        <div class="modal-galeria">
            <div class="zoom-container">
                <div class="image-loading-spinner"></div>
                <img id="modalImagemPrincipal" src="/public/images/<?php echo rawurlencode($imagens[0] ?? $foto_principal_segura); ?>" alt="<?php echo htmlspecialchars((string)($produto['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" fetchpriority="high">
            </div>
            <div id="modalThumbnails" class="modal-thumbnails">
                </div>
        </div>

        <div class="modal-info">
            <div class="produto-info-head">
                <h1 id="modalNome"><?php echo htmlspecialchars((string)($produto['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h1>
                <button type="button" id="partilharProdutoBtn" class="ui-btn ui-btn--ghost btn-partilhar-produto" title="Partilhar produto" aria-label="Partilhar produto">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="18" cy="5" r="3"></circle>
                        <circle cx="6" cy="12" r="3"></circle>
                        <circle cx="18" cy="19" r="3"></circle>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                    </svg>
                </button>
            </div>
            <p id="modalPreco"><?php if ($em_promocao): ?><del><?php echo $currency_symbol_esc . number_format($preco_normal, 2, ',', '.'); ?></del> <strong><?php echo $currency_symbol_esc . number_format($preco_promo, 2, ',', '.'); ?></strong><?php else: ?><?php echo $currency_symbol_esc . number_format($preco_seo, 2, ',', '.'); ?><?php endif; ?></p>
            <div class="produto-meta-info">
                <span id="meta-referencia" class="meta-item" style="display: none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                    <span class="meta-texto"></span>
                </span>
                <span id="meta-stock" class="meta-item" style="display: none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                    <span class="meta-texto"></span>
                </span>
            </div>
            
            <div class="detalhes-produto-acordeao">
                <div class="acordeao-item">
                    <button type="button" class="acordeao-header" aria-expanded="false">Descrição</button>
                    <div class="acordeao-conteudo">
                        <p id="modalDescricao"><?php echo nl2br(htmlspecialchars((string)($produto['descricao'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
                    </div>
                </div>
            </div>
            <div class="bloco-acoes-compra">
                <div id="variacoesContainer" class="variacoes-container"></div>

                <div class="modal-acoes-principais">
                    <div class="seletor-quantidade" >
                        <label for="modalQuantidade">Quantidade:</label>
                        <?php echo ui_qty_stepper(1, ['variant' => 'product', 'id' => 'modalQuantidade', 'min' => 1, 'max' => 10]); ?>
                    </div>
                    <?php echo ui_button('A carregar...', ['id' => 'adicionarCarrinhoBtn', 'variant' => 'primary', 'full' => true, 'disabled' => true]); ?>
                </div>
            </div>
        </div>
    </div>

    <div id="produtosRelacionadosContainer" class="produtos-relacionados-container"></div>
<?php
$imagens_ld = array_values(array_map(
    fn($img) => brand_url('/public/images/' . rawurlencode((string)$img)),
    !empty($imagens) ? $imagens : [$foto_principal_segura]
));
$url_canonica_abs = brand_url('/produto/' . $slug_produto);

$product_ld = [
    '@type' => 'Product',
    'name' => $produto['nome'],
    'image' => $imagens_ld,
    'description' => $descricao_pagina,
    'sku' => (string)($produto['referencia'] ?? ''),
    'brand' => [
        '@type' => 'Brand',
        'name' => (string)brand('name'),
    ],
    'offers' => [
        '@type' => 'Offer',
        'url' => $url_canonica_abs,
        'priceCurrency' => (string)brand('currency', 'EUR'),
        'price' => $preco_seo_fmt,
        'itemCondition' => 'https://schema.org/NewCondition',
        'availability' => ($stock_para_js > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'seller' => [
            '@type' => 'Organization',
            'name' => (string)brand('name'),
        ],
    ],
];
if (!empty($produto['categoria'])) {
    $product_ld['category'] = $produto['categoria'];
}

$breadcrumb_items = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => brand_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Produtos', 'item' => brand_url('/produtos')],
];
$pos = 3;
if (!empty($produto['categoria'])) {
    $breadcrumb_items[] = [
        '@type' => 'ListItem',
        'position' => $pos++,
        'name' => $produto['categoria'],
        'item' => brand_url('/produtos?categorias%5B%5D=' . rawurlencode($produto['categoria'])),
    ];
}
$breadcrumb_items[] = [
    '@type' => 'ListItem',
    'position' => $pos,
    'name' => $produto['nome'],
    'item' => $url_canonica_abs,
];

$schema_graph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        $product_ld,
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $breadcrumb_items,
        ],
    ],
];
?>
    <script type="application/ld+json">
<?php echo json_encode($schema_graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
    </script>
</main>

<script src="/public/js/modalProduto.js?v=<?php echo isset($versao_global) ? $versao_global : (@filemtime(__DIR__ . '/public/js/modalProduto.js') ?: '1'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- LÓGICA DO ACORDEÃO DE DESCRIÇÃO ---
    document.querySelectorAll('.acordeao-header').forEach(header => {
        header.addEventListener('click', () => {
            const item = header.parentElement;
            const content = item.querySelector('.acordeao-conteudo');
            const ativo = item.classList.toggle('ativo');
            header.setAttribute('aria-expanded', ativo ? 'true' : 'false');
            if (ativo) {
                // Usa scrollHeight para obter a altura total do conteúdo
                content.style.maxHeight = content.scrollHeight + "px";
            } else {
                content.style.maxHeight = '0px';
            }
        });
    });

    // --- INICIALIZAÇÃO PRINCIPAL ---
    const produtoContainer = document.querySelector('.pagina-produto-detalhe');
    if (produtoContainer) {
        // A função `abrirModalProduto` do script `modalProduto.js` agora vai atuar
        // diretamente nos elementos da página, preenchendo os dados.
        window.abrirModalProduto(produtoContainer);
    }
});
</script>

<?php
include __DIR__ . '/templates/footer.php';
?>
