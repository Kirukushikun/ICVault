/* =============================================================
   Progressive Web App wiring: service worker registration, and the state
   behind the custom install button.

   Why the install state lives here rather than in the Blade component:
   `beforeinstallprompt` fires once, early, and the app navigates with
   `wire:navigate`, which swaps the whole body. An Alpine component holding
   the event would be destroyed on the first navigation and the button would
   never come back. This file is loaded from <head> with Vite's
   navigate-track attribute, so it is evaluated once per hard load and its
   module scope survives every soft navigation after that.
   ============================================================= */

/** Single source of truth for install state, deliberately outside Alpine. */
const pwa = {
    /** The deferred BeforeInstallPromptEvent, or null once used/never fired. */
    deferred: null,
    installed: false,
};

/* ---------- environment ---------- */

/** Already installed and launched from the home screen — nothing to offer. */
function isStandalone() {
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: window-controls-overlay)').matches ||
        // Safari's own flag; it does not report a standalone display-mode.
        window.navigator.standalone === true
    );
}

/**
 * iOS Safari never fires `beforeinstallprompt`, so it needs the instructional
 * path instead. Two wrinkles: iPadOS 13+ reports itself as a Mac, and the
 * other iOS browsers are WebKit underneath but none of them expose
 * "Add to Home Screen" — telling a Chrome-on-iOS reader to look for it would
 * send them hunting for a menu item that isn't there.
 */
function isIosSafari() {
    const ua = window.navigator.userAgent;

    const isIos =
        /iPad|iPhone|iPod/.test(ua) ||
        (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);

    return isIos && !/CriOS|FxiOS|EdgiOS|OPiOS/i.test(ua);
}

/* Remembering a dismissal is the difference between a hint and a nag. */
const IOS_HINT_DISMISSED = 'icvault:ios-install-dismissed';

function iosHintDismissed() {
    try {
        return window.localStorage.getItem(IOS_HINT_DISMISSED) === '1';
    } catch {
        // Private mode can throw on access; treat it as "not dismissed".
        return false;
    }
}

function rememberIosDismissal() {
    try {
        window.localStorage.setItem(IOS_HINT_DISMISSED, '1');
    } catch {
        /* Nothing to do — the hint simply returns next visit. */
    }
}

/* ---------- install prompt capture ---------- */

window.addEventListener('beforeinstallprompt', (event) => {
    // Without this the browser shows its own mini-infobar and the custom
    // button becomes a second, competing affordance.
    event.preventDefault();

    pwa.deferred = event;
    window.dispatchEvent(new CustomEvent('pwa:installable'));
});

window.addEventListener('appinstalled', () => {
    pwa.deferred = null;
    pwa.installed = true;

    window.dispatchEvent(new CustomEvent('pwa:installed'));
    window.dispatchEvent(
        new CustomEvent('toast', { detail: { message: '✓ ICVault installed' } })
    );
});

/* ---------- the component behind <x-install-prompt /> ---------- */

document.addEventListener('alpine:init', () => {
    window.Alpine.data('installPrompt', () => ({
        canInstall: false,
        showIosHint: false,
        busy: false,

        init() {
            this.sync();

            // Re-read module state rather than trusting local state: after a
            // wire:navigate this component is brand new, but `pwa` is not.
            const resync = () => this.sync();

            window.addEventListener('pwa:installable', resync);
            window.addEventListener('pwa:installed', resync);
        },

        sync() {
            if (isStandalone() || pwa.installed) {
                this.canInstall = false;
                this.showIosHint = false;

                return;
            }

            this.canInstall = pwa.deferred !== null;

            // Only ever the fallback: if a real prompt is available, use it.
            this.showIosHint = !this.canInstall && isIosSafari() && !iosHintDismissed();
        },

        async install() {
            if (!pwa.deferred || this.busy) {
                return;
            }

            this.busy = true;

            try {
                pwa.deferred.prompt();

                const { outcome } = await pwa.deferred.userChoice;

                if (outcome === 'dismissed') {
                    window.dispatchEvent(
                        new CustomEvent('toast', { detail: { message: 'Install cancelled' } })
                    );
                }
            } finally {
                // The event is single-use whatever the reader chose. If they
                // declined, the browser decides when to offer another one, and
                // the listener above will pick it up.
                pwa.deferred = null;
                this.canInstall = false;
                this.busy = false;
            }
        },

        dismissIosHint() {
            this.showIosHint = false;
            rememberIosDismissal();
        },
    }));
});

/* =============================================================
   ICVault's own confirm, alert and prompt, used wherever the browser's
   plain pop-ups would have been:

     await vault.confirm({ title, message, ok, danger })  -> true | false
     await vault.alert(message, title)
     await vault.prompt({ title, value, ok })             -> string | null
   ============================================================= */

function openModal({ title, message = '', ok = 'OK', cancel = 'Cancel', danger = false, value = null }) {
    return new Promise((resolve) => {
        const make = (tag, props = {}) => Object.assign(document.createElement(tag), props);
        const dialog = make('dialog', { className: 'v-modal' });
        const form = make('form', { method: 'dialog' });
        const heading = make('h2', { textContent: title, id: 'vModalTitle' });
        const actions = make('div', { className: 'v-acts' });
        let input = null;

        dialog.setAttribute('aria-labelledby', 'vModalTitle');
        form.append(heading);

        // Text is only ever set as text: file and category names end up in here.
        if (message) form.append(make('p', { textContent: message }));

        if (value !== null) {
            input = make('input', { className: 'v-input', value, maxLength: 120 });
            input.setAttribute('aria-labelledby', 'vModalTitle');
            form.append(input);
        }

        if (cancel) {
            const no = make('button', { type: 'button', className: 'v-btn', textContent: cancel });
            no.onclick = () => dialog.close();
            // Something destructive starts on Cancel, so a stray Enter is harmless.
            no.autofocus = danger;
            actions.append(no);
        }

        const yes = make('button', { className: 'v-btn primary', value: 'ok', textContent: ok });
        yes.autofocus = !danger && value === null;
        actions.append(yes);
        if (input) input.autofocus = true;

        form.append(actions);
        dialog.append(form);

        // A click on the dialog itself, rather than the form in it, is the backdrop.
        dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
        dialog.addEventListener('close', () => {
            const accepted = dialog.returnValue === 'ok';
            dialog.remove();
            resolve(input ? (accepted ? input.value : null) : accepted);
        });

        document.body.append(dialog);
        dialog.showModal();
        input?.select();
    });
}

window.vault = {
    confirm: (options) => openModal({ ok: 'Confirm', ...options }),
    alert: (message, title = 'Something went wrong') => openModal({ title, message, cancel: null }),
    prompt: (options) => openModal({ value: '', ...options }),
};

/* wire:confirm asks through the same dialog. Livewire won't let its own
   directive be replaced by name, so this runs right after it and swaps out how
   it asks. */
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('directive.init', ({ el, directive }) => {
        if (directive.value !== 'confirm') return;

        el.__livewire_confirm = async (action) => {
            // Read at click time: the question can change, or go away, between renders.
            const text = el.getAttribute('wire:confirm');

            if (text === null) return action();

            // "Delete this? It can't be undone." is a heading and a detail.
            const [, title = text, message = ''] = text.match(/^(.*?\?)\s*(.*)$/s) ?? [];
            const verb = title.split(' ')[0];
            const danger = ['Delete', 'Discard', 'Reset'].includes(verb);

            if (await window.vault.confirm({ title, message, danger, ok: danger ? verb : 'Confirm' })) action();
        };
    });
});

/* ---------- phone: keep the chosen item in sight in sideways strips ----------
   On a phone the sidebar and a guide's step list become one row that scrolls
   sideways (see app.css). Without this, the open page's link or the current
   step can sit off to the right where nobody sees it. Only the strip scrolls,
   never the page, and only while the strip actually overflows. */

const phone = window.matchMedia('(max-width: 820px)');

function revealInStrip(strip, item) {
    if (!strip || !item || strip.scrollWidth <= strip.clientWidth) return;
    const box = strip.getBoundingClientRect();
    const at = item.getBoundingClientRect();
    if (at.left < box.left || at.right > box.right) {
        strip.scrollBy({ left: at.left - box.left - 24, behavior: 'smooth' });
    }
}

function revealCurrentNav() {
    if (!phone.matches) return;
    const strip = document.querySelector('[data-app-nav]');
    revealInStrip(strip, strip?.querySelector('.nav-item.active') ?? strip?.querySelector('.nav-item.bg-white\\/5'));
}

function watchGuideSteps() {
    document.querySelectorAll('.visualizer-guide .grid > [role="tablist"]').forEach((strip) => {
        if (strip.__stepWatch) return;
        strip.__stepWatch = new MutationObserver(() => {
            if (phone.matches) revealInStrip(strip, strip.querySelector('.active'));
        });
        strip.__stepWatch.observe(strip, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
    });
}

document.addEventListener('DOMContentLoaded', () => { revealCurrentNav(); watchGuideSteps(); });
document.addEventListener('livewire:navigated', revealCurrentNav);

/* ---------- service worker ---------- */

if ('serviceWorker' in navigator) {
    // After load: registration competes with the page's own resources
    // otherwise, and nothing here is needed for first paint.
    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register('/service-worker.js', {
                scope: '/',
                // The worker script itself must never come from the HTTP
                // cache, or an update can go unnoticed for as long as its
                // max-age.
                updateViaCache: 'none',
            })
            .catch((error) => {
                // A failed registration costs nothing but offline support, so
                // it is reported and swallowed rather than thrown.
                console.warn('[ICVault] Service worker registration failed:', error);
            });
    });
}
