@props([
    'items' => [],
    'active' => null,
    'label' => 'Filter',
])

<div role="navigation" aria-label="{{ $label }}"
     {{ $attributes->merge(['class' => 'cb-well inline-flex items-center gap-0.5 rounded-full p-[3px] max-w-full overflow-x-auto']) }}>
    @foreach($items as $item)
        @php
            $isActive = ($item['active'] ?? false) || ($active !== null && ($item['id'] ?? null) === $active);
            $count = $item['count'] ?? null;
        @endphp
        @if(!empty($item['href']))
            <a href="{{ $item['href'] }}"
               @if($isActive) aria-current="page" @endif
               class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 rounded-full text-[12.5px] font-semibold whitespace-nowrap transition-all {{ $isActive ? 'bg-[var(--cb-glass-3)] text-[var(--cb-text)] shadow-xs' : 'text-[var(--cb-muted)] hover:text-[var(--cb-text)]' }}">
                <span>{{ $item['label'] }}</span>
                @if($count !== null)
                    <span class="min-w-[20px] px-1.5 rounded-full text-[11px] leading-[18px] text-center {{ $isActive ? 'bg-[var(--cb-primary-soft)] text-[var(--cb-primary-ink)]' : 'cb-well text-[var(--cb-faint)]' }}">{{ $count }}</span>
                @endif
            </a>
        @else
            <span class="inline-flex items-center justify-center gap-1.5 h-8 px-3.5 rounded-full text-[12.5px] font-semibold whitespace-nowrap {{ $isActive ? 'bg-[var(--cb-glass-3)] text-[var(--cb-text)] shadow-xs' : 'text-[var(--cb-muted)]' }}">
                <span>{{ $item['label'] }}</span>
                @if($count !== null)
                    <span class="min-w-[20px] px-1.5 rounded-full text-[11px] leading-[18px] text-center {{ $isActive ? 'bg-[var(--cb-primary-soft)] text-[var(--cb-primary-ink)]' : 'cb-well text-[var(--cb-faint)]' }}">{{ $count }}</span>
                @endif
            </span>
        @endif
    @endforeach
</div>
