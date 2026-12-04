<?php

require_once 'conexao.php';

set_time_limit(0);

date_default_timezone_set('America/Sao_Paulo');



$porLote = 20;

$inicio = max(
    0,
    (int) ($_GET['inicio'] ?? 0)
);

$totalEncontradasAnterior = max(
    0,
    (int) ($_GET['encontradas'] ?? 0)
);

$totalConsultadasAnterior = max(
    0,
    (int) ($_GET['consultadas'] ?? 0)
);


/*
|--------------------------------------------------------------------------
| Verifica imagem local
|--------------------------------------------------------------------------
*/

function imagemLocalExiste(
    string $codigoProduto,
    string $codigoBarra
): bool {

    $pasta = __DIR__ . '/img/produtos/';

    $extensoes = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];

    $nomes = [];

    if ($codigoBarra !== '') {
        $nomes[] = $codigoBarra;
    }

    if ($codigoProduto !== '') {
        $nomes[] = $codigoProduto;
    }


    foreach ($nomes as $nome) {

        foreach ($extensoes as $extensao) {

            $arquivo =
                $pasta .
                $nome .
                '.' .
                $extensao;

            if (file_exists($arquivo)) {
                return true;
            }
        }
    }


    return false;
}


/*
|--------------------------------------------------------------------------
| Faz uma requisição HTTP
|--------------------------------------------------------------------------
*/

function requisicaoCurl(
    string $url,
    int $timeout = 12
): ?string {

    if (!function_exists('curl_init')) {
        return null;
    }


    $curl = curl_init();

    curl_setopt_array(
        $curl,
        [
            CURLOPT_URL => $url,

            CURLOPT_RETURNTRANSFER => true,

            CURLOPT_FOLLOWLOCATION => true,

            CURLOPT_MAXREDIRS => 5,

            CURLOPT_CONNECTTIMEOUT => 5,

            CURLOPT_TIMEOUT => $timeout,

            CURLOPT_ENCODING => '',

            CURLOPT_USERAGENT =>
                'PharmaPazTCC/1.0 (projeto academico)'
        ]
    );


    $resposta = curl_exec($curl);

    $codigoHttp = curl_getinfo(
        $curl,
        CURLINFO_HTTP_CODE
    );


    curl_close($curl);


    if (
        $resposta === false ||
        $codigoHttp < 200 ||
        $codigoHttp >= 300
    ) {
        return null;
    }


    return $resposta;
}


/*
|--------------------------------------------------------------------------
| Procura produto pelo código de barras
|--------------------------------------------------------------------------
*/

function buscarImagemPublica(
    string $codigoBarra
): ?array {

    /*
    |--------------------------------------------------------------------------
    | Só pesquisamos quando existe um código de barras razoável
    |--------------------------------------------------------------------------
    */

    $codigoBarra = preg_replace(
        '/\D/',
        '',
        $codigoBarra
    );


    if (
        strlen($codigoBarra) < 8 ||
        strlen($codigoBarra) > 14
    ) {
        return null;
    }


    /*
    |--------------------------------------------------------------------------
    | product_type=all permite procurar entre os tipos suportados
    |--------------------------------------------------------------------------
    */

    $url =
        'https://world.openfoodfacts.org/api/v2/product/' .
        rawurlencode($codigoBarra) .
        '.json?' .
        http_build_query(
            [
                'product_type' => 'all',

                'fields' =>
                    'code,product_name,image_front_url,image_url'
            ]
        );


    $resposta = requisicaoCurl(
        $url,
        10
    );


    if ($resposta === null) {
        return null;
    }


    $dados = json_decode(
        $resposta,
        true
    );


    if (
        !is_array($dados) ||
        (int) ($dados['status'] ?? 0) !== 1
    ) {
        return null;
    }


    $produto =
        $dados['product'] ?? [];


    /*
    |--------------------------------------------------------------------------
    | Preferimos a imagem frontal
    |--------------------------------------------------------------------------
    */

    $urlImagem =
        trim(
            (string)
            ($produto['image_front_url'] ?? '')
        );


    if ($urlImagem === '') {

        $urlImagem =
            trim(
                (string)
                ($produto['image_url'] ?? '')
            );
    }


    if (
        $urlImagem === '' ||
        !filter_var(
            $urlImagem,
            FILTER_VALIDATE_URL
        )
    ) {
        return null;
    }


    return [
        'imagem' => $urlImagem,

        'nome' =>
            trim(
                (string)
                ($produto['product_name'] ?? '')
            )
    ];
}


/*
|--------------------------------------------------------------------------
| Baixa e salva a imagem
|--------------------------------------------------------------------------
*/

function salvarImagemAutomatica(
    string $urlImagem,
    string $codigoBarra
): bool {

    $conteudo =
        requisicaoCurl(
            $urlImagem,
            15
        );


    if ($conteudo === null) {
        return false;
    }


    /*
    |--------------------------------------------------------------------------
    | Evita arquivos muito grandes
    |--------------------------------------------------------------------------
    */

    if (
        strlen($conteudo) >
        8 * 1024 * 1024
    ) {
        return false;
    }


    /*
    |--------------------------------------------------------------------------
    | Confirma que realmente é imagem
    |--------------------------------------------------------------------------
    */

    $infoImagem =
        @getimagesizefromstring(
            $conteudo
        );


    if ($infoImagem === false) {
        return false;
    }


    $mime =
        $infoImagem['mime']
        ?? '';


    $extensoes = [

        'image/jpeg' => 'jpg',

        'image/png' => 'png',

        'image/webp' => 'webp'
    ];


    if (
        !isset(
            $extensoes[$mime]
        )
    ) {
        return false;
    }


    $extensao =
        $extensoes[$mime];


    $codigoBarra = preg_replace(
        '/[^0-9A-Za-z_-]/',
        '',
        $codigoBarra
    );


    if ($codigoBarra === '') {
        return false;
    }


    $pasta =
        __DIR__ .
        '/img/produtos/';


    if (!is_dir($pasta)) {

        mkdir(
            $pasta,
            0777,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Remove uma eventual versão anterior
    |--------------------------------------------------------------------------
    */

    foreach (
        [
            'jpg',
            'jpeg',
            'png',
            'webp'
        ]
        as $extensaoAntiga
    ) {

        $antigo =
            $pasta .
            $codigoBarra .
            '.' .
            $extensaoAntiga;


        if (file_exists($antigo)) {

            @unlink($antigo);
        }
    }


    $arquivo =
        $pasta .
        $codigoBarra .
        '.' .
        $extensao;


    return file_put_contents(
        $arquivo,
        $conteudo
    ) !== false;
}


/*
|--------------------------------------------------------------------------
| Busca produtos do Firebird
|--------------------------------------------------------------------------
*/

$sql = "

    SELECT

        P.CODPRODUTO,

        P.DESCRICAOVENDA
            AS NOME_PRODUTO,

        (
            SELECT FIRST 1
                CB.CODIGOBARRA

            FROM
                PRODUTOCODIGOBARRA CB

            WHERE
                CB.CODPRODUTO =
                P.CODPRODUTO

        ) AS CODIGOBARRA,

        SUM(E.QTDEESTOQUE)
            AS ESTOQUE

    FROM
        PRODUTO P

    INNER JOIN ESTOQUE E
        ON E.CODPRODUTO =
           P.CODPRODUTO

    WHERE

        COALESCE(
            P.STDESATIVADO,
            '0'
        ) <> '1'

        AND
        P.PRECOUNITARIOVENDA > 0

        AND
        E.CODORGANIZACAO = '001'

    GROUP BY

        P.CODPRODUTO,

        P.DESCRICAOVENDA,

        P.PRECOUNITARIOVENDA

    HAVING

        SUM(E.QTDEESTOQUE) > 0

    ORDER BY

        P.DESCRICAOVENDA

";


$stmt =
    $pdo->prepare($sql);

$stmt->execute();

$produtos =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


$totalProdutos =
    count($produtos);


$fim =
    min(
        $inicio + $porLote,
        $totalProdutos
    );


/*
|--------------------------------------------------------------------------
| Estatísticas desta rodada
|--------------------------------------------------------------------------
*/

$consultadasLote = 0;

$encontradasLote = 0;

$jaPossuiImagem = 0;

$semCodigoBarras = 0;

$naoEncontradas = 0;


/*
|--------------------------------------------------------------------------
| Processa lote
|--------------------------------------------------------------------------
*/

for (
    $indice = $inicio;
    $indice < $fim;
    $indice++
) {

    $produto =
        $produtos[$indice];


    $codigoProduto =
        trim(
            (string)
            $produto['CODPRODUTO']
        );


    $codigoBarra =
        trim(
            (string)
            ($produto['CODIGOBARRA'] ?? '')
        );


    /*
    |--------------------------------------------------------------------------
    | Produto já possui foto
    |--------------------------------------------------------------------------
    */

    if (
        imagemLocalExiste(
            $codigoProduto,
            $codigoBarra
        )
    ) {

        $jaPossuiImagem++;

        continue;
    }


    $codigoLimpo =
        preg_replace(
            '/\D/',
            '',
            $codigoBarra
        );


    if (
        strlen($codigoLimpo) < 8 ||
        strlen($codigoLimpo) > 14
    ) {

        $semCodigoBarras++;

        continue;
    }


    $consultadasLote++;


    /*
    |--------------------------------------------------------------------------
    | Consulta base pública
    |--------------------------------------------------------------------------
    */

    $resultado =
        buscarImagemPublica(
            $codigoLimpo
        );


    if (
        $resultado !== null &&
        salvarImagemAutomatica(
            $resultado['imagem'],
            $codigoLimpo
        )
    ) {

        $encontradasLote++;

    } else {

        $naoEncontradas++;
    }


    /*
    |--------------------------------------------------------------------------
    | Pequena pausa para não bombardear a API
    |--------------------------------------------------------------------------
    */

    usleep(700000);
}


/*
|--------------------------------------------------------------------------
| Totais acumulados
|--------------------------------------------------------------------------
*/

$totalEncontradas =
    $totalEncontradasAnterior +
    $encontradasLote;


$totalConsultadas =
    $totalConsultadasAnterior +
    $consultadasLote;


$proximoInicio =
    $fim;


$concluido =
    $proximoInicio >=
    $totalProdutos;


$porcentagem =
    $totalProdutos > 0
        ? round(
            (
                $proximoInicio /
                $totalProdutos
            ) * 100,
            1
        )
        : 100;


function escaparAuto(
    string $valor
): string {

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
        Busca automática de imagens
    </title>


    <?php if (!$concluido): ?>

        <meta
            http-equiv="refresh"
            content="3;url=buscar_imagens_automaticas.php?inicio=<?= $proximoInicio ?>&encontradas=<?= $totalEncontradas ?>&consultadas=<?= $totalConsultadas ?>"
        >

    <?php endif; ?>


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                #f4f7f6;

            color:
                #1f2937;
        }


        .pagina {

            max-width:
                820px;

            margin:
                60px auto;

            padding:
                30px;
        }


        .card {

            background:
                #ffffff;

            border:
                1px solid #e5ebe9;

            border-radius:
                24px;

            padding:
                35px;

            box-shadow:
                0 12px 35px
                rgba(0, 0, 0, .07);
        }


        h1 {

            margin:
                0 0 8px;

            font-size:
                30px;
        }


        .descricao {

            margin:
                0 0 28px;

            color:
                #6b7280;

            line-height:
                1.5;
        }


        .barra {

            width:
                100%;

            height:
                18px;

            background:
                #e9efed;

            border-radius:
                999px;

            overflow:
                hidden;

            margin-bottom:
                10px;
        }


        .barra div {

            height:
                100%;

            background:
                #087f5b;

            border-radius:
                inherit;

            transition:
                width .3s;
        }


        .porcentagem {

            text-align:
                right;

            font-weight:
                800;

            color:
                #087f5b;

            margin-bottom:
                28px;
        }


        .estatisticas {

            display:
                grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap:
                14px;

            margin-bottom:
                28px;
        }


        .estatistica {

            background:
                #f8faf9;

            border-radius:
                15px;

            padding:
                18px;
        }


        .estatistica span {

            display:
                block;

            color:
                #6b7280;

            font-size:
                12px;

            margin-bottom:
                6px;
        }


        .estatistica strong {

            font-size:
                23px;
        }


        .verde {

            color:
                #087f5b;
        }


        .aviso {

            padding:
                16px;

            border-radius:
                12px;

            background:
                #fff8e6;

            color:
                #805500;

            line-height:
                1.5;

            margin-bottom:
                22px;
        }


        .sucesso {

            padding:
                18px;

            border-radius:
                14px;

            background:
                #e6f8ee;

            color:
                #087f5b;

            font-weight:
                800;

            margin-bottom:
                22px;
        }


        .acoes {

            display:
                flex;

            gap:
                12px;

            flex-wrap:
                wrap;
        }


        .botao {

            display:
                inline-flex;

            align-items:
                center;

            justify-content:
                center;

            min-height:
                48px;

            padding:
                0 20px;

            border-radius:
                12px;

            text-decoration:
                none;

            font-weight:
                800;
        }


        .botao-verde {

            background:
                #087f5b;

            color:
                #ffffff;
        }


        .botao-secundario {

            background:
                #eef2f1;

            color:
                #374151;
        }


        @media (
            max-width: 600px
        ) {

            .pagina {

                margin:
                    20px auto;

                padding:
                    15px;
            }


            .card {

                padding:
                    24px;
            }


            .estatisticas {

                grid-template-columns:
                    1fr;
            }
        }

    </style>

</head>


<body>

<main class="pagina">

    <section class="card">


        <?php if ($concluido): ?>

            <h1>
                Busca concluída
            </h1>

            <p class="descricao">
                Todos os produtos foram verificados.
            </p>

        <?php else: ?>

            <h1>
                Buscando imagens...
            </h1>

            <p class="descricao">
                Pode deixar esta página aberta.
                Ela continuará automaticamente.
            </p>

        <?php endif; ?>


        <div class="barra">

            <div
                style="width: <?= $porcentagem ?>%"
            ></div>

        </div>


        <div class="porcentagem">

            <?= $porcentagem ?>%

            •

            <?= $proximoInicio ?>
            de
            <?= $totalProdutos ?>

        </div>


        <div class="estatisticas">


            <div class="estatistica">

                <span>
                    Consultadas até agora
                </span>

                <strong>
                    <?= $totalConsultadas ?>
                </strong>

            </div>


            <div class="estatistica">

                <span>
                    Imagens encontradas
                </span>

                <strong class="verde">
                    <?= $totalEncontradas ?>
                </strong>

            </div>


            <div class="estatistica">

                <span>
                    Encontradas neste lote
                </span>

                <strong class="verde">
                    <?= $encontradasLote ?>
                </strong>

            </div>


            <div class="estatistica">

                <span>
                    Não encontradas neste lote
                </span>

                <strong>
                    <?= $naoEncontradas ?>
                </strong>

            </div>


        </div>


        <?php if (!$concluido): ?>

            <div class="aviso">

                A busca está rodando em lotes de
                <?= $porLote ?> produtos.

                <br>

                Não feche esta aba se quiser que ela
                continue automaticamente.

            </div>

        <?php else: ?>

            <div class="sucesso">

                Foram adicionadas automaticamente

                <?= $totalEncontradas ?>

                imagens.

            </div>

        <?php endif; ?>


        <div class="acoes">

            <a
                href="gerenciar_imagens.php"
                class="botao botao-secundario"
            >
                Parar e voltar
            </a>


            <?php if ($concluido): ?>

                <a
                    href="gerenciar_imagens.php?filtro=sem"
                    class="botao botao-verde"
                >
                    Ver produtos que faltaram
                </a>

            <?php endif; ?>

        </div>


    </section>

</main>

</body>

</html>