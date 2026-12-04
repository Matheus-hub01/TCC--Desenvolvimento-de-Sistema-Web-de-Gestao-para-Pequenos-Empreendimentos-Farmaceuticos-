<?php
session_start();

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

if ($email === '' || $senha === '') {
    die('Preencha e-mail e senha.');
}


$cliente = $_SESSION['cliente'] ?? null;

if (!$cliente) {
    die('Nenhum usuário cadastrado nesta sessão. Cadastre-se primeiro.');
}

if ($cliente['email'] !== $email) {
    die('E-mail não encontrado.');
}

if (($cliente['senha'] ?? '') !== $senha) {
    die('Senha incorreta.');
}

$_SESSION['cliente_logado'] = [
    'nome' => $cliente['nome'],
    'sobrenome' => $cliente['sobrenome'],
    'email' => $cliente['email']
];

$origem = $_POST['origem'] ?? '';

if ($origem === 'finalizar_pedido') {

    header('Location: finalizar_pedido.php');
    exit;

}

header('Location: produtos.php?login=sucesso');
exit;