@props(['purchaseRequest'])

@php
    $items = $purchaseRequest->items->filter(fn ($item) => ! $item->isFullyReceived());
    $modalId = 'receive-modal-' . $purchaseRequest->id;
    $expirationItems = $items->filter(fn ($item) => $item->product?->category?->requires_expiration);
    $hasRemovable = $items->contains(fn ($item) => $item->received_quantity === 0);
@endphp

<div id="{{ $modalId }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4" data-receive-modal>
    <div class="flex max-h-[80vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-mv-border bg-mv-surface shadow-2xl lg:max-w-3xl xl:max-w-5xl" data-receive-panel>
        <form method="POST" action="{{ route('solicitacoes.deliver', $purchaseRequest) }}" data-receive-form class="flex min-h-0 flex-1 flex-col">
            @csrf

            {{-- Passo 1: todos presentes? --}}
            <div data-receive-step="1" class="flex min-h-0 flex-1 flex-col overflow-y-auto">
                <div class="border-b border-mv-border px-5 py-4">
                    <h3 class="m-0 text-[15px] font-semibold text-mv-text">Confirmar Recebimento</h3>
                    <p class="mt-1 text-[14px] text-mv-text-secondary">Todos os {{ $items->count() }} item(ns) da solicitação #{{ $purchaseRequest->id }} estão presentes?</p>
                </div>
                <div class="flex flex-col gap-2 px-5 py-4">
                    <button type="button" data-receive-all
                        class="w-full rounded-md bg-mv-accent px-4 py-2.5 text-left text-[14px] font-medium text-white transition-opacity hover:opacity-90">
                        Sim, recebi tudo — atualizar estoque
                    </button>
                    <button type="button" data-receive-partial
                        class="w-full rounded-md border border-mv-border bg-mv-surface2 px-4 py-2.5 text-left text-[14px] font-medium text-mv-text transition-colors hover:border-mv-border-hover">
                        Não, há itens faltando — informar quantidades
                    </button>
                </div>
            </div>

            {{-- Passo 2: selecionar e informar quantidades --}}
            <div data-receive-step="2" class="hidden flex min-h-0 flex-1 flex-col">
                <div class="shrink-0 border-b border-mv-border px-5 py-4">
                    <h3 class="m-0 text-[15px] font-semibold text-mv-text">Recebimento Parcial</h3>
                    <p class="mt-1 text-[14px] text-mv-text-secondary">Marque os itens que <strong>chegaram</strong> e informe a quantidade recebida. Desmarque os que ficaram faltando — eles não entram no recebimento.</p>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto">
                    <table class="w-full border-collapse text-[14px]">
                        <thead>
                            <tr class="border-b border-mv-border bg-mv-surface2">
                                <th class="whitespace-nowrap px-3 py-2 text-center text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">
                                    <input type="checkbox" data-receive-check-all checked aria-label="Selecionar todos os itens" class="h-4 w-4 align-middle">
                                </th>
                                <th class="px-4 py-2 text-left text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">Produto</th>
                                <th class="px-4 py-2 text-center text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">Solicitado</th>
                                <th class="px-4 py-2 text-center text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">Recebido</th>
                                @if ($hasRemovable)
                                    <th class="px-4 py-2 text-center text-[13px] font-medium uppercase tracking-wider text-mv-text-secondary">Ações</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr class="border-b border-mv-border">
                                    <td class="px-3 py-2.5 text-center">
                                        <input type="checkbox" data-receive-check data-item="{{ $item->id }}" data-missing="{{ $item->missing_quantity }}" checked
                                            aria-label="Receber {{ $item->product->name ?? 'item' }}" class="h-4 w-4 align-middle">
                                    </td>
                                    <td class="px-4 py-2.5 text-mv-text">{{ $item->product->name ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-center font-semibold text-mv-text-secondary">{{ $item->missing_quantity }}</td>
                                    <td class="px-4 py-2.5 text-center">
                                        <input type="number" name="received[{{ $item->id }}]" value="{{ $item->missing_quantity }}" min="0" max="{{ $item->missing_quantity }}" step="1" data-received-input
                                            class="w-20 rounded-md border border-mv-border bg-mv-surface2 px-2 py-1.5 text-center text-[14px] text-mv-text outline-none">
                                    </td>
                                    @if ($hasRemovable)
                                        <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                            @if ($item->received_quantity === 0)
                                                <x-app.btn type="submit" form="receive-remove-{{ $item->id }}" size="sm" variant="danger" icon="trash">Remover</x-app.btn>
                                            @else
                                                <span class="text-[13px] text-mv-text-muted" title="Item parcialmente recebido — não pode ser removido">—</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Validade dos itens da categoria que exige controle --}}
            @if ($expirationItems->isNotEmpty())
                <div class="shrink-0 border-t border-mv-border px-5 py-4" data-expiration-section>
                    <p class="mb-2 text-[13px] font-medium text-mv-text-secondary">Validade dos itens</p>
                    <div class="flex max-h-[20vh] flex-col gap-2.5 overflow-y-auto">
                        @foreach ($expirationItems as $item)
                            <label class="flex items-center justify-between gap-3 text-[14px]">
                                <span class="truncate text-mv-text">{{ $item->product->name ?? '—' }}</span>
                                <input type="date" name="expiration_dates[{{ $item->id }}]" value="{{ old('expiration_dates.'.$item->id) }}" required
                                    data-expiration-input data-item="{{ $item->id }}"
                                    class="w-40 flex-shrink-0 rounded-md border border-mv-border bg-mv-surface2 px-2 py-1.5 text-[14px] text-mv-text outline-none">
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex shrink-0 justify-end gap-2 border-t border-mv-border px-5 py-3" data-receive-step="1">
                <button type="button" data-receive-cancel class="rounded-md border border-mv-border bg-mv-surface2 px-4 py-2 text-[14px] font-medium text-mv-text-secondary transition-colors hover:border-mv-border-hover">Cancelar</button>
            </div>
            <div class="hidden flex shrink-0 justify-end gap-2 border-t border-mv-border px-5 py-3" data-receive-step="2">
                <button type="button" data-receive-back class="rounded-md border border-mv-border bg-mv-surface2 px-4 py-2 text-[14px] font-medium text-mv-text-secondary transition-colors hover:border-mv-border-hover">Voltar</button>
                <button type="submit" data-receive-submit class="rounded-md bg-mv-accent px-4 py-2 text-[14px] font-medium text-white transition-opacity hover:opacity-90">Confirmar Recebimento</button>
            </div>
        </form>

        {{-- Forms de remoção de item (fora do form de recebimento — botões da
             tabela usam o atributo form="" para submeter cada um). --}}
        @if ($hasRemovable)
            @foreach ($items as $item)
                @if ($item->received_quantity === 0)
                    <form id="receive-remove-{{ $item->id }}" method="POST" action="{{ route('solicitacoes.destroyItem', [$purchaseRequest, $item]) }}"
                        data-confirm-title="Remover item da solicitação"
                        data-confirm-name="{{ $item->product->name ?? '—' }}"
                        data-confirm-message="O item será removido desta solicitação. Se o produto estiver com estoque baixo, ele volta automaticamente para a lista de compra."
                        data-confirm-accept="Remover item">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            @endforeach
        @endif
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('{{ $modalId }}');
        if (!modal) return;

        const steps1 = modal.querySelectorAll('[data-receive-step="1"]');
        const steps2 = modal.querySelectorAll('[data-receive-step="2"]');
        const form = modal.querySelector('[data-receive-form]');
        const checks = Array.prototype.slice.call(modal.querySelectorAll('[data-receive-check]'));
        const checkAll = modal.querySelector('[data-receive-check-all]');
        const expirationInputs = Array.prototype.slice.call(modal.querySelectorAll('[data-expiration-input]'));
        let step = 1;

        function inputFor(cb) {
            return cb.closest('tr').querySelector('[data-received-input]');
        }

        function unlockInput(cb, input) {
            input.readOnly = false;
            input.classList.remove('opacity-40', 'cursor-not-allowed');
            if (parseInt(input.value, 10) === 0) {
                input.value = input.dataset.lockValue || cb.dataset.missing;
            }
            delete input.dataset.lockValue;
        }

        function lockInput(input) {
            const current = parseInt(input.value, 10);
            if (current > 0) {
                input.dataset.lockValue = String(current);
            }
            input.value = '0';
            input.readOnly = true;
            input.classList.add('opacity-40', 'cursor-not-allowed');
        }

        function syncExpiration() {
            expirationInputs.forEach(function (input) {
                const id = input.getAttribute('data-item');
                const cb = checks.find(function (c) { return c.getAttribute('data-item') === id; });
                const willReceive = step === 1 || (cb ? cb.checked : true);
                input.disabled = !willReceive;
                input.required = willReceive;
            });
        }

        function syncItem(cb) {
            const input = inputFor(cb);
            if (!input) return;
            if (cb.checked) {
                unlockInput(cb, input);
            } else {
                lockInput(input);
            }
            syncExpiration();
        }

        function syncCheckAll() {
            if (!checkAll) return;
            const checkedCount = checks.filter(function (cb) { return cb.checked; }).length;
            checkAll.checked = checks.length > 0 && checkedCount === checks.length;
            checkAll.indeterminate = checkedCount > 0 && checkedCount < checks.length;
        }

        function anyChecked() {
            return checks.some(function (cb) { return cb.checked; });
        }

        function syncSubmit() {
            const btn = modal.querySelector('[data-receive-submit]');
            if (!btn) return;
            btn.disabled = !anyChecked();
            btn.classList.toggle('opacity-40', !anyChecked());
            btn.classList.toggle('cursor-not-allowed', !anyChecked());
        }

        function resetSelection() {
            checks.forEach(function (cb) {
                cb.checked = true;
                const input = inputFor(cb);
                if (input) {
                    input.readOnly = false;
                    input.classList.remove('opacity-40', 'cursor-not-allowed');
                    input.value = cb.dataset.missing;
                    delete input.dataset.lockValue;
                }
            });
            syncCheckAll();
            syncSubmit();
        }

        function showStep(n) {
            step = n;
            steps1.forEach(function (el) { el.classList.toggle('hidden', n !== 1); });
            steps2.forEach(function (el) { el.classList.toggle('hidden', n !== 2); });
            syncExpiration();
        }

        function openModal() {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            resetSelection();
            showStep(1);
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.querySelectorAll('[data-open-receive="{{ $purchaseRequest->id }}"]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openModal();
            });
        });

        modal.querySelector('[data-receive-cancel]').addEventListener('click', closeModal);

        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });

        modal.querySelector('[data-receive-all]').addEventListener('click', function () {
            syncExpiration();
            modal.querySelectorAll('[data-received-input]').forEach(function (input) {
                input.disabled = true;
            });
            form.submit();
        });

        modal.querySelector('[data-receive-partial]').addEventListener('click', function () {
            showStep(2);
        });

        modal.querySelector('[data-receive-back]').addEventListener('click', function () {
            showStep(1);
        });

        checks.forEach(function (cb) {
            cb.addEventListener('change', function () {
                syncItem(cb);
                syncCheckAll();
                syncSubmit();
            });
        });

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                checks.forEach(function (cb) {
                    cb.checked = checkAll.checked;
                    syncItem(cb);
                });
                checkAll.indeterminate = false;
                syncSubmit();
            });
        }

        // Nada marcado → não deixa o formulário enviar (além do botão desabilitado).
        form.addEventListener('submit', function (e) {
            if (!anyChecked()) {
                e.preventDefault();
            }
        });
    })();
</script>
