# Meu Estoque — São Mateus

Sistema web de **controle de estoque** desenvolvido em **Laravel 12** (PHP ^8.2), com interface em Blade + Tailwind CSS 4, voltado para uma instituição de ensino (cursos, laboratórios, setores e administração).

O sistema gerencia produtos com código de barras, movimentações de entrada/saída/inventário, centros de custo, funcionários, etiquetas impressas, relatórios e lista de compra (reposição).

---

## Índice

1. [Stack Tecnológica](#1-stack-tecnológica)
2. [Instalação com Docker](#2-instalação-com-docker)
3. [Acesso Inicial (Seed)](#3-acesso-inicial-seed)
4. [Autenticação e Permissões](#4-autenticação-e-permissões)
5. [Dashboard](#5-dashboard)
6. [Produtos](#6-produtos)
7. [Código de Barras](#7-código-de-barras)
8. [Movimentações — Saída](#8-movimentações--saída)
9. [Movimentações — Entrada](#9-movimentações--entrada)
10. [Inventário (Ajuste de Estoque)](#10-inventário-ajuste-de-estoque)
11. [Status de Estoque](#11-status-de-estoque)
12. [Lista de Compra (Reposição)](#12-lista-de-compra-reposição)
13. [Etiquetas](#13-etiquetas)
14. [Histórico de Movimentações](#14-histórico-de-movimentações)
15. [Relatórios](#15-relatórios)
16. [Cadastros Auxiliares](#16-cadastros-auxiliares)
17. [Usuários e Perfis](#17-usuários-e-perfis)
18. [Configurações](#18-configurações)
19. [Arquitetura — Camadas](#19-arquitetura--camadas)
20. [Modelo de Dados](#20-modelo-de-dados)
21. [Regras Gerais de Negócio](#21-regras-gerais-de-negócio)
22. [Rotas do Sistema](#22-rotas-do-sistema)
23. [Testes Automatizados](#23-testes-automatizados)
24. [Estrutura de Diretórios](#24-estrutura-de-diretórios)
25. [Publicação em Produção (Nginx)](#25-publicação-em-produção-nginx)
26. [Guia Rápido do Projeto (Onboarding)](#26-guia-rápido-do-projeto-onboarding)

---

## 1. Stack Tecnológica

| Camada | Tecnologia |
|---|---|
| Backend | Laravel 12 (PHP ^8.2) |
| Banco de dados | MySQL 8 (SQLite in-memory nos testes) |
| Front-end | Blade, Tailwind CSS 4, Vite 6, JavaScript vanilla |
| Gráficos | Chart.js |
| Códigos de barras | picqer/php-barcode-generator (servidor) e JsBarcode (navegador) |
| Planilhas | Maatwebsite/Excel (exportação de solicitações de compra) |
| Permissões | Spatie Laravel Permission (perfis + permissões granulares) |
| UI extras | Bladewind UI (checkbox e datepicker, com tradução pt_BR) |
| Cache/Sessão/Filas | Redis e/ou database |
| Infra | Docker (app PHP 8.4-FPM, Nginx, MySQL 8, PHPMyAdmin, Redis) |

---

## 2. Instalação com Docker

Pré-requisitos: Docker e Docker Compose.

```bash
docker-compose up -d
cp .env.example .env
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app npm install && docker compose exec app npm run build
```

Serviços expostos:

| Serviço | Porta |
|---|---|
| Aplicação (Nginx) | http://localhost:8000 |
| MySQL | 3300 |
| PHPMyAdmin | 8080 |

Sem Docker: siga o padrão Laravel (`composer install`, `php artisan key:generate`, configure o `.env`, `php artisan migrate --seed`, `php artisan serve`).

### Testes

```bash
php artisan test
```

Roda em SQLite in-memory. O CI (GitHub Actions) executa os testes em PHP 8.2, 8.3 e 8.4.

### Código de estilo

```bash
vendor/bin/pint
```

---

## 3. Acesso Inicial (Seed)

O seeder padrão (`php artisan db:seed`) cria:

- **Usuário administrador:** `admin@example.com` / senha `password` (`is_admin = true`)
- **10 unidades:** un, kg, g, l, ml, m, cx, pct, pc (Peça), fds (Fardo)
- **Permissões e perfis** (`PermissionSeeder`): 43 permissões, perfil **Administrador** (todas) e **Operador** (17)

Dados de demonstração (**opcionais** — comentados no `DatabaseSeeder`):

```bash
php artisan db:seed --class=CostCenterSeeder   # 15 centros de custo
php artisan db:seed --class=EmployeeSeeder     # 8 funcionários
php artisan db:seed --class=ProdutosDemoSeeder # 5 categorias + 20 produtos
```

> Altere a senha do usuário administrador após o primeiro acesso.

---

## 4. Autenticação e Permissões

- Login por **e-mail + senha** (`App\Http\Requests\LoginRequest`).
- Ao autenticar, a sessão é regenerada e o usuário é redirecionado ao dashboard.
- Logout invalida sessão e token.
- `/` redireciona para o dashboard (`/admin`), que exige a permissão `dashboard.view`.

### Modelo de acesso

| Nível | Como funciona |
|---|---|
| **Administrador** | `is_admin = true` — `Gate::before` no `AppServiceProvider` concede acesso total a todas as rotas |
| **Operador / demais perfis** | `is_admin = false` — acesso controlado por **perfis (roles)** do Spatie Permission, com permissões granulares por módulo e ação (`produtos.view`, `saida.create`, etc.) |

- O middleware **`CheckPermission`** (alias `permission`) é aplicado a **todas** as rotas `/admin/*`.
- As permissões exigidas por rota ficam centralizadas em **`App\Support\PermissionMap::ROUTE_PERMISSIONS`** (nome da rota → permissão).
- Rotas ausentes do mapa não exigem permissão (login, logout). O dashboard (`/admin`) também não está no mapa: `dashboard.view` é checado no `DashboardController`, que redireciona para a primeira rota acessível (`PermissionMap::firstAccessibleRoute`) ou retorna **403** se o usuário não tiver acesso a nenhuma.
- Usuários sem a permissão necessária recebem a página **403 — "Acesso negado"**.
- Os perfis são gerenciados em `/admin/perfis`, onde cada módulo (`PermissionMap::MODULES`) expõe as ações: visualizar, criar, editar, excluir, receber, gerenciar.

### Módulos e permissões (`PermissionMap::MODULES`)

| Módulo | Ações |
|---|---|
| `dashboard` | view |
| `produtos` | view, create, edit, delete |
| `saida` / `entrada` / `inventario` | view, create |
| `movimentacoes` / `relatorios` / `etiquetas` | view |
| `lista-compra` | view, create, delete |
| `solicitacoes` | view, create, receive, delete |
| `centros-custo` / `categorias` / `unidades` / `funcionarios` / `usuarios` | view, create, edit, delete |
| `configuracoes` / `perfis` | manage |

Rotas de ação mapeadas para permissões de outro módulo: `produtos.storeBatch` → **`entrada.create`**, `lista-compra.buscar/adicionar/adicionarManual` → `lista-compra.create`, `lista-compra.destroyItem` → `lista-compra.delete`.

### Perfil Operador (`PermissionMap::OPERATOR_PERMISSIONS`)

17 permissões: `dashboard.view`, `produtos.view`, `saida.view/create`, `entrada.view/create`, `inventario.view`, `movimentacoes.view`, `relatorios.view`, `lista-compra.view/create/delete`, `solicitacoes.view/create/receive/delete`, `etiquetas.view`. O operador cobre o ciclo completo da reposição (montar lista → gerar solicitação → receber). Sem acesso a CRUD de cadastros, ajuste de inventário e Configurações (exceto etiquetas).

### Ocultação na interface (`@can` + sidebar filtrada)

Além do 403 no servidor, a UI **esconde** ações sem permissão para não exibir botões que falhariam:

- **Sidebar** (`layout.blade.php`): itens de navegação e o submenu **Configurações** são filtrados por `$user->can(...)` — o bloco inteiro some se nenhum filho for visível.
- **Botões/formulários guardados com `@can`:** Novo/Editar/Excluir produto (e exclusão em massa), Adicionar lote, Registrar Ajuste (inventário), Registrar Entrada/Saída, Gerar Solicitação, Receber/Excluir solicitação, links "Ver Lista de Compra" e "Adicionar à Lista" no dashboard.

Administradores (`is_admin`) passam em todos os `@can` via `Gate::before`.

---

## 5. Dashboard

Exige a permissão **`dashboard.view`**: usuários sem ela são redirecionados para a primeira página acessível (`PermissionMap::firstAccessibleRoute` — ex.: `/admin/saida`) ou recebem **403** se não tiverem acesso a nenhuma. Exibe:

- **Total de produtos** cadastrados
- **Soma total do estoque**
- **Produtos com estoque baixo/crítico** (`stock <= min_stock`), com botão **"Ver Lista de Compra"** (visível só com `lista-compra.view`)
- **Produtos próximos ao mínimo**: `min_stock > 0` e `stock <= min_stock * (1 + margem/100)` — margem da configuração `alerta_estoque_acima_minimo` (padrão: 30%), com botão **"Adicionar à Lista"** (exige `lista-compra.view` + `lista-compra.create`)
- **Coluna "Pedido"** em ambas as tabelas, via `<x-app.order-badge>`:
  - **Pedido realizado** (âmbar, ✓) — produto com item em solicitação pendente/parcial;
  - **Na lista de compra** (cinza) — produto presente em `purchase_list_items` mas sem solicitação aberta;
  - **Não pedido** (tracejado) — sem lista nem solicitação. Na tabela de estoque baixo, itens ainda não pedidos aparecem como "Na lista de compra" (entram automaticamente na fila).
- **Limite de 10 linhas** em ambas as tabelas de produtos: os primeiros 10 aparecem e, acima disso, um botão **"Exibir todos (N)"** no rodapé da tabela expande o restante (client-side, sem recarregar); contadores dos cards e "Total de Itens" mantêm o valor completo.
- **Saídas do dia**
- **8 últimas movimentações**

---

## 6. Produtos

CRUD completo (`/admin/produtos`), validado pelo FormRequest `ProductRequest` / `ProductBulkDestroyRequest`.

### Listagem

- **Busca** por nome **ou** código de barras
- **Filtro por status:** ativo / inativo
- **Filtro por categoria**
- **Paginação** (10 por página, preservando os filtros na query string)

### Cadastro e Edição

Campos: nome, código de barras, imagem, categoria, estoque atual, estoque mínimo, estoque máximo, unidade, observação e status ativo/inativo.

- O **código de barras** é gerado automaticamente se não informado.
- Ao **editar**, o **estoque atual é somente leitura** — o estoque só muda por Entrada, Saída ou Inventário (rastreabilidade total).
- **Imagem:** JPEG, PNG, JPG, WEBP ou GIF, até **2 MB**; armazenada em `storage/app/public/produtos`; ao trocar/remover, o arquivo antigo é apagado.

### Exclusão

- **Individual:** remove a imagem e aplica **soft delete**.
- **Em massa** (`/admin/produtos/bulk-destroy`): soft delete em todos os itens selecionados.

### Lotes (product_batches)

Produtos de categorias com **`requires_expiration = true`** mantêm **múltiplos lotes com validades diferentes** simultaneamente (tabela `product_batches`):

- **Adicionar lote** no detalhe do produto (`POST /admin/produtos/{id}/lotes` → `produtos.storeBatch`, exige `entrada.create`): informa quantidade + validade; cria o lote, soma ao estoque e grava movimento `in`.
- **Consumo FEFO** (*First-Expired-First-Out*): saídas, recebimentos de solicitação e ajustes negativos consomem primeiro o lote de **menor validade**; cada decremento é feito no `remaining` do lote.
- A tabela **Lotes** mostra nº do lote, validade (badge vermelho se vencida, âmbar se ≤ 30 dias), quantidade recebida, saldo e data de recebimento.
- No detalhe do produto a badge de validade foi movida para esta tabela (não aparece mais na listagem de produtos).

### Validações (`ProductRequest`)

| Campo | Regra |
|---|---|
| name | obrigatório, máx. 255 |
| barcode | opcional, máx. 44, **único** (ignora o próprio registro) |
| image | opcional, imagem, mimes jpeg/png/jpg/webp/gif, máx. 2048 KB |
| category_id | **obrigatório**, deve existir em `categories` |
| stock / min_stock / max_stock | inteiros >= 0 |
| note | opcional, máx. 500 |
| unit | **obrigatório**, máx. 10 |
| is_active | booleano (normalizado no `prepareForValidation`) |

---

## 7. Código de Barras

- Barcode gerado com **12 dígitos aleatórios + dígito verificador EAN-13**, com unicidade garantida.
- Ao **excluir (soft delete)** o produto, o barcode é **anulado** para liberar o código.
- Ao **restaurar**, se o barcode for nulo/em uso, um **novo barcode único** é gerado.
- Exibição em **PNG EAN-13** no servidor (`/admin/produtos/{id}/barcode`), com cache de 24h.
- Nas etiquetas, o código é renderizado no navegador via **JsBarcode (CODE128)**.

---

## 8. Movimentações — Saída

Rotas: `/admin/saida` — núcleo operacional do sistema.

### Página de saída (fluxo em lote)

- Busca de produtos por nome (`product-name-search` + searchable-select) com **miniatura da imagem** em cada opção (carregada com `loading="lazy"` durante a busca — o mesmo arquivo é reutilizado depois, exibindo **instantaneamente** no card do produto e ao **adicionar o item à lista**; produtos sem imagem mantêm o ícone de pacote).
- **Zoom de imagem** (`data-image-zoom` + overlay global): clicar em qualquer miniatura — opções da busca, card do produto ou itens da lista — abre a **imagem ampliada em tela cheia** (ícone de lupa no hover; clique ou `Esc` fecha). No dropdown, clicar na miniatura **amplia sem selecionar** o produto; clicar no texto seleciona. Itens sem imagem mantêm o ícone de pacote (não ampliável).
- Preview via URL: `/admin/saida?barcode=XXX` mostra o produto (com imagem, estoque atual e mínimo); código inexistente exibe **"Produto não encontrado"**.
- Adicione dinamicamente vários produtos à lista, editando quantidades limitadas ao estoque de cada item.
- **Centro de Custo** e **Funcionário Responsável** são **obrigatórios** (`SaidaBatchRequest`). **Não administradores** sempre registram com o **próprio funcionário vinculado** (`users.employee_id`): o campo fica **travado na tela** e o servidor força o valor mesmo se o request for manipulado; sem vínculo, a saída é **bloqueada** com aviso e o botão fica desabilitado. Administradores escolhem livremente (com pré-seleção do próprio funcionário, se houver).
- Toda a operação roda em **transação de banco**: itens válidos são processados; inválidos (produto inexistente, estoque insuficiente) acumulam erros detalhados.
- Um movimento `out` é criado **por item**, vinculados ao funcionário, centro de custo e usuário autenticado.
- O estoque é consumido dos **lotes** na ordem **FEFO** (menor validade primeiro), decrementando o `remaining` de cada `product_batch`.

### Saída individual (`POST /admin/saida` — `saida.register`)

Validada por `SaidaRegisterRequest` (`barcode`, `quantity`, `cost_center_id` e `employee_id` obrigatórios). A **saída nunca pode ser maior que o estoque disponível**. Não administradores têm `employee_id` **forçado ao próprio funcionário vinculado** (mesma regra do lote).

### Busca JSON

`GET /admin/saida/search?q=` retorna até 10 produtos (nome ou barcode) em JSON, exigindo mínimo de 2 caracteres.

---

## 9. Movimentações — Entrada

Rota: `/admin/entrada` (`EntradaRegisterRequest`).

1. Escaneie/informe o código de barras — o produto é pré-carregado com preview (imagem, estoque, novo estoque).
2. Informe a **quantidade** (inteiro >= 1).
3. Centro de custo é **opcional**.

A quantidade é **somada** ao estoque e um movimento `in` é gravado com o snapshot antes/depois.

- Se a categoria exigir validade e a data for informada, um **lote (`product_batch`)** também é criado com a validade recebida.

---

## 10. Inventário (Ajuste de Estoque)

Rota: `/admin/inventario` (`InventarioAdjustRequest`).

1. Selecione o produto (por barcode ou listagem).
2. Informe o **ajuste**: inteiro **positivo** (sobra) ou **negativo** (quebra/falta).

A imagem do produto selecionado é **ampliável** (zoom em tela cheia, mesmo mecanismo das demais imagens).

**Regras:**

- O **estoque final não pode ficar negativo**.
- Ajuste zero **não gera movimento**.
- Movimento `adjust` grava `quantity` absoluta, reaproveita o **último centro de custo do produto** e rotula a nota como "Sobra em inventário" / "Quebra/Falta em inventário".

---

## 11. Status de Estoque

Badge calculado por `Product::stockStatus()`:

| Status | Regra |
|---|---|
| **Zerado** | `stock == 0` |
| **Crítico** | `stock <= min_stock` |
| **Baixo** | `stock <= min_stock * (1 + margem%/100)` |
| **Excesso** | `max_stock > 0` e `stock > max_stock` |
| **Normal** | demais casos |

---

## 12. Lista de Compra (Reposição)

- Lista os produtos com **`stock <= min_stock`**.
- **Quantidade a Pedir:** `max(0, max_stock - stock)` (zero se `max_stock <= 0`).
- Itens já cobertos por solicitações pendentes/parciais são sinalizados.
- **Gerar Solicitação por seleção (checkbox):** o modal lista os candidatos com checkboxes **desmarcados por padrão**; o servidor exige **ao menos um item selecionado** (`product_ids` obrigatório, `min:1`) e só monta a solicitação com os produtos marcados (itens desmarcados não entram; a quantidade de cada item marcado é `min(enviada, default)`, mínimo 1).
- **Os itens não saem da lista ao gerar a solicitação**: manuais e automáticos permanecem com o badge **"Aguardando recebimento"**. Ao **receber** um item, ele sai da lista (reaparecendo automaticamente se ainda estiver abaixo do mínimo); no recebimento parcial, a coluna "A Pedir" passa a mostrar a quantidade restante.
- **Item pendente não pode ser excluído da lista**: com o badge "Aguardando recebimento", a coluna Ações mostra `—` e o `DELETE` do item é recusado no servidor — para removê-lo, **abra a solicitação e use "Remover" no item** (ou exclua a solicitação inteira; aí todos os itens voltam). A remoção vale para solicitações **pendentes ou parciais**, sempre que o item tiver `received_quantity = 0`; itens parcialmente recebidos (ex.: 3 de 10) não podem ser removidos.
- Ao **excluir uma solicitação pendente**, o badge volta ao normal. Produtos acima do mínimo sem entrada em `purchase_list_items` são recriados com a quantidade solicitada.
- A exportação Excel está no detalhe da **Solicitação de Compra** (`solicitacoes.export`), com apenas os itens realmente pedidos.

### Recebimento (modal)

- O modal **"Receber"** tem 2 passos: **"Sim, recebi tudo"** (recebimento total, desabilita os campos e envia sem `received`) ou **"Recebimento Parcial"**.
- No passo de recebimento parcial há um **checkbox por item** (marcado por padrão) e um **checkbox geral no cabeçalho** para marcar/desmarcar todos: desmarcar **zera e bloqueia** o campo de quantidade (em vez de digitar 0) e desabilita a data de validade daquele item. Itens desmarcados são enviados como `0` e ficam pendentes.
- **Nada marcado não envia:** o botão "Confirmar Recebimento" fica desabilitado sem nenhum checkbox marcado e o servidor recusa o envio com todos zerados (`PurchaseRequestDeliverRequest` exige ao menos 1 quantidade > 0) — o status continua `Pendente`.
- **Remover item pelo modal:** cada item com `received_quantity = 0` tem botão "Remover" na coluna Ações (confirmação + `DELETE solicitacoes.destroyItem`); itens parcialmente recebidos exibem `—`. O produto com estoque baixo volta automaticamente à lista de compra.
- O painel do modal é **mais largo em telas grandes**, no mesmo padrão dos demais modais (`max-w-lg lg:max-w-3xl xl:max-w-5xl`), com altura limitada a **80vh** e scroll próprio na tabela e na lista de validades.

### Recebimento com validade (lotes)

- O modal **"Receber"** exige a **data de validade** de cada item cuja categoria tem `requires_expiration` (`PurchaseRequestDeliverRequest` regras dinâmicas) — obrigatória apenas quando há quantidade a receber.
- O recebimento soma as quantidades ao estoque, grava o movimento `in` **com a data de validade** e **cria um `product_batch`** por item recebido.
- Os lotes recebidos entram na fila **FEFO**: saídas, ajustes e recebimentos posteriores consomem primeiro as validades mais próximas.
- Ações de **receber** (`solicitacoes.receive`) e **excluir** (`solicitacoes.delete`) a solicitação só aparecem para quem tem a permissão correspondente.

---

## 13. Etiquetas

Rota: `/admin/etiquetas`.

- **Busca** por nome ou código; **ordenação** por nome, barcode ou estoque.
- **Seleção múltipla** e página de impressão (`/admin/etiquetas/imprimir?ids[]=`).
- Grade de 3 colunas, etiquetas de **34mm**: nome, **SVG do código de barras (CODE128 via JsBarcode)** e código numérico, com `window.print()` automático.

---

## 14. Histórico de Movimentações

Rota: `/admin/movimentacoes` — filtros por **tipo**, **funcionário**, **centro de custo** e **nome do produto**; paginação de 12 em 12. Miniaturas de produto na tabela são **ampliáveis** (zoom em tela cheia).

---

## 15. Relatórios

Rota: `/admin/relatorios` — visão analítica por **período** (`from`/`to` em `dd-mm-aaaa`):

- Totais de entradas, saídas, ajustes e movimentações
- **Top 8 produtos mais retirados** (gráfico Chart.js)
- Produtos **críticos** e **aproximando do mínimo**
- **Atividade por funcionário** (entradas, saídas, operações)

---

## 16. Cadastros Auxiliares

CRUDs completos com validações em FormRequests, busca, paginação e regras de exclusão:

| Módulo | Rota | Validações principais | Exclusão |
|---|---|---|---|
| **Categorias** | `/admin/categorias` | nome obrigatório e único | soft delete (`CategoryRequest`) |
| **Unidades** | `/admin/unidades` | nome + abreviação (máx. 10, única) | soft delete (`UnitRequest`) |
| **Centros de Custo** | `/admin/centros-custo` | nome; tipo ∈ curso/setor/laboratorio/administrativo; código/cor opcionais | soft delete (`CostCenterRequest`) |
| **Funcionários** | `/admin/funcionarios` | nome obrigatório e único | exclusão definitiva (`EmployeeRequest`) |

---

## 17. Usuários e Perfis

### Usuários (`/admin/usuarios` — `UsuarioRequest`)

- Nome, e-mail único, senha com confirmação (**obrigatória ao criar**, opcional na edição — vazia mantém a atual, lógica no `validated()` do FormRequest).
- **Funcionário vinculado** (`users.employee_id`, opcional e único): usado como **Funcionário Responsável** nas saídas de usuários não administradores.
- Perfis (roles) atribuídos via `syncRoles`.
- **Usuário não pode excluir o próprio cadastro** (`UsuarioService::destroy`).
- Soft delete.

### Perfis e permissões (`/admin/perfis` — `RoleRequest`)

- CRUD de perfis com seleção de permissões por módulo/ação (`PermissionMap`).
- O perfil built-in **Administrador** não pode ser excluído.
- Permissões sincronizadas no banco via `PermissionMap::syncPermissions()`.

---

## 18. Configurações

Rota: `/admin/configuracoes` (`ConfiguracoesSaveRequest`) — tabela `settings` (key-value). A página possui duas abas:

### Aba Geral

| Chave | Descrição | Padrão |
|---|---|---|
| `empresa_nome` | Nome da instituição | Minha Empresa Ltda |
| `empresa_cnpj` | CNPJ | — |
| `empresa_endereco` | Endereço | — |
| `empresa_telefone` | Telefone | — |
| `estoque_minimo_padrao` | Estoque mínimo sugerido | — |
| `alerta_estoque_acima_minimo` | Margem % p/ alerta de estoque próximo do mínimo (0–1000) | 30 |

### Aba Registros de Atividade

Rota: `/admin/configuracoes/registros` — histórico de criações, alterações, exclusões e restaurações (pacote `spatie/laravel-activitylog`, log `estoque`).

- Trait `App\Models\Concerns\LogsActivity` aplicado em: `Product`, `Category`, `Unit`, `CostCenter`, `Employee`, `PurchaseRequest`, `PurchaseRequestItem`, `User` e `Setting`.
- Registra o responsável (`causer`), o registro afetado (`subject`) e apenas os atributos alterados (dirty). `password` e `remember_token` nunca são logados (`config/activitylog.php`).
- Filtros por descrição/usuário, ação (Criação/Alteração/Exclusão) e módulo.
- Labels em pt-BR centralizados em `App\Support\ActivityLogMap`.
- Protegida pela mesma permissão `configuracoes.manage`.

---

## 19. Arquitetura — Camadas

O projeto segue responsabilidades claras:

```
Rota → Middleware (auth + permission) → FormRequest (validação) → Controller (orquestração) → Service (regras de negócio) → Model
```

- **`app/Http/Requests/`** — todos os formulários possuem FormRequest dedicado (`rules()`, `messages()`, `prepareForValidation()` para normalizações como JSON de itens em lote, defaults de `unit`/`is_active` e regras condicionais de senha). **Nenhuma validação fica dentro dos controllers.**
- **`app/Http/Controllers/`** — apenas orquestração: recebe dados já validados (`$request->validated()`), chama services e retorna views/redirects.
- **`app/Services/`** — regras de negócio: `StockService` (entrada/saída/lote/ajuste), `ProductService` (imagem + barcode), `UsuarioService`, `RoleService`, `PurchaseRequestService` (gerar/receber/excluir solicitações + listagem), `PurchaseListService` (montagem da lista de compra, adição manual/em lote, busca e remoção de itens).
- **`app/Support/PermissionMap`** — mapa central de módulos, ações e exigência por rota.
- **`app/Support/ActivityLogMap`** — labels pt-BR e helpers do histórico de atividade.
- **`app/Models/Concerns/LogsActivity`** — trait de log de atividade (criação/alteração/exclusão/restauração) aplicado nos models de negócio.
- **`app/Http/Middleware/CheckPermission`** — aplica o mapa de permissões (Spatie `can()`); administradores são liberados pelo `Gate::before`.

---

## 20. Modelo de Dados

| Tabela | Campos principais | Observações |
|---|---|---|
| `users` | name, email (único), password, **is_admin**, deleted_at | Soft deletes |
| `products` | name, barcode (único), image, category_id, stock, min_stock, max_stock, note, unit, is_active, deleted_at | Soft deletes; FK categoria → nullOnDelete |
| `movements` | product_id, cost_center_id, employee_id, **type (in/out/adjust)**, quantity, stock_before, stock_after, user_id, note | FK produto → cascade; demais nullOnDelete |
| `categories` | name (único), deleted_at | Soft deletes |
| `cost_centers` | name (único), type (curso/setor/laboratorio/administrativo), code, color, is_active, deleted_at | Soft deletes |
| `units` | name, abbreviation (único), deleted_at | Soft deletes |
| `employees` | name | **Sem** soft deletes |
| `settings` | key (único), value | Key-value store |
| `product_batches` | product_id, quantity, remaining, expiration_date (date), received_at | Lotes por produto; FK → cascade; índice `[product_id, expiration_date]` para consumo FEFO |
| `purchase_requests` (+ items) | status (pending/partial/delivered), note, quantities recebidas | Solicitações de compra |
| `activity_log` | log_name, description, event, subject/causer (morph), attribute_changes | `spatie/laravel-activitylog` — histórico de alterações |
| Tabelas Spatie | roles, permissions, model_has_*, permission_has_* | Perfis e permissões |

---

## 21. Regras Gerais de Negócio

1. **Rastreabilidade total do estoque:** nenhuma alteração direta no produto; tudo passa por um movimento (`in`, `out` ou `adjust`) com snapshot antes/depois e responsável.
2. **Saída nunca excede o estoque disponível** (individual e em lote).
3. **Inventário nunca deixa o estoque negativo**; ajuste zero não gera movimento.
4. **Barcode exclusivo** (EAN-13), liberado no soft delete e regerado na restauração se necessário.
5. **Permissões granulares** — administrador (`is_admin`) tem acesso total; demais usuários seguem perfis/roles (Spatie); sem permissão → página 403.
6. **Operações em lote são atômicas** (transação de banco).
7. **Exclusão "segura":** soft delete para produtos, categorias, unidades, centros de custo e usuários; imagens de produtos são removidas fisicamente.
8. **Usuário não se autoexclui.**
9. **Senhas:** mínimo 8 caracteres, com confirmação.
10. **Lotes e FEFO:** produtos de categoria com validade guardam múltiplos `product_batches`; toda baixa de estoque (saída, ajuste negativo, recebimento parcial) consome primeiro o lote de **menor validade**.
11. **Permissões na UI:** botões/formulários sem permissão ficam ocultos (`@can`) e a sidebar é filtrada — o 403 do servidor é a última barreira, não a primeira.

---

## 22. Rotas do Sistema

Base: rotas `/admin/*` exigem autenticação; a maioria exige permissão conforme `PermissionMap` (administradores são dispensados).

### Autenticação
| Método | URL | Rota |
|---|---|---|
| GET | `/login` | `login` |
| POST | `/login` | `login.post` |
| POST | `/logout` | `logout` |

### Principal
| Método | URL | Rota |
|---|---|---|
| GET | `/admin` | `dashboard` |

### Produtos
| Método | URL | Rota |
|---|---|---|
| GET | `/admin/produtos` | `produtos.index` |
| GET | `/admin/produtos/novo` | `produtos.create` |
| POST | `/admin/produtos` | `produtos.store` |
| GET | `/admin/produtos/{id}/editar` | `produtos.edit` |
| PUT | `/admin/produtos/{id}` | `produtos.update` |
| DELETE | `/admin/produtos/{id}` | `produtos.destroy` |
| POST | `/admin/produtos/bulk-destroy` | `produtos.bulkDestroy` |
| GET | `/admin/produtos/{id}/barcode` | `produtos.barcode` (PNG) |
| POST | `/admin/produtos/{id}/lotes` | `produtos.storeBatch` (cria lote; exige `entrada.create`) |

### Saída / Entrada / Inventário
| Método | URL | Rota |
|---|---|---|
| GET | `/admin/saida` | `saida` (suporta `?barcode=`) |
| POST | `/admin/saida` | `saida.register` |
| POST | `/admin/saida/batch` | `saida.batch` |
| GET | `/admin/saida/search` | `saida.search` (JSON) |
| GET/POST | `/admin/entrada` | `entrada` / `entrada.register` |
| GET/POST | `/admin/inventario` | `inventario` / `inventario.register` |

### Consultas
| Método | URL | Rota |
|---|---|---|
| GET | `/admin/movimentacoes` | `movimentacoes` |
| GET | `/admin/relatorios` | `relatorios` |
| GET | `/admin/lista-compra` | `lista-compra.index` |

### Solicitações de compra
| Método | URL | Rota |
|---|---|---|
| GET/POST | `/admin/solicitacoes` | `solicitacoes.index` / `solicitacoes.store` |
| GET | `/admin/solicitacoes/{id}` | `solicitacoes.show` |
| GET | `/admin/solicitacoes/{id}/export` | `solicitacoes.export` (xlsx) |
| POST | `/admin/solicitacoes/{id}/entregar` | `solicitacoes.deliver` |
| DELETE | `/admin/solicitacoes/{id}` | `solicitacoes.destroy` |

### Cadastros e administração
| Método | URL | Rotas |
|---|---|---|
| CRUD | `/admin/categorias` | `categorias.*` |
| CRUD | `/admin/unidades` | `unidades.*` |
| CRUD | `/admin/centros-custo` | `centros-custo.*` |
| CRUD | `/admin/funcionarios` | `funcionarios.*` |
| CRUD | `/admin/usuarios` | `usuarios.*` |
| CRUD | `/admin/perfis` | `roles.*` |
| GET/POST | `/admin/configuracoes` | `configuracoes` / `configuracoes.save` |
| GET | `/admin/configuracoes/registros` | `configuracoes.registros` |
| GET | `/admin/etiquetas` | `etiquetas.index` |
| GET | `/admin/etiquetas/imprimir` | `etiquetas.print` |

> Health check: `GET /up`.

---

## 23. Testes Automatizados

PHPUnit, SQLite in-memory, **226 testes / 1014 asserções** (25 arquivos):

| Arquivo | Cobertura |
|---|---|
| **`FullApplicationTest`** | **Teste geral: login/logout, dashboard, CRUD completo de produtos, categorias, unidades, funcionários, centros de custo e usuários (com roles e autoexclusão), entrada, saída em lote (sucesso/vazio/estoque insuficiente), busca JSON, inventário (ajuste e limite zero), movimentações, relatórios, lista de compra (índice), etiquetas (índice + impressão) e configurações** |
| `PermissionUiTest` | Ocultação de UI por permissão: botões de produto/inventário/entrada/saída, gerar/receber/excluir solicitação, links do dashboard e sidebar filtrada (operador, visualização pura e admin) |
| `ProductBatchTest` | Lotes: criação via entrada/lote manual, consumo FEFO em saída, validade obrigatória no recebimento de alimentos, saldo por lote |
| `DashboardOrderBadgeTest` | Coluna "Pedido" do dashboard: pedido realizado / na lista de compra / não pedido |
| `InactiveProductListTest` | Produtos inativos (`is_active = false`) não aparecem em nenhuma lista (dashboard, relatórios, lista de compra, geração de solicitação, etiquetas, inventário, entrada/saída), permanecendo visíveis só no CRUD de produtos |
| `PurchaseListAddTest` | Lista de compra: adição de próximos ao mínimo, itens manuais, idempotência, remoção, ciclo de vida com solicitações, permissões de operador, exportação |
| `SecurityTest` | Hardening: hashing moderno, rate-limit de login, cookies seguros, CSRF, bloqueio de hósteis, escalação de admin, upload, injeção SQL, escaping HTML, `.env` não versionado |
| `PurchaseRequestFlowTest` | Solicitações de compra: geração com seleção por checkbox (`product_ids` obrigatório, itens desmarcados excluídos, quantidade mínima 1), quantidades personalizadas, entrega total/parcial, envio sem itens marcados recusado, remoção de item individual (pendente/parcial, item parcialmente recebido recusado, último item, permissões), modal de recebimento com checkboxes de seleção e painel mais largo, exclusão, permissões |
| `RolesFlowTest` | Perfis e permissões granulares, bypass de admin, CRUD de perfis |
| `UserDeactivationTest` | Flag `is_active` de usuários: login bloqueado, sessão ativa encerrada, auto-desativação impedida |
| `ActivityLogFlowTest` | Log de atividade: criação/alteração/exclusão com responsável, não-log de senha, filtros da aba Registros e permissão |
| `EntradaValidadeTest` | Validade na entrada (categoria `requires_expiration`), alerta de produtos próximos do vencimento |
| `ProdutoValidadeTest` | Validade no cadastro de produto (campo condicional por categoria) |
| `StockMovementTest` | Status de estoque |
| `SaidaFlowTest` | Fluxo de saída: preview por barcode, "produto não encontrado", registro individual e vínculo com funcionário/centro de custo |
| `SaidaResponsavelTest` | Funcionário responsável nas saídas: não-admin é forçado ao próprio vínculo (individual e lote), bloqueio sem vínculo, campo travado/aviso na tela, admin escolhe livremente e vínculo único usuário↔funcionário |
| `AdminAuthorizationTest` | Bloqueio de não-administradores fora do dashboard: usuário sem permissões recebe 403; usuário sem `dashboard.view` é redirecionado para a primeira página acessível |
| `DashboardAccessTest` | Acesso ao dashboard por `dashboard.view`: redirecionamento para página acessível, cadeia `/` → dashboard → fallback, sidebar sem link do dashboard, operador e admin liberados |
| `CostCenterFlowTest` | Exigência de centro de custo na saída |
| `SoftDeleteTest` | Soft delete + comportamento do barcode (liberação/regeneração) |
| `ProductImageTest` | Upload de imagem de produto e preview na saída |
| `SearchableSelectTest` | Componente de select com busca |
| `ExampleTest` (+ `Unit/ExampleTest`) | Smoke tests do skeleton |

CI: GitHub Actions (`.github/workflows/tests.yml`) em PHP 8.2 / 8.3 / 8.4.

---

## 24. Estrutura de Direatórios

```
app-laravel/
├── app/
│   ├── Exceptions/DomainException.php
│   ├── Exports/SolicitacaoExport.php
│   ├── Http/
│   │   ├── Controllers/        (auth + 17 controllers)
│   │   ├── Middleware/CheckPermission.php
│   │   └── Requests/           (19 FormRequests — validação centralizada)
│   ├── Models/                 (User, Product, Movement, Category, Unit,
│   │   │                        CostCenter, Employee, Setting, PurchaseRequest…)
│   │   └── Concerns/LogsActivity.php
│   ├── Services/               (StockService, ProductService, UsuarioService,
│   │                            RoleService, PurchaseRequestService,
│   │                            PurchaseListService)
│   └── Support/                (PermissionMap.php, ActivityLogMap.php)
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/                (DatabaseSeeder, UnitSeeder, CostCenterSeeder,
│                                EmployeeSeeder, ProdutosDemoSeeder)
├── resources/views/            (auth, dashboard, produtos, entrada, saida,
│                                inventario, movimentacoes, relatorios,
│                                etiquetas, lista-compra, solicitacoes,
│                                categorias, unidades, centros-custo,
│                                funcionarios, usuarios, configuracoes, errors)
│       └── components/app/     (layout, card, btn, searchable-select,
│                                product-name-search, image-preview, stock-badge…)
├── routes/web.php
├── tests/Feature/ + tests/Unit/  (25 arquivos, 226 testes)
├── docker/, docker-compose.yml, Dockerfile
└── .github/workflows/          (tests.yml)
```

---

## 25. Publicação em Produção (Nginx)

Checklist ao publicar/depois de um deploy:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

### Imagens 403 no Nginx (caso registrado — HestiaCP)

Sintoma: `GET /storage/produtos/*.png` → **403 Forbidden** e, no `error_log` do site (ex.: `/home/user/logs/nginx/error.log`, e não `/var/log/nginx/`):

```
openat() ".../public/storage/produtos/xxx.png" failed (40: Too many levels of symbolic links)
```

Causa: o HestiaCP habilita `disable_symlinks if_not_owner from=/home/;` no `/etc/nginx/nginx.conf` — o nginx se recusa a seguir o symlink `public/storage` se o dono do link difere do dono dos arquivos.

Correções necessárias (como root, no diretório do site):

```bash
# 1. nginx (worker como usuário do painel, ex.: clp) precisa atravessar /home e htdocs
chmod o+x /home/user /home/user/htdocs /home/user/htdocs/<site>

# 2. dono do symlink deve ser o mesmo dos arquivos (NÃO altera o alvo, só o link)
chown -h user:user public/storage
```

> **Atenção:** rodar `php artisan storage:link` como root recria o link com dono `root` e o 403 volta — rode como o usuário do site.

Diagnóstico útil:

```bash
namei -l public/storage/produtos/<arquivo>.png   # permissão em cada nível do caminho
sudo -u <user-do-nginx> cat public/storage/... > /dev/null && echo OK || echo NEGADO
grep -rn "disable_symlinks" /etc/nginx/
```

---

## 26. Guia Rápido do Projeto (Onboarding)

> Guia criado para que quem iniciar o projeto não precise refazer a análise do código. Tudo abaixo foi verificado no código-fonte (nov/2026).

### 26.1 Panorama técnico

- **~77 rotas** em `routes/web.php` (79 ocorrências de `Route::`); grupo `/admin` sob `['auth','active','permission']`.
- Aliases em `bootstrap/app.php`: `permission` → `CheckPermission`, `active` → `EnsureUserIsActive`; health check `GET /up`.
- **Autorização:** `PermissionMap::ROUTE_PERMISSIONS` (72 entradas, nome da rota → permissão). Rota fora do mapa não exige permissão (login, logout); o dashboard exige `dashboard.view` checado no controller. Admin (`is_admin`) passa por `Gate::before` no `AppServiceProvider`.
- **43 permissões** (17 módulos × ações view/create/edit/delete/receive/manage); roles `Administrador` (43) e `Operador` (17) criadas pelo `PermissionSeeder` (roda no `db:seed`).
- **Erros de negócio:** `App\Exceptions\DomainException` é lançada nos services e capturada nos controllers → flash de erro. Não há handler global.
- **Camadas:** FormRequest (`authorize()=true`, validação **nunca** nos controllers) → Controller (orquestração) → Service (regras) → Model.
- Sem `app/Console`, sem `routes/api.php`, sem agendamentos (`routes/console.php` só tem `inspire`).

### 26.2 Mapa rápido — onde está o quê

| Onde procurar | Arquivo |
|---|---|
| Regras de estoque (entrada/saída/lote/ajuste) | `app/Services/StockService.php` — `saidaBatch` usa transação e **acumula** erros (não reverte); `saida`/`entrada`/`adjust` sem transação explícita; consumo de lotes **FEFO** via `consumeBatches()` + `addBatch()` |
| Lotes (validade por produto) | `app/Models/ProductBatch.php` + `resources/views/produtos/show.blade.php` (tabela + modal "Adicionar lote") |
| Solicitações e lista de compra | `app/Services/PurchaseRequestService.php` — `search`/`statusCounts`/`generate`/`deliver`/`destroy`/`destroyItem`; `app/Services/PurchaseListService.php` — `listing`/`addItems`/`addManual`/`searchProducts`/`destroyItem` |
| Produtos (imagem + barcode EAN-13) | `app/Services/ProductService.php` + `Product::generateUniqueBarcode()` |
| Validação | `app/Http/Requests/` (19 FormRequests, com `prepareForValidation`) |
| Permissões | `app/Support/PermissionMap.php` (`MODULES`, `OPERATOR_PERMISSIONS`, `ROUTE_PERMISSIONS`) |
| Activity log | `app/Support/ActivityLogMap.php` + trait `app/Models/Concerns/LogsActivity` (log `estoque`; **`Movement` não loga**) |
| Configurações (key-value) | `App\Models\Setting::get/set/dump` — margem `alerta_estoque_acima_minimo` (padrão 30) |
| Layout/menu/título | `resources/views/components/app/layout.blade.php` (títulos no array `$titles`) |

### 26.3 Invariantes de negócio

1. **Estoque só muda via movimento** (`in`/`out`/`adjust`) com snapshot `stock_before`/`stock_after` e responsável — nunca editando o produto.
2. Saída **nunca** excede o estoque; inventário **nunca** deixa estoque negativo; ajuste zero não gera movimento.
3. **Barcode EAN-13 único:** anulado no soft delete, regerado no restore se necessário.
4. Operações em lote são **atômicas** (transação); erros detalhados são acumulados e reportados juntos.
5. Usuário **não se autoexclui**; perfil `Administrador` não é excluído; senhas ≥ 8 caracteres.
6. **Produtos inativos (`is_active = false`) não aparecem em nenhuma lista** — dashboard (baixo/próximos), relatórios (críticos/aproximando), lista de compra, geração de solicitação, etiquetas, inventário, opções de entrada/saída e alerta de validade. Permanecem apenas no CRUD de produtos. Coberto por `tests/Feature/InactiveProductListTest.php`.
7. **Lotes (FEFO):** categorias com `requires_expiration` guardam vários `product_batches`; toda baixa de estoque consome primeiro a menor validade; recebimento de solicitação exige a data e cria o lote.

### 26.4 Modelo de dados (atalho)

- **Soft deletes apenas em:** `products`, `categories`, `cost_centers`, `units`, `users`.
- `products.unit` é **string** ligada a `units.abbreviation` (**sem FK** — excluir unidade não bloqueia nada).
- `movements` é append-only (FK do produto com `cascade`; demais FKs `nullOnDelete`).
- `purchase_list_items`: 1 linha por produto (`unique product_id`) — carrinho da lista de compra.
- `purchase_requests.status`: `pending | partial | delivered`; quantidades recebidas em `purchase_request_items.received_quantity`.
- `product_batches`: um lote por recebimento com validade (`quantity` recebida, `remaining` consumido via FEFO, FK do produto em cascade).
- `settings` (key-value) e `activity_log` (coluna custom `attribute_changes`).

### 26.5 Frontend

- 55 blades (34 páginas + 21 componentes próprios `x-app.*`); design system **`mv-`** no `@theme` de `resources/css/app.css` (Tailwind 4 CSS-first, **sem** `tailwind.config.js`).
- Bladewind UI usado **só** para checkbox e datepicker (assets em `public/vendor/bladewind`).
- JS: `resources/js/app.js` (tema claro/escuro, Chart.js lazy, JsBarcode + auto-print) e `searchable-select.js` (evento `searchable:select`).
- Modal de confirmação global (`x-app.confirm-modal`) intercepta forms com `data-confirm-message`.
- **Zoom de imagem global**: handler delegado em `layout.blade.php` abre overlay com qualquer elemento `[data-image-zoom]` (`data-src`/`data-alt`); usado por `x-app.image-preview`, listagem/cadastro de produtos, card e lista da saída, miniaturas do `searchable-select`, inventário e movimentações.
- O **menu é filtrado por permissão** (`$user->can(...)` no `$nav`/`$configNav` de `layout.blade.php`): itens e submenu de Configurações sem permissão não são renderizados; botões de ação usam `@can`. O 403 do servidor (`errors/403.blade.php`) é a barreira final.

### 26.6 Testes, CI e ferramentas

- **226 testes / 1014 asserções** (25 arquivos), SQLite in-memory (`phpunit.xml`).
- Rodar: `docker compose exec -T app php artisan test` · Estilo: `docker compose exec -T app vendor/bin/pint app tests` (rodar `pint` na raiz falha em `.docker/mysql/dbdata` por permissão — não é problema de estilo).
- CI: `.github/workflows/tests.yml` — PHP 8.2/8.3/8.4, push/PR/cron diário. **Não** roda Pint nem tem cache de Composer.

### 26.7 Pendências conhecidas

- `CHANGELOG.md` é o do skeleton Laravel, não do projeto.
- Componente `x-app.barcode-search` é órfão (0 usos — a busca hoje é por `?barcode=` + `product-name-search`).
- Preview por `?barcode=` na entrada/saida **não** checa `is_active` (a regra das listas foi definida; busca/direta continua funcionando).
- `Dockerfile` declara `ARG user=yourusername` que não é passado no `docker-compose.yml`.
- Upload divergente: nginx `client_max_body_size 51g` × PHP `100M`.
- Seeders de demo (`CostCenterSeeder`, `EmployeeSeeder`, `ProdutosDemoSeeder`) ficam **comentados** no `DatabaseSeeder` — rodar manualmente (ver §3).
- Pint tem1 correção já aplicada (`ActivityLogMap` imports); nenhum workflow de CI valida estilo.

---

*Documentação gerada com base na análise completa do código-fonte e na suíte de testes do sistema.*
