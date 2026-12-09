<x-app.layout>
    <x-app.page-header
        title="Saída de Estoque"
        subtitle="Busque os produtos, defina quantidades e registre a saída"
        icon="arrow-down"
    />

    <div class="space-y-4">

        {{-- Sucesso (saída em lote) --}}
        @if ($success = session('success_batch'))
            <x-app.card id="saida-batch-success-card" class="border border-green-500/40 bg-green-500/10 p-5">
                <div class="mb-3 flex items-start gap-2.5">
                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-green-500 text-white">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <span class="min-w-0 flex-1 text-[14px] font-semibold text-green-400 sm:text-[15px]">{{ $success['count'] }} saída(s) registrada(s) com sucesso</span>
                    <button type="button" data-close-success="saida-batch-success-card" title="Fechar"
                            class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-md text-mv-text-muted transition-colors hover:bg-green-500/15 hover:text-green-400">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="mb-3">
                    <p class="text-[14px] text-mv-text-secondary">Retirado por: <span class="font-medium text-mv-text">{{ $success['employee'] }}</span></p>
                </div>
                {{-- Mobile: itens em horizontal --}}
                <div class="space-y-2.5 sm:hidden">
                    @foreach ($success['items'] as $item)
                        <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                            <p class="mb-2 break-words text-[14px] font-medium text-mv-text">{{ $item['name'] }}</p>
                            <div class="grid grid-cols-3 text-center">
                                <div>
                                    <p class="text-[11px] uppercase tracking-wider text-mv-text-muted">Qtd</p>
                                    <p class="text-[14px] font-semibold text-mv-text">{{ $item['qty'] }} un</p>
                                </div>
                                <div class="border-x border-mv-border">
                                    <p class="text-[11px] uppercase tracking-wider text-mv-text-muted">Est. Ant.</p>
                                    <p class="text-[14px] font-semibold text-mv-text-muted">{{ $item['before'] }} un</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-wider text-mv-text-muted">Est. Atual</p>
                                    <p class="text-[14px] font-semibold text-green-400">{{ $item['after'] }} un</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Desktop: tabela --}}
                <div class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-left text-[13px]">
                        <thead>
                            <tr class="border-b border-mv-border">
                                <th class="pb-2 pr-4 font-semibold text-mv-text-secondary">Produto</th>
                                <th class="pb-2 pr-4 text-center font-semibold text-mv-text-secondary">Qtd</th>
                                <th class="pb-2 pr-4 text-center font-semibold text-mv-text-secondary">Estoque Anterior</th>
                                <th class="pb-2 text-center font-semibold text-mv-text-secondary">Estoque Atual</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($success['items'] as $item)
                                <tr class="border-b border-mv-border/50">
                                    <td class="py-2.5 pr-4 font-medium text-mv-text">{{ $item['name'] }}</td>
                                    <td class="py-2.5 pr-4 text-center font-semibold text-mv-text">{{ $item['qty'] }} un</td>
                                    <td class="py-2.5 pr-4 text-center text-mv-text-muted">{{ $item['before'] }} un</td>
                                    <td class="py-2.5 text-center font-semibold text-green-400">{{ $item['after'] }} un</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-app.card>
        @endif

        {{-- Sucesso (saída individual) --}}
        @if ($success = session('success'))
            <x-app.card id="saida-success-card" class="border border-green-500/40 bg-green-500/10 p-5">
                <div class="mb-3 flex items-start gap-2.5">
                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-green-500 text-white">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <span class="min-w-0 flex-1 text-[14px] font-semibold text-green-400 sm:text-[15px]">Saída registrada com sucesso</span>
                    <button type="button" data-close-success="saida-success-card" title="Fechar"
                            class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-md text-mv-text-muted transition-colors hover:bg-green-500/15 hover:text-green-400">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-3 sm:flex sm:flex-wrap sm:items-start sm:gap-x-8 sm:gap-y-3">
                    <div class="col-span-2 min-w-0">
                        <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Produto</p>
                        <p class="break-words text-[14px] font-medium text-mv-text sm:truncate">{{ $success['name'] }}</p>
                    </div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Quantidade retirada</p><p class="text-[14px] font-medium text-mv-text">-{{ $success['qty'] }} un</p></div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque anterior</p><p class="text-[14px] font-medium text-mv-text">{{ $success['before'] }} un</p></div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Novo estoque</p><p class="text-[14px] font-medium text-green-400">{{ $success['after'] }} un</p></div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque mínimo</p><p class="text-[14px] font-medium text-mv-warning">{{ $success['min_stock'] ?? 0 }} un</p></div>
                    <div class="col-span-2 sm:col-span-1"><p class="text-[14px] text-mv-text-secondary">Retirado por: <span class="break-words font-medium text-mv-text">{{ $success['employee'] ?? '' }}</span></p></div>
                </div>
            </x-app.card>
        @endif

        {{-- Erro --}}
        @if ($error = session('error'))
            <div class="rounded-lg border border-red-500/40 bg-red-500/10 p-4">
                <p class="text-[14px] font-medium text-red-400">{{ $error }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-500/40 bg-red-500/10 p-4">
                <ul class="list-disc pl-4 text-[14px] text-red-400">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Buscar produto --}}
        <x-app.card class="p-5">
            <x-app.product-name-search :route="''" :options="$products" />
        </x-app.card>

        {{-- Produto não encontrado via ?barcode= --}}
        @if ($notFound)
            <div class="rounded-lg border border-red-500/40 bg-red-500/10 p-4">
                <p class="text-[14px] font-medium text-red-400">Produto não encontrado para o código informado.</p>
            </div>
        @endif

        {{-- Preview do produto via ?barcode= --}}
        @if ($product)
            <x-app.card class="p-5">
                <div class="mb-4 flex items-center gap-3">
                    <x-app.image-preview
                        src="{{ $product->image ? asset('storage/'.$product->image) : null }}"
                        alt="{{ $product->name }}"
                        class="h-16 w-16 flex-shrink-0"
                    >
                        <x-app.icon name="package" :size="28" class="text-mv-accent-hover" />
                    </x-app.image-preview>
                    <div class="min-w-0 flex-1">
                        <p class="text-[15px] font-semibold text-mv-text leading-tight">{{ $product->name }}</p>
                        <p class="text-[14px] text-mv-text-muted leading-tight">Código: <span class="mono">{{ $product->barcode }}</span> @if($product->category) · {{ $product->category->name }} @endif</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                        <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque atual</p>
                        <p class="text-xl font-bold text-mv-text">{{ $product->stock }} <span class="text-[14px] font-normal text-mv-text-muted">un</span></p>
                    </div>
                    <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                        <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque mínimo</p>
                        <p class="text-xl font-bold text-mv-warning">{{ $product->min_stock ?? 0 }} <span class="text-[14px] font-normal text-mv-text-muted">un</span></p>
                    </div>
                </div>
            </x-app.card>
        @endif

        {{-- Produto encontrado --}}
        <x-app.card id="saida-product-card" class="hidden p-5">
            <div class="mb-4 flex items-center gap-3">
                <div class="flex h-14 w-14 flex-shrink-0 items-center justify-center overflow-hidden rounded-lg bg-mv-surface2 border border-mv-border">
                    <button type="button" id="saida-product-img-btn" data-image-zoom
                            class="group relative hidden h-full w-full flex cursor-zoom-in items-center justify-center"
                            aria-label="Ampliar imagem">
                        <img id="saida-product-img" src="" alt="" class="h-full w-full object-cover">
                        <span class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover:opacity-100">
                            <x-app.icon name="search" :size="20" class="text-white" />
                        </span>
                    </button>
                    <svg id="saida-product-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" class="text-mv-accent-hover">
                        <path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p id="saida-product-name" class="text-[15px] font-semibold text-mv-text leading-tight"></p>
                    <p id="saida-product-info" class="text-[14px] text-mv-text-muted leading-tight"></p>
                </div>
                <button type="button" id="saida-close-product" class="flex h-8 w-8 items-center justify-center rounded-md text-mv-text-muted hover:bg-mv-surface2 hover:text-mv-text">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div class="mb-4 grid grid-cols-2 gap-3">
                <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                    <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque atual</p>
                    <p id="saida-product-stock" class="text-xl font-bold text-mv-text"></p>
                </div>
                <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                    <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque mínimo</p>
                    <p id="saida-product-min" class="text-xl font-bold text-mv-warning"></p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-[14px] font-medium text-mv-text-secondary">Quantidade a retirar</label>
                    <input id="saida-product-qty" type="number" min="1" value="1" class="w-full rounded-md border border-mv-border bg-mv-surface2 px-2.5 py-2 text-center text-[15px] font-semibold text-mv-text outline-none">
                </div>
                <div class="flex items-end">
                    <button type="button" id="saida-add-btn" class="flex w-full items-center justify-center gap-2 rounded-lg bg-mv-accent py-2.5 text-sm font-semibold text-white hover:bg-mv-accent-hover">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Adicionar à lista
                    </button>
                </div>
            </div>
        </x-app.card>

        {{-- Lista de itens --}}
        @if (! $notFound)
        <x-app.card id="saida-list-card" class="hidden p-5">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-[14px] font-semibold text-mv-text">Itens para retirada</h3>
                <span id="saida-list-count" class="rounded-full bg-mv-surface2 px-2.5 py-0.5 text-[12px] font-medium text-mv-text-muted">0 itens</span>
            </div>

            <div id="saida-list" class="space-y-2"></div>

            <div class="mt-5 border-t border-mv-border pt-5">
                @php($me = auth()->user())
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-app.searchable-select
                        name="cost_center_id"
                        label="Vai para qual setor? *"
                        placeholder="Buscar setor..."
                        :required="true"
                        :options="$costCenters->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'sub' => ucfirst($c->type)])->values()->all()"
                    />

                    @if ($me->is_admin)
                        <x-app.searchable-select
                            name="employee_id"
                            label="Funcionário Responsável *"
                            placeholder="Buscar funcionário..."
                            :required="true"
                            :selected="$me->employee_id ?? ''"
                            :selectedLabel="$me->employee?->name ?? ''"
                            :options="$employees->map(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'sub' => ''])->values()->all()"
                        />
                    @elseif ($me->employee)
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-mv-text-secondary">Funcionário Responsável *</label>
                            <div class="flex w-full items-center gap-2 rounded-md border border-mv-border bg-mv-surface2 px-2.5 py-2 text-[14px] text-mv-text">
                                <x-app.icon name="lock" :size="14" class="text-mv-text-muted" />
                                <span class="font-medium">{{ $me->employee->name }}</span>
                                <span class="ml-auto rounded-full bg-mv-surface px-2 py-0.5 text-[11px] font-medium text-mv-text-muted">você</span>
                            </div>
                            <input type="hidden" name="employee_id" value="{{ $me->employee_id }}">
                            <p class="mt-1.5 text-[11px] text-mv-text-muted">Definido pelo seu usuário — apenas administradores podem alterar.</p>
                        </div>
                    @else
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-mv-text-secondary">Funcionário Responsável *</label>
                            <div class="rounded-md border border-mv-warning/40 bg-mv-warning-bg px-2.5 py-2 text-[13px] text-mv-warning">
                                Seu usuário não está vinculado a um funcionário — fale com o administrador para registrar saídas.
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @can('saida.create')
            <button type="button" id="saida-submit-btn" @disabled(! $me->is_admin && $me->employee_id === null) class="mt-5 flex w-full items-center justify-center gap-2.5 rounded-lg bg-mv-accent py-3.5 text-[15px] font-semibold text-white shadow-sm hover:bg-mv-accent-hover disabled:cursor-not-allowed disabled:opacity-50">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                Registrar Saídas
            </button>
            @endcan
        </x-app.card>
        @endif
    </div>

    @can('saida.create')
    <form id="saida-batch-form" method="POST" action="{{ route('saida.batch') }}" class="hidden">
        @csrf
        <input type="hidden" name="items" id="saida-form-items">
        <input type="hidden" name="cost_center_id" id="saida-form-cc">
        <input type="hidden" name="employee_id" id="saida-form-emp">
    </form>
    @endcan

    <script>
    (function () {
        const items = [];
        const productsData = @json($products);

        const ICON_TRASH = '<svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>';

        const productCard = document.getElementById('saida-product-card');
        const listCard = document.getElementById('saida-list-card');
        const listEl = document.getElementById('saida-list');
        const listCount = document.getElementById('saida-list-count');
        const submitBtn = document.getElementById('saida-submit-btn');

        let selectedProduct = null;

        // Interceptar seleção do product-name-search (preload)
        const searchBox = document.querySelector('[data-product-name-search]');
        if (searchBox) {
            searchBox.addEventListener('searchable:select', function (e) {
                const barcode = e.detail?.id;
                if (!barcode) return;

                const productData = productsData.find(p => p.id === barcode);
                if (!productData) return;

                selectedProduct = {
                    barcode: productData.id,
                    name: productData.name,
                    stock: productData.stock,
                    min_stock: productData.min_stock,
                    unit: productData.unit,
                    category: productData.category || '',
                    image: productData.image || '',
                };

                // Garante o cache da imagem antes de exibi-la no card/na lista
                if (selectedProduct.image) {
                    const preload = new Image();
                    preload.src = selectedProduct.image;
                }

                showProductCard();
            });
        }

        function showProductCard() {
            if (!selectedProduct) return;
            document.getElementById('saida-product-name').textContent = selectedProduct.name;
            document.getElementById('saida-product-info').textContent = `Cod: ${selectedProduct.barcode}${selectedProduct.category ? ' · ' + selectedProduct.category : ''}`;
            document.getElementById('saida-product-stock').textContent = `${selectedProduct.stock} ${selectedProduct.unit}`;
            document.getElementById('saida-product-min').textContent = `${selectedProduct.min_stock} ${selectedProduct.unit}`;
            document.getElementById('saida-product-qty').max = selectedProduct.stock;
            document.getElementById('saida-product-qty').value = 1;

            const imgBtn = document.getElementById('saida-product-img-btn');
            const img = document.getElementById('saida-product-img');
            const icon = document.getElementById('saida-product-icon');
            if (selectedProduct.image && imgBtn && img && icon) {
                img.src = selectedProduct.image;
                img.alt = selectedProduct.name;
                imgBtn.dataset.src = selectedProduct.image;
                imgBtn.dataset.alt = selectedProduct.name;
                imgBtn.classList.remove('hidden');
                icon.classList.add('hidden');
            } else if (imgBtn && img && icon) {
                imgBtn.classList.add('hidden');
                img.removeAttribute('src');
                delete imgBtn.dataset.src;
                delete imgBtn.dataset.alt;
                icon.classList.remove('hidden');
            }

            productCard.classList.remove('hidden');
        }

        document.getElementById('saida-close-product').addEventListener('click', function () {
            productCard.classList.add('hidden');
            selectedProduct = null;
        });

        // Adicionar à lista
        document.getElementById('saida-add-btn').addEventListener('click', function () {
            if (!selectedProduct) return;
            const qty = Number(document.getElementById('saida-product-qty').value) || 1;
            if (qty < 1) return;
            if (qty > selectedProduct.stock) { alert('Quantidade maior que o estoque disponível.'); return; }
            const existing = items.find(i => i.barcode === selectedProduct.barcode);
            if (existing) {
                existing.quantity = Math.min(existing.quantity + qty, selectedProduct.stock);
            } else {
                items.push({ barcode: selectedProduct.barcode, name: selectedProduct.name, stock: selectedProduct.stock, unit: selectedProduct.unit, quantity: qty, image: selectedProduct.image || '' });
            }
            renderList();
            productCard.classList.add('hidden');
            selectedProduct = null;
        });

        // Renderizar lista
        const ICON_PACKAGE = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" class="text-mv-accent-hover"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>';
        const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

        function renderList() {
            if (!listCard || !listEl || !listCount) return;
            if (!items.length) { listCard.classList.add('hidden'); return; }
            listCard.classList.remove('hidden');
            listCount.textContent = `${items.length} item(s)`;
            listEl.innerHTML = items.map((item, idx) => `
                <div class="flex flex-col gap-3 rounded-lg border border-mv-border bg-mv-surface2 p-3 sm:flex-row sm:items-center">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <div class="relative flex h-10 w-10 flex-shrink-0 items-center justify-center overflow-hidden rounded-md border border-mv-border bg-mv-surface">
                            ${ICON_PACKAGE}
                            ${item.image ? `<img src="${item.image}" alt="" data-image-zoom data-src="${esc(item.image)}" data-alt="${esc(item.name)}" class="absolute inset-0 h-full w-full cursor-zoom-in object-cover" onerror="this.remove()">` : ''}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[14px] font-medium text-mv-text break-words sm:truncate">${esc(item.name)}</p>
                            <p class="text-[12px] text-mv-text-muted">Estoque atual: <span class="font-semibold text-mv-text-secondary">${item.stock} ${item.unit}</span></p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2 sm:justify-end">
                        <input type="number" min="1" max="${item.stock}" value="${item.quantity}"
                               class="w-20 rounded border border-mv-border bg-mv-surface px-2 py-1.5 text-center text-[14px] font-semibold text-mv-text outline-none"
                               data-idx="${idx}" data-action="qty">
                        <span class="min-w-[28px] text-center text-[12px] text-mv-text-muted">${item.unit}</span>
                        <button type="button" data-idx="${idx}" data-action="remove"
                                class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg border border-red-500/30 bg-red-500/10 text-red-400 transition-colors hover:bg-red-500/20 hover:text-red-300"
                                title="Remover item">
                            ${ICON_TRASH}
                        </button>
                    </div>
                </div>
            `).join('');
        }

        listEl?.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-action="remove"]');
            if (btn) { items.splice(Number(btn.dataset.idx), 1); renderList(); }
        });

        listEl?.addEventListener('input', function (e) {
            const input = e.target.closest('[data-action="qty"]');
            if (input) {
                const idx = Number(input.dataset.idx);
                items[idx].quantity = Math.max(1, Math.min(Number(input.value) || 1, items[idx].stock));
            }
        });

        // Capturar valores dos searchable-selects para o form hidden
        function bindSearchableSelect(selectName, hiddenId) {
            document.addEventListener('searchable:select', function (e) {
                const target = e.target.closest(`[data-searchable-select]`);
                const hidden = target?.querySelector(`input[type="hidden"][name="${selectName}"]`);
                if (hidden) {
                    document.getElementById(hiddenId).value = hidden.value;
                }
            });
            document.addEventListener('click', function () {
                const target = document.querySelector(`[data-searchable-select] input[type="hidden"][name="${selectName}"]`);
                if (target) {
                    document.getElementById(hiddenId).value = target.value;
                }
            });
        }

        bindSearchableSelect('cost_center_id', 'saida-form-cc');
        bindSearchableSelect('employee_id', 'saida-form-emp');

        // Enviar formulário
        submitBtn?.addEventListener('click', function () {
            if (!items.length) { alert('Adicione pelo menos um item à lista.'); return; }

            const ccHidden = document.querySelector('[name="cost_center_id"]');
            const empHidden = document.querySelector('[name="employee_id"]');
            const ccVal = ccHidden ? ccHidden.value : '';
            const empVal = empHidden ? empHidden.value : '';

            if (!ccVal) { alert('Informe o setor (centro de custo).'); return; }
            if (!empVal) { alert('Selecione o funcionário responsável.'); return; }

            document.getElementById('saida-form-items').value = JSON.stringify(items.map(i => ({ barcode: i.barcode, quantity: i.quantity })));
            document.getElementById('saida-form-cc').value = ccVal;
            document.getElementById('saida-form-emp').value = empVal;
            document.getElementById('saida-batch-form').submit();
        });

        // Fechar notificações de sucesso no X
        document.querySelectorAll('[data-close-success]').forEach(btn => {
            btn.addEventListener('click', () => {
                const card = document.getElementById(btn.dataset.closeSuccess);
                if (!card) return;
                card.style.transition = 'opacity 0.3s';
                card.style.opacity = '0';
                setTimeout(() => card.remove(), 300);
            });
        });
    })();
    </script>
</x-app.layout>
