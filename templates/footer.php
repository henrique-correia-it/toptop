<?php
// Garantir que a variável de versão existe, mesmo se o footer for incluído isoladamente
if (!isset($versao_global)) {
    $ficheiro_versao = __DIR__ . '/../config/versao_site.php';
    $versao_global = (file_exists($ficheiro_versao)) ? require($ficheiro_versao) : time();
}

// Carregar funções do footer e garantir base de dados
require_once __DIR__ . '/../config/footer_functions.php';
require_once __DIR__ . '/../config/auth.php';
if (!isset($conn)) {
    require_once __DIR__ . '/../config/database.php';
}

$isAdminFooter = is_global_edit_mode();
$isGlobalEditMode = $isAdminFooter; // Helper para legibilidade
$isAdminHeader = isset($isAdminHeader) ? $isAdminHeader : $isAdminFooter;

// Fallbacks via config/brand.php
$_brandStreetLines = implode('<br>', array_map(
    static fn(string $line): string => htmlspecialchars($line, ENT_QUOTES, 'UTF-8'),
    (array)brand('address.street_lines', [brand('address.street')])
));
$_brandCityLine = htmlspecialchars((string)brand('address.postal_code') . ' ' . (string)brand('address.city'), ENT_QUOTES, 'UTF-8');
$_brandEmail = (string)brand('email');
$_brandPhoneRaw = (string)brand('phone_raw');
$_brandPhoneDisplay = (string)brand('phone_display');
$_brandWa = (string)brand('social.whatsapp');
$_brandIg = (string)brand('social.instagram');
$_brandFb = (string)brand('social.facebook');

$fallback_sobre = (string)brand('about_fallback');
$fallback_contactos = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg> <span>' . $_brandStreetLines . '<br>' . $_brandCityLine . '</span>';
$fallback_pagamento = 'Garantimos a total segurança das tuas compras. Utilizamos a plataforma Stripe, líder mundial em pagamentos online, para processar cartões de débito, crédito e MB WAY com encriptação avançada.';
$fallback_copyright = '© ' . date("Y") . ' ' . brand('name') . ' - Todos os direitos reservados.';
?>

<footer class="site-footer site-footer-home">
    <div class="footer-grid">
        <div class="footer-coluna">
            <h4 class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="titulo_sobre"><?php echo htmlspecialchars(getFooterText('titulo_sobre', 'Sobre a ' . brand('name')), ENT_QUOTES, 'UTF-8'); ?></h4>
            <div class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="sobre_nos">
                <p><?php echo nl2br(htmlspecialchars(getFooterText('sobre_nos', $fallback_sobre), ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
        </div>
        <div class="footer-coluna">
            <h4 class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="titulo_info"><?php echo htmlspecialchars(getFooterText('titulo_info', 'Informações'), ENT_QUOTES, 'UTF-8'); ?></h4>
            <ul class="footer-links">
                <li class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="link_label_trocas">
                    <a href="/trocas"><?php echo htmlspecialchars(getFooterText('link_label_trocas', 'Trocas e Devoluções'), ENT_QUOTES, 'UTF-8'); ?></a>
                </li>
                <li class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="link_label_envios">
                    <a href="/envios"><?php echo htmlspecialchars(getFooterText('link_label_envios', 'Portes e Envios'), ENT_QUOTES, 'UTF-8'); ?></a>
                </li>
                <li class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="link_label_encomenda">
                    <a href="/consultar-encomenda"><?php echo htmlspecialchars(getFooterText('link_label_encomenda', 'Acompanhar Encomenda'), ENT_QUOTES, 'UTF-8'); ?></a>
                </li>
            </ul>
        </div>
        <div class="footer-coluna">
            <h4 class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="titulo_contactos"><?php echo htmlspecialchars(getFooterText('titulo_contactos', 'Fale Connosco'), ENT_QUOTES, 'UTF-8'); ?></h4>
            <ul class="footer-contato-info">
                <li class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="contactos_info">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span>
                        <?php 
                        $rua = getFooterText('morada_rua', (string)brand('address.street'));
                        $cp = getFooterText('morada_cp', (string)brand('address.postal_code'));
                        $local = getFooterText('morada_localidade', (string)brand('address.city'));
                        echo htmlspecialchars("$rua, $cp $local", ENT_QUOTES, 'UTF-8');
                        ?>
                    </span>
                </li>
                <li class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="telefone">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', getFooterText('telefone', $_brandPhoneRaw)), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(getFooterText('telefone', $_brandPhoneDisplay), ENT_QUOTES, 'UTF-8'); ?></a>
                </li>
                <li class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="email">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    <a href="mailto:<?php echo htmlspecialchars(getFooterText('email', $_brandEmail), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(getFooterText('email', $_brandEmail), ENT_QUOTES, 'UTF-8'); ?></a>
                </li>
            </ul>
            <div class="footer-social <?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="redes_sociais" 
                 data-wa="<?php echo htmlspecialchars(getFooterText('link_whatsapp', $_brandWa), ENT_QUOTES, 'UTF-8'); ?>"
                 data-ig="<?php echo htmlspecialchars(getFooterText('link_instagram', $_brandIg), ENT_QUOTES, 'UTF-8'); ?>"
                 data-fb="<?php echo htmlspecialchars(getFooterText('link_facebook', $_brandFb), ENT_QUOTES, 'UTF-8'); ?>">
                <a href="<?php echo htmlspecialchars(getFooterText('link_whatsapp', $_brandWa), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="WhatsApp" class="footer-social-link wa"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9" /><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1" /></svg></a>
                <a href="<?php echo htmlspecialchars(getFooterText('link_instagram', $_brandIg), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Instagram" class="footer-social-link ig"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg></a>
                <a href="<?php echo htmlspecialchars(getFooterText('link_facebook', $_brandFb), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Facebook" class="footer-social-link fb"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg></a>
            </div>
        </div>
        <div class="footer-coluna">
            <h4 class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="titulo_pagamento"><?php echo htmlspecialchars(getFooterText('titulo_pagamento', 'Pagamento Seguro'), ENT_QUOTES, 'UTF-8'); ?></h4>
            <div class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="pagamento_seguro">
                <p><?php echo nl2br(htmlspecialchars(getFooterText('pagamento_seguro', $fallback_pagamento), ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
        </div>
    </div>
    <div class="footer-copyright">
        <div class="<?php echo $isGlobalEditMode ? 'footer-editable' : ''; ?>" data-seccao="copyright">
            <p><?php echo htmlspecialchars(getFooterText('copyright', $fallback_copyright), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</footer>

<div id="popupMensagem" class="popup" role="status" aria-live="polite" aria-atomic="true">
    <div class="popup-barra"></div>
    <div class="popup-conteudo">
        <span id="popupTitulo"></span>
        <span id="popupTexto"></span>
    </div>
    <?php echo ui_close_button(['id' => 'popupFechar', 'class' => 'popup-fechar']); ?>
</div>

<div id="modalConfirmacao" class="modal-confirmacao" role="dialog" aria-modal="true" aria-labelledby="modalConfirmacaoTitulo">
    <div class="modal-confirmacao-conteudo">
        <h3 id="modalConfirmacaoTitulo">Tem a certeza?</h3>
        <p id="modalConfirmacaoTexto">Esta ação não pode ser revertida.</p>
        <div class="modal-confirmacao-acoes">
            <?php
            echo ui_button('Cancelar', ['id' => 'modalConfirmacaoBtnCancelar']);
            echo ui_button('Confirmar', ['id' => 'modalConfirmacaoBtnConfirmar', 'variant' => 'danger']);
            ?>
        </div>
    </div>
</div>

<?php if (basename($_SERVER['PHP_SELF']) !== 'gerir_guias_tamanho.php'): ?>
    <div id="modalGuiaTamanhos" class="qe-modal guia-modal" role="dialog" aria-modal="true" aria-labelledby="guia-titulo">
        <div class="qe-card guia-modal-card">
            <div class="guia-modal-header">
                <div class="guia-modal-title-group">
                    <span class="guia-modal-eyebrow">Guia de medidas</span>
                    <h3 id="guia-titulo"></h3>
                </div>
                <button type="button" class="btn-fechar-guia" aria-label="Fechar guia de tamanhos" title="Fechar">&times;</button>
            </div>
            <div class="guia-modal-body">
                <div id="guia-conteudo"></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($isAdminFooter) { include __DIR__ . '/partials/footer_global_edit.php'; } ?>

<div id="side-cart-overlay" class="side-cart-overlay"></div>
<div id="side-cart" class="side-cart" role="dialog" aria-modal="true" aria-label="O Meu Carrinho">
    <div class="side-cart-header">
        <h4>O Meu Carrinho</h4>
        <?php echo ui_close_button(['id' => 'btn-fechar-side-cart', 'class' => 'btn-fechar-side-cart', 'raw_class' => true, 'title' => 'Fechar carrinho', 'attrs' => ['aria-label' => 'Fechar carrinho']]); ?>
    </div>
    <div id="side-cart-items" class="side-cart-items"></div>
    <div class="side-cart-footer">
        <div id="side-cart-subtotal" class="side-cart-subtotal">
            <span>Subtotal</span>
            <span>€0,00</span>
        </div>
        <?php
        echo ui_button('Ver Carrinho', ['href' => '/carrinho', 'full' => true]);
        echo ui_button('Finalizar Encomenda', ['href' => '/checkout', 'id' => 'side-cart-finalizar', 'variant' => 'primary', 'full' => true]);
        ?>
    </div>
</div>

<a href="#" id="voltarAoTopoBtn" class="voltar-ao-topo-btn" title="Voltar ao topo" aria-label="Voltar ao topo">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="18 15 12 9 6 15"></polyline>
    </svg>
</a>

<?php if (isset($_SESSION['admin_logado']) && $_SESSION['admin_logado'] === true): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<?php endif; ?>

<script src="/public/js/popup.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/confirmacao.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/carrinho.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/menu.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/header-scroll.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/utils.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/search.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/backToTop.js?v=<?php echo $versao_global; ?>"></script>
<script src="/public/js/table-sort.js?v=<?php echo $versao_global; ?>" defer></script>

<?php
$_footerReqPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
if (strpos($_footerReqPath, '/admin/') === 0 || strpos($_footerReqPath, '/dev/') === 0):
?>
    <script src="/public/js/admin-ui.js?v=<?php echo $versao_global; ?>"></script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    window.ativarTooltipsProfissionais = function() {
        if (typeof window.tippy !== 'function') return;

        if (window.innerWidth <= 768) {
            const produtos = document.querySelectorAll('.produto');
            produtos.forEach(produto => {
                if (produto._tippy) {
                    produto._tippy.destroy();
                }
            });
            return;
        }

        setTimeout(function() {
            if (typeof window.tippy !== 'function') return;
            const produtos = document.querySelectorAll('.produto');
            produtos.forEach(produto => {
                const titulo = produto.querySelector('h4');
                if (!titulo) return;

                if (produto._tippy) {
                    produto._tippy.destroy();
                }

                const isOverflowing = Math.ceil(titulo.scrollWidth) > titulo.clientWidth;
                if (isOverflowing) {
                    tippy(produto, {
                        content: titulo.textContent.trim(),
                        placement: 'bottom',
                        animation: 'shift-away-subtle',
                        theme: 'toptop-professional',
                        arrow: true,
                        delay: [200, 100],
                        touch: ['hold', 75],
                        popperOptions: {
                            modifiers: [{ name: 'flip', enabled: false }]
                        }
                    });
                }
            });
        }, 150);
    }
    
    window.ativarTooltipsProfissionais();

    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(window.ativarTooltipsProfissionais, 250);
    });

    // ── Toggle visibilidade de password ──
    document.querySelectorAll('.toggle-senha').forEach(function(toggle) {
        toggle.addEventListener('click', function() {
            const input = document.getElementById(this.getAttribute('data-target'));
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            this.style.opacity = input.type === 'password' ? '1' : '0.5';
        });
    });

    <?php if (is_developer() && is_dev_panel_enabled()): ?>
    // ── Limpar Cache via Header (Dev Only) ──
    const btnHeaderCache = document.getElementById('btn-header-cache');
    if (btnHeaderCache) {
        btnHeaderCache.addEventListener('click', function() {
            btnHeaderCache.classList.add('loading');
            
            fetch('/dev/ajax_limpar_cache_global.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ csrf_token: <?php echo json_encode(function_exists('csrf_token') ? csrf_token() : ($_SESSION['csrf_token'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.sucesso) {
                        mostrarPopup('Cache limpo! Versão: ' + data.nova_versao, 'sucesso');
                        setTimeout(() => location.reload(), 1800);
                    } else {
                        mostrarPopup('Erro: ' + (data.mensagem || 'Desconhecido'), 'erro');
                        btnHeaderCache.classList.remove('loading');
                    }
                })
                .catch(() => {
                    mostrarPopup('Erro de ligação.', 'erro');
                    btnHeaderCache.classList.remove('loading');
                });
        });
    }
    <?php endif; ?>
});
</script>
<script>
(function () {
    const ENDPOINT = '/ajax_log_js.php';
    const seen = new Set();
    let sentCount = 0;

    function reportJsError(payload) {
        try {
            if (sentCount >= 15) return;
            const key = [payload.type, payload.message, payload.source, payload.line, payload.endpoint, payload.status].join('|');
            if (seen.has(key)) return;
            seen.add(key);
            sentCount++;

            payload.page = location.pathname + location.search;
            const body = JSON.stringify(payload);
            if (navigator.sendBeacon) {
                const blob = new Blob([body], { type: 'application/json' });
                if (navigator.sendBeacon(ENDPOINT, blob)) return;
            }
            if (typeof window.fetch === 'function') {
                window.fetch(ENDPOINT, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body,
                    keepalive: true,
                    credentials: 'same-origin'
                }).catch(function () {});
            }
        } catch (_) {}
    }

    window.addEventListener('error', function (e) {
        const target = e && e.target;
        if (target && target !== window && (target.tagName === 'SCRIPT' || target.tagName === 'LINK')) {
            const url = target.src || target.href || '';
            if (!url || url.includes(ENDPOINT)) return;
            reportJsError({
                type: 'resource',
                message: 'Falha ao carregar ' + target.tagName.toLowerCase(),
                source: url
            });
            return;
        }
        const msg = (e && e.message) ? String(e.message) : '';
        if (!msg || msg === 'Script error.') return;
        reportJsError({
            type: 'error',
            message: msg,
            source: e.filename || '',
            line: e.lineno || 0,
            col: e.colno || 0,
            stack: e.error && e.error.stack ? String(e.error.stack) : ''
        });
    }, true);

    window.addEventListener('unhandledrejection', function (e) {
        const reason = e ? e.reason : null;
        if (reason && reason.name === 'AbortError') return;
        const msg = reason
            ? (reason.message ? String(reason.message) : String(reason))
            : 'Promise rejeitada sem motivo';
        reportJsError({
            type: 'unhandledrejection',
            message: msg,
            stack: reason && reason.stack ? String(reason.stack) : ''
        });
    });

    if (typeof window.fetch === 'function') {
        const origFetch = window.fetch.bind(window);
        window.fetch = function (input, init) {
            const url = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
            const isSelf = !url || url.includes(ENDPOINT);
            const isSameOrigin = !isSelf && (url.startsWith('/') || url.startsWith(location.origin) || !/^https?:\/\//i.test(url));

            return origFetch(input, init).then(function (res) {
                if (isSameOrigin && res && res.status >= 500) {
                    reportJsError({
                        type: 'fetch_error',
                        message: 'Resposta HTTP ' + res.status + ' no servidor',
                        endpoint: url,
                        status: res.status
                    });
                }
                return res;
            }, function (err) {
                if (isSameOrigin && (!err || err.name !== 'AbortError')) {
                    reportJsError({
                        type: 'fetch_error',
                        message: 'Falha de rede: ' + (err && err.message ? err.message : 'erro desconhecido'),
                        endpoint: url
                    });
                }
                throw err;
            });
        };
    }
})();
</script>
</body>
</html>
