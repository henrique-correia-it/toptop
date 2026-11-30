<?php
require_once __DIR__ . '/config/brand.php';
$titulo_pagina = 'Contacto';
$descricao_pagina = 'Fale connosco. Encontre a morada, telefone, email e horário da ' . brand('name') . ', ou envie-nos uma mensagem directamente.';
include 'templates/header.php';
require_once __DIR__ . '/config/footer_functions.php';
require_once __DIR__ . '/config/rate_limit.php';

$isAdmin = is_global_edit_mode();
$adminClass = $isAdmin ? 'footer-editable' : '';
$horarioFuncionamentoRaw = getFooterText('horario_funcionamento', '');

$popupMensagem = "";
$popupTipo = "sucesso";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_from_post()) {
        $popupMensagem = "Erro de segurança. Recarregue a página e tente novamente.";
        $popupTipo = "erro";
    } elseif (!rate_limit_allow('contacto_form', 5, 600)) {
        $popupMensagem = "Demasiadas mensagens enviadas num curto espaço de tempo. Tente novamente dentro de alguns minutos.";
        $popupTipo = "erro";
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mensagem = trim($_POST['mensagem'] ?? '');

        if (empty($nome) || empty($email) || empty($mensagem)) {
            $popupMensagem = "Por favor, preencha todos os campos.";
            $popupTipo = "erro";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $popupMensagem = "O endereço de email que inseriu não é válido.";
            $popupTipo = "erro";
        } elseif (strlen($mensagem) > 1000) {
            $popupMensagem = "A sua mensagem excedeu o limite de 1000 caracteres.";
            $popupTipo = "erro";
        } else {
            $data_agora = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO contactos (nome, email, mensagem, data_hora) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nome, $email, $mensagem, $data_agora);

            if ($stmt->execute()) {
                $stmt->close();
                require_once __DIR__ . '/admin/includes/email_handler.php';
                enviarEmailNotificacaoLoja('novo_contacto_loja', [
                    'nome_remetente'  => $nome,
                    'email_remetente' => $email,
                    'mensagem'        => $mensagem,
                ]);
                enviarEmailTemplate('confirmacao_contacto', $email, $nome, [
                    '{nome_remetente}' => $nome,
                    '{nome_cliente}'   => $nome,
                    '{mensagem}'       => $mensagem,
                ]);
                $popupMensagem = "Mensagem enviada com sucesso! Responderemos assim que possível.";
                $popupTipo = "sucesso";
            } else {
                $stmt->close();
                $popupMensagem = "Ocorreu um erro ao enviar a mensagem. Por favor, tente novamente.";
                $popupTipo = "erro";
            }
        }
    }
}
?>

<main class="pagina-contacto">

    <?php echo ui_page_header('Fale Connosco', [
        'layout'   => 'editorial',
        'kicker'   => 'Contacto',
        'subtitle' => 'Tem alguma questão ou quer visitar-nos? Estamos aqui para ajudar.',
        'attrs'    => ['data-reveal' => true],
    ]); ?>

    <div class="contacto-grid" data-reveal>

        <div class="info-coluna">
            <h3>Informação de Contacto</h3>

            <div class="info-item">
                <div class="info-item-icona">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </div>
                <div class="info-item-texto">
                    <h4>Morada</h4>
                    <p class="<?php echo $adminClass; ?> footer-editable-contacto" data-seccao="contactos_info">
                        <?php echo htmlspecialchars(getFooterText('morada_rua', (string)brand('address.street')), ENT_QUOTES, 'UTF-8'); ?>,
                        <?php echo htmlspecialchars(getFooterText('morada_cp', (string)brand('address.postal_code')), ENT_QUOTES, 'UTF-8'); ?>
                        <?php echo htmlspecialchars(getFooterText('morada_localidade', (string)brand('address.city')), ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-item-icona">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                </div>
                <div class="info-item-texto">
                    <h4>Telefone</h4>
                    <p class="<?php echo $adminClass; ?> footer-editable-contacto" data-seccao="telefone">
                        <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', getFooterText('telefone', (string)brand('phone_raw'))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(getFooterText('telefone', (string)brand('phone_display')), ENT_QUOTES, 'UTF-8'); ?></a>
                    </p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-item-icona">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                </div>
                <div class="info-item-texto">
                    <h4>Email</h4>
                    <p class="<?php echo $adminClass; ?> footer-editable-contacto" data-seccao="email">
                        <a href="mailto:<?php echo htmlspecialchars(getFooterText('email', (string)brand('email')), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(getFooterText('email', (string)brand('email')), ENT_QUOTES, 'UTF-8'); ?></a>
                    </p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-item-icona">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <div class="info-item-texto">
                    <h4>Horário</h4>
                    <div class="<?php echo trim($adminClass . ' horario-contacto'); ?>"
                         data-seccao="horario_funcionamento"
                         data-horario="<?php echo htmlspecialchars($horarioFuncionamentoRaw, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo renderHorarioFuncionamento('Por consulta (temporário)'); ?>
                    </div>
                </div>
            </div>

            <div class="info-item">
                <div class="info-item-icona">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"></path><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path><line x1="6" y1="1" x2="6" y2="4"></line><line x1="10" y1="1" x2="10" y2="4"></line><line x1="14" y1="1" x2="14" y2="4"></line></svg>
                </div>
                <div class="info-item-texto">
                    <h4>Redes Sociais</h4>
                    <div class="contacto-social-links <?php echo $adminClass; ?>" data-seccao="redes_sociais"
                         data-wa="<?php echo htmlspecialchars(getFooterText('link_whatsapp', (string)brand('social.whatsapp')), ENT_QUOTES, 'UTF-8'); ?>"
                         data-ig="<?php echo htmlspecialchars(getFooterText('link_instagram', (string)brand('social.instagram')), ENT_QUOTES, 'UTF-8'); ?>"
                         data-fb="<?php echo htmlspecialchars(getFooterText('link_facebook', (string)brand('social.facebook')), ENT_QUOTES, 'UTF-8'); ?>">
                        <a href="<?php echo htmlspecialchars(getFooterText('link_whatsapp', (string)brand('social.whatsapp')), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="WhatsApp" class="contacto-social-link wa">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9" /><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1" /></svg>
                        </a>
                        <a href="<?php echo htmlspecialchars(getFooterText('link_instagram', (string)brand('social.instagram')), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Instagram" class="contacto-social-link ig">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
                        </a>
                        <a href="<?php echo htmlspecialchars(getFooterText('link_facebook', (string)brand('social.facebook')), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Facebook" class="contacto-social-link fb">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-coluna">
            <h3>Envie-nos uma Mensagem</h3>
            <form id="formContacto" action="/contacto" method="post">
                <?php echo csrf_input(); ?>
                <label for="nome">Nome</label>
                <?php echo ui_input('nome', ['id' => 'nome', 'required' => true, 'autocomplete' => 'name']); ?>

                <label for="email">Email</label>
                <?php echo ui_input('email', ['type' => 'email', 'id' => 'email', 'required' => true, 'autocomplete' => 'email']); ?>

                <label for="mensagem">Mensagem</label>
                <?php echo ui_textarea('mensagem', '', ['id' => 'mensagem', 'rows' => 6, 'required' => true, 'maxlength' => '1000']); ?>
                <div class="contador-caracteres">
                    <span id="caracteresAtuais">0</span> / 1000
                </div>

                <?php echo ui_button('Enviar Mensagem', ['type' => 'submit', 'variant' => 'primary', 'full' => true]); ?>
            </form>
        </div>

    </div>

    <div class="contacto-mapa-head" data-reveal>
        <p class="contacto-kicker">Onde Estamos</p>
        <h2 class="contacto-titulo" style="font-size:clamp(1.6rem,3vw,2.2rem);">Visite-nos</h2>
    </div>

    <div class="mapa-wrapper-full" data-reveal>
        <iframe
            title="<?php echo htmlspecialchars('Localização da loja ' . brand('name') . ' em ' . brand('address.city') . ' no Google Maps', ENT_QUOTES, 'UTF-8'); ?>"
            src="<?php echo htmlspecialchars((string)brand('map_embed_url'), ENT_QUOTES, 'UTF-8'); ?>"
            width="600"
            height="450"
            style="border:0;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade">
        </iframe>
    </div>

</main>

<script>
<?php if (!empty($popupMensagem)): ?>
document.addEventListener('DOMContentLoaded', function () {
    mostrarPopup(<?php echo json_encode($popupMensagem, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>, <?php echo json_encode($popupTipo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
});
<?php endif; ?>

const mensagemTextarea = document.getElementById('mensagem');
const caracteresAtuaisSpan = document.getElementById('caracteresAtuais');

mensagemTextarea.addEventListener('input', () => {
    caracteresAtuaisSpan.textContent = mensagemTextarea.value.length;
});

// Reveal on scroll - apenas design (progressive enhancement, igual à home)
(function () {
    var main = document.querySelector('.pagina-contacto');
    if (!main) return;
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

<?php include 'templates/footer.php'; ?>
