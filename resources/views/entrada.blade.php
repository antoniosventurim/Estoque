<x-app.layout>
    <x-app.page-header
        title="Entrada de Estoque"
        subtitle="Busque o produto, confirme e registre a entrada"
        icon="arrow-up"
    />

    <div class="space-y-4">

        {{-- Sucesso --}}
        @if ($success = session('success'))
            <x-app.card id="entrada-success-card" class="p-5" style="border-color: color-mix(in srgb, var(--color-mv-success) 33%, transparent); background: var(--color-mv-success-bg)">
                <div class="mb-3 flex items-start gap-2.5">
                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-mv-success-solid text-white">
                        <x-app.icon name="check" :size="16" />
                    </div>
                    <span class="min-w-0 flex-1 text-[14px] font-semibold text-mv-success sm:text-[15px]">Entrada registrada com sucesso</span>
                    <button type="button" data-close-success="entrada-success-card" title="Fechar"
                            class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-md text-mv-text-muted transition-colors hover:bg-mv-success/15 hover:text-mv-success">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-3 sm:flex sm:flex-wrap sm:items-start sm:gap-x-8 sm:gap-y-3">
                    <div class="col-span-2 min-w-0">
                        <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Produto</p>
                        <p class="break-words text-[14px] font-medium text-mv-text sm:truncate">{{ $success['name'] }}</p>
                    </div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Quantidade adicionada</p><p class="text-[14px] font-medium text-mv-text">+{{ $success['qty'] }} un</p></div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque anterior</p><p class="text-[14px] font-medium text-mv-text">{{ $success['before'] }} un</p></div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Novo estoque</p><p class="text-[14px] font-medium text-mv-success">{{ $success['after'] }} un</p></div>
                    <div><p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque mínimo</p><p class="text-[14px] font-medium text-mv-warning">{{ $success['min_stock'] ?? 0 }} un</p></div>
                    <div class="col-span-2 sm:col-span-1"><p class="text-[14px] text-mv-text-secondary">Adicionado por: <span class="break-words font-medium text-mv-text">{{ $success['user'] ?? '' }}</span></p></div>
                    @if (! empty($success['expiration_date']))
                        <div class="col-span-2 sm:col-span-1"><p class="text-[14px] text-mv-text-secondary">Validade: <span class="font-medium text-mv-text">{{ \Illuminate\Support\Carbon::parse($success['expiration_date'])->format('d/m/Y') }}</span></p></div>
                    @endif
                </div>
            </x-app.card>
        @endif

        {{-- Erro (registro) --}}
        @if ($error = session('error'))
            <x-app.error-card title="Não foi possível registrar" :message="$error" />
        @endif

        {{-- Alerta de validade próxima --}}
        @if ($expiring->isNotEmpty())
            <x-app.card id="entrada-expiring-card" class="p-5" style="border-color: color-mix(in srgb, var(--color-mv-warning) 40%, transparent); background: var(--color-mv-warning-bg, transparent)">
                <div class="mb-3 flex items-center gap-2.5">
                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-mv-warning text-white">
                        <x-app.icon name="warning" :size="16" />
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-mv-warning">Produtos próximos do vencimento</p>
                        <p class="text-[13px] text-mv-text-muted">Itens com validade em até 30 dias (ou já vencidos)</p>
                    </div>
                </div>
                <ul class="space-y-2">
                    @foreach ($expiring as $m)
                        @php
                            $days = (int) $m->expiration_date->startOfDay()->diffInDays(now()->startOfDay(), false);
                        @endphp
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-mv-border bg-mv-surface2 px-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-medium text-mv-text">{{ $m->product?->name ?? 'Produto removido' }}</p>
                                <p class="text-[13px] text-mv-text-muted">Estoque: {{ $m->product?->stock ?? 0 }} un</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[14px] font-semibold {{ $days < 0 ? 'text-mv-danger' : ($days <= 7 ? 'text-mv-danger' : 'text-mv-warning') }}">
                                    {{ $m->expiration_date->format('d/m/Y') }}
                                </p>
                                <p class="text-[12px] {{ $days < 0 ? 'text-mv-danger' : 'text-mv-text-muted' }}">
                                    @if ($days < 0)
                                        Vencido há {{ abs($days) }} dia(s)
                                    @elseif ($days === 0)
                                        Vence hoje
                                    @else
                                        Vence em {{ $days }} dia(s)
                                    @endif
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-app.card>
        @endif

        {{-- Passo 1: Buscar produto --}}
        <x-app.card class="p-5">
            <x-app.product-name-search :route="route('entrada')" :options="$products" />
        </x-app.card>

        {{-- Passo 2: Confirmar produto --}}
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
                    <div>
                        <p class="text-[15px] font-semibold text-mv-text leading-tight">{{ $product->name }}</p>
                        <p class="text-[14px] text-mv-text-muted leading-tight">Código: <span class="mono">{{ $product->barcode }}</span> @if($product->category) · {{ $product->category->name }} @endif</p>
                    </div>
                </div>

                <div class="mb-4 grid grid-cols-3 gap-3">
                    <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                        <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque atual</p>
                        <p id="entrada-stock" data-value="{{ $product->stock }}" class="text-xl font-bold text-mv-text">{{ $product->stock }} <span class="text-[14px] font-normal text-mv-text-muted">un</span></p>
                    </div>
                    <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                        <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque mínimo</p>
                        <p class="text-xl font-bold text-mv-warning">{{ $product->min_stock ?? 0 }} <span class="text-[14px] font-normal text-mv-text-muted">un</span></p>
                    </div>
                    <div class="rounded-lg border border-mv-border bg-mv-surface2 p-3">
                        <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque máximo</p>
                        <p class="text-xl font-bold text-mv-accent">{{ $product->max_stock ?? 0 }} <span class="text-[14px] font-normal text-mv-text-muted">un</span></p>
                    </div>
                </div>

                @can('entrada.create')
                <form method="POST" action="{{ route('entrada.register') }}" id="entrada-form">
                    @csrf
                    <input type="hidden" name="barcode" value="{{ $product->barcode }}">

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="quantity" class="mb-1.5 block text-[14px] font-medium text-mv-text-secondary">Quantidade</label>
                            <input id="quantity" name="quantity" type="number" min="1" value="1" class="w-full rounded-md border border-mv-border bg-mv-surface2 px-2.5 py-2 text-center text-[15px] font-semibold text-mv-text outline-none">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[14px] font-medium text-mv-text-secondary">Novo estoque</label>
                            <input id="entrada-new-stock" type="text" value="{{ $product->stock + 1 }} un" disabled class="w-full cursor-not-allowed rounded-md border border-mv-border bg-mv-surface2/60 px-2.5 py-2 text-center text-[15px] font-semibold text-mv-success">
                        </div>
                    </div>

                    @if ($product->category?->requires_expiration)
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <x-app.searchable-select
                                name="cost_center_id"
                                label="Para qual setor? *"
                                placeholder="Buscar curso/setor..."
                                :required="true"
                                :options="$costCenters->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'sub' => ucfirst($c->type)])->values()->all()"
                            />
                            <div>
                                <label for="expiration_date" class="mb-1.5 block text-xs font-medium text-mv-text-secondary">Data de validade *</label>
                                <input
                                    id="expiration_date"
                                    name="expiration_date"
                                    type="date"
                                    required
                                    value="{{ old('expiration_date') }}"
                                    class="w-full rounded-md border border-mv-border bg-mv-surface2 px-2.5 py-2 text-[14px] text-mv-text outline-none"
                                >
                                @error('expiration_date')
                                    <p class="mt-1.5 text-[13px] text-mv-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @else
                        <div class="mt-3">
                            <x-app.searchable-select
                                name="cost_center_id"
                                label="Para qual setor? *"
                                placeholder="Buscar curso/setor..."
                                :required="true"
                                :options="$costCenters->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'sub' => ucfirst($c->type)])->values()->all()"
                            />
                        </div>
                    @endif

                    <button type="submit" class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-mv-accent py-3 text-sm font-semibold text-white hover:bg-mv-accent-hover">
                        <x-app.icon name="arrow-up" :size="16" /> Registrar Entrada
                    </button>
                </form>
                @endcan
            </x-app.card>
        @endif
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-close-success]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const card = document.getElementById(btn.dataset.closeSuccess);
                    if (!card) return;
                    card.style.transition = 'opacity 0.3s';
                    card.style.opacity = '0';
                    setTimeout(() => card.remove(), 300);
                });
            });

            const qty = document.getElementById('quantity');
            const preview = document.getElementById('entrada-new-stock');
            const current = Number(document.getElementById('entrada-stock')?.dataset.value);
            if (!qty || !preview || Number.isNaN(current)) return;

            const render = () => {
                const q = Math.max(1, Number(qty.value) || 1);
                preview.value = (current + q) + ' un';
            };
            qty.addEventListener('input', render);
            render();
        })();
    </script>
</x-app.layout>