<x-app.layout>
    <x-app.page-header
        title="{{ $product ? 'Editar Produto' : 'Novo Produto' }}"
        subtitle="{{ $product ? $product->name : 'Cadastre um novo item no estoque' }}"
        icon="box"
    >
        <x-app.btn as="a" href="{{ route('produtos.index') }}" variant="back">Voltar</x-app.btn>
    </x-app.page-header>

    <x-app.errors />

    <x-app.card class="-mx-4 p-5 sm:-mx-6">
        <form method="POST" action="{{ $product ? route('produtos.update', $product) : route('produtos.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($product)@method('PUT')@endif

            {{-- Seção: Informações do Produto --}}
            <div class="mb-5">
                <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-mv-text-muted">Informações do Produto</h3>
                <div id="product-info-grid" class="grid grid-cols-1 gap-4 {{ $showExpiration ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
                    <div id="product-name-field" class="{{ $showExpiration ? 'sm:col-span-3' : 'sm:col-span-2' }}">
                        <x-app.input label="Nome *" name="name" value="{{ old('name', $product->name ?? '') }}" placeholder="Nome do produto" required />
                    </div>
                    <x-app.searchable-select
                        label="Categoria *"
                        name="category_id"
                        placeholder="Buscar categoria..."
                        required
                        :selected="old('category_id', $product->category_id ?? '')"
                        :selected-label="old('category_id', $product->category_id ?? '') ? ($categories->firstWhere('id', old('category_id', $product->category_id))->name ?? '') : ''"
                        :options="$categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'sub' => $c->requires_expiration ? 'Exige validade' : 'Categoria'])->values()->all()"
                    />
                    <x-app.searchable-select
                        label="Unidade de medida *"
                        name="unit"
                        placeholder="Buscar unidade..."
                        required
                        :selected="old('unit', $product->unit ?? '')"
                        :selected-label="old('unit', $product->unit ?? '') ? ($units->firstWhere('abbreviation', old('unit', $product->unit))->name ?? '') : ''"
                        :options="$units->map(fn ($u) => ['id' => $u->abbreviation, 'name' => $u->name, 'sub' => $u->abbreviation])->values()->all()"
                    />
                    <div id="expiration-date-field" class="{{ $showExpiration ? '' : 'hidden' }}">
                        <label for="expiration_date" class="mb-1.5 block text-xs font-medium text-mv-text-secondary">Data de validade *</label>
                        <input
                            id="expiration_date"
                            name="expiration_date"
                            type="date"
                            {{ $showExpiration ? 'required' : '' }}
                            value="{{ old('expiration_date', $product?->expiration_date?->toDateString() ?? '') }}"
                            class="w-full rounded-md border border-mv-border bg-mv-surface2 px-2.5 py-2.5 text-[14px] text-mv-text outline-none transition-colors focus:border-mv-border"
                        >
                        @error('expiration_date')
                            <p class="mt-1.5 text-[13px] text-mv-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <div id="product-note-field" class="{{ $showExpiration ? 'sm:col-span-3' : 'sm:col-span-2' }}">
                        <label for="note" class="mb-1.5 block text-xs font-medium text-mv-text-secondary">Observação</label>
                        <textarea id="note" name="note" rows="2" maxlength="500" placeholder="Anotações sobre o produto..."
                            class="w-full rounded-md border border-mv-border bg-mv-surface2 px-2.5 py-2.5 text-[14px] text-mv-text outline-none transition-colors focus:border-mv-border">{{ old('note', $product->note ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Seção: Estoque --}}
            <div class="mb-5">
                <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-mv-text-muted">Controle de Estoque</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="flex-1">
                        @if ($product)
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-mv-text-secondary">Estoque atual</label>
                                <div class="w-full rounded-md border border-mv-border bg-mv-surface2 px-2.5 py-2.5 text-[14px] font-semibold text-mv-text-secondary cursor-not-allowed">{{ $product->stock }}</div>
                                <p class="mt-1 text-[12px] text-mv-text-muted">Utilize o Inventário para ajustar o estoque.</p>
                                <input type="hidden" name="stock" value="{{ $product->stock }}">
                            </div>
                        @else
                            <x-app.input label="Estoque atual" name="stock" type="number" min="0" value="{{ old('stock', 0) }}" />
                        @endif
                    </div>
                    <div class="flex-1">
                        <x-app.input label="Estoque mínimo" name="min_stock" type="number" min="0" value="{{ old('min_stock', $product->min_stock ?? 0) }}" />
                    </div>
                    <div class="flex-1">
                        <x-app.input label="Estoque máximo" name="max_stock" type="number" min="0" value="{{ old('max_stock', $product->max_stock ?? 0) }}" />
                    </div>
                </div>
            </div>

            {{-- Seção: Imagem + Código de Barras --}}
            <div class="mb-5 flex flex-wrap gap-6">
                {{-- Imagem --}}
                <div class="flex-1 min-w-[280px]">
                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-mv-text-muted">Imagem do Produto</h3>
                    <div class="flex items-start gap-4">
                        <div class="flex h-24 w-24 flex-shrink-0 items-center justify-center overflow-hidden rounded-lg border border-mv-border bg-mv-surface2">
                            @if ($product?->image)
                                <button type="button" data-image-zoom data-src="{{ asset('storage/'.$product->image) }}" data-alt="{{ $product->name }}" class="group relative flex h-full w-full cursor-zoom-in items-center justify-center" aria-label="Ampliar imagem">
                                    <img id="product-image-preview" src="{{ asset('storage/'.$product->image) }}" alt="Pré-visualização" class="h-full w-full object-cover">
                                    <span class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover:opacity-100">
                                        <x-app.icon name="search" :size="22" class="text-white" />
                                    </span>
                                </button>
                            @else
                                <span id="product-image-preview" class="flex h-full w-full items-center justify-center text-mv-text-muted">
                                    <x-app.icon name="box" :size="26" />
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-col gap-2 pt-1">
                            <label class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-md border border-mv-border bg-mv-surface2 px-3 py-2 text-[14px] text-mv-text-secondary transition-colors hover:border-mv-border-hover hover:text-mv-text">
                                <x-app.icon name="search" :size="14" />
                                Escolher imagem
                                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden">
                            </label>
                            @if ($product?->image)
                                <button type="button" id="remove-image" class="w-fit rounded-md px-3 py-1.5 text-left text-[14px] text-mv-danger hover:bg-mv-danger-bg">Remover imagem</button>
                            @endif
                            <p class="text-[14px] text-mv-text-muted">JPG, PNG, WEBP ou GIF · máx. 2 MB</p>
                        </div>
                    </div>
                    <input type="hidden" name="remove_image" value="0" id="remove-image-flag">
                </div>

                {{-- Código de Barras --}}
                @if ($product?->barcode)
                    <div class="flex-1 min-w-[200px]">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-mv-text-muted">Código de Barras</h3>
                        <div class="inline-flex flex-col items-center gap-1.5 rounded-lg border border-mv-border bg-mv-surface2 p-4">
                            <img src="{{ route('produtos.barcode', $product) }}" alt="Código de barras" class="h-[50px]">
                            <span class="mono text-xs text-mv-text-secondary">{{ $product->barcode }}</span>
                        </div>
                        <input type="hidden" name="barcode" value="{{ $product->barcode }}">
                    </div>
                @endif
            </div>

            {{-- Status --}}
            <div class="mb-5">
                <x-bladewind::checkbox
                    name="is_active"
                    value="1"
                    label="Produto ativo"
                    color="blue"
                    add_clearing="false"
                    :checked="(bool) old('is_active', $product->is_active ?? true)"
                />
            </div>

            {{-- Botões --}}
            <div class="flex gap-2 border-t border-mv-border pt-4">
                <x-app.btn type="submit" icon="check" id="submit-btn">{{ $product ? 'Salvar alterações' : 'Cadastrar Produto' }}</x-app.btn>
                <x-app.btn as="a" href="{{ route('produtos.index') }}" variant="ghost">Cancelar</x-app.btn>
            </div>
        </form>
    </x-app.card>

    <script>
        (function () {
            const form = document.querySelector('form');
            const submitBtn = document.getElementById('submit-btn');
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Salvando...';
                });
            }

            const categoryRequires = @json($categories->mapWithKeys(fn ($c) => [(string) $c->id => (bool) $c->requires_expiration]));
            const expirationField = document.getElementById('expiration-date-field');
            const expirationInput = document.getElementById('expiration_date');
            const categoryHidden = document.querySelector('input[name="category_id"]');
            const infoGrid = document.getElementById('product-info-grid');
            const nameField = document.getElementById('product-name-field');
            const noteField = document.getElementById('product-note-field');

            const toggleExpirationField = () => {
                if (!expirationField || !expirationInput || !categoryHidden) return;
                const requires = !!categoryRequires[String(categoryHidden.value)];
                expirationField.classList.toggle('hidden', !requires);
                if (requires) {
                    expirationInput.setAttribute('required', 'required');
                } else {
                    expirationInput.removeAttribute('required');
                    expirationInput.value = '';
                }

                if (infoGrid) {
                    infoGrid.classList.toggle('sm:grid-cols-3', requires);
                    infoGrid.classList.toggle('sm:grid-cols-2', !requires);
                }
                if (nameField) {
                    nameField.classList.toggle('sm:col-span-3', requires);
                    nameField.classList.toggle('sm:col-span-2', !requires);
                }
                if (noteField) {
                    noteField.classList.toggle('sm:col-span-3', requires);
                    noteField.classList.toggle('sm:col-span-2', !requires);
                }
            };

            document.addEventListener('searchable:select', (e) => {
                const target = e.target;
                if (target && target.contains && target.contains(categoryHidden)) {
                    toggleExpirationField();
                }
            });

            if (categoryHidden) {
                categoryHidden.addEventListener('change', toggleExpirationField);
            }
            toggleExpirationField();

            const input = document.getElementById('image');
            const holder = document.getElementById('product-image-preview');
            const removeBtn = document.getElementById('remove-image');
            const removeFlag = document.getElementById('remove-image-flag');
            if (!input || !holder) return;

            const placeholder = () => {
                holder.classList.remove('h-full', 'w-full', 'object-cover');
                holder.innerHTML = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>';
            };

            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                holder.classList.add('h-full', 'w-full', 'object-cover');
                holder.innerHTML = '<img src="' + URL.createObjectURL(file) + '" class="h-full w-full object-cover" alt="Pré-visualização">';
                if (removeFlag) removeFlag.value = '0';
                if (removeBtn) removeBtn.classList.add('hidden');
            });

            if (removeBtn) {
                removeBtn.addEventListener('click', () => {
                    if (input) input.value = '';
                    placeholder();
                    if (removeFlag) removeFlag.value = '1';
                    removeBtn.classList.add('hidden');
                });
            }
        })();
    </script>
</x-app.layout>
