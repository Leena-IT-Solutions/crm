// Progressive light-dismiss fallback for <dialog closedby="any"> where closedBy is unsupported
function bindDialogLightDismiss(root = document) {
    if ('closedBy' in HTMLDialogElement.prototype) {
        return;
    }

    const outside = (e, dialog) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };

    for (const dialog of root.querySelectorAll('dialog[closedby="any"]:not([data-light-dismiss])')) {
        dialog.dataset.lightDismiss = '1';
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
            pressedOutside = outside(e, dialog);
        });
        dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && outside(e, dialog)) {
                dialog.close();
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => bindDialogLightDismiss());
document.addEventListener('livewire:navigated', () => bindDialogLightDismiss());
