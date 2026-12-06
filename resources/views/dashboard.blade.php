<x-app.layout>
    <x-app.page-header
        title="Dashboard"
        subtitle="Visão geral do estoque"
        icon="dashboard"
    />

    @if ($error = session('error'))
        <x-app.card class="mb-4 p-4" style="border-color: color-mix(in srgb, var(--color-mv-danger) 33%, transparent); background: var(--color-mv-danger-bg)">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-mv-danger-solid text-white">
                    <x-app.icon name="warning" :size="16" />
                </div>
                <p class="mt-1 text-[14px] font-semibold text-mv-danger">{{ $error }}</p>
            </div>
        </x-app.card>
    @endif

    {{-- Stats --}}
    <x-app.card class="mb-6 overflow-hidden p-0">
        <div class="grid grid-cols-2 gap-px bg-mv-border sm:grid-cols-3 lg:grid-cols-5">
            <div class="flex items-start justify-between gap-2 bg-mv-surface px-3.5 py-2.5">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase leading-tight tracking-wider text-mv-text-secondary">Total de Produtos</p>
                    <p class="mt-1.5 text-[22px] font-bold leading-none text-mv-accent">{{ $totalProducts }}</p>
                </div>
                <x-app.icon name="box" :size="16" class="mt-0.5 flex-shrink-0 text-mv-accent opacity-60" />
            </div>
            <div class="flex items-start justify-between gap-2 bg-mv-surface px-3.5 py-2.5">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase leading-tight tracking-wider text-mv-text-secondary">Itens em Estoque</p>
                    <p class="mt-1.5 text-[22px] font-bold leading-none text-mv-success">{{ $totalStock }}</p>
                </div>
                <x-app.icon name="clipboard" :size="16" class="mt-0.5 flex-shrink-0 text-mv-success opacity-60" />
            </div>
            <div class="flex items-start justify-between gap-2 bg-mv-surface px-3.5 py-2.5">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase leading-tight tracking-wider text-mv-text-secondary">Estoque Baixo</p>
                    <p class="mt-1.5 text-[22px] font-bold leading-none text-mv-danger">{{ $lowStock->count() }}</p>
                </div>
                <x-app.icon name="warning" :size="16" class="mt-0.5 flex-shrink-0 text-mv-danger opacity-60" />
            </div>
            <div class="flex items-start justify-between gap-2 bg-mv-surface px-3.5 py-2.5">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase leading-tight tracking-wider text-mv-text-secondary">Próximos ao Mínimo</p>
                    <p class="mt-1.5 text-[22px] font-bold leading-none text-mv-warning">{{ $nearMinStock->count() }}</p>
                </div>
                <x-app.icon name="chart" :size="16" class="mt-0.5 flex-shrink-0 text-mv-warning opacity-60" />
            </div>
            <div class="col-span-2 flex items-start justify-between gap-2 bg-mv-surface px-3.5 py-2.5 lg:col-span-1">
                <div class="min-w-0">
                    <p class="text-[11px] font-medium uppercase leading-tight tracking-wider text-mv-text-secondary">Saídas Hoje</p>
                    <p class="mt-1.5 text-[22px] font-bold leading-none text-mv-danger">{{ $todayOut }}</p>
                </div>
                <x-app.icon name="arrow-down" :size="16" class="mt-0.5 flex-shrink-0 text-mv-danger opacity-60" />
            </div>
        </div>
    </x-app.card>

    {{-- Produtos com estoque baixo (críticos) --}}
    <x-app.card class="mb-5 overflow-hidden">
        <div class="border-b border-mv-border px-4.5 py-3.5">
            <div class="flex flex-col gap-2.5 md:flex-row md:items-center md:gap-3">
                <div class="flex min-w-0 items-center gap-2 md:flex-1">
                    <span class="shrink-0 text-mv-warning"><x-app.icon name="warning" size="16" /></span>
                    <h2 class="m-0 min-w-0 text-sm font-semibold text-mv-text">Produtos com Estoque Baixo</h2>
                    <span class="shrink-0 whitespace-nowrap rounded-full bg-mv-warning-bg px-2.5 py-0.5 text-[13px] font-semibold text-mv-warning md:hidden">{{ $lowStock->count() }} {{ $lowStock->count() === 1 ? 'item' : 'itens' }}</span>
                </div>
                @if ($lowStock->isNotEmpty() && auth()->user()->can('lista-compra.view'))
                    <a href="{{ route('lista-compra.index') }}" class="flex w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-md bg-mv-accent px-3 py-2 text-xs font-medium text-white transition-opacity hover:opacity-90 md:w-auto md:py-1.5">
                        <x-app.icon name="paper" :size="13" />
                        Ver Lista de Compra
                    </a>
                @endif
                <span class="hidden shrink-0 whitespace-nowrap rounded-full bg-mv-warning-bg px-2.5 py-0.5 text-[13px] font-semibold text-mv-warning md:inline-flex">{{ $lowStock->count() }} {{ $lowStock->count() === 1 ? 'item' : 'itens' }}</span>
            </div>
        </div>
        <div class="hidden overflow-x-auto md:block" data-limit-scope>
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border">
                        @foreach (['Produto', 'Estoque Atual', 'Estoque Mínimo', 'Estoque Máximo', 'Status', 'Pedido'] as $h)
                            <th class="whitespace-nowrap px-4.5 py-2 text-left text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lowStock as $p)
                        <tr class="border-b border-mv-border{{ $loop->index >= 10 ? ' hidden' : '' }}"{{ $loop->index >= 10 ? ' data-extra' : '' }}>
                            <td class="px-4.5 py-2.5 font-medium text-mv-text">{{ $p->name }}</td>
                            <td class="px-4.5 py-2.5 font-semibold {{ $p->stock == 0 ? 'text-mv-danger' : 'text-mv-warning' }}">{{ $p->stock }} {{ $p->unit }}</td>
                            <td class="px-4.5 py-2.5 text-mv-text-secondary">{{ $p->min_stock }} {{ $p->unit }}</td>
                            <td class="px-4.5 py-2.5 text-mv-text-secondary">{{ $p->max_stock }} {{ $p->unit }}</td>
                            <td class="px-4.5 py-2.5"><x-app.stock-badge :stock="$p->stock" :min-stock="$p->min_stock" :max-stock="$p->max_stock" /></td>
                            <td class="px-4.5 py-2.5">
                                {{-- Item abaixo do mínimo sempre entra automaticamente na lista de compra. --}}
                                <x-app.order-badge :status="$orderedProductIds->contains($p->id) ? 'ordered' : 'listed'" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4.5 py-8 text-center text-[14px] text-mv-text-muted">Nenhum produto com estoque baixo.</td></tr>
                    @endforelse
                    @if ($lowStock->count() > 10)
                        <tr>
                            <td colspan="6" class="px-4.5 py-3 text-center">
                                <button type="button" data-show-all class="inline-flex items-center gap-1.5 rounded-md border border-mv-border bg-mv-surface2 px-3.5 py-2 text-[13px] font-medium text-mv-text-secondary transition-colors hover:bg-mv-surface hover:text-mv-text">
                                    <x-app.icon name="chevron-down" :size="14" class="transition-transform" />
                                    <span data-show-all-label>Exibir todos ({{ $lowStock->count() }})</span>
                                </button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Cards (mobile) --}}
        <div class="md:hidden" data-limit-scope>
            @forelse ($lowStock as $p)
                <div class="flex gap-3 border-b border-mv-border px-4 py-3.5{{ $loop->index >= 10 ? ' hidden' : '' }}"{{ $loop->index >= 10 ? ' data-extra' : '' }}>
                    <div class="w-1 flex-shrink-0 self-stretch rounded-full {{ $p->stock == 0 ? 'bg-mv-danger' : 'bg-mv-warning' }}"></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[14px] font-semibold leading-tight text-mv-text">{{ $p->name }}</p>
                            </div>
                            <x-app.stock-badge :stock="$p->stock" :min-stock="$p->min_stock" :max-stock="$p->max_stock" />
                        </div>
                        <div class="mt-2.5 grid grid-cols-3 rounded-md border border-mv-border bg-mv-surface2">
                            <div class="px-2 py-1.5 text-center">
                                <p class="text-[10px] font-medium uppercase tracking-wider text-mv-text-muted">Atual</p>
                                <p class="mt-0.5 text-[14px] font-bold {{ $p->stock == 0 ? 'text-mv-danger' : 'text-mv-warning' }}">{{ $p->stock }}</p>
                            </div>
                            <div class="border-x border-mv-border px-2 py-1.5 text-center">
                                <p class="text-[10px] font-medium uppercase tracking-wider text-mv-text-muted">Mínimo</p>
                                <p class="mt-0.5 text-[14px] font-semibold text-mv-text-secondary">{{ $p->min_stock }}</p>
                            </div>
                            <div class="px-2 py-1.5 text-center">
                                <p class="text-[10px] font-medium uppercase tracking-wider text-mv-text-muted">Máximo</p>
                                <p class="mt-0.5 text-[14px] font-semibold text-mv-text-secondary">{{ $p->max_stock }}</p>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                            <span class="text-[11px] text-mv-text-muted">Unidade: {{ $p->unit }}</span>
                            <x-app.order-badge :status="$orderedProductIds->contains($p->id) ? 'ordered' : 'listed'" />
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-[14px] text-mv-text-muted">Nenhum produto com estoque baixo.</div>
            @endforelse
            @if ($lowStock->count() > 10)
                <div class="px-4 py-3 text-center">
                    <button type="button" data-show-all class="inline-flex items-center gap-1.5 rounded-md border border-mv-border bg-mv-surface2 px-3.5 py-2 text-[13px] font-medium text-mv-text-secondary transition-colors hover:bg-mv-surface hover:text-mv-text">
                        <x-app.icon name="chevron-down" :size="14" class="transition-transform" />
                        <span data-show-all-label>Exibir todos ({{ $lowStock->count() }})</span>
                    </button>
                </div>
            @endif
        </div>
    </x-app.card>

    {{-- Produtos próximos ao estoque mínimo --}}
    <x-app.card class="mb-5 overflow-hidden">
        <div class="border-b border-mv-border px-4.5 py-3.5">
            <div class="flex flex-col gap-2.5 md:flex-row md:items-center md:gap-3">
                <div class="flex min-w-0 items-center gap-2 md:flex-1">
                    <span class="shrink-0 text-mv-warning"><x-app.icon name="chart" size="16" /></span>
                    <h2 class="m-0 min-w-0 text-sm font-semibold text-mv-text">Próximos ao Estoque Mínimo</h2>
                    <span class="shrink-0 whitespace-nowrap rounded-full bg-mv-warning-bg px-2.5 py-0.5 text-[13px] font-semibold text-mv-warning md:hidden">{{ $nearMinStock->count() }} {{ $nearMinStock->count() === 1 ? 'item' : 'itens' }}</span>
                </div>
                @if ($nearMinStock->isNotEmpty())
                    @can(['lista-compra.view', 'lista-compra.create'])
                        <a href="{{ route('lista-compra.index', ['adicionar' => 1]) }}" class="flex w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-md bg-mv-accent px-3 py-2 text-xs font-medium text-white transition-opacity hover:opacity-90 md:w-auto md:py-1.5">
                            <x-app.icon name="plus" :size="13" />
                            Adicionar à Lista
                        </a>
                    @endcan
                @endif
                <span class="hidden shrink-0 whitespace-nowrap rounded-full bg-mv-warning-bg px-2.5 py-0.5 text-[13px] font-semibold text-mv-warning md:inline-flex">{{ $nearMinStock->count() }} {{ $nearMinStock->count() === 1 ? 'item' : 'itens' }}</span>
            </div>
        </div>
        <div class="hidden overflow-x-auto md:block" data-limit-scope>
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border">
                        @foreach (['Produto', 'Estoque Atual', 'Estoque Mínimo', 'Status', 'Pedido'] as $h)
                            <th class="whitespace-nowrap px-4.5 py-2 text-left text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($nearMinStock as $p)
                        <tr class="border-b border-mv-border{{ $loop->index >= 10 ? ' hidden' : '' }}"{{ $loop->index >= 10 ? ' data-extra' : '' }}>
                            <td class="px-4.5 py-2.5 font-medium text-mv-text">{{ $p->name }}</td>
                            <td class="px-4.5 py-2.5 font-semibold text-mv-warning">{{ $p->stock }} {{ $p->unit }}</td>
                            <td class="px-4.5 py-2.5 text-mv-text-secondary">{{ $p->min_stock }} {{ $p->unit }}</td>
                            <td class="px-4.5 py-2.5"><x-app.stock-badge :stock="$p->stock" :min-stock="$p->min_stock" :max-stock="$p->max_stock" /></td>
                            <td class="px-4.5 py-2.5">
                                <x-app.order-badge :status="$orderedProductIds->contains($p->id) ? 'ordered' : ($listedProductIds->contains($p->id) ? 'listed' : 'none')" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4.5 py-8 text-center text-[14px] text-mv-text-muted">Nenhum produto próximo ao estoque mínimo.</td></tr>
                    @endforelse
                    @if ($nearMinStock->count() > 10)
                        <tr>
                            <td colspan="5" class="px-4.5 py-3 text-center">
                                <button type="button" data-show-all class="inline-flex items-center gap-1.5 rounded-md border border-mv-border bg-mv-surface2 px-3.5 py-2 text-[13px] font-medium text-mv-text-secondary transition-colors hover:bg-mv-surface hover:text-mv-text">
                                    <x-app.icon name="chevron-down" :size="14" class="transition-transform" />
                                    <span data-show-all-label>Exibir todos ({{ $nearMinStock->count() }})</span>
                                </button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Cards (mobile) --}}
        <div class="md:hidden" data-limit-scope>
            @forelse ($nearMinStock as $p)
                <div class="flex gap-3 border-b border-mv-border px-4 py-3.5{{ $loop->index >= 10 ? ' hidden' : '' }}"{{ $loop->index >= 10 ? ' data-extra' : '' }}>
                    <div class="w-1 flex-shrink-0 self-stretch rounded-full bg-mv-warning"></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[14px] font-semibold leading-tight text-mv-text">{{ $p->name }}</p>
                            </div>
                            <x-app.stock-badge :stock="$p->stock" :min-stock="$p->min_stock" :max-stock="$p->max_stock" />
                        </div>
                        <div class="mt-2.5 grid grid-cols-2 rounded-md border border-mv-border bg-mv-surface2">
                            <div class="px-2 py-1.5 text-center">
                                <p class="text-[10px] font-medium uppercase tracking-wider text-mv-text-muted">Atual</p>
                                <p class="mt-0.5 text-[14px] font-bold text-mv-warning">{{ $p->stock }}</p>
                            </div>
                            <div class="border-l border-mv-border px-2 py-1.5 text-center">
                                <p class="text-[10px] font-medium uppercase tracking-wider text-mv-text-muted">Mínimo</p>
                                <p class="mt-0.5 text-[14px] font-semibold text-mv-text-secondary">{{ $p->min_stock }}</p>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                            <span class="text-[11px] text-mv-text-muted">Unidade: {{ $p->unit }}</span>
                            <x-app.order-badge :status="$orderedProductIds->contains($p->id) ? 'ordered' : ($listedProductIds->contains($p->id) ? 'listed' : 'none')" />
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-[14px] text-mv-text-muted">Nenhum produto próximo ao estoque mínimo.</div>
            @endforelse
            @if ($nearMinStock->count() > 10)
                <div class="px-4 py-3 text-center">
                    <button type="button" data-show-all class="inline-flex items-center gap-1.5 rounded-md border border-mv-border bg-mv-surface2 px-3.5 py-2 text-[13px] font-medium text-mv-text-secondary transition-colors hover:bg-mv-surface hover:text-mv-text">
                        <x-app.icon name="chevron-down" :size="14" class="transition-transform" />
                        <span data-show-all-label>Exibir todos ({{ $nearMinStock->count() }})</span>
                    </button>
                </div>
            @endif
        </div>
    </x-app.card>

    {{-- Últimas movimentações --}}
    <x-app.card class="overflow-hidden">
        <div class="flex items-center gap-2 border-b border-mv-border px-4.5 py-3.5">
            <span class="text-mv-accent"><x-app.icon name="history" size="16" /></span>
            <h2 class="m-0 text-sm font-semibold text-mv-text">Últimas Movimentações</h2>
        </div>
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border">
                        @foreach (['Produto', 'Tipo', 'Qtd', 'Responsável', 'Data/Hora'] as $h)
                            <th class="whitespace-nowrap px-4.5 py-2 text-left text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestMovements as $m)
                        <tr class="border-b border-mv-border">
                            <td class="px-4.5 py-2.5 font-medium text-mv-text">{{ $m->product->name ?? '—' }}</td>
                            <td class="px-4.5 py-2.5"><x-app.badge :type="$m->type" /></td>
                            <td class="px-4.5 py-2.5 font-bold {{ $m->type === 'in' ? 'text-mv-success' : ($m->type === 'out' ? 'text-mv-danger' : 'text-mv-warning') }}">
                                {{ $m->type === 'in' ? '+' : ($m->type === 'out' ? '−' : '±') }}{{ $m->quantity }}
                            </td>
                            <td class="px-4.5 py-2.5 text-mv-text-secondary">{{ $m->employee->name ?? $m->user->name ?? '—' }}</td>
                            <td class="mono px-4.5 py-2.5 text-xs text-mv-text-secondary">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4.5 py-8 text-center text-[14px] text-mv-text-muted">Nenhuma movimentação registrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Cards (mobile) --}}
        <div class="md:hidden">
            @forelse ($latestMovements as $m)
                @php
                    $barColor = $m->type === 'in' ? 'bg-mv-success' : ($m->type === 'out' ? 'bg-mv-danger' : 'bg-mv-warning');
                    $qtyColor = $m->type === 'in' ? 'text-mv-success' : ($m->type === 'out' ? 'text-mv-danger' : 'text-mv-warning');
                @endphp
                <div class="flex gap-3 border-b border-mv-border px-4 py-3">
                    <div class="w-1 flex-shrink-0 self-stretch rounded-full {{ $barColor }}"></div>
                    @if ($m->product?->image)
                        <button type="button" data-image-zoom
                                data-src="{{ asset('storage/'.$m->product->image) }}"
                                data-alt="{{ $m->product->name ?? '' }}"
                                class="flex h-10 w-10 flex-shrink-0 cursor-zoom-in overflow-hidden rounded-md border border-mv-border object-cover"
                                aria-label="Ampliar imagem">
                            <img src="{{ asset('storage/'.$m->product->image) }}" alt="" class="h-full w-full object-cover">
                        </button>
                    @else
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-md border border-mv-border bg-mv-surface2">
                            <x-app.icon name="box" :size="16" class="text-mv-text-muted" />
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="min-w-0 truncate text-[14px] font-semibold leading-tight text-mv-text">{{ $m->product->name ?? '—' }}</p>
                            <span class="shrink-0 text-[15px] font-bold leading-tight {{ $qtyColor }}">
                                {{ $m->type === 'in' ? '+' : ($m->type === 'out' ? '−' : '±') }}{{ $m->quantity }}
                            </span>
                        </div>
                        <p class="mt-1 truncate text-[12px] text-mv-text-secondary">{{ $m->employee->name ?? $m->user->name ?? '—' }}</p>
                        <div class="mt-1.5 flex items-center justify-between gap-2">
                            <span class="mono text-[11px] text-mv-text-muted">{{ $m->created_at->format('d/m/Y H:i') }}</span>
                            <x-app.badge :type="$m->type" />
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-[14px] text-mv-text-muted">Nenhuma movimentação registrada.</div>
            @endforelse
        </div>
    </x-app.card>

    <script>
        document.querySelectorAll('[data-show-all]').forEach(function (btn) {
            var expanded = false;
            var label = btn.querySelector('[data-show-all-label]');
            var showLabel = label ? label.textContent : '';
            var icon = btn.querySelector('svg');
            if (icon) {
                icon.style.transformBox = 'fill-box';
                icon.style.transformOrigin = 'center';
            }

            btn.addEventListener('click', function () {
                var scope = btn.closest('[data-limit-scope]');
                if (!scope) return;
                expanded = !expanded;
                scope.querySelectorAll('[data-extra]').forEach(function (el) {
                    el.classList.toggle('hidden', !expanded);
                });
                if (label) label.textContent = expanded ? 'Ocultar' : showLabel;
                if (icon) icon.style.transform = expanded ? 'rotate(180deg)' : '';
            });
        });
    </script>
</x-app.layout>