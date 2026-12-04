<?php

date_default_timezone_set('America/Sao_Paulo');

$arquivoPedidos =
    __DIR__ . '/dados/pedidos.json';

$pedidos = [];


if (file_exists($arquivoPedidos)) {

    $conteudo =
        file_get_contents(
            $arquivoPedidos
        );


    $pedidos =
        json_decode(
            $conteudo,
            true
        ) ?? [];

}


/*
|--------------------------------------------------------------------------
| Pedidos mais antigos primeiro (FIFO)
|--------------------------------------------------------------------------
*/

usort($pedidos, function ($a, $b) {
    return ($a['criado_em'] ?? 0) <=> ($b['criado_em'] ?? 0);
});


function escaparPainel(string $valor): string
{
    return htmlspecialchars(
        $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}


$pedidosAtivos = array_filter(
    $pedidos,
    function ($pedido) {

        return (
            $pedido['status'] ?? ''
        ) !== 'FINALIZADO';

    }
);

$pedidosAguardando = array_values(array_filter(
    $pedidosAtivos,
    function ($pedido) {
        return ($pedido['status'] ?? '') === 'AGUARDANDO';
    }
));

$pedidosPreparacao = array_values(array_filter(
    $pedidosAtivos,
    function ($pedido) {
        return ($pedido['status'] ?? '') === 'EM_PREPARACAO';
    }
));

$pedidosProntos = array_values(array_filter(
    $pedidosAtivos,
    function ($pedido) {
        return ($pedido['status'] ?? '') === 'PRONTO';
    }
));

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
        Painel de pedidos | PharmaPaz
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

</head>


<body class="pagina-painel-pedidos">


<header class="painel-topo">

    <div>

        <span class="painel-identificacao">
            Drogaria PharmaPaz
        </span>

        <h1>
            Painel de pedidos
        </h1>

        <p>
            Acompanhe e prepare os pedidos para retirada.
        </p>

    </div>


    <div class="painel-contador">

        <strong>
            <?= count($pedidosAtivos) ?>
        </strong>

        <span>
            pedidos ativos
        </span>

    </div>

</header>

<main class="painel-kds">

    <div class="kds-grid">

        <?php
        $colunasPainel = [
            [
                'titulo' => 'Novos pedidos',
                'subtitulo' => 'Aguardando preparo',
                'pedidos' => $pedidosAguardando,
                'classe' => 'coluna-aguardando'
            ],
            [
                'titulo' => 'Em preparação',
                'subtitulo' => 'Pedidos em separação',
                'pedidos' => $pedidosPreparacao,
                'classe' => 'coluna-preparacao'
            ],
            [
                'titulo' => 'Prontos',
                'subtitulo' => 'Aguardando retirada',
                'pedidos' => $pedidosProntos,
                'classe' => 'coluna-pronto'
            ]
        ];
        ?>

        <?php foreach ($colunasPainel as $coluna): ?>

            <section class="kds-coluna <?= $coluna['classe'] ?>">

            <div class="kds-coluna-topo">

         <div>
              <h2><?= escaparPainel($coluna['titulo']) ?></h2>
              <p><?= escaparPainel($coluna['subtitulo']) ?></p>
                   </div>

                  <span class="kds-coluna-badge">
                      <?= count($coluna['pedidos']) ?>
                  </span>

                </div>

                <div class="kds-coluna-lista">

                    <?php if (empty($coluna['pedidos'])): ?>

         <div class="kds-vazio">
                     Sem pedidos
               </div>

               <?php else: ?>

          <?php foreach ($coluna['pedidos'] as $pedido): ?>

                 <?php
              $statusAtual = $pedido['status'] ?? 'AGUARDANDO';

              $criadoEm = (int) ($pedido['criado_em'] ?? 0);

         $ehNovo =
      $statusAtual === 'AGUARDANDO'
         &&
         $criadoEm > 0
         &&
      (time() - $criadoEm) <= 60;

          $textoBotao = '';
          $novoStatus = '';
          $classeBotao = '';

     if ($statusAtual === 'AGUARDANDO') {
         $textoBotao = 'Iniciar preparação';
         $novoStatus = 'EM_PREPARACAO';
          $classeBotao = 'botao-preparar';
        } elseif ($statusAtual === 'EM_PREPARACAO') {
          $textoBotao = 'Marcar como pronto';
          $novoStatus = 'PRONTO';
          $classeBotao = 'botao-pronto';
         } elseif ($statusAtual === 'PRONTO') {
     $textoBotao = 'Retirar pedido';
      $novoStatus = 'FINALIZADO';
         $classeBotao = 'botao-finalizado';
          }
              ?>

        <article class="kds-card <?= $statusAtual === 'AGUARDANDO' ? 'pedido-novo' : '' ?>">

         <div class="kds-card-topo">

            <div>
         <span class="kds-label">
              Pedido
         </span>

      <strong class="kds-numero">
        #<?= escaparPainel((string) $pedido['numero']) ?>
          </strong>
             </div>

          <div class="kds-card-direita">


<div class="kds-card-direita">

    <?php if ($ehNovo): ?>

        <span class="selo-pedido-novo">
            NOVO
        </span>

    <?php endif; ?>

    <span class="kds-hora">
        <?= escaparPainel(
            (string) ($pedido['hora'] ?? '')
        ) ?>
    </span>

</div>

</div>



       </div>

         <div class="kds-cliente">
       <?= escaparPainel((string) $pedido['cliente']) ?>
         </div>

         <div class="kds-status kds-status-<?= strtolower(str_replace('_', '-', $statusAtual)) ?>">
             <?= escaparPainel((string) $statusAtual) ?>
          </div>

         <div class="kds-itens">

         <?php foreach ($pedido['itens'] as $item): ?>

         <div class="kds-item">
       <span>
             <?= escaparPainel((string) $item['nome']) ?>
             </span>

         <strong>
           <?= (int) $item['quantidade'] ?>x
         </strong>
           </div>

              <?php endforeach; ?>

                 </div>

      <div class="kds-total">
         <span>Total</span>

            <strong>
       R$
      <?= number_format((float) $pedido['total'], 2, ',', '.') ?>
             </strong>
             </div>

            <?php if ($novoStatus !== ''): ?>

          <form
                  action="./atualizar_status_pedido.php"
                      method="POST"
                          class="kds-form"
            >
                 <input
                    type="hidden"
                       name="numero"
                       value="<?= escaparPainel((string) $pedido['numero']) ?>"
            >

             <input
                    type="hidden"
                    name="status"
                      value="<?= escaparPainel($novoStatus) ?>"
         >

          <button
              type="submit"
                   class="kds-botao <?= $classeBotao ?>"
         >
                   <span><?= escaparPainel($textoBotao) ?></span>
                           <span>→</span>
                 </button>
             </form>

        

<?php if ($statusAtual === 'PRONTO'): ?>
    <button type="button" class="painel-imprimir-link">
        Imprimir
    </button>
<?php endif; ?>

<?php endif; ?>


      </article>

         <?php endforeach; ?>

             <?php endif; ?>

         </div>

     </section>

        <?php endforeach; ?>

    </div>

</main>

<script>

const intervaloAtualizacaoPainel = 8000;

setInterval(function () {

    window.location.reload();

}, intervaloAtualizacaoPainel);

</script>


</body>
</html>