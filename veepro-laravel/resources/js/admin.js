const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const focusable = (root) => [...root.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')];

function showConfirm(form) {
    const existing = document.querySelector('[data-vp-confirm]');
    existing?.remove();
    const modal = document.createElement('div');
    modal.dataset.vpConfirm = 'true';
    modal.className = 'vp-modal-backdrop';
    modal.innerHTML = `<section class="vp-modal" role="dialog" aria-modal="true" aria-labelledby="vp-confirm-title"><div class="vp-modal-icon">!</div><h2 id="vp-confirm-title">${form.dataset.confirmTitle || 'Confirm this action'}</h2><p>${form.dataset.confirm || 'This action cannot be undone.'}</p><div class="vp-modal-actions"><button type="button" class="secondary" data-vp-cancel>Cancel</button><button type="button" class="danger" data-vp-confirm-action>Continue</button></div></section>`;
    document.body.append(modal);
    const cancel = modal.querySelector('[data-vp-cancel]');
    const confirm = modal.querySelector('[data-vp-confirm-action]');
    const close = () => modal.remove();
    cancel.addEventListener('click', close);
    modal.addEventListener('click', (event) => { if (event.target === modal) close(); });
    confirm.addEventListener('click', () => { confirm.disabled = true; confirm.textContent = 'Working…'; form.dataset.confirmed = 'true'; form.requestSubmit(); });
    modal._onKeydown = (event) => { if (event.key === 'Escape') close(); if (event.key === 'Tab') { const items = focusable(modal); if (!items.length) return; const first = items[0]; const last = items.at(-1); if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } } };
    document.addEventListener('keydown', modal._onKeydown);
    modal.addEventListener('remove', () => document.removeEventListener('keydown', modal._onKeydown), { once: true });
    cancel.focus();
}

function initAdmin() {
    const shell = document.querySelector('.admin-shell');
    if (!shell) return;
    document.body.classList.add('vp-motion-ready');
    document.querySelectorAll('a,button').forEach((element) => element.classList.add('vp-interactive'));
    document.querySelectorAll('form').forEach((form) => {
        if (form.getAttribute('onsubmit')?.includes('confirm(')) { form.removeAttribute('onsubmit'); form.dataset.confirm = 'Remove this record? This operation cannot be undone.'; }
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirm && form.dataset.confirmed !== 'true') { event.preventDefault(); showConfirm(form); return; }
            const submit = event.submitter || form.querySelector('button[type="submit"]');
            if (submit && !submit.disabled) { submit.disabled = true; submit.dataset.originalLabel = submit.textContent; submit.innerHTML = '<span class="vp-spinner" aria-hidden="true"></span>' + (submit.dataset.loadingLabel || 'Saving…'); }
        });
    });
    document.querySelectorAll('.vp-drawer-backdrop').forEach((layer) => {
        const drawer = layer.querySelector('.vp-drawer, .users-drawer');
        if (!drawer) return;
        const items = focusable(drawer); items[0]?.focus();
        const onKeydown = (event) => { if (event.key === 'Escape') layer.querySelector('a[aria-label*="Close"], .users-close')?.click(); if (event.key === 'Tab' && items.length) { if (event.shiftKey && document.activeElement === items[0]) { event.preventDefault(); items.at(-1).focus(); } else if (!event.shiftKey && document.activeElement === items.at(-1)) { event.preventDefault(); items[0].focus(); } } };
        document.addEventListener('keydown', onKeydown);
        layer.addEventListener('click', (event) => { if (event.target === layer && !drawer.querySelector(':invalid')) layer.querySelector('a[aria-label*="Close"], .users-close')?.click(); });
    });
    document.querySelectorAll('details').forEach((detail) => detail.addEventListener('toggle', () => { if (!detail.open) return; document.querySelectorAll('details[open]').forEach((other) => { if (other !== detail && (other.classList.contains('vp-header-menu') || other.classList.contains('vp-profile-menu'))) other.removeAttribute('open'); }); }));
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') document.querySelectorAll('details[open]').forEach((detail) => detail.removeAttribute('open')); });
    document.querySelectorAll('[data-toast-close]').forEach((button) => button.addEventListener('click', () => button.closest('.vp-toast')?.remove()));
    document.querySelectorAll('.vp-toast').forEach((toast) => { let timer = window.setTimeout(() => toast.remove(), 5000); toast.addEventListener('mouseenter', () => { window.clearTimeout(timer); toast.classList.add('is-paused'); }); toast.addEventListener('mouseleave', () => { toast.classList.remove('is-paused'); timer = window.setTimeout(() => toast.remove(), 2500); }); });
    document.querySelectorAll('[data-select-group]').forEach((button) => button.addEventListener('click', () => { const fieldset = button.closest('fieldset'); const boxes = [...fieldset.querySelectorAll('input[type="checkbox"]')]; const select = boxes.some((box) => !box.checked); boxes.forEach((box) => { box.checked = select; }); button.textContent = select ? 'Clear all' : 'Select all'; }));
    document.querySelectorAll('[data-settings]').forEach((root) => {
        const buttons = [...root.querySelectorAll('[data-settings-tab]')];
        const sections = [...root.querySelectorAll('[data-settings-section]')];
        const activate = (key) => {
            buttons.forEach((button) => { const active = button.dataset.settingsTab === key; button.classList.toggle('is-active', active); button.setAttribute('aria-selected', active ? 'true' : 'false'); });
            sections.forEach((section) => { section.hidden = section.dataset.settingsSection !== key; });
        };
        buttons.forEach((button) => button.addEventListener('click', () => activate(button.dataset.settingsTab)));
        activate(buttons.find((button) => button.classList.contains('is-active'))?.dataset.settingsTab || buttons[0]?.dataset.settingsTab);
    });
    document.querySelectorAll('[data-analytics-tabs]').forEach((root) => {
        const buttons = [...root.querySelectorAll('[data-analytics-tab]')];
        const panels = [...document.querySelectorAll('[data-analytics-panel]')];
        const activate = (key) => { buttons.forEach((button) => button.classList.toggle('is-active', button.dataset.analyticsTab === key)); panels.forEach((panel) => { panel.hidden = panel.dataset.analyticsPanel !== key; }); };
        buttons.forEach((button) => button.addEventListener('click', () => activate(button.dataset.analyticsTab)));
        activate(buttons[0]?.dataset.analyticsTab);
    });
}

if (!prefersReducedMotion) document.documentElement.classList.add('vp-motion');
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAdmin); else initAdmin();
