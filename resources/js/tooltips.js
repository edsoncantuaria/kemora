// Dica própria para qualquer elemento com data-tip (no lugar da dica do navegador).
export function initTooltips() {
    let bubble = null;

    const hide = () => {
        bubble?.remove();
        bubble = null;
    };

    const show = (target) => {
        hide();
        bubble = document.createElement('div');
        bubble.className = 'tooltip';
        bubble.setAttribute('role', 'tooltip');
        bubble.textContent = target.dataset.tip;
        (target.closest('dialog') || document.body).appendChild(bubble);

        const box = target.getBoundingClientRect();
        const own = bubble.getBoundingClientRect();
        const side = target.dataset.tipSide === 'right';
        const left = side ? box.right + 8 : box.left + box.width / 2 - own.width / 2;
        const top = side ? box.top + box.height / 2 - own.height / 2 : box.bottom + 6;
        bubble.style.left = `${Math.max(6, Math.min(left, window.innerWidth - own.width - 6))}px`;
        bubble.style.top = `${Math.max(6, Math.min(top, window.innerHeight - own.height - 6))}px`;
    };

    ['mouseover', 'focusin'].forEach((type) =>
        document.addEventListener(type, (event) => {
            const target = event.target.closest?.('[data-tip]');
            if (target) show(target);
        })
    );
    ['mouseout', 'focusout', 'click'].forEach((type) =>
        document.addEventListener(type, (event) => {
            if (event.target.closest?.('[data-tip]')) hide();
        })
    );
    document.addEventListener('keydown', (event) => event.key === 'Escape' && hide());
    window.addEventListener('scroll', hide, true);
}
