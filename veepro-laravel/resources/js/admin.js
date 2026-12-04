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

function initSidebar(shell) {
    const nav = shell.querySelector('.vp-sidebar-nav');
    const groups = [...shell.querySelectorAll('[data-sidebar-group]')];
    const search = shell.querySelector('[data-sidebar-search]');
    if (!nav || !groups.length) return;
    const stateKey = 'veepro-admin-sidebar-groups';
    const collapsedKey = 'veepro-admin-sidebar-collapsed';
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(stateKey) || '{}'); } catch { saved = {}; }
    const setGroup = (group, open, persist = true) => {
        group.classList.toggle('is-collapsed', !open);
        group.querySelector('[data-sidebar-group-toggle]')?.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (persist) { saved[group.dataset.sidebarGroup] = open; localStorage.setItem(stateKey, JSON.stringify(saved)); }
    };
    groups.forEach((group) => setGroup(group, saved[group.dataset.sidebarGroup] !== false, false));
    const active = shell.querySelector('.vp-nav-link.active')?.closest('[data-sidebar-group]');
    if (active) setGroup(active, true, false);
    shell.querySelectorAll('[data-sidebar-group-toggle]').forEach((button) => button.addEventListener('click', () => setGroup(button.closest('[data-sidebar-group]'), button.getAttribute('aria-expanded') !== 'true')));
    shell.querySelector('[data-sidebar-expand]')?.addEventListener('click', () => groups.forEach((group) => setGroup(group, true)));
    shell.querySelector('[data-sidebar-collapse]')?.addEventListener('click', () => groups.forEach((group) => setGroup(group, false)));
    const clearMarks = () => shell.querySelectorAll('.vp-nav-link mark').forEach((mark) => mark.replaceWith(document.createTextNode(mark.textContent || '')));
    const filter = () => {
        const query = (search?.value || '').trim().toLowerCase();
        clearMarks();
        let count = 0;
        groups.forEach((group) => {
            const links = [...group.querySelectorAll('.vp-nav-link')];
            const matched = !query || links.some((link) => (link.dataset.navLabel || link.textContent).toLowerCase().includes(query));
            links.forEach((link) => {
                const hit = !query || (link.dataset.navLabel || link.textContent).toLowerCase().includes(query);
                link.hidden = !hit;
                if (hit) {
                    count += 1;
                    if (query) {
                        const span = link.querySelector('span:last-child');
                        if (span) span.innerHTML = span.textContent.replace(new RegExp(`(${query.replace(/[.*+?^${}()|[\\]\\\\]/g, '\\\\$&')})`, 'ig'), '<mark>$1</mark>');
                    }
                }
            });
            group.hidden = !matched;
            if (query && matched) setGroup(group, true, false);
        });
        const noResults = shell.querySelector('[data-sidebar-no-results]');
        if (noResults) noResults.hidden = count !== 0;
        const clear = shell.querySelector('[data-sidebar-search-clear]');
        if (clear) clear.style.display = query ? 'block' : 'none';
    };
    search?.addEventListener('input', filter);
    shell.querySelector('[data-sidebar-search-clear]')?.addEventListener('click', () => { search.value = ''; search.focus(); filter(); });
    search?.addEventListener('keydown', (event) => { if (event.key === 'Escape') { search.value = ''; filter(); } });
    const sidebarCollapsed = localStorage.getItem(collapsedKey) === '1';
    shell.classList.toggle('sidebar-collapsed', sidebarCollapsed);
    shell.querySelector('[data-menu-toggle]')?.addEventListener('dblclick', () => { const next = !shell.classList.contains('sidebar-collapsed'); shell.classList.toggle('sidebar-collapsed', next); localStorage.setItem(collapsedKey, next ? '1' : '0'); });
    nav.addEventListener('keydown', (event) => {
        if (!['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) return;
        const items = [...nav.querySelectorAll('.vp-nav-link:not([hidden])')]; const index = items.indexOf(document.activeElement);
        if (event.key === 'Enter' && index >= 0) { document.activeElement.click(); return; }
        if (items.length) { event.preventDefault(); items[Math.max(0, Math.min(items.length - 1, index + (event.key === 'ArrowDown' ? 1 : -1)))].focus(); }
    });
}

function initCustomSelects() {
    document.querySelectorAll('select:not([data-native-select])').forEach((select) => {
        if (select.closest('.vp-custom-select')) return;
        const wrapper = document.createElement('div'); wrapper.className = 'vp-custom-select';
        select.parentNode.insertBefore(wrapper, select); wrapper.appendChild(select);
        const button = document.createElement('button'); button.type = 'button'; button.className = 'vp-custom-select-button'; button.setAttribute('aria-haspopup', 'listbox');
        const menu = document.createElement('div'); menu.className = 'vp-custom-select-menu'; menu.setAttribute('role', 'listbox');
        const update = () => { const selected = [...select.selectedOptions]; button.firstChild?.remove(); button.append(document.createTextNode(selected.map((option) => option.textContent).join(', ') || 'Select an option')); menu.querySelectorAll('.vp-custom-select-option').forEach((option, index) => option.classList.toggle('is-selected', selected.some((item) => item.value === select.options[index].value))); };
        [...select.options].forEach((option, index) => { const item = document.createElement('button'); item.type = 'button'; item.className = 'vp-custom-select-option'; item.textContent = option.textContent; item.disabled = option.disabled; item.addEventListener('click', () => { if (select.multiple) option.selected = !option.selected; else select.selectedIndex = index; select.dispatchEvent(new Event('change', { bubbles: true })); update(); if (!select.multiple) wrapper.classList.remove('is-open'); button.focus(); }); menu.append(item); });
        button.addEventListener('click', () => { document.querySelectorAll('.vp-custom-select.is-open').forEach((other) => { if (other !== wrapper) other.classList.remove('is-open'); }); wrapper.classList.toggle('is-open'); });
        select.addEventListener('change', update); wrapper.append(button, menu); update();
    });
    document.addEventListener('click', (event) => { if (!event.target.closest('.vp-custom-select')) document.querySelectorAll('.vp-custom-select.is-open').forEach((item) => item.classList.remove('is-open')); });
}

function initGlobalSearch(shell) {
    const input = shell.querySelector('[data-global-search]');
    if (!input) return;
    const links = [...shell.querySelectorAll('.vp-nav-link')].map((link) => ({ label: link.dataset.navLabel || link.textContent.trim(), href: link.href }));
    let palette;
    const close = () => { palette?.remove(); palette = null; };
    const render = () => {
        const query = input.value.trim().toLowerCase();
        if (!query) { close(); return; }
        if (!palette) { palette = document.createElement('div'); palette.className = 'vp-command-palette'; input.closest('.vp-global-search').append(palette); }
        const results = links.filter((item) => item.label.toLowerCase().includes(query)).slice(0, 12);
        palette.innerHTML = results.length ? results.map((item, index) => `<a href="${item.href}" data-command-index="${index}"><span>${item.label}</span><small>Navigate</small></a>`).join('') : '<div class="vp-command-empty">No matching pages.</div>';
    };
    input.addEventListener('input', render);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') { input.value = ''; close(); input.blur(); }
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); input.focus(); input.select(); }
        if (event.key === 'Enter') palette?.querySelector('a')?.click();
    });
    document.addEventListener('click', (event) => { if (!event.target.closest('.vp-global-search')) close(); });
    document.addEventListener('keydown', (event) => { if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); input.focus(); input.select(); } });
}

function initAdmin() {
    const shell = document.querySelector('.admin-shell');
    if (!shell) return;
    initSidebar(shell);
    initCustomSelects();
    initGlobalSearch(shell);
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
