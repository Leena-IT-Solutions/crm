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

// Persistent session & CSRF token keep-alive for long-lived tabs (Google-style stay-signed-in)
let lastSessionPing = Date.now();
const SESSION_PING_INTERVAL_MS = 15 * 60 * 1000;

async function refreshSessionToken() {
    if (document.visibilityState === 'hidden') {
        return;
    }

    try {
        const res = await fetch('/keep-alive', {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        if (res.ok) {
            const data = await res.json();
            if (data.csrf_token) {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) {
                    meta.setAttribute('content', data.csrf_token);
                }
            }
            lastSessionPing = Date.now();
        }
    } catch (_) {
        // Ignore transient offline errors
    }
}

setInterval(refreshSessionToken, SESSION_PING_INTERVAL_MS);

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && Date.now() - lastSessionPing > 5 * 60 * 1000) {
        refreshSessionToken();
    }
});

// Silently reload instead of showing a 419 error dialog if a sleeping tab wakes up with a stale CSRF token
document.addEventListener('livewire:init', () => {
    if (typeof window.Livewire !== 'undefined') {
        window.Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => {
                if (status === 419) {
                    preventDefault();
                    window.location.reload();
                }
            });
        });
    }
});
