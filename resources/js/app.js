// Atlas front-end. Livewire brings Alpine; this file adds the service worker, the offline banner,
// the account picker and amount input helpers. Kept small: it is downloaded once and cached.

if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname.endsWith('.localhost'))) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

const setOnline = () => document.documentElement.toggleAttribute('data-offline', !navigator.onLine);
addEventListener('online', setOnline);
addEventListener('offline', setOnline);
setOnline();

document.addEventListener('click', (e) => {
    if (e.target.closest('[data-print]')) { e.preventDefault(); window.print(); }
});

// "12,500.5" → "12500.5"; also accepts Persian/Arabic digits typed on phone keyboards.
const toLatin = (s) => String(s ?? '').replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[٫]/g, '.').replace(/[٬,\s]/g, '');
const group = (s) => { const [i, f] = toLatin(s).split('.'); const g = (i || '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ','); return f !== undefined ? g + '.' + f.slice(0, 4) : g; };

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    // <input x-data x-amount wire:model="amount">: shows 12,500 while typing, sends 12500 to the server.
    Alpine.directive('amount', (el) => {
        el.setAttribute('inputmode', 'decimal');
        el.setAttribute('dir', 'ltr');
        el.addEventListener('input', () => {
            const pos = el.value.length - el.selectionStart;
            const raw = toLatin(el.value).replace(/[^\d.]/g, '').replace(/(\..*)\./g, '$1');
            el.value = group(raw);
            el.setSelectionRange(el.value.length - pos, el.value.length - pos);
            el.dataset.raw = raw;
        });
    });

    // <input x-latin>: emails, passwords and addresses are always English. Persian/Arabic digits become
    // 0-9; any other non-English letter is removed and a hint asks to switch the keyboard.
    Alpine.directive('latin', (el, { modifiers }) => {
        el.setAttribute('dir', 'ltr');
        el.setAttribute('lang', 'en');
        el.setAttribute('autocapitalize', 'off');
        el.setAttribute('autocorrect', 'off');
        el.setAttribute('spellcheck', 'false');
        const hint = el.closest('[data-field]')?.querySelector('[data-latin-hint]');
        el.addEventListener('input', () => {
            let v = el.value.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
            const clean = modifiers.includes('lower') ? v.toLowerCase() : v;
            const ascii = clean.replace(/[^\x20-\x7E]/g, '');
            if (ascii !== el.value) {
                const pos = el.selectionStart - (el.value.length - ascii.length);
                el.value = ascii;
                try { el.setSelectionRange(pos, pos); } catch (e) {}
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (hint && clean !== ascii) { hint.hidden = false; clearTimeout(hint._t); hint._t = setTimeout(() => (hint.hidden = true), 3500); }
        });
    });

    // Searchable account picker bound with wire:model; asks the server for at most 12 matches.
    Alpine.data('accountPicker', (opts = {}) => ({
        value: null, label: opts.label || '', q: '', open: false, items: [], active: 0, loading: false, timer: null,
        url: opts.url, types: opts.types || '',
        init() { this.$watch('value', (v) => { if (!v) this.label = ''; }); },
        search() {
            clearTimeout(this.timer);
            this.timer = setTimeout(async () => {
                this.loading = true;
                try {
                    const r = await fetch(`${this.url}?q=${encodeURIComponent(toLatin(this.q) || this.q)}&types=${this.types}`, { headers: { Accept: 'application/json' } });
                    this.items = await r.json(); this.active = 0; this.open = true;
                } catch (e) { this.items = []; }
                this.loading = false;
            }, 220);
        },
        pick(i) {
            const it = this.items[i]; if (!it) return;
            this.value = it.id; this.label = `${it.name} · #${it.n}`; this.q = ''; this.open = false;
        },
        clear() { this.value = null; this.label = ''; this.q = ''; this.$nextTick(() => this.$refs.q?.focus()); },
        key(e) {
            if (e.key === 'ArrowDown') { this.active = Math.min(this.active + 1, this.items.length - 1); e.preventDefault(); }
            if (e.key === 'ArrowUp') { this.active = Math.max(this.active - 1, 0); e.preventDefault(); }
            if (e.key === 'Enter' && this.open) { this.pick(this.active); e.preventDefault(); }
            if (e.key === 'Escape') this.open = false;
        },
    }));
});
