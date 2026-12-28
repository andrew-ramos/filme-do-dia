<?php

require_once __DIR__ . '/DeezerService.php';

/**
 * Descobre trilhas sonoras oficiais na API da Deezer priorizando músicas
 * licenciadas (não-orquestrais), com camada de cache-aside opcional em Redis.
 *
 * Os payloads retornados já saem prontos para ingestão via MusicIngestionService
 * (origem = 'soundtrack_api' e vetor_calibrado = 0).
 */
class SoundtrackFinderService
{
    private const TERMOS_SCORE_ALBUM = [
        'original score',
        'film score',
        'original motion picture score',
        'orchestral',
        'symphony',
        'suite',
        'overture',
        'main theme',
        'score from',
    ];

    private const TERMOS_SCORE_FAIXA = [
        'main theme',
        'main title',
        'end credits',
        'end title',
        'opening title',
        'opening credits',
        'overture',
        'suite',
        'prelude',
        'interlude',
        'prologue',
        'epilogue',
        'reprise',
        'orchestral',
        'symphony',
        'score',
    ];

    private DeezerService $deezer;
    private ?object $redis = null;
    private bool $redisDisponivel = false;
    private int $cacheTtl;
    private string $ultimaOrigem = 'deezer';

    public function __construct(
        DeezerService $deezer,
        ?string $redisHost = null,
        ?int $redisPort = null,
        ?int $cacheTtl = null
    ) {
        $this->deezer = $deezer;

        $ttlEnv = getenv('SOUNDTRACK_CACHE_TTL');
        $this->cacheTtl = $cacheTtl ?? (is_numeric($ttlEnv) ? max(60, (int) $ttlEnv) : 86400);

        $host = $redisHost ?? (getenv('REDIS_HOST') ?: 'redis');
        $portEnv = getenv('REDIS_PORT');
        $port = $redisPort ?? (is_numeric($portEnv) ? (int) $portEnv : 6379);

        $this->inicializarRedis($host, $port);
    }

    /**
     * Busca candidatos de trilha sonora licenciada para o filme informado e
     * devolve payloads prontos para MusicIngestionService::ingerirLote().
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarCandidatos(string $tituloFilme, ?int $ano = null, int $limite = 10): array
    {
        $tituloLimpo = trim($tituloFilme);
        if ($tituloLimpo === '') {
            throw new InvalidArgumentException('Título do filme é obrigatório para buscar trilha sonora.');
        }

        $limiteSeguro = max(1, min(30, $limite));
        $chaveCache = $this->gerarChaveCache($tituloLimpo, $ano, $limiteSeguro);

        $cacheado = $this->lerCache($chaveCache);
        if ($cacheado !== null) {
            $this->ultimaOrigem = 'cache';
            return $cacheado;
        }

        $this->ultimaOrigem = 'deezer';
        $albuns = $this->buscarAlbunsDeTrilha($tituloLimpo);
        if (empty($albuns)) {
            return [];
        }

        $albunsRanqueados = $this->ranquearAlbuns($albuns, $tituloLimpo);
        $candidatos = $this->coletarCandidatosDosAlbuns($albunsRanqueados, $ano, $limiteSeguro);

        if (!empty($candidatos)) {
            $this->gravarCache($chaveCache, $candidatos);
        }

        return $candidatos;
    }

    public function isCacheDisponivel(): bool
    {
        return $this->redisDisponivel;
    }

    public function getUltimaOrigem(): string
    {
        return $this->ultimaOrigem;
    }

    /**
     * Gera chave namespaced no padrão deezer:soundtrack:{slug}:{ano}
     * (inclui o limite quando diferente de 10 para evitar colisão de cache).
     */
    public function gerarChaveCache(string $tituloFilme, ?int $ano = null, int $limite = 10): string
    {
        $slug = $this->slugify($tituloFilme);
        $anoSegmento = $ano !== null ? (string) $ano : 'sem-ano';
        $base = "deezer:soundtrack:{$slug}:{$anoSegmento}";

        return $limite === 10 ? $base : "{$base}:l{$limite}";
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buscarAlbunsDeTrilha(string $tituloFilme): array
    {
        $consultas = [
            "{$tituloFilme} soundtrack",
            "music from {$tituloFilme}",
            "{$tituloFilme} original motion picture",
        ];

        $albunsPorId = [];

        foreach ($consultas as $consulta) {
            try {
                $resultados = $this->deezer->buscarAlbuns($consulta, 8);
            } catch (Exception) {
                continue;
            }

            foreach ($resultados as $album) {
                $id = (int) ($album['id'] ?? 0);
                if ($id > 0 && !isset($albunsPorId[$id])) {
                    $albunsPorId[$id] = $album;
                }
            }
        }

        return array_values($albunsPorId);
    }

    /**
     * Prioriza álbuns com músicas licenciadas ("Various Artists" / "Music From" /
     * "Soundtrack") e penaliza álbuns puramente orquestrais ("Original Score").
     *
     * @param array<int, array<string, mixed>> $albuns
     * @return array<int, array<string, mixed>>
     */
    private function ranquearAlbuns(array $albuns, string $tituloFilme): array
    {
        $tituloNorm = $this->normalizarTexto($tituloFilme);
        $ranqueados = [];

        foreach ($albuns as $album) {
            $nomeAlbum = $this->normalizarTexto((string) ($album['title'] ?? ''));
            $nomeArtista = $this->normalizarTexto((string) ($album['artist']['name'] ?? ''));

            // Descarta álbuns que não mencionam minimamente o título do filme
            if ($tituloNorm !== '' && !str_contains($nomeAlbum, $tituloNorm)) {
                continue;
            }

            $score = 0;

            if (str_contains($nomeAlbum, 'music from')) {
                $score += 4;
            }
            if (str_contains($nomeAlbum, 'songs from')) {
                $score += 4;
            }
            if (str_contains($nomeAlbum, 'soundtrack')) {
                $score += 3;
            }
            if (
                str_contains($nomeArtista, 'various artists')
                || str_contains($nomeArtista, 'varios artistas')
                || str_contains($nomeArtista, 'soundtrack')
            ) {
                $score += 5;
            }

            foreach (self::TERMOS_SCORE_ALBUM as $termoPenalidade) {
                if (str_contains($nomeAlbum, $termoPenalidade)) {
                    $score -= 6;
                }
            }

            $album['_score_trilha'] = $score;
            $ranqueados[] = $album;
        }

        usort(
            $ranqueados,
            fn (array $a, array $b): int => ($b['_score_trilha'] <=> $a['_score_trilha'])
        );

        // Mantém no máximo os 4 melhores álbuns (descartando scores muito negativos se houver melhores)
        $bons = array_values(array_filter($ranqueados, fn (array $a): bool => $a['_score_trilha'] >= 0));
        $selecionados = !empty($bons) ? $bons : $ranqueados;

        return array_slice($selecionados, 0, 4);
    }

    /**
     * @param array<int, array<string, mixed>> $albuns
     * @return array<int, array<string, mixed>>
     */
    private function coletarCandidatosDosAlbuns(array $albuns, ?int $anoFilme, int $limite): array
    {
        $candidatos = [];
        $chavesVistas = [];

        foreach ($albuns as $album) {
            if (count($candidatos) >= $limite) {
                break;
            }

            $albumId = (int) ($album['id'] ?? 0);
            if ($albumId <= 0) {
                continue;
            }

            try {
                $faixas = $this->deezer->buscarFaixasDoAlbum($albumId, 40);
            } catch (Exception) {
                continue;
            }

            if (empty($faixas)) {
                continue;
            }

            $artistasUnicos = [];
            foreach ($faixas as $f) {
                $nomeArtista = $this->normalizarTexto((string) ($f['artist']['name'] ?? ''));
                if ($nomeArtista !== '') {
                    $artistasUnicos[$nomeArtista] = true;
                }
            }

            // Se o álbum tem apenas 1 artista/compositor e título parece score, ignora
            $nomeAlbumNorm = $this->normalizarTexto((string) ($album['title'] ?? ''));
            $ehComposerUnico = count($artistasUnicos) <= 1;
            if ($ehComposerUnico && $this->contemTermo($nomeAlbumNorm, self::TERMOS_SCORE_ALBUM)) {
                continue;
            }

            foreach ($faixas as $faixa) {
                if (count($candidatos) >= $limite) {
                    break;
                }

                $tituloFaixa = trim((string) ($faixa['title'] ?? ''));
                $artistaFaixa = trim((string) ($faixa['artist']['name'] ?? ''));

                if ($tituloFaixa === '' || $artistaFaixa === '') {
                    continue;
                }

                $tituloFaixaNorm = $this->normalizarTexto($tituloFaixa);
                if ($this->contemTermo($tituloFaixaNorm, self::TERMOS_SCORE_FAIXA)) {
                    continue;
                }

                $chaveDedup = $this->normalizarTexto($artistaFaixa) . '|' . $tituloFaixaNorm;
                if (isset($chavesVistas[$chaveDedup])) {
                    continue;
                }
                $chavesVistas[$chaveDedup] = true;

                // Enriquece via DeezerService para obter capa, preview, ISRC e deezer_id completos
                $info = $this->deezer->buscarFaixaPorArtistaETitulo($artistaFaixa, $tituloFaixa);

                $trackId = (string) ($info['provedor_id'] ?? ($faixa['id'] ?? ''));
                $candidatos[] = [
                    'titulo'          => $info['titulo'] ?? $tituloFaixa,
                    'artista'         => $info['artista'] ?? $artistaFaixa,
                    'album'           => $info['album'] ?? (string) ($album['title'] ?? ''),
                    'ano'             => $info['ano'] ?? $anoFilme,
                    'origem'          => 'soundtrack_api',
                    'provedor'        => 'deezer',
                    'provedor_id'     => $trackId !== '' ? $trackId : null,
                    'deezer_id'       => $trackId !== '' ? $trackId : null,
                    'isrc'            => $info['isrc'] ?? null,
                    'url_capa'        => $info['url_capa'] ?? (string) ($album['cover_big'] ?? $album['cover_medium'] ?? ''),
                    'url_externa'     => $info['url_externa'] ?? (string) ($faixa['link'] ?? ''),
                    'url_preview'     => $info['url_preview'] ?? ($faixa['preview'] ?? null),
                    'vetor_calibrado' => 0,
                ];

                // Respeita rate limit leve da API pública da Deezer
                usleep(100000);
            }
        }

        return $candidatos;
    }

    /**
     * Inicializa conexão com Redis de forma opcional.
     * Fallback gracioso: se a extensão `phpredis` não estiver instalada ou
     * o servidor Redis estiver inacessível, o serviço segue operando direto na API.
     */
    private function inicializarRedis(string $host, int $port): void
    {
        if (!class_exists('Redis')) {
            $this->redis = null;
            $this->redisDisponivel = false;
            return;
        }

        try {
            $redis = new Redis();
            $conectado = @$redis->connect($host, $port, 1.5);
            if ($conectado) {
                $this->redis = $redis;
                $this->redisDisponivel = true;
            }
        } catch (Throwable) {
            $this->redis = null;
            $this->redisDisponivel = false;
        }
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function lerCache(string $chave): ?array
    {
        if (!$this->redisDisponivel || $this->redis === null) {
            return null;
        }

        try {
            $valor = $this->redis->get($chave);
            if (!is_string($valor) || $valor === '') {
                return null;
            }

            $decodificado = json_decode($valor, true);
            return is_array($decodificado) ? $decodificado : null;
        } catch (Throwable) {
            $this->redisDisponivel = false;
            return null;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $dados
     */
    private function gravarCache(string $chave, array $dados): void
    {
        if (!$this->redisDisponivel || $this->redis === null) {
            return;
        }

        try {
            $json = json_encode($dados, JSON_UNESCAPED_UNICODE);
            if ($json !== false) {
                $this->redis->setex($chave, $this->cacheTtl, $json);
            }
        } catch (Throwable) {
            $this->redisDisponivel = false;
        }
    }

    /**
     * @param array<int, string> $termos
     */
    private function contemTermo(string $textoNormalizado, array $termos): bool
    {
        foreach ($termos as $termo) {
            if (str_contains($textoNormalizado, $termo)) {
                return true;
            }
        }

        return false;
    }

    private function normalizarTexto(string $texto): string
    {
        $limpo = trim($texto);
        $transliterado = function_exists('iconv')
            ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $limpo)
            : false;
        $base = $transliterado !== false ? $transliterado : $limpo;

        return function_exists('mb_strtolower')
            ? mb_strtolower($base, 'UTF-8')
            : strtolower($base);
    }

    private function slugify(string $texto): string
    {
        $normalizado = $this->normalizarTexto($texto);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $normalizado) ?? '';
        return trim($slug, '-') ?: 'filme';
    }
}
