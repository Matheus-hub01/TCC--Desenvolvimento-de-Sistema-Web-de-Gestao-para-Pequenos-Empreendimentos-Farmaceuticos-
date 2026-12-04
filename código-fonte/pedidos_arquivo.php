<?php

const ARQUIVO_PEDIDOS = __DIR__ . '/dados/pedidos.json';

function lerPedidos(): array
{
    if (!is_file(ARQUIVO_PEDIDOS)) {
        return [];
    }

    $json = file_get_contents(ARQUIVO_PEDIDOS);

    if ($json === false) {
        throw new RuntimeException('Não foi possível ler os pedidos.');
    }

    return trim($json) === ''
        ? []
        : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}

function alterarPedidos(callable $alterar)
{
    $bloqueio = fopen(ARQUIVO_PEDIDOS . '.lock', 'c');

    if ($bloqueio === false) {
        throw new RuntimeException('Não foi possível abrir a fila de pedidos.');
    }

    if (!flock($bloqueio, LOCK_EX)) {
        fclose($bloqueio);
        throw new RuntimeException('Não foi possível bloquear a fila de pedidos.');
    }

    $temporario = ARQUIVO_PEDIDOS . '.tmp';

    try {
        $pedidos = lerPedidos();
        $resultado = $alterar($pedidos);

        $json = json_encode(
            $pedidos,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        if (
            file_put_contents($temporario, $json) !== strlen($json)
            || !rename($temporario, ARQUIVO_PEDIDOS)
        ) {
            throw new RuntimeException('Não foi possível salvar os pedidos.');
        }

        return $resultado;
    } finally {
        if (is_file($temporario)) {
            unlink($temporario);
        }

        fclose($bloqueio);
    }
}