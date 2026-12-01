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

$variacoes_map = [];
$stmt_var = $conn->prepare("SELECT id, atributos, quantidade, preco, referencia FROM produto_variacoes WHERE produto_id = ?");
$stmt_var->bind_param("i", $produto['id']);
$stmt_var->execute();
$result_var = $stmt_var->get_result();
while ($var_row = $result_var->fetch_assoc()) {
    $var_row['atributos'] = json_decode((string)($var_row['atributos'] ?? '{}'), true);
    $variacoes_map[(int)$var_row['id']] = $var_row;
}
$stmt_var->close();

$imagens_variacoes_ssr = [];
if (!empty($variacoes_map)) {
    $var_ids = array_keys($variacoes_map);
    $placeholders = implode(',', array_fill(0, count($var_ids), '?'));
    $types = str_repeat('i', count($var_ids));
    $stmt_vi = $conn->prepare("SELECT vi.variacao_id, pi.nome_ficheiro FROM variacao_imagens vi JOIN produto_imagens pi ON vi.imagem_id = pi.id WHERE vi.variacao_id IN ($placeholders)");
    $stmt_vi->bind_param($types, ...$var_ids);
    $stmt_vi->execute();
    $result_vi = $stmt_vi->get_result();
    while ($vi_row = $result_vi->fetch_assoc()) {
        $vid = (int)$vi_row['variacao_id'];
        if (isset($variacoes_map[$vid]) && !empty($vi_row['nome_ficheiro'])) {
            $variacoes_map[$vid]['imagens'][] = $vi_row['nome_ficheiro'];
            $imagens_variacoes_ssr[] = basename((string)$vi_row['nome_ficheiro']);
        }
    }
    $stmt_vi->close();
}
$variacoes_ssr = array_values($variacoes_map);
$galeria_ssr = array_values(array_unique(array_filter(array_merge($imagens, $imagens_variacoes_ssr))));
if (empty($galeria_ssr) && !empty($produto['foto_principal'])) {
    $galeria_ssr[] = (string)$produto['foto_principal'];
}

$atributos_arr = json_decode((string)($produto['atributos'] ?? '{}'), true);
$tem_atributos_ssr = is_array($atributos_arr) && count($atributos_arr) > 0;
$cta_label_ssr = $tem_atributos_ssr
    ? 'Selecione as opções'
    : ($stock_para_js > 0 ? 'Adicionar ao Carrinho' : 'Esgotado');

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

    <div class="produto-detalhe-container">
        <div class="modal-galeria">
            <div class="zoom-container">
                <div class="image-loading-spinner"></div>
                <img id="modalImagemPrincipal" src="/public/images/<?php echo rawurlencode($imagens[0] ?? $foto_principal_segura); ?>" alt="<?php echo htmlspecialchars((string)($produto['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" fetchpriority="high">
            </div>
            <div id="modalThumbnails" class="modal-thumbnails">
                <?php foreach ($galeria_ssr as $idx_img => $foto_nome):
                    $foto_url_parte = implode('/', array_map('rawurlencode', explode('/', (string)$foto_nome)));
                    $alt_thumb = htmlspecialchars((string)($produto['nome'] ?? 'Produto') . ' - imagem ' . ($idx_img + 1), ENT_QUOTES, 'UTF-8');
                    $aria_thumb = htmlspecialchars('Ver imagem ' . ($idx_img + 1) . ' de ' . (string)($produto['nome'] ?? 'Produto'), ENT_QUOTES, 'UTF-8');
                ?>
                <img src="/public/images/<?php echo $foto_url_parte; ?>" class="modal-thumbnail<?php echo $idx_img === 0 ? ' ativa' : ''; ?>" alt="<?php echo $alt_thumb; ?>" loading="lazy" tabindex="0" role="button" aria-label="<?php echo $aria_thumb; ?>" data-foto-nome="<?php echo htmlspecialchars((string)$foto_nome, ENT_QUOTES, 'UTF-8'); ?>">
                <?php endforeach; ?>
            </div>
        </div>

        <div class="modal-info">
            <h1 id="modalNome"><?php echo htmlspecialchars((string)($produto['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h1>
            <p id="modalPreco"><?php if ($em_promocao): ?><span class="preco-promocao"><del><?php echo $currency_symbol_esc . number_format($preco_normal, 2, ',', '.'); ?></del> <strong><?php echo $currency_symbol_esc . number_format($preco_promo, 2, ',', '.'); ?></strong></span><?php else: ?><?php echo $currency_symbol_esc . number_format($preco_seo, 2, ',', '.'); ?><?php endif; ?></p>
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
            
            <?php $tem_descricao = trim((string)($produto['descricao'] ?? '')) !== ''; ?>
            <div class="produto-descricao-bloco"<?php echo $tem_descricao ? '' : ' hidden'; ?>>
                <span class="produto-descricao-titulo">Descrição</span>
                <p id="modalDescricao"><?php echo nl2br(htmlspecialchars((string)($produto['descricao'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
            <div class="bloco-acoes-compra">
                <div id="variacoesContainer" class="variacoes-container"></div>

                <div class="modal-acoes-principais">
                    <div class="seletor-quantidade">
                        <?php echo ui_qty_stepper(1, ['variant' => 'product', 'id' => 'modalQuantidade', 'min' => 1, 'max' => 10]); ?>
                    </div>
                    <?php echo ui_button($cta_label_ssr, ['id' => 'adicionarCarrinhoBtn', 'variant' => 'primary', 'full' => true, 'disabled' => true]); ?>
                </div>
                <?php echo ui_button('Partilhar', [
                    'id'    => 'partilharProdutoBtn',
                    'class' => 'btn-partilhar-produto',
                    'full'  => true,
                    'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg>',
                ]); ?>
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

<script>
window.__PRODUTO_VARIACOES_SSR__ = <?php echo json_encode([
    'id' => (int)$produto['id'],
    'variacoes' => $variacoes_ssr,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
</script>
<script src="/public/js/modalProduto.js?v=<?php echo isset($versao_global) ? $versao_global : (@filemtime(__DIR__ . '/public/js/modalProduto.js') ?: '1'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
