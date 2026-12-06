@props(['properties', 'property'])

@if($properties->count() > 1)
    <div class="inline-block relative" x-data="{ open: false }">
        <button type="button" @click="open = !open" class="inline-flex items-center gap-1 font-semibold text-[var(--accent-text)] hover:underline">
            <span>{{ $property->name }}</span>
            <span class="text-[10px]">▼</span>
        </button>
        <div x-show="open" x-cloak @click.outside="open = false"
             class="absolute left-0 mt-1 w-60 rounded-[var(--r-md)] bg-[var(--surface)] border border-[var(--border)] shadow-lg z-40 py-1">
            @foreach($properties as $p)
                <form method="POST" action="{{ route('owner.switch-property') }}">
                    @csrf
                    <input type="hidden" name="property_id" value="{{ $p->id }}">
                    <button type="submit" class="w-full text-left px-3.5 py-2 text-[13.5px] hover:bg-[var(--surface-hover)] flex items-center justify-between {{ $p->id === $property->id ? 'font-bold text-[var(--accent-text)]' : '' }}">
                        <span class="truncate">{{ $p->name }}</span>
                        @if($p->id === $property->id)
                            <x-icon name="check" class="w-4 h-4 shrink-0" />
                        @endif
                    </button>
                </form>
            @endforeach
        </div>
    </div>
@else
    <span>{{ $property->name }}</span>
@endif
