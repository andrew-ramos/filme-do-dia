<?php
// Define que a resposta deste endpoint sempre será JSON
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/MusicMatcherService.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'sucesso' => false,
        'erro'    => 'Método não permitido. Utilize GET.',
    ]);
    exit;
}

$eixos = ['energia', 'tensao', 'melancolia', 'grandiosidade', 'nostalgia', 'sensualidade'];
$vetorFilme = [];

foreach ($eixos as $eixo) {
    $valor = $_GET[$eixo] ?? null;
    if ($valor === null || !is_numeric($valor)) {
        http_response_code(400);
        echo json_encode([
            'sucesso' => false,
            'erro'    => "Parâmetro \"{$eixo}\" é obrigatório e deve ser numérico.",
        ]);
        exit;
    }
    $vetorFilme[$eixo] = (float) $valor;
}

try {
    $pdo = (new Database())->getConnection();
    $matcher = new MusicMatcherService($pdo);
    $musica = $matcher->encontrarMusicaCompativel($vetorFilme);

    // Mantém compatibilidade com o frontend que lê "capa"
    $musica['capa'] = $musica['url_capa'] ?? '';

    echo json_encode([
        'sucesso' => true,
        'musica'  => $musica,
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'erro'    => $e->getMessage(),
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'erro'    => $e->getMessage(),
    ]);
}
