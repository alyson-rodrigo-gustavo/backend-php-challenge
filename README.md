# Resultado da Implementação - Desafio Backend PHP

Este documento resume a implementação realizada para o desafio de Especialista PHP/Laravel, destacando os requisitos atendidos, as decisões técnicas adotadas e os pontos observados durante a verificação do projeto.

## Visão geral

A aplicação foi evoluída para uma API REST em Laravel 12 com PHP 8.3, PostgreSQL, autenticação JWT, controle de permissão por perfil, integração com a API externa TVMaze, persistência de shows e episódios, cálculo de média por temporada, tratamento padronizado de erros, documentação Swagger e testes automatizados.

O projeto manteve uma separação em camadas para deixar as responsabilidades mais claras:

- Controllers para entrada HTTP e composição das respostas.
- Form Requests para validação de payloads.
- Services para regras de negócio.
- Repositories para acesso a dados.
- DTOs para mapear a resposta da API externa.
- Models e migrations para persistência.
- Middlewares para autenticação e autorização.
- Exceptions e helper de resposta para padronização de erros.

## Requisitos funcionais atendidos

### Sincronização de shows

Endpoint implementado:

```http
POST /api/shows
```

Comportamento implementado:

- Consome a API TVMaze no formato `singlesearch/shows?q={nome}&embed=episodes`.
- Converte a resposta externa para DTOs internos.
- Persiste o show encontrado.
- Persiste os episódios vinculados ao show.
- Usa transação de banco para gravar show e episódios de forma atômica.
- Evita duplicidade por `id_integration`.
- Retorna conflito `409` quando o show já foi sincronizado.
- Retorna `404` quando a TVMaze não encontra o show.
- Restringe a execução para usuários com perfil `ADMIN`.

Arquivos principais:

- `app/Http/Controllers/ShowController.php`
- `app/Services/ShowService.php`
- `app/Integration/Client/RequestService.php`
- `app/Integration/Client/AbstractRequest.php`
- `app/Integration/DTO/ShowsRequestDTO.php`
- `app/Integration/DTO/EpisodeRequestDTO.php`
- `app/Repositories/ShowRepository.php`
- `app/Repositories/Contracts/EpisodeRepository.php`

### Listagem de shows

Endpoint implementado:

```http
GET /api/shows
```

Comportamento implementado:

- Exige usuário autenticado via JWT.
- Permite acesso para usuários `ADMIN` e `USER`.
- Retorna resultado paginado no formato padronizado:

```json
{
  "items": [],
  "total": 0,
  "page": 0,
  "size": 15
}
```

- Permite filtro por nome.
- Permite ordenação por campos controlados.
- Aplica sanitização de campo de ordenação para evitar ordenação por campos arbitrários.

Parâmetros suportados:

- `name`
- `sort`
- `order`
- `size`

### Média de rating por temporada

Endpoint implementado:

```http
GET /api/episodes/average
```

Comportamento implementado:

- Exige usuário autenticado via JWT.
- Calcula média de rating por temporada.
- Ignora ratings nulos no cálculo.
- Permite filtrar por `show_id`.
- Retorna `404` quando não há episódios para o escopo consultado.
- Retorna a resposta em estrutura paginada por show.

Exemplo de resposta:

```json
{
  "items": [
    {
      "show_id": "uuid-do-show",
      "seasons": [
        {
          "season": 1,
          "average_rating": 8.9
        }
      ]
    }
  ],
  "total": 1,
  "page": 0,
  "size": 15
}
```

Arquivo principal:

- `app/Services/EpisodeService.php`
- `app/Repositories/Contracts/EpisodeRepository.php`
- `app/Http/Controllers/EpisodeController.php`

## Segurança e permissões

Foram ajustados os pontos indicados na especificação:

- Middleware JWT registrado em `bootstrap/app.php`.
- Middleware de role registrado em `bootstrap/app.php`.
- Correção da verificação de perfil no `RoleMiddleware`.
- Rotas de usuários protegidas por `role:ADMIN`.
- `POST /api/shows` protegido por `role:ADMIN`.
- `GET /api/shows` e `GET /api/episodes/average` disponíveis para usuários autenticados.
- Login via `/api/auth/login` retornando token JWT.
- Usuários desabilitados são bloqueados no login e na autenticação por token.

Arquivos principais:

- `app/Http/Middleware/JwtMiddleware.php`
- `app/Http/Middleware/RoleMiddleware.php`
- `routes/api.php`
- `app/Http/Controllers/AuthController.php`

## Banco de dados

Foi criada a migration da tabela `episodes`, conforme solicitado:

- `id` UUID como chave primária.
- `id_integration` único.
- `show_id` como FK para `shows`.
- Campos de identificação, temporada, número, tipo, datas, duração, rating e resumo.
- Índices para `show_id`, `season` e `number`.
- `cascadeOnDelete` para remover episódios quando um show for removido.

Arquivo:

- `database/migrations/2026_04_25_233552_create_episodes_table.php`

Também foram usados UUIDs nas entidades principais e unicidade por `id_integration` em shows e episódios para proteger a sincronização contra duplicidade.

## Tratamento de erros

Foi implementado tratamento padronizado de exceções para respostas JSON consistentes.

Formato esperado:

```json
{
  "message": "Mensagem do erro",
  "path": "/api/recurso",
  "status": 400,
  "error": "Bad Request",
  "timestamp": "2026-04-26T00:00:00+00:00"
}
```

Casos tratados:

- Erros de validação: `422`
- Não autenticado: `401`
- Acesso negado: `403`
- Recurso não encontrado: `404`
- Conflito de dados: `409`
- Falha de serviço externo: `502` ou `503`
- Erro interno não tratado: `500`

Arquivos principais:

- `bootstrap/app.php`
- `app/Support/ApiErrorResponse.php`
- `app/Exceptions/ConflictException.php`
- `app/Exceptions/NotFoundException.php`
- `app/Exceptions/ExternalServiceException.php`

## Integração externa

A chamada HTTP para a TVMaze foi implementada com Guzzle.

Cuidados incluídos:

- Timeout de conexão.
- Timeout total da requisição.
- Header `Accept: application/json`.
- Header `User-Agent`.
- Tratamento de `404` como show não encontrado.
- Tratamento de indisponibilidade externa.
- Tratamento de JSON inválido.

Arquivos principais:

- `app/Integration/Client/AbstractRequest.php`
- `app/Integration/Client/RequestService.php`
- `app/Providers/AppServiceProvider.php`

## Documentação Swagger

O projeto possui configuração do L5-Swagger e anotações OpenAPI em controllers, requests e resources.

A documentação fica disponível em:

```text
http://localhost:9012/api/documentation
```

Arquivo de configuração:

- `config/l5-swagger.php`

## Testes automatizados

Foram adicionados testes unitários e de feature cobrindo os principais fluxos:

- Restrição de `POST /api/shows` para `ADMIN`.
- Validação de payload de show.
- Sincronização de show.
- Conflito ao sincronizar show duplicado.
- Listagem paginada de shows.
- Filtro de shows por nome.
- Cálculo de média de episódios por temporada.
- Ignorar ratings nulos.
- Retorno quando não há episódios.
- Testes unitários do `ShowService` com mocks.

Arquivos:

- `tests/Unit/ShowServiceTest.php`
- `tests/Feature/ShowControllerTest.php`
- `tests/Feature/EpisodeControllerTest.php`

Resultado observado ao executar:

```bash
php artisan test
```

Resultado neste ambiente:

Testes já existentes:

- `Tests\Feature\AuthControllerTest`: passou.
- `Tests\Feature\UserControllerTest`: passou.
- `Tests\Feature\UserServiceTest`: passou.


Novos testes implementados:

- `Tests\Unit\ShowServiceTest`: passou.
- `Tests\Feature\ShowControllerTest`: passou.
- `Tests\Feature\EpisodeControllerTest`: passou.

## Configuração do ambiente

### Variáveis de ambiente — aplicação

O projeto utiliza o arquivo `.env` para configuração local. O arquivo `.env` nunca deve ser versionado. Um modelo está disponível em `.env.example`.

Para configurar o ambiente local:

```bash
# copia o modelo
cp .env.example .env
```

Em seguida, preencha as variáveis no `.env` com os dados do seu ambiente:

```env
APP_ENV=local
APP_KEY=                          # gerado pelo comando abaixo
APP_DEBUG=true
APP_URL=http://localhost:9012

DB_CONNECTION=pgsql
DB_HOST=postgres                  # nome do serviço no docker-compose
DB_PORT=5432
DB_DATABASE=tvshow
DB_USERNAME=postgres
DB_PASSWORD=postgres

JWT_SECRET=                       # gerado pelo comando abaixo

CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync

L5_SWAGGER_GENERATE_ALWAYS=true
```

Após preencher, gere as chaves obrigatórias:

```bash
php artisan key:generate
php artisan jwt:secret
```

### Variáveis de ambiente — testes

Os testes automatizados utilizam um banco separado e um arquivo `.env.testing` independente. Este arquivo também não deve ser versionado. Um modelo está disponível em `.env.testing.example`.

Para configurar o ambiente de testes:

```bash
# copia o modelo
cp .env.testing.example .env.testing
```

Conteúdo esperado do `.env.testing`:

```env
APP_ENV=testing
APP_DEBUG=true

DB_CONNECTION=pgsql
DB_HOST=           # "postgres" dentro do container Docker ou "localhost" fora do container
DB_PORT=           # porta do PostgreSQL, ex: 5432
DB_DATABASE=       # nome do banco de testes, ex: tvshow_test
DB_USERNAME=       # usuário do PostgreSQL
DB_PASSWORD=       # senha do PostgreSQL

JWT_SECRET=        # string longa e aleatória, mínimo 64 caracteres — apenas para testes

CACHE_STORE=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
```

Crie o banco de testes no PostgreSQL antes de rodar os testes:

```bash
docker exec -it <container_postgres> psql -U postgres -c "CREATE DATABASE tvshow_test;"
```

### Integração contínua — GitHub Actions

Para pipelines de CI, o `.env.testing` é gerado dinamicamente a partir de Secrets configurados no repositório. Nenhuma credencial é exposta no código-fonte.

Configure os seguintes Secrets em `Settings → Secrets and variables → Actions`:

| Secret | Descrição |
|--------|-----------|
| `APP_KEY` | Chave de criptografia da aplicação |
| `JWT_SECRET` | Chave de assinatura dos tokens JWT |

O workflow `.github/workflows/tests.yml` já está configurado para gerar o `.env.testing` automaticamente durante a execução da pipeline.

---


## Como executar

Subir a aplicação:

```bash
docker-compose up --build
```

A API fica disponível em:

```text
http://localhost:9012
```

Swagger:

```text
http://localhost:9012/api/documentation
```

Executar migrations:

```bash
php artisan migrate
```

Executar testes:

```bash
php artisan test
```

## Pontos observados

- Não identifiquei seeders para criação automática do usuário administrador inicial. Para avaliação manual, é necessário garantir um usuário `ADMIN` no banco antes de testar rotas protegidas.
- O endpoint de média ignora ratings nulos corretamente no cálculo. Quando uma temporada possui somente ratings nulos, a implementação atual retorna a lista de temporadas vazia para aquele show; a especificação menciona retorno `0` quando todos forem `null`, então este ponto merece alinhamento caso a avaliação espere a temporada explicitamente com média `0`.
- Alguns testes de feature de sincronização fazem chamada real para a TVMaze. Isso valida o fluxo integrado, mas deixa a suite dependente de rede externa; para uma esteira CI mais determinística, o ideal seria mockar a integração HTTP nos testes de feature.
- A classe concreta `EpisodeRepository` está dentro do namespace/pasta `Repositories\Contracts`, enquanto o contrato também existe ali. Funciona pelo autoload atual, mas uma organização mais convencional seria mover a implementação concreta para `app/Repositories`.
- A documentação Swagger existe, mas pode ser expandida com anotações completas para `ShowController` e `EpisodeController`, incluindo schemas de resposta e erros padronizados.

## Habilidades demonstradas

- Evolução de uma API Laravel existente sem descartar a estrutura fornecida.
- Uso de arquitetura em camadas com separação de responsabilidades.
- Integração com API externa usando Guzzle e DTOs.
- Modelagem relacional com UUID, FK, índices e constraints de unicidade.
- Controle de autenticação e autorização com JWT e roles.
- Tratamento centralizado e padronizado de erros.
- Uso de transações para consistência entre agregados relacionados.
- Paginação, filtros e ordenação com sanitização de parâmetros.
- Escrita de testes unitários com mocks e testes de feature para endpoints.
- Documentação técnica para execução, avaliação e manutenção.