/**
 * EnergyHost public site: currency engine (shared with the client area) + the original EnergyHost enhancements.
 * The site works without JS: forms post, the currency switcher links set a cookie, tabs show their first panel.
 */
import { initCurrency, setCycle } from './currency';
import { initUi } from './ui';
import { initChat } from './chat';

initCurrency();
initUi();
initChat();

// Billing toggle (Monthly / Yearly): switches the surrounding [data-cycle-scope], so prices, "Billed" lines and the
// hidden cycle inputs of the "Choose" forms follow it.
document.querySelectorAll('[data-billing]').forEach((group) => {
    group.addEventListener('click', (ev) => {
        const btn = ev.target.closest('button[data-cycle]');
        if (!btn) return;
        group.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        const scope = group.closest('[data-cycle-scope]');
        if (scope) setCycle(scope, btn.dataset.cycle);
    });
});

// Tabs
document.querySelectorAll('[role="tablist"]').forEach((list) => {
    const tabs = [...list.querySelectorAll('[role="tab"]')];
    const select = (tab) => tabs.forEach((t) => {
        const on = t === tab;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        const panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) panel.hidden = !on;
    });
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => select(t));
        t.addEventListener('keydown', (ev) => {
            if (ev.key !== 'ArrowRight' && ev.key !== 'ArrowLeft') return;
            const n = tabs[(i + (ev.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
            select(n);
            n.focus();
        });
    });
});

// Sign-up: business account -> company + tax ID fields
const acct = document.querySelectorAll('input[name="account_type"]');
const biz = document.getElementById('biz-fields');
if (acct.length && biz) {
    const sync = () => {
        const isBiz = document.querySelector('input[name="account_type"]:checked')?.value === 'business';
        biz.hidden = !isBiz;
        biz.querySelectorAll('input[data-biz-required]').forEach((i) => { i.required = isBiz; });
    };
    acct.forEach((r) => r.addEventListener('change', sync));
    sync();
}

// GSTIN: uppercase while typing
document.querySelectorAll('input[name="gstin"], input[data-upper]').forEach((g) => {
    g.addEventListener('input', () => {
        const p = g.selectionStart;
        g.value = g.value.toUpperCase().replace(/\s/g, '');
        try { g.setSelectionRange(p, p); } catch { /* type without selection */ }
    });
});
