<?php

session_start();

$pedido = $_SESSION['ultimo_pedido'] ?? null;

if (!$pedido) {
    header('Location: produtos.php');
    exit;
}

function escaparPedido(string $valor): string
{
    return htmlspecialchars(
        $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Pedido confirmado | PharmaPaz
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

</head>

<body class="pagina-confirmacao-pedido">

<main class="confirmacao-pedido-container">

    <section class="confirmacao-pedido-card">

        <div class="confirmacao-sucesso">

            <div class="confirmacao-check">
                ✓
            </div>

            <h1>
                Pedido realizado!
            </h1>

            <p>
                Seu pedido foi enviado para a Drogaria PharmaPaz.
            </p>

        </div>


        <div class="numero-pedido-box">

            <span>
                Número do pedido
            </span>

            <strong>
                #<?= escaparPedido(
                    (string) $pedido['numero']
                ) ?>
            </strong>

        </div>


        <div class="dados-pedido">

            <div>
                <span>Cliente</span>

                <strong>
                    <?= escaparPedido(
                        (string) $pedido['cliente']
                    ) ?>
                </strong>
            </div>


            <div>
                <span>Data</span>

                <strong>
                   <?= htmlspecialchars(
    str_replace(' ', ' às ', (string) $pedido['data']),
    ENT_QUOTES,
    'UTF-8'
) ?>
                </strong>
            </div>

        </div>

                <div class="status-pedido">

            <div class="status-bolinha"></div>

            <div>

                <span>
                    Status do pedido
                </span>

                <strong>
                    <?= escaparPedido(
                        (string) $pedido['status']
                    ) ?>
                </strong>

            </div>

        </div>

                <div class="confirmacao-itens">

            <h2>
                Itens do pedido
            </h2>


            <?php foreach ($pedido['itens'] as $item): ?>

                <div class="confirmacao-item">

                    <div class="confirmacao-item-info">

                        <strong>
                            <?= escaparPedido(
                                (string) $item['nome']
                            ) ?>
                        </strong>

                        <small>
                            Código:
                            <?= escaparPedido(
                                (string) $item['codigo']
                            ) ?>
                        </small>

                    </div>


                    <div class="confirmacao-item-qtd">

                        <?= (int) $item['quantidade'] ?>x

                    </div>


                    <div class="confirmacao-item-preco">

                        R$
                        <?= number_format(
                            (float) $item['subtotal'],
                            2,
                            ',',
                            '.'
                        ) ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

                <div class="confirmacao-total">

            <span>
                Total
            </span>

            <strong>
                R$
                <?= number_format(
                    (float) $pedido['total'],
                    2,
                    ',',
                    '.'
                ) ?>
            </strong>

        </div>

                <div class="retirada-pedido">
    <h3>Retirada na farmácia</h3>

    <p>
        Seu pedido será preparado pela nossa equipe.
        O pagamento será realizado no momento da retirada.
    </p>

    <?php if (!empty($pedido['token_retirada'])): ?>
    <div class="retirada-qr">
        <div
            id="qr-retirada"
            class="retirada-qr-codigo"
            data-url="consultar_pedido.php?t=<?= escaparPedido($pedido['token_retirada']) ?>"
            hidden
        ></div>

        <strong>Apresente este QR Code na retirada</strong>
    </div>

    <script src="js/qrcode.min.js"></script>
    <script>
        const caixaQr = document.getElementById('qr-retirada');

        if (typeof QRCode === 'function') {
            const urlConsulta = new URL(caixaQr.dataset.url, document.baseURI).href;

            new QRCode(caixaQr, {
                text: urlConsulta,
                width: 160,
                height: 160
            });

            caixaQr.hidden = false;
        }
    </script>
<?php endif; ?>
</div>

               

                <a
            href="produtos.php"
            class="voltar-produtos-confirmacao"
        >
            Voltar para os produtos
        </a>

    </section>

</main>

</body>

</html>