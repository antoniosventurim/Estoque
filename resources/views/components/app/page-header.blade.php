@props(['title', 'subtitle' => null, 'icon' => null])
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <h1 class="m-0 flex flex-wrap items-center gap-2 text-lg font-semibold text-mv-text">
            @if ($icon)<x-app.icon :name="$icon" :size="18" class="shrink-0 text-mv-text-secondary" />@endif
            <span class="min-w-0 break-words">{{ $title }}</span>
            @isset($badge){{ $badge }}@endisset
        </h1>
        @if ($subtitle)<p class="mt-0.5 break-words text-[14px] text-mv-text-secondary">{{ $subtitle }}</p>@endif
    </div>
    <div @class([
        'flex flex-wrap items-center gap-2',
        'w-full sm:w-auto' => trim((string) $slot) !== '',
    ])>{{ $slot }}</div>
</div>
