@props(['icon' => 'info', 'title', 'description' => null])

<div class="flex flex-col items-center text-center py-8 px-4 gap-2">
    <span class="w-12 h-12 rounded-full bg-[var(--surface-sunken)] text-[var(--text-2)] grid place-items-center mb-1" aria-hidden="true">
        <x-icon :name="$icon" class="w-5 h-5" />
    </span>
    <p class="font-semibold text-[16px] text-[var(--text)]">{{ $title }}</p>
    @if($description)
        <p class="text-[13.5px] text-[var(--text-3)] max-w-[34ch]">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-3">{{ $action }}</div>
    @endisset
</div>
