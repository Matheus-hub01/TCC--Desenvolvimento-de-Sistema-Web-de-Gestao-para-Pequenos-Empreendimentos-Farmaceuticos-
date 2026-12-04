<?php

session_start();

date_default_timezone_set('America/Sao_Paulo');

if (empty($_SESSION['cliente_logado'])) {
    header('Location: carrinho.php?login=necessario');
    exit;
}

$carrinho = $_SESSION['carrinho'] ?? [];

if (empty($carrinho)) {
    header('Location: carrinho.php');
    exit;
}

$cliente = $_SESSION['cliente_logado'];

$nome = trim(
    (string) ($cliente['nome'] ?? '')
);

$sobrenome = trim(
    (string) ($cliente['sobrenome'] ?? '')
);

$nomeCliente = trim(
    $nome . ' ' . $sobrenome
);


if ($nomeCliente === '') {

    $clienteCadastro = $_SESSION['cliente'] ?? [];

    $nome = trim(
        (string) ($clienteCadastro['nome'] ?? '')
    );

    $sobrenome = trim(
        (string) ($clienteCadastro['sobrenome'] ?? '')
    );

    $nomeCliente = trim(
        $nome . ' ' . $sobrenome
    );
}



/*
|--------------------------------------------------------------------------
| Monta os itens do pedido
|--------------------------------------------------------------------------
*/

$itensPedido = [];
$totalPedido = 0;

foreach ($carrinho as $chave => $item) {

    $codigo = (string) (
        $item['codigo']
        ?? $chave
    );

    $nome = (string) (
        $item['nome']
        ?? 'Produto'
    );

    $quantidade = max(
        1,
        (int) (
            $item['quantidade']
            ?? 1
        )
    );

    $preco = (float) (
        $item['preco']
        ?? 0
    );

    $subtotal = $quantidade * $preco;

    $totalPedido += $subtotal;

    $itensPedido[] = [
        'codigo' => $codigo,
        'nome' => $nome,
        'quantidade' => $quantidade,
        'preco' => $preco,
        'subtotal' => $subtotal
    ];
}

require_once __DIR__ . '/pedidos_arquivo.php';

$novoPedido = alterarPedidos(
    function (array &$pedidos) use ($nomeCliente, $itensPedido, $totalPedido): array {
        $maiorNumero = 1041;

        foreach ($pedidos as $pedidoSalvo) {
            $maiorNumero = max($maiorNumero, (int) ($pedidoSalvo['numero'] ?? 0));
        }

        $agora = time();

        $pedido = [
            'numero' => $maiorNumero + 1,
            'cliente' => $nomeCliente,
            'data' => date('d/m/Y H:i', $agora),
            'hora' => date('H:i', $agora),
            'criado_em' => $agora,
            'status' => 'AGUARDANDO',
            'itens' => $itensPedido,
            'total' => $totalPedido,
            'token_retirada' => bin2hex(random_bytes(16))
        ];

        $pedidos[] = $pedido;

        return $pedido;
    }
);

$_SESSION['ultimo_pedido'] = $novoPedido;
$_SESSION['ultimo_pedido']['status'] = 'Aguardando preparação';



/*
|--------------------------------------------------------------------------
| Limpa o carrinho
|--------------------------------------------------------------------------
*/

$_SESSION['carrinho'] = [];


/*
|--------------------------------------------------------------------------
| Vai para a confirmacao
|--------------------------------------------------------------------------
*/

header('Location: confirmacao_pedido.php');
exit;