<?php
// 1. Carrega a chave da API a partir do arquivo .env
$env = parse_ini_file(__DIR__ . '/.env');
$apiKey = $env['TMDB_API_KEY'] ?? '';

$filmeEscolhido = null;
$erro = null;

// 2. Executa a busca apenas quando o usuário clicar no botão (requisição POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($apiKey)) {
        $erro = 'Chave TMDB_API_KEY não encontrada no arquivo .env.';
    } else {
        // Sorteia uma página entre 1 e 50 dos filmes populares
        $paginaAleatoria = rand(1, 50);
        $url = "https://api.themoviedb.org/3/discover/movie?sort_by=popularity.desc&with_genres=28&api_key={$apiKey}&language=pt-BR&page={$paginaAleatoria}";

        // 3. Inicia o cURL para fazer a requisição HTTP na API
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Retorna o resultado como string em vez de imprimir na tela
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);          // Limite de 10 segundos de espera

        $resposta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErro = curl_error($ch);
        curl_close($ch);

        // 4. Verifica se a API respondeu com sucesso (código HTTP 200)
        if ($httpCode === 200 && $resposta) {
            $dados = json_decode($resposta, true);
            $listaFilmes = $dados['results'] ?? [];

            if (!empty($listaFilmes)) {
                // Sorteia um índice aleatório dentro dos 20 filmes da página
                $indiceAleatorio = array_rand($listaFilmes);
                $filmeEscolhido = $listaFilmes[$indiceAleatorio];
            } else {
                $erro = 'Nenhum filme retornado pela API.';
            }
        } else {
            $erro = "Erro ao conectar na API (HTTP: {$httpCode} | Detalhe: {$curlErro})";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Filme do Dia</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background-color: #121212;
            color: #f5f5f5;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        button {
            background-color: #e50914;
            color: white;
            border: none;
            padding: 14px 28px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }
        button:hover {
            background-color: #b20710;
        }
        .card {
            margin-top: 30px;
            background-color: #1e1e1e;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            max-width: 340px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.5);
        }
        .card img {
            width: 100%;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .card h2 {
            margin: 0 0 8px 0;
            font-size: 22px;
        }
        .card p {
            margin: 0;
            color: #aaaaaa;
            font-size: 16px;
        }
        .erro {
            margin-top: 20px;
            color: #ff6b6b;
            background: #2b1515;
            padding: 12px 20px;
            border-radius: 8px;
        }
    </style>
</head>
<body>

    <form method="POST">
        <button type="submit">Escolher filme do dia</button>
    </form>

    <?php if ($erro): ?>
        <div class="erro"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <?php if ($filmeEscolhido): ?>
        <?php
            $titulo = $filmeEscolhido['title'] ?? 'Título indisponível';
            // Extrai apenas os 4 primeiros dígitos da data (ex: "2024-05-10" -> "2024")
            $ano = !empty($filmeEscolhido['release_date']) ? substr($filmeEscolhido['release_date'], 0, 4) : 'Ano desconhecido';
            $posterPath = $filmeEscolhido['poster_path'] ?? null;
            $posterUrl = $posterPath ? "https://image.tmdb.org/t/p/w500{$posterPath}" : '';
        ?>
        <div class="card">
            <?php if ($posterUrl): ?>
                <img src="<?= htmlspecialchars($posterUrl) ?>" alt="Pôster de <?= htmlspecialchars($titulo) ?>">
            <?php endif; ?>
            <h2><?= htmlspecialchars($titulo) ?></h2>
            <p>Ano de lançamento: <strong><?= htmlspecialchars($ano) ?></strong></p>
        </div>
    <?php endif; ?>

</body>
</html>
