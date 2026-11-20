@props(['label' => 'Ações'])
<div {{ $attributes->merge(['class' => 'relative block text-center', 'data-actions-dropdown' => '']) }}>
    <button type="button" data-actions-toggle
        class="inline-flex items-center justify-center gap-1.5 rounded-md border border-mv-border bg-mv-surface2 px-3 py-1.5 text-xs font-medium text-mv-text-secondary transition-colors hover:border-mv-border-hover hover:text-mv-text">
        {{ $label }}
        <x-app.icon name="chevron-down" :size="12" class="transition-transform" />
    </button>
    <div data-actions-menu class="absolute right-0 z-20 mt-1 hidden w-40 origin-top-right rounded-md border border-mv-border bg-mv-surface text-left shadow-lg">
        <div class="py-1">
            {{ $slot }}
        </div>
    </div>
</div>
