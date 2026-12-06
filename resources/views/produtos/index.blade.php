<x-app.layout>
    <x-app.page-header
        title="Produtos"
        subtitle="{{ $products->total() }} produto(s) cadastrado(s)"
        icon="box"
    >
        @can('produtos.create')
            <x-app.btn as="a" href="{{ route('produtos.create') }}" icon="plus">Novo Produto</x-app.btn>
        @endcan
    </x-app.page-header>

    <x-app.flash />

    {{-- Filtros --}}
    <div class="mb-4 flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('produtos.index') }}" class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="relative w-full sm:min-w-[240px] sm:flex-1">
                <div class="absolute left-2.5 top-1/2 -translate-y-1/2 text-mv-text-muted"><x-app.icon name="search" :size="14" /></div>
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por nome..."
                    class="w-full rounded-md border border-mv-border bg-mv-surface py-2 pl-8 pr-2.5 text-[14px] text-mv-text outline-none focus:border-mv-accent dark:focus:border-blue-600">
            </div>
            <div class="grid grid-cols-2 gap-2.5 sm:contents">
                <div class="relative sm:w-[180px]">
                    <x-app.searchable-select
                        name="status"
                        placeholder="Status"
                        :selected="$status"
                        :selected-label="$status === 'ativo' ? 'Ativo' : ($status === 'inativo' ? 'Inativo' : '')"
                        :options="collect([['id' => 'ativo', 'name' => 'Ativo', 'sub' => ''], ['id' => 'inativo', 'name' => 'Inativo', 'sub' => '']])->values()->all()"
                    />
                </div>
                <div class="relative sm:w-[180px]">
                    <x-app.searchable-select
                        name="category"
                        placeholder="Categoria"
                        :selected="$categoryId"
                        :selected-label="$categoryId !== '' ? ($categories->firstWhere('id', (int) $categoryId)->name ?? '') : ''"
                        :options="$categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'sub' => ''])->values()->all()"
                    />
                </div>
            </div>
            <x-app.btn type="submit" icon="search" variant="secondary" class="w-full justify-center sm:w-auto">Filtrar</x-app.btn>
        </form>
    </div>

    {{-- Tabela --}}
    @php $canBulk = auth()->user()->can('produtos.delete'); @endphp
    <x-app.card class="overflow-hidden">
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border bg-mv-surface2">
                        @foreach (($canBulk ? ['#', '', 'Nome', 'Categoria', 'Estoque', 'Mínimo', 'Máximo', 'Ativo', 'Status', 'Ações'] : ['', 'Nome', 'Categoria', 'Estoque', 'Mínimo', 'Máximo', 'Ativo', 'Status', 'Ações']) as $h)
                            <th class="whitespace-nowrap px-3.5 py-2.5 {{ $h === 'Ações' ? 'text-center' : 'text-left' }} text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">
                                @if ($h === '#')
                                    <x-bladewind::checkbox name="select_all" title="Selecionar todos" class="select-all-check" add_clearing="false" />
                                @else
                                    {{ $h }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $i => $p)
                        <tr class="border-b border-mv-border hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                            @if ($canBulk)
                                <td class="px-3.5 py-2.5"><x-bladewind::checkbox name="ids[]" :value="$p->id" class="row-checkbox" add_clearing="false" /></td>
                            @endif
                            <td class="px-3.5 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center overflow-hidden rounded-md bg-mv-surface2 border border-mv-border">
                                        @if($p->image)
                                            <button type="button" data-image-zoom data-src="{{ asset('storage/'.$p->image) }}" data-alt="{{ $p->name }}" class="flex h-full w-full cursor-zoom-in items-center justify-center" aria-label="Ampliar imagem">
                                                <img src="{{ asset('storage/'.$p->image) }}" alt="{{ $p->name }}" class="h-full w-full object-cover">
                                            </button>
                                        @else
                                            <x-app.icon name="box" :size="15" class="text-mv-text-muted" />
                                        @endif
                                    </div>
                                    @if($p->barcode)<span class="mono text-xs text-mv-text-secondary whitespace-nowrap">{{ $p->barcode }}</span>@endif
                                </div>
                            </td>
                            <td class="px-3.5 py-2.5 font-medium text-mv-text">
                                <a href="{{ route('produtos.show', $p) }}" class="hover:text-mv-accent hover:underline">{{ $p->name }}</a>
                            </td>
                            <td class="px-3.5 py-2.5 text-mv-text-secondary">{{ $p->category->name ?? '—' }}</td>
                            <td class="px-3.5 py-2.5 font-semibold {{ $p->stock <= $p->min_stock ? 'text-mv-danger' : ($p->stock <= $p->min_stock * 1.5 ? 'text-mv-warning' : 'text-mv-text') }}">{{ $p->stock }} {{ $p->unit }}</td>
                            <td class="px-3.5 py-2.5 text-mv-text-secondary">{{ $p->min_stock }} {{ $p->unit }}</td>
                            <td class="px-3.5 py-2.5 text-mv-text-secondary">{{ $p->max_stock }} {{ $p->unit }}</td>
                            <td class="px-3.5 py-2.5">
                                @if ($p->is_active)
                                    <span class="inline-block whitespace-nowrap rounded px-1.5 py-0.5 text-[13px] font-medium bg-mv-success-bg text-mv-success dark:text-white">Ativo</span>
                                @else
                                    <span class="inline-block whitespace-nowrap rounded px-1.5 py-0.5 text-[13px] font-medium bg-mv-danger-light text-white">Inativo</span>
                                @endif
                            </td>
                            <td class="px-3.5 py-2.5"><x-app.stock-badge :stock="$p->stock" :min-stock="$p->min_stock" :max-stock="$p->max_stock" /></td>
                            <td class="px-3.5 py-2.5">
                                <x-app.actions-dropdown>
                                    <x-app.actions-dropdown.item href="{{ route('produtos.show', $p) }}" icon="search">Ver</x-app.actions-dropdown.item>
                                    @can('produtos.edit')
                                        <x-app.actions-dropdown.item href="{{ route('produtos.edit', $p) }}" icon="edit">Editar</x-app.actions-dropdown.item>
                                    @endcan
                                    @can('produtos.delete')
                                        <form method="POST" action="{{ route('produtos.destroy', $p) }}" data-confirm-title="Excluir produto" data-confirm-name="{{ $p->name }}" data-confirm-message="O produto será removido do estoque, junto com seu saldo atual e o histórico de movimentações deixará de aparecer nas listagens." data-confirm-accept="Excluir produto">
                                            @csrf @method('DELETE')
                                            <x-app.actions-dropdown.item type="submit" icon="trash" variant="danger">Excluir</x-app.actions-dropdown.item>
                                        </form>
                                    @endcan
                                </x-app.actions-dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canBulk ? 10 : 9 }}" class="px-3.5 py-10 text-center text-[14px] text-mv-text-muted">Nenhum produto encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Cards (mobile) --}}
        <div class="md:hidden">
            @forelse ($products as $i => $p)
                <div class="flex gap-3 border-b border-mv-border px-4 py-3.5">
                    <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center overflow-hidden rounded-md border border-mv-border bg-mv-surface2">
                        @if ($p->image)
                            <button type="button" data-image-zoom data-src="{{ asset('storage/'.$p->image) }}" data-alt="{{ $p->name }}" class="flex h-full w-full cursor-zoom-in items-center justify-center" aria-label="Ampliar imagem">
                                <img src="{{ asset('storage/'.$p->image) }}" alt="{{ $p->name }}" class="h-full w-full object-cover">
                            </button>
                        @else
                            <x-app.icon name="box" :size="18" class="text-mv-text-muted" />
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('produtos.show', $p) }}" class="text-[14px] font-medium text-mv-text hover:text-mv-accent hover:underline">{{ $p->name }}</a>
                            <div class="shrink-0">
                                <x-app.actions-dropdown>
                                    <x-app.actions-dropdown.item href="{{ route('produtos.show', $p) }}" icon="search">Ver</x-app.actions-dropdown.item>
                                    @can('produtos.edit')
                                        <x-app.actions-dropdown.item href="{{ route('produtos.edit', $p) }}" icon="edit">Editar</x-app.actions-dropdown.item>
                                    @endcan
                                    @can('produtos.delete')
                                        <form method="POST" action="{{ route('produtos.destroy', $p) }}" data-confirm-title="Excluir produto" data-confirm-name="{{ $p->name }}" data-confirm-message="O produto será removido do estoque, junto com seu saldo atual e o histórico de movimentações deixará de aparecer nas listagens." data-confirm-accept="Excluir produto">
                                            @csrf @method('DELETE')
                                            <x-app.actions-dropdown.item type="submit" icon="trash" variant="danger">Excluir</x-app.actions-dropdown.item>
                                        </form>
                                    @endcan
                                </x-app.actions-dropdown>
                            </div>
                        </div>
                        <p class="mt-0.5 text-[12px] text-mv-text-secondary">{{ $p->category->name ?? '—' }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-mv-text-muted">
                            <span>Estoque: <b class="{{ $p->stock <= $p->min_stock ? 'text-mv-danger' : ($p->stock <= $p->min_stock * 1.5 ? 'text-mv-warning' : 'text-mv-text') }}">{{ $p->stock }} {{ $p->unit }}</b></span>
                            <span>Mín: {{ $p->min_stock }} {{ $p->unit }}</span>
                            <span>Máx: {{ $p->max_stock }} {{ $p->unit }}</span>
                            @if ($p->is_active)
                                <span class="inline-block whitespace-nowrap rounded bg-mv-success-bg px-1.5 py-0.5 font-medium text-mv-success dark:text-white">Ativo</span>
                            @else
                                <span class="inline-block whitespace-nowrap rounded bg-mv-danger-light px-1.5 py-0.5 font-medium text-white">Inativo</span>
                            @endif
                            <x-app.stock-badge :stock="$p->stock" :min-stock="$p->min_stock" :max-stock="$p->max_stock" />
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-[14px] text-mv-text-muted">Nenhum produto encontrado.</div>
            @endforelse
        </div>

        @can('produtos.delete')
            <form method="POST" action="{{ route('produtos.bulkDestroy') }}" id="bulk-products">
                @csrf
                <div id="bulk-bar" class="hidden items-center justify-end gap-3 border-t border-mv-border px-4 py-3">
                    <span id="selected-count" class="text-xs text-mv-text-muted">0 selecionado(s)</span>
                    <x-app.btn type="submit" size="sm" variant="danger" icon="trash" onclick="return confirmBulkDelete()">Excluir selecionados</x-app.btn>
                </div>
            </form>
        @endcan

        <x-app.pagination :paginator="$products" />
    </x-app.card>

    <script>
        (function () {
            const selectAll = document.querySelector('.select-all-check');
            const boxes = Array.from(document.querySelectorAll('.row-checkbox'));
            boxes.forEach(b => b.setAttribute('form', 'bulk-products'));
            const count = document.getElementById('selected-count');
            const bar = document.getElementById('bulk-bar');
            const update = () => {
                const n = boxes.filter(b => b.checked).length;
                if (count) count.textContent = n + ' selecionado(s)';
                if (bar) bar.classList.toggle('hidden', n === 0);
                if (bar) bar.classList.toggle('flex', n > 0);
            };

            if (selectAll) {
                selectAll.addEventListener('change', () => {
                    boxes.forEach(b => b.checked = selectAll.checked);
                    update();
                });
            }
            boxes.forEach(b => b.addEventListener('change', update));

            window.confirmBulkDelete = () => {
                const n = boxes.filter(b => b.checked).length;
                if (n === 0) return false;
                const form = document.getElementById('bulk-products');
                form.setAttribute('data-confirm-title', 'Excluir produtos');
                form.setAttribute('data-confirm-name', n + ' produto(s) selecionado(s)');
                form.setAttribute('data-confirm-message', 'Os produtos selecionados, seus saldos e o histórico de movimentações serão removidos do sistema.');
                form.setAttribute('data-confirm-accept', 'Excluir produtos');
                return true;
            };

            update();
        })();
    </script>
</x-app.layout>