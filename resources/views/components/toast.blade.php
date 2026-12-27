@php
$initial = [];
if (session('success')) {
    $initial[] = [
        'id' => uniqid('t_'),
        'type' => 'success',
        'message' => session('success'),
        'description' => session('toast_description'),
        'undo' => session('undo'),
    ];
}
if (session('error')) {
    $initial[] = [
        'id' => uniqid('t_'),
        'type' => 'error',
        'message' => session('error'),
        'description' => null,
        'undo' => null,
    ];
}
if (session('info')) {
    $initial[] = [
        'id' => uniqid('t_'),
        'type' => 'info',
        'message' => session('info'),
        'description' => null,
        'undo' => null,
    ];
}
@endphp

<div
    x-data="{
        toasts: @js($initial),
        init() {
            this.toasts.forEach(t => this.scheduleDismiss(t));
            window.addEventListener('okekost-toast', (e) => {
                const t = {
                    id: 't_' + Date.now() + Math.random(),
                    type: e.detail.type || 'success',
                    message: e.detail.message,
                    description: e.detail.description || null,
                    undo: e.detail.undo || null,
                };
                this.toasts.push(t);
                this.scheduleDismiss(t);
            });
        },
        scheduleDismiss(t) {
            setTimeout(() => {
                this.toasts = this.toasts.filter(x => x.id !== t.id);
            }, 5000);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter(x => x.id !== id);
        }
    }"
    class="fixed top-4 left-1/2 -translate-x-1/2 z-[90] w-full max-w-[440px] px-4 flex flex-col items-center gap-2 pointer-events-none"
    aria-live="polite"
>
    <template x-for="t in toasts" :key="t.id">
        <div
            class="pointer-events-auto rounded-full py-2.5 pl-2.5 pr-4 flex items-center gap-2.5 text-[13.5px] max-w-full"
            style="box-shadow: var(--cb-shadow-pop);"
            :class="t.type === 'error' ? 'bg-[var(--cb-down)] text-white' : 'bg-[var(--cb-pill)] text-[var(--cb-on-pill)]'"
            role="status"
        >
            <span class="w-[26px] h-[26px] rounded-full grid place-items-center shrink-0"
                  :class="t.type === 'error' ? 'bg-white/20 text-white' : 'bg-[var(--cb-mint)] text-[#14202a]'">
                <template x-if="t.type === 'error'">
                    <x-icon name="circle-alert" class="w-3.5 h-3.5" />
                </template>
                <template x-if="t.type !== 'error'">
                    <x-icon name="check" class="w-3.5 h-3.5" />
                </template>
            </span>
            <div class="min-w-0 flex-1">
                <p class="font-semibold leading-snug" x-text="t.message"></p>
                <p x-show="t.description" class="text-xs opacity-80 mt-0.5" x-text="t.description"></p>
            </div>
            <template x-if="t.undo">
                <form :action="t.undo.url" method="POST" class="shrink-0">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <button type="submit" class="font-bold text-[var(--cb-mint)] hover:underline px-2 py-1" x-text="t.undo.label"></button>
                </form>
            </template>
            <button type="button" @click="dismiss(t.id)" class="opacity-70 hover:opacity-100 shrink-0" aria-label="Tutup pemberitahuan">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    </template>
</div>
