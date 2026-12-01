<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/cliente_auth.php';


$titulo_pagina = 'Redefinir Palavra-passe';
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$mensagem = '';
$tipo = 'erro';
$reset = null;
$perfil_token = null;

if ($token !== '') {
    // 1. Tentar como Cliente (usando hash sha256)
    $tokenHash = hash('sha256', $token);
    $stmt = $conn->prepare(
        "SELECT r.*, c.nome, c.email, 'cliente' as perfil
         FROM cliente_password_resets r
         JOIN clientes c ON c.id = r.cliente_id
         WHERE r.token_hash = ? AND r.expira_em > NOW() AND r.usado_em IS NULL AND c.ativo = 1
         LIMIT 1"
    );
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // 2. Se não encontrou, tentar como Admin (token guardado como hash SHA-256)
    if (!$reset) {
        $adminTokenHash = hash('sha256', $token);
        $stmt = $conn->prepare(
            "SELECT email, 'admin' as perfil
             FROM password_resets
             WHERE token = ? AND expira > NOW()
             LIMIT 1"
        );
        $stmt->bind_param("s", $adminTokenHash);
        $stmt->execute();
        $reset = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($reset) {
            $perfil_token = 'admin';
        }
    } else {
        $perfil_token = 'cliente';
    }
}

if (!$reset) {
    $mensagem = 'Link invalido ou expirado. Peca um novo link de recuperacao.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_from_post()) {
        $mensagem = 'Erro de seguranca. Recarregue a pagina e tente novamente.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';
        
        if (strlen($password) < 8) {
            $mensagem = 'A palavra-passe deve ter pelo menos 8 caracteres.';
        } elseif ($password !== $confirm) {
            $mensagem = 'As palavras-passe nao coincidem.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();
            try {
                if ($perfil_token === 'cliente') {
                    $stmt = $conn->prepare("UPDATE cliente_password_resets SET usado_em = NOW() WHERE id = ? AND usado_em IS NULL");
                    $stmt->bind_param('i', $reset['id']);
                    $stmt->execute();
                    $consumido = $stmt->affected_rows === 1;
                    $stmt->close();
                    if (!$consumido) {
                        throw new RuntimeException('Token já utilizado.');
                    }

                    $stmt = $conn->prepare("UPDATE clientes SET password_hash = ?, failed_login_attempts = 0, last_login_attempt = NULL, data_atualizacao = NOW() WHERE id = ?");
                    $stmt->bind_param('si', $hash, $reset['cliente_id']);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    // Admin
                    $stmt_del = $conn->prepare("DELETE FROM password_resets WHERE email = ? AND expira > NOW()");
                    $stmt_del->bind_param("s", $reset['email']);
                    $stmt_del->execute();
                    $consumido = $stmt_del->affected_rows > 0;
                    $stmt_del->close();
                    if (!$consumido) {
                        throw new RuntimeException('Token já utilizado ou expirado.');
                    }

                    $stmt_update = $conn->prepare("UPDATE administradores SET password_hash = ?, failed_login_attempts = 0, last_login_attempt = NULL WHERE email = ?");
                    $stmt_update->bind_param("ss", $hash, $reset['email']);
                    $stmt_update->execute();
                    $stmt_update->close();
                }

                $conn->commit();
                log_seguranca("Palavra-passe redefinida via token ({$perfil_token}: {$reset['email']}).", 'redefinir-conta.php');
                require_once __DIR__ . '/admin/includes/email_handler.php';
                $nome_dest = ($perfil_token === 'cliente') ? (string)($reset['nome'] ?? '') : (string)($reset['email'] ?? '');
                enviarEmailTemplate('password_alterada', (string)$reset['email'], $nome_dest, [
                    '{nome_cliente}' => $nome_dest,
                ]);
                session_regenerate_id(true);
                $mensagem = 'Palavra-passe atualizada com sucesso. Já podes entrar.';
                $tipo = 'sucesso';
                $reset = null;
            } catch (Throwable $e) {
                $conn->rollback();
                log_exception($e, 'redefinir-conta.php');
                $mensagem = 'Nao foi possivel atualizar a palavra-passe.';
            }
        }
    }
}

include __DIR__ . '/templates/header.php';
?>

<main class="auth-main">
    <div class="login-container">
        <div class="login-card">
            <h2>Redefinir Palavra-passe</h2>
            <?php if ($tipo === 'sucesso'): ?>
                <p class="cliente-auth-copy cliente-auth-copy--center">Já podes entrar com a tua nova palavra-passe.</p>
            <?php elseif ($mensagem && !$reset): ?>
                <p class="cliente-auth-copy cliente-auth-copy--erro">Link inválido ou expirado.</p>
            <?php endif; ?>

            <?php if ($reset && $tipo !== 'sucesso'): ?>
            <p class="cliente-auth-copy">Cria uma nova palavra-passe para <?php echo htmlspecialchars($reset['email']); ?>.</p>
            <form method="post" action="/redefinir-conta">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label for="password">Nova palavra-passe</label>
                    <?php echo ui_input('password', ['type' => 'password', 'id' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'password_toggle' => true]); ?>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirmar palavra-passe</label>
                    <?php echo ui_input('password_confirm', ['type' => 'password', 'id' => 'password_confirm', 'required' => true, 'autocomplete' => 'new-password', 'password_toggle' => true]); ?>
                </div>
                <?php echo ui_button('Guardar palavra-passe', ['type' => 'submit', 'variant' => 'primary', 'full' => true]); ?>
            </form>
            <?php endif; ?>

            <div class="form-actions-footer">
                <a href="/entrar" class="link-recuperar">Voltar ao login</a>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($mensagem)): ?>
    mostrarPopup(<?php echo json_encode($mensagem); ?>, '<?php echo $tipo === 'sucesso' ? 'sucesso' : 'erro'; ?>');
    <?php endif; ?>

});
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
