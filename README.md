# Tichama

Sistema Laravel com autenticação por **nome de usuário e senha**, painel administrativo, controle de acesso baseado em papéis e permissões e registro de **chamados** de TI, Ar Condicionado e Manutenção, com cadastro de ativos, materiais e atendimento por técnicos vinculados à área do chamado.

## Stack

- Laravel 13 (PHP 8.5+)
- Laravel Sail (Docker) + MySQL 8.4
- Tailwind CSS 4 + Vite
- [Filament 5](https://filamentphp.com) — painel administrativo
- [Filament Shield 4](https://github.com/bezhanSalleh/filament-shield) + [spatie/laravel-permission](https://spatie.be/docs/laravel-permission) — ACL (papéis e permissões)

## Identidade visual

- Azul principal: **#073BAB** (extraído da marca HFM)
- Logo do projeto: `public/images/tichama-logo.svg`
- Logo HFM: `public/images/hfm-logo.jpg`

## Como recriar em um novo ambiente Docker (do zero)

Pré-requisitos no novo ambiente: **Git** e **Docker** (com Docker Compose v2). Não é necessário ter PHP, Composer ou Node instalados na máquina host.

```bash
# 1. Clonar o repositório
git clone https://github.com/brunosbarroso/tichama.git
cd tichama

# 2. Criar o arquivo de ambiente
cp .env.example .env

# 3. Instalar dependências PHP (inclui o Laravel Sail) via container temporário do Composer
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/app" \
    -w /app \
    composer:2 \
    composer install --ignore-platform-reqs --no-scripts

# 4. Construir e subir os containers (PHP 8.6 + MySQL 8.4)
./vendor/bin/sail up -d --build

# 5. Finalizar scripts do Composer/Filament, gerar APP_KEY e criar link de storage
./vendor/bin/sail composer dump-autoload
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan storage:link

# 6. Executar migrations e seeders (aguarde o MySQL ficar healthy)
./vendor/bin/sail artisan migrate --seed

# 7. Instalar dependências front-end e compilar assets
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

Acesse: <http://localhost>

> Se as portas `80`, `3306` ou `5173` já estiverem em uso no novo ambiente, ajuste `APP_PORT`, `FORWARD_DB_PORT` e `VITE_PORT` no `.env` antes do passo 4.

## Como subir o ambiente (já instalado)

```bash
./vendor/bin/sail up -d
```

## Acesso inicial

| Usuário   | Senha      | Papel         | Área | Acesso ao painel |
|-----------|------------|---------------|------|------------------|
| `admin`   | `password` | `super_admin` | —    | Sim              |
| `usuario` | `password` | `usuario`     | —    | Não              |
| `tecnico` | `password` | `tecnico`     | TI   | Não              |

> Troque a senha do `admin` no primeiro acesso real.

## Rotas

- `GET /` — página de login (redireciona para o painel se já autenticado)
- `POST /login` — autentica por usuário e senha
- `GET /dashboard` — painel do usuário autenticado
- `POST /logout` — encerra a sessão
- `GET /admin` — painel Filament (somente papéis autorizados)

### Chamados e estrutura

- `GET /chamados` — lista os chamados
- `GET /chamados/novo` — formulário de abertura
- `POST /chamados` — registra o chamado
- `GET /chamados/{chamado}` — detalhes do chamado
- `GET /chamados/{chamado}/atender` — tela do técnico para registrar o atendimento
- `POST /chamados/{chamado}/atendimento` — registra o atendimento e conclui o chamado
- `GET /unidades/{unidade}/setores` — JSON com os setores da unidade (select dependente)
- `GET /areas/{area}/ativos` — JSON com os ativos da área (select dependente no chamado)
- `GET /areas/{area}/tipos-ativos` — JSON com os tipos de ativo da área (select dependente no cadastro de ativo)
- `GET /areas/{area}/definicoes` — JSON com as definições de problema da área (select de tipo no chamado)
- `unidades`, `setores`, `ativos`, `tipos-ativos`, `materiais` e `definicoes` — CRUD completo (sem a rota `show`)

Os setores são filhos da unidade e o nome é único dentro de cada unidade. A exclusão de unidades/setores é bloqueada quando existem chamados, ativos ou setores vinculados.

### Abertura de chamados e histórico

Na abertura do chamado o solicitante escolhe a **área**, a **unidade/setor**, o **tipo do problema** e, opcionalmente, o **ativo**. O campo **Tipo do problema** é um select carregado a partir das **definições de problema** cadastradas para a área escolhida; a validação recusa definições de outra área.

Cada chamado mantém um **histórico** (`chamado_historicos`) com registros vinculados ao chamado:

- **Abertura**: criado automaticamente quando o chamado é aberto, identificando o solicitante.
- **Técnico**: criado quando o técnico registra o atendimento, identificando o responsável.

O histórico é exibido em linha do tempo na tela de detalhes do chamado.

### Ativos e locais

Cada ativo pertence a uma **área**, possui um **tipo de ativo** e está instalado em uma **unidade/setor**. Os tipos de ativo também são vinculados a uma área e o nome é único dentro dela. No cadastro de ativo, a lista de tipos é carregada conforme a área selecionada; no formulário de chamado, a lista de ativos também é carregada conforme a área. As validações recusam tipos e ativos de outra área. O vínculo do chamado com o ativo é opcional.

### Materiais

Os materiais podem ser vinculados a um ou mais **tipos de ativo**. No cadastro de material é possível marcar os tipos atendidos (agrupados por área). No atendimento, quando o chamado possui um ativo, os materiais vinculados ao tipo desse ativo aparecem primeiro e recebem o selo **Recomendado**. O vínculo é opcional e não impede o uso de outros materiais.

### Atendimento do técnico

O perfil `tecnico` é vinculado a uma área pelo campo **Área do técnico** no cadastro de usuários (painel Filament). Somente um usuário com papel `tecnico` e a mesma área do chamado pode registrar o atendimento. A tela do técnico captura:

- definição do problema (somente definições cadastradas para a área do chamado);
- descrição da situação;
- descrição do problema;
- materiais utilizados e respectivas quantidades.

Ao salvar, o chamado passa para o status **Concluído**, o atendimento fica registrado no chamado e os materiais são gravados em `atendimento_material`. Cada chamado aceita apenas um atendimento.

## Dados iniciais

O `DatabaseSeeder` cadastra as áreas **TI**, **Ar Condicionado** e **Manutenção**, a unidade **HFM** e os setores **Pronto Socorro**, **Pediatria** e **UTI**. O `CadastrosSeeder` complementa com:

- tipos de ativo específicos por área (computador, impressora, ar-condicionado, mobiliário etc.);
- ativos de demonstração vinculados às áreas e setores da HFM, incluindo a **Impressora Brother L3440** no setor **Pediatria** (área TI);
- materiais de manutenção (cabo de rede, toner, filtro, gás refrigerante etc.), com o **Toner** vinculado ao tipo de ativo **Impressora** da área **TI**;
- definições de problema específicas por área;
- usuário `tecnico`, papel `tecnico` e vínculo com a área **TI**.

Os seeders usam `firstOrCreate`/`updateOrCreate`, então podem ser executados novamente sem duplicar dados.

## Gerenciamento de usuários e permissões

No painel ` /admin `:

- **Administração → Usuários**: cadastro, edição, senha, papéis, **Área do técnico**, **Unidade**, **Setor** e **Celular** (10 ou 11 dígitos, somente números). O **e-mail é opcional**.
- **Filament Shield → Roles**: criação de papéis e marcação das permissões (24 permissões geradas para os recursos/páginas).

O papel `super_admin` tem acesso total via `Gate::before`. Os demais papéis usam as permissões atribuídas. O papel `tecnico` não acessa o painel Filament; ele usa a interface de chamados e a tela de atendimento.

Para regenerar permissões e políticas após criar novos recursos no Filament:

```bash
./vendor/bin/sail artisan shield:generate --all --panel=admin --option=policies_and_permissions --no-interaction
```

## Testes

Os testes de feature usam SQLite em memória (configurado no `phpunit.xml`), sem afetar o banco MySQL de desenvolvimento:

```bash
./vendor/bin/sail artisan test
```
