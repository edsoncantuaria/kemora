import Alpine from 'alpinejs';
import { registerPaymentDialogs } from './payments';

window.Alpine = Alpine;

function setStoredTheme(value) {
    try {
        localStorage.setItem('zelo-theme', value);
    } catch {
        /* ignore */
    }
}
function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#081222' : '#E7ECF1');
}

Alpine.store('theme', {
    value: document.documentElement.dataset.theme || 'light',
    init() {
        this.value = document.documentElement.dataset.theme || 'light';
    },
    toggle() {
        this.value = this.value === 'dark' ? 'light' : 'dark';
        applyTheme(this.value);
        setStoredTheme(this.value);
    },
    label() {
        return this.value === 'dark' ? 'Usar tema claro' : 'Usar tema escuro';
    },
    shortLabel() {
        return this.value === 'dark' ? 'Claro' : 'Escuro';
    },
});

// Toasts acessíveis
window.zeloToast = function showToast(msg) {
    let region = document.querySelector('.toast-region');
    if (!region) {
        region = document.createElement('div');
        region.className = 'toast-region';
        region.setAttribute('aria-live', 'polite');
        region.setAttribute('role', 'status');
        document.body.appendChild(region);
    }
    const el = document.createElement('div');
    el.className = 'toast';
    el.textContent = msg;
    region.appendChild(el);
    setTimeout(() => el.remove(), 3400);
};

window.zeloCopy = function copyText(text, successMsg) {
    if (!text) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(
            () => window.zeloToast(successMsg || 'Copiado.'),
            () => window.zeloToast(successMsg || 'Copiado.')
        );
    } else {
        window.zeloToast(successMsg || 'Copiado.');
    }
};

// Valor por extenso em pt-BR (para demonstração ao vivo na landing)
function numberToWordsBR(n) {
    if (n === 0) return 'zero';
    const unidades = ['', 'um', 'dois', 'três', 'quatro', 'cinco', 'seis', 'sete', 'oito', 'nove'];
    const especiais = [
        'dez',
        'onze',
        'doze',
        'treze',
        'quatorze',
        'quinze',
        'dezesseis',
        'dezessete',
        'dezoito',
        'dezenove',
    ];
    const dezenas = [
        '',
        '',
        'vinte',
        'trinta',
        'quarenta',
        'cinquenta',
        'sessenta',
        'setenta',
        'oitenta',
        'noventa',
    ];
    const centenas = [
        '',
        'cento',
        'duzentos',
        'trezentos',
        'quatrocentos',
        'quinhentos',
        'seiscentos',
        'setecentos',
        'oitocentos',
        'novecentos',
    ];

    const centenaStr = (num) => {
        if (num === 0) return '';
        if (num === 100) return 'cem';
        const c = Math.floor(num / 100);
        const r = num % 100;
        const parts = [];
        if (c > 0) parts.push(centenas[c]);
        if (r >= 10 && r <= 19) {
            parts.push(especiais[r - 10]);
        } else {
            const d = Math.floor(r / 10);
            const u = r % 10;
            if (d > 0) parts.push(dezenas[d]);
            if (u > 0) parts.push(unidades[u]);
        }
        return parts.join(' e ');
    };

    const milhoes = Math.floor(n / 1000000);
    const milhares = Math.floor((n % 1000000) / 1000);
    const resto = n % 1000;
    const chunks = [];
    if (milhoes > 0) chunks.push(`${centenaStr(milhoes)} ${milhoes === 1 ? 'milhão' : 'milhões'}`);
    if (milhares > 0) chunks.push(milhares === 1 ? 'mil' : `${centenaStr(milhares)} mil`);
    if (resto > 0) chunks.push(centenaStr(resto));
    if (chunks.length === 1) return chunks[0];
    const last = chunks[chunks.length - 1];
    const useE = resto > 0 && (resto < 100 || resto % 100 === 0);
    if (chunks.length === 2) return useE ? `${chunks[0]} e ${last}` : `${chunks[0]}, ${last}`;
    return `${chunks.slice(0, -1).join(', ')}${useE ? ' e ' : ', '}${last}`;
}

function amountInWordsBR(cents) {
    const total = Math.max(0, Math.round(Number(cents || 0)));
    const reais = Math.floor(total / 100);
    const centavos = total % 100;
    const parts = [];
    if (reais > 0) parts.push(`${numberToWordsBR(reais)} ${reais === 1 ? 'real' : 'reais'}`);
    if (centavos > 0)
        parts.push(`${numberToWordsBR(centavos)} ${centavos === 1 ? 'centavo' : 'centavos'}`);
    return parts.length ? parts.join(' e ') : 'zero real';
}

function formatBRL(cents) {
    return (Number(cents || 0) / 100).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

// Popovers ⓘ acessíveis (clique abre/fecha; clique fora ou Esc fecha)
function initPopovers() {
    const closeAll = (exceptBtn = null) => {
        document.querySelectorAll('.info-btn[aria-expanded="true"]').forEach((btn) => {
            if (btn === exceptBtn) return;
            btn.setAttribute('aria-expanded', 'false');
            const pop = btn.parentElement?.querySelector('.popover');
            if (pop) pop.hidden = true;
        });
    };

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.info-btn');
        if (btn) {
            e.stopPropagation();
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            closeAll(btn);
            const pop = btn.parentElement?.querySelector('.popover');
            if (pop) {
                btn.setAttribute('aria-expanded', String(!expanded));
                pop.hidden = expanded;
            }
            return;
        }
        if (!e.target.closest('.popover')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAll();
        }
    });
}

// Landing: o carnê do mês na correnteza (marcas de nível no rio + folha do recibo)
Alpine.data('heroLiveBoard', (initialItems, initialNextInt, monthLabel, todayFormatted, daysInMonth, todayDay) => ({
    items: initialItems.map((i) => ({ ...i, subiu: false })),
    nextNum: initialNextInt,
    monthLabel,
    todayFormatted,
    daysInMonth: Number(daysInMonth) || 31,
    hojePct: Math.round(((Number(todayDay) || 1) / (Number(daysInMonth) || 31)) * 1000) / 10,
    selectedId: (initialItems.find((i) => i.received_at) || initialItems[0] || {}).id || '',
    animating: false,
    get selected() {
        return this.items.find((i) => i.id === this.selectedId) || this.items[0] || null;
    },
    get receivedTotal() {
        return this.items.filter((i) => i.received_at).reduce((s, i) => s + i.amount_cents, 0);
    },
    get openTotal() {
        return this.items.filter((i) => !i.received_at).reduce((s, i) => s + i.amount_cents, 0);
    },
    get hasLate() {
        return this.items.some((i) => !i.received_at && i.status_key === 'atrasado');
    },
    get nextReceiptLabel() {
        return 'ZL-' + String(this.nextNum).padStart(6, '0');
    },
    noClass(item) {
        return 'estado-' + this.estadoKey(item)
            + (this.selectedId === item.id ? ' selecionado' : '')
            + (item.subiu ? ' subiu' : '')
            + (this.items.length > 5 ? ' densos' : '');
    },
    estadoKey(item) {
        const map = {
            recebido: 'recebido',
            'atraso-pago': 'recebido',
            parcial: 'parcial',
            atrasado: 'atrasado',
            aguardando: 'aberto',
            aberto: 'aberto',
        };
        return map[item.status_key] || 'aberto';
    },
    // Nós distribuídos em ordem de dia ao longo do rio (dia 1 → dia 31 na escala)
    rioLeftPct(index) {
        const n = this.items.length;
        if (n <= 1) return 50;
        return 9 + index * (82 / (n - 1));
    },
    // Mesma curva do SVG da faixa-rio (base 85, amplitude 22, fase -0.6, viewBox 1200x170)
    rioYpct(item) {
        const x = (this.rioLeftPct(this.items.indexOf(item)) / 100) * 1200;
        const y = 85 + 22 * Math.sin((2 * Math.PI * x) / 1200 - 0.6);
        return (y / 170) * 100;
    },
    formatBRL(cents) {
        return formatBRL(cents);
    },
    select(id) {
        this.selectedId = id;
        this.animating = false;
    },
    markReceived() {
        const item = this.selected;
        if (!item || item.received_at) return;
        const num = this.nextReceiptLabel;
        item.received_at = '2026-12-08';
        item.status_key = 'recebido';
        item.pill_class = 'p-recebido';
        item.label = '✓ RECEBIDO';
        item.receipt_number = num;
        item.receipt_issued_on = this.todayFormatted;
        item.receipt_words = amountInWordsBR(item.amount_cents);
        this.nextNum += 1;
        this.animating = false;
        this.items.forEach((i) => {
            i.subiu = false;
        });
        item.subiu = true;
        this.$nextTick(() => {
            this.animating = true;
        });
        window.zeloToast(`Recibo ${num} emitido no fluxo.`);
    },
}));

// Modal de confirmação (desfazer, encerrar, cancelar, excluir)
Alpine.data('confirmDialog', () => ({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Confirmar',
    cancelLabel: 'Cancelar',
    danger: false,
    action: '',
    method: 'POST',
    fields: {},
    returnFocusTo: null,
    openDialog(config) {
        this.title = config.title || 'Confirmar';
        this.message = config.message || '';
        this.confirmLabel = config.confirmLabel || 'Confirmar';
        this.cancelLabel = config.cancelLabel || 'Cancelar';
        this.danger = !!config.danger;
        this.action = config.action || '';
        this.method = (config.method || 'POST').toUpperCase();
        this.fields = config.fields || {};
        this.returnFocusTo = config.trigger || document.activeElement;
        this.open = true;
        this.$nextTick(() => {
            const dialog = this.$refs.dialog;
            if (dialog && !dialog.open) dialog.showModal();
            const first =
                dialog?.querySelector('[data-autofocus]') ||
                dialog?.querySelector('button, [href], input, select, textarea');
            first?.focus();
        });
    },
    closeDialog() {
        const dialog = this.$refs.dialog;
        if (dialog && dialog.open) dialog.close();
        this.open = false;
        if (this.returnFocusTo && typeof this.returnFocusTo.focus === 'function') {
            this.returnFocusTo.focus();
        }
    },
    onCancel(event) {
        event.preventDefault();
        this.closeDialog();
    },
}));

// Combobox de meses (sem select nativo)
Alpine.data('monthCombobox', (months) => ({
    open: false,
    query: '',
    months: Array.isArray(months) ? months : [],
    get filtered() {
        const q = this.query.trim().toLowerCase();
        if (!q) return this.months;
        return this.months.filter(
            (m) =>
                String(m.label || '')
                    .toLowerCase()
                    .includes(q) ||
                String(m.short || '')
                    .toLowerCase()
                    .includes(q) ||
                String(m.ym || '').includes(q)
        );
    },
    toggle() {
        this.open = !this.open;
        if (this.open) {
            this.query = '';
            this.$nextTick(() => this.$refs.search?.focus());
        }
    },
    close() {
        this.open = false;
    },
}));

// Combobox genérico (substitui select nativo com opção de auto-submit)
Alpine.data('selectCombobox', (options, initialValue, autoSubmit = false) => ({
    open: false,
    query: '',
    options: Array.isArray(options) ? options : [],
    value: String(initialValue ?? ''),
    get filtered() {
        const q = this.query.trim().toLowerCase();
        if (!q) return this.options;
        return this.options.filter((o) =>
            String(o.label || '')
                .toLowerCase()
                .includes(q)
        );
    },
    get currentLabel() {
        const found = this.options.find((o) => String(o.value) === String(this.value));
        return found ? found.label : this.options[0]?.label || '';
    },
    toggle() {
        this.open = !this.open;
        if (this.open) {
            this.query = '';
            this.$nextTick(() => this.$refs.search?.focus());
        }
    },
    close() {
        this.open = false;
        this.query = '';
    },
    choose(val) {
        this.value = String(val);
        this.open = false;
        this.query = '';
        this.$dispatch('combo-change', { value: this.value });
        if (autoSubmit) {
            this.$nextTick(() => {
                this.$el.closest('form')?.submit();
            });
        }
    },
}));

// Menu overflow "..." por linha ou cabeçalho
Alpine.data('rowMenu', () => ({
    open: false,
    toggle() {
        this.open = !this.open;
    },
    close() {
        this.open = false;
    },
}));

// Modal de lançar despesa (Relatórios)
Alpine.data('expenseModal', (initiallyOpen = false) => ({
    open: false,
    returnFocusTo: null,
    init() {
        if (initiallyOpen) {
            this.$nextTick(() => this.openModal());
        }
    },
    openModal(trigger = null) {
        this.returnFocusTo = trigger || document.activeElement;
        this.open = true;
        this.$nextTick(() => {
            const dialog = this.$refs.dialog;
            if (dialog && !dialog.open) dialog.showModal();
            this.$refs.amountInput?.focus();
        });
    },
    closeModal() {
        const dialog = this.$refs.dialog;
        if (dialog && dialog.open) dialog.close();
        this.open = false;
        if (this.returnFocusTo && typeof this.returnFocusTo.focus === 'function') {
            this.returnFocusTo.focus();
        }
    },
    onCancel(event) {
        event.preventDefault();
        this.closeModal();
    },
}));

registerPaymentDialogs(Alpine);

// Modal de Ajustar Valor da Competência
Alpine.data('adjustDialog', () => ({
    open: false,
    action: '',
    label: '',
    amountBrl: '',
    adjustNote: '',
    applyForward: false,
    returnFocusTo: null,
    openAdjust(config) {
        this.action = config.action;
        this.label = config.label || 'Ajustar valor da competência';
        this.amountBrl = config.amountBrl || '';
        this.adjustNote = config.adjustNote || '';
        this.applyForward = false;
        this.returnFocusTo = config.trigger || document.activeElement;
        this.open = true;
        this.$nextTick(() => {
            const dialog = this.$refs.dialog;
            if (dialog && !dialog.open) dialog.showModal();
            this.$refs.amountBrl?.focus();
        });
    },
    closeDialog() {
        const dialog = this.$refs.dialog;
        if (dialog && dialog.open) dialog.close();
        this.open = false;
        if (this.returnFocusTo && typeof this.returnFocusTo.focus === 'function') {
            this.returnFocusTo.focus();
        }
    },
    onCancel(event) {
        event.preventDefault();
        this.closeDialog();
    },
    formatBrl(value) {
        const digits = String(value || '').replace(/\D/g, '');
        if (!digits) return '';
        const cents = parseInt(digits, 10);
        return (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    },
    onAmountInput(event) {
        this.amountBrl = this.formatBrl(event.target.value);
    },
}));

// Simulador de reajuste (Atual → Diferença → Novo valor)
Alpine.data('adjustmentSimulator', (currentCents, indices, initialIndex) => ({
    currentCents,
    indices,
    mode: initialIndex || 'IPCA',
    rate: (indices[initialIndex || 'IPCA'] || indices.IPCA).rate,
    fixedAmount: ((currentCents * 1.05) / 100).toFixed(2),
    onModeChange() {
        if (this.mode !== 'FIXO' && this.indices[this.mode]) {
            this.rate = this.indices[this.mode].rate;
        }
    },
    get newCents() {
        if (this.mode === 'FIXO') {
            const raw = String(this.fixedAmount || '').replace(',', '.');
            const val = parseFloat(raw);
            return Number.isFinite(val) && val > 0 ? Math.round(val * 100) : 0;
        }
        const r = parseFloat(String(this.rate || '0').replace(',', '.')) || 0;
        return Math.round(this.currentCents * (1 + r / 100));
    },
    get diffCents() {
        return this.newCents - this.currentCents;
    },
    get diffPctLabel() {
        if (this.mode === 'FIXO') {
            const pct = this.currentCents > 0 ? (this.diffCents / this.currentCents) * 100 : 0;
            const sign = pct >= 0 ? '+' : '';
            return `${sign}${pct.toFixed(2).replace('.', ',')}%`;
        }
        const r = parseFloat(String(this.rate || '0').replace(',', '.')) || 0;
        return `+${r.toFixed(2).replace('.', ',')}% (${this.mode})`;
    },
    formatBRL(cents) {
        return formatBRL(cents);
    },
    formatDiff(cents) {
        return `${cents >= 0 ? '+' : '−'} ${formatBRL(Math.abs(cents))}`;
    },
}));

window.zeloMasks = {
    cpf(value) {
        const d = String(value || '')
            .replace(/\D/g, '')
            .slice(0, 11);
        const p1 = d.slice(0, 3);
        const p2 = d.slice(3, 6);
        const p3 = d.slice(6, 9);
        const p4 = d.slice(9, 11);
        let out = p1;
        if (p2) out += '.' + p2;
        if (p3) out += '.' + p3;
        if (p4) out += '-' + p4;
        return out;
    },
    brl(value) {
        const digits = String(value || '').replace(/\D/g, '');
        if (!digits) return '';
        const cents = parseInt(digits, 10);
        return (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    },
};

Alpine.data('documentField', (urlTemplate, initialValue = '') => ({
    value: initialValue,
    status: '',
    loading: false,
    digits() {
        return this.value.replace(/\D/g, '');
    },
    isCnpj() {
        return this.digits().length === 14;
    },
    mask() {
        const d = this.digits().slice(0, 14);
        if (d.length <= 11) {
            this.value = window.zeloMasks.cpf(d);
        } else {
            this.value = d.replace(
                /^(\d{2})(\d{0,3})(\d{0,3})(\d{0,4})(\d{0,2}).*/,
                (_, a, b, c, e, f) =>
                    a +
                    (b ? '.' + b : '') +
                    (c ? '.' + c : '') +
                    (e ? '/' + e : '') +
                    (f ? '-' + f : '')
            );
        }
        this.status = '';
    },
    async lookup() {
        if (!this.isCnpj()) return;
        this.loading = true;
        this.status = '';
        try {
            const res = await fetch(urlTemplate.replace('__CNPJ__', this.digits()), {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) {
                this.status = data.message || 'Não foi possível consultar o CNPJ.';
                return;
            }
            const name = document.getElementById('tenant_name');
            if (name && !name.value.trim()) {
                name.value = data.nome_fantasia || data.razao_social;
                name.dispatchEvent(new Event('input', { bubbles: true }));
            }
            const place = [data.municipio, data.uf].filter(Boolean).join('/');
            this.status = `${data.razao_social} — situação ${String(data.situacao || '').toLowerCase()}${place ? ' — ' + place : ''}`;
        } catch {
            this.status = 'Sem conexão. Preencha os dados manualmente.';
        } finally {
            this.loading = false;
        }
    },
}));

// Motion: scroll reveal + count-up 700ms (respeita prefers-reduced-motion)
function initMotion() {
    const reduce =
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const reveals = document.querySelectorAll('.reveal');
    if (reveals.length > 0) {
        if (reduce || !('IntersectionObserver' in window)) {
            reveals.forEach((el) => el.classList.add('is-visible'));
        } else {
            const obs = new IntersectionObserver(
                (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
                },
                { threshold: 0.1 }
            );
            reveals.forEach((el) => obs.observe(el));
        }
    }

    const countups = document.querySelectorAll('[data-countup]');
    if (countups.length > 0 && !reduce) {
        countups.forEach((el) => {
            const target = Number(el.dataset.countup || '0');
            if (!target) return;
            const dur = 700;
            const t0 = performance.now();
            const fmt = (v) =>
                (v / 100).toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });
            const tick = (now) => {
                const p = Math.min(1, (now - t0) / dur);
                const eased = 1 - Math.pow(1 - p, 3);
                el.textContent = fmt(Math.round(target * eased));
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
    }

    // Delegação para botões [data-copy-text] e [data-print-page] (sem inline onclick — respeita CSP)
    document.addEventListener('click', (e) => {
        const copyBtn = e.target.closest('[data-copy-text]');
        if (copyBtn) {
            window.zeloCopy(copyBtn.dataset.copyText || '', copyBtn.dataset.copyMsg || 'Copiado.');
            return;
        }
        const printBtn = e.target.closest('[data-print-page]');
        if (printBtn) {
            window.print();
        }
    });

    // Rola o trilho de meses até o mês ativo sem deslocar a janela
    const rail = document.querySelector('.mes-trilho');
    const activeMonth = rail?.querySelector('.ativo');
    if (activeMonth && typeof activeMonth.scrollIntoView === 'function') {
        activeMonth.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }
}

Alpine.start();

window.addEventListener('DOMContentLoaded', () => {
    initPopovers();
    initMotion();
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
