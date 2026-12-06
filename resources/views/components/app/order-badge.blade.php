@props(['status'])

{{-- ordered: em solicitação pendente/parcial | listed: na lista de compra | none: fora da lista --}}
@switch($status)
    @case('ordered')
        <span title="Item em solicitação de compra — aguardando recebimento"
            class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-mv-success-bg px-2.5 py-0.5 text-[12px] font-semibold text-mv-success dark:text-white">
            <x-app.icon name="check" :size="12" />
            Pedido realizado
        </span>
        @break
    @case('listed')
        <span title="Item na lista de compra — solicitação ainda não gerada"
            class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-mv-border bg-mv-surface2 px-2.5 py-0.5 text-[12px] font-medium text-mv-text-secondary">
            <x-app.icon name="paper" :size="12" />
            Na lista de compra
        </span>
        @break
    @default
        <span class="inline-flex items-center whitespace-nowrap rounded-full border border-dashed border-mv-border px-2.5 py-0.5 text-[12px] text-mv-text-muted">
            Não pedido
        </span>
@endswitch
