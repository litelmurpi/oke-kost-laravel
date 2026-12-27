@props(['id', 'title', 'openVar', 'returnTo' => null])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
        x-effect="if ({{ $openVar }} && !$el.open) $el.showModal(); else if (!{{ $openVar }} && $el.open) $el.close()"
        @close="if (!$el.open) { {{ $openVar }} = false; document.getElementById(@js($returnTo))?.focus(); }"
        @click.self="{{ $openVar }} = false"
        x-bind="modalKeyboard"
        {{ $attributes->merge(['class' => 'fixed inset-x-0 top-auto bottom-4 sm:inset-y-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[420px] overflow-y-auto rounded-[var(--r-xl)] bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl backdrop:bg-black/50']) }}>
    <div class="p-5">
        <h2 id="{{ $id }}-title" class="text-[18px] font-bold">{{ $title }}</h2>
        {{ $slot }}
    </div>
</dialog>
