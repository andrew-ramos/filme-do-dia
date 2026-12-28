<?php

class DeezerService
{
    private string $baseUrl = 'https://api.deezer.com';
    private int $rankMinimo;

    public function __construct(int $rankMinimo = 250000)
    {
        $this->rankMinimo = $rankMinimo;
    }

    /**
     * Busca uma música popular na Deezer compatível com o ano informado.
     */
    public function buscarMusicaPopularPorAno(int $ano): array
    {
        $anoAtual = (int) date('Y');
        if ($ano < 1900 || $ano > $anoAtual) {
            throw new InvalidArgumentException("Ano inválido para busca musical: {$ano}.");
        }

        $playlists = $this->buscarPlaylistsPorAno($ano);
        if (empty($playlists)) {
            throw new Exception("Nenhuma playlist encontrada na Deezer para o ano {$ano}.");
        }

        $faixas = $this->coletarFaixasDasPlaylists($playlists);
        if (empty($faixas)) {
            throw new Exception("Nenhuma faixa disponível encontrada para o ano {$ano}.");
        }

        $candidatas = $this->selecionarCandidatasPopulares($faixas);
        [$faixaEscolhida, $anoAlbum] = $this->escolherMelhorCorrespondencia($candidatas, $ano);

        return [
            'id'      => (int) $faixaEscolhida['id'],
            'titulo'  => $faixaEscolhida['title'],
            'artista' => $faixaEscolhida['artist']['name'],
            'album'   => $faixaEscolhida['album']['title'] ?? '',
            'ano'     => $anoAlbum ?? $ano,
            'capa'    => $faixaEscolhida['album']['cover_big'] ?? $faixaEscolhida['album']['cover_medium'] ?? '',
            'rank'    => (int) ($faixaEscolhida['rank'] ?? 0),
            'link'    => $faixaEscolhida['link'] ?? '',
        ];
    }

    /**
     * Busca metadados completos de uma faixa específica na Deezer para enriquecer o catálogo local.
     */
    public function buscarFaixaPorArtistaETitulo(string $artista, string $titulo): ?array
    {
        $consultas = [
            sprintf('artist:"%s" track:"%s"', trim($artista), trim($titulo)),
            trim($artista) . ' ' . trim($titulo),
        ];

        $faixaEncontrada = null;
        foreach ($consultas as $consulta) {
            try {
                $dados = $this->fazerRequisicao('/search/track?q=' . urlencode($consulta) . '&limit=3');
            } catch (Exception) {
                continue;
            }

            if (!empty($dados['data'][0]['id'])) {
                $faixaEncontrada = $dados['data'][0];
                break;
            }
        }

        if ($faixaEncontrada === null) {
            return null;
        }

        $trackId = (int) $faixaEncontrada['id'];
        try {
            $detalhes = $this->fazerRequisicao("/track/{$trackId}");
        } catch (Exception) {
            $detalhes = $faixaEncontrada;
        }

        $ano = null;
        $releaseDate = $detalhes['release_date'] ?? '';
        if (preg_match('/^\d{4}/', $releaseDate, $matches)) {
            $ano = (int) $matches[0];
        }

        return [
            'provedor'    => 'deezer',
            'provedor_id' => (string) $trackId,
            'isrc'        => $detalhes['isrc'] ?? null,
            'titulo'      => $detalhes['title'] ?? $titulo,
            'artista'     => $detalhes['artist']['name'] ?? $artista,
            'album'       => $detalhes['album']['title'] ?? '',
            'ano'         => $ano,
            'url_capa'    => $detalhes['album']['cover_big'] ?? $detalhes['album']['cover_medium'] ?? '',
            'url_externa' => $detalhes['link'] ?? '',
            'url_preview' => $detalhes['preview'] ?? null,
        ];
    }

    /**
     * Pesquisa álbuns na API da Deezer (usado para descoberta de trilhas sonoras).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarAlbuns(string $query, int $limite = 10): array
    {
        $termo = trim($query);
        if ($termo === '') {
            return [];
        }

        $limiteSeguro = max(1, min(25, $limite));
        $dados = $this->fazerRequisicao('/search/album?q=' . urlencode($termo) . "&limit={$limiteSeguro}");

        return is_array($dados['data'] ?? null) ? $dados['data'] : [];
    }

    /**
     * Lista as faixas de um álbum específico na API da Deezer.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarFaixasDoAlbum(int $albumId, int $limite = 50): array
    {
        if ($albumId <= 0) {
            return [];
        }

        $limiteSeguro = max(1, min(100, $limite));
        $dados = $this->fazerRequisicao("/album/{$albumId}/tracks?limit={$limiteSeguro}");

        return is_array($dados['data'] ?? null) ? $dados['data'] : [];
    }

    /**
     * Tenta localizar playlists representativas do ano ou da década em ordem de especificidade.
     */
    private function buscarPlaylistsPorAno(int $ano): array
    {
        $decada = (int) (floor($ano / 10) * 10);
        $termos = $ano >= 1960
            ? ["hits {$ano}", (string) $ano, "hits {$decada}s", "{$decada}s"]
            : [(string) $ano, "{$decada}s", "classics {$decada}s"];

        foreach ($termos as $termo) {
            $query = urlencode($termo);
            $dados = $this->fazerRequisicao("/search/playlist?q={$query}&limit=10");
            $lista = array_values(array_filter(
                $dados['data'] ?? [],
                fn (array $playlist): bool => !empty($playlist['id']) && (int) ($playlist['nb_tracks'] ?? 0) >= 5
            ));

            if (!empty($lista)) {
                return $lista;
            }
        }

        return [];
    }

    /**
     * Sorteia entre as primeiras playlists encontradas até obter faixas válidas.
     */
    private function coletarFaixasDasPlaylists(array $playlists): array
    {
        $topPlaylists = array_slice($playlists, 0, 5);
        shuffle($topPlaylists);

        foreach ($topPlaylists as $playlist) {
            $playlistId = (int) $playlist['id'];
            $dados = $this->fazerRequisicao("/playlist/{$playlistId}/tracks?limit=50");
            $faixas = $dados['data'] ?? [];

            if (!empty($faixas)) {
                return $faixas;
            }
        }

        return [];
    }

    /**
     * Filtra faixas válidas, prioriza as mais populares (rank) e devolve um pool embaralhado.
     */
    private function selecionarCandidatasPopulares(array $faixas, int $limiteTop = 20): array
    {
        $validas = array_values(array_filter($faixas, function (array $faixa): bool {
            $legivel = $faixa['readable'] ?? true;
            return $legivel !== false
                && !empty($faixa['id'])
                && !empty($faixa['title'])
                && !empty($faixa['artist']['name']);
        }));

        if (empty($validas)) {
            throw new Exception('Nenhuma faixa válida retornada pela playlist.');
        }

        $populares = array_values(array_filter(
            $validas,
            fn (array $faixa): bool => (int) ($faixa['rank'] ?? 0) >= $this->rankMinimo
        ));

        $pool = count($populares) >= 3 ? $populares : $validas;

        usort(
            $pool,
            fn (array $a, array $b): int => ((int) ($b['rank'] ?? 0)) <=> ((int) ($a['rank'] ?? 0))
        );

        $top = array_slice($pool, 0, $limiteTop);
        shuffle($top);

        return $top;
    }

    /**
     * Verifica até 3 candidatas para preferir uma faixa cujo álbum tenha sido lançado no ano alvo.
     */
    private function escolherMelhorCorrespondencia(array $candidatas, int $anoAlvo, int $maxTentativas = 3): array
    {
        $melhorFallback = [$candidatas[0], null];
        $tentativas = min($maxTentativas, count($candidatas));

        for ($i = 0; $i < $tentativas; $i++) {
            $faixa = $candidatas[$i];
            $albumId = (int) ($faixa['album']['id'] ?? 0);

            if ($albumId <= 0) {
                continue;
            }

            $anoAlbum = $this->buscarAnoDoAlbum($albumId);
            if ($anoAlbum === $anoAlvo) {
                return [$faixa, $anoAlbum];
            }

            if ($melhorFallback[1] === null && $anoAlbum !== null) {
                $melhorFallback = [$faixa, $anoAlbum];
            }
        }

        return $melhorFallback;
    }

    private function buscarAnoDoAlbum(int $albumId): ?int
    {
        try {
            $album = $this->fazerRequisicao("/album/{$albumId}");
        } catch (Exception) {
            return null;
        }

        $releaseDate = $album['release_date'] ?? '';
        if (preg_match('/^\d{4}/', $releaseDate, $matches)) {
            return (int) $matches[0];
        }

        return null;
    }

    private function fazerRequisicao(string $endpoint): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'FilmeDoDia/1.0');

        $resposta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErro = curl_error($ch);

        if ($httpCode !== 200 || !$resposta) {
            throw new Exception("Falha na comunicação com a Deezer (HTTP {$httpCode}): {$curlErro}");
        }

        $dados = json_decode($resposta, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($dados)) {
            throw new Exception('Resposta inválida recebida da API da Deezer.');
        }

        if (isset($dados['error'])) {
            $mensagem = $dados['error']['message'] ?? 'Erro desconhecido na API da Deezer.';
            throw new Exception("Erro da API da Deezer: {$mensagem}");
        }

        return $dados;
    }
}
