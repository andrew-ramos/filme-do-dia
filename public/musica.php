<?php
// Define que a resposta deste endpoint sempre será JSON
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/DeezerService.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'sucesso' => false,
        'erro'    => 'Método não permitido. Utilize GET.',
    ]);
    exit;
}

$anoParam = $_GET['ano'] ?? null;
if ($anoParam === null || filter_var($anoParam, FILTER_VALIDATE_INT) === false) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'erro'    => 'Parâmetro "ano" é obrigatório e deve ser um número inteiro válido.',
    ]);
    exit;
}

try {
    $deezer = new DeezerService();
    $musica = $deezer->buscarMusicaPopularPorAno((int) $anoParam);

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
