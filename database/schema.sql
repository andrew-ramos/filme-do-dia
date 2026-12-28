-- Schema do banco SQLite para o motor de Content-Based Filtering (Filme do Dia)

CREATE TABLE IF NOT EXISTS musicas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titulo TEXT NOT NULL,
    artista TEXT NOT NULL,
    album TEXT DEFAULT '',
    ano INTEGER NULL,
    url_capa TEXT DEFAULT '',
    origem TEXT NOT NULL DEFAULT 'seed',
    provedor TEXT NOT NULL DEFAULT 'manual',
    provedor_id TEXT NULL,
    deezer_id TEXT NULL,
    isrc TEXT NULL,
    url_externa TEXT DEFAULT '',
    url_preview TEXT NULL,
    energia REAL NOT NULL,
    tensao REAL NOT NULL,
    melancolia REAL NOT NULL,
    grandiosidade REAL NOT NULL,
    nostalgia REAL NOT NULL,
    sensualidade REAL NOT NULL,
    clima_sugerido TEXT DEFAULT '',
    vetor_calibrado INTEGER NOT NULL DEFAULT 1,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (provedor, provedor_id)
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_musicas_deezer_id
    ON musicas (deezer_id)
    WHERE deezer_id IS NOT NULL AND deezer_id != '';

CREATE UNIQUE INDEX IF NOT EXISTS idx_musicas_titulo_artista
    ON musicas (LOWER(titulo), LOWER(artista));

CREATE TABLE IF NOT EXISTS generos_perfis (
    genre_id INTEGER PRIMARY KEY,
    nome TEXT NOT NULL,
    energia REAL NOT NULL,
    tensao REAL NOT NULL,
    melancolia REAL NOT NULL,
    grandiosidade REAL NOT NULL,
    ajuste_nostalgia REAL NOT NULL,
    sensualidade REAL NOT NULL
);

CREATE TABLE IF NOT EXISTS keywords_regras (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    termo TEXT NOT NULL UNIQUE,
    delta_energia REAL NOT NULL DEFAULT 0.0,
    delta_tensao REAL NOT NULL DEFAULT 0.0,
    delta_melancolia REAL NOT NULL DEFAULT 0.0,
    delta_grandiosidade REAL NOT NULL DEFAULT 0.0,
    delta_nostalgia REAL NOT NULL DEFAULT 0.0,
    delta_sensualidade REAL NOT NULL DEFAULT 0.0
);

-- Eixos NULL indicam que aquele atributo não participa do cálculo daquele arquétipo
CREATE TABLE IF NOT EXISTS climas_arquetipos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL UNIQUE,
    energia REAL NULL,
    tensao REAL NULL,
    melancolia REAL NULL,
    grandiosidade REAL NULL,
    nostalgia REAL NULL,
    sensualidade REAL NULL
);
