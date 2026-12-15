export function moveMenuFocus(event: KeyboardEvent) {
    if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        return;
    }

    event.preventDefault();
    const menu = event.currentTarget as HTMLElement;
    const buttons = [
        ...menu.querySelectorAll<HTMLButtonElement>('button:enabled'),
    ];
    const current = buttons.findIndex(
        (button) => button === document.activeElement,
    );

    if (event.key === 'Home' || (current < 0 && event.key === 'ArrowDown')) {
        buttons[0]?.focus();
    } else if (event.key === 'End' || current < 0) {
        buttons.at(-1)?.focus();
    } else {
        const step = event.key === 'ArrowUp' ? -1 : 1;
        buttons[(current + step + buttons.length) % buttons.length]?.focus();
    }
}
