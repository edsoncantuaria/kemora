import { t } from './i18n';
import { parseCents } from './money';

// Mensagens próprias de validação: os formulários usam `novalidate`.
const SELECTOR = 'input, textarea';

function problem(input) {
    const value = input.value.trim();
    const required = input.required || input.hasAttribute('data-required');

    if (required && value === '') return t('required');
    if (value === '') return '';
    if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return t('email');

    const min = input.getAttribute('minlength');
    if (min && input.value.length < Number(min)) return t('minLength', { min });

    const match = input.getAttribute('data-match');
    if (match && input.value !== input.form?.elements.namedItem(match)?.value) return t('mismatch');

    if (input.hasAttribute('data-money') && parseCents(value) <= 0) return t('money');

    if (input.hasAttribute('data-min')) {
        const number = Number(value.replace(',', '.'));
        const low = Number(input.getAttribute('data-min'));
        const high = Number(input.getAttribute('data-max'));
        if (!Number.isFinite(number) || number < low || number > high) {
            return t('range', { min: low, max: high });
        }
    }

    return '';
}

function clear(field) {
    field.removeAttribute('data-invalid');
    field.querySelector(':scope > .field-error[data-client]')?.remove();
    field.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
}

function mark(input, message) {
    const field = input.closest('.field') || input.parentElement;
    clear(field);
    field.setAttribute('data-invalid', 'true');
    if (input.type !== 'hidden') input.setAttribute('aria-invalid', 'true');

    const error = document.createElement('p');
    error.className = 'field-error';
    error.dataset.client = '1';
    error.setAttribute('role', 'alert');
    error.textContent = message;
    field.appendChild(error);
}

export function validate(container) {
    let first = null;

    container.querySelectorAll(SELECTOR).forEach((input) => {
        const field = input.closest('.field') || input.parentElement;
        if (input.disabled || field.getClientRects().length === 0) return;

        const message = problem(input);
        if (message) {
            mark(input, message);
            first ??= field;
        }
    });

    first?.querySelector('input:not([type="hidden"]), textarea, button')?.focus();

    return first === null;
}

export function initValidation() {
    window.kemoraValidate = validate;

    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;
            if (form.noValidate && !validate(form)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        },
        true
    );

    // Envio aceito: o botão mostra andamento e não dispara duas vezes.
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        event.submitter?.setAttribute('data-loading', 'true');
        event.submitter?.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-loading="true"]').forEach((button) => {
            button.removeAttribute('data-loading');
            button.removeAttribute('aria-busy');
        });
    });

    ['input', 'change', 'combo-change', 'date-change'].forEach((type) =>
        document.addEventListener(type, (event) => {
            const field = event.target.closest?.('.field');
            if (field?.hasAttribute('data-invalid')) clear(field);
        })
    );
}
