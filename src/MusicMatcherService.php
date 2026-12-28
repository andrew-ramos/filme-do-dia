<?php

class MusicMatcherService
{
    private const EIXOS = ['energia', 'tensao', 'melancolia', 'grandiosidade', 'nostalgia', 'sensualidade'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Seleciona uma música compatível sorteando dentro do Top-K próximo ao líder.
     */
    public function encontrarMusicaCompativel(array $vetorFilme, int $topK = 3, float $margemMaxima = 6.0): array
    {
        $ranking = $this->ranquearMusicas($vetorFilme, max(1, $topK));
        $lider = $ranking[0];

        $elegiveis = array_values(array_filter(
            $ranking,
            fn (array $item): bool => ($lider['afinidade'] - $item['afinidade']) <= $margemMaxima
        ));

        $indiceSorteado = array_rand($elegiveis);
        $escolhida = $elegiveis[$indiceSorteado];

        $escolhida['candidatas_top'] = array_map(
            fn (array $item): array => [
                'titulo'    => $item['titulo'],
                'artista'   => $item['artista'],
                'ano'       => $item['ano'],
                'afinidade' => $item['afinidade'],
            ],
            $ranking
        );

        return $escolhida;
    }

    /**
     * Ranqueia as músicas do SQLite por maior afinidade (menor Distância Euclidiana em 6D).
     * Reutilizável na v3 para gerar playlists com 10+ faixas.
     */
    public function ranquearMusicas(array $vetorFilme, int $limite = 10): array
    {
        $vetorNormalizado = $this->validarENormalizarVetor($vetorFilme);
        $musicas = $this->carregarMusicas();

        if (empty($musicas)) {
            throw new RuntimeException('Nenhuma música encontrada no banco SQLite. Execute database/seed.php.');
        }

        $ranking = [];

        foreach ($musicas as $musica) {
            $vetorMusica = [];
            foreach (self::EIXOS as $eixo) {
                $vetorMusica[$eixo] = (float) $musica[$eixo];
            }

            [$distancia, $afinidade, $comparativo] = $this->calcularSimilaridade($vetorNormalizado, $vetorMusica);

            $ranking[] = [
                'id'             => (int) $musica['id'],
                'titulo'         => $musica['titulo'],
                'artista'        => $musica['artista'],
                'album'          => $musica['album'] ?? '',
                'ano'            => $musica['ano'] !== null ? (int) $musica['ano'] : null,
                'url_capa'       => $musica['url_capa'] ?? '',
                'provedor'       => $musica['provedor'] ?? 'manual',
                'provedor_id'    => $musica['provedor_id'] ?? null,
                'isrc'           => $musica['isrc'] ?? null,
                'url_externa'    => $musica['url_externa'] ?? '',
                'url_preview'    => $musica['url_preview'] ?? null,
                'clima_sugerido' => $musica['clima_sugerido'] ?? '',
                'origem'         => $musica['origem'] ?? 'seed',
                'origem_match'   => 'vector',
                'vetor'          => $vetorMusica,
                'distancia'      => round($distancia, 2),
                'afinidade'      => round($afinidade, 1),
                'comparativo'    => $comparativo,
            ];
        }

        usort(
            $ranking,
            function (array $a, array $b): int {
                $cmp = $b['afinidade'] <=> $a['afinidade'];
                return $cmp !== 0 ? $cmp : ($a['distancia'] <=> $b['distancia']);
            }
        );

        return array_slice($ranking, 0, max(1, $limite));
    }

    /**
     * Valida e limita os 6 eixos numéricos do filme entre 0.0 e 10.0.
     */
    private function validarENormalizarVetor(array $vetor): array
    {
        $normalizado = [];

        foreach (self::EIXOS as $eixo) {
            if (!array_key_exists($eixo, $vetor) || !is_numeric($vetor[$eixo])) {
                throw new InvalidArgumentException("Eixo obrigatório inválido ou ausente: {$eixo}.");
            }

            $valor = (float) $vetor[$eixo];
            $normalizado[$eixo] = round(max(0.0, min(10.0, $valor)), 1);
        }

        return $normalizado;
    }

    /**
     * Calcula Distância Euclidiana em 6D, afinidade percentual e diferença eixo a eixo.
     */
    private function calcularSimilaridade(array $vetorFilme, array $vetorMusica): array
    {
        $somaQuadrados = 0.0;
        $comparativo = [];

        foreach (self::EIXOS as $eixo) {
            $valorFilme = $vetorFilme[$eixo];
            $valorMusica = $vetorMusica[$eixo];
            $diferenca = $valorFilme - $valorMusica;

            $somaQuadrados += $diferenca * $diferenca;
            $comparativo[$eixo] = [
                'filme'     => $valorFilme,
                'musica'    => $valorMusica,
                'diferenca' => round(abs($diferenca), 1),
            ];
        }

        $distancia = sqrt($somaQuadrados);
        $distanciaMaxima = sqrt(count(self::EIXOS) * 100.0);
        $afinidade = max(0.0, (1.0 - ($distancia / $distanciaMaxima)) * 100.0);

        return [$distancia, $afinidade, $comparativo];
    }

    private function carregarMusicas(): array
    {
        // Ignora faixas ainda não calibradas (vetor_calibrado = 0) para não distorcer a Distância Euclidiana
        $stmt = $this->pdo->query(
            'SELECT id, titulo, artista, album, ano, url_capa, origem, provedor, provedor_id, isrc,
                    url_externa, url_preview, energia, tensao, melancolia, grandiosidade,
                    nostalgia, sensualidade, clima_sugerido
             FROM musicas
             WHERE vetor_calibrado = 1'
        );

        return $stmt->fetchAll();
    }
}
