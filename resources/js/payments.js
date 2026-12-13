function formatBRL(cents) {
    return (Number(cents || 0) / 100).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

function parseBrlToCents(value) {
    const digits = String(value || '').replace(/\D/g, '');
    if (!digits) return 0;
    return parseInt(digits, 10);
}

function addMonthsIso(isoDate, monthsToAdd) {
    if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return '';
    const [y, m, d] = isoDate.split('-').map((n) => parseInt(n, 10));
    const targetMonthIndex = m - 1 + monthsToAdd;
    const targetYear = y + Math.floor(targetMonthIndex / 12);
    const targetMonth = ((targetMonthIndex % 12) + 12) % 12;
    const lastDay = new Date(targetYear, targetMonth + 1, 0).getDate();
    const clampedDay = Math.min(d, lastDay);
    const mm = String(targetMonth + 1).padStart(2, '0');
    const dd = String(clampedDay).padStart(2, '0');
    return `${dd}/${mm}/${targetYear}`;
}

export function registerPaymentDialogs(Alpine) {
    // Sheet de Marcar Recebido (integral, parcial ou baixa de parcela)
    Alpine.data('receiveDialog', () => ({
        open: false,
        action: '',
        label: '',
        subtitle: '',
        receivedAt: '',
        paymentMethod: 'pix',
        emitReceipt: true,
        remainingCents: 0,
        fixedAmount: false,
        amountMode: 'integral',
        amountBrl: '',
        pixPayload: '',
        pixQrSvg: '',
        returnFocusTo: null,
        openReceive(config) {
            this.action = config.action;
            this.label = config.label || 'Marcar recebido';
            this.subtitle = config.subtitle || '';
            this.receivedAt = config.receivedAt || new Date().toISOString().slice(0, 10);
            this.paymentMethod = config.paymentMethod || 'pix';
            this.emitReceipt = config.emitReceipt !== false;
            this.remainingCents = Number(config.remainingCents || 0);
            this.fixedAmount = !!config.fixedAmount;
            this.amountMode = 'integral';
            this.amountBrl = this.remainingCents > 0 ? formatBRL(this.remainingCents) : '';
            this.pixPayload = config.pixPayload || '';
            this.pixQrSvg = config.pixQrSvg || '';
            this.returnFocusTo = config.trigger || document.activeElement;
            this.open = true;
            this.$nextTick(() => {
                const dialog = this.$refs.dialog;
                if (dialog && !dialog.open) dialog.showModal();
                this.$refs.receivedAt?.focus();
            });
        },
        get parsedAmountCents() {
            if (this.fixedAmount) return this.remainingCents;
            return parseBrlToCents(this.amountBrl);
        },
        get remainingAfterCents() {
            return Math.max(0, this.remainingCents - this.parsedAmountCents);
        },
        get amountInvalid() {
            if (this.fixedAmount || this.remainingCents <= 0) return false;
            return this.parsedAmountCents <= 0 || this.parsedAmountCents > this.remainingCents;
        },
        setShortcut(mode) {
            this.amountMode = mode;
            if (mode === 'integral') {
                this.amountBrl = formatBRL(this.remainingCents);
            } else if (mode === 'metade') {
                const half = Math.floor(this.remainingCents / 2);
                this.amountBrl = formatBRL(Math.max(1, half));
            } else {
                this.$nextTick(() => this.$refs.amountInput?.focus());
            }
        },
        onAmountInput(event) {
            this.amountBrl = window.zeloMasks.brl(event.target.value);
            const cents = this.parsedAmountCents;
            if (cents === this.remainingCents) {
                this.amountMode = 'integral';
            } else if (cents === Math.floor(this.remainingCents / 2)) {
                this.amountMode = 'metade';
            } else {
                this.amountMode = 'outro';
            }
        },
        formatBRL(cents) {
            return formatBRL(cents);
        },
        copyPix() {
            window.zeloCopy(this.pixPayload, 'Pix copia e cola copiado.');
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

    // Sheet de Parcelar Atrasado (2 a 12 parcelas)
    Alpine.data('installmentDialog', () => ({
        open: false,
        action: '',
        label: '',
        subtitle: '',
        remainingCents: 0,
        installments: 3,
        firstDueOn: '',
        returnFocusTo: null,
        openInstallment(config) {
            this.action = config.action;
            this.label = config.label || 'Parcelar valor em aberto';
            this.subtitle = config.subtitle || '';
            this.remainingCents = Number(config.remainingCents || 0);
            this.installments = Number(config.installments || 3);
            this.firstDueOn = config.firstDueOn || new Date().toISOString().slice(0, 10);
            this.returnFocusTo = config.trigger || document.activeElement;
            this.open = true;
            this.$nextTick(() => {
                const dialog = this.$refs.dialog;
                if (dialog && !dialog.open) dialog.showModal();
            });
        },
        get previewRows() {
            const count = Math.max(2, Math.min(12, parseInt(String(this.installments || 2), 10)));
            const base = Math.floor(this.remainingCents / count);
            const rem = this.remainingCents - base * count;
            const rows = [];
            for (let i = 1; i <= count; i++) {
                rows.push({
                    no: i,
                    total: count,
                    due: addMonthsIso(this.firstDueOn, i - 1),
                    amount: formatBRL(i === count ? base + rem : base),
                });
            }
            return rows;
        },
        formatBRL(cents) {
            return formatBRL(cents);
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

    // Sheet de Histórico de Pagamentos (com recibo por pagamento e estorno)
    Alpine.data('paymentsHistoryDialog', () => ({
        open: false,
        label: '',
        subtitle: '',
        payments: [],
        returnFocusTo: null,
        openHistory(config) {
            this.label = config.label || 'Pagamentos registrados';
            this.subtitle = config.subtitle || '';
            this.payments = Array.isArray(config.payments) ? config.payments : [];
            this.returnFocusTo = config.trigger || document.activeElement;
            this.open = true;
            this.$nextTick(() => {
                const dialog = this.$refs.dialog;
                if (dialog && !dialog.open) dialog.showModal();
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
}
