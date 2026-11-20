<x-app.layout>
    <x-app.page-header
        title="Categorias"
        subtitle="{{ $categories->total() }} categoria(s) cadastrada(s)"
        icon="tag"
    >
        <x-app.btn as="a" href="{{ route('categorias.create') }}" icon="plus">Nova Categoria</x-app.btn>
    </x-app.page-header>

    <x-app.flash />

    {{-- Filtros --}}
    <div class="mb-4 flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('categorias.index') }}" class="flex flex-1 flex-wrap items-center gap-2.5">
            <div class="relative min-w-[240px] flex-1">
                <div class="absolute left-2.5 top-1/2 -translate-y-1/2 text-mv-text-muted"><x-app.icon name="search" :size="14" /></div>
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por nome..."
                    class="w-full rounded-md border border-mv-border bg-mv-surface py-2 pl-8 pr-2.5 text-[14px] text-mv-text outline-none">
            </div>
            <x-app.btn type="submit" icon="search" variant="secondary">Filtrar</x-app.btn>
        </form>
    </div>

    {{-- Tabela --}}
    <x-app.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border bg-mv-surface2">
                        @foreach (['#', 'Nome', 'Produtos', 'Ações'] as $h)
                            <th class="whitespace-nowrap px-3.5 py-2.5 {{ $h === 'Ações' ? 'text-center' : 'text-left' }} text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $i => $c)
                        <tr class="border-b border-mv-border hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                            <td class="px-3.5 py-2.5 text-xs text-mv-text-muted">{{ $categories->firstItem() + $i }}</td>
                            <td class="px-3.5 py-2.5 font-medium text-mv-text">
                                {{ $c->name }}
                                @if ($c->requires_expiration)
                                    <span class="ml-1.5 inline-flex items-center rounded-full bg-mv-warning/15 px-2 py-0.5 text-[11px] font-medium text-mv-warning">Validade</span>
                                @endif
                            </td>
                            <td class="px-3.5 py-2.5 text-mv-text-secondary">{{ $c->products_count }}</td>
                            <td class="px-3.5 py-2.5">
                                <x-app.actions-dropdown>
                                    <x-app.actions-dropdown.item href="{{ route('categorias.edit', $c) }}" icon="edit">Editar</x-app.actions-dropdown.item>
                                    <form method="POST" action="{{ route('categorias.destroy', $c) }}" data-confirm-title="Excluir categoria" data-confirm-name="{{ $c->name }}" data-confirm-message="Os produtos vinculados deixarão de exibir esta categoria em seus cadastros." data-confirm-accept="Excluir categoria">
                                        @csrf @method('DELETE')
                                        <x-app.actions-dropdown.item type="submit" icon="trash" variant="danger">Excluir</x-app.actions-dropdown.item>
                                    </form>
                                </x-app.actions-dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3.5 py-10 text-center text-[14px] text-mv-text-muted">Nenhuma categoria encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-app.pagination :paginator="$categories" />
    </x-app.card>
</x-app.layout>
