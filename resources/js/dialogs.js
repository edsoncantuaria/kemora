import { t } from './i18n';
import { fromIso, formatDate } from './controls';
import { formatBRL, parseCents, digitsToBrl } from './money';

const CLOSE_MS = 150;

// Base de todo modal/gaveta: <dialog x-ref="dialog"> com foco devolvido ao fechar.
function dialog(extra) {
    return Object.defineProperties(
        {
            returnTo: null,
            show(trigger = null) {
                this.returnTo = trigger || document.activeElement;
                this.$nextTick(() => {
                    const el = this.$refs.dialog;
                    el.classList.remove('is-closing');
                    if (!el.open) el.showModal();
                    (el.querySelector('[data-autofocus]') || el.querySelector('button'))?.focus();
                });
            },
            hide() {
                const el = this.$refs.dialog;
                if (!el.open) return;
                el.classList.add('is-closing');
                setTimeout(() => {
                    el.close();
                    el.classList.remove('is-closing');
                    this.returnTo?.focus?.();
                }, CLOSE_MS);
            },
        },
        Object.getOwnPropertyDescriptors(extra)
    );
}

function addMonths(iso, months) {
    const date = fromIso(iso);
    if (!date) return '';
    const target = new Date(date.getFullYear(), date.getMonth() + months, 1);
    const last = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
    target.setDate(Math.min(date.getDate(), last));
    const pad = (n) => String(n).padStart(2, '0');
    return formatDate(
        `${target.getFullYear()}-${pad(target.getMonth() + 1)}-${pad(target.getDate())}`
    );
}

export function registerDialogs(Alpine) {
    // Modal simples, com conteúdo renderizado no servidor.
    Alpine.data('modal', (openOnLoad = false) =>
        dialog({
            init() {
                if (openOnLoad) this.show();
            },
        })
    );

    Alpine.data('confirmDialog', () =>
        dialog({
            title: '',
            message: '',
            confirmLabel: '',
            danger: false,
            action: '',
            method: 'POST',
            fields: {},
            openWith(config) {
                this.title = config.title;
                this.message = config.message || '';
                this.confirmLabel = config.confirmLabel || t('confirm');
                this.danger = !!config.danger;
                this.action = config.action;
                this.method = (config.method || 'POST').toUpperCase();
                this.fields = config.fields || {};
                this.show(config.trigger);
            },
        })
    );

    Alpine.data('receiveDialog', () =>
        dialog({
            data: {},
            amount: '',
            mode: 'all',
            formKey: 0,
            openWith(config) {
                this.data = config;
                this.mode = 'all';
                this.amount = formatBRL(config.remainingCents);
                this.formKey += 1;
                this.show(config.trigger);
            },
            get cents() {
                return this.data.fixedAmount ? this.data.remainingCents : parseCents(this.amount);
            },
            get after() {
                return Math.max(0, (this.data.remainingCents || 0) - this.cents);
            },
            get invalid() {
                if (this.data.fixedAmount) return false;
                return this.cents <= 0 || this.cents > this.data.remainingCents;
            },
            shortcut(mode) {
                this.mode = mode;
                if (mode === 'all') this.amount = formatBRL(this.data.remainingCents);
                if (mode === 'half') {
                    this.amount = formatBRL(Math.max(1, Math.floor(this.data.remainingCents / 2)));
                }
                if (mode === 'other') this.$nextTick(() => this.$refs.amount.select());
            },
            typed(value) {
                this.amount = digitsToBrl(value);
                this.mode = this.cents === this.data.remainingCents ? 'all' : 'other';
            },
            money(cents) {
                return formatBRL(cents);
            },
        })
    );

    Alpine.data('installmentDialog', () =>
        dialog({
            data: {},
            count: '3',
            firstDue: '',
            formKey: 0,
            openWith(config) {
                this.data = config;
                this.count = '3';
                this.firstDue = config.firstDueOn;
                this.formKey += 1;
                this.show(config.trigger);
            },
            get rows() {
                const count = Math.max(2, Math.min(12, parseInt(this.count, 10) || 2));
                const total = this.data.remainingCents || 0;
                const base = Math.floor(total / count);
                const rest = total - base * count;
                return Array.from({ length: count }, (_, i) => ({
                    no: `${i + 1}/${count}`,
                    due: addMonths(this.firstDue, i),
                    amount: formatBRL(i === count - 1 ? base + rest : base),
                }));
            },
        })
    );

    Alpine.data('historyDialog', () =>
        dialog({
            data: { payments: [] },
            openWith(config) {
                this.data = config;
                this.show(config.trigger);
            },
        })
    );

    Alpine.data('adjustDialog', () =>
        dialog({
            data: {},
            amount: '',
            note: '',
            forward: false,
            openWith(config) {
                this.data = config;
                this.amount = config.amountBrl;
                this.note = config.adjustNote || '';
                this.forward = false;
                this.show(config.trigger);
            },
            typed(value) {
                this.amount = digitsToBrl(value);
            },
        })
    );

    // Escolha da competência em aberto a partir do botão "Registrar recebimento".
    Alpine.data('receivePicker', (items = [], openOnLoad = false) =>
        dialog({
            items,
            query: '',
            init() {
                if (openOnLoad) this.open();
            },
            open(trigger) {
                this.query = '';
                this.show(trigger);
            },
            get filtered() {
                const q = this.query.trim().toLowerCase();
                return q ? this.items.filter((i) => i.label.toLowerCase().includes(q)) : this.items;
            },
            pick(item) {
                const el = this.$refs.dialog;
                el.close();
                this.$dispatch('kemora-receive', { ...item, trigger: this.returnTo });
            },
            money(cents) {
                return formatBRL(cents);
            },
        })
    );

    // Comando rápido (Ctrl/Cmd+K).
    Alpine.data('palette', (url) =>
        dialog({
            query: '',
            items: [],
            highlight: 0,
            loading: false,
            failed: false,
            request: 0,
            open(trigger) {
                this.query = '';
                this.search();
                this.show(trigger);
            },
            async search() {
                const request = ++this.request;
                this.loading = true;
                this.failed = false;
                try {
                    const res = await fetch(`${url}?q=${encodeURIComponent(this.query)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) throw new Error(String(res.status));
                    const data = await res.json();
                    if (request !== this.request) return;
                    this.items = data.items || [];
                    this.highlight = 0;
                } catch {
                    if (request !== this.request) return;
                    this.items = [];
                    this.failed = true;
                } finally {
                    if (request === this.request) this.loading = false;
                }
            },
            move(delta) {
                const total = this.items.length;
                if (total) this.highlight = (this.highlight + delta + total) % total;
            },
            go() {
                const item = this.items[this.highlight];
                if (item) window.location.assign(item.url);
            },
        })
    );

    Alpine.data('drawer', () => dialog({}));
}
