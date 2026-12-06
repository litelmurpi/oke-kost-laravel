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
    class="fixed top-4 left-1/2 -translate-x-1/2 z-50 w-full max-w-[440px] px-4 flex flex-col gap-2 pointer-events-none"
    aria-live="polite"
>
    <template x-for="t in toasts" :key="t.id">
        <div
            class="pointer-events-auto rounded-[14px] px-4 py-3 shadow-lg flex items-center justify-between gap-3 text-[13.5px]"
            :class="t.type === 'error' ? 'bg-[var(--late)] text-white' : 'bg-[var(--text)] text-[var(--on-accent)]'"
            role="status"
        >
            <div class="min-w-0 flex-1">
                <p class="font-semibold" x-text="t.message"></p>
                <p x-show="t.description" class="text-xs opacity-85 mt-0.5" x-text="t.description"></p>
            </div>
            <template x-if="t.undo">
                <form :action="t.undo.url" method="POST" class="shrink-0">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <button type="submit" class="font-bold text-[#b9d6c9] hover:underline px-2 py-1" x-text="t.undo.label"></button>
                </form>
            </template>
            <button type="button" @click="dismiss(t.id)" class="opacity-70 hover:opacity-100 shrink-0" aria-label="Tutup pemberitahuan">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    </template>
</div>
