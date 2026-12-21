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

// Accessible Copy Button with Invoker Commands + progressive fallback (modern-web-guidance: copy-button)
const copyTimers = new WeakMap();
let lastCopyAnnouncement = '';

function legacyClipboardCopy(text) {
    const previousFocus = document.activeElement;
    const field = Object.assign(document.createElement('textarea'), { value: text });
    field.setAttribute('readonly', '');
    field.style.cssText = 'position:fixed;inset-block-start:0;opacity:0';
    document.body.append(field);
    field.select();
    try {
        return document.execCommand('copy');
    } finally {
        field.remove();
        previousFocus?.focus({ preventScroll: true });
    }
}

function reportCopyResult(button, ok) {
    const tip = button.nextElementSibling;
    clearTimeout(copyTimers.get(button));
    button.removeAttribute('data-copied');
    button.removeAttribute('data-failed');

    let message = ok ? 'Copied' : 'Copy failed';
    if (message === lastCopyAnnouncement) {
        message += '\u00A0';
    }
    lastCopyAnnouncement = message;

    if (tip) {
        tip.textContent = '';
    }
    void button.offsetWidth;
    button.setAttribute(ok ? 'data-copied' : 'data-failed', '');
    if (tip) {
        requestAnimationFrame(() => {
            tip.textContent = message;
        });
    }

    copyTimers.set(
        button,
        setTimeout(() => {
            button.removeAttribute('data-copied');
            button.removeAttribute('data-failed');
            if (tip) {
                tip.textContent = '';
            }
        }, 2000)
    );
}

async function copyTargetText(button, target) {
    const text = target.matches('input, textarea') ? target.value : target.innerText.trim();
    if (!text) {
        return;
    }

    try {
        await navigator.clipboard.writeText(text);
        reportCopyResult(button, true);
    } catch {
        if (legacyClipboardCopy(text)) {
            reportCopyResult(button, true);
        } else {
            reportCopyResult(button, false);
        }
    }
}

if ('CommandEvent' in window) {
    document.addEventListener(
        'command',
        (event) => {
            if (event.command && event.command.startsWith('--copy')) {
                copyTargetText(event.source, event.target);
            }
        },
        true
    );
} else {
    document.addEventListener('click', (event) => {
        if (event.defaultPrevented) {
            return;
        }
        const button = event.target.closest('button[command^="--copy"]');
        if (!button) {
            return;
        }
        const target = document.getElementById(button.getAttribute('commandfor'));
        if (target) {
            copyTargetText(button, target);
        }
    });
}
