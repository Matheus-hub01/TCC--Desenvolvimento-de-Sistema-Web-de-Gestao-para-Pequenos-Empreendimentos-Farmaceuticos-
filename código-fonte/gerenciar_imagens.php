<?php

require_once 'conexao.php';

/*
|--------------------------------------------------------------------------
| Funções auxiliares
|--------------------------------------------------------------------------
*/

function escaparImagem(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}


function buscarImagemExistente(
    string $codigoProduto,
    string $codigoBarra = ''
): ?string {

    $pastaServidor = __DIR__ . '/img/produtos/';
    $pastaSite = 'img/produtos/';

    $extensoes = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];

    $nomes = [];

    if ($codigoBarra !== '') {
        $nomes[] = trim($codigoBarra);
    }

    if ($codigoProduto !== '') {
        $nomes[] = trim($codigoProduto);
    }


    foreach ($nomes as $nome) {

        foreach ($extensoes as $extensao) {

            $arquivoServidor =
                $pastaServidor .
                $nome .
                '.' .
                $extensao;

            if (file_exists($arquivoServidor)) {

                return
                    $pastaSite .
                    $nome .
                    '.' .
                    $extensao;
            }
        }
    }


    return null;
}


/*
|--------------------------------------------------------------------------
| Salvar imagem pela URL
|--------------------------------------------------------------------------
*/

$mensagem = '';
$tipoMensagem = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar_url') {

        $codigoProduto =
            trim($_POST['codigo_produto'] ?? '');

        $codigoBarra =
            trim($_POST['codigo_barra'] ?? '');

        $urlImagem =
            trim($_POST['url_imagem'] ?? '');


        if (
            $urlImagem === '' ||
            !filter_var(
                $urlImagem,
                FILTER_VALIDATE_URL
            )
        ) {

            $mensagem =
                'Informe uma URL de imagem válida.';

            $tipoMensagem = 'erro';

        } else {

            /*
            |--------------------------------------------------------------------------
            | Nome do arquivo
            |--------------------------------------------------------------------------
            |
            | Preferimos código de barras.
            | Caso não exista, usamos CODPRODUTO.
            |
            */

            $nomeBase =
                $codigoBarra !== ''
                    ? $codigoBarra
                    : $codigoProduto;


            $nomeBase = preg_replace(
                '/[^0-9A-Za-z_-]/',
                '',
                $nomeBase
            );


            if ($nomeBase === '') {

                $mensagem =
                    'Não foi possível identificar o produto.';

                $tipoMensagem = 'erro';

            } else {

                /*
                |--------------------------------------------------------------------------
                | Baixa a imagem
                |--------------------------------------------------------------------------
                */

                $curl = curl_init();

                curl_setopt_array(
                    $curl,
                    [
                        CURLOPT_URL =>
                            $urlImagem,

                        CURLOPT_RETURNTRANSFER =>
                            true,

                        CURLOPT_FOLLOWLOCATION =>
                            true,

                        CURLOPT_MAXREDIRS =>
                            5,

                        CURLOPT_TIMEOUT =>
                            20,

                        CURLOPT_CONNECTTIMEOUT =>
                            10,

                        CURLOPT_USERAGENT =>
                            'Mozilla/5.0'
                    ]
                );


                $conteudo =
                    curl_exec($curl);

                $codigoHttp =
                    curl_getinfo(
                        $curl,
                        CURLINFO_HTTP_CODE
                    );


                curl_close($curl);


                if (
                    $conteudo === false ||
                    $codigoHttp < 200 ||
                    $codigoHttp >= 300
                ) {

                    $mensagem =
                        'Não foi possível baixar essa imagem.';

                    $tipoMensagem = 'erro';

                } elseif (
                    strlen($conteudo) > 8 * 1024 * 1024
                ) {

                    $mensagem =
                        'A imagem é maior que 8 MB.';

                    $tipoMensagem = 'erro';

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | Verifica se realmente é uma imagem
                    |--------------------------------------------------------------------------
                    */

                    $dadosImagem =
                        @getimagesizefromstring(
                            $conteudo
                        );


                    if ($dadosImagem === false) {

                        $mensagem =
                            'O endereço informado não contém uma imagem válida.';

                        $tipoMensagem = 'erro';

                    } else {

                        $mime =
                            $dadosImagem['mime']
                            ?? '';


                        $mapaExtensoes = [

                            'image/jpeg' =>
                                'jpg',

                            'image/png' =>
                                'png',

                            'image/webp' =>
                                'webp'
                        ];


                        if (
                            !isset(
                                $mapaExtensoes[$mime]
                            )
                        ) {

                            $mensagem =
                                'Formato não permitido. Use JPG, PNG ou WEBP.';

                            $tipoMensagem = 'erro';

                        } else {

                            $extensao =
                                $mapaExtensoes[$mime];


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
                            | Remove foto antiga do mesmo produto
                            |--------------------------------------------------------------------------
                            */

                            foreach (
                                [
                                    'jpg',
                                    'jpeg',
                                    'png',
                                    'webp'
                                ]
                                as $extAntiga
                            ) {

                                $arquivoAntigo =
                                    $pasta .
                                    $nomeBase .
                                    '.' .
                                    $extAntiga;


                                if (
                                    file_exists(
                                        $arquivoAntigo
                                    )
                                ) {

                                    unlink(
                                        $arquivoAntigo
                                    );
                                }
                            }


                            /*
                            |--------------------------------------------------------------------------
                            | Salva imagem
                            |--------------------------------------------------------------------------
                            */

                            $arquivoFinal =
                                $pasta .
                                $nomeBase .
                                '.' .
                                $extensao;


                            if (
                                file_put_contents(
                                    $arquivoFinal,
                                    $conteudo
                                ) !== false
                            ) {

                                $mensagem =
                                    'Imagem salva com sucesso para o produto ' .
                                    $codigoProduto .
                                    '.';

                                $tipoMensagem =
                                    'sucesso';

                            } else {

                                $mensagem =
                                    'Erro ao salvar a imagem na pasta img/produtos.';

                                $tipoMensagem =
                                    'erro';
                            }
                        }
                    }
                }
            }
        }
    }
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
    $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Conta produtos com e sem foto
|--------------------------------------------------------------------------
*/

$totalProdutos =
    count($produtos);

$totalComImagem = 0;
$totalSemImagem = 0;






foreach ($produtos as $produto) {

    $imagem = buscarImagemExistente(

        trim(
            (string)
            $produto['CODPRODUTO']
        ),

        trim(
            (string)
            ($produto['CODIGOBARRA'] ?? '')
        )
    );


    if ($imagem) {

        $totalComImagem++;

    } else {

        $totalSemImagem++;
    }
}


/*
|--------------------------------------------------------------------------
| Filtro da tela
|--------------------------------------------------------------------------
*/

$filtro =
    $_GET['filtro'] ?? 'sem';

    $pesquisa = trim((string) ($_GET['pesquisa'] ?? ''));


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
        Gerenciar imagens | PharmaPaz
    </title>


    <style>

        .acoes-imagem {
    margin-top: 15px;
}

.buscar-oficial {
    background: #eef7f4;
    color: #087f5b;

    border: 1px solid #cfe7df;
}

.buscar-oficial:hover {
    background: #def1ea;
}

.form-url {
    margin-top: 10px;
}

.form-url button {
    min-width: 90px;
}

        .acao-automatica {
    background: #ffffff;
    border: 1px solid #dfe7e4;
    border-radius: 18px;
    padding: 20px;
    margin-bottom: 22px;
}

.botao-automatico {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 50px;
    padding: 0 22px;

    border-radius: 12px;

    background: #087f5b;
    color: #ffffff;

    font-weight: 800;
    text-decoration: none;

    transition: .2s;
}

.botao-automatico:hover {
    background: #066648;
    transform: translateY(-1px);
}

.acao-automatica p {
    margin: 10px 0 0;
    color: #6b7280;
    font-size: 13px;
}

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


        .topo {

            background:
                #ffffff;

            border-bottom:
                1px solid #e5ebe9;

            padding:
                24px 5%;
        }


        .topo h1 {

            margin:
                0 0 6px;

            font-size:
                30px;
        }


        .topo p {

            margin:
                0;

            color:
                #6b7280;
        }


        .container {

            max-width:
                1500px;

            margin:
                0 auto;

            padding:
                30px;
        }


        .resumo {

            display:
                grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap:
                18px;

            margin-bottom:
                25px;
        }


        .resumo-card {

            background:
                #ffffff;

            border:
                1px solid #e5ebe9;

            border-radius:
                18px;

            padding:
                20px;

            box-shadow:
                0 6px 18px
                rgba(0,0,0,.05);
        }


        .resumo-card span {

            display:
                block;

            color:
                #6b7280;

            font-size:
                13px;

            margin-bottom:
                7px;
        }


        .resumo-card strong {

            font-size:
                28px;
        }


        .verde {

            color:
                #087f5b;
        }


        .vermelho {

            color:
                #dc2626;
        }


        .filtros {

            display:
                flex;

            gap:
                10px;

            margin-bottom:
                25px;
        }


        .filtros a {

            text-decoration:
                none;

            padding:
                11px 17px;

            border-radius:
                10px;

            background:
                #ffffff;

            color:
                #374151;

            border:
                1px solid #dfe7e4;

            font-weight:
                700;
        }


        .filtros a.ativo {

            background:
                #087f5b;

            color:
                #ffffff;

            border-color:
                #087f5b;
        }


        .mensagem {

            padding:
                15px 18px;

            border-radius:
                12px;

            margin-bottom:
                22px;

            font-weight:
                700;
        }


        .mensagem.sucesso {

            background:
                #e6f8ee;

            color:
                #087f5b;
        }


        .mensagem.erro {

            background:
                #fee2e2;

            color:
                #b91c1c;
        }


        .grade {

            display:
                grid;

            grid-template-columns:
                repeat(
                    auto-fill,
                    minmax(330px, 1fr)
                );

            gap:
                20px;
        }


        .produto {

            background:
                #ffffff;

            border:
                1px solid #e5ebe9;

            border-radius:
                20px;

            padding:
                18px;

            box-shadow:
                0 7px 22px
                rgba(0,0,0,.05);
        }


        .imagem {

            height:
                190px;

            background:
                #f8faf9;

            border-radius:
                14px;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            margin-bottom:
                16px;
        }


        .imagem img {

            max-width:
                90%;

            max-height:
                170px;

            object-fit:
                contain;
        }


        .sem-imagem {

            color:
                #9ca3af;

            font-weight:
                700;

            text-align:
                center;
        }


        .produto h3 {

            font-size:
                16px;

            line-height:
                1.4;

            margin:
                0 0 12px;
        }


        .dados {

            font-size:
                12px;

            color:
                #6b7280;

            line-height:
                1.7;

            margin-bottom:
                15px;
        }


        .status {

            display:
                inline-block;

            padding:
                6px 10px;

            border-radius:
                999px;

            font-size:
                11px;

            font-weight:
                800;

            margin-bottom:
                15px;
        }


        .status-ok {

            background:
                #e6f8ee;

            color:
                #087f5b;
        }


        .status-falta {

            background:
                #fff1f2;

            color:
                #be123c;
        }


        .buscar {

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            height:
                44px;

            border-radius:
                11px;

            text-decoration:
                none;

            background:
                #f3f4f6;

            color:
                #1f2937;

            font-weight:
                700;

            margin-bottom:
                10px;
        }


        .buscar:hover {

            background:
                #e5e7eb;
        }


        .form-url {

            display:
                flex;

            gap:
                8px;
        }


        .form-url input {

            min-width:
                0;

            flex:
                1;

            height:
                44px;

            border:
                1px solid #d1d5db;

            border-radius:
                10px;

            padding:
                0 12px;

            outline:
                none;
        }


        .form-url input:focus {

            border-color:
                #087f5b;
        }


        .form-url button {

            height:
                44px;

            border:
                none;

            border-radius:
                10px;

            padding:
                0 15px;

            background:
                #087f5b;

            color:
                #ffffff;

            cursor:
                pointer;

            font-weight:
                800;
        }


        .form-url button:hover {

            background:
                #066648;
        }


        @media (
            max-width: 700px
        ) {

            .resumo {

                grid-template-columns:
                    1fr;
            }


            .container {

                padding:
                    18px;
            }
        }


.pesquisa-produtos {
    display: flex;
    gap: 10px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.pesquisa-produtos input[type="search"] {
    flex: 1;
    min-width: 220px;
    height: 48px;
    padding: 0 15px;
    border: 1px solid #dfe7e4;
    border-radius: 11px;
    font-size: 15px;
    outline: none;
}

.pesquisa-produtos input:focus {
    border-color: #087f5b;
}

.pesquisa-produtos button {
    height: 48px;
    padding: 0 22px;
    border: none;
    border-radius: 11px;
    background: #087f5b;
    color: white;
    font-weight: 700;
    cursor: pointer;
}


    </style>

</head>


<body>


<header class="topo">

    <h1>
        Imagens dos produtos
    </h1>

    <p>
        Gerencie as fotos utilizadas no site da PharmaPaz.
    </p>

</header>


<main class="container">


    <?php if ($mensagem !== ''): ?>

        <div
            class="mensagem <?= escaparImagem($tipoMensagem) ?>"
        >

            <?= escaparImagem($mensagem) ?>

        </div>

    <?php endif; ?>


    <section class="resumo">

        <div class="resumo-card">

            <span>
                Produtos encontrados
            </span>

            <strong>
                <?= $totalProdutos ?>
            </strong>

        </div>


        <div class="resumo-card">

            <span>
                Com imagem
            </span>

            <strong class="verde">
                <?= $totalComImagem ?>
            </strong>

        </div>


        <div class="resumo-card">

            <span>
                Sem imagem
            </span>

            <strong class="vermelho">
                <?= $totalSemImagem ?>
            </strong>

        </div>

    </section>

    <div class="acao-automatica">

    <a
        href="buscar_imagens_automaticas.php?inicio=0"
        class="botao-automatico"
    >
        ⚡ Buscar imagens automaticamente
    </a>

    <p>
        O sistema pesquisa pelas imagens usando
        o código de barras dos produtos.
    </p>

</div>



<form method="GET" class="pesquisa-produtos">

    <input type="hidden" name="filtro" value="todos">

    <input
        type="search"
        name="pesquisa"
        placeholder="Pesquise pelo nome, código ou código de barras"
        value="<?= escaparImagem($pesquisa) ?>"
        aria-label="Pesquisar produtos"
    >

    <button type="submit">
        Pesquisar
    </button>

</form>



    <div class="filtros">

        
<a
    href="?filtro=sem&amp;pesquisa=<?= urlencode($pesquisa) ?>"
    class="<?= $filtro === 'sem' ? 'ativo' : '' ?>"
>
    Sem imagem
</a>

<a
    href="?filtro=com&amp;pesquisa=<?= urlencode($pesquisa) ?>"
    class="<?= $filtro === 'com' ? 'ativo' : '' ?>"
>
    Com imagem
</a>

<a
    href="?filtro=todos&amp;pesquisa=<?= urlencode($pesquisa) ?>"
    class="<?= $filtro === 'todos' ? 'ativo' : '' ?>"
>
    Todos
</a>


    </div>


    <section class="grade">


        <?php foreach ($produtos as $produto): ?>


            <?php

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


           
$nome =
    trim(
        (string)
        $produto['NOME_PRODUTO']
    );


// Pesquisa pelo nome, código ou código de barras
if (
    $pesquisa !== '' &&
    stripos($nome, $pesquisa) === false &&
    stripos($codigoProduto, $pesquisa) === false &&
    stripos($codigoBarra, $pesquisa) === false
) {
    continue;
}


$imagem =
    buscarImagemExistente(
        $codigoProduto,
        $codigoBarra
    );



            if (
                $filtro === 'sem' &&
                $imagem !== null
            ) {

                continue;
            }


            if (
                $filtro === 'com' &&
                $imagem === null
            ) {

                continue;
            }


            $termoPesquisa =
    trim(
        $codigoBarra .
        ' ' .
        $nome .
        ' embalagem oficial produto fundo branco'
    );

            $urlGoogle =
                'https://www.google.com/search?tbm=isch&q=' .
                urlencode(
                    $termoPesquisa
                );

            ?>


            <article class="produto">


                <div class="imagem">


                    <?php if ($imagem): ?>


                        <img
                            src="<?= escaparImagem($imagem) ?>?v=<?= time() ?>"
                            alt="<?= escaparImagem($nome) ?>"
                        >


                    <?php else: ?>


                        <div class="sem-imagem">

                            Sem imagem

                        </div>


                    <?php endif; ?>


                </div>


                <?php if ($imagem): ?>

    <span class="status status-ok">
        COM IMAGEM
    </span>

    <span class="dica-imagem">
        Se a foto não estiver boa, pesquise uma embalagem oficial abaixo.
    </span>

<?php else: ?>

                    <span class="status status-falta">
                        SEM IMAGEM
                    </span>

                <?php endif; ?>


                <h3>
                    <?= escaparImagem($nome) ?>
                </h3>


                <div class="dados">

                    Código:
                    <?= escaparImagem($codigoProduto) ?>

                    <br>

                    Código de barras:

                    <?= $codigoBarra !== ''
                        ? escaparImagem($codigoBarra)
                        : 'Não cadastrado'
                    ?>

                </div>


                <div class="acoes-imagem">

    <a
        href="<?= escaparImagem($urlGoogle) ?>"
        target="_blank"
        rel="noopener noreferrer"
        class="buscar buscar-oficial"
    >
        🔎 Pesquisar embalagem oficial
    </a>


    <form
        method="POST"
        class="form-url"
    >

        <input
            type="hidden"
            name="acao"
            value="salvar_url"
        >


        <input
            type="hidden"
            name="codigo_produto"
            value="<?= escaparImagem($codigoProduto) ?>"
        >


        <input
            type="hidden"
            name="codigo_barra"
            value="<?= escaparImagem($codigoBarra) ?>"
        >


        <input
            type="url"
            name="url_imagem"
            placeholder="<?= $imagem ? 'Cole a nova URL da imagem' : 'Cole a URL da imagem' ?>"
            required
        >


        <button type="submit">

            <?= $imagem ? 'Substituir' : 'Salvar' ?>

        </button>

    </form>

</div>


            </article>


        <?php endforeach; ?>


    </section>


</main>


</body>

</html>