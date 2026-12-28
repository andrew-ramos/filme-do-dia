const formBusca = document.getElementById('form-busca');
const inputBusca = document.getElementById('input-busca');
const btnBuscar = document.getElementById('btn-buscar');
const btnSortear = document.getElementById('btn-sortear');
const listaBuscaDiv = document.getElementById('lista-busca');
const resultadoDiv = document.getElementById('resultado');
const resultadoMusicaDiv = document.getElementById('resultado-musica');
const devToggleWrap = document.getElementById('dev-toggle-ingestao-wrap');
const toggleIngerirTrilha = document.getElementById('toggle-ingerir-trilha');

// Exibe o toggle de ingestão automática apenas em ambiente de desenvolvimento local
const emDesenvolvimento = ['localhost', '127.0.0.1', '::1'].includes(window.location.hostname);
if (devToggleWrap && emDesenvolvimento) {
    devToggleWrap.hidden = false;
}

// Evita que uma requisição antiga seja exibida após uma nova escolha de filme
let sorteioAtual = 0;

formBusca.addEventListener('submit', async (evento) => {
    evento.preventDefault();

    const termo = inputBusca.value.trim();
    if (!termo) {
        return;
    }

    sorteioAtual += 1;
    const idRequisicao = sorteioAtual;

    btnBuscar.disabled = true;
    btnBuscar.textContent = 'Buscando...';
    listaBuscaDiv.innerHTML = '';

    try {
        const resposta = await fetch(`/api.php?busca=${encodeURIComponent(termo)}`);
        const dados = await resposta.json();

        if (!resposta.ok || !dados.sucesso) {
            throw new Error(dados.erro || 'Erro inesperado ao pesquisar filmes.');
        }

        if (idRequisicao !== sorteioAtual) {
            return;
        }

        renderizarListaBusca(dados.resultados || []);
    } catch (erro) {
        if (idRequisicao === sorteioAtual) {
            listaBuscaDiv.appendChild(criarElementoErro(erro.message));
        }
    } finally {
        btnBuscar.disabled = false;
        btnBuscar.textContent = 'Buscar';
    }
});

btnSortear.addEventListener('click', () => {
    carregarFilme('/api.php', true);
});

async function carregarFilme(url, ehSorteio = false) {
    sorteioAtual += 1;
    const idSorteio = sorteioAtual;

    btnSortear.disabled = true;
    btnBuscar.disabled = true;
    if (ehSorteio) {
        btnSortear.textContent = 'Buscando filme...';
    }

    listaBuscaDiv.innerHTML = '';
    resultadoDiv.innerHTML = '';
    resultadoMusicaDiv.innerHTML = '';

    try {
        const resposta = await fetch(url);
        const dados = await resposta.json();

        if (!resposta.ok || !dados.sucesso) {
            throw new Error(dados.erro || 'Erro inesperado ao buscar filme.');
        }

        if (idSorteio !== sorteioAtual) {
            return;
        }

        resultadoDiv.appendChild(criarCardFilme(dados.filme, dados.analise || null, idSorteio));
    } catch (erro) {
        if (idSorteio === sorteioAtual) {
            resultadoDiv.appendChild(criarElementoErro(erro.message));
        }
    } finally {
        btnSortear.disabled = false;
        btnBuscar.disabled = false;
        btnSortear.textContent = 'Escolher outro filme';
    }
}

function renderizarListaBusca(resultados) {
    if (resultados.length === 0) {
        const vazio = document.createElement('p');
        vazio.className = 'busca-vazia';
        vazio.textContent = 'Nenhum filme encontrado com esse título.';
        listaBuscaDiv.appendChild(vazio);
        return;
    }

    resultados.forEach((item) => {
        const botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'busca-item';

        if (item.poster) {
            const thumb = document.createElement('img');
            thumb.src = item.poster;
            thumb.alt = `Pôster de ${item.titulo}`;
            botao.appendChild(thumb);
        }

        const info = document.createElement('div');
        info.className = 'busca-item-info';

        const titulo = document.createElement('strong');
        titulo.textContent = item.titulo;
        info.appendChild(titulo);

        const ano = document.createElement('span');
        ano.textContent = item.ano;
        info.appendChild(ano);

        botao.appendChild(info);
        botao.addEventListener('click', () => {
            carregarFilme(`/api.php?id=${encodeURIComponent(item.id)}`);
        });

        listaBuscaDiv.appendChild(botao);
    });
}

function criarCardFilme(filme, analise, idSorteio) {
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

    if (analise && analise.vetor) {
        card.appendChild(criarBlocoAnalise(analise));
    }

    if (analise && analise.vetor) {
        const btnVibe = document.createElement('button');
        btnVibe.type = 'button';
        btnVibe.className = 'btn-vibe';
        btnVibe.textContent = 'Buscar música com essa vibe';

        btnVibe.addEventListener('click', () => {
            buscarMusicaPorVetor(analise.vetor, filme, btnVibe, idSorteio);
        });

        card.appendChild(btnVibe);
    } else {
        const aviso = document.createElement('p');
        aviso.className = 'aviso';
        aviso.textContent = 'Vetor de atributos indisponível para buscar música correspondente.';
        card.appendChild(aviso);
    }

    return card;
}

async function buscarMusicaPorVetor(vetor, filme, btnVibe, idSorteio) {
    btnVibe.disabled = true;
    btnVibe.textContent = 'Buscando música...';
    resultadoMusicaDiv.innerHTML = '';

    try {
        const params = new URLSearchParams({
            energia: vetor.energia ?? 0,
            tensao: vetor.tensao ?? 0,
            melancolia: vetor.melancolia ?? 0,
            grandiosidade: vetor.grandiosidade ?? 0,
            nostalgia: vetor.nostalgia ?? 0,
            sensualidade: vetor.sensualidade ?? 0,
            playlist: '1',
        });

        if (filme && filme.titulo) {
            params.set('titulo', filme.titulo);
        }
        if (filme && filme.titulo_original) {
            params.set('titulo_original', filme.titulo_original);
        }
        if (filme && Number.isInteger(filme.ano)) {
            params.set('ano', String(filme.ano));
        }
        if (emDesenvolvimento && toggleIngerirTrilha && toggleIngerirTrilha.checked) {
            params.set('ingerir', '1');
        }

        const resposta = await fetch(`/musica.php?${params.toString()}`);
        const dados = await resposta.json();

        if (!resposta.ok || !dados.sucesso) {
            throw new Error(dados.erro || 'Erro inesperado ao buscar música.');
        }

        if (idSorteio !== sorteioAtual) {
            return;
        }

        resultadoMusicaDiv.appendChild(criarCardMusica(dados.musica));

        if (Array.isArray(dados.playlist) && dados.playlist.length > 0) {
            resultadoMusicaDiv.appendChild(criarListaPlaylist(dados.playlist));
        }
    } catch (erro) {
        if (idSorteio === sorteioAtual) {
            resultadoMusicaDiv.appendChild(criarElementoErro(erro.message));
        }
    } finally {
        btnVibe.disabled = false;
        btnVibe.textContent = 'Buscar outra música com essa vibe';
    }
}

function criarBlocoAnalise(analise) {
    const bloco = document.createElement('div');
    bloco.className = 'analise-vibe';

    const cabecalho = document.createElement('div');
    cabecalho.className = 'analise-topo';

    const titulo = document.createElement('span');
    titulo.textContent = 'Atributos do filme';
    cabecalho.appendChild(titulo);

    const clima = document.createElement('span');
    clima.className = 'badge-clima';
    clima.textContent = `Clima: ${analise.clima}`;
    cabecalho.appendChild(clima);

    bloco.appendChild(cabecalho);

    const rotulos = {
        energia: 'Energia',
        tensao: 'Tensão',
        melancolia: 'Melancolia',
        grandiosidade: 'Grandiosidade',
        nostalgia: 'Nostalgia',
        sensualidade: 'Sensualidade',
    };

    Object.entries(rotulos).forEach(([chave, nome]) => {
        const valor = Number(analise.vetor[chave] ?? 0);
        const linha = document.createElement('div');
        linha.className = 'eixo-linha';

        const texto = document.createElement('div');
        texto.className = 'eixo-texto';

        const label = document.createElement('span');
        label.textContent = nome;
        const nota = document.createElement('strong');
        nota.textContent = `${valor}/10`;

        texto.appendChild(label);
        texto.appendChild(nota);

        const barra = document.createElement('div');
        barra.className = 'eixo-barra';
        const preenchimento = document.createElement('div');
        preenchimento.className = 'eixo-preenchimento';
        preenchimento.style.width = `${Math.max(0, Math.min(100, valor * 10))}%`;
        barra.appendChild(preenchimento);

        linha.appendChild(texto);
        linha.appendChild(barra);
        bloco.appendChild(linha);
    });

    if (Array.isArray(analise.keywords_aplicadas) && analise.keywords_aplicadas.length > 0) {
        const aplicadas = document.createElement('p');
        aplicadas.className = 'keywords-aplicadas';
        aplicadas.textContent = `Fatores: ${analise.keywords_aplicadas.join(', ')}`;
        bloco.appendChild(aplicadas);
    }

    if (analise.detalhamento) {
        bloco.appendChild(criarPainelDetalhamento(analise.detalhamento, rotulos));
    }

    return bloco;
}

function criarPainelDetalhamento(detalhamento, rotulos) {
    const details = document.createElement('details');
    details.className = 'debug-calculo';

    const summary = document.createElement('summary');
    summary.textContent = 'Ver detalhamento do cálculo';
    details.appendChild(summary);

    const conteudo = document.createElement('div');
    conteudo.className = 'debug-conteudo';

    // 1. Regra e ranking completo dos arquétipos de clima
    if (detalhamento.regra_clima) {
        conteudo.appendChild(criarSecaoDebug('Clima composto', [detalhamento.regra_clima]));
    }

    if (Array.isArray(detalhamento.climas_ranking) && detalhamento.climas_ranking.length > 0) {
        const listaClimas = detalhamento.climas_ranking
            .map((c) => `${c.nome} (${c.afinidade}%)`)
            .join(' · ');
        conteudo.appendChild(criarSecaoDebug('Ranking completo de climas', [listaClimas]));
    }

    // 2. Contribuição de cada gênero e média base
    const linhasGeneros = [];
    if (Array.isArray(detalhamento.generos) && detalhamento.generos.length > 0) {
        detalhamento.generos.forEach((g) => {
            linhasGeneros.push(
                `${g.nome}: E ${g.energia} | T ${g.tensao} | M ${g.melancolia} | G ${g.grandiosidade} | N ${formatarDelta(g.ajuste_nostalgia)} | S ${g.sensualidade}`
            );
        });
    } else {
        linhasGeneros.push('Nenhum gênero reconhecido (usado perfil neutro).');
    }

    if (detalhamento.media_base) {
        const b = detalhamento.media_base;
        linhasGeneros.push(
            `Média base: E ${b.energia} | T ${b.tensao} | M ${b.melancolia} | G ${b.grandiosidade} | S ${b.sensualidade}`
        );
    }
    conteudo.appendChild(criarSecaoDebug('1. Base por gêneros (E/T/M/G/N/S)', linhasGeneros));

    // 3. Nostalgia temporal
    if (detalhamento.nostalgia_temporal) {
        const nt = detalhamento.nostalgia_temporal;
        const descAno = nt.ano ? `${nt.ano} (${nt.idade} anos)` : 'Ano desconhecido';
        conteudo.appendChild(criarSecaoDebug('2. Nostalgia temporal', [
            `${descAno} → base ${nt.base_temporal} + ajuste gêneros ${formatarDelta(nt.ajuste_generos)}`,
        ]));
    }

    // 4. Keywords aplicadas e ignoradas
    const linhasKw = [];
    if (Array.isArray(detalhamento.keywords_detalhes) && detalhamento.keywords_detalhes.length > 0) {
        detalhamento.keywords_detalhes.forEach((item) => {
            const deltas = Object.entries(item.deltas)
                .map(([eixo, val]) => `${rotulos[eixo] || eixo} ${formatarDelta(val)}`)
                .join(', ');
            linhasKw.push(`"${item.keyword}" (regra "${item.regra}"): ${deltas}`);
        });
    } else {
        linhasKw.push('Nenhuma keyword do catálogo foi ativada.');
    }
    conteudo.appendChild(criarSecaoDebug('3. Ajustes por keywords', linhasKw));

    if (Array.isArray(detalhamento.keywords_ignoradas) && detalhamento.keywords_ignoradas.length > 0) {
        conteudo.appendChild(criarSecaoDebug(
            'Keywords sem regra ainda',
            [detalhamento.keywords_ignoradas.join(', ')]
        ));
    }

    details.appendChild(conteudo);
    return details;
}

function criarSecaoDebug(tituloTexto, linhas) {
    const secao = document.createElement('div');
    secao.className = 'debug-secao';

    const titulo = document.createElement('strong');
    titulo.textContent = tituloTexto;
    secao.appendChild(titulo);

    linhas.forEach((texto) => {
        const p = document.createElement('p');
        p.textContent = texto;
        secao.appendChild(p);
    });

    return secao;
}

function formatarDelta(valor) {
    const numero = Number(valor ?? 0);
    return numero >= 0 ? `+${numero}` : `${numero}`;
}

function criarCardMusica(musica) {
    const card = document.createElement('div');
    card.className = 'card card-musica';

    const capaUrl = musica.capa || musica.url_capa;
    if (capaUrl) {
        const img = document.createElement('img');
        img.src = capaUrl;
        img.alt = `Capa do álbum de ${musica.artista}`;
        card.appendChild(img);
    }

    const badge = document.createElement('span');
    badge.className = 'badge-musica';
    badge.textContent = musica.afinidade !== undefined
        ? `Match musical · ${musica.afinidade}%`
        : 'Match musical';
    card.appendChild(badge);

    const titulo = document.createElement('h2');
    titulo.textContent = musica.titulo;
    card.appendChild(titulo);

    card.appendChild(criarLinhaMetadado('Artista: ', musica.artista));
    if (musica.album) {
        card.appendChild(criarLinhaMetadado('Álbum: ', musica.album));
    }
    if (musica.ano !== null && musica.ano !== undefined) {
        card.appendChild(criarLinhaMetadado('Ano: ', musica.ano));
    }

    if (musica.vetor) {
        card.appendChild(criarBlocoAnaliseMusica(musica));
    }

    return card;
}

function criarBadgeOrigem(origemMatch) {
    const badge = document.createElement('span');
    if (origemMatch === 'soundtrack') {
        badge.className = 'badge-origem badge-origem-trilha';
        badge.textContent = 'Na trilha oficial';
    } else {
        badge.className = 'badge-origem badge-origem-vibe';
        badge.textContent = 'Mesma vibe';
    }
    return badge;
}

function criarListaPlaylist(playlist) {
    const container = document.createElement('div');
    container.className = 'card card-playlist';

    const titulo = document.createElement('h3');
    titulo.textContent = 'Playlist sugerida';
    container.appendChild(titulo);

    const lista = document.createElement('ul');
    lista.className = 'playlist-itens';

    playlist.forEach((faixa) => {
        const item = document.createElement('li');
        item.className = 'playlist-item';

        const info = document.createElement('div');
        info.className = 'playlist-info';

        const nome = document.createElement('strong');
        nome.textContent = faixa.titulo || 'Sem título';

        const artista = document.createElement('span');
        const afinidadeTxt = faixa.afinidade !== undefined ? ` · ${faixa.afinidade}%` : '';
        artista.textContent = `${faixa.artista || 'Artista desconhecido'}${afinidadeTxt}`;

        info.appendChild(nome);
        info.appendChild(artista);

        item.appendChild(info);
        item.appendChild(criarBadgeOrigem(faixa.origem_match));
        lista.appendChild(item);
    });

    container.appendChild(lista);
    return container;
}

function criarBlocoAnaliseMusica(musica) {
    const bloco = document.createElement('div');
    bloco.className = 'analise-vibe';

    const cabecalho = document.createElement('div');
    cabecalho.className = 'analise-topo';

    const titulo = document.createElement('span');
    titulo.textContent = 'Atributos da música';
    cabecalho.appendChild(titulo);

    if (musica.clima_sugerido) {
        const clima = document.createElement('span');
        clima.className = 'badge-clima badge-clima-musica';
        clima.textContent = `Clima: ${musica.clima_sugerido}`;
        cabecalho.appendChild(clima);
    }

    bloco.appendChild(cabecalho);

    const rotulos = {
        energia: 'Energia',
        tensao: 'Tensão',
        melancolia: 'Melancolia',
        grandiosidade: 'Grandiosidade',
        nostalgia: 'Nostalgia',
        sensualidade: 'Sensualidade',
    };

    Object.entries(rotulos).forEach(([chave, nome]) => {
        const valor = Number(musica.vetor[chave] ?? 0);
        const comp = musica.comparativo ? musica.comparativo[chave] : null;

        const linha = document.createElement('div');
        linha.className = 'eixo-linha';

        const texto = document.createElement('div');
        texto.className = 'eixo-texto';

        const label = document.createElement('span');
        label.textContent = nome;
        const nota = document.createElement('strong');
        nota.textContent = comp && comp.diferenca !== undefined
            ? `${valor}/10 (Δ ${comp.diferenca})`
            : `${valor}/10`;

        texto.appendChild(label);
        texto.appendChild(nota);

        const barra = document.createElement('div');
        barra.className = 'eixo-barra';
        const preenchimento = document.createElement('div');
        preenchimento.className = 'eixo-preenchimento eixo-preenchimento-musica';
        preenchimento.style.width = `${Math.max(0, Math.min(100, valor * 10))}%`;
        barra.appendChild(preenchimento);

        linha.appendChild(texto);
        linha.appendChild(barra);
        bloco.appendChild(linha);
    });

    if (musica.distancia !== undefined || (Array.isArray(musica.candidatas_top) && musica.candidatas_top.length > 0)) {
        const detalhes = document.createElement('details');
        detalhes.className = 'debug-calculo';

        const resumo = document.createElement('summary');
        resumo.textContent = 'Ver detalhes do match';
        detalhes.appendChild(resumo);

        const conteudo = document.createElement('div');
        conteudo.className = 'debug-conteudo';

        if (musica.distancia !== undefined) {
            const secaoDist = document.createElement('div');
            secaoDist.className = 'debug-secao';
            const distTitulo = document.createElement('strong');
            distTitulo.textContent = 'Distância Euclidiana (6D)';
            const distTexto = document.createElement('p');
            distTexto.textContent = `${musica.distancia} (quanto menor, maior a afinidade)`;
            secaoDist.appendChild(distTitulo);
            secaoDist.appendChild(distTexto);
            conteudo.appendChild(secaoDist);
        }

        if (Array.isArray(musica.candidatas_top) && musica.candidatas_top.length > 0) {
            const secaoTop = document.createElement('div');
            secaoTop.className = 'debug-secao';
            const topTitulo = document.createElement('strong');
            topTitulo.textContent = 'Top candidatas sorteadas';
            secaoTop.appendChild(topTitulo);

            musica.candidatas_top.forEach((cand, idx) => {
                const p = document.createElement('p');
                const anoTxt = cand.ano ? ` (${cand.ano})` : '';
                p.textContent = `${idx + 1}. ${cand.titulo} — ${cand.artista}${anoTxt} · ${cand.afinidade}%`;
                secaoTop.appendChild(p);
            });

            conteudo.appendChild(secaoTop);
        }

        detalhes.appendChild(conteudo);
        bloco.appendChild(detalhes);
    }

    return bloco;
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
