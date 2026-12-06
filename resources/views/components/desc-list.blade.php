@props(['items' => []])

<dl {{ $attributes->merge(['class' => 'flex flex-col divide-y divide-[var(--divider)]']) }}>
    @foreach($items as $it)
        @php
            $variant = $it['variant'] ?? null;
            $rowClass = match($variant) {
                'total' => 'pt-3 mt-1 border-t border-[var(--border-strong)] font-semibold',
                'muted' => 'text-[var(--text-3)]',
                'late' => 'text-[var(--late)]',
                'neg' => 'text-[var(--late)]',
                default => '',
            };
        @endphp
        <div class="flex items-start justify-between gap-4 py-2.5 first:pt-0 last:pb-0 {{ $rowClass }}">
            <dt class="text-[14px] min-w-0">
                <span class="block {{ $variant === 'total' ? 'font-bold text-[var(--text)]' : '' }}">{{ $it['label'] }}</span>
                @if(! empty($it['hint']))
                    <small class="block text-[12px] text-[var(--text-3)] mt-0.5">{{ $it['hint'] }}</small>
                @endif
            </dt>
            <dd class="text-[14px] text-right tabular shrink-0 font-medium {{ $variant === 'late' || $variant === 'neg' ? 'text-[var(--late)] font-semibold' : '' }}">
                {{ $it['value'] }}
            </dd>
        </div>
    @endforeach
</dl>
