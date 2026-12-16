const btnSortear = document.getElementById('btn-sortear');
const resultadoDiv = document.getElementById('resultado');
const resultadoMusicaDiv = document.getElementById('resultado-musica');

// Evita que uma requisição de música antiga seja exibida após um novo sorteio de filme
let sorteioAtual = 0;

btnSortear.addEventListener('click', async () => {
    sorteioAtual += 1;
    const idSorteio = sorteioAtual;

    btnSortear.disabled = true;
    btnSortear.textContent = 'Buscando filme...';
    resultadoDiv.innerHTML = '';
    resultadoMusicaDiv.innerHTML = '';

    try {
        const resposta = await fetch('/api.php');
        const dados = await resposta.json();

        if (!resposta.ok || !dados.sucesso) {
            throw new Error(dados.erro || 'Erro inesperado ao buscar filme.');
        }

        if (idSorteio !== sorteioAtual) {
            return;
        }

        resultadoDiv.appendChild(criarCardFilme(dados.filme, idSorteio));
    } catch (erro) {
        if (idSorteio === sorteioAtual) {
            resultadoDiv.appendChild(criarElementoErro(erro.message));
        }
    } finally {
        btnSortear.disabled = false;
        btnSortear.textContent = 'Escolher outro filme';
    }
});

function criarCardFilme(filme, idSorteio) {
    const card = document.createElement('div');
    card.className = 'card';

    if (filme.poster) {
        const img = document.createElement('img');
        img.src = filme.poster;
        img.alt = `Pôster de ${filme.titulo}`;
        card.appendChild(img);
    }

    const titulo = document.createElement('h2');
    titulo.textContent = filme.titulo;
    card.appendChild(titulo);

    card.appendChild(criarLinhaMetadado('Ano de lançamento: ', filme.ano));
    card.appendChild(criarLinhaMetadado(
        'Nota média: ',
        typeof filme.nota === 'number' && filme.nota > 0 ? `${filme.nota.toFixed(1)} / 10` : 'Sem avaliação'
    ));
    card.appendChild(criarLinhaMetadado('Diretor: ', filme.diretor || 'Não informado'));

    const generosTexto = Array.isArray(filme.generos) && filme.generos.length > 0
        ? filme.generos.join(', ')
        : 'Não informado';
    card.appendChild(criarLinhaMetadado('Gêneros: ', generosTexto));

    if (filme.sinopse) {
        const sinopse = document.createElement('p');
        sinopse.className = 'sinopse';
        sinopse.textContent = filme.sinopse;
        card.appendChild(sinopse);
    }

    if (Array.isArray(filme.keywords) && filme.keywords.length > 0) {
        const keywords = document.createElement('p');
        keywords.className = 'keywords';
        const limite = 8;
        const exibidas = filme.keywords.slice(0, limite).join(', ');
        const extras = filme.keywords.length > limite ? ` (+${filme.keywords.length - limite})` : '';
        keywords.textContent = `Keywords: ${exibidas}${extras}`;
        card.appendChild(keywords);
    }

    if (Number.isInteger(filme.ano)) {
        const btnVibe = document.createElement('button');
        btnVibe.type = 'button';
        btnVibe.className = 'btn-vibe';
        btnVibe.textContent = `Buscar música com essa vibe: ${filme.ano}`;

        btnVibe.addEventListener('click', () => {
            buscarMusicaPorAno(filme.ano, btnVibe, idSorteio);
        });

        card.appendChild(btnVibe);
    } else {
        const aviso = document.createElement('p');
        aviso.className = 'aviso';
        aviso.textContent = 'Ano indisponível para buscar música correspondente.';
        card.appendChild(aviso);
    }

    return card;
}

async function buscarMusicaPorAno(ano, btnVibe, idSorteio) {
    btnVibe.disabled = true;
    btnVibe.textContent = 'Buscando música...';
    resultadoMusicaDiv.innerHTML = '';

    try {
        const resposta = await fetch(`/musica.php?ano=${encodeURIComponent(ano)}`);
        const dados = await resposta.json();

        if (!resposta.ok || !dados.sucesso) {
            throw new Error(dados.erro || 'Erro inesperado ao buscar música.');
        }

        if (idSorteio !== sorteioAtual) {
            return;
        }

        resultadoMusicaDiv.appendChild(criarCardMusica(dados.musica));
    } catch (erro) {
        if (idSorteio === sorteioAtual) {
            resultadoMusicaDiv.appendChild(criarElementoErro(erro.message));
        }
    } finally {
        btnVibe.disabled = false;
        btnVibe.textContent = `Buscar outra música: ${ano}`;
    }
}

function criarCardMusica(musica) {
    const card = document.createElement('div');
    card.className = 'card card-musica';

    if (musica.capa) {
        const img = document.createElement('img');
        img.src = musica.capa;
        img.alt = `Capa do álbum de ${musica.artista}`;
        card.appendChild(img);
    }

    const badge = document.createElement('span');
    badge.className = 'badge-musica';
    badge.textContent = 'Match musical';
    card.appendChild(badge);

    const titulo = document.createElement('h2');
    titulo.textContent = musica.titulo;
    card.appendChild(titulo);

    card.appendChild(criarLinhaMetadado('Artista: ', musica.artista));
    card.appendChild(criarLinhaMetadado('Ano: ', musica.ano));

    return card;
}

function criarLinhaMetadado(rotulo, valor) {
    const paragrafo = document.createElement('p');
    paragrafo.className = 'meta';
    paragrafo.textContent = rotulo;

    const destaque = document.createElement('strong');
    destaque.textContent = valor;
    paragrafo.appendChild(destaque);

    return paragrafo;
}

function criarElementoErro(mensagem) {
    const erroDiv = document.createElement('div');
    erroDiv.className = 'erro';
    erroDiv.textContent = mensagem;
    return erroDiv;
}
