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
     * Executa o script schema.sql para garantir que todas as tabelas existam.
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

        $this->getConnection()->exec($sql);
    }

    public function getDbPath(): string
    {
        return $this->dbPath;
    }
}
