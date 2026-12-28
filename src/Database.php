<?php

class Database
{
    private string $dbPath;
    private ?PDO $pdo = null;

    public function __construct(?string $dbPath = null)
    {
        $this->dbPath = $dbPath ?? __DIR__ . '/../database/filme_do_dia.sqlite';
    }

    /**
     * Retorna a conexão PDO com o banco SQLite, reutilizando a instância já aberta.
     */
    public function getConnection(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException(
                'Extensão pdo_sqlite não está habilitada no PHP. Instale o pacote php-sqlite3 / php8.5-sqlite.'
            );
        }

        if ($this->dbPath !== ':memory:') {
            $diretorio = dirname($this->dbPath);
            if (!is_dir($diretorio) && !mkdir($diretorio, 0775, true) && !is_dir($diretorio)) {
                throw new RuntimeException("Não foi possível criar o diretório do banco: {$diretorio}");
            }
        }

        $pdo = new PDO('sqlite:' . $this->dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->pdo = $pdo;
        return $this->pdo;
    }

    /**
     * Executa o script schema.sql para garantir que todas as tabelas existam
     * e aplica migrações incrementais compatíveis com bancos já criados.
     */
    public function inicializarSchema(?string $schemaPath = null): void
    {
        $caminho = $schemaPath ?? __DIR__ . '/../database/schema.sql';
        if (!is_file($caminho)) {
            throw new RuntimeException("Arquivo de schema não encontrado: {$caminho}");
        }

        $sql = file_get_contents($caminho);
        if ($sql === false) {
            throw new RuntimeException("Não foi possível ler o arquivo de schema: {$caminho}");
        }

        $pdo = $this->getConnection();
        // Se a tabela musicas já existir (banco antigo), adiciona colunas novas antes dos índices do schema.sql
        $this->aplicarColunasIncrementais($pdo);
        $pdo->exec($sql);
        $this->sincronizarDadosEIndices($pdo);
    }

    /**
     * Garante que bancos SQLite criados antes da adição de novas colunas
     * recebam rastreabilidade de origem, deezer_id e flag vetor_calibrado.
     */
    private function aplicarColunasIncrementais(PDO $pdo): void
    {
        $stmt = $pdo->query('PRAGMA table_info(musicas)');
        $colunas = $stmt->fetchAll();

        // Tabela ainda não existe; será criada completa pelo schema.sql
        if (empty($colunas)) {
            return;
        }

        $colunasExistentes = [];
        foreach ($colunas as $coluna) {
            $colunasExistentes[$coluna['name']] = true;
        }

        $novasColunas = [
            'origem'          => "ALTER TABLE musicas ADD COLUMN origem TEXT NOT NULL DEFAULT 'seed'",
            'deezer_id'       => 'ALTER TABLE musicas ADD COLUMN deezer_id TEXT NULL',
            'vetor_calibrado' => 'ALTER TABLE musicas ADD COLUMN vetor_calibrado INTEGER NOT NULL DEFAULT 1',
        ];

        foreach ($novasColunas as $nome => $alterSql) {
            if (!isset($colunasExistentes[$nome])) {
                $pdo->exec($alterSql);
            }
        }
    }

    /**
     * Preenche deezer_id para faixas já enriquecidas e garante índices únicos.
     */
    private function sincronizarDadosEIndices(PDO $pdo): void
    {
        $pdo->exec(
            "UPDATE musicas
             SET deezer_id = provedor_id
             WHERE provedor = 'deezer'
               AND provedor_id IS NOT NULL
               AND provedor_id != ''
               AND (deezer_id IS NULL OR deezer_id = '')"
        );

        $pdo->exec(
            "CREATE UNIQUE INDEX IF NOT EXISTS idx_musicas_deezer_id
             ON musicas (deezer_id)
             WHERE deezer_id IS NOT NULL AND deezer_id != ''"
        );

        $pdo->exec(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_musicas_titulo_artista
             ON musicas (LOWER(titulo), LOWER(artista))'
        );
    }

    public function getDbPath(): string
    {
        return $this->dbPath;
    }
}
