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

function initBulkImport() {
    document.querySelectorAll('[data-import-drawer]').forEach((drawer) => {
        const layer = drawer.closest('[data-import-backdrop]'); const eyebrow = drawer.querySelector('.eyebrow'); const module = eyebrow?.textContent.trim().toLowerCase() || ''; const fileInput=drawer.querySelector('[data-import-file]'); const drop=drawer.querySelector('[data-import-dropzone]'); const next=drawer.querySelector('[data-import-next]'); let file=null; let preview=null;
        const panels={upload:drawer.querySelector('[data-import-panel="upload"]'),preview:drawer.querySelector('[data-import-panel="preview"]'),result:drawer.querySelector('[data-import-panel="result"]')};
        const show=(name)=>{Object.entries(panels).forEach(([key,p])=>{if(p)p.hidden=key!==name;});drawer.querySelectorAll('[data-import-step-label]').forEach((s)=>s.classList.toggle('is-active',s.dataset.importStepLabel===(name==='upload'?'1':name==='preview'?'2':'3')));};
        const open=()=>{layer.hidden=false;requestAnimationFrame(()=>layer.classList.add('is-open'));show('upload');}; const close=()=>{layer.classList.remove('is-open');setTimeout(()=>{layer.hidden=true;},350);};
        const render=(data)=>{preview=data;const summary=drawer.querySelector('[data-import-summary]');summary.replaceChildren();Object.entries(data.counts||{}).forEach(([k,v])=>{const s=document.createElement('span');s.textContent=`${k}: ${v}`;summary.append(s);});const mapping=drawer.querySelector('[data-import-mapping]');mapping.replaceChildren();(data.fields||[]).forEach((field)=>{const label=document.createElement('label');label.textContent=field;const select=document.createElement('select');select.dataset.importMap=field;const blank=document.createElement('option');blank.value='';blank.textContent='Ignore';select.append(blank);(data.headers||[]).forEach((header)=>{const option=document.createElement('option');option.value=header;option.textContent=header;option.selected=data.mapping?.[field]===header;select.append(option);});label.append(select);mapping.append(label);});const head=drawer.querySelector('[data-import-head]');head.replaceChildren();(data.fields||[]).forEach((field)=>{const th=document.createElement('th');th.textContent=field;head.append(th);});const body=drawer.querySelector('[data-import-body]');body.replaceChildren();(data.rows||[]).forEach((row)=>{const tr=document.createElement('tr');(data.fields||[]).forEach((field)=>{const td=document.createElement('td');td.textContent=row[field]??'';tr.append(td);});body.append(tr);});const errors=drawer.querySelector('[data-import-errors]');errors.replaceChildren();(data.errors||[]).slice(0,100).forEach((e)=>{const p=document.createElement('p');p.textContent=`Row ${e.row}: ${e.message}`;errors.append(p);});show('preview');next.disabled=false;next.textContent='Import records →';};
        const csrf=()=>document.querySelector('meta[name="csrf-token"]')?.content||'';
        const requestPreview=async()=>{const fd=new FormData();if(file)fd.append('file',file);const response=await fetch(`/admin/module/${encodeURIComponent(module)}/import/preview`,{method:'POST',headers:{'X-CSRF-TOKEN':csrf()},body:fd});const data=await response.json();if(!response.ok)throw new Error(data.message||'The file could not be read.');render(data);};
        const commit=async()=>{const mapping={};drawer.querySelectorAll('[data-import-map]').forEach((s)=>mapping[s.dataset.importMap]=s.value||null);const response=await fetch(`/admin/module/${encodeURIComponent(module)}/import/commit`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf()},body:JSON.stringify({previewId:preview.previewId,duplicateMode:drawer.querySelector('[data-import-duplicate]').value,mapping})});const data=await response.json();if(!response.ok)throw new Error(data.message||'Import failed.');drawer.querySelector('[data-import-result]').textContent=data.ok?`Import ${data.status}: ${data.successful||0} created, ${data.updated||0} updated, ${data.skipped||0} skipped, ${data.failed||0} failed.`:(data.message||'Import failed.');if(data.historyId){const report=drawer.querySelector('[data-import-error-report]');report.href=`/admin/module/import-history/${data.historyId}/errors`;report.hidden=!(data.failed>0);}show('result');next.disabled=true;next.textContent='Done';};
        const choose=(selected)=>{if(!selected)return;file=selected;next.disabled=false;drop.querySelector('p').textContent=`${file.name} · ${(file.size/1024/1024).toFixed(2)} MB`;};
        document.querySelector('[data-import-open]')?.addEventListener('click',open);drawer.querySelector('[data-import-close]')?.addEventListener('click',close);drawer.querySelector('[data-import-cancel]')?.addEventListener('click',close);drawer.querySelector('[data-import-browse]')?.addEventListener('click',()=>fileInput.click());fileInput?.addEventListener('change',()=>choose(fileInput.files[0]));drop?.addEventListener('dragover',(e)=>{e.preventDefault();drop.classList.add('is-dragging');});drop?.addEventListener('dragleave',()=>drop.classList.remove('is-dragging'));drop?.addEventListener('drop',(e)=>{e.preventDefault();drop.classList.remove('is-dragging');choose(e.dataTransfer.files[0]);});drop?.addEventListener('keydown',(e)=>{if(e.key==='Enter'||e.key===' ')fileInput.click();});next?.addEventListener('click',async()=>{next.disabled=true;try{if(!preview)await requestPreview();else await commit();}catch(error){window.alert(error.message);next.disabled=false;}});layer?.addEventListener('click',(e)=>{if(e.target===layer)close();});
    });
}

function initAdmin() {
    const shell = document.querySelector('.admin-shell');
    if (!shell) return;
    initSidebar(shell);
    initCustomSelects();
    initGlobalSearch(shell);
    initBulkImport();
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
