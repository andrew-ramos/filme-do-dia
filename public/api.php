<?php
// Define que a resposta deste arquivo sempre será JSON, não HTML
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/TmdbService.php';

$env = parse_ini_file(__DIR__ . '/../.env');
$apiKey = $env['TMDB_API_KEY'] ?? '';

try {
    $tmdb = new TmdbService($apiKey);
    $filme = $tmdb->buscarFilmeAleatorio();

    // Retorna status HTTP 200 e os dados do filme convertidos em texto JSON
    echo json_encode([
        'sucesso' => true,
        'filme'   => $filme
    ]);
} catch (Exception $e) {
    // Em caso de erro, retorna status HTTP 500 e a mensagem amigável em JSON
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'erro'    => $e->getMessage()
    ]);
}
