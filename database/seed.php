<?php

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/DeezerService.php';

$enriquecerComDeezer = in_array('--enriquecer', $argv ?? [], true)
    || in_array('--deezer', $argv ?? [], true);

$db = new Database();
$db->inicializarSchema();
$pdo = $db->getConnection();

$generos = [
    [28,    'Ação',              8.5, 6.5, 2.5, 7.5, 0.0, 1.5],
    [12,    'Aventura',          7.5, 4.5, 2.5, 8.5, 0.5, 1.0],
    [16,    'Animação',          6.5, 2.5, 3.0, 6.0, 1.0, 0.0],
    [35,    'Comédia',           7.0, 1.5, 2.0, 3.0, 0.5, 1.5],
    [80,    'Crime',             6.0, 8.0, 4.5, 4.5, 0.5, 2.5],
    [99,    'Documentário',      3.5, 4.0, 5.0, 4.5, 1.0, 0.5],
    [18,    'Drama',             4.0, 5.0, 7.5, 4.5, 0.5, 2.5],
    [10751, 'Família',           6.0, 1.5, 2.5, 5.0, 1.5, 0.0],
    [14,    'Fantasia',          6.5, 4.5, 3.5, 8.5, 1.0, 1.5],
    [36,    'História',          4.5, 5.5, 6.5, 8.0, 2.5, 1.0],
    [27,    'Terror',            6.5, 9.5, 3.5, 4.5, 0.0, 1.5],
    [10402, 'Música',            7.5, 2.0, 4.0, 5.5, 1.5, 3.0],
    [9648,  'Mistério',          4.5, 7.5, 4.5, 5.0, 0.5, 2.0],
    [10749, 'Romance',           4.5, 2.0, 6.0, 4.0, 1.0, 5.5],
    [878,   'Ficção científica', 6.5, 6.5, 4.5, 9.0, 0.0, 1.0],
    [10770, 'Cinema TV',         4.5, 3.5, 4.5, 3.5, 0.5, 1.5],
    [53,    'Thriller',          7.0, 8.5, 3.5, 5.0, 0.0, 2.5],
    [10752, 'Guerra',            7.0, 8.0, 7.5, 9.0, 1.5, 0.5],
    [37,    'Faroeste',          5.5, 6.0, 5.0, 7.0, 3.0, 1.0],
];

$keywords = [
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

$arquetipos = [
    ['Épico',         7.5,  null, null, 9.0,  null, null],
    ['Sombrio',       null, 9.5,  5.0,  null, null, null],
    ['Adrenalina',    9.0,  8.0,  null, null, null, null],
    ['Dinâmico',      8.0,  5.0,  3.0,  null, null, null],
    ['Vibrante',      8.5,  1.5,  2.0,  null, null, null],
    ['Melancólico',   3.5,  4.0,  9.0,  null, null, null],
    ['Nostálgico',    null, 3.0,  null, null, 9.5,  null],
    ['Sexy',          5.5,  null, null, null, null, 8.5],
    ['Tenso',         6.0,  8.5,  null, null, null, null],
    ['Contemplativo', 3.0,  3.0,  5.5,  null, null, null],
];

// Catálogo inicial curado (50 faixas cobrindo todos os 10 arquétipos e décadas)
// [titulo, artista, ano, energia, tensao, melancolia, grandiosidade, nostalgia, sensualidade, clima_sugerido]
$musicas = [
    // Épico
    ['Time', 'Hans Zimmer', 2010, 6.5, 5.5, 6.5, 10.0, 5.0, 1.0, 'Épico'],
    ['Cornfield Chase', 'Hans Zimmer', 2014, 7.5, 5.0, 5.5, 10.0, 4.5, 1.0, 'Épico'],
    ['Midnight City', 'M83', 2011, 8.5, 3.5, 4.0, 9.0, 7.0, 2.5, 'Épico'],
    ['Knights of Cydonia', 'Muse', 2006, 9.0, 6.0, 3.0, 9.5, 6.0, 1.5, 'Épico'],
    ['Bohemian Rhapsody', 'Queen', 1975, 8.0, 4.5, 5.5, 9.5, 9.0, 2.0, 'Épico'],

    // Sombrio
    ['Master of Puppets', 'Metallica', 1986, 9.5, 9.5, 4.0, 7.5, 8.0, 0.5, 'Sombrio'],
    ['Closer', 'Nine Inch Nails', 1994, 8.0, 9.0, 5.5, 5.0, 7.0, 8.5, 'Sombrio'],
    ['Bury a Friend', 'Billie Eilish', 2019, 6.0, 9.0, 6.0, 4.5, 2.5, 4.5, 'Sombrio'],
    ['Angel', 'Massive Attack', 1998, 5.5, 9.0, 6.5, 6.5, 6.5, 6.5, 'Sombrio'],
    ['Paint It, Black', 'The Rolling Stones', 1966, 7.5, 8.5, 6.5, 6.0, 9.0, 2.0, 'Sombrio'],

    // Adrenalina
    ['Sabotage', 'Beastie Boys', 1994, 9.5, 8.0, 2.0, 6.0, 7.5, 1.5, 'Adrenalina'],
    ['Hysteria', 'Muse', 2003, 9.5, 7.5, 3.5, 7.0, 5.5, 2.0, 'Adrenalina'],
    ['Smells Like Teen Spirit', 'Nirvana', 1991, 9.5, 7.5, 4.5, 6.5, 8.0, 1.5, 'Adrenalina'],
    ['Run Boy Run', 'Woodkid', 2013, 9.0, 7.5, 3.0, 8.5, 3.5, 1.0, 'Adrenalina'],
    ['Bulls on Parade', 'Rage Against the Machine', 1996, 9.5, 8.5, 2.5, 6.0, 7.0, 1.0, 'Adrenalina'],

    // Dinâmico
    ['Harder, Better, Faster, Stronger', 'Daft Punk', 2001, 8.5, 4.0, 2.0, 6.0, 6.5, 3.0, 'Dinâmico'],
    ['Feel Good Inc.', 'Gorillaz', 2005, 8.0, 5.0, 4.0, 5.5, 6.0, 3.0, 'Dinâmico'],
    ['Supermassive Black Hole', 'Muse', 2006, 8.5, 5.5, 2.5, 6.5, 5.5, 6.5, 'Dinâmico'],
    ['Take Me Out', 'Franz Ferdinand', 2004, 8.5, 4.5, 2.5, 5.0, 6.0, 3.5, 'Dinâmico'],
    ['Pais e Filhos', 'Legião Urbana', 1989, 7.0, 4.5, 6.5, 6.5, 8.5, 1.5, 'Dinâmico'],

    // Vibrante
    ['Blinding Lights', 'The Weeknd', 2019, 9.0, 2.5, 2.5, 6.5, 7.5, 4.5, 'Vibrante'],
    ['September', 'Earth, Wind & Fire', 1978, 9.0, 1.0, 1.0, 6.0, 9.0, 4.0, 'Vibrante'],
    ['Uptown Funk', 'Mark Ronson', 2014, 9.5, 1.5, 1.0, 5.5, 4.5, 5.0, 'Vibrante'],
    ['Mr. Brightside', 'The Killers', 2003, 9.0, 3.5, 4.0, 7.0, 6.5, 2.5, 'Vibrante'],
    ['Não Quero Dinheiro', 'Tim Maia', 1971, 8.5, 1.0, 1.0, 5.0, 9.0, 4.5, 'Vibrante'],

    // Melancólico
    ['Hurt', 'Johnny Cash', 2002, 2.5, 4.5, 10.0, 5.5, 7.5, 1.0, 'Melancólico'],
    ['Exit Music (For a Film)', 'Radiohead', 1997, 3.5, 6.0, 9.5, 7.5, 6.5, 1.5, 'Melancólico'],
    ['Mad World', 'Gary Jules', 2001, 2.0, 4.5, 9.5, 4.5, 6.5, 1.0, 'Melancólico'],
    ['Someone Like You', 'Adele', 2011, 3.0, 3.0, 9.0, 6.0, 5.0, 3.0, 'Melancólico'],
    ['Construção', 'Chico Buarque', 1971, 4.5, 6.5, 9.0, 7.0, 9.0, 1.0, 'Melancólico'],

    // Nostálgico
    ['Take On Me', 'a-ha', 1984, 8.5, 2.0, 2.5, 6.0, 10.0, 2.5, 'Nostálgico'],
    ['Dreams', 'Fleetwood Mac', 1977, 5.5, 2.5, 5.5, 5.5, 9.5, 4.5, 'Nostálgico'],
    ['The Power of Love', 'Huey Lewis & The News', 1985, 8.0, 2.0, 1.5, 6.5, 9.5, 2.5, 'Nostálgico'],
    ['Evidências', 'Chitãozinho & Xororó', 1990, 6.5, 2.5, 6.5, 7.0, 9.5, 4.0, 'Nostálgico'],
    ['Stand by Me', 'Ben E. King', 1961, 4.5, 2.0, 5.5, 5.5, 10.0, 4.0, 'Nostálgico'],

    // Sexy
    ['No Ordinary Love', 'Sade', 1992, 4.5, 3.5, 5.0, 4.5, 7.5, 9.5, 'Sexy'],
    ['Wicked Game', 'Chris Isaak', 1989, 4.0, 4.0, 7.0, 5.0, 8.0, 9.5, 'Sexy'],
    ['Earned It', 'The Weeknd', 2014, 5.0, 4.0, 4.0, 5.5, 3.5, 9.5, 'Sexy'],
    ['Glory Box', 'Portishead', 1994, 4.5, 5.5, 6.5, 5.0, 7.0, 9.0, 'Sexy'],
    ['Let\'s Get It On', 'Marvin Gaye', 1973, 5.5, 1.5, 2.5, 5.0, 9.0, 10.0, 'Sexy'],

    // Tenso
    ['Nightcall', 'Kavinsky', 2010, 6.5, 7.5, 5.5, 6.0, 7.5, 5.5, 'Tenso'],
    ['Lux Aeterna', 'Clint Mansell', 2000, 6.0, 9.5, 8.0, 8.5, 5.5, 1.0, 'Tenso'],
    ['Psycho Killer', 'Talking Heads', 1977, 7.0, 8.0, 3.5, 4.0, 8.5, 2.0, 'Tenso'],
    ['Tubular Bells (Part One)', 'Mike Oldfield', 1973, 5.0, 9.0, 5.0, 6.5, 8.5, 1.0, 'Tenso'],
    ['Teardrop', 'Massive Attack', 1998, 4.5, 7.5, 7.0, 5.5, 6.5, 5.0, 'Tenso'],

    // Contemplativo
    ['Experience', 'Ludovico Einaudi', 2013, 4.0, 3.0, 6.5, 7.5, 4.5, 2.0, 'Contemplativo'],
    ['On the Nature of Daylight', 'Max Richter', 2004, 2.5, 3.5, 8.5, 7.0, 5.0, 1.5, 'Contemplativo'],
    ['Resonance', 'HOME', 2014, 4.5, 2.0, 4.5, 5.0, 8.5, 3.0, 'Contemplativo'],
    ['Águas de Março', 'Elis Regina & Tom Jobim', 1974, 4.5, 1.5, 4.0, 5.0, 9.5, 4.0, 'Contemplativo'],
    ['So What', 'Miles Davis', 1959, 3.5, 3.0, 5.0, 5.5, 9.5, 4.5, 'Contemplativo'],
];

$pdo->beginTransaction();

try {
    // 1. Gêneros
    $stmtGenero = $pdo->prepare(
        'INSERT INTO generos_perfis (genre_id, nome, energia, tensao, melancolia, grandiosidade, ajuste_nostalgia, sensualidade)
         VALUES (:genre_id, :nome, :energia, :tensao, :melancolia, :grandiosidade, :ajuste_nostalgia, :sensualidade)
         ON CONFLICT(genre_id) DO UPDATE SET
            nome = excluded.nome,
            energia = excluded.energia,
            tensao = excluded.tensao,
            melancolia = excluded.melancolia,
            grandiosidade = excluded.grandiosidade,
            ajuste_nostalgia = excluded.ajuste_nostalgia,
            sensualidade = excluded.sensualidade'
    );

    foreach ($generos as $g) {
        $stmtGenero->execute([
            ':genre_id'         => $g[0],
            ':nome'             => $g[1],
            ':energia'          => $g[2],
            ':tensao'           => $g[3],
            ':melancolia'       => $g[4],
            ':grandiosidade'    => $g[5],
            ':ajuste_nostalgia' => $g[6],
            ':sensualidade'     => $g[7],
        ]);
    }

    // 2. Keywords
    $stmtKeyword = $pdo->prepare(
        'INSERT INTO keywords_regras (termo, delta_energia, delta_tensao, delta_melancolia, delta_grandiosidade, delta_nostalgia, delta_sensualidade)
         VALUES (:termo, :energia, :tensao, :melancolia, :grandiosidade, :nostalgia, :sensualidade)
         ON CONFLICT(termo) DO UPDATE SET
            delta_energia = excluded.delta_energia,
            delta_tensao = excluded.delta_tensao,
            delta_melancolia = excluded.delta_melancolia,
            delta_grandiosidade = excluded.delta_grandiosidade,
            delta_nostalgia = excluded.delta_nostalgia,
            delta_sensualidade = excluded.delta_sensualidade'
    );

    foreach ($keywords as $termo => $deltas) {
        $stmtKeyword->execute([
            ':termo'         => $termo,
            ':energia'       => $deltas['energia'] ?? 0.0,
            ':tensao'        => $deltas['tensao'] ?? 0.0,
            ':melancolia'    => $deltas['melancolia'] ?? 0.0,
            ':grandiosidade' => $deltas['grandiosidade'] ?? 0.0,
            ':nostalgia'     => $deltas['nostalgia'] ?? 0.0,
            ':sensualidade'  => $deltas['sensualidade'] ?? 0.0,
        ]);
    }

    // 3. Arquétipos de Clima
    $stmtArquetipo = $pdo->prepare(
        'INSERT INTO climas_arquetipos (nome, energia, tensao, melancolia, grandiosidade, nostalgia, sensualidade)
         VALUES (:nome, :energia, :tensao, :melancolia, :grandiosidade, :nostalgia, :sensualidade)
         ON CONFLICT(nome) DO UPDATE SET
            energia = excluded.energia,
            tensao = excluded.tensao,
            melancolia = excluded.melancolia,
            grandiosidade = excluded.grandiosidade,
            nostalgia = excluded.nostalgia,
            sensualidade = excluded.sensualidade'
    );

    foreach ($arquetipos as $arq) {
        $stmtArquetipo->execute([
            ':nome'          => $arq[0],
            ':energia'       => $arq[1],
            ':tensao'        => $arq[2],
            ':melancolia'    => $arq[3],
            ':grandiosidade' => $arq[4],
            ':nostalgia'     => $arq[5],
            ':sensualidade'  => $arq[6],
        ]);
    }

    // 4. Catálogo inicial de músicas
    $stmtBuscarMusica = $pdo->prepare(
        'SELECT id, url_capa FROM musicas WHERE LOWER(titulo) = LOWER(:titulo) AND LOWER(artista) = LOWER(:artista) LIMIT 1'
    );
    $stmtInsertMusica = $pdo->prepare(
        'INSERT INTO musicas (titulo, artista, ano, energia, tensao, melancolia, grandiosidade, nostalgia, sensualidade, clima_sugerido)
         VALUES (:titulo, :artista, :ano, :energia, :tensao, :melancolia, :grandiosidade, :nostalgia, :sensualidade, :clima_sugerido)'
    );
    $stmtUpdateVetores = $pdo->prepare(
        'UPDATE musicas
         SET ano = :ano, energia = :energia, tensao = :tensao, melancolia = :melancolia,
             grandiosidade = :grandiosidade, nostalgia = :nostalgia, sensualidade = :sensualidade,
             clima_sugerido = :clima_sugerido
         WHERE id = :id'
    );

    foreach ($musicas as $m) {
        $stmtBuscarMusica->execute([
            ':titulo'  => $m[0],
            ':artista' => $m[1],
        ]);
        $existente = $stmtBuscarMusica->fetch();

        $params = [
            ':ano'            => $m[2],
            ':energia'        => $m[3],
            ':tensao'         => $m[4],
            ':melancolia'     => $m[5],
            ':grandiosidade'  => $m[6],
            ':nostalgia'      => $m[7],
            ':sensualidade'   => $m[8],
            ':clima_sugerido' => $m[9],
        ];

        if ($existente) {
            $params[':id'] = $existente['id'];
            $stmtUpdateVetores->execute($params);
        } else {
            $params[':titulo'] = $m[0];
            $params[':artista'] = $m[1];
            $stmtInsertMusica->execute($params);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erro ao popular banco: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$enriquecidas = 0;
if ($enriquecerComDeezer) {
    echo "Enriquecendo músicas sem capa via API da Deezer..." . PHP_EOL;
    $deezer = new DeezerService();
    $pendentes = $pdo->query("SELECT id, titulo, artista, ano FROM musicas WHERE url_capa = '' OR url_capa IS NULL")->fetchAll();

    $stmtEnriquecer = $pdo->prepare(
        'UPDATE musicas
         SET provedor = :provedor, provedor_id = :provedor_id, isrc = :isrc,
             album = :album, ano = COALESCE(:ano, ano),
             url_capa = :url_capa, url_externa = :url_externa, url_preview = :url_preview
         WHERE id = :id'
    );

    foreach ($pendentes as $faixa) {
        $info = $deezer->buscarFaixaPorArtistaETitulo($faixa['artista'], $faixa['titulo']);
        if ($info === null) {
            echo "  [não encontrada] {$faixa['artista']} - {$faixa['titulo']}" . PHP_EOL;
            continue;
        }

        try {
            $stmtEnriquecer->execute([
                ':provedor'    => $info['provedor'],
                ':provedor_id' => $info['provedor_id'],
                ':isrc'        => $info['isrc'],
                ':album'       => $info['album'],
                ':ano'         => $info['ano'] ?? $faixa['ano'],
                ':url_capa'    => $info['url_capa'],
                ':url_externa' => $info['url_externa'],
                ':url_preview' => $info['url_preview'],
                ':id'          => $faixa['id'],
            ]);
            $enriquecidas += 1;
            echo "  [OK] {$faixa['artista']} - {$faixa['titulo']}" . PHP_EOL;
        } catch (PDOException $e) {
            echo "  [ignorado] {$faixa['artista']} - {$faixa['titulo']}: {$e->getMessage()}" . PHP_EOL;
        }
        usleep(120000);
    }
}

$totais = [
    'generos_perfis'    => (int) $pdo->query('SELECT COUNT(*) FROM generos_perfis')->fetchColumn(),
    'keywords_regras'   => (int) $pdo->query('SELECT COUNT(*) FROM keywords_regras')->fetchColumn(),
    'climas_arquetipos' => (int) $pdo->query('SELECT COUNT(*) FROM climas_arquetipos')->fetchColumn(),
    'musicas'           => (int) $pdo->query('SELECT COUNT(*) FROM musicas')->fetchColumn(),
];

echo "Seed concluído em {$db->getDbPath()}:" . PHP_EOL;
foreach ($totais as $tabela => $qtd) {
    echo "  - {$tabela}: {$qtd} registros" . PHP_EOL;
}

if (!$enriquecerComDeezer) {
    echo "Dica: rode 'php database/seed.php --enriquecer' para buscar capas, links e ISRC na API da Deezer." . PHP_EOL;
} else {
    echo "Faixas enriquecidas via Deezer nesta execução: {$enriquecidas}" . PHP_EOL;
}
