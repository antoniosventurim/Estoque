<x-app.layout>
    <x-app.page-header
        title="{{ $product->name }}"
        subtitle="{{ $product->barcode ? 'Código: '.$product->barcode : 'Detalhes do produto' }}"
        icon="box"
    >
        <x-slot:badge>
            <x-app.stock-badge :stock="$product->stock" :min-stock="$product->min_stock" :max-stock="$product->max_stock" />
            @if ($product->is_active)
                <span class="rounded-full bg-mv-success-bg px-2 py-0.5 text-[13px] font-medium text-mv-success dark:text-white">Ativo</span>
            @else
                <span class="rounded-full bg-mv-surface2 px-2 py-0.5 text-[13px] font-medium text-mv-text-muted">Inativo</span>
            @endif
        </x-slot:badge>
        <x-app.btn as="a" href="{{ route('produtos.index') }}" variant="back">Voltar</x-app.btn>
        @can('produtos.edit')
            <x-app.btn as="a" href="{{ route('produtos.edit', $product) }}" variant="secondary" icon="edit">Editar</x-app.btn>
        @endcan
    </x-app.page-header>

    <x-app.flash />
    <x-app.errors />

    <x-app.card class="mb-5 p-4 sm:p-5 lg:p-6">
        <div class="flex flex-col gap-6 sm:flex-row sm:gap-10 lg:gap-14">
            {{-- Visual: empilhado no mobile (centralizado), lateral no desktop --}}
            <div class="flex flex-row items-center justify-center gap-4 sm:w-40 sm:flex-col sm:justify-start sm:gap-3.5 lg:w-48">
                <x-app.image-preview
                    src="{{ $product->image ? asset('storage/'.$product->image) : null }}"
                    alt="{{ $product->name }}"
                    class="h-24 w-24 flex-shrink-0 sm:h-36 sm:w-36 lg:h-44 lg:w-44"
                >
                    <span class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-mv-text-muted">
                        <x-app.icon name="box" :size="30" />
                        <span class="text-[12px]">Sem imagem</span>
                    </span>
                </x-app.image-preview>
            </div>

            {{-- Informações --}}
            <div class="min-w-0 flex-1">
                @php
                    $margin = (int) \App\Models\Setting::get('alerta_estoque_acima_minimo', 30);
                    $warnThreshold = $product->min_stock * (1 + $margin / 100);
                    $stockColor = $product->stock == 0 || $product->stock <= $product->min_stock
                        ? 'text-mv-danger'
                        : ($product->stock <= $warnThreshold ? 'text-mv-warning' : 'text-mv-success');
                @endphp
                <div class="grid grid-cols-2 gap-x-6 gap-y-4 text-[14px] sm:gap-x-8 sm:grid-cols-3 lg:gap-x-10 lg:gap-y-5">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-mv-text-secondary">Estoque atual</p>
                        <p class="mt-1.5 text-2xl font-bold leading-none {{ $stockColor }}">{{ $product->stock }} <span class="text-[13px] font-normal text-mv-text-muted">{{ $product->unit }}</span></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-mv-text-secondary">Estoque mínimo</p>
                        <p class="mt-1.5 text-mv-text">{{ $product->min_stock }} {{ $product->unit }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-mv-text-secondary">Estoque máximo</p>
                        <p class="mt-1.5 text-mv-text">{{ $product->max_stock }} {{ $product->unit }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-mv-text-secondary">Categoria</p>
                        <p class="mt-1 truncate text-mv-text">{{ $product->category->name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-mv-text-secondary">Unidade</p>
                        <p class="mt-1 truncate text-mv-text">{{ $product->unitModel->name ?? $product->unit ?? '—' }}@if ($product->unit) <span class="text-mv-text-muted">({{ $product->unit }})</span>@endif</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-mv-text-secondary">Cadastrado em</p>
                        <p class="mt-1 text-mv-text">{{ $product->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                </div>

                @if ($product->note)
                    <div class="mt-4 border-t border-mv-border pt-4 lg:mt-5 lg:pt-5">
                        <p class="text-xs font-medium uppercase tracking-wider text-mv-text-secondary">Observação</p>
                        <p class="mt-1 whitespace-pre-line text-[14px] text-mv-text">{{ $product->note }}</p>
                    </div>
                @endif
            </div>
        </div>
    </x-app.card>

    {{-- Lotes (somente categorias com exigência de validade — Alimentos) --}}
    @if ($product->category?->requires_expiration)
    <x-app.card class="mb-5 overflow-hidden">
        <div class="border-b border-mv-border px-4 py-3.5 sm:px-5 lg:px-6 lg:py-4">
            <div class="flex items-center gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-mv-text-muted">Lotes</h3>
                <span class="rounded-full bg-mv-surface2 px-2 py-0.5 text-[12px] font-semibold text-mv-text-secondary">{{ $product->batches->count() }} {{ $product->batches->count() === 1 ? 'lote' : 'lotes' }}</span>
            </div>
            @if ($product->category?->requires_expiration && auth()->user()->can('entrada.create'))
                <div class="mt-2.5">
                    <x-app.btn type="button" data-open-batch icon="plus" class="w-full justify-center sm:w-auto">Adicionar lote</x-app.btn>
                </div>
            @endif
        </div>
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border bg-mv-surface2">
                        @foreach (['Lote', 'Validade', 'Quantidade recebida', 'Saldo', 'Recebido em'] as $h)
                            <th class="whitespace-nowrap px-3 py-2.5 text-left text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary sm:px-4 lg:px-5 lg:py-3">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($product->batches as $batch)
                        <tr class="border-b border-mv-border hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                            <td class="px-3 py-2.5 font-medium text-mv-text sm:px-4 lg:px-5">#{{ $batch->id }}</td>
                            <td class="px-3 py-2.5 sm:px-4 lg:px-5">
                                <span class="inline-flex items-center rounded-full {{ $batch->expiration_date->isPast() ? 'bg-mv-danger-light text-white' : ($batch->expiration_date->lte(now()->addDays(30)) ? 'bg-mv-warning/15 text-mv-warning' : 'bg-mv-surface2 text-mv-text-secondary') }} px-2 py-0.5 text-[13px] font-medium">
                                    {{ $batch->expiration_date->format('d/m/Y') }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-mv-text-secondary sm:px-4 lg:px-5">{{ $batch->quantity }} {{ $product->unit }}</td>
                            <td class="px-3 py-2.5 font-semibold {{ $batch->remaining <= 0 ? 'text-mv-text-muted' : 'text-mv-text' }} sm:px-4 lg:px-5">{{ $batch->remaining }} {{ $product->unit }}</td>
                            <td class="px-3 py-2.5 text-mv-text-muted sm:px-4 lg:px-5">{{ $batch->received_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-8 text-center text-[14px] text-mv-text-muted sm:px-4 lg:px-5">Nenhum lote registrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="md:hidden">
            @forelse ($product->batches as $batch)
                <div class="border-b border-mv-border px-4 py-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[14px] font-semibold leading-tight text-mv-text">#{{ $batch->id }}</p>
                            <p class="mt-0.5 text-[12px] text-mv-text-muted">Recebido em {{ $batch->received_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full {{ $batch->expiration_date->isPast() ? 'bg-mv-danger-light text-white' : ($batch->expiration_date->lte(now()->addDays(30)) ? 'bg-mv-warning/15 text-mv-warning' : 'bg-mv-surface2 text-mv-text-secondary') }} px-2 py-0.5 text-[12px] font-medium">
                            {{ $batch->expiration_date->format('d/m/Y') }}
                        </span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[12px]">
                        <span class="text-mv-text-muted">Recebido: <b class="font-semibold text-mv-text-secondary">{{ $batch->quantity }} {{ $product->unit }}</b></span>
                        <span class="text-mv-text-muted">Saldo: <b class="font-semibold {{ $batch->remaining <= 0 ? 'text-mv-text-muted' : 'text-mv-text' }}">{{ $batch->remaining }} {{ $product->unit }}</b></span>
                    </div>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-[14px] text-mv-text-muted">Nenhum lote registrado.</p>
            @endforelse
        </div>
    </x-app.card>
    @endif

    {{-- Modal: Adicionar lote --}}
    @if ($product->category?->requires_expiration && auth()->user()->can('entrada.create'))
        <div id="batch-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
            <div class="w-full max-w-md rounded-lg border border-mv-border bg-mv-surface shadow-2xl">
                <div class="border-b border-mv-border px-5 py-4">
                    <h3 class="m-0 text-[15px] font-semibold text-mv-text">Adicionar lote — {{ $product->name }}</h3>
                    <p class="mt-1 text-[14px] text-mv-text-secondary">Informe a quantidade recebida e a validade deste lote.</p>
                </div>
                <form method="POST" action="{{ route('produtos.storeBatch', $product) }}">
                    @csrf
                    <div class="flex flex-col gap-4 px-5 py-4">
                        <x-app.input label="Quantidade recebida *" name="quantity" type="number" :value="old('quantity')" min="1" required />
                        <x-app.input label="Data de validade *" name="expiration_date" type="date" :value="old('expiration_date')" required />
                    </div>
                    <div class="flex justify-end gap-2 border-t border-mv-border px-5 py-3">
                        <button type="button" data-close-batch class="rounded-md px-3 py-1.5 text-[14px] text-mv-text-secondary hover:text-mv-text">Cancelar</button>
                        <button type="submit" class="rounded-md bg-mv-accent px-4 py-2 text-[14px] font-medium text-white transition-opacity hover:opacity-90">Adicionar lote</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            (function () {
                const modal = document.getElementById('batch-modal');
                if (!modal) return;
                const open = () => { modal.classList.remove('hidden'); modal.classList.add('flex'); };
                const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };
                document.querySelectorAll('[data-open-batch]').forEach(btn => btn.addEventListener('click', open));
                modal.querySelectorAll('[data-close-batch]').forEach(btn => btn.addEventListener('click', close));
                modal.addEventListener('click', e => { if (e.target === modal) close(); });
                @if ($errors->any()) open(); @endif
            })();
        </script>
    @endif

    {{-- Últimas movimentações --}}
    <x-app.card class="overflow-hidden">
        <div class="border-b border-mv-border px-4 py-3.5 sm:px-5 lg:px-6 lg:py-4">
            <div class="flex items-center gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-mv-text-muted">Últimas Movimentações</h3>
                <span class="shrink-0 rounded-full bg-mv-surface2 px-2 py-0.5 text-[12px] font-semibold text-mv-text-secondary">{{ $recentMovements->count() }} {{ $recentMovements->count() === 1 ? 'movimentação' : 'movimentações' }}</span>
                <a href="{{ route('movimentacoes', ['q' => $product->name]) }}" class="ml-auto shrink-0 text-[13px] text-mv-accent hover:underline">Ver todas</a>
            </div>
        </div>
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border bg-mv-surface2">
                        @foreach (['Tipo', 'Qtd', 'Est. Anterior', 'Est. Atual', 'Responsável', 'Data/Hora'] as $h)
                            <th class="whitespace-nowrap px-3 py-2.5 text-left text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary sm:px-4 lg:px-5 lg:py-3">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentMovements as $m)
                        <tr class="border-b border-mv-border hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                            <td class="px-3 py-2.5 sm:px-4 lg:px-5">
                                @if ($m->type === 'in')
                                    <span class="rounded bg-mv-success-bg px-1.5 py-0.5 text-[13px] font-medium text-mv-success dark:text-white">Entrada</span>
                                @elseif ($m->type === 'out')
                                    <span class="rounded bg-mv-danger-light px-1.5 py-0.5 text-[13px] font-medium text-white">Saída</span>
                                @else
                                    <span class="rounded bg-mv-warning-bg px-1.5 py-0.5 text-[13px] font-medium text-mv-warning">Ajuste</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 font-semibold text-mv-text sm:px-4 lg:px-5">{{ $m->quantity }}</td>
                            <td class="px-3 py-2.5 text-mv-text-secondary sm:px-4 lg:px-5">{{ $m->stock_before }}</td>
                            <td class="px-3 py-2.5 text-mv-text-secondary sm:px-4 lg:px-5">{{ $m->stock_after }}</td>
                            <td class="px-3 py-2.5 text-mv-text-secondary sm:px-4 lg:px-5">{{ $m->employee->name ?? $m->user->name ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-mv-text-muted sm:px-4 lg:px-5">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-[14px] text-mv-text-muted sm:px-4 lg:px-5">Nenhuma movimentação registrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="md:hidden">
            @forelse ($recentMovements as $m)
                <div class="border-b border-mv-border px-4 py-3">
                    <div class="flex items-center justify-between gap-2">
                        @if ($m->type === 'in')
                            <span class="rounded bg-mv-success-bg px-1.5 py-0.5 text-[13px] font-medium text-mv-success dark:text-white">Entrada</span>
                        @elseif ($m->type === 'out')
                            <span class="rounded bg-mv-danger-light px-1.5 py-0.5 text-[13px] font-medium text-white">Saída</span>
                        @else
                            <span class="rounded bg-mv-warning-bg px-1.5 py-0.5 text-[13px] font-medium text-mv-warning">Ajuste</span>
                        @endif
                        <span class="text-[15px] font-bold leading-none {{ $m->type === 'out' ? 'text-mv-danger' : ($m->type === 'in' ? 'text-mv-success' : 'text-mv-warning') }}">
                            {{ $m->type === 'in' ? '+' : ($m->type === 'out' ? '−' : '±') }}{{ $m->quantity }}
                        </span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[12px]">
                        <span class="text-mv-text-muted">Anterior: <b class="text-mv-text-secondary">{{ $m->stock_before }}</b></span>
                        <span class="text-mv-text-muted">Atual: <b class="font-semibold text-mv-text">{{ $m->stock_after }}</b></span>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between gap-2 text-[12px]">
                        <span class="truncate text-mv-text-secondary">{{ $m->employee->name ?? $m->user->name ?? '—' }}</span>
                        <span class="mono shrink-0 text-mv-text-muted">{{ $m->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-[14px] text-mv-text-muted">Nenhuma movimentação registrada.</p>
            @endforelse
        </div>
    </x-app.card>
</x-app.layout>
