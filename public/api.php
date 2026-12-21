<?php
// Define que a resposta deste arquivo sempre será JSON, não HTML
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/TmdbService.php';
require_once __DIR__ . '/../src/MovieAnalyzerService.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'sucesso' => false,
        'erro'    => 'Método não permitido. Utilize GET.',
    ]);
    exit;
}

$env = parse_ini_file(__DIR__ . '/../.env');
$apiKey = $env['TMDB_API_KEY'] ?? '';

try {
    $tmdb = new TmdbService($apiKey);

    if (isset($_GET['busca'])) {
        $resultados = $tmdb->buscarFilmesPorTitulo((string) $_GET['busca']);
        echo json_encode([
            'sucesso'    => true,
            'resultados' => $resultados,
        ]);
        exit;
    }

    if (isset($_GET['id'])) {
        $idValido = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($idValido === false || (int) $idValido <= 0) {
            throw new InvalidArgumentException('Parâmetro "id" deve ser um inteiro positivo.');
        }
        $filme = $tmdb->buscarDetalhesFilme((int) $idValido);
    } else {
        $filme = $tmdb->buscarFilmeAleatorio();
    }

    $pdo = (new Database())->getConnection();
    $analyzer = new MovieAnalyzerService($pdo);
    $analise = $analyzer->analisar($filme);

    // Retorna status HTTP 200 com os dados do filme e o perfil vetorial calculado
    echo json_encode([
        'sucesso' => true,
        'filme'   => $filme,
        'analise' => $analise,
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'erro'    => $e->getMessage(),
    ]);
} catch (Exception $e) {
    // Em caso de erro, retorna status HTTP 500 e a mensagem amigável em JSON
    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'erro'    => $e->getMessage(),
    ]);
}
