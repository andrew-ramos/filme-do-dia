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
        // O endpoint /movie/popular não aceita filtros de discover (sort_by/with_genres)
        $endpoint = "/movie/popular?api_key={$this->apiKey}&language=pt-BR&page={$paginaAleatoria}";

        $dados = $this->fazerRequisicao($endpoint);
        $listaFilmes = $dados['results'] ?? [];

        if (empty($listaFilmes)) {
            throw new Exception('Nenhum filme encontrado na resposta da API.');
        }

        $filme = $listaFilmes[array_rand($listaFilmes)];

        $ano = null;
        if (!empty($filme['release_date']) && preg_match('/^\d{4}/', $filme['release_date'], $matches)) {
            $ano = (int) $matches[0];
        }

        return [
            'id'        => (int) ($filme['id'] ?? 0),
            'titulo'    => $filme['title'] ?? 'Título indisponível',
            'ano'       => $ano ?? 'Ano desconhecido',
            'poster'    => !empty($filme['poster_path']) ? $this->imageBaseUrl . $filme['poster_path'] : '',
            'genre_ids' => array_map('intval', $filme['genre_ids'] ?? []),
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

        $dados = json_decode($resposta, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($dados)) {
            throw new Exception('Resposta inválida recebida da API do TMDB.');
        }

        return $dados;
    }
}
