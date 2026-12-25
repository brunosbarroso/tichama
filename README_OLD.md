# Tichama

Sistema Laravel em **monólito modular** com autenticação por **nome de usuário e senha**, painel administrativo, controle de acesso por papéis e por item (com ajustes individuais por usuário), registro de **chamados** de TI, Ar Condicionado e Manutenção (com ativos, materiais e atendimento por técnicos) e **checklists** de inspeção e acompanhamento.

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

## Arquitetura modular

O sistema é um monólito modular nativo, sem pacote externo de módulos. Cada domínio fica em `app/Modules` e usa o autoload PSR-4 `App\` já existente:

- `app/Modules/Chamados` — chamados, históricos, atendimentos, ativos, tipos de ativo, materiais e definições de problema;
- `app/Modules/Checklist` — checklists, itens de verificação e vínculo com chamados.

Cada módulo possui seu próprio `ServiceProvider`, que registra as rotas (`routes.php`) e o namespace das views (`chamados::...` e `checklist::...`). As rotas são carregadas com os middlewares `web`, `auth`, `modulo:<chave>` e `acesso:<item>`.

Permanecem **centralizados** em `app/`, `resources/views/` e `database/migrations/`:

- autenticação, usuários, papéis e permissões;
- estrutura organizacional (`Area`, `Unidade`, `Setor`) e seus CRUDs;
- layout, login, dashboard e seletor de módulos;
- painel Filament;
- migrations e seeders.

### Acesso por item e troca de módulo

Os itens de acesso ficam em `config/acessos.php`, agrupados pelo módulo a que pertencem:

| Item | Rota inicial | Papéis que recebem por padrão |
|------|--------------|-------------------------------|
| `chamados` | `/chamados` | `super_admin`, `admin`, `panel_user`, `tecnico`, `usuario` |
| `supervisao` | `/chamados` | `supervisor` |
| `atendimentos` | `/chamados` | `super_admin`, `admin`, `panel_user`, `tecnico` |
| `ativos` | `/ativos` | `super_admin`, `admin` |
| `materiais` | `/materiais` | `super_admin`, `admin` |
| `definicoes` | `/definicoes` | `super_admin`, `admin` |
| `unidades` | `/unidades` | `super_admin`, `admin` |
| `setores` | `/setores` | `super_admin`, `admin` |
| `checklists` | `/checklists` | `super_admin`, `admin`, `panel_user`, `tecnico` |

`Definições`, `Unidades` e `Setores` aparecem no menu **Cadastros** apenas para quem possui o respectivo item. Um módulo fica disponível quando o usuário possui pelo menos um item ligado a ele. O middleware `DefinirModuloAtivo` compartilha os módulos permitidos com as views e mantém o módulo ativo na sessão; `EnsureModuloAccess` bloqueia rotas de módulos não permitidos e `EnsureAcessoItem` (`acesso:<item>` ou `acesso:item1,item2`) bloqueia rotas de itens não permitidos. O menu e o dashboard apenas refletem a mesma checagem feita no servidor.

O cadastro de usuário no painel administrativo possui o campo **Acessos permitidos**, pré-preenchido com o padrão vigente dos papéis. Quando o campo é salvo com uma seleção, ela define exatamente os itens que o usuário pode abrir e prevalece sobre os papéis. Quando fica em branco, o acesso volta a ser calculado pelos papéis.

- **Usuários sem nenhum papel e sem acessos explícitos** recebem acesso a todos os itens (comportamento de instalações recém-criadas).
- Uma lista explícita vazia no banco (`[]`) significa **nenhum acesso**.
- Se o usuário tem acesso a **um único módulo**, o login redireciona direto para o primeiro item acessível dele, sem tela de seleção e sem seletor de módulo no topo. Um usuário só com `ativos`, por exemplo, entra direto em `/ativos`.
- Se tem acesso a **mais de um módulo**, o login abre a tela `/modulos` para escolher qual abrir.
- Depois do login, o **seletor no topo das telas** permite trocar de módulo a qualquer momento quando há mais de um módulo disponível.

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

| Usuário   | Senha      | Papel         | Área | Acesso ao painel | Itens de acesso |
|-----------|------------|---------------|------|------------------|-----------------|
| `admin`      | `password` | `super_admin` | —    | Sim              | Todos |
| `usuario`    | `password` | `usuario`     | —    | Não              | Chamados |
| `tecnico`    | `password` | `tecnico`     | TI   | Não              | Chamados, Atendimentos e Checklists |
| `supervisor` | `password` | `supervisor`  | —    | Não              | Supervisão de chamados (áreas TI e Ar Condicionado) |

> Troque a senha do `admin` no primeiro acesso real.

## Rotas

- `GET /` — página de login (redireciona para o módulo/seleção se já autenticado)
- `POST /login` — autentica por usuário e senha
- `GET /dashboard` — painel do usuário autenticado
- `GET /modulos` — tela de escolha de módulo
- `POST /modulos` — ativa o módulo escolhido
- `POST /logout` — encerra a sessão
- `GET /admin` — painel Filament (somente papéis autorizados)

### Chamados e estrutura

- `GET /chamados` — lista os chamados
- `GET /chamados/novo` — formulário de abertura
- `POST /chamados` — registra o chamado
- `GET /chamados/{chamado}` — detalhes do chamado
- `POST /chamados/{chamado}/iniciar-atendimento` — coloca o chamado "em atendimento" e designa o técnico
- `POST /chamados/{chamado}/historicos` — registra uma interação no histórico do chamado em atendimento
- `GET /chamados/{chamado}/atender` — tela do técnico designado para registrar o atendimento final
- `POST /chamados/{chamado}/atendimento` — registra o atendimento e conclui o chamado
- `GET /unidades/{unidade}/setores` — JSON com os setores da unidade (select dependente)
- `GET /areas/{area}/ativos` — JSON com os ativos da área (select dependente no chamado)
- `GET /areas/{area}/tipos-ativos` — JSON com os tipos de ativo da área (select dependente no cadastro de ativo)
- `GET /areas/{area}/definicoes` — JSON com as definições de problema da área (select de tipo no chamado)
- `unidades`, `setores`, `ativos`, `tipos-ativos`, `materiais` e `definicoes` — CRUD completo (sem a rota `show`)

### Rotas de checklists

- `GET /checklists` — lista os checklists com filtros de busca, unidade e status
- `GET /checklists/novo` — formulário de criação com itens de verificação
- `POST /checklists` — registra o checklist e seus itens
- `GET /checklists/{checklist}` — detalhes, progresso, itens e chamados vinculados
- `GET /checklists/{checklist}/editar` — edição dos dados gerais e do status
- `PUT /checklists/{checklist}` — atualiza os dados gerais
- `DELETE /checklists/{checklist}` — remove o checklist e seus itens
- `POST /checklists/{checklist}/itens` — adiciona um item
- `PATCH /checklists/{checklist}/itens/{item}` — conclui/reabre ou edita um item
- `DELETE /checklists/{checklist}/itens/{item}` — remove um item
- `POST /checklists/{checklist}/chamados` — vincula um chamado existente
- `DELETE /checklists/{checklist}/chamados/{chamado}` — desvincula um chamado
- `POST /checklists/{checklist}/gerar-chamado` — gera um chamado a partir do checklist
- `POST /chamados/{chamado}/checklist` — gera um checklist a partir do chamado

Os setores são filhos da unidade e o nome é único dentro de cada unidade. A exclusão de unidades/setores é bloqueada quando existem chamados, ativos, checklists ou setores vinculados.

### Abertura de chamados e histórico

Na abertura do chamado o solicitante escolhe a **área**, a **unidade/setor**, o **tipo do problema** e, opcionalmente, o **ativo**. O campo **Tipo do problema** é um select carregado a partir das **definições de problema** cadastradas para a área escolhida; a validação recusa definições de outra área.

**Permissões por perfil na abertura:**

- **usuário**: só pode abrir chamados para a **unidade** e o **setor** vinculados ao seu cadastro. Esses campos aparecem pré-selecionados e bloqueados.
- **técnico**, **admin** e **super_admin**: podem abrir chamados para **qualquer unidade e setor**; os campos vêm pré-selecionados com os dados do cadastro do usuário, mas podem ser alterados.

As validações do servidor recusam unidade/setor diferentes dos permitidos, mesmo que o formulário seja manipulado.

### Visibilidade de chamados por unidade

No cadastro de usuário é possível marcar, em **Unidades que pode visualizar**, quais unidades o usuário enxerga na lista e no detalhe dos chamados.

- A regra vale para o papel **usuário**. **Técnico**, **admin** e **super_admin** continuam visualizando chamados de todas as unidades.
- Sem nenhuma unidade marcada, o usuário vê apenas os chamados da **própria unidade** (a do campo **Unidade** do cadastro).
- O usuário sempre consegue visualizar os **chamados que ele mesmo abriu**, mesmo que a unidade não esteja marcada.
- Chamados de unidades não permitidas retornam **403** ao tentar abrir o detalhe diretamente pela URL.

O vínculo é armazenado na tabela `unidade_user`.

Cada chamado mantém um **histórico** (`chamado_historicos`) com registros vinculados ao chamado:

- **Abertura**: criado automaticamente quando o chamado é aberto, identificando o solicitante.
- **Em atendimento**: criado quando o chamado sai do status **Aberto**, identificando o técnico que assumiu ou foi designado.
- **Técnico**: criado quando o técnico registra o atendimento final, identificando o responsável.
- **Supervisor / Interação**: criado quando um supervisor, técnico, admin ou super_admin registra uma interação em um chamado **em atendimento**.

O histórico é exibido em linha do tempo na tela de detalhes do chamado.

### Fluxo de atendimento

1. **Aberto → Em atendimento**: o técnico da área do chamado clica em **Atender chamado** e assume o chamado sem preencher nenhum formulário (o técnico designado é ele mesmo). Um **supervisor**, **admin** ou **super_admin** também pode colocar o chamado em atendimento, selecionando qual técnico da área será **designado** (campo `chamados.tecnico_id`). A designação e a mudança de status são sempre validadas no servidor.
2. **Em atendimento**: um técnico da área do chamado, o supervisor, o admin e o super_admin podem registrar **interações** (`POST /chamados/{chamado}/historicos`, descrição obrigatória de até 255 caracteres) na tela de detalhes. O técnico designado também pode abrir a tela de atendimento para preencher definição do problema, situação, solução e materiais.
3. **Em atendimento → Concluído**: ao salvar o atendimento final, o chamado é concluído, deixando de aceitar novas interações.

### Supervisor

O papel `supervisor` visualiza chamados, coloca chamados em atendimento (designando técnico) e registra **interações/históricos** somente das **áreas atribuídas** ao usuário no campo **Áreas supervisionadas** do cadastro (painel `/admin`). O vínculo é armazenado na tabela `area_user`.

- Um supervisor pode ter uma ou mais áreas; sem nenhuma área atribuída, ele não visualiza nem interage com chamados.
- A listagem (`/chamados`) e o detalhe (`/chamados/{chamado}`) são filtrados no servidor; acesso direto a chamado de outra área retorna **403**.
- O supervisor não assume chamados diretamente: ao colocá-los em atendimento, deve escolher um técnico vinculado à área do chamado.
- Interações são permitidas apenas com o chamado **em atendimento** e nas áreas atribuídas; a descrição é obrigatória (até 255 caracteres).
- A tela de detalhes exibe o seletor de técnico e o campo **Registrar interação** apenas quando o usuário tem permissão para aquele chamado.
- Um supervisor não abre chamados nem registra o atendimento final por padrão; o item de acesso `supervisao` pode ser combinado com outros itens no campo **Acessos permitidos**, mantendo a restrição por área sempre que o papel `supervisor` estiver atribuído.

### Ativos e locais

Cada ativo pertence a uma **área**, possui um **tipo de ativo** e está instalado em uma **unidade/setor**. Os tipos de ativo também são vinculados a uma área e o nome é único dentro dela. No cadastro de ativo, a lista de tipos é carregada conforme a área selecionada; no formulário de chamado, a lista de ativos também é carregada conforme a área. As validações recusam tipos e ativos de outra área. O vínculo do chamado com o ativo é opcional.

O cadastro de ativo também registra a **propriedade** (obrigatória, em rádio: **Próprio** ou **Alugado**) e a **data da garantia** (opcional). A listagem mostra a propriedade em destaque e a data da garantia no formato `dd/mm/aaaa`.

### Materiais

Os materiais podem ser vinculados a um ou mais **tipos de ativo**. No cadastro de material é possível marcar os tipos atendidos (agrupados por área). No atendimento, quando o chamado possui um ativo, os materiais vinculados ao tipo desse ativo aparecem primeiro e recebem o selo **Recomendado**. O vínculo é opcional e não impede o uso de outros materiais.

### Atendimento do técnico

O perfil `tecnico` é vinculado a uma área pelo campo **Área do técnico** no cadastro de usuários (painel Filament). Somente o técnico da área do chamado pode assumi-lo, e somente o técnico designado (`chamados.tecnico_id`) pode registrar o atendimento final. A tela do técnico captura:

- definição do problema (somente definições cadastradas para a área do chamado);
- descrição da situação;
- descrição do problema;
- materiais utilizados e respectivas quantidades.

Ao salvar, o chamado passa para o status **Concluído**, o atendimento fica registrado no chamado e os materiais são gravados em `atendimento_material`. Cada chamado aceita apenas um atendimento.

## Checklists

Checklists são listas de verificação vinculadas a uma **área**, **unidade** e **setor**. Cada checklist possui:

- título e descrição opcional;
- status: **Aberto**, **Em atendimento**, **Concluído** ou **Cancelado**;
- um ou mais itens de verificação, com ordem e estado de conclusão.

A tela de detalhes exibe o percentual de conclusão e permite concluir/reabrir, adicionar e remover itens. A listagem pode ser filtrada por texto, unidade e status.

### Vínculo com chamados

Chamados e checklists se relacionam muitos-para-muitos pela tabela `chamado_checklist`:

- o detalhe de um chamado permite **gerar um checklist** com os dados do chamado e um item inicial;
- o detalhe de um checklist permite **gerar um chamado** contendo os itens do checklist na descrição e registrando o histórico de abertura;
- um checklist pode ser vinculado/desvinculado de chamados existentes da **mesma unidade**;
- o detalhe do chamado lista todos os checklists vinculados.

## Dados iniciais

O `DatabaseSeeder` cadastra as áreas **TI**, **Ar Condicionado** e **Manutenção**, a unidade **HFM** e os setores **Pronto Socorro**, **Pediatria** e **UTI**. O `CadastrosSeeder` complementa com:

- tipos de ativo específicos por área (computador, impressora, ar-condicionado, mobiliário etc.);
- ativos de demonstração vinculados às áreas e setores da HFM, incluindo a **Impressora Brother L3440** no setor **Pediatria** (área TI), com propriedade e data de garantia preenchidas;
- materiais de manutenção (cabo de rede, toner, filtro, gás refrigerante etc.), com o **Toner** vinculado ao tipo de ativo **Impressora** da área **TI**;
- definições de problema específicas por área;
- usuário `usuario`, papel `usuario`, vinculado à unidade **HFM** e ao setor **Pediatria**, com a unidade **HFM** marcada para visualização;
- usuário `tecnico`, papel `tecnico` e vínculo com a área **TI**;
- usuário `supervisor`, papel `supervisor`, item `supervisao` e vínculo com as áreas **TI** e **Ar Condicionado**.

Os seeders usam `firstOrCreate`/`updateOrCreate`, então podem ser executados novamente sem duplicar dados.

## Gerenciamento de usuários e permissões

No painel ` /admin `:

- **Administração → Usuários**: cadastro, edição, senha, papéis, **Acessos permitidos**, **Área do técnico**, **Áreas supervisionadas**, **Unidade**, **Setor**, **Celular** (10 ou 11 dígitos, somente números) e **Unidades que pode visualizar**. O **e-mail é opcional**.
- **Filament Shield → Roles**: criação de papéis e marcação das permissões (24 permissões geradas para os recursos/páginas).

### Acesso aos itens

Os padrões por papel ficam em `config/acessos.php` e servem de base quando o campo **Acessos permitidos** do usuário está vazio. O campo, quando preenchido, substitui integralmente esses padrões.

| Papel | Chamados | Supervisão | Atendimentos | Ativos | Materiais | Definições | Unidades | Setores | Checklists |
|-------|----------|------------|--------------|--------|-----------|------------|----------|---------|------------|
| `super_admin` | Sim | Não | Sim | Sim | Sim | Sim | Sim | Sim | Sim |
| `admin` | Sim | Não | Sim | Sim | Sim | Sim | Sim | Sim | Sim |
| `panel_user` | Sim | Não | Sim | Não | Não | Não | Não | Não | Sim |
| `tecnico` | Sim | Não | Sim | Não | Não | Não | Não | Não | Sim |
| `usuario` | Sim | Não | Não | Não | Não | Não | Não | Não | Não |
| `supervisor` | Não | Sim | Não | Não | Não | Não | Não | Não | Não |
| sem papel | Sim | Sim | Sim | Sim | Sim | Sim | Sim | Sim | Sim |

O papel `super_admin` tem acesso total via `Gate::before`. Os demais papéis usam as permissões atribuídas. Os papéis `tecnico` e `supervisor` não acessam o painel Filament: o técnico usa a interface de chamados, a tela de atendimento e os checklists; o supervisor usa a listagem/detalhe de chamados e o registro de interações nas áreas atribuídas.

Para regenerar permissões e políticas após criar novos recursos no Filament:

```bash
./vendor/bin/sail artisan shield:generate --all --panel=admin --option=policies_and_permissions --no-interaction
```

## Testes

Os testes de feature usam SQLite em memória (configurado no `phpunit.xml`), sem afetar o banco MySQL de desenvolvimento:

```bash
./vendor/bin/sail artisan test
```
