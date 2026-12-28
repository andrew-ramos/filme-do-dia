<?php

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/DeezerService.php';
require_once __DIR__ . '/../src/SoundtrackFinderService.php';
require_once __DIR__ . '/../src/MusicIngestionService.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script deve ser executado via linha de comando (CLI)." . PHP_EOL);
    exit(1);
}

$args = array_slice($argv, 1);
$dryRun = false;
$limite = 10;
$posicionais = [];

foreach ($args as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (str_starts_with($arg, '--limite=')) {
        $valor = substr($arg, strlen('--limite='));
        if (filter_var($valor, FILTER_VALIDATE_INT) === false || (int) $valor < 1) {
            fwrite(STDERR, "Parâmetro --limite deve ser um inteiro positivo." . PHP_EOL);
            exit(1);
        }
        $limite = (int) $valor;
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Uso: php bin/ingest-soundtrack.php \"Título do Filme\" [ano] [--limite=10] [--dry-run]" . PHP_EOL;
        exit(0);
    } else {
        $posicionais[] = $arg;
    }
}

$tituloFilme = trim($posicionais[0] ?? '');
if ($tituloFilme === '') {
    fwrite(STDERR, "Uso: php bin/ingest-soundtrack.php \"Título do Filme\" [ano] [--limite=10] [--dry-run]" . PHP_EOL);
    exit(1);
}

$ano = null;
if (isset($posicionais[1])) {
    if (filter_var($posicionais[1], FILTER_VALIDATE_INT) === false) {
        fwrite(STDERR, "Ano inválido: '{$posicionais[1]}'." . PHP_EOL);
        exit(1);
    }
    $ano = (int) $posicionais[1];
}

try {
    $deezer = new DeezerService();
    $finder = new SoundtrackFinderService($deezer);

    $chaveCache = $finder->gerarChaveCache($tituloFilme, $ano, $limite);
    echo "Buscando trilha sonora licenciada para: {$tituloFilme}" . ($ano !== null ? " ({$ano})" : '') . PHP_EOL;
    echo "Cache Redis: " . ($finder->isCacheDisponivel() ? 'ativo' : 'indisponível (fallback gracioso)') . PHP_EOL;
    echo "Chave cache: {$chaveCache}" . PHP_EOL;

    $candidatos = $finder->buscarCandidatos($tituloFilme, $ano, $limite);
    echo "Origem: {$finder->getUltimaOrigem()}" . PHP_EOL;
    echo "Candidatos encontrados: " . count($candidatos) . PHP_EOL;

    if (empty($candidatos)) {
        echo "Nenhuma faixa licenciada encontrada." . PHP_EOL;
        exit(0);
    }

    echo PHP_EOL;
    foreach ($candidatos as $idx => $faixa) {
        $numero = $idx + 1;
        $preview = !empty($faixa['url_preview']) ? 'preview OK' : 'sem preview';
        $anoFaixa = $faixa['ano'] ?? 's/ano';
        echo "  {$numero}. {$faixa['artista']} — {$faixa['titulo']} ({$anoFaixa}) [deezer_id={$faixa['deezer_id']}, {$preview}]" . PHP_EOL;
    }

    if ($dryRun) {
        echo PHP_EOL . "[--dry-run] Nenhuma alteração foi gravada no SQLite." . PHP_EOL;
        exit(0);
    }

    $db = new Database();
    $db->inicializarSchema();
    $ingestion = new MusicIngestionService($db->getConnection());
    $resumo = $ingestion->ingerirLote($candidatos);

    echo PHP_EOL . "Ingestão concluída no SQLite ({$db->getDbPath()}):" . PHP_EOL;
    echo "  - Inseridas: {$resumo['inseridas']}" . PHP_EOL;
    echo "  - Atualizadas: {$resumo['atualizadas']}" . PHP_EOL;
    echo "  - Pendentes de calibração vetorial: {$resumo['pendentes_calibracao']}" . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
