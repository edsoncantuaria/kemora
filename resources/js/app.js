import Alpine from 'alpinejs';
import { registerControls } from './controls';
import { registerDialogs } from './dialogs';
import { initValidation } from './validation';
import { initTooltips } from './tooltips';
import { t } from './i18n';
import { digitsToBrl, maskCnpj, maskCpf, maskPhone } from './money';

window.Alpine = Alpine;

window.kemoraMasks = {
    brl: digitsToBrl,
    cpf: maskCpf,
    phone: maskPhone,
    document: (value) =>
        String(value || '').replace(/\D/g, '').length > 11 ? maskCnpj(value) : maskCpf(value),
};

function store(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        /* armazenamento indisponível: mantém só nesta página */
    }
}

Alpine.store('theme', {
    value: document.documentElement.dataset.theme || 'light',
    toggle() {
        this.value = this.value === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = this.value;
        store('kemora-theme', this.value);
    },
    label() {
        return t(this.value === 'dark' ? 'themeLight' : 'themeDark');
    },
});

Alpine.store('panel', {
    open: document.documentElement.dataset.panel !== 'closed',
    toggle() {
        this.open = !this.open;
        const state = this.open ? 'open' : 'closed';
        document.documentElement.dataset.panel = state;
        store('kemora-panel', state);
    },
});

Alpine.store('toasts', {
    items: [],
    seq: 0,
    push(message) {
        const id = ++this.seq;
        this.items.push({ id, message });
        setTimeout(() => this.remove(id), 6000);
    },
    remove(id) {
        this.items = this.items.filter((item) => item.id !== id);
    },
});

window.kemoraCopy = async (text, message) => {
    try {
        await navigator.clipboard.writeText(text);
        Alpine.store('toasts').push(message || t('copied'));
    } catch {
        Alpine.store('toasts').push(t('copyFailed'));
    }
};

document.addEventListener('click', (event) => {
    const copy = event.target.closest('[data-copy-text]');
    if (copy) {
        window.kemoraCopy(copy.dataset.copyText, copy.dataset.copyMsg);
        return;
    }
    if (event.target.closest('[data-print-page]')) {
        window.print();
    }
});

registerControls(Alpine);
registerDialogs(Alpine);
initValidation();
initTooltips();
Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
