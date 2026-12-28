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

// Catálogo inicial curado (200 faixas: 20 por cada um dos 10 arquétipos, variadas em décadas e estilos)
// [titulo, artista, ano, energia, tensao, melancolia, grandiosidade, nostalgia, sensualidade, clima_sugerido]
$musicas = [
    // Épico (20)
    ['Time', 'Hans Zimmer', 2010, 6.5, 5.5, 6.5, 10.0, 5.0, 1.0, 'Épico'],
    ['Cornfield Chase', 'Hans Zimmer', 2014, 7.5, 5.0, 5.5, 10.0, 4.5, 1.0, 'Épico'],
    ['Midnight City', 'M83', 2011, 8.5, 3.5, 4.0, 9.0, 7.0, 2.5, 'Épico'],
    ['Knights of Cydonia', 'Muse', 2006, 9.0, 6.0, 3.0, 9.5, 6.0, 1.5, 'Épico'],
    ['Bohemian Rhapsody', 'Queen', 1975, 8.0, 4.5, 5.5, 9.5, 9.0, 2.0, 'Épico'],
    ['Starlight', 'Muse', 2006, 8.0, 3.0, 4.5, 9.0, 6.0, 2.5, 'Épico'],
    ['Now We Are Free', 'Lisa Gerrard & Hans Zimmer', 2000, 5.5, 4.0, 7.5, 10.0, 6.5, 1.5, 'Épico'],
    ['He\'s a Pirate', 'Klaus Badelt', 2003, 9.0, 6.0, 1.5, 9.5, 6.5, 1.0, 'Épico'],
    ['Imperial March', 'John Williams', 1980, 7.5, 8.0, 3.5, 10.0, 9.0, 0.5, 'Épico'],
    ['Duel of the Fates', 'John Williams', 1999, 9.0, 8.5, 3.0, 10.0, 7.0, 0.5, 'Épico'],
    ['Outro', 'M83', 2011, 6.5, 3.5, 6.5, 9.5, 6.0, 1.5, 'Épico'],
    ['Hoppipolla', 'Sigur Rós', 2005, 6.0, 1.5, 5.5, 9.0, 7.0, 1.5, 'Épico'],
    ['Viva La Vida', 'Coldplay', 2008, 7.5, 3.0, 5.0, 9.0, 6.5, 2.0, 'Épico'],
    ['My Songs Know What You Did in the Dark', 'Fall Out Boy', 2013, 8.5, 5.5, 2.0, 8.5, 4.5, 2.0, 'Épico'],
    ['Stairway to Heaven', 'Led Zeppelin', 1971, 6.5, 3.5, 5.5, 9.5, 9.5, 2.0, 'Épico'],
    ['Comfortably Numb', 'Pink Floyd', 1979, 5.0, 4.5, 7.5, 9.5, 9.0, 2.0, 'Épico'],
    ['One', 'Metallica', 1988, 8.5, 8.5, 7.0, 9.0, 8.0, 0.5, 'Épico'],
    ['Kashmir', 'Led Zeppelin', 1975, 7.5, 5.5, 3.5, 9.5, 8.5, 2.5, 'Épico'],
    ['Skyfall', 'Adele', 2012, 6.0, 6.5, 6.0, 9.5, 5.5, 4.0, 'Épico'],
    ['No Time for Caution', 'Hans Zimmer', 2014, 8.0, 8.5, 4.5, 10.0, 4.5, 0.5, 'Épico'],

    // Sombrio (20)
    ['Master of Puppets', 'Metallica', 1986, 9.5, 9.5, 4.0, 7.5, 8.0, 0.5, 'Sombrio'],
    ['Closer', 'Nine Inch Nails', 1994, 8.0, 9.0, 5.5, 5.0, 7.0, 8.5, 'Sombrio'],
    ['Bury a Friend', 'Billie Eilish', 2019, 6.0, 9.0, 6.0, 4.5, 2.5, 4.5, 'Sombrio'],
    ['Angel', 'Massive Attack', 1998, 5.5, 9.0, 6.5, 6.5, 6.5, 6.5, 'Sombrio'],
    ['Paint It, Black', 'The Rolling Stones', 1966, 7.5, 8.5, 6.5, 6.0, 9.0, 2.0, 'Sombrio'],
    ['Black Hole Sun', 'Soundgarden', 1994, 6.0, 7.5, 8.0, 7.0, 8.0, 2.5, 'Sombrio'],
    ['A Forest', 'The Cure', 1980, 6.5, 8.0, 7.0, 5.5, 8.5, 2.0, 'Sombrio'],
    ['Bela Lugosi\'s Dead', 'Bauhaus', 1979, 5.0, 9.0, 7.0, 6.0, 8.5, 3.0, 'Sombrio'],
    ['People Are Strange', 'The Doors', 1967, 5.0, 7.0, 7.0, 4.5, 9.0, 2.5, 'Sombrio'],
    ['Where Is My Mind?', 'Pixies', 1988, 6.5, 6.5, 7.0, 6.5, 8.5, 2.0, 'Sombrio'],
    ['Blackstar', 'David Bowie', 2015, 4.5, 8.5, 8.0, 8.0, 4.5, 3.0, 'Sombrio'],
    ['Paranoid Android', 'Radiohead', 1997, 7.0, 8.0, 7.5, 7.5, 7.0, 1.5, 'Sombrio'],
    ['Personal Jesus', 'Depeche Mode', 1989, 7.5, 7.5, 4.5, 6.0, 8.0, 5.5, 'Sombrio'],
    ['Red Right Hand', 'Nick Cave & The Bad Seeds', 1994, 5.0, 9.0, 6.0, 6.5, 7.0, 4.0, 'Sombrio'],
    ['Lullaby', 'The Cure', 1989, 5.5, 7.5, 6.5, 5.0, 8.0, 4.5, 'Sombrio'],
    ['Iron Man', 'Black Sabbath', 1970, 8.0, 9.0, 4.5, 7.0, 9.0, 0.5, 'Sombrio'],
    ['Bad Guy', 'Billie Eilish', 2019, 7.0, 6.5, 3.5, 4.5, 2.0, 5.5, 'Sombrio'],
    ['O Corvo', 'Matanza', 2003, 8.5, 8.5, 5.0, 5.5, 5.5, 1.5, 'Sombrio'],
    ['The Killing Moon', 'Echo & The Bunnymen', 1984, 5.5, 7.0, 7.5, 7.0, 8.5, 4.0, 'Sombrio'],
    ['Zombie', 'The Cranberries', 1994, 8.0, 8.0, 7.5, 7.5, 8.0, 1.5, 'Sombrio'],

    // Adrenalina (20)
    ['Sabotage', 'Beastie Boys', 1994, 9.5, 8.0, 2.0, 6.0, 7.5, 1.5, 'Adrenalina'],
    ['Hysteria', 'Muse', 2003, 9.5, 7.5, 3.5, 7.0, 5.5, 2.0, 'Adrenalina'],
    ['Smells Like Teen Spirit', 'Nirvana', 1991, 9.5, 7.5, 4.5, 6.5, 8.0, 1.5, 'Adrenalina'],
    ['Run Boy Run', 'Woodkid', 2013, 9.0, 7.5, 3.0, 8.5, 3.5, 1.0, 'Adrenalina'],
    ['Bulls on Parade', 'Rage Against the Machine', 1996, 9.5, 8.5, 2.5, 6.0, 7.0, 1.0, 'Adrenalina'],
    ['Killing in the Name', 'Rage Against the Machine', 1992, 10.0, 9.0, 2.0, 6.5, 7.5, 0.5, 'Adrenalina'],
    ['Seven Nation Army', 'The White Stripes', 2003, 8.5, 7.0, 2.5, 7.0, 6.0, 2.5, 'Adrenalina'],
    ['Firestarter', 'The Prodigy', 1996, 10.0, 9.0, 2.0, 6.0, 7.0, 2.0, 'Adrenalina'],
    ['Immigrant Song', 'Led Zeppelin', 1970, 9.5, 7.5, 1.5, 8.5, 9.0, 1.5, 'Adrenalina'],
    ['Ace of Spades', 'Motörhead', 1980, 10.0, 8.0, 1.5, 6.5, 8.5, 1.0, 'Adrenalina'],
    ['Thunderstruck', 'AC/DC', 1990, 9.5, 6.5, 1.0, 8.5, 8.0, 1.5, 'Adrenalina'],
    ['Black Skinhead', 'Kanye West', 2013, 9.5, 8.5, 2.5, 7.5, 3.5, 3.0, 'Adrenalina'],
    ['Song 2', 'Blur', 1997, 9.5, 6.0, 1.5, 5.0, 7.0, 1.5, 'Adrenalina'],
    ['Blitzkrieg Bop', 'Ramones', 1976, 9.5, 5.5, 1.0, 4.5, 9.0, 1.0, 'Adrenalina'],
    ['Lose Yourself', 'Eminem', 2002, 9.0, 8.0, 5.5, 8.0, 6.5, 1.0, 'Adrenalina'],
    ['BFG Division', 'Mick Gordon', 2016, 10.0, 9.5, 2.0, 9.0, 2.5, 0.5, 'Adrenalina'],
    ['Chop Suey!', 'System Of A Down', 2001, 9.5, 8.5, 5.0, 7.5, 6.5, 1.0, 'Adrenalina'],
    ['Du Hast', 'Rammstein', 1997, 9.5, 8.5, 2.5, 7.5, 6.5, 2.5, 'Adrenalina'],
    ['Rádio Pirata', 'RPM', 1985, 8.5, 6.5, 2.5, 6.5, 8.5, 2.5, 'Adrenalina'],
    ['Gasoline', 'Audioslave', 2002, 9.0, 7.5, 3.0, 7.0, 6.0, 1.5, 'Adrenalina'],

    // Dinâmico (20)
    ['Harder, Better, Faster, Stronger', 'Daft Punk', 2001, 8.5, 4.0, 2.0, 6.0, 6.5, 3.0, 'Dinâmico'],
    ['Feel Good Inc.', 'Gorillaz', 2005, 8.0, 5.0, 4.0, 5.5, 6.0, 3.0, 'Dinâmico'],
    ['Supermassive Black Hole', 'Muse', 2006, 8.5, 5.5, 2.5, 6.5, 5.5, 6.5, 'Dinâmico'],
    ['Take Me Out', 'Franz Ferdinand', 2004, 8.5, 4.5, 2.5, 5.0, 6.0, 3.5, 'Dinâmico'],
    ['Pais e Filhos', 'Legião Urbana', 1989, 7.0, 4.5, 6.5, 6.5, 8.5, 1.5, 'Dinâmico'],
    ['Do I Wanna Know?', 'Arctic Monkeys', 2013, 7.0, 5.0, 4.0, 6.0, 4.5, 7.0, 'Dinâmico'],
    ['Reptilia', 'The Strokes', 2003, 8.5, 5.5, 3.0, 5.0, 6.5, 3.0, 'Dinâmico'],
    ['Around the World', 'Daft Punk', 1997, 8.5, 3.0, 1.5, 5.5, 7.0, 4.0, 'Dinâmico'],
    ['Fluorescent Adolescent', 'Arctic Monkeys', 2007, 8.0, 3.5, 4.0, 4.5, 6.0, 3.0, 'Dinâmico'],
    ['Pumped Up Kicks', 'Foster The People', 2010, 7.5, 5.5, 4.5, 4.5, 5.0, 2.0, 'Dinâmico'],
    ['Kids', 'MGMT', 2007, 8.5, 3.5, 3.0, 6.0, 6.5, 2.5, 'Dinâmico'],
    ['Electric Feel', 'MGMT', 2007, 8.0, 3.0, 2.0, 5.0, 6.0, 5.5, 'Dinâmico'],
    ['Time to Pretend', 'MGMT', 2007, 8.0, 3.5, 4.5, 6.5, 6.5, 2.5, 'Dinâmico'],
    ['Clint Eastwood', 'Gorillaz', 2001, 7.5, 5.0, 4.5, 5.5, 6.5, 2.5, 'Dinâmico'],
    ['Bitter Sweet Symphony', 'The Verve', 1997, 7.0, 4.5, 6.5, 8.5, 7.5, 1.5, 'Dinâmico'],
    ['Last Nite', 'The Strokes', 2001, 8.5, 3.5, 2.5, 4.5, 6.5, 3.5, 'Dinâmico'],
    ['Tempo Perdido', 'Legião Urbana', 1986, 7.5, 4.0, 6.0, 6.0, 9.0, 2.0, 'Dinâmico'],
    ['Proibida Pra Mim', 'Charlie Brown Jr.', 1997, 8.0, 3.5, 3.5, 4.5, 7.5, 4.0, 'Dinâmico'],
    ['Are You Gonna Be My Girl', 'Jet', 2003, 9.0, 4.0, 1.5, 5.0, 6.0, 4.5, 'Dinâmico'],
    ['1901', 'Phoenix', 2009, 8.5, 3.0, 2.5, 6.0, 5.5, 3.0, 'Dinâmico'],

    // Vibrante (20)
    ['Blinding Lights', 'The Weeknd', 2019, 9.0, 2.5, 2.5, 6.5, 7.5, 4.5, 'Vibrante'],
    ['September', 'Earth, Wind & Fire', 1978, 9.0, 1.0, 1.0, 6.0, 9.0, 4.0, 'Vibrante'],
    ['Uptown Funk', 'Mark Ronson', 2014, 9.5, 1.5, 1.0, 5.5, 4.5, 5.0, 'Vibrante'],
    ['Mr. Brightside', 'The Killers', 2003, 9.0, 3.5, 4.0, 7.0, 6.5, 2.5, 'Vibrante'],
    ['Não Quero Dinheiro', 'Tim Maia', 1971, 8.5, 1.0, 1.0, 5.0, 9.0, 4.5, 'Vibrante'],
    ['Get Lucky', 'Daft Punk', 2013, 8.5, 1.5, 1.5, 5.5, 6.5, 6.0, 'Vibrante'],
    ['Levitating', 'Dua Lipa', 2020, 9.0, 1.5, 1.0, 5.0, 4.0, 6.0, 'Vibrante'],
    ['Don\'t Stop Me Now', 'Queen', 1978, 9.5, 2.0, 1.0, 7.5, 8.5, 3.5, 'Vibrante'],
    ['I Wanna Dance with Somebody', 'Whitney Houston', 1987, 9.0, 1.0, 1.5, 6.5, 9.0, 4.0, 'Vibrante'],
    ['Dancing Queen', 'ABBA', 1976, 8.5, 1.0, 1.5, 6.5, 9.5, 3.5, 'Vibrante'],
    ['Can\'t Stop', 'Red Hot Chili Peppers', 2002, 9.0, 3.0, 1.5, 5.5, 6.5, 3.0, 'Vibrante'],
    ['Valerie', 'Amy Winehouse', 2007, 8.0, 1.5, 2.0, 4.5, 6.0, 4.5, 'Vibrante'],
    ['Happy', 'Pharrell Williams', 2013, 8.5, 0.5, 0.5, 4.0, 4.0, 2.0, 'Vibrante'],
    ['As It Was', 'Harry Styles', 2022, 8.0, 2.0, 3.5, 5.0, 5.0, 3.0, 'Vibrante'],
    ['Do Leme ao Pontal', 'Tim Maia', 1986, 8.5, 0.5, 1.0, 4.5, 8.5, 4.5, 'Vibrante'],
    ['Descobridor dos Sete Mares', 'Tim Maia', 1983, 8.5, 1.0, 1.0, 5.5, 8.5, 3.5, 'Vibrante'],
    ['Anna Júlia', 'Los Hermanos', 1999, 8.5, 1.5, 3.0, 4.5, 7.5, 2.5, 'Vibrante'],
    ['Wannabe', 'Spice Girls', 1996, 9.0, 1.0, 1.0, 4.5, 8.0, 3.0, 'Vibrante'],
    ['Hey Ya!', 'Outkast', 2003, 9.0, 1.5, 2.5, 5.0, 6.5, 3.5, 'Vibrante'],
    ['Walking on Sunshine', 'Katrina & The Waves', 1985, 9.5, 0.5, 0.5, 4.5, 8.5, 2.0, 'Vibrante'],

    // Melancólico (20)
    ['Hurt', 'Johnny Cash', 2002, 2.5, 4.5, 10.0, 5.5, 7.5, 1.0, 'Melancólico'],
    ['Exit Music (For a Film)', 'Radiohead', 1997, 3.5, 6.0, 9.5, 7.5, 6.5, 1.5, 'Melancólico'],
    ['Mad World', 'Gary Jules', 2001, 2.0, 4.5, 9.5, 4.5, 6.5, 1.0, 'Melancólico'],
    ['Someone Like You', 'Adele', 2011, 3.0, 3.0, 9.0, 6.0, 5.0, 3.0, 'Melancólico'],
    ['Construção', 'Chico Buarque', 1971, 4.5, 6.5, 9.0, 7.0, 9.0, 1.0, 'Melancólico'],
    ['Creep', 'Radiohead', 1992, 4.5, 5.0, 9.0, 5.5, 8.0, 2.0, 'Melancólico'],
    ['Hallelujah', 'Jeff Buckley', 1994, 2.5, 3.0, 9.0, 7.0, 7.5, 3.5, 'Melancólico'],
    ['Fix You', 'Coldplay', 2005, 4.0, 3.5, 8.5, 8.0, 6.5, 1.5, 'Melancólico'],
    ['The Scientist', 'Coldplay', 2002, 3.0, 2.5, 9.0, 6.5, 6.5, 2.0, 'Melancólico'],
    ['Nothing Compares 2 U', 'Sinéad O\'Connor', 1990, 3.0, 3.5, 9.5, 6.5, 8.5, 2.5, 'Melancólico'],
    ['Tears in Heaven', 'Eric Clapton', 1992, 2.5, 2.5, 9.5, 5.5, 8.0, 1.5, 'Melancólico'],
    ['The Night We Met', 'Lord Huron', 2015, 3.5, 3.0, 9.0, 5.5, 7.0, 2.5, 'Melancólico'],
    ['Skinny Love', 'Bon Iver', 2007, 3.0, 3.5, 9.0, 5.0, 6.0, 2.0, 'Melancólico'],
    ['Back to Black', 'Amy Winehouse', 2006, 4.5, 5.0, 9.0, 6.0, 6.5, 5.0, 'Melancólico'],
    ['My Immortal', 'Evanescence', 2003, 3.5, 4.5, 9.5, 7.0, 6.5, 2.0, 'Melancólico'],
    ['No Surprises', 'Radiohead', 1997, 2.5, 3.5, 9.5, 5.0, 7.0, 1.0, 'Melancólico'],
    ['Yesterday', 'The Beatles', 1965, 2.5, 2.0, 9.0, 5.5, 9.5, 1.5, 'Melancólico'],
    ['Cálice', 'Chico Buarque & Milton Nascimento', 1978, 4.0, 6.0, 9.0, 7.0, 9.0, 1.0, 'Melancólico'],
    ['Codinome Beija-Flor', 'Cazuza', 1985, 3.5, 3.5, 9.0, 6.0, 8.5, 3.0, 'Melancólico'],
    ['Black', 'Pearl Jam', 1991, 4.5, 5.0, 9.5, 7.5, 8.0, 2.5, 'Melancólico'],

    // Nostálgico (20)
    ['Take On Me', 'a-ha', 1984, 8.5, 2.0, 2.5, 6.0, 10.0, 2.5, 'Nostálgico'],
    ['Dreams', 'Fleetwood Mac', 1977, 5.5, 2.5, 5.5, 5.5, 9.5, 4.5, 'Nostálgico'],
    ['The Power of Love', 'Huey Lewis & The News', 1985, 8.0, 2.0, 1.5, 6.5, 9.5, 2.5, 'Nostálgico'],
    ['Evidências', 'Chitãozinho & Xororó', 1990, 6.5, 2.5, 6.5, 7.0, 9.5, 4.0, 'Nostálgico'],
    ['Stand by Me', 'Ben E. King', 1961, 4.5, 2.0, 5.5, 5.5, 10.0, 4.0, 'Nostálgico'],
    ['Africa', 'Toto', 1982, 7.0, 2.0, 3.5, 7.0, 9.5, 3.0, 'Nostálgico'],
    ['Time After Time', 'Cyndi Lauper', 1983, 5.5, 2.5, 6.5, 6.0, 9.5, 3.5, 'Nostálgico'],
    ['Everybody Wants to Rule the World', 'Tears For Fears', 1985, 7.0, 3.0, 4.0, 6.5, 9.5, 2.5, 'Nostálgico'],
    ['Don\'t You (Forget About Me)', 'Simple Minds', 1985, 7.5, 3.0, 4.5, 7.0, 9.5, 2.5, 'Nostálgico'],
    ['Sweet Dreams (Are Made of This)', 'Eurythmics', 1983, 7.5, 5.0, 3.5, 6.0, 9.0, 4.0, 'Nostálgico'],
    ['Hotel California', 'Eagles', 1976, 5.5, 4.0, 5.5, 7.5, 9.5, 3.5, 'Nostálgico'],
    ['Wish You Were Here', 'Pink Floyd', 1975, 4.0, 2.5, 7.5, 7.0, 9.5, 2.0, 'Nostálgico'],
    ['Here Comes the Sun', 'The Beatles', 1969, 6.0, 0.5, 2.0, 5.5, 9.5, 2.0, 'Nostálgico'],
    ['Running Up That Hill', 'Kate Bush', 1985, 7.5, 5.0, 5.5, 8.0, 9.5, 3.5, 'Nostálgico'],
    ['Eduardo e Mônica', 'Legião Urbana', 1986, 6.5, 1.5, 3.5, 5.5, 9.5, 3.0, 'Nostálgico'],
    ['Lanterna dos Afogados', 'Os Paralamas do Sucesso', 1989, 5.0, 2.5, 6.5, 5.5, 9.0, 3.5, 'Nostálgico'],
    ['Garota de Ipanema', 'Stan Getz & João Gilberto', 1964, 4.0, 1.0, 3.0, 4.5, 10.0, 6.0, 'Nostálgico'],
    ['Come and Get Your Love', 'Redbone', 1973, 8.0, 1.0, 1.0, 5.0, 9.5, 3.5, 'Nostálgico'],
    ['Landslide', 'Fleetwood Mac', 1975, 3.0, 2.0, 7.5, 5.0, 9.5, 2.0, 'Nostálgico'],
    ['Blue Monday', 'New Order', 1983, 8.0, 4.0, 4.0, 6.0, 9.5, 3.0, 'Nostálgico'],

    // Sexy (20)
    ['No Ordinary Love', 'Sade', 1992, 4.5, 3.5, 5.0, 4.5, 7.5, 9.5, 'Sexy'],
    ['Wicked Game', 'Chris Isaak', 1989, 4.0, 4.0, 7.0, 5.0, 8.0, 9.5, 'Sexy'],
    ['Earned It', 'The Weeknd', 2014, 5.0, 4.0, 4.0, 5.5, 3.5, 9.5, 'Sexy'],
    ['Glory Box', 'Portishead', 1994, 4.5, 5.5, 6.5, 5.0, 7.0, 9.0, 'Sexy'],
    ['Let\'s Get It On', 'Marvin Gaye', 1973, 5.5, 1.5, 2.5, 5.0, 9.0, 10.0, 'Sexy'],
    ['Sexual Healing', 'Marvin Gaye', 1982, 5.5, 1.5, 2.5, 4.5, 8.5, 9.5, 'Sexy'],
    ['I Put a Spell on You', 'Nina Simone', 1965, 5.5, 5.5, 5.5, 6.5, 8.5, 8.5, 'Sexy'],
    ['Smooth Operator', 'Sade', 1984, 5.0, 2.5, 3.0, 4.5, 8.5, 9.0, 'Sexy'],
    ['Careless Whisper', 'George Michael', 1984, 5.0, 2.5, 6.0, 5.5, 9.0, 9.0, 'Sexy'],
    ['The Hills', 'The Weeknd', 2015, 6.0, 6.5, 5.0, 5.5, 2.5, 8.5, 'Sexy'],
    ['Call Out My Name', 'The Weeknd', 2018, 4.5, 4.0, 7.5, 5.5, 2.5, 8.5, 'Sexy'],
    ['Two Weeks', 'FKA twigs', 2014, 5.0, 4.5, 4.5, 6.0, 2.5, 9.5, 'Sexy'],
    ['Feels Like We Only Go Backwards', 'Tame Impala', 2012, 6.0, 2.5, 5.0, 6.0, 6.0, 7.5, 'Sexy'],
    ['Crazy in Love', 'Beyoncé', 2003, 9.0, 2.0, 1.0, 6.5, 5.5, 8.5, 'Sexy'],
    ['Sway', 'Dean Martin', 1954, 5.5, 2.0, 2.0, 4.5, 9.0, 8.5, 'Sexy'],
    ['Feeling Good', 'Nina Simone', 1965, 6.0, 3.5, 3.5, 7.5, 8.5, 8.5, 'Sexy'],
    ['I Wanna Be Yours', 'Arctic Monkeys', 2013, 4.5, 3.5, 5.0, 5.0, 4.5, 9.0, 'Sexy'],
    ['Fade Into You', 'Mazzy Star', 1993, 3.5, 3.0, 7.5, 5.5, 8.0, 8.5, 'Sexy'],
    ['Me Adora', 'Pitty', 2009, 6.5, 3.5, 4.0, 5.0, 5.5, 8.5, 'Sexy'],
    ['Cheia de Charme', 'Guilherme Arantes', 1985, 6.0, 1.5, 2.5, 5.0, 8.5, 8.0, 'Sexy'],

    // Tenso (20)
    ['Nightcall', 'Kavinsky', 2010, 6.5, 7.5, 5.5, 6.0, 7.5, 5.5, 'Tenso'],
    ['Lux Aeterna', 'Clint Mansell', 2000, 6.0, 9.5, 8.0, 8.5, 5.5, 1.0, 'Tenso'],
    ['Psycho Killer', 'Talking Heads', 1977, 7.0, 8.0, 3.5, 4.0, 8.5, 2.0, 'Tenso'],
    ['Tubular Bells (Part One)', 'Mike Oldfield', 1973, 5.0, 9.0, 5.0, 6.5, 8.5, 1.0, 'Tenso'],
    ['Teardrop', 'Massive Attack', 1998, 4.5, 7.5, 7.0, 5.5, 6.5, 5.0, 'Tenso'],
    ['Halloween Theme', 'John Carpenter', 1978, 5.5, 9.5, 4.5, 6.0, 9.0, 0.5, 'Tenso'],
    ['Main Title (Jaws)', 'John Williams', 1975, 6.0, 9.5, 3.5, 7.5, 9.0, 0.5, 'Tenso'],
    ['Everything In Its Right Place', 'Radiohead', 2000, 5.0, 7.5, 6.5, 6.5, 6.5, 2.0, 'Tenso'],
    ['Climbing Up the Walls', 'Radiohead', 1997, 5.5, 9.0, 7.5, 6.5, 6.5, 1.5, 'Tenso'],
    ['A Real Hero', 'College & Electric Youth', 2010, 5.5, 6.5, 6.0, 6.5, 7.5, 4.0, 'Tenso'],
    ['Tick of the Clock', 'Chromatics', 2007, 6.0, 8.0, 4.5, 5.5, 6.0, 3.5, 'Tenso'],
    ['Stranger Things', 'Kyle Dixon & Michael Stein', 2016, 6.0, 8.5, 5.0, 7.0, 8.5, 1.5, 'Tenso'],
    ['In the House - In a Heartbeat', 'John Murphy', 2002, 7.0, 9.0, 7.0, 8.0, 5.5, 0.5, 'Tenso'],
    ['Why So Serious?', 'Hans Zimmer', 2008, 5.0, 9.5, 6.0, 8.5, 4.5, 1.0, 'Tenso'],
    ['Mind Heist', 'Zack Hemsey', 2010, 7.0, 8.5, 5.0, 9.5, 4.5, 1.0, 'Tenso'],
    ['Short Change Hero', 'The Heavy', 2009, 6.5, 7.5, 4.5, 6.0, 5.5, 3.5, 'Tenso'],
    ['Breezeblocks', 'alt-J', 2012, 6.5, 7.0, 6.0, 5.0, 4.5, 3.5, 'Tenso'],
    ['Heathens', 'Twenty One Pilots', 2016, 6.5, 7.5, 5.5, 6.0, 3.0, 3.0, 'Tenso'],
    ['Way Down We Go', 'KALEO', 2015, 6.0, 7.5, 6.0, 7.0, 3.5, 5.0, 'Tenso'],
    ['Supernova', 'O Rappa', 1996, 6.5, 7.5, 5.0, 5.5, 7.0, 2.0, 'Tenso'],

    // Contemplativo (20)
    ['Experience', 'Ludovico Einaudi', 2013, 4.0, 3.0, 6.5, 7.5, 4.5, 2.0, 'Contemplativo'],
    ['On the Nature of Daylight', 'Max Richter', 2004, 2.5, 3.5, 8.5, 7.0, 5.0, 1.5, 'Contemplativo'],
    ['Resonance', 'HOME', 2014, 4.5, 2.0, 4.5, 5.0, 8.5, 3.0, 'Contemplativo'],
    ['Águas de Março', 'Elis Regina & Tom Jobim', 1974, 4.5, 1.5, 4.0, 5.0, 9.5, 4.0, 'Contemplativo'],
    ['So What', 'Miles Davis', 1959, 3.5, 3.0, 5.0, 5.5, 9.5, 4.5, 'Contemplativo'],
    ['Nuvole Bianche', 'Ludovico Einaudi', 2004, 3.0, 2.0, 6.5, 6.5, 5.5, 2.0, 'Contemplativo'],
    ['Clair de Lune', 'Claude Debussy', 1905, 2.0, 1.5, 6.0, 6.5, 9.5, 3.0, 'Contemplativo'],
    ['Gymnopédie No. 1', 'Erik Satie', 1888, 1.5, 1.5, 6.5, 5.0, 9.5, 2.5, 'Contemplativo'],
    ['Spiegel im Spiegel', 'Arvo Pärt', 1978, 1.0, 2.0, 7.5, 6.0, 7.0, 1.0, 'Contemplativo'],
    ['An Ending (Ascent)', 'Brian Eno', 1983, 2.0, 2.0, 6.0, 8.5, 7.5, 1.5, 'Contemplativo'],
    ['Avril 14th', 'Aphex Twin', 2001, 2.0, 1.5, 6.0, 4.5, 7.0, 1.5, 'Contemplativo'],
    ['Daydreaming', 'Radiohead', 2016, 2.0, 4.0, 8.0, 6.5, 4.5, 1.5, 'Contemplativo'],
    ['Sunset Lover', 'Petit Biscuit', 2015, 5.0, 1.5, 3.5, 5.0, 5.0, 3.5, 'Contemplativo'],
    ['Space Song', 'Beach House', 2015, 4.0, 2.5, 7.0, 6.5, 6.5, 4.0, 'Contemplativo'],
    ['Apocalypse', 'Cigarettes After Sex', 2017, 3.0, 2.5, 7.5, 5.5, 5.0, 6.5, 'Contemplativo'],
    ['Tezeta (Nostalgia)', 'Mulatu Astatke', 1972, 3.5, 2.5, 5.5, 5.0, 9.0, 4.0, 'Contemplativo'],
    ['Blue in Green', 'Miles Davis', 1959, 2.0, 2.5, 7.0, 5.0, 9.5, 4.0, 'Contemplativo'],
    ['Intro', 'The xx', 2009, 4.0, 3.0, 5.5, 5.5, 6.0, 5.0, 'Contemplativo'],
    ['Porcelain', 'Moby', 1999, 4.5, 2.5, 6.5, 6.0, 7.5, 3.0, 'Contemplativo'],
    ['Chega de Saudade', 'João Gilberto', 1958, 4.0, 1.5, 5.0, 4.5, 9.5, 4.5, 'Contemplativo'],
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

    // 4. Catálogo inicial de músicas (idempotente por titulo + artista)
    $stmtBuscarMusica = $pdo->prepare(
        'SELECT id, url_capa FROM musicas WHERE LOWER(titulo) = LOWER(:titulo) AND LOWER(artista) = LOWER(:artista) LIMIT 1'
    );
    $stmtInsertMusica = $pdo->prepare(
        'INSERT INTO musicas (titulo, artista, ano, origem, energia, tensao, melancolia, grandiosidade, nostalgia, sensualidade, clima_sugerido, vetor_calibrado)
         VALUES (:titulo, :artista, :ano, :origem, :energia, :tensao, :melancolia, :grandiosidade, :nostalgia, :sensualidade, :clima_sugerido, :vetor_calibrado)'
    );
    $stmtUpdateVetores = $pdo->prepare(
        'UPDATE musicas
         SET ano = :ano,
             origem = CASE WHEN origem IS NULL OR origem = "" THEN :origem ELSE origem END,
             energia = :energia, tensao = :tensao, melancolia = :melancolia,
             grandiosidade = :grandiosidade, nostalgia = :nostalgia, sensualidade = :sensualidade,
             clima_sugerido = :clima_sugerido,
             vetor_calibrado = :vetor_calibrado
         WHERE id = :id'
    );

    foreach ($musicas as $m) {
        $stmtBuscarMusica->execute([
            ':titulo'  => $m[0],
            ':artista' => $m[1],
        ]);
        $existente = $stmtBuscarMusica->fetch();

        $params = [
            ':ano'             => $m[2],
            ':origem'          => 'seed',
            ':energia'         => $m[3],
            ':tensao'          => $m[4],
            ':melancolia'      => $m[5],
            ':grandiosidade'   => $m[6],
            ':nostalgia'       => $m[7],
            ':sensualidade'    => $m[8],
            ':clima_sugerido'  => $m[9],
            ':vetor_calibrado' => 1,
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
         SET provedor = :provedor, provedor_id = :provedor_id, deezer_id = :deezer_id, isrc = :isrc,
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
                ':deezer_id'   => $info['provedor'] === 'deezer' ? $info['provedor_id'] : null,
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
