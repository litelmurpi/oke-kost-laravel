import '@fontsource-variable/urbanist';
import '@fontsource-variable/dm-sans';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Helper global untuk format ribuan input uang & copy ke clipboard
window.okekostCopy = async function (text, message = 'Disalin ke papan klip') {
    try {
        await navigator.clipboard.writeText(text);
        window.dispatchEvent(new CustomEvent('okekost-toast', { detail: { type: 'success', message } }));
    } catch {
        window.dispatchEvent(new CustomEvent('okekost-toast', { detail: { type: 'info', message: 'Salin manual: ' + text } }));
    }
};

window.okekostToast = function (message, type = 'success', description = null) {
    window.dispatchEvent(new CustomEvent('okekost-toast', { detail: { type, message, description } }));
};

Alpine.bind('modalKeyboard', () => ({
    '@keydown.tab'(event) {
        const controls = [...this.$el.querySelectorAll('button, a[href], input, select, textarea, [tabindex]')]
            .filter(control => control.tabIndex >= 0 && !control.matches(':disabled, input[type="radio"]:not(:checked)') && control.getClientRects().length);
        const first = controls[0];
        const last = controls.at(-1);

        if (event.shiftKey && last && (document.activeElement === first || !controls.includes(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },
}));

for (const field of document.querySelectorAll('[data-field-for]')) {
    const control = document.getElementById(field.dataset.fieldFor);
    if (!control) continue;

    const feedback = [...field.querySelectorAll('[data-field-description]')].map(message => message.id);
    const descriptions = new Set([...feedback, ...(control.getAttribute('aria-describedby') ?? '').split(/\s+/)].filter(Boolean));
    if (descriptions.size) control.setAttribute('aria-describedby', [...descriptions].join(' '));
    if (field.querySelector('[data-field-error]')) control.setAttribute('aria-invalid', 'true');
}

Alpine.start();

requestAnimationFrame(() => {
    const scope = document.querySelector('dialog[open]') ?? document;
    const invalidField = [...scope.querySelectorAll('[aria-invalid="true"]')].find(field => field.getClientRects().length);
    invalidField?.focus();
});
