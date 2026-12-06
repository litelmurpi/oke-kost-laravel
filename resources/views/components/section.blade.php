@props(['title', 'description' => null, 'actionLabel' => null, 'actionHref' => null])

<section {{ $attributes->merge(['class' => 'flex flex-col gap-2.5']) }}>
    <div class="flex items-baseline justify-between gap-3">
        <div>
            <h2 class="text-[16px] font-semibold text-[var(--text)]">{{ $title }}</h2>
            @if($description)
                <p class="text-[13px] text-[var(--text-3)] mt-0.5">{{ $description }}</p>
            @endif
        </div>
        @if($actionLabel && $actionHref)
            <a href="{{ $actionHref }}" class="text-[13px] font-semibold text-[var(--accent-text)] hover:underline shrink-0">{{ $actionLabel }}</a>
        @endif
    </div>
    {{ $slot }}
</section>
