import { locale, t } from './i18n';
import { formatBRL, parseCents } from './money';

const pad = (n) => String(n).padStart(2, '0');
const toIso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;

export function fromIso(iso) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || ''));
    return match ? new Date(+match[1], +match[2] - 1, +match[3]) : null;
}

export function formatDate(iso) {
    const date = fromIso(iso);
    return date
        ? date.toLocaleDateString(locale(), { day: '2-digit', month: '2-digit', year: 'numeric' })
        : '';
}

export function registerControls(Alpine) {
    // Lista de opções própria (substitui o seletor do navegador).
    Alpine.data('combo', (options = [], initial = '', submit = false) => ({
        open: false,
        query: '',
        highlight: 0,
        options,
        value: String(initial ?? ''),
        get filtered() {
            const q = this.query.trim().toLowerCase();
            return q
                ? this.options.filter((o) => String(o.label).toLowerCase().includes(q))
                : this.options;
        },
        get label() {
            return this.options.find((o) => String(o.value) === this.value)?.label ?? '';
        },
        toggle() {
            if (this.open) this.close();
            else this.expand();
        },
        expand() {
            this.open = true;
            this.query = '';
            this.highlight = Math.max(
                0,
                this.options.findIndex((o) => String(o.value) === this.value)
            );
            this.$nextTick(() => this.$refs.search?.focus());
        },
        close() {
            this.open = false;
        },
        choose(option) {
            this.value = String(option.value);
            this.close();
            if (option.url) {
                window.location.assign(option.url);
                return;
            }
            this.$dispatch('combo-change', { value: this.value });
            this.$refs.trigger?.focus();
            if (submit) {
                this.$nextTick(() => this.$root.closest('form')?.submit());
            }
        },
        key(event) {
            if (event.key === 'Escape' && this.open) {
                event.preventDefault();
                event.stopPropagation();
                this.close();
                return;
            }
            if (!['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) return;
            if (!this.open) {
                if (event.key !== 'Enter') {
                    event.preventDefault();
                    this.expand();
                }
                return;
            }
            event.preventDefault();
            const total = this.filtered.length;
            if (!total) return;
            if (event.key === 'Enter') {
                this.choose(this.filtered[Math.min(this.highlight, total - 1)]);
            } else {
                this.highlight =
                    (this.highlight + (event.key === 'ArrowDown' ? 1 : -1) + total) % total;
            }
        },
    }));

    // Calendário próprio: o valor enviado fica em AAAA-MM-DD.
    Alpine.data('datefield', (initial = '') => ({
        open: false,
        value: initial || '',
        month: null,
        init() {
            this.month = fromIso(this.value) || new Date();
        },
        get display() {
            return formatDate(this.value) || t('pickDate');
        },
        get title() {
            return this.month.toLocaleDateString(locale(), { month: 'long', year: 'numeric' });
        },
        get weekdays() {
            return Array.from({ length: 7 }, (_, i) =>
                new Date(2026, 0, 4 + i).toLocaleDateString(locale(), { weekday: 'narrow' })
            );
        },
        get days() {
            const first = new Date(this.month.getFullYear(), this.month.getMonth(), 1);
            const total = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
            const blanks = Array.from({ length: first.getDay() }, (_, i) => ({
                key: `b${i}`,
                day: 0,
            }));
            const today = toIso(new Date());
            const days = Array.from({ length: total }, (_, i) => {
                const iso = toIso(new Date(first.getFullYear(), first.getMonth(), i + 1));
                return { key: iso, iso, day: i + 1, today: iso === today };
            });
            return [...blanks, ...days];
        },
        toggle() {
            this.open = !this.open;
            if (this.open) this.month = fromIso(this.value) || new Date();
        },
        shift(delta) {
            this.month = new Date(this.month.getFullYear(), this.month.getMonth() + delta, 1);
        },
        pick(iso) {
            this.value = iso;
            this.open = false;
            this.$dispatch('date-change', { value: iso });
            this.$refs.trigger?.focus();
        },
        clear() {
            this.pick('');
        },
        escape(event) {
            if (!this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.open = false;
        },
    }));

    // Abas: a aba escolhida vai para a URL, então recarregar e voltar de um envio a preservam.
    Alpine.data('tabs', (initial) => ({
        tab: initial,
        select(key) {
            this.tab = key;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', key);
            url.hash = '';
            window.history.replaceState(window.history.state, '', url);
        },
        move(event) {
            const buttons = [...event.currentTarget.querySelectorAll('[role="tab"]')];
            const current = buttons.indexOf(document.activeElement);
            const next = {
                ArrowRight: current + 1,
                ArrowLeft: current - 1,
                Home: 0,
                End: buttons.length - 1,
            }[event.key];
            if (current < 0 || next === undefined) return;
            event.preventDefault();
            const button = buttons[(next + buttons.length) % buttons.length];
            button.focus();
            button.click();
        },
    }));

    Alpine.data('menu', () => ({
        open: false,
        toggle() {
            this.open = !this.open;
        },
        close() {
            this.open = false;
        },
        escape(event) {
            if (!this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
            this.$refs.trigger?.focus();
        },
    }));

    // Foto do imóvel: botão próprio aciona o campo de arquivo, com prévia e remoção.
    Alpine.data('photoField', (current = '') => ({
        preview: current,
        removed: false,
        name: '',
        error: '',
        pick() {
            this.$refs.file.click();
        },
        changed() {
            const file = this.$refs.file.files[0];
            if (!file) return;
            this.error = '';
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                this.error = t('photoType');
            } else if (file.size > 4 * 1024 * 1024) {
                this.error = t('photoSize');
            }
            if (this.error) {
                this.$refs.file.value = '';
                return;
            }
            this.name = file.name;
            this.removed = false;
            const reader = new FileReader();
            reader.onload = () => (this.preview = reader.result);
            reader.readAsDataURL(file);
        },
        remove() {
            this.preview = '';
            this.name = '';
            this.removed = true;
            this.$refs.file.value = '';
        },
    }));

    Alpine.data('documentField', (urlTemplate, initial = '') => ({
        value: initial,
        status: '',
        loading: false,
        isCnpj() {
            return this.value.replace(/\D/g, '').length === 14;
        },
        mask() {
            this.value = window.kemoraMasks.document(this.value);
            this.status = '';
        },
        async lookup() {
            if (!this.isCnpj()) return;
            this.loading = true;
            this.status = '';
            try {
                const res = await fetch(
                    urlTemplate.replace('__CNPJ__', this.value.replace(/\D/g, '')),
                    { headers: { Accept: 'application/json' } }
                );
                const data = await res.json();
                if (!res.ok) {
                    this.status = data.message || t('cnpjFailed');
                    return;
                }
                const name = document.getElementById('tenant_name');
                if (name && !name.value.trim()) {
                    name.value = data.nome_fantasia || data.razao_social;
                    name.dispatchEvent(new Event('input', { bubbles: true }));
                }
                const place = [data.municipio, data.uf].filter(Boolean).join('/');
                this.status = `${data.razao_social} — ${t('cnpjStatus')} ${String(data.situacao || '').toLowerCase()}${place ? ' — ' + place : ''}`;
            } catch {
                this.status = t('offlineManual');
            } finally {
                this.loading = false;
            }
        },
    }));

    Alpine.data('simulator', (currentCents, indices, initial, fixedCents) => ({
        currentCents,
        indices,
        mode: initial,
        rate: String((indices[initial] || indices.IPCA).rate).replace('.', ','),
        fixed: formatBRL(fixedCents),
        setMode(mode) {
            this.mode = mode;
            if (this.indices[mode]) this.rate = String(this.indices[mode].rate).replace('.', ',');
        },
        get rateNumber() {
            const value = parseFloat(String(this.rate).replace(',', '.'));
            return Number.isFinite(value) ? value : 0;
        },
        get newCents() {
            return this.mode === 'FIXO'
                ? parseCents(this.fixed)
                : Math.round(this.currentCents * (1 + this.rateNumber / 100));
        },
        get diffCents() {
            return this.newCents - this.currentCents;
        },
        get diffLabel() {
            const pct =
                this.mode === 'FIXO'
                    ? (this.diffCents / (this.currentCents || 1)) * 100
                    : this.rateNumber;
            return `${pct >= 0 ? '+' : ''}${pct.toFixed(2).replace('.', ',')}%`;
        },
        money(cents) {
            return formatBRL(cents);
        },
        signed(cents) {
            return `${cents >= 0 ? '+' : '−'} ${formatBRL(Math.abs(cents))}`;
        },
    }));
}
