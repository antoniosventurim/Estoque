# Lista de Compra — Adicionar Próximos ao Estoque Mínimo

> 🛒 **Funcionalidade:** a Lista de Compra agora permite incluir produtos **próximos ao estoque mínimo** (acima do mínimo, mas dentro da margem de alerta) além dos que já estão **abaixo do mínimo**.

---

## Visão geral

A Lista de Compra (`/admin/lista-compra`) reúne os produtos que precisam de reposição. Ela é composta por duas origens:

| Origem | Como entra | Status na tabela |
|---|---|---|
| **Abaixo do mínimo** | Automática (calculada por `stock <= min_stock`) | `—` ou `Aguardando recebimento` |
| **Próximos ao mínimo (manual)** | Botão **Adicionar Próximos** / link do Dashboard | `Adicionado manualmente` (com botão de excluir) ou `Aguardando recebimento` (`—` na ação) |

O critério de "próximo ao mínimo" usa a mesma regra do cartão do Dashboard:

```
min_stock > 0
stock > min_stock
stock * 100 <= min_stock * (100 + margem)
```

A **margem** vem do setting `alerta_estoque_acima_minimo` (padrão: **30%**).

---

## Como usar

1. Abra **Lista de Compra** no menu (ou clique em **Adicionar à Lista** no cartão "Próximos ao Estoque Mínimo" do Dashboard — o modal abre automaticamente via `?adicionar=1`).
2. Clique em **Adicionar Próximos** no cabeçalho da página.
3. No modal, selecione os produtos (checkbox individual ou "selecionar todos"). As colunas mostram **Estoque**, **Mínimo** e **Máximo**, e a de **A Pedir** já vem preenchida com a diferença até o estoque máximo (`máximo − atual`, piso 1) — ajuste se precisar.
4. Confirme em **Adicionar itens à lista de compra**.
5. Os itens passam a aparecer na tabela com o badge **Adicionado manualmente** e podem ser **removidos** pelo ícone de lixeira.
6. Com a lista pronta, use **Gerar Solicitação** — o modal lista os itens com **checkbox** (todos desmarcados por padrão), colunas **Estoque**, **Máximo** e **A Pedir** (quantidade definida ao adicionar, ou a que falta para o máximo). **Marque ao menos um item** para confirmar — os desmarcados não entram na solicitação; os itens manuais entram junto com os abaixo do mínimo.
7. Depois de gerada, o badge vira **Aguardando recebimento** e a ação de excluir some (`—`): para remover esses itens é preciso **excluir a solicitação inteira**.

### Regras de negócio

- **Não duplica:** produtos já abaixo do mínimo ou já presentes na lista são ignorados no servidor (mensagem "Nenhum item novo para adicionar").
- **Não inclui** produtos que já têm solicitação pendente/parcial ("Aguardando recebimento") no modal de adição.
- **Idempotente:** reenviar o mesmo formulário não cria registros duplicados (constraint `unique` em `product_id`).
- **Gerar Solicitação não remove os itens manuais:** as entradas em `purchase_list_items` permanecem na tabela e o badge passa a exibir **`Aguardando recebimento`** (o mesmo status dos abaixo do mínimo). O item só sai da lista quando é **recebido** — em recebimento parcial a quantidade restante atualiza a coluna *A Pedir*; em recebimento total a entrada é removida e, se o produto ainda estiver abaixo do mínimo, ele volta pelo cálculo automático.
- **Item pendente não pode ser excluído da lista:** enquanto o badge for `Aguardando recebimento`, a coluna **Ações** mostra `—` e o `DELETE /admin/lista-compra/itens/{id}` é recusado no servidor (flash de erro). O caminho para removê-lo é **excluir a solicitação inteira** — aí todos os itens voltam a ter a ação de excluir normalmente (ou reaparecem sozinhos, se estiverem abaixo do mínimo).
- **Geração por seleção (checkbox):** o modal de geração usa checkboxes (`product_ids[]`, desmarcados por padrão); o servidor exige **ao menos um item selecionado** (`product_ids` obrigatório, `min:1`) e monta a solicitação apenas com os produtos marcados — itens desmarcados não são solicitados. A quantidade enviada de cada item marcado precisa ser ≥ 1.
- **Exportar Excel:** a exportação saiu desta página e agora fica no detalhe da **Solicitação de Compra** (`solicitacoes.export`), com apenas os itens realmente pedidos.

---

## Rotas e permissões

| Rota | Método | Permissão |
|---|---|---|
| `/admin/lista-compra` | GET | `lista-compra.view` |
| `/admin/lista-compra/adicionar` | POST | `lista-compra.create` |
| `/admin/lista-compra/itens/{id}` | DELETE | `lista-compra.delete` |

As ações `create` e `delete` foram adicionadas ao módulo `lista-compra` em `app/Support/PermissionMap.php` e já entram no papel **Operador** (`OPERATOR_PERMISSIONS`).

### Instalação existente

Para registrar as novas permissões em um banco já em uso:

```bash
docker compose exec -T app php artisan db:seed --class=PermissionSeeder --force
```

> Em instalações novas, `php artisan migrate --seed` cuida de tudo (a tabela `purchase_list_items` é criada pela migration `2026_10_23_200000_create_purchase_list_items_table`).

---

## Modelo de dados

```
purchase_list_items
├── id
├── product_id → products (FK, cascade on delete, unique)
├── quantity   (quantidade a pedir escolhida pelo usuário)
├── user_id    → users (FK, nullable, null on delete)
└── timestamps
```

- Model: `app/Models/PurchaseListItem` (com `LogsActivity`).
- Validação: `app/Http/Requests/PurchaseListAddRequest` (`product_ids` obrigatório, existente e não excluído; `quantities` ≥ 1).
- O produto excluído (**soft delete**) mantém o vínculo; se restaurado, o item reaparece na lista.

---

## Fluxo com Solicitações de Compra

```
Próximos ao mínimo ──(Adicionar)──▶ Lista de Compra ──(Gerar Solicitação)──▶ Solicitação pendente
                                                                   │
                                                                   ▼
                                       itens seguem na lista como "Aguardando recebimento"
                                                                   │
                                                                   ▼
                                     Recebimento: parcial → atualiza a quantidade restante
                                                  total  → remove o item da lista
```

A geração (`PurchaseRequestService::generate`) agora inclui:

1. Produtos com `stock <= min_stock` (comportamento original);
2. Produtos com entrada em `purchase_list_items`, mesmo estando acima do mínimo — usando a **quantidade armazenada** como padrão (o campo no modal de geração já vem preenchido com ela).

---

## Arquivos alterados

| Arquivo | Mudança |
|---|---|
| `database/migrations/2026_10_23_200000_create_purchase_list_items_table.php` | Nova tabela |
| `app/Models/PurchaseListItem.php` | Novo model |
| `app/Http/Requests/PurchaseListAddRequest.php` | Validação do POST |
| `app/Http/Controllers/ListaCompraController.php` | `index` unificado, `addItems`, `destroyItem` (bloqueia item pendente) |
| `app/Services/PurchaseRequestService.php` | Geração inclui itens manuais sem removê-los; recebimento sincroniza a lista; exclusão garante o retorno dos itens |
| `app/Support/PermissionMap.php` | Ações `create`/`delete` no módulo |
| `routes/web.php` | POST/DELETE novos |
| `resources/views/lista-compra.blade.php` | Modal de adição (colunas Estoque/Mínimo/Máximo e "A Pedir" = diferença), badges, excluir só para não-pendentes, modal de geração com coluna Máximo e prefill |
| `resources/views/dashboard.blade.php` | Link **Adicionar à Lista** no cartão de próximos |
| `tests/Feature/PurchaseListAddTest.php` | Cobertura da funcionalidade |

---

## Testes

```bash
docker compose exec -T app vendor/bin/phpunit --filter PurchaseListAddTest
```

Cenários cobertos: listagem no modal, criação de itens, skip de abaixo-do-mínimo/duplicados, validação de quantidades, remoção, ciclo de vida na solicitação (permanência com badge de pendência, recebimento parcial/total e exclusão), geração por seleção (exclusão de itens não marcados, `product_ids` obrigatório, quantidade mínima 1), bloqueio da remoção de itens pendentes (UI e servidor) e permissões de operador (`view` vs `create`/`delete`).

---

## Notas técnicas

- A query de alerta usa aritmética inteira (`stock * 100 <= min_stock * (100 + margem)`) para ser portável entre MySQL (produção) e SQLite (testes) — o `/` inteiro do SQLite quebraria a fórmula fracionada.
- Ambos os modais de adição e de geração exibem as colunas **Estoque**, **Mínimo**/**Máximo** e **A Pedir**. Nos dois, o "A Pedir" vem preenchido com a diferença até o estoque máximo (`máximo − atual`, piso 1) — no modal de geração, itens vindos da lista manual usam a quantidade definida ao adicionar.
- O modal de adição desabilita os campos de quantidade de itens não marcados antes do submit, evitando erro de validação por campos vazios; o de geração faz o mesmo e bloqueia o envio sem nenhum item selecionado (aviso no rodapé do modal).
- `?adicionar=1` na URL abre o modal automaticamente (usado pelo link do Dashboard).
