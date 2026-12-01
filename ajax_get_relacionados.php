<?php
ob_start();

include __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/http.php';
require_once __DIR__ . '/config/url_helpers.php';

$categoria = trim((string)($_GET['categoria'] ?? ''));
$id_atual = filter_input(INPUT_GET, 'id_atual', FILTER_VALIDATE_INT);

$produtos_relacionados = [];

try {
    if ($categoria !== '' && $id_atual > 0) {
        $stmt = $conn->prepare(
            "SELECT p.id, p.nome,
                    COALESCE(
                        NULLIF(p.foto_principal, ''),
                        (SELECT pi.nome_ficheiro FROM produto_imagens pi WHERE pi.produto_id = p.id ORDER BY pi.id ASC LIMIT 1),
                        'default.jpg'
                    ) AS foto_principal
            FROM produtos p
            WHERE p.categoria = ? AND p.id != ? AND p.ativo = 1
              AND EXISTS (SELECT 1 FROM produto_variacoes pv WHERE pv.produto_id = p.id AND pv.quantidade > 0)
            ORDER BY p.id DESC
            LIMIT 4"
        );
        $stmt->bind_param("si", $categoria, $id_atual);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $row['slug'] = criar_slug($row['nome'] . '-' . $row['id']);
            $produtos_relacionados[] = $row;
        }

        $stmt->close();
    }
} catch (Exception $e) {
    // Silencia erros para manter a resposta JSON limpa.
}

ob_end_clean();

send_no_cache_headers();

json_response($produtos_relacionados);
?>
