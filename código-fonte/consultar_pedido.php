<?php

require_once __DIR__ . '/pedidos_arquivo.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');

$token = $_GET['t'] ?? '';
$pedido = null;
$mensagem = 'Confira se você abriu o link completo ou escaneie o QR Code novamente.';

if (is_string($token) && preg_match('/\A[a-f0-9]{32}\z/', $token)) {
    try {
        foreach (lerPedidos() as $registro) {
            if (($registro['token_retirada'] ?? '') === $token) {
                $pedido = $registro;
                break;
            }
        }
    } catch (Throwable $erro) {
        error_log($erro->getMessage());
        http_response_code(503);
        $mensagem = 'A consulta está indisponível no momento. Tente novamente.';
    }
}

if ($pedido === null && http_response_code() !== 503) {
    http_response_code(404);
}

$statusExibicao = [
    'AGUARDANDO' => 'Aguardando preparação',
    'EM_PREPARACAO' => 'Em preparação',
    'PRONTO' => 'Pronto para retirada',
    'FINALIZADO' => 'Pedido retirado'
];

function escaparConsulta(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consulta do pedido | PharmaPaz</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="pagina-confirmacao-pedido consulta-pedido">
<main class="confirmacao-pedido-container">
    <section class="confirmacao-pedido-card">

        <?php if ($pedido === null): ?>
            <div class="confirmacao-sucesso">
                <h1>Não foi possível abrir o pedido</h1>
                <p><?= escaparConsulta($mensagem) ?></p>
            </div>
        <?php else: ?>
            <div class="confirmacao-sucesso">
                <h1>Consulta do pedido</h1>
                <p>Drogaria PharmaPaz</p>
            </div>

            <div class="numero-pedido-box">
                <span>Número do pedido</span>
                <strong>#<?= (int) $pedido['numero'] ?></strong>
            </div>

            <div class="status-pedido">
                <div class="status-bolinha"></div>
                <div>
                    <span>Status do pedido</span>
                    <strong><?= escaparConsulta(
                        $statusExibicao[$pedido['status']] ?? 'Status indisponível'
                    ) ?></strong>
                </div>
            </div>

            <div class="confirmacao-itens">
                <h2>Itens do pedido</h2>

                <?php foreach ($pedido['itens'] as $item): ?>
                    <div class="confirmacao-item">
                        <div class="confirmacao-item-info">
                            <strong><?= escaparConsulta((string) $item['nome']) ?></strong>
                        </div>
                        <div class="confirmacao-item-qtd"><?= (int) $item['quantidade'] ?>x</div>
                        <div class="confirmacao-item-preco">
                            R$ <?= number_format((float) $item['subtotal'], 2, ',', '.') ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="confirmacao-total">
                <span>Total</span>
                <strong>R$ <?= number_format((float) $pedido['total'], 2, ',', '.') ?></strong>
            </div>
        <?php endif; ?>

    </section>
</main>
</body>
</html>