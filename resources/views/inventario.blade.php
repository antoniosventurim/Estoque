<x-app.layout>
    <x-app.page-header
        title="Inventário"
        subtitle="Conferência física e ajuste de estoque"
        icon="clipboard"
    />

    <div class="space-y-4">

        {{-- Mensagem --}}
        @if (session('success'))
            <x-app.card class="p-4" style="border-color: color-mix(in srgb, var(--color-mv-success) 33%, transparent); background: var(--color-mv-success-bg)">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-mv-success-solid text-white">
                        <x-app.icon name="check" :size="16" />
                    </div>
                    <p class="font-semibold text-mv-success">{{ session('success') }}</p>
                </div>
            </x-app.card>
        @endif

        @if ($errors->any())
            <x-app.card class="p-4" style="border-color: color-mix(in srgb, var(--color-mv-danger) 33%, transparent); background: var(--color-mv-danger-bg)">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-mv-danger-solid text-white">
                        <x-app.icon name="warning" :size="16" />
                    </div>
                    <p class="font-semibold text-mv-danger">{{ $errors->first() }}</p>
                </div>
            </x-app.card>
        @endif

        {{-- Seleção de produto --}}
        <x-app.card class="p-5">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-mv-text-secondary">Selecionar Produto</label>
            <form method="GET" action="{{ route('inventario') }}" class="flex items-end gap-2">
                <div class="flex-1">
                    <x-app.searchable-select
                        name="product_id"
                        placeholder="Buscar produto..."
                        :selected="$selected?->id ?? ''"
                        :selected-label="$selected ? $selected->name : ''"
                        :options="$products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all()"
                    />
                </div>
                <button type="submit" class="rounded-md bg-mv-accent px-4 py-2.5 text-[14px] font-semibold text-white hover:bg-mv-accent-hover">Buscar</button>
            </form>
        </x-app.card>

        {{-- Produto selecionado --}}
        @if ($selected)
            <x-app.card class="overflow-hidden">
                <div class="flex items-center gap-4 border-b border-mv-border px-5 py-3">
                    <div class="flex h-14 w-14 flex-shrink-0 items-center justify-center overflow-hidden rounded-lg bg-mv-surface2 border border-mv-border">
                        @if ($selected->image)
                            <button type="button" data-image-zoom
                                    data-src="{{ asset('storage/'.$selected->image) }}"
                                    data-alt="{{ $selected->name }}"
                                    class="group relative flex h-full w-full cursor-zoom-in items-center justify-center"
                                    aria-label="Ampliar imagem">
                                <img src="{{ asset('storage/'.$selected->image) }}" alt="{{ $selected->name }}" class="h-full w-full object-cover">
                                <span class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover:opacity-100">
                                    <x-app.icon name="search" :size="20" class="text-white" />
                                </span>
                            </button>
                        @else
                            <x-app.icon name="box" :size="22" class="text-mv-accent-hover" />
                        @endif
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-mv-text">Conferência: {{ $selected->name }}</p>
                        <p class="mono mt-0.5 text-xs text-mv-text-secondary">Código: {{ $selected->barcode }}</p>
                    </div>
                </div>

                <div class="p-5">
                    @can('inventario.create')
                    <form method="POST" action="{{ route('inventario.register') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $selected->id }}">

                        <div class="grid grid-cols-1 gap-3 text-center sm:grid-cols-3">
                            <div class="rounded-lg border border-mv-border bg-mv-surface2 p-4">
                                <div class="flex items-center justify-between gap-3 sm:block">
                                    <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque no sistema</p>
                                    <p class="text-2xl font-bold text-mv-text sm:mt-1">{{ $selected->stock }}</p>
                                </div>
                            </div>
                            <div class="rounded-lg border border-mv-border bg-mv-surface2 p-4">
                                <div class="flex items-center justify-between gap-3 sm:block">
                                    <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Diferença (+/-)</p>
                                    <input id="adjustment" type="number" name="adjustment" value="0"
                                        class="w-24 rounded-md border border-mv-border bg-mv-bg px-2 py-2 text-center text-lg font-semibold text-mv-text outline-none sm:mt-1 sm:w-full">
                                </div>
                                <p class="mt-1 text-right text-[12px] text-mv-text-muted sm:text-center">+ sobra / - quebra</p>
                            </div>
                            <div class="rounded-lg border p-4" id="preview-box" style="background: var(--color-mv-surface2); border-color: color-mix(in srgb, var(--color-mv-border) 33%, transparent)">
                                <div class="flex items-center justify-between gap-3 sm:block">
                                    <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Novo estoque</p>
                                    <p id="preview-val" class="text-2xl font-bold text-mv-text-muted sm:mt-1">{{ $selected->stock }}</p>
                                </div>
                            </div>
                        </div>
                        <script>
                            (() => {
                                const system = {{ $selected->stock }};
                                const input = document.getElementById('adjustment');
                                const val = document.getElementById('preview-val');
                                const box = document.getElementById('preview-box');
                                const paint = () => {
                                    const adj = parseInt(input.value) || 0;
                                    const preview = Math.max(0, system + adj);
                                    val.textContent = preview;
                                    const isDanger = adj < 0, isWarn = adj > 0, isOk = adj === 0;
                                    val.className = 'text-2xl font-bold sm:mt-1 ' + (isDanger ? 'text-mv-danger' : isWarn ? 'text-mv-success' : 'text-mv-text-muted');
                                    const danger = getComputedStyle(document.documentElement).getPropertyValue('--color-mv-danger').trim();
                                    const success = getComputedStyle(document.documentElement).getPropertyValue('--color-mv-success').trim();
                                    const surface2 = getComputedStyle(document.documentElement).getPropertyValue('--color-mv-surface2').trim();
                                    const border = getComputedStyle(document.documentElement).getPropertyValue('--color-mv-border').trim();
                                    box.style.background = isDanger ? 'color-mix(in srgb, ' + danger + ' 13%, transparent)' : isWarn ? 'color-mix(in srgb, ' + success + ' 13%, transparent)' : surface2;
                                    box.style.borderColor = (isDanger ? danger : isWarn ? success : border) + '55';
                                };
                                input.addEventListener('input', paint);
                                paint();

                                const submitBtn = document.getElementById('submit-btn');
                                if (submitBtn && submitBtn.form) {
                                    submitBtn.form.addEventListener('submit', function () {
                                        submitBtn.disabled = true;
                                        submitBtn.textContent = 'Salvando...';
                                    });
                                }
                            })();
                        </script>

                        <div class="mt-5">
                            <button type="submit" id="submit-btn" class="w-full rounded-lg bg-mv-accent px-6 py-3 text-sm font-semibold text-white hover:bg-mv-accent-hover sm:w-auto">
                                Registrar Ajuste
                            </button>
                        </div>
                    </form>
                    @else
                        <div class="grid grid-cols-1 gap-3 text-center sm:grid-cols-3">
                            <div class="rounded-lg border border-mv-border bg-mv-surface2 p-4">
                                <div class="flex items-center justify-between gap-3 sm:block">
                                    <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Estoque no sistema</p>
                                    <p class="text-2xl font-bold text-mv-text sm:mt-1">{{ $selected->stock }}</p>
                                </div>
                            </div>
                            <div class="rounded-lg border border-mv-border bg-mv-surface2 p-4 sm:col-span-2">
                                <div class="flex items-center justify-between gap-3 sm:block">
                                    <p class="text-[13px] uppercase tracking-wider text-mv-text-muted">Ajuste</p>
                                    <p class="text-[14px] text-mv-text-muted sm:mt-1">Somente visualização — você não tem permissão para registrar ajustes.</p>
                                </div>
                            </div>
                        </div>
                    @endcan
                </div>
            </x-app.card>
        @endif
    </div>
</x-app.layout>