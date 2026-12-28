<?php

/**
 * Serviço desacoplado de ingestão e curadoria musical no SQLite.
 *
 * Reutilizável por CLI, database/seed.php, endpoints REST e serviços futuros
 * de trilha sonora (ex.: Soundtrack API).
 */
class MusicIngestionService
{
    public const EIXOS = [
        'energia',
        'tensao',
        'melancolia',
        'grandiosidade',
        'nostalgia',
        'sensualidade',
    ];

    public const ORIGENS_PERMITIDAS = [
        'seed',
        'soundtrack_api',
        'import',
        'api',
        'manual',
    ];

    private const VALOR_EIXO_NEUTRO = 5.0;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Ingere um único registro de música com validação, deduplicação e transação segura.
     *
     * Contrato de entrada ($dados):
     * - titulo (string, obrigatório)
     * - artista (string, obrigatório)
     * - ano (int|null, opcional: 1800..anoAtual+1)
     * - origem (string, opcional: 'seed'|'soundtrack_api'|'import'|'api'|'manual', padrão 'import')
     * - provedor (string, opcional: padrão 'manual' ou 'deezer' quando deezer_id informado)
     * - provedor_id (string|null, opcional)
     * - deezer_id (string|int|null, opcional — prioridade máxima na deduplicação)
     * - isrc (string|null, opcional)
     * - album (string, opcional)
     * - url_capa (string, opcional)
     * - url_externa (string, opcional)
     * - url_preview (string|null, opcional)
     * - clima_sugerido (string, opcional)
     * - vetor (array<string,float|int>, opcional) ou chaves de eixo diretamente no topo
     * - vetor_calibrado (bool|int, opcional — forçado para 0 se faltar algum eixo)
     *
     * @param array<string, mixed> $dados
     * @param bool $preservarEnriquecimento Quando true, não sobrescreve metadados ricos já salvos com valores vazios.
     * @return array{acao: 'inserida'|'atualizada', id: int, vetor_calibrado: int}
     */
    public function ingerir(array $dados, bool $preservarEnriquecimento = true): array
    {
        $iniciouTransacao = !$this->pdo->inTransaction();
        if ($iniciouTransacao) {
            $this->pdo->beginTransaction();
        }

        try {
            $resultado = $this->upsertItem($this->normalizarDados($dados), $preservarEnriquecimento);

            if ($iniciouTransacao) {
                $this->pdo->commit();
            }

            return $resultado;
        } catch (Throwable $e) {
            if ($iniciouTransacao && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ingere um lote de músicas em uma única transação atômica.
     *
     * @param array<int, array<string, mixed>> $itens
     * @param bool $preservarEnriquecimento
     * @return array{inseridas: int, atualizadas: int, pendentes_calibracao: int, ids: int[]}
     */
    public function ingerirLote(array $itens, bool $preservarEnriquecimento = true): array
    {
        $resumo = [
            'inseridas'            => 0,
            'atualizadas'          => 0,
            'pendentes_calibracao' => 0,
            'ids'                  => [],
        ];

        $iniciouTransacao = !$this->pdo->inTransaction();
        if ($iniciouTransacao) {
            $this->pdo->beginTransaction();
        }

        try {
            foreach ($itens as $indice => $item) {
                if (!is_array($item)) {
                    throw new InvalidArgumentException("Item no índice {$indice} deve ser um array associativo.");
                }

                $resultado = $this->upsertItem($this->normalizarDados($item), $preservarEnriquecimento);

                if ($resultado['acao'] === 'inserida') {
                    $resumo['inseridas']++;
                } else {
                    $resumo['atualizadas']++;
                }

                if ($resultado['vetor_calibrado'] === 0) {
                    $resumo['pendentes_calibracao']++;
                }

                $resumo['ids'][] = $resultado['id'];
            }

            if ($iniciouTransacao) {
                $this->pdo->commit();
            }

            return $resumo;
        } catch (Throwable $e) {
            if ($iniciouTransacao && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Atualiza metadados externos (ex.: retorno de DeezerService::buscarFaixaPorArtistaETitulo)
     * em uma música já cadastrada, sem alterar seus vetores emocionais.
     *
     * @param int $id
     * @param array<string, mixed> $metadados
     */
    public function enriquecerFaixa(int $id, array $metadados): void
    {
        $provedor = $this->normalizarTextoOpcional($metadados['provedor'] ?? null) ?? 'deezer';
        $provedorId = $this->normalizarIdOpcional($metadados['provedor_id'] ?? null);
        $deezerId = $this->normalizarIdOpcional($metadados['deezer_id'] ?? null);

        if ($deezerId === null && $provedor === 'deezer') {
            $deezerId = $provedorId;
        }

        $ano = $this->normalizarAno($metadados['ano'] ?? null);

        $stmt = $this->pdo->prepare(
            'UPDATE musicas
             SET provedor = :provedor,
                 provedor_id = :provedor_id,
                 deezer_id = :deezer_id,
                 isrc = :isrc,
                 album = :album,
                 ano = COALESCE(:ano, ano),
                 url_capa = :url_capa,
                 url_externa = :url_externa,
                 url_preview = :url_preview
             WHERE id = :id'
        );

        $stmt->execute([
            ':provedor'    => $provedor,
            ':provedor_id' => $provedorId,
            ':deezer_id'   => $deezerId,
            ':isrc'        => $this->normalizarTextoOpcional($metadados['isrc'] ?? null),
            ':album'       => (string) ($this->normalizarTextoOpcional($metadados['album'] ?? null) ?? ''),
            ':ano'         => $ano,
            ':url_capa'    => (string) ($this->normalizarTextoOpcional($metadados['url_capa'] ?? null) ?? ''),
            ':url_externa' => (string) ($this->normalizarTextoOpcional($metadados['url_externa'] ?? null) ?? ''),
            ':url_preview' => $this->normalizarTextoOpcional($metadados['url_preview'] ?? null),
            ':id'          => $id,
        ]);
    }

    /**
     * Valida e normaliza todos os campos de entrada antes da persistência.
     *
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    public function normalizarDados(array $dados): array
    {
        $titulo = $this->normalizarTextoObrigatorio($dados['titulo'] ?? null, 'titulo');
        $artista = $this->normalizarTextoObrigatorio($dados['artista'] ?? null, 'artista');
        $ano = $this->normalizarAno($dados['ano'] ?? null);

        $origem = strtolower(trim((string) ($dados['origem'] ?? 'import')));
        if (!in_array($origem, self::ORIGENS_PERMITIDAS, true)) {
            throw new InvalidArgumentException(
                "Origem inválida: '{$origem}'. Valores permitidos: " . implode(', ', self::ORIGENS_PERMITIDAS) . '.'
            );
        }

        $deezerId = $this->normalizarIdOpcional($dados['deezer_id'] ?? null);
        $provedorId = $this->normalizarIdOpcional($dados['provedor_id'] ?? null);
        $provedor = $this->normalizarTextoOpcional($dados['provedor'] ?? null);

        if ($provedor === null) {
            $provedor = $deezerId !== null ? 'deezer' : 'manual';
        }
        $provedor = strtolower($provedor);

        if ($deezerId === null && $provedor === 'deezer') {
            $deezerId = $provedorId;
        }
        if ($provedorId === null && $provedor === 'deezer' && $deezerId !== null) {
            $provedorId = $deezerId;
        }

        $fonteVetor = is_array($dados['vetor'] ?? null) ? $dados['vetor'] : $dados;
        $todosEixosPresentes = true;
        $vetorNormalizado = [];

        foreach (self::EIXOS as $eixo) {
            if (!array_key_exists($eixo, $fonteVetor) || $fonteVetor[$eixo] === null || $fonteVetor[$eixo] === '') {
                $todosEixosPresentes = false;
                $vetorNormalizado[$eixo] = self::VALOR_EIXO_NEUTRO;
                continue;
            }

            if (!is_numeric($fonteVetor[$eixo])) {
                throw new InvalidArgumentException("Eixo '{$eixo}' deve ser numérico.");
            }

            $valor = (float) $fonteVetor[$eixo];
            $vetorNormalizado[$eixo] = round(max(0.0, min(10.0, $valor)), 1);
        }

        $calibracaoExplicita = $dados['vetor_calibrado'] ?? null;
        if (!$todosEixosPresentes) {
            // Sem os 6 eixos curados, marca como não calibrado para não distorcer o match euclidiano
            $vetorCalibrado = 0;
        } elseif ($calibracaoExplicita !== null) {
            $vetorCalibrado = (bool) $calibracaoExplicita ? 1 : 0;
        } else {
            $vetorCalibrado = 1;
        }

        return [
            'titulo'          => $titulo,
            'artista'         => $artista,
            'album'           => (string) ($this->normalizarTextoOpcional($dados['album'] ?? null) ?? ''),
            'ano'             => $ano,
            'origem'          => $origem,
            'provedor'        => $provedor,
            'provedor_id'     => $provedorId,
            'deezer_id'       => $deezerId,
            'isrc'            => $this->normalizarTextoOpcional($dados['isrc'] ?? null),
            'url_capa'        => (string) ($this->normalizarTextoOpcional($dados['url_capa'] ?? null) ?? ''),
            'url_externa'     => (string) ($this->normalizarTextoOpcional($dados['url_externa'] ?? null) ?? ''),
            'url_preview'     => $this->normalizarTextoOpcional($dados['url_preview'] ?? null),
            'clima_sugerido'  => (string) ($this->normalizarTextoOpcional($dados['clima_sugerido'] ?? null) ?? ''),
            'energia'         => $vetorNormalizado['energia'],
            'tensao'          => $vetorNormalizado['tensao'],
            'melancolia'      => $vetorNormalizado['melancolia'],
            'grandiosidade'   => $vetorNormalizado['grandiosidade'],
            'nostalgia'       => $vetorNormalizado['nostalgia'],
            'sensualidade'    => $vetorNormalizado['sensualidade'],
            'vetor_calibrado' => $vetorCalibrado,
        ];
    }

    /**
     * Executa deduplicação determinística e insert/update.
     *
     * @param array<string, mixed> $item
     * @return array{acao: 'inserida'|'atualizada', id: int, vetor_calibrado: int}
     */
    private function upsertItem(array $item, bool $preservarEnriquecimento): array
    {
        $existente = $this->buscarExistente($item['deezer_id'], $item['titulo'], $item['artista']);

        if ($existente === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO musicas (
                    titulo, artista, album, ano, url_capa, origem, provedor, provedor_id,
                    deezer_id, isrc, url_externa, url_preview, energia, tensao, melancolia,
                    grandiosidade, nostalgia, sensualidade, clima_sugerido, vetor_calibrado
                ) VALUES (
                    :titulo, :artista, :album, :ano, :url_capa, :origem, :provedor, :provedor_id,
                    :deezer_id, :isrc, :url_externa, :url_preview, :energia, :tensao, :melancolia,
                    :grandiosidade, :nostalgia, :sensualidade, :clima_sugerido, :vetor_calibrado
                )'
            );

            $stmt->execute([
                ':titulo'          => $item['titulo'],
                ':artista'         => $item['artista'],
                ':album'           => $item['album'],
                ':ano'             => $item['ano'],
                ':url_capa'        => $item['url_capa'],
                ':origem'          => $item['origem'],
                ':provedor'        => $item['provedor'],
                ':provedor_id'     => $item['provedor_id'],
                ':deezer_id'       => $item['deezer_id'],
                ':isrc'            => $item['isrc'],
                ':url_externa'     => $item['url_externa'],
                ':url_preview'     => $item['url_preview'],
                ':energia'         => $item['energia'],
                ':tensao'          => $item['tensao'],
                ':melancolia'      => $item['melancolia'],
                ':grandiosidade'   => $item['grandiosidade'],
                ':nostalgia'       => $item['nostalgia'],
                ':sensualidade'    => $item['sensualidade'],
                ':clima_sugerido'  => $item['clima_sugerido'],
                ':vetor_calibrado' => $item['vetor_calibrado'],
            ]);

            return [
                'acao'            => 'inserida',
                'id'              => (int) $this->pdo->lastInsertId(),
                'vetor_calibrado' => $item['vetor_calibrado'],
            ];
        }

        // Não sobrescreve vetor já calibrado com uma entrada pendente de calibração
        $atualizarVetor = $item['vetor_calibrado'] === 1 || (int) $existente['vetor_calibrado'] === 0;

        $album = $preservarEnriquecimento && $item['album'] === '' ? ($existente['album'] ?? '') : $item['album'];
        $urlCapa = $preservarEnriquecimento && $item['url_capa'] === '' ? ($existente['url_capa'] ?? '') : $item['url_capa'];
        $urlExterna = $preservarEnriquecimento && $item['url_externa'] === '' ? ($existente['url_externa'] ?? '') : $item['url_externa'];
        $urlPreview = $preservarEnriquecimento && $item['url_preview'] === null ? ($existente['url_preview'] ?? null) : $item['url_preview'];
        $isrc = $preservarEnriquecimento && $item['isrc'] === null ? ($existente['isrc'] ?? null) : $item['isrc'];
        $deezerId = $item['deezer_id'] ?? ($existente['deezer_id'] ?? null);
        $provedor = $preservarEnriquecimento && $item['provedor'] === 'manual' && !empty($existente['provedor'])
            ? $existente['provedor']
            : $item['provedor'];
        $provedorId = $preservarEnriquecimento && $item['provedor_id'] === null
            ? ($existente['provedor_id'] ?? null)
            : $item['provedor_id'];
        $origem = !empty($existente['origem']) ? $existente['origem'] : $item['origem'];
        $ano = $item['ano'] ?? ($existente['ano'] !== null ? (int) $existente['ano'] : null);

        $stmt = $this->pdo->prepare(
            'UPDATE musicas
             SET album = :album,
                 ano = :ano,
                 url_capa = :url_capa,
                 origem = :origem,
                 provedor = :provedor,
                 provedor_id = :provedor_id,
                 deezer_id = :deezer_id,
                 isrc = :isrc,
                 url_externa = :url_externa,
                 url_preview = :url_preview,
                 energia = :energia,
                 tensao = :tensao,
                 melancolia = :melancolia,
                 grandiosidade = :grandiosidade,
                 nostalgia = :nostalgia,
                 sensualidade = :sensualidade,
                 clima_sugerido = :clima_sugerido,
                 vetor_calibrado = :vetor_calibrado
             WHERE id = :id'
        );

        $stmt->execute([
            ':album'           => $album,
            ':ano'             => $ano,
            ':url_capa'        => $urlCapa,
            ':origem'          => $origem,
            ':provedor'        => $provedor,
            ':provedor_id'     => $provedorId,
            ':deezer_id'       => $deezerId,
            ':isrc'            => $isrc,
            ':url_externa'     => $urlExterna,
            ':url_preview'     => $urlPreview,
            ':energia'         => $atualizarVetor ? $item['energia'] : (float) $existente['energia'],
            ':tensao'          => $atualizarVetor ? $item['tensao'] : (float) $existente['tensao'],
            ':melancolia'      => $atualizarVetor ? $item['melancolia'] : (float) $existente['melancolia'],
            ':grandiosidade'   => $atualizarVetor ? $item['grandiosidade'] : (float) $existente['grandiosidade'],
            ':nostalgia'       => $atualizarVetor ? $item['nostalgia'] : (float) $existente['nostalgia'],
            ':sensualidade'    => $atualizarVetor ? $item['sensualidade'] : (float) $existente['sensualidade'],
            ':clima_sugerido'  => $atualizarVetor ? $item['clima_sugerido'] : ($existente['clima_sugerido'] ?? ''),
            ':vetor_calibrado' => $atualizarVetor ? $item['vetor_calibrado'] : (int) $existente['vetor_calibrado'],
            ':id'              => (int) $existente['id'],
        ]);

        return [
            'acao'            => 'atualizada',
            'id'              => (int) $existente['id'],
            'vetor_calibrado' => $atualizarVetor ? $item['vetor_calibrado'] : (int) $existente['vetor_calibrado'],
        ];
    }

    /**
     * Busca determinística: prioriza deezer_id e faz fallback por LOWER(titulo) + LOWER(artista).
     *
     * @return array<string, mixed>|null
     */
    private function buscarExistente(?string $deezerId, string $titulo, string $artista): ?array
    {
        if ($deezerId !== null) {
            $stmt = $this->pdo->prepare('SELECT * FROM musicas WHERE deezer_id = :deezer_id LIMIT 1');
            $stmt->execute([':deezer_id' => $deezerId]);
            $encontrada = $stmt->fetch();
            if ($encontrada !== false) {
                return $encontrada;
            }
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM musicas
             WHERE LOWER(titulo) = LOWER(:titulo)
               AND LOWER(artista) = LOWER(:artista)
             LIMIT 1'
        );
        $stmt->execute([
            ':titulo'  => $titulo,
            ':artista' => $artista,
        ]);

        $encontrada = $stmt->fetch();
        return $encontrada !== false ? $encontrada : null;
    }

    private function normalizarTextoObrigatorio(mixed $valor, string $campo): string
    {
        $texto = is_scalar($valor) ? trim((string) $valor) : '';
        if ($texto === '') {
            throw new InvalidArgumentException("Campo obrigatório '{$campo}' não pode estar vazio.");
        }

        return $texto;
    }

    private function normalizarTextoOpcional(mixed $valor): ?string
    {
        if ($valor === null || !is_scalar($valor)) {
            return null;
        }

        $texto = trim((string) $valor);
        return $texto !== '' ? $texto : null;
    }

    private function normalizarIdOpcional(mixed $valor): ?string
    {
        if ($valor === null || !is_scalar($valor)) {
            return null;
        }

        $id = trim((string) $valor);
        return $id !== '' ? $id : null;
    }

    private function normalizarAno(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (filter_var($valor, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException("Ano inválido: deve ser um número inteiro.");
        }

        $ano = (int) $valor;
        $limiteMaximo = (int) date('Y') + 1;
        if ($ano < 1800 || $ano > $limiteMaximo) {
            throw new InvalidArgumentException("Ano fora do intervalo permitido (1800..{$limiteMaximo}): {$ano}.");
        }

        return $ano;
    }
}
