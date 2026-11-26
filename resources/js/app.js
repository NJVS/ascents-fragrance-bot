/**
 * Progressive enhancement helpers aligned with Modern Web Guidance:
 * 1. Polyfill <input type="checkbox" switch> semantics/appearance via root class so Livewire DOM morphing never strips switch styling.
 * 2. Announce transient toast status messages via ariaNotify() with centralized live-region fallback.
 */
if (!('switch' in HTMLInputElement.prototype)) {
    document.documentElement.classList.add('no-native-switch');

    const syncSwitchAria = (input) => {
        if (!(input instanceof HTMLInputElement) || !input.hasAttribute('switch')) {
            return;
        }
        input.setAttribute('role', 'switch');
        input.setAttribute('aria-checked', input.checked ? 'true' : 'false');
    };

    const enhanceSwitches = (root = document) => {
        root.querySelectorAll('input[type="checkbox"][switch]').forEach(syncSwitchAria);
    };

    document.addEventListener('DOMContentLoaded', () => enhanceSwitches());
    document.addEventListener('livewire:navigated', () => enhanceSwitches());
    document.addEventListener('livewire:init', () => {
        if (window.Livewire?.hook) {
            const handleMorph = ({ el }) => {
                if (el instanceof HTMLInputElement && el.hasAttribute('switch')) {
                    syncSwitchAria(el);
                } else if (el instanceof HTMLElement) {
                    enhanceSwitches(el);
                }
            };
            window.Livewire.hook('morph.updated', handleMorph);
            window.Livewire.hook('morph.added', handleMorph);
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.hasAttribute('switch')) {
            syncSwitchAria(event.target);
        }
    });
}

window.announceStatusMessage = (message) => {
    const text = typeof message === 'string' ? message.trim() : '';
    if (!text) {
        return;
    }

    if (typeof document.ariaNotify === 'function') {
        document.ariaNotify(text);
        return;
    }

    const region = document.getElementById('app-live-region');
    if (region) {
        region.textContent = '';
        requestAnimationFrame(() => {
            region.textContent = text;
        });
    }
};
