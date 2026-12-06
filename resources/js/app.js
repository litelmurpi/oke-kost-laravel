import '@fontsource-variable/plus-jakarta-sans';
import '@fontsource-variable/fraunces';
import '@fontsource-variable/jetbrains-mono';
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

Alpine.start();
