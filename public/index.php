<?php
// __DIR__ aponta para /public, então '/..' volta um nível para achar o .env e a pasta /src
require_once __DIR__ . '/../src/TmdbService.php';

$env = parse_ini_file(__DIR__ . '/../.env');
$apiKey = $env['TMDB_API_KEY'] ?? '';

$filme = null;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $tmdb = new TmdbService($apiKey);
        $filme = $tmdb->buscarFilmeAleatorio();
    } catch (Exception $e) {
        // Captura de forma amigável qualquer erro lançado dentro do TmdbService
        $erro = $e->getMessage();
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

    <?php if ($filme): ?>
        <div class="card">
            <?php if (!empty($filme['poster'])): ?>
                <img src="<?= htmlspecialchars($filme['poster']) ?>" alt="Pôster de <?= htmlspecialchars($filme['titulo']) ?>">
            <?php endif; ?>
            <h2><?= htmlspecialchars($filme['titulo']) ?></h2>
            <p>Ano de lançamento: <strong><?= htmlspecialchars($filme['ano']) ?></strong></p>
        </div>
    <?php endif; ?>

</body>
</html>
