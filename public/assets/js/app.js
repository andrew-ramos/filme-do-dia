const btnSortear = document.getElementById('btn-sortear');
const resultadoDiv = document.getElementById('resultado');

btnSortear.addEventListener('click', async () => {
    btnSortear.disabled = true;
    btnSortear.textContent = 'Buscando filme...';
    resultadoDiv.innerHTML = '';

    try {
        const resposta = await fetch('/api.php');
        const dados = await resposta.json();

        if (!resposta.ok || !dados.sucesso) {
            throw new Error(dados.erro || 'Erro inesperado ao buscar filme.');
        }

        const card = document.createElement('div');
        card.className = 'card';

        if (dados.filme.poster) {
            const img = document.createElement('img');
            img.src = dados.filme.poster;
            img.alt = `Pôster de ${dados.filme.titulo}`;
            card.appendChild(img);
        }

        const titulo = document.createElement('h2');
        titulo.textContent = dados.filme.titulo;

        const ano = document.createElement('p');
        ano.textContent = 'Ano de lançamento: ';
        const strongAno = document.createElement('strong');
        strongAno.textContent = dados.filme.ano;
        ano.appendChild(strongAno);

        card.appendChild(titulo);
        card.appendChild(ano);
        resultadoDiv.appendChild(card);

    } catch (erro) {
        const erroDiv = document.createElement('div');
        erroDiv.className = 'erro';
        erroDiv.textContent = erro.message;
        resultadoDiv.appendChild(erroDiv);
    } finally {
        btnSortear.disabled = false;
        btnSortear.textContent = 'Escolher outro filme';
    }
});
