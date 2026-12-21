<?php

class MovieAnalyzerService
{
    private const EIXOS = ['energia', 'tensao', 'melancolia', 'grandiosidade', 'nostalgia', 'sensualidade'];
    private const CLIMA_AFINIDADE_MINIMA = 78.0;
    private const CLIMA_MARGEM_MAXIMA = 16.0;
    private const CLIMA_MAX_TERMOS = 3;

    private PDO $pdo;
    private ?array $perfisGeneros = null;
    private ?array $regrasKeywords = null;
    private ?array $arquetiposClima = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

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
     * Carrega os perfis base de gênero do SQLite uma única vez por instância.
     */
    private function carregarPerfisGeneros(): array
    {
        if ($this->perfisGeneros !== null) {
            return $this->perfisGeneros;
        }

        $stmt = $this->pdo->query(
            'SELECT genre_id, nome, energia, tensao, melancolia, grandiosidade, ajuste_nostalgia, sensualidade
             FROM generos_perfis'
        );

        $perfis = [];
        foreach ($stmt->fetchAll() as $linha) {
            $perfis[(int) $linha['genre_id']] = [
                'nome'  => $linha['nome'],
                'vetor' => [
                    (float) $linha['energia'],
                    (float) $linha['tensao'],
                    (float) $linha['melancolia'],
                    (float) $linha['grandiosidade'],
                    (float) $linha['ajuste_nostalgia'],
                    (float) $linha['sensualidade'],
                ],
            ];
        }

        $this->perfisGeneros = $perfis;
        return $this->perfisGeneros;
    }

    /**
     * Carrega as regras de keywords do SQLite mantendo apenas deltas diferentes de zero.
     */
    private function carregarRegrasKeywords(): array
    {
        if ($this->regrasKeywords !== null) {
            return $this->regrasKeywords;
        }

        $stmt = $this->pdo->query(
            'SELECT termo, delta_energia, delta_tensao, delta_melancolia, delta_grandiosidade, delta_nostalgia, delta_sensualidade
             FROM keywords_regras
             ORDER BY id ASC'
        );

        $regras = [];
        foreach ($stmt->fetchAll() as $linha) {
            $deltas = [];
            foreach (self::EIXOS as $eixo) {
                $valor = (float) $linha["delta_{$eixo}"];
                if ($valor !== 0.0) {
                    $deltas[$eixo] = $valor;
                }
            }

            if (!empty($deltas)) {
                $regras[strtolower(trim((string) $linha['termo']))] = $deltas;
            }
        }

        $this->regrasKeywords = $regras;
        return $this->regrasKeywords;
    }

    /**
     * Carrega os arquétipos de clima do SQLite ignorando eixos NULL.
     */
    private function carregarArquetiposClima(): array
    {
        if ($this->arquetiposClima !== null) {
            return $this->arquetiposClima;
        }

        $stmt = $this->pdo->query(
            'SELECT nome, energia, tensao, melancolia, grandiosidade, nostalgia, sensualidade
             FROM climas_arquetipos
             ORDER BY id ASC'
        );

        $arquetipos = [];
        foreach ($stmt->fetchAll() as $linha) {
            $referencia = [];
            foreach (self::EIXOS as $eixo) {
                if ($linha[$eixo] !== null) {
                    $referencia[$eixo] = (float) $linha[$eixo];
                }
            }

            if (!empty($referencia)) {
                $arquetipos[$linha['nome']] = $referencia;
            }
        }

        if (empty($arquetipos)) {
            throw new RuntimeException('Nenhum arquétipo de clima encontrado no banco. Execute database/seed.php.');
        }

        $this->arquetiposClima = $arquetipos;
        return $this->arquetiposClima;
    }

    /**
     * Calcula a média dos perfis base para os gêneros do filme e registra cada contribuição.
     */
    private function calcularBasePorGeneros(array $genreIds): array
    {
        $perfisGeneros = $this->carregarPerfisGeneros();
        $perfisEncontrados = [];
        $detalhes = [];

        foreach ($genreIds as $id) {
            if (!isset($perfisGeneros[$id])) {
                continue;
            }

            $info = $perfisGeneros[$id];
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
        $regrasKeywords = $this->carregarRegrasKeywords();
        $aplicadas = [];
        $detalhes = [];
        $termosUsados = [];

        $originais = array_values(array_filter(array_map(
            fn ($kw): string => trim((string) $kw),
            $keywords
        )));

        $normalizadas = array_map('strtolower', $originais);

        foreach ($regrasKeywords as $termo => $ajustes) {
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
        $arquetipos = $this->carregarArquetiposClima();
        $ranking = [];

        foreach ($arquetipos as $nome => $eixosReferencia) {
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
