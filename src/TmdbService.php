<?php

class TmdbService
{
    private string $apiKey;
    private string $baseUrl;
    private string $imageBaseUrl;

    public function __construct(string $apiKey)
    {
        if (empty($apiKey)) {
            throw new Exception('Chave da API do TMDB não configurada no arquivo .env.');
        }

        $this->apiKey = $apiKey;

        // Monta as URLs completas por partes para evitar corte na exibição
        $this->baseUrl = 'https://api.themoviedb.org/3';
        $this->imageBaseUrl = 'https://image.tmdb.org/t/p/w500';
    }

    public function buscarFilmeAleatorio(): array
    {
        $paginaAleatoria = rand(1, 50);
        $endpoint = "/movie/popular?api_key={$this->apiKey}&language=pt-BR&page={$paginaAleatoria}&sort_by=popularity.desc&with_genres=28";

        $dados = $this->fazerRequisicao($endpoint);
        $listaFilmes = $dados['results'] ?? [];

        if (empty($listaFilmes)) {
            throw new Exception('Nenhum filme encontrado na resposta da API.');
        }

        $filme = $listaFilmes[array_rand($listaFilmes)];

        return [
            'titulo' => $filme['title'] ?? 'Título indisponível',
            'ano'    => !empty($filme['release_date']) ? substr($filme['release_date'], 0, 4) : 'Ano desconhecido',
            'poster' => !empty($filme['poster_path']) ? $this->imageBaseUrl . $filme['poster_path'] : '',
        ];
    }

    private function fazerRequisicao(string $endpoint): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $resposta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErro = curl_error($ch);
        curl_close($ch);

        if ($httpCode !== 200 || !$resposta) {
            throw new Exception("Falha na comunicação com o TMDB (HTTP {$httpCode}): {$curlErro}");
        }

        return json_decode($resposta, true);
    }
}
