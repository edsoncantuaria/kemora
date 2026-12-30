// Valores são sempre em reais (R$), em qualquer idioma da interface.
export function formatBRL(cents) {
    return (Number(cents || 0) / 100).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });
}

export function parseCents(value) {
    const digits = String(value || '').replace(/\D/g, '');
    return digits ? parseInt(digits, 10) : 0;
}

export function digitsToBrl(value) {
    const digits = String(value || '').replace(/\D/g, '');
    return digits ? formatBRL(parseInt(digits, 10)) : '';
}

export function maskCpf(value) {
    const d = String(value || '')
        .replace(/\D/g, '')
        .slice(0, 11);
    return d
        .replace(/^(\d{3})(\d)/, '$1.$2')
        .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
        .replace(/\.(\d{3})(\d)/, '.$1-$2');
}

/** Telefone brasileiro: (31) 99999-0000. Números com "+" ficam como foram digitados. */
export function maskPhone(value) {
    const raw = String(value || '');
    if (raw.trim().startsWith('+')) return raw;

    const d = raw.replace(/\D/g, '').slice(0, 11);
    if (d.length <= 2) return d;
    const split = d.length > 10 ? 7 : 6;
    const local = d.length > split ? `${d.slice(2, split)}-${d.slice(split)}` : d.slice(2);

    return `(${d.slice(0, 2)}) ${local}`;
}

export function maskCnpj(value) {
    return String(value || '')
        .replace(/\D/g, '')
        .slice(0, 14)
        .replace(/^(\d{2})(\d)/, '$1.$2')
        .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
        .replace(/\.(\d{3})(\d)/, '.$1/$2')
        .replace(/(\d{4})(\d)/, '$1-$2');
}
