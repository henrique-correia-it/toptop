<?php
// Inclui o header da página
// A variável $versao_global é definida dentro do header.php
require_once __DIR__ . '/config/brand.php';
$titulo_pagina = "Página Inicial";
$descricao_pagina = (string)brand('home_description');
require_once __DIR__ . '/config/url_helpers.php';
require_once __DIR__ . '/config/formatters.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/header_functions.php';

$_logo_path = getHeaderLogo((string)brand('logo_fallback', '/public/assets/logo1_branco.jpg'));
$_logo_url = preg_match('#^https?://#i', $_logo_path)
    ? $_logo_path
    : brand_url($_logo_path);

$_ld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebSite',
            '@id' => brand_url('/#website'),
            'url' => brand_url('/'),
            'name' => (string)brand('name'),
            'description' => $descricao_pagina,
            'inLanguage' => str_replace('_', '-', (string)brand('locale', 'pt_PT')),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => brand_url('/produtos?q={search_term_string}')],
                'query-input' => 'required name=search_term_string',
            ],
        ],
        [
            '@type' => 'Organization',
            '@id' => brand_url('/#organization'),
            'name' => (string)brand('name'),
            'url' => brand_url('/'),
            'logo' => ['@type' => 'ImageObject', 'url' => $_logo_url],
            'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer service', 'url' => brand_url('/contacto')],
        ],
    ],
];
$head_extra = '<script type="application/ld+json">' . json_encode($_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';

include 'templates/header.php';
$isGlobalEditMode = $isAdminHeader ?? false;
$homeEditClass = $isGlobalEditMode ? 'home-editable' : '';
$portesGratisHome = number_format(
    $portes_gratis_minimo,
    (float)(int)$portes_gratis_minimo === (float)$portes_gratis_minimo ? 0 : 2,
    ',',
    '.'
);

// Buscar categorias visíveis (com foto de capa)
$cats_r = $conn->query("SELECT id, nome, foto_capa, foto_posicao, foto_zoom, foto_mobile_posicao, foto_mobile_zoom FROM categorias WHERE visivel = 1 ORDER BY ordem ASC, id ASC LIMIT 8");
if ($cats_r !== false && $cats_r->num_rows > 0) {
    $cats_visiveis = $cats_r->fetch_all(MYSQLI_ASSOC);
} else {
    $cats_visiveis = [];
}

// Buscar configurações da loja para o layout bento
$saved_layouts = json_decode(getLojaConfig('home_bento_layouts', '{}'), true) ?: [];

// Mapeamento de variantes (Igual ao do gerir_categorias.php)
$bento_variants = [
    4 => [
        ['large', 'wide', '', ''],
        ['wide', 'wide', 'wide', 'wide'],
        ['large', '', '', ''],
        ['', '', '', '']
    ],
    5 => [
        ['large', '', '', 'wide', ''],
        ['wide', 'wide', 'wide', '', ''],
        ['large', '', '', '', ''],
        ['', '', '', '', '']
    ],
    6 => [
        ['wide', 'wide', 'wide', '', '', ''],
        ['large', '', '', '', '', ''],
        ['wide', 'wide', '', '', '', ''],
        ['', '', '', '', '', '']
    ],
    7 => [
        ['large', 'wide', '', '', '', '', ''],
        ['wide', 'wide', 'wide', 'wide', '', '', ''],
        ['large', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '']
    ],
    8 => [
        ['large', 'wide', 'wide', '', '', '', '', ''],
        ['wide', 'wide', 'wide', 'wide', 'wide', 'wide', '', ''],
        ['large', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', '']
    ]
];

// Determinar layout bento conforme número de categorias (Máximo 8)
$n_cats = count($cats_visiveis);
if ($n_cats == 1) {
    $bento_container_class = 'count-1';
    $bento_card_classes    = [''];
} elseif ($n_cats == 2) {
    $bento_container_class = 'count-2';
    $bento_card_classes    = ['', ''];
} elseif ($n_cats == 3) {
    $bento_container_class = 'count-3';
    $bento_card_classes    = ['', '', ''];
} elseif ($n_cats >= 4 && $n_cats <= 8) {
    $bento_container_class = 'count-' . $n_cats;
    $variant = $saved_layouts[$n_cats] ?? 1;
    $bento_card_classes = $bento_variants[$n_cats][$variant - 1] ?? $bento_variants[$n_cats][0];
} else {
    $bento_container_class = 'count-many';
    $bento_card_classes    = array_fill(0, $n_cats, '');
}

// Buscar as 4 últimas novidades (com imagem principal e secundária para hover)
$recentes_query = $conn->query("
    SELECT p.*, 
    (SELECT pi.nome_ficheiro FROM produto_imagens pi WHERE pi.produto_id = p.id ORDER BY FIELD(pi.nome_ficheiro, p.foto_principal) DESC, pi.id ASC LIMIT 1) as foto_exibicao,
    (SELECT pi2.nome_ficheiro FROM produto_imagens pi2 WHERE pi2.produto_id = p.id ORDER BY FIELD(pi2.nome_ficheiro, p.foto_principal) DESC, pi2.id ASC LIMIT 1 OFFSET 1) as foto_secundaria,
    (SELECT SUM(pv.quantidade) FROM produto_variacoes pv WHERE pv.produto_id = p.id) as stock_total
    FROM produtos p 
    WHERE p.ativo = 1
      AND EXISTS (
          SELECT 1
          FROM produto_variacoes pv_stock
          WHERE pv_stock.produto_id = p.id
            AND pv_stock.quantidade > 0
      )
    ORDER BY p.id DESC 
    LIMIT 4
");
$recentes = $recentes_query ? $recentes_query->fetch_all(MYSQLI_ASSOC) : [];
?>

<!-- ANIMAÇÃO DE CORTINAS - HOME -->
<div class="premium-preloader" id="premium-preloader">
    <!-- Camadas de fundo (Parallax) -->
    <div class="curtain-panel bg-layer left"></div>
    <div class="curtain-panel bg-layer right"></div>
    
    <!-- Camadas principais -->
    <div class="curtain-panel main-layer left"></div>
    <div class="curtain-panel main-layer right"></div>
    
    <!-- Linha de detalhe ao centro -->
    <div class="curtain-glow-line" id="curtain-line"></div>
    
    <!-- Conteúdo -->
    <div class="preloader-content" id="preloader-content">
        <img src="<?php echo htmlspecialchars($headerLogoSrc ?? (string)brand('logo_fallback', '/public/assets/logo1_branco.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)brand('name'), ENT_QUOTES, 'UTF-8'); ?>" class="preloader-logo-img">
    </div>
</div>

<script>
(function() {
    var preloader = document.getElementById('premium-preloader');
    if (!preloader) return;

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        preloader.remove();
        return;
    }

    var curtainKey = <?php echo json_encode((string)brand('slug', 'store') . '_last_curtain'); ?>;
    var lastVisit = null;
    try {
        lastVisit = localStorage.getItem(curtainKey);
    } catch (e) {
        lastVisit = null;
    }

    var now = Date.now();
    var tenMinutes = 10 * 60 * 1000;

    if (lastVisit && (now - parseInt(lastVisit, 10) < tenMinutes)) {
        preloader.remove();
        return;
    }

    try {
        localStorage.setItem(curtainKey, String(now));
    } catch (e) {}

    var rootEl = document.documentElement;
    var bodyEl = document.body;
    var finished = false;
    var failsafeTimer = null;
    var scrollKeys = {
        ArrowUp: true,
        ArrowDown: true,
        PageUp: true,
        PageDown: true,
        Home: true,
        End: true,
        ' ': true,
        Spacebar: true
    };

    var preventScrollEvent = function(event) {
        event.preventDefault();
    };

    var preventScrollKeys = function(event) {
        if (scrollKeys[event.key]) {
            event.preventDefault();
        }
    };

    rootEl.classList.add('home-preloader-active');
    if (bodyEl) {
        bodyEl.classList.add('home-preloader-active');
    }
    window.scrollTo(0, 0);

    window.addEventListener('wheel', preventScrollEvent, { passive: false });
    window.addEventListener('touchmove', preventScrollEvent, { passive: false });
    window.addEventListener('keydown', preventScrollKeys);

    var finishPreloader = function() {
        if (finished) return;
        finished = true;
        if (failsafeTimer) {
            clearTimeout(failsafeTimer);
            failsafeTimer = null;
        }
        rootEl.classList.remove('home-preloader-active');
        if (bodyEl) {
            bodyEl.classList.remove('home-preloader-active');
        }
        window.removeEventListener('wheel', preventScrollEvent);
        window.removeEventListener('touchmove', preventScrollEvent);
        window.removeEventListener('keydown', preventScrollKeys);
        window.removeEventListener('pagehide', finishPreloader);
        preloader.remove();
    };

    var startPreloader = function() {
        setTimeout(function() {
            preloader.classList.add('open');
            setTimeout(finishPreloader, 1350);
        }, 800);
    };

    failsafeTimer = setTimeout(finishPreloader, 4000);
    window.addEventListener('pagehide', finishPreloader, { once: true });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startPreloader, { once: true });
    } else {
        startPreloader();
    }
})();
</script>
<!-- FIM ANIMAÇÃO DE CORTINAS -->

<main class="main-home animate-entry">

    <!-- HERO SECTION -->
    <?php $heroBgUrl = getHeroBgUrl(); ?>
    <section class="hero-section <?php echo $homeEditClass; ?>" data-chave="home_hero_bg">
        <div class="hero-bg" style="background-image: url('<?php echo htmlspecialchars($heroBgUrl, ENT_QUOTES, 'UTF-8'); ?>?v=<?php echo $versao_global; ?>');"></div>
        <div class="hero-content">
            <h1 class="<?php echo $homeEditClass; ?>" data-chave="home_hero_title"><?php echo htmlspecialchars(getLojaConfig('home_hero_title', 'O Teu Estilo Começa Aqui')); ?></h1>
            <p class="<?php echo $homeEditClass; ?>" data-chave="home_hero_subtitle"><?php echo htmlspecialchars(getLojaConfig('home_hero_subtitle', 'Descubra peças exclusivas para um look inconfundível. Alta qualidade, design moderno e conforto em cada detalhe.')); ?></p>
            <?php echo ui_button(getLojaConfig('home_hero_btn', 'Ver Nova Coleção'), ['href' => '/produtos', 'variant' => 'inverse', 'size' => 'lg', 'arrow' => true, 'class' => 'hero-cta']); ?>
        </div>
        <div class="hero-scroll" aria-hidden="true">
            <span class="hero-scroll-line"></span>
            <span>Descer</span>
        </div>
    </section>

    <!-- MARQUEE / FAIXA EDITORIAL -->
    <?php $marqueeItems = array_values(array_filter((array)brand('marquee_items', []))); ?>
    <?php if (!empty($marqueeItems)): ?>
    <div class="home-marquee" data-reveal>
        <div class="home-marquee__track" aria-hidden="true">
            <?php for ($loop = 0; $loop < 2; $loop++): ?>
                <?php foreach ($marqueeItems as $marqueeItem): ?>
                    <span><?php echo htmlspecialchars((string)$marqueeItem, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endforeach; ?>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TRUST BADGES -->
    <?php
    $currencySymbol = (string)brand('currency_symbol', '€');
    $card3Tag       = $isGlobalEditMode ? 'div' : 'a';
    $card3Href      = $isGlobalEditMode ? '' : ' href="/contacto"';
    ?>
    <section class="trust-badges" data-reveal>
        <a href="/envios" class="trust-badge" aria-label="<?php echo $portes_gratis_ativo ? 'Consultar condições dos portes grátis' : 'Consultar prazos e tarifas de envio'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
            <div class="trust-badge-info">
                <?php if ($portes_gratis_ativo): ?>
                    <h4>Portes grátis</h4>
                    <p>Em compras desde <?php echo htmlspecialchars($portesGratisHome . ' ' . $currencySymbol, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php else: ?>
                    <h4>Envios rápidos</h4>
                    <p>Consulta prazos e tarifas</p>
                <?php endif; ?>
            </div>
        </a>
        <div class="trust-badge">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            <div class="trust-badge-info">
                <h4 class="<?php echo $homeEditClass; ?>" data-chave="home_trust_2_title"><?php echo htmlspecialchars(getLojaConfig('home_trust_2_title', 'Pagamento seguro')); ?></h4>
                <p class="<?php echo $homeEditClass; ?>" data-chave="home_trust_2_desc"><?php echo htmlspecialchars(getLojaConfig('home_trust_2_desc', '100% protegido')); ?></p>
            </div>
        </div>
        <<?php echo $card3Tag . $card3Href; ?> class="trust-badge">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
            <div class="trust-badge-info">
                <h4 class="<?php echo $homeEditClass; ?>" data-chave="home_trust_3_title"><?php echo htmlspecialchars(getLojaConfig('home_trust_3_title', 'Apoio ao cliente')); ?></h4>
                <p class="<?php echo $homeEditClass; ?>" data-chave="home_trust_3_desc"><?php echo htmlspecialchars(getLojaConfig('home_trust_3_desc', 'Sempre disponíveis')); ?></p>
            </div>
        </<?php echo $card3Tag; ?>>
    </section>

    <!-- BENTO GRID CATEGORIAS -->
    <?php if (!empty($cats_visiveis)): ?>
    <section class="featured-categories <?php echo $isGlobalEditMode ? 'home-category-editor' : ''; ?>">
        <div class="home-section-head" data-reveal>
            <p class="section-kicker <?php echo $homeEditClass; ?>" data-chave="home_cat_kicker"><?php echo htmlspecialchars(getLojaConfig('home_cat_kicker', 'Explorar')); ?></p>
            <h2 class="section-title <?php echo $homeEditClass; ?>" data-chave="home_cat_title"><?php echo htmlspecialchars(getLojaConfig('home_cat_title', 'As Nossas Categorias')); ?></h2>
        </div>
        <?php if ($isGlobalEditMode): ?>
            <div class="home-bento-editbar" id="home-bento-editbar">
                <div class="bento-layout-selector home-layout-selector" id="home-layout-selector" style="display:none;">
                    <span class="layout-label">Layout:</span>
                    <div class="layout-btns">
                        <button type="button" class="layout-btn" data-variant="1">1</button>
                        <button type="button" class="layout-btn" data-variant="2">2</button>
                        <button type="button" class="layout-btn" data-variant="3">3</button>
                        <button type="button" class="layout-btn" data-variant="4">4</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div class="category-bento <?php echo $bento_container_class; ?>"<?php echo $isGlobalEditMode ? ' id="home-bento-grid"' : ''; ?>>
            <?php foreach ($cats_visiveis as $i => $cat):
                $card_class  = $bento_card_classes[$i] ?? '';
                $cat_nome    = $cat['nome'];
                $cat_url     = '/produtos?categorias%5B%5D=' . rawurlencode($cat_nome);
                $cat_foto    = $cat['foto_capa'] ? '/public/' . htmlspecialchars($cat['foto_capa']) : '';
                $cat_pos     = $cat['foto_posicao'] ?? '50% 50%';
                $card_tag    = $isGlobalEditMode ? 'div' : 'a';
                $href_attr   = $isGlobalEditMode ? '' : ' href="' . htmlspecialchars($cat_url, ENT_QUOTES, 'UTF-8') . '"';
            ?>
            <<?php echo $card_tag . $href_attr; ?>
               class="category-card <?php echo $card_class; ?>"
               data-cat-id="<?php echo (int)$cat['id']; ?>"
               data-pos="<?php echo htmlspecialchars($cat_pos, ENT_QUOTES, 'UTF-8'); ?>"
               data-zoom="<?php echo htmlspecialchars($cat['foto_zoom'] ?? '1.0', ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($isGlobalEditMode): ?>
                    <?php echo ui_button('Ajustar', ['size' => 'sm', 'class' => 'btn-edit-framing', 'attrs' => ['data-cat-id' => (int)$cat['id']]]); ?>
                <?php endif; ?>
                <?php if ($cat_foto): ?>
                    <img src="<?php echo $cat_foto; ?>"
                         alt="<?php echo htmlspecialchars($cat_nome); ?>"
                         loading="lazy"
                         width="800" height="600"
                         class="cat-cover-img"
                         style="--cat-pos: <?php echo htmlspecialchars($cat_pos, ENT_QUOTES, 'UTF-8'); ?>; --cat-zoom: <?php echo htmlspecialchars($cat['foto_zoom'] ?? '1.0', ENT_QUOTES, 'UTF-8'); ?>; --cat-mob-pos: <?php echo htmlspecialchars($cat['foto_mobile_posicao'] ?? '50% 50%', ENT_QUOTES, 'UTF-8'); ?>; --cat-mob-zoom: <?php echo htmlspecialchars($cat['foto_mobile_zoom'] ?? '1.0', ENT_QUOTES, 'UTF-8'); ?>;">
                <?php else: ?>
                    <div class="category-card-placeholder"></div>
                <?php endif; ?>
                <div class="category-title <?php echo $isGlobalEditMode ? 'category-name-editable' : ''; ?>" data-cat-id="<?php echo (int)$cat['id']; ?>">
                    <h3><?php echo htmlspecialchars($cat_nome); ?></h3>
                </div>
            </<?php echo $card_tag; ?>>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ÚLTIMAS NOVIDADES -->
    <?php if(!empty($recentes)): ?>
    <section class="new-arrivals">
        <div class="home-section-head" data-reveal>
            <p class="section-kicker <?php echo $homeEditClass; ?>" data-chave="home_new_kicker"><?php echo htmlspecialchars(getLojaConfig('home_new_kicker', 'Acabado de Chegar')); ?></p>
            <h2 class="section-title <?php echo $homeEditClass; ?>" data-chave="home_new_title"><?php echo htmlspecialchars(getLojaConfig('home_new_title', 'Últimas Novidades')); ?></h2>
        </div>
        <div class="produtos-grid">
            <?php foreach($recentes as $row):
                $slug = criar_slug($row['nome'] . '-' . $row['id']);
                echo ui_product_card($row, [
                    'slug'            => $slug,
                    'foto_principal'  => $row['foto_exibicao'] ?? 'default.jpg',
                    'foto_secundaria' => $row['foto_secundaria'] ?? '',
                    'img_dimensions'  => true,
                ]);
            endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

</main>

<script>
// Reveal on scroll - apenas design (progressive enhancement, desativado no modo de edição)
(function () {
    var main = document.querySelector('.main-home');
    if (!main) return;
    if (document.body.classList.contains('global-edit-mode-active')) return;
    if (!('IntersectionObserver' in window)) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    main.classList.add('reveal-armed');
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('revealed');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

    main.querySelectorAll('[data-reveal]').forEach(function (el) { io.observe(el); });
})();
</script>

<?php if ($isGlobalEditMode): ?>
    <?php include __DIR__ . '/templates/partials/home_editor.php'; ?>
<?php endif; ?>

<?php include 'templates/footer.php'; ?>
