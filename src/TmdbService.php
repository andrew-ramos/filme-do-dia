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
        $filmeId = (int) ($filme['id'] ?? 0);

        if ($filmeId <= 0) {
            throw new Exception('ID do filme inválido na resposta da API do TMDB.');
        }

        return $this->buscarDetalhesFilme($filmeId);
    }

    /**
     * Busca detalhes completos do filme (sinopse, nota, gêneros, keywords e diretor) em uma única chamada.
     */
    public function buscarDetalhesFilme(int $filmeId): array
    {
        if ($filmeId <= 0) {
            throw new InvalidArgumentException('ID do filme deve ser maior que zero.');
        }

        $endpoint = "/movie/{$filmeId}?api_key={$this->apiKey}&language=pt-BR&append_to_response=keywords,credits";
        $detalhes = $this->fazerRequisicao($endpoint);

        $ano = null;
        if (!empty($detalhes['release_date']) && preg_match('/^\d{4}/', $detalhes['release_date'], $matches)) {
            $ano = (int) $matches[0];
        }

        $generosLista = $detalhes['genres'] ?? [];
        $generos = array_values(array_filter(array_map(
            fn (array $genero): string => trim((string) ($genero['name'] ?? '')),
            $generosLista
        )));
        $genreIds = array_values(array_filter(array_map(
            fn (array $genero): int => (int) ($genero['id'] ?? 0),
            $generosLista
        )));

        $keywordsBrutas = $detalhes['keywords']['keywords'] ?? $detalhes['keywords']['results'] ?? [];
        $keywords = array_values(array_filter(array_map(
            fn (array $kw): string => trim((string) ($kw['name'] ?? '')),
            $keywordsBrutas
        )));

        $diretores = [];
        foreach ($detalhes['credits']['crew'] ?? [] as $membro) {
            if (($membro['job'] ?? '') === 'Director' && !empty($membro['name'])) {
                $diretores[] = trim((string) $membro['name']);
            }
        }
        $diretores = array_values(array_unique($diretores));

        $sinopse = trim((string) ($detalhes['overview'] ?? ''));

        return [
            'id'        => (int) ($detalhes['id'] ?? $filmeId),
            'titulo'    => $detalhes['title'] ?? 'Título indisponível',
            'ano'       => $ano ?? 'Ano desconhecido',
            'poster'    => !empty($detalhes['poster_path']) ? $this->imageBaseUrl . $detalhes['poster_path'] : '',
            'sinopse'   => $sinopse !== '' ? $sinopse : 'Sinopse indisponível.',
            'nota'      => round((float) ($detalhes['vote_average'] ?? 0), 1),
            'diretor'   => !empty($diretores) ? implode(', ', $diretores) : 'Não informado',
            'generos'   => $generos,
            'genre_ids' => $genreIds,
            'keywords'  => $keywords,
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
