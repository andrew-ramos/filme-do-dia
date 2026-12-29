# 🎬 Filme do Dia — Match Cinematográfico & Musical

Aplicação web desenvolvida em **PHP Vanilla (Orientado a Objetos)** que consome as APIs REST do **TMDB (The Movie Database)** e da **Deezer** para sugerir filmes populares de forma aleatória e recomendar músicas compatíveis com a atmosfera da obra sorteada.

### 🎯 Objetivo do Produto
Evoluir o pareamento simples por ano (v1) para um motor de **Content-Based Filtering (Filtragem Baseada em Conteúdo)** que traduz características de filmes e músicas para um **espaço vetorial comum de atributos emocionais e culturais** (como nostalgia, energia, tensão/melancolia e grandiosidade), calculando matematicamente a afinidade entre filme e música e explicando na interface os atributos detectados.

Projeto construído com foco em boas práticas de arquitetura de software, separação de responsabilidades, segurança de variáveis de ambiente e configuração de servidor web em ambiente Linux.

---

## 🛠️ Stack e Arquitetura

* **Back-end:** PHP 8.5 (POO, `cURL`, endpoint REST retornando JSON, tratamento de exceções com `try/catch`)
* **Front-end:** HTML5 Semântico, CSS3 (Dark Mode) e JavaScript ES6+ (`fetch` API assíncrona com `async/await`)
* **Integração:** API REST v3 do TMDB (The Movie Database) e API pública da Deezer
* **Cache / NoSQL:** Redis (`redis:alpine` com AOF e volume nomeado `redis_data`, preparado para padrão *cache-aside*)[cite: 1]
* **Servidor Web & Infraestrutura:** Docker & Docker Compose (Nginx, PHP-FPM 8.5, Redis) e Ubuntu Linux (pilha LEMP com Virtual Host dedicado para uso local fora do Docker)
* **Versionamento:** Git e GitHub (autenticação SSH e proteção de credenciais via `.env` e `.dockerignore`)

---

## 📂 Estrutura do Projeto

A estrutura segue o princípio de **Separação de Responsabilidades (*Separation of Concerns*)**, mantendo arquivos sensíveis e regras de negócio fora do diretório público acessível pelo navegador:

```text
filme-do-dia/
├── bin/                    # Scripts utilitários CLI
│   └── ingest-soundtrack.php  # Busca e ingestão de trilhas sonoras licenciadas
├── database/               # Definição e arquivos locais do banco SQLite
│   ├── schema.sql          # Estrutura das tabelas (músicas, gêneros, keywords e arquétipos)
│   └── seed.php            # Script CLI para carga inicial e enriquecimento via Deezer
├── docker/                 # Configurações de infraestrutura em containers
│   ├── nginx/
│   │   └── default.conf    # Virtual Host do Nginx (root /var/www/html/public, fastcgi_pass php:9000)
│   └── php/
│       └── custom.ini      # Ajustes de runtime (display_errors=Off, log_errors=On, stderr)
├── public/                 # Diretório raiz público (Document Root do Nginx)
│   ├── assets/             # Arquivos estáticos separados por responsabilidade
│   │   ├── css/
│   │   │   └── style.css   # Estilização da interface
│   │   └── js/
│   │       └── app.js      # Requisições assíncronas (fetch) e manipulação do DOM
│   ├── api.php             # Endpoint interno que retorna os dados do filme em JSON
│   ├── musica.php          # Endpoint interno que retorna a música compatível em JSON
│   └── index.html          # Estrutura HTML principal
├── src/                    # Código-fonte e regras de negócio
│   ├── Database.php               # Classe responsável pela conexão SQLite via PDO
│   ├── DeezerService.php          # Classe responsável pela busca de músicas na API da Deezer
│   ├── MovieAnalyzerService.php   # Classe responsável por traduzir filmes em vetor de atributos
│   ├── MusicIngestionService.php  # Serviço de ingestão, validação, deduplicação e upsert musical
│   ├── MusicMatcherService.php    # Classe responsável pelo match vetorial (Distância Euclidiana)
│   ├── SoundtrackFinderService.php # Descoberta de trilhas licenciadas na Deezer com cache Redis
│   └── TmdbService.php            # Classe responsável pela comunicação HTTP (cURL) com a API do TMDB
├── .dockerignore           # Exclusões do build context (segredos, .git, banco local, docs)
├── .env.example            # Modelo das variáveis de ambiente necessárias
├── .gitignore              # Proteção contra envio de arquivos locais (.env e banco .sqlite)
├── Dockerfile              # Imagem customizada PHP 8.5-FPM (curl, pdo_sqlite, redis)
├── docker-compose.yml      # Orquestração de PHP-FPM, Nginx e Redis (AOF + healthcheck)
└── README.md               # Documentação do projeto
```

---

## 🚀 Como Executar Localmente

### Pré-requisitos
* Docker Compose (recomendado): Docker Engine + Docker Compose Plugin[cite: 1, 2]
* Execução direta no host: PHP 8.0+ (com php-curl e php-sqlite3 / pdo_sqlite) e chave de API gratuita do TMDB[cite: 1, 2]

### Passo a passo

1. **Clone o repositório:**
   ```bash
   git clone git@github.com:seu-usuario/filme-do-dia.git
   cd filme-do-dia
   ```

2. **Configure as variáveis de ambiente:**
   Copie o arquivo de exemplo e insira a sua chave real da API do TMDB:
   ```bash
   cp .env.example .env
   ```
   Edite o arquivo `.env`:
   ```env
   TMDB_API_KEY=sua_chave_de_32_caracteres_aqui
   REDIS_HOST=redis
   REDIS_PORT=6379
   SOUNDTRACK_CACHE_TTL=86400
   ```
   > `REDIS_HOST` e `REDIS_PORT` apontam para o serviço Redis no Docker Compose (`redis:6379`). `SOUNDTRACK_CACHE_TTL` define o tempo de cache das trilhas sonoras em segundos (`86400` = 24h). Em execução fora do Docker sem Redis/`phpredis`, o sistema faz fallback gracioso direto para a API da Deezer.

3. **Inicie o servidor:**
   * **Opção A — Servidor embutido do PHP (Desenvolvimento rápido):**
     ```bash
     php -S localhost:8000 -t public
     ```
     Acesse `http://localhost:8000` no navegador.

   * **Opção B — Nginx + PHP-FPM (Ambiente Linux/LEMP):**
     Configure um *Server Block* no Nginx apontando o `root` para a pasta `/public` do projeto e repassando arquivos `.php` para o socket do `php-fpm`.

   * **Opção C — Docker Compose (Recomendada):**
     1. Copie o arquivo de variáveis de ambiente e preencha suas chaves (TMDB/Deezer):
        ```bash
        cp .env.example .env
        ```
     2. Suba os containers (Redis com AOF, PHP-FPM 8.5 e Nginx):
        ```bash
        docker compose up -d --build
        ```
     3. *(Primeira vez)* Popule e enriqueça o banco SQLite:
        ```bash
        docker compose exec php php database/seed.php
        docker compose exec php php database/seed.php --enriquecer
        ```
     4. Acesse `http://localhost:8080` no navegador.

---

## 🗺️ Roadmap (Próximas Evoluções)

### ✅ v1 — Base e Match Inicial por Ano (Concluída)
- [x] Conexão com a API do TMDB via cURL e sorteio aleatório
- [x] Refatoração para arquitetura em camadas (`src/` e `public/`) com POO
- [x] Configuração de servidor local permanente com Nginx + PHP-FPM
- [x] Implementar requisições assíncronas com JavaScript (`fetch`) sem recarregar a página
- [x] Match musical v1: buscar música popular do mesmo ano do filme via API da Deezer

### 🚀 v2 — Motor de Match por Content-Based Filtering (Espaço Vetorial)
- [x] **Fase 1 (Dados — `TmdbService.php`):** Buscar detalhes completos do filme no TMDB (`keywords`, `credits`/diretor, gêneros, nota média e sinopse) e exibir na interface
- [x] **Fase 2 (Lógica — `MovieAnalyzerService.php`):** Traduzir os dados do filme para um vetor de atributos emocionais e culturais (ex.: Nostalgia, Energia, Sensualidade, Clima) e exibir o perfil calculado na tela
- [x] **Pré-Fase 3 (Busca por Título):** Permitir pesquisar filmes específicos por título no TMDB (além do sorteio aleatório) para facilitar testes e calibração do analisador
- [x] **Fase 3 (Banco SQLite + Match Matemático):** Criar base local em SQLite com catálogo idempotente de 200 músicas pontuadas nos mesmos eixos vetoriais (enriquecido com capas/previews via Deezer, rastreabilidade de `origem`/`deezer_id`/`vetor_calibrado` e migração incremental) e calcular a similaridade matemática para recomendar a música com maior afinidade

### 🎧 v3 — Gerador de Playlist Baseada no Filme
- [ ] Expandir o retorno do match único para uma **playlist com pelo menos 10 músicas** ordenadas por afinidade vetorial com o filme sorteado/buscado (com controle de variedade de artistas e player de áudio/preview)

### 🔄 v4 — Caminho Inverso (Música → Filmes)
- [ ] Inverter o fluxo do motor vetorial: permitir selecionar ou buscar uma música e recomendar **um ou mais filmes** com maior afinidade matemática a partir da base local de filmes analisados no SQLite

### 💡 Evoluções Futuras & Refinamentos (Secundário)
- [ ] Adicionar player de áudio/preview das músicas recomendadas
- [ ] Explorar badges e pontos de corte culturais fora do vetor emocional: **`Nacionalidade`** (usar o país/idioma de origem do filme como critério de corte/filtro ao traduzir para a música), **`Clássico`** e **`Cultura Web/Viral`**
- [ ] Refatoração visual e de estilo da interface (manter layout atual simples durante os testes do motor v2)
- [ ] **Filtragem de álbuns tributo/cover e deduplicação de candidatos:** Refinar a heurística de `SoundtrackFinderService` para descartar coletâneas genéricas/tributos (ex.: *"Friday Night At The Movies"*, *"(From '...')"*) e deduplicar versões repetidas de uma mesma faixa antes da ingestão e exibição na playlist
- [ ] Adicionar filtro por gênero antes do sorteio do filme
- [ ] Criar histórico de filmes e matches já sorteados no SQLite

#### 🛠️ Sistema de Ingestão e Curadoria Musical (Roadmap Técnico)

> **Transparência sobre os dados (Cold Start & Qualidade):** o catálogo inicial de 200 músicas (`database/seed.php`) é um **seed heurístico/curado com apoio de IA** para resolver o *cold start* do motor vetorial e permitir calibração reproduzível. Já as faixas descobertas automaticamente via Deezer entram isoladas por `origem = 'soundtrack_api'` e `vetor_calibrado = 0`, garantindo que não distorçam o cálculo de Distância Euclidiana até passarem por curadoria/calibração (ou futura substituição por *audio features*/embeddings reais).

Visando a expansão da base de músicas com dados manuais, a arquitetura futura seguirá:
- **Origem Delimitada (implementado):** Colunas `origem` (ex.: `'seed'`, `'soundtrack_api'`, `'import'`) e `vetor_calibrado` na tabela `musicas` com migração incremental em `Database::inicializarSchema()`.
- **Deduplicação (implementado):** Índices únicos em `deezer_id` (parcial, ignorando `NULL`/vazio) e `(LOWER(titulo), LOWER(artista))`, além de `UNIQUE (provedor, provedor_id)`.
- **Camada de Serviço (implementado):** `MusicIngestionService` para validação de tipos, normalização, deduplicação (`deezer_id` e `titulo + artista`), marcação `vetor_calibrado` e transações seguras (PDO `beginTransaction`/`commit`/`rollBack`). Reutilizado por `database/seed.php`.
- **Playlist Composta & Filtro de Calibração (implementado):** `MusicMatcherService` considera apenas músicas com `vetor_calibrado = 1`. O endpoint `public/musica.php` suporta `playlist=1` (combinando trilha oficial licenciada com badge **`Na trilha oficial`** e faixas vetoriais com badge **`Mesma vibe`**), priorizando `titulo_original` do TMDB na busca da Deezer e oferecendo ingestão opt-in (`ingerir=1`, acionável via checkbox exclusivo de ambiente de desenvolvimento local).
- **Interface:** Suporte a carga via JSON (CLI ou Endpoint protegido) para garantir integridade e qualidade dos dados.

---

## 📄 Licença

Este projeto foi desenvolvido para fins de estudo e portfólio. Os dados e imagens dos filmes são fornecidos pela API do [TMDB](https://themoviedb.org), e os metadados musicais são fornecidos pela API pública da [Deezer](https://developers.deezer.com).
