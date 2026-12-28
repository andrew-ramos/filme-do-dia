<?php
// Define que a resposta deste endpoint sempre será JSON
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/MusicMatcherService.php';
require_once __DIR__ . '/../src/DeezerService.php';
require_once __DIR__ . '/../src/SoundtrackFinderService.php';
require_once __DIR__ . '/../src/MusicIngestionService.php';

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

$incluirPlaylist = filter_var($_GET['playlist'] ?? false, FILTER_VALIDATE_BOOLEAN);
$ingerirTrilha = filter_var($_GET['ingerir'] ?? false, FILTER_VALIDATE_BOOLEAN);
$tituloFilme = trim((string) ($_GET['titulo'] ?? ''));
$tituloOriginal = trim((string) ($_GET['titulo_original'] ?? ''));
$anoFilme = isset($_GET['ano']) && filter_var($_GET['ano'], FILTER_VALIDATE_INT) !== false
    ? (int) $_GET['ano']
    : null;

try {
    $pdo = (new Database())->getConnection();
    $matcher = new MusicMatcherService($pdo);
    $musica = $matcher->encontrarMusicaCompativel($vetorFilme);

    // Mantém compatibilidade com o frontend que lê "capa" e explicita origem do match
    $musica['capa'] = $musica['url_capa'] ?? '';
    $musica['origem_match'] = $musica['origem_match'] ?? 'vector';

    $resposta = [
        'sucesso' => true,
        'musica'  => $musica,
    ];

    if ($incluirPlaylist) {
        $playlist = [];
        $chavesIncluidas = [];
        $limiteTrilha = 5;
        $limiteVetorial = 10;

        // 1. Trilha oficial licenciada (prioriza título original; fallback para título traduzido)
        $titulosBusca = array_values(array_unique(array_filter(
            [$tituloOriginal, $tituloFilme],
            fn (string $t): bool => $t !== ''
        )));

        if (empty($titulosBusca) && $ingerirTrilha) {
            $resposta['ingestao_info'] = 'Título do filme não informado; busca de trilha ignorada.';
        } elseif (!empty($titulosBusca)) {
            try {
                $finder = new SoundtrackFinderService(new DeezerService());
                $trilha = [];
                $tituloUsado = $titulosBusca[0];

                foreach ($titulosBusca as $candidatoTitulo) {
                    $tituloUsado = $candidatoTitulo;
                    $trilha = $finder->buscarCandidatos($candidatoTitulo, $anoFilme, $limiteTrilha);
                    if (!empty($trilha)) {
                        break;
                    }
                }

                if ($ingerirTrilha) {
                    if (empty($trilha)) {
                        $tentados = implode(' / ', $titulosBusca);
                        $resposta['ingestao_info'] = "Nenhuma faixa licenciada encontrada para \"{$tentados}\".";
                    } else {
                        try {
                            $ingestion = new MusicIngestionService($pdo);
                            $resposta['ingestao'] = $ingestion->ingerirLote($trilha);
                            $resposta['ingestao_titulo_usado'] = $tituloUsado;
                        } catch (Throwable $e) {
                            // Ingestão opt-in nunca deve quebrar o carregamento principal, mas registra o motivo
                            error_log('[musica.php][ingestao] ' . $e->getMessage());
                            $resposta['ingestao_erro'] = $e->getMessage();
                        }
                    }
                }

                foreach ($trilha as $faixa) {
                    $chave = strtolower(trim((string) ($faixa['artista'] ?? ''))) . '|' . strtolower(trim((string) ($faixa['titulo'] ?? '')));
                    if (isset($chavesIncluidas[$chave])) {
                        continue;
                    }
                    $chavesIncluidas[$chave] = true;

                    $playlist[] = [
                        'titulo'       => $faixa['titulo'] ?? '',
                        'artista'      => $faixa['artista'] ?? '',
                        'album'        => $faixa['album'] ?? '',
                        'ano'          => $faixa['ano'] ?? null,
                        'capa'         => $faixa['url_capa'] ?? '',
                        'url_capa'     => $faixa['url_capa'] ?? '',
                        'url_preview'  => $faixa['url_preview'] ?? null,
                        'url_externa'  => $faixa['url_externa'] ?? '',
                        'deezer_id'    => $faixa['deezer_id'] ?? null,
                        'origem_match' => 'soundtrack',
                    ];
                }
            } catch (Throwable $e) {
                error_log('[musica.php][soundtrack] ' . $e->getMessage());
                if ($ingerirTrilha) {
                    $resposta['ingestao_erro'] = $e->getMessage();
                }
            }
        }

        // 2. Faixas por afinidade vetorial do SQLite (apenas vetor_calibrado = 1)
        $vetoriais = $matcher->ranquearMusicas($vetorFilme, $limiteVetorial);
        foreach ($vetoriais as $faixa) {
            $chave = strtolower(trim((string) ($faixa['artista'] ?? ''))) . '|' . strtolower(trim((string) ($faixa['titulo'] ?? '')));
            if (isset($chavesIncluidas[$chave])) {
                continue;
            }
            $chavesIncluidas[$chave] = true;

            $faixa['capa'] = $faixa['url_capa'] ?? '';
            $faixa['origem_match'] = 'vector';
            $playlist[] = $faixa;
        }

        $resposta['playlist'] = $playlist;
    }

    echo json_encode($resposta);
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
