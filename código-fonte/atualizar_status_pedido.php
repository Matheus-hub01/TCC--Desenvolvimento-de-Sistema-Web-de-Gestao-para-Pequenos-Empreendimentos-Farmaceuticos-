<?php

$numero =
    trim(
        $_POST['numero']
        ?? ''
    );


$novoStatus =
    trim(
        $_POST['status']
        ?? ''
    );


$statusPermitidos = [
    'AGUARDANDO',
    'EM_PREPARACAO',
    'PRONTO',
    'FINALIZADO'
];


if (
    $numero === ''
    ||
    !in_array(
        $novoStatus,
        $statusPermitidos,
        true
    )
) {

    header(
        'Location: painel_pedidos.php'
    );

    exit;
}


require_once __DIR__ . '/pedidos_arquivo.php';

alterarPedidos(function (array &$pedidos) use ($numero, $novoStatus): void {
    foreach ($pedidos as $indice => $pedido) {
        if ((string) ($pedido['numero'] ?? '') === $numero) {
            $pedidos[$indice]['status'] = $novoStatus;
            break;
        }
    }
});

header('Location: painel_pedidos.php');
exit;