@props(['eyebrow' => null, 'title'])

<header class="px-5 pt-6 pb-2 flex items-end justify-between gap-3">
    <div class="min-w-0 flex-1">
        @if($eyebrow)
            <div class="text-[12.5px] font-semibold text-[var(--cb-faint)] mb-1">{{ $eyebrow }}</div>
        @endif
        <h1 class="text-[26px] sm:text-[32px] font-bold tracking-tight text-[var(--cb-text)] leading-tight">{{ $title }}</h1>
    </div>
    @isset($actions)
        <div class="flex items-center gap-2 shrink-0">{{ $actions }}</div>
    @endisset
</header>
