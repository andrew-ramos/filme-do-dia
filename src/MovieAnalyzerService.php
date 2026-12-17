<?php

class MovieAnalyzerService
{
    private const EIXOS = ['energia', 'tensao', 'melancolia', 'grandiosidade', 'nostalgia', 'sensualidade'];

    /**
     * Perfis base por ID oficial de gênero do TMDB:
     * ['nome' => ..., 'vetor' => [energia, tensao, melancolia, grandiosidade, ajuste_nostalgia, sensualidade]]
     */
    private const PERFIS_GENEROS = [
        28    => ['nome' => 'Ação',              'vetor' => [8.5, 6.5, 2.5, 7.5, 0.0, 1.5]],
        12    => ['nome' => 'Aventura',          'vetor' => [7.5, 4.5, 2.5, 8.5, 0.5, 1.0]],
        16    => ['nome' => 'Animação',          'vetor' => [6.5, 2.5, 3.0, 6.0, 1.0, 0.0]],
        35    => ['nome' => 'Comédia',           'vetor' => [7.0, 1.5, 2.0, 3.0, 0.5, 1.5]],
        80    => ['nome' => 'Crime',             'vetor' => [6.0, 8.0, 4.5, 4.5, 0.5, 2.5]],
        99    => ['nome' => 'Documentário',      'vetor' => [3.5, 4.0, 5.0, 4.5, 1.0, 0.5]],
        18    => ['nome' => 'Drama',             'vetor' => [4.0, 5.0, 7.5, 4.5, 0.5, 2.5]],
        10751 => ['nome' => 'Família',           'vetor' => [6.0, 1.5, 2.5, 5.0, 1.5, 0.0]],
        14    => ['nome' => 'Fantasia',          'vetor' => [6.5, 4.5, 3.5, 8.5, 1.0, 1.5]],
        36    => ['nome' => 'História',          'vetor' => [4.5, 5.5, 6.5, 8.0, 2.5, 1.0]],
        27    => ['nome' => 'Terror',            'vetor' => [6.5, 9.5, 3.5, 4.5, 0.0, 1.5]],
        10402 => ['nome' => 'Música',            'vetor' => [7.5, 2.0, 4.0, 5.5, 1.5, 3.0]],
        9648  => ['nome' => 'Mistério',          'vetor' => [4.5, 7.5, 4.5, 5.0, 0.5, 2.0]],
        10749 => ['nome' => 'Romance',           'vetor' => [4.5, 2.0, 6.0, 4.0, 1.0, 5.5]],
        878   => ['nome' => 'Ficção científica', 'vetor' => [6.5, 6.5, 4.5, 9.0, 0.0, 1.0]],
        10770 => ['nome' => 'Cinema TV',         'vetor' => [4.5, 3.5, 4.5, 3.5, 0.5, 1.5]],
        53    => ['nome' => 'Thriller',          'vetor' => [7.0, 8.5, 3.5, 5.0, 0.0, 2.5]],
        10752 => ['nome' => 'Guerra',            'vetor' => [7.0, 8.0, 7.5, 9.0, 1.5, 0.5]],
        37    => ['nome' => 'Faroeste',          'vetor' => [5.5, 6.0, 5.0, 7.0, 3.0, 1.0]],
    ];

    /**
     * Arquétipos de clima definidos apenas pelos eixos que caracterizam cada atmosfera.
     * Eixos omitidos não penalizam climas independentes (ex.: nostalgia não penaliza vibrante).
     */
    private const ARQUETIPOS_CLIMA = [
        'Épico'         => ['grandiosidade' => 9.0, 'energia' => 7.5],
        'Sombrio'       => ['tensao' => 9.5, 'melancolia' => 5.0],
        'Adrenalina'    => ['energia' => 9.0, 'tensao' => 8.0],
        'Dinâmico'      => ['energia' => 8.0, 'tensao' => 5.0, 'melancolia' => 3.0],
        'Vibrante'      => ['energia' => 8.5, 'tensao' => 1.5, 'melancolia' => 2.0],
        'Melancólico'   => ['melancolia' => 9.0, 'energia' => 3.5, 'tensao' => 4.0],
        'Nostálgico'    => ['nostalgia' => 9.5, 'tensao' => 3.0],
        'Sexy'          => ['sensualidade' => 8.5, 'energia' => 5.5],
        'Tenso'         => ['tensao' => 8.5, 'energia' => 6.0],
        'Contemplativo' => ['energia' => 3.0, 'tensao' => 3.0, 'melancolia' => 5.5],
    ];

    private const CLIMA_AFINIDADE_MINIMA = 78.0;
    private const CLIMA_MARGEM_MAXIMA = 16.0;
    private const CLIMA_MAX_TERMOS = 3;

    /**
     * Ajustes finos por palavras-chave temáticas do TMDB (normalmente em inglês).
     */
    private const MODIFICADORES_KEYWORDS = [
        'cyberpunk'               => ['energia' => 1.5, 'tensao' => 1.5, 'grandiosidade' => 1.5, 'nostalgia' => 1.0],
        'dystopia'                => ['tensao' => 2.0, 'melancolia' => 1.5, 'grandiosidade' => 1.5],
        'post-apocalyptic'        => ['tensao' => 2.0, 'melancolia' => 1.5, 'grandiosidade' => 1.5],
        'artificial intelligence' => ['tensao' => 1.0, 'melancolia' => 1.0, 'grandiosidade' => 1.5],
        'time travel'             => ['grandiosidade' => 1.5, 'nostalgia' => 1.5],
        'space'                   => ['grandiosidade' => 2.0, 'melancolia' => 0.5],
        'outer space'             => ['grandiosidade' => 2.0, 'melancolia' => 0.5],
        'space travel'            => ['grandiosidade' => 2.0, 'energia' => 0.5],
        'space opera'             => ['grandiosidade' => 2.5, 'energia' => 1.0],
        'liminal space'           => ['tensao' => 1.5, 'melancolia' => 1.0, 'grandiosidade' => -1.0],
        'liminal'                 => ['tensao' => 1.0, 'melancolia' => 1.0],
        'liminal horror'          => ['tensao' => 1.5, 'melancolia' => 0.5],
        'analog horror'           => ['tensao' => 1.5, 'nostalgia' => 1.0, 'grandiosidade' => -0.5],
        'found footage'           => ['tensao' => 1.5, 'energia' => 0.5, 'grandiosidade' => -0.5],
        'surrealism'              => ['tensao' => 0.5, 'melancolia' => 1.0],
        'other dimension'         => ['tensao' => 0.5, 'grandiosidade' => 0.5],
        'psychological horror'    => ['tensao' => 1.5, 'melancolia' => 1.0],
        'body horror'             => ['tensao' => 1.5],
        'foreboding'              => ['tensao' => 1.0, 'melancolia' => 0.5],
        'alien'                   => ['tensao' => 1.5, 'grandiosidade' => 1.5],
        'superhero'               => ['energia' => 1.5, 'grandiosidade' => 2.0, 'melancolia' => -1.0],
        'martial arts'            => ['energia' => 2.0, 'tensao' => 1.0],
        'car chase'               => ['energia' => 2.0, 'tensao' => 1.0],
        'heist'                   => ['energia' => 1.5, 'tensao' => 1.5],
        'spy'                     => ['energia' => 1.0, 'tensao' => 1.5, 'grandiosidade' => 1.0],
        'assassin'                => ['energia' => 1.0, 'tensao' => 2.0],
        'revenge'                 => ['energia' => 1.0, 'tensao' => 1.5, 'melancolia' => 1.0],
        'murder'                  => ['tensao' => 2.0],
        'serial killer'           => ['tensao' => 2.5, 'energia' => 0.5],
        'slasher'                 => ['energia' => 0.5, 'tensao' => 2.0],
        'slasher horror'          => ['energia' => 0.5, 'tensao' => 1.5],
        'killing spree'           => ['energia' => 0.5, 'tensao' => 1.5],
        'murder spree'            => ['energia' => 0.5, 'tensao' => 1.5],
        'masked villain'          => ['energia' => 0.5, 'tensao' => 1.0],
        'teen horror'             => ['energia' => 0.5, 'tensao' => 1.0, 'melancolia' => -0.5],
        'whodunit'                => ['tensao' => 1.0],
        'whodunnit'               => ['tensao' => 1.0],
        'murder mystery'          => ['tensao' => 1.5],
        'self-referential'        => ['melancolia' => -0.5, 'energia' => 0.5],
        'psychological thriller'  => ['tensao' => 2.0, 'melancolia' => 1.5],
        'haunted'                 => ['tensao' => 2.0, 'melancolia' => 1.0],
        'ghost'                   => ['tensao' => 1.5, 'melancolia' => 1.5],
        'zombie'                  => ['energia' => 1.5, 'tensao' => 2.0],
        'survival'                => ['energia' => 1.0, 'tensao' => 2.0, 'melancolia' => 0.5],
        'grief'                   => ['melancolia' => 2.5, 'energia' => -1.5],
        'loneliness'              => ['melancolia' => 2.5, 'energia' => -1.0],
        'tragedy'                 => ['melancolia' => 2.5, 'grandiosidade' => 0.5],
        'loss'                    => ['melancolia' => 2.0],
        'terminal illness'        => ['melancolia' => 2.5, 'energia' => -1.5],
        'memory'                  => ['melancolia' => 1.0, 'nostalgia' => 1.5],
        'world war ii'            => ['tensao' => 1.5, 'melancolia' => 1.5, 'grandiosidade' => 2.0, 'nostalgia' => 1.5],
        'war'                     => ['energia' => 1.0, 'tensao' => 1.5, 'grandiosidade' => 1.5],
        'battle'                  => ['energia' => 1.5, 'grandiosidade' => 1.5],
        'mythology'               => ['grandiosidade' => 2.0, 'nostalgia' => 0.5],
        'epic'                    => ['grandiosidade' => 2.5, 'energia' => 1.0],
        '1960s'                   => ['nostalgia' => 2.0],
        '1970s'                   => ['nostalgia' => 2.0],
        '1980s'                   => ['nostalgia' => 2.5, 'energia' => 0.5],
        '1990s'                   => ['nostalgia' => 2.0],
        'retro'                   => ['nostalgia' => 2.0],
        'nostalgia'               => ['nostalgia' => 2.5, 'melancolia' => 0.5],
        'coming of age'           => ['melancolia' => 1.0, 'nostalgia' => 1.5],
        'childhood'               => ['nostalgia' => 2.0, 'tensao' => -1.0],
        'childhood trauma'        => ['tensao' => 1.5, 'melancolia' => 2.0, 'nostalgia' => 0.5],
        'high school'             => ['energia' => 1.0, 'nostalgia' => 1.5],
        'romantic comedy'         => ['energia' => 1.0, 'tensao' => -1.5, 'melancolia' => -1.0],
        'friendship'              => ['melancolia' => -0.5, 'nostalgia' => 1.0],
        'musical'                 => ['energia' => 1.5, 'grandiosidade' => 1.0, 'tensao' => -1.0],
        'road trip'               => ['energia' => 1.0, 'nostalgia' => 1.0],
        'erotic'                  => ['sensualidade' => 4.5, 'tensao' => 1.0],
        'eroticism'               => ['sensualidade' => 4.5, 'tensao' => 1.0],
        'erotic thriller'         => ['sensualidade' => 4.0, 'tensao' => 2.0],
        'seduction'               => ['sensualidade' => 4.0, 'tensao' => 1.0],
        'femme fatale'            => ['sensualidade' => 3.5, 'tensao' => 1.5],
        'stripper'                => ['sensualidade' => 4.0, 'energia' => 1.0],
        'burlesque'               => ['sensualidade' => 4.0, 'energia' => 1.0, 'nostalgia' => 1.0],
        'sexuality'               => ['sensualidade' => 3.5],
        'sexy'                    => ['sensualidade' => 3.5],
        'sensual'                 => ['sensualidade' => 4.0],
        'lust'                    => ['sensualidade' => 3.5, 'tensao' => 0.5],
        'nudity'                  => ['sensualidade' => 2.5],
        'affair'                  => ['sensualidade' => 3.0, 'melancolia' => 1.0, 'tensao' => 0.5],
        'adultery'                => ['sensualidade' => 3.0, 'melancolia' => 1.0, 'tensao' => 1.0],
        'passion'                 => ['sensualidade' => 3.0, 'energia' => 0.5],
        'desire'                  => ['sensualidade' => 3.0, 'melancolia' => 0.5],
        'obsession'               => ['sensualidade' => 2.5, 'tensao' => 1.5],
        'forbidden love'          => ['sensualidade' => 2.5, 'melancolia' => 1.5],
        'love triangle'           => ['sensualidade' => 2.0, 'melancolia' => 1.0],
        'one night stand'         => ['sensualidade' => 3.0, 'energia' => 0.5],
        'nightclub'               => ['sensualidade' => 2.5, 'energia' => 1.5],
        'intimacy'                => ['sensualidade' => 2.0, 'melancolia' => 0.5],
        'temptation'              => ['sensualidade' => 2.5, 'tensao' => 0.5],
        'kiss'                    => ['sensualidade' => 1.5],
    ];

    /**
     * Analisa os metadados do filme e devolve o vetor emocional/cultural, o clima e o detalhamento do cálculo.
     */
    public function analisar(array $filme): array
    {
        $genreIds = array_map('intval', $filme['genre_ids'] ?? []);
        $keywords = $filme['keywords'] ?? [];
        $ano = is_numeric($filme['ano'] ?? null) ? (int) $filme['ano'] : null;

        [$vetor, $ajusteNostalgiaGenero, $generosDetalhe] = $this->calcularBasePorGeneros($genreIds);
        $nostalgiaTemporal = $this->calcularNostalgiaTemporal($ano);
        $vetor['nostalgia'] = $nostalgiaTemporal['base_temporal'] + $ajusteNostalgiaGenero;

        $mediaBase = [];
        foreach (self::EIXOS as $eixo) {
            $mediaBase[$eixo] = round($vetor[$eixo], 2);
        }

        [$keywordsAplicadas, $keywordsDetalhes, $keywordsIgnoradas] = $this->aplicarAjustesDeKeywords($vetor, $keywords);

        foreach (self::EIXOS as $eixo) {
            $vetor[$eixo] = $this->normalizar($vetor[$eixo]);
        }

        [$climasSelecionados, $rankingClimas, $regraClima] = $this->definirClimasCompostos($vetor);
        $climaTexto = implode(' · ', array_column($climasSelecionados, 'nome'));

        return [
            'vetor'              => $vetor,
            'clima'              => $climaTexto,
            'climas'             => $climasSelecionados,
            'keywords_aplicadas' => $keywordsAplicadas,
            'detalhamento'       => [
                'generos'            => $generosDetalhe,
                'media_base'         => $mediaBase,
                'nostalgia_temporal' => [
                    'ano'            => $ano,
                    'idade'          => $nostalgiaTemporal['idade'],
                    'base_temporal'  => round($nostalgiaTemporal['base_temporal'], 2),
                    'ajuste_generos' => round($ajusteNostalgiaGenero, 2),
                ],
                'keywords_detalhes'  => $keywordsDetalhes,
                'keywords_ignoradas' => $keywordsIgnoradas,
                'climas_ranking'     => $rankingClimas,
                'regra_clima'        => $regraClima,
            ],
        ];
    }

    /**
     * Calcula a média dos perfis base para os gêneros do filme e registra cada contribuição.
     */
    private function calcularBasePorGeneros(array $genreIds): array
    {
        $perfisEncontrados = [];
        $detalhes = [];

        foreach ($genreIds as $id) {
            if (!isset(self::PERFIS_GENEROS[$id])) {
                continue;
            }

            $info = self::PERFIS_GENEROS[$id];
            $valores = $info['vetor'];
            $perfisEncontrados[] = $valores;
            $detalhes[] = [
                'id'               => $id,
                'nome'             => $info['nome'],
                'energia'          => $valores[0],
                'tensao'           => $valores[1],
                'melancolia'       => $valores[2],
                'grandiosidade'    => $valores[3],
                'ajuste_nostalgia' => $valores[4],
                'sensualidade'     => $valores[5],
            ];
        }

        if (empty($perfisEncontrados)) {
            return [
                [
                    'energia'       => 5.0,
                    'tensao'        => 4.0,
                    'melancolia'    => 4.0,
                    'grandiosidade' => 5.0,
                    'nostalgia'     => 5.0,
                    'sensualidade'  => 1.5,
                ],
                0.0,
                [],
            ];
        }

        $total = count($perfisEncontrados);
        $qtdDimensoes = 6;
        $soma = array_fill(0, $qtdDimensoes, 0.0);

        foreach ($perfisEncontrados as $perfil) {
            for ($i = 0; $i < $qtdDimensoes; $i++) {
                $soma[$i] += $perfil[$i];
            }
        }

        return [
            [
                'energia'       => $soma[0] / $total,
                'tensao'        => $soma[1] / $total,
                'melancolia'    => $soma[2] / $total,
                'grandiosidade' => $soma[3] / $total,
                'nostalgia'     => 0.0,
                'sensualidade'  => $soma[5] / $total,
            ],
            $soma[4] / $total,
            $detalhes,
        ];
    }

    /**
     * Estima nostalgia a partir da idade do filme (curva de 2.0 até 9.0 pontos).
     */
    private function calcularNostalgiaTemporal(?int $ano): array
    {
        if ($ano === null) {
            return [
                'idade'         => null,
                'base_temporal' => 5.0,
            ];
        }

        $idade = max(0, (int) date('Y') - $ano);
        return [
            'idade'         => $idade,
            'base_temporal' => min(9.0, 2.0 + ($idade / 45) * 7.0),
        ];
    }

    /**
     * Aplica modificadores temáticos e registra quais keywords pontuaram ou foram ignoradas.
     */
    private function aplicarAjustesDeKeywords(array &$vetor, array $keywords): array
    {
        $aplicadas = [];
        $detalhes = [];
        $termosUsados = [];

        $originais = array_values(array_filter(array_map(
            fn ($kw): string => trim((string) $kw),
            $keywords
        )));

        $normalizadas = array_map('strtolower', $originais);

        foreach (self::MODIFICADORES_KEYWORDS as $termo => $ajustes) {
            $kwMatch = $this->encontrarKeywordMatch($originais, $normalizadas, $termo);
            if ($kwMatch === null) {
                continue;
            }

            $aplicadas[] = $termo;
            $termosUsados[] = strtolower($kwMatch);
            $detalhes[] = [
                'regra'   => $termo,
                'keyword' => $kwMatch,
                'deltas'  => $ajustes,
            ];

            foreach ($ajustes as $eixo => $delta) {
                $vetor[$eixo] += $delta;
            }
        }

        $ignoradas = array_values(array_filter(
            $originais,
            fn (string $kw): bool => !in_array(strtolower($kw), $termosUsados, true)
        ));

        return [$aplicadas, $detalhes, $ignoradas];
    }

    private function encontrarKeywordMatch(array $originais, array $normalizadas, string $termo): ?string
    {
        foreach ($normalizadas as $indice => $kw) {
            if ($kw === $termo) {
                return $originais[$indice];
            }
        }

        return null;
    }

    private function normalizar(float $valor): float
    {
        $limitado = max(0.0, min(10.0, $valor));
        return round($limitado, 1);
    }

    /**
     * Ranqueia os arquétipos de clima por proximidade vetorial (RMSD) e combina até 3 termos relevantes.
     */
    private function definirClimasCompostos(array $vetor): array
    {
        $ranking = [];

        foreach (self::ARQUETIPOS_CLIMA as $nome => $eixosReferencia) {
            $somaQuadrados = 0.0;
            $qtdEixos = count($eixosReferencia);

            foreach ($eixosReferencia as $eixo => $alvo) {
                $diferenca = $vetor[$eixo] - $alvo;
                $somaQuadrados += $diferenca * $diferenca;
            }

            $rmsd = sqrt($somaQuadrados / $qtdEixos);
            $afinidade = round(max(0.0, (1.0 - ($rmsd / 10.0)) * 100.0), 1);

            $ranking[] = [
                'nome'      => $nome,
                'afinidade' => $afinidade,
            ];
        }

        usort(
            $ranking,
            fn (array $a, array $b): int => $b['afinidade'] <=> $a['afinidade']
        );

        $lider = $ranking[0];
        $selecionados = [$lider];

        foreach (array_slice($ranking, 1) as $candidato) {
            if (count($selecionados) >= self::CLIMA_MAX_TERMOS) {
                break;
            }

            $dentroDoCorte = $candidato['afinidade'] >= self::CLIMA_AFINIDADE_MINIMA;
            $dentroDaMargem = ($lider['afinidade'] - $candidato['afinidade']) <= self::CLIMA_MARGEM_MAXIMA;

            if ($dentroDoCorte && $dentroDaMargem) {
                $selecionados[] = $candidato;
            }
        }

        $resumo = implode(
            ' · ',
            array_map(fn (array $c): string => "{$c['nome']} ({$c['afinidade']}%)", $selecionados)
        );
        $regra = sprintf(
            'Afinidade vetorial com arquétipos (corte ≥ %.0f%% e diferença ≤ %.0f pts do líder): %s',
            self::CLIMA_AFINIDADE_MINIMA,
            self::CLIMA_MARGEM_MAXIMA,
            $resumo
        );

        return [$selecionados, $ranking, $regra];
    }
}
