const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const focusable = (root) => [...root.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')];

function showConfirm(form) {
    const previousFocus = document.activeElement;
    const existing = document.querySelector('[data-vp-confirm]');
    existing?.remove();
    const modal = document.createElement('div');
    modal.dataset.vpConfirm = 'true';
    modal.className = 'vp-modal-backdrop';
    modal.innerHTML = `<section class="vp-modal" role="dialog" aria-modal="true" aria-labelledby="vp-confirm-title"><div class="vp-modal-icon" aria-hidden="true">🗑</div><h2 id="vp-confirm-title">${form.dataset.confirmTitle || 'Confirm this action'}</h2><p>${form.dataset.confirm || 'This action cannot be undone.'}</p><div class="vp-modal-actions"><button type="button" class="secondary" data-vp-cancel>Cancel</button><button type="button" class="danger" data-vp-confirm-action>${(form.dataset.confirmTitle || '').toLowerCase().includes('delete') ? 'Delete' : 'Continue'}</button></div></section>`;
    document.body.append(modal);
    const cancel = modal.querySelector('[data-vp-cancel]');
    const confirm = modal.querySelector('[data-vp-confirm-action]');
    const close = () => { document.removeEventListener('keydown', modal._onKeydown); modal.remove(); if (previousFocus instanceof HTMLElement) previousFocus.focus(); };
    cancel.addEventListener('click', close);
    modal.addEventListener('click', (event) => { if (event.target === modal) close(); });
    confirm.addEventListener('click', () => { confirm.disabled = true; confirm.textContent = 'Working…'; form.dataset.confirmed = 'true'; form.requestSubmit(); });
    modal._onKeydown = (event) => { if (event.key === 'Escape') close(); if (event.key === 'Tab') { const items = focusable(modal); if (!items.length) return; const first = items[0]; const last = items.at(-1); if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } } };
    document.addEventListener('keydown', modal._onKeydown);
    cancel.focus();
}

function showToast(title, message, kind = 'success', options = {}) {
    const stack = document.querySelector('.vp-toast-stack');
    if (!stack) return;
    const signature = `${kind}:${title}:${message}`;
    if ([...stack.querySelectorAll('[data-toast]')].some((item) => item.dataset.toastSignature === signature)) return;
    const toast = document.createElement('div');
    toast.dataset.toast = 'dynamic';
    toast.dataset.toastSignature = signature;
    toast.className = `vp-toast vp-toast-${kind}`;
    toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    const mark = kind === 'error' ? '!' : kind === 'warning' ? '!' : kind === 'loading' ? '◌' : kind === 'info' ? 'i' : '✓';
    toast.innerHTML = `<span class="vp-toast-mark" aria-hidden="true">${mark}</span><div class="vp-toast-copy"><strong></strong><p></p></div><button type="button" data-toast-close aria-label="Dismiss notification">×</button><i aria-hidden="true"></i>`;
    toast.querySelector('strong').textContent = title;
    toast.querySelector('p').textContent = message;
    toast.querySelector('[data-toast-close]').addEventListener('click', () => toast.remove());
    stack.append(toast);
    if (!options.sticky && kind !== 'error' && kind !== 'loading') window.setTimeout(() => toast.remove(), 5000);
}

const showImportToast = showToast;

function initSidebar(shell) {
    const nav = shell.querySelector('.vp-sidebar-nav');
    const groups = [...shell.querySelectorAll('[data-sidebar-group]')];
    const search = shell.querySelector('[data-sidebar-search]');
    if (!nav || !groups.length) return;
    const stateKey = 'veepro-admin-sidebar-groups';
    const collapsedKey = 'veepro-admin-sidebar-collapsed';
    let saved = {};
    let searchSnapshot = null;
    try { saved = JSON.parse(localStorage.getItem(stateKey) || '{}'); } catch { saved = {}; }
    const setGroup = (group, open, persist = true) => {
        group.classList.toggle('is-collapsed', !open);
        group.querySelector('[data-sidebar-group-toggle]')?.setAttribute('aria-expanded', open ? 'true' : 'false');
        const items = group.querySelector('.vp-nav-group-items');
        if (items) {
            items.setAttribute('aria-hidden', open ? 'false' : 'true');
            items.inert = !open;
        }
        if (persist) { saved[group.dataset.sidebarGroup] = open; localStorage.setItem(stateKey, JSON.stringify(saved)); }
    };
    groups.forEach((group) => setGroup(group, saved[group.dataset.sidebarGroup] !== false, false));
    const active = shell.querySelector('.vp-nav-link.active')?.closest('[data-sidebar-group]');
    if (active) {
        setGroup(active, true, false);
        requestAnimationFrame(() => active.scrollIntoView({ block: 'nearest', inline: 'nearest' }));
    } else if (!window.sessionStorage.getItem('veepro-admin-sidebar-scroll')) {
        nav.scrollTop = 0;
    }
    shell.querySelectorAll('[data-sidebar-group-toggle]').forEach((button) => button.addEventListener('click', () => setGroup(button.closest('[data-sidebar-group]'), button.getAttribute('aria-expanded') !== 'true')));
    shell.querySelector('[data-sidebar-expand]')?.addEventListener('click', () => groups.forEach((group) => setGroup(group, true)));
    shell.querySelector('[data-sidebar-collapse]')?.addEventListener('click', () => groups.forEach((group) => setGroup(group, group === active)));
    const clearMarks = () => shell.querySelectorAll('.vp-nav-link mark').forEach((mark) => mark.replaceWith(document.createTextNode(mark.textContent || '')));
    const filter = () => {
        const query = (search?.value || '').trim().toLowerCase();
        if (query && !searchSnapshot) searchSnapshot = Object.fromEntries(groups.map((group) => [group.dataset.sidebarGroup, !group.classList.contains('is-collapsed')]));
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
        if (clear) clear.style.display = query ? 'grid' : 'none';
        if (!query && searchSnapshot) {
            groups.forEach((group) => setGroup(group, searchSnapshot[group.dataset.sidebarGroup] !== false, false));
            searchSnapshot = null;
        }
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

function initAccountSettings() {
    const form = document.querySelector('[data-account-settings-form]');
    if (!form) return;
    form.querySelectorAll('[data-account-password-toggle]').forEach((button) => button.addEventListener('click', () => {
        const input = form.querySelector(`[data-account-password="${CSS.escape(button.dataset.accountPasswordToggle)}"]`);
        if (!input) return;
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        button.setAttribute('aria-label', `${visible ? 'Show' : 'Hide'} password`);
    }));
    form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) return;
        const submit = event.submitter || form.querySelector('[data-account-save]');
        if (submit) { submit.disabled = true; submit.classList.add('is-loading'); submit.innerHTML = '<span class="vp-spinner" aria-hidden="true"></span>Saving…'; }
    });
}

function initBulkImport() {
    document.querySelectorAll('[data-import-drawer]').forEach((drawer) => {
        const layer = drawer.closest('[data-import-backdrop]'); const eyebrow = drawer.querySelector('.eyebrow'); const module = eyebrow?.textContent.trim().toLowerCase() || ''; const fileInput=drawer.querySelector('[data-import-file]'); const drop=drawer.querySelector('[data-import-dropzone]'); const next=drawer.querySelector('[data-import-next]'); let file=null; let preview=null;
        const panels={upload:drawer.querySelector('[data-import-panel="upload"]'),preview:drawer.querySelector('[data-import-panel="preview"]'),result:drawer.querySelector('[data-import-panel="result"]')};
        const show=(name)=>{Object.entries(panels).forEach(([key,p])=>{if(p)p.hidden=key!==name;});drawer.querySelectorAll('[data-import-step-label]').forEach((s)=>s.classList.toggle('is-active',s.dataset.importStepLabel===(name==='upload'?'1':name==='preview'?'2':'3')));};
        const open=()=>{layer.hidden=false;requestAnimationFrame(()=>layer.classList.add('is-open'));show('upload');}; const close=()=>{layer.classList.remove('is-open');setTimeout(()=>{layer.hidden=true;},350);};
        const render=(data)=>{preview=data;const summary=drawer.querySelector('[data-import-summary]');summary.replaceChildren();Object.entries(data.counts||{}).forEach(([k,v])=>{const s=document.createElement('span');s.textContent=`${k}: ${v}`;summary.append(s);});const mapping=drawer.querySelector('[data-import-mapping]');mapping.replaceChildren();(data.fields||[]).forEach((field)=>{const label=document.createElement('label');label.textContent=field;const select=document.createElement('select');select.dataset.importMap=field;const blank=document.createElement('option');blank.value='';blank.textContent='Ignore';select.append(blank);(data.headers||[]).forEach((header)=>{const option=document.createElement('option');option.value=header;option.textContent=header;option.selected=data.mapping?.[field]===header;select.append(option);});label.append(select);mapping.append(label);});const head=drawer.querySelector('[data-import-head]');head.replaceChildren();(data.fields||[]).forEach((field)=>{const th=document.createElement('th');th.textContent=field;head.append(th);});const body=drawer.querySelector('[data-import-body]');body.replaceChildren();(data.rows||[]).forEach((row)=>{const tr=document.createElement('tr');(data.fields||[]).forEach((field)=>{const td=document.createElement('td');td.textContent=row[field]??'';tr.append(td);});body.append(tr);});const errors=drawer.querySelector('[data-import-errors]');errors.replaceChildren();(data.errors||[]).slice(0,100).forEach((e)=>{const p=document.createElement('p');p.textContent=`Row ${e.row}: ${e.message}`;errors.append(p);});show('preview');next.disabled=false;next.textContent='Import records →';};
        const csrf=()=>document.querySelector('meta[name="csrf-token"]')?.content||'';
        const requestPreview=async()=>{const fd=new FormData();if(file)fd.append('file',file);const response=await fetch(`/admin/module/${encodeURIComponent(module)}/import/preview`,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf()},body:fd});const data=await readImportResponse(response,'The file could not be read.');render(data);};
        const commit=async()=>{const mapping={};drawer.querySelectorAll('[data-import-map]').forEach((s)=>mapping[s.dataset.importMap]=s.value||null);const response=await fetch(`/admin/module/${encodeURIComponent(module)}/import/commit`,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf()},body:JSON.stringify({previewId:preview.previewId,duplicateMode:drawer.querySelector('[data-import-duplicate]').value,mapping})});const data=await readImportResponse(response,'Import failed.');const created=Number(data.successful||0),updated=Number(data.updated||0),skipped=Number(data.skipped||0),failed=Number(data.failed||0),changed=created+updated;let resultText='',toastTitle='',toastKind='success';if(!data.ok){resultText=data.message||'Import failed.';toastTitle='Import failed';toastKind='error';}else if(failed>0){resultText=`Import completed with errors: ${created} created, ${updated} updated, ${skipped} skipped, ${failed} failed.`;toastTitle='Import completed with errors';toastKind='error';}else if(changed===0&&skipped>0){resultText=`No records imported. ${skipped} existing records were skipped. Choose “Update existing records” to apply changes.`;toastTitle='No changes made';toastKind='info';}else{resultText=`Import completed: ${created} created, ${updated} updated, ${skipped} skipped, ${failed} failed.`;toastTitle='Import completed';}const result=drawer.querySelector('[data-import-result]');result.textContent=resultText;result.classList.toggle('is-error',toastKind==='error');result.classList.toggle('is-info',toastKind==='info');showImportToast(toastTitle,resultText,toastKind);if(data.historyId){const report=drawer.querySelector('[data-import-error-report]');report.href=`/admin/module/import-history/${data.historyId}/errors`;report.hidden=!(data.failed>0);}show('result');next.disabled=true;next.textContent='Done';};
        const choose=(selected)=>{if(!selected)return;file=selected;next.disabled=false;drop.querySelector('p').textContent=`${file.name} · ${(file.size/1024/1024).toFixed(2)} MB`;};
        document.querySelector('[data-import-open]')?.addEventListener('click',open);drawer.querySelector('[data-import-close]')?.addEventListener('click',close);drawer.querySelector('[data-import-cancel]')?.addEventListener('click',close);drawer.querySelector('[data-import-browse]')?.addEventListener('click',()=>fileInput.click());fileInput?.addEventListener('change',()=>choose(fileInput.files[0]));drop?.addEventListener('dragover',(e)=>{e.preventDefault();drop.classList.add('is-dragging');});drop?.addEventListener('dragleave',()=>drop.classList.remove('is-dragging'));drop?.addEventListener('drop',(e)=>{e.preventDefault();drop.classList.remove('is-dragging');choose(e.dataTransfer.files[0]);});drop?.addEventListener('keydown',(e)=>{if(e.key==='Enter'||e.key===' ')fileInput.click();});next?.addEventListener('click',async()=>{next.disabled=true;try{if(!preview)await requestPreview();else await commit();}catch(error){showImportToast('Import failed',error.message || 'The import could not be completed.','error');next.disabled=false;}});layer?.addEventListener('click',(e)=>{if(e.target===layer)close();});
    });
}

async function readImportResponse(response, fallbackMessage) {
    const text = await response.text();
    let data = {};
    try {
        data = text ? JSON.parse(text) : {};
    } catch {
        console.error('Bulk import endpoint returned a non-JSON response', { status: response.status, url: response.url });
        throw new Error(response.status >= 500
            ? `Import service error (${response.status}). Check the Laravel log for details.`
            : 'The import service returned an unexpected response. Please refresh and try again.');
    }
    if (!response.ok) throw new Error(data.message || data.error || fallbackMessage);
    return data;
}

function initBulkImportFixed() {
    document.querySelectorAll('[data-import-drawer]').forEach((drawer) => {
        const layer = drawer.closest('[data-import-backdrop]');
        const module = drawer.querySelector('.eyebrow')?.textContent.trim().toLowerCase() || '';
        const fileInput = drawer.querySelector('[data-import-file]');
        const drop = drawer.querySelector('[data-import-dropzone]');
        const next = drawer.querySelector('[data-import-next]');
        const cancel = drawer.querySelector('[data-import-cancel]');
        const report = drawer.querySelector('[data-import-error-report]');
        const back = drawer.querySelector('[data-import-back]');
        const panels = { upload: drawer.querySelector('[data-import-panel="upload"]'), mapping: drawer.querySelector('[data-import-panel="mapping"]'), preview: drawer.querySelector('[data-import-panel="preview"]'), result: drawer.querySelector('[data-import-panel="result"]') };
        let file = null;
        let preview = null;
        let busy = false;
        let completed = false;
        let stage = 'upload';
        const defaultDropText = drop?.querySelector('p')?.textContent || '';
        const show = (name) => {
            Object.entries(panels).forEach(([key, panel]) => { if (panel) panel.hidden = key !== name; });
            stage = name;
            drawer.querySelectorAll('[data-import-step-label]').forEach((step) => step.classList.toggle('is-active', step.dataset.importStepLabel === ({ upload: '1', mapping: '2', preview: '3', result: '4' }[name] || '1')));
            if (back) back.hidden = name === 'upload' || name === 'result';
        };
        const reset = () => {
            file = null;
            preview = null;
            completed = false;
            if (fileInput) fileInput.value = '';
            if (drop?.querySelector('p')) drop.querySelector('p').textContent = defaultDropText;
            drawer.querySelector('[data-import-summary]')?.replaceChildren();
            drawer.querySelector('[data-import-mapping]')?.replaceChildren();
            drawer.querySelector('[data-import-head]')?.replaceChildren();
            drawer.querySelector('[data-import-body]')?.replaceChildren();
            drawer.querySelector('[data-import-errors]')?.replaceChildren();
            const result = drawer.querySelector('[data-import-result]');
            if (result) { result.replaceChildren(); result.classList.remove('is-error', 'is-info'); }
            if (report) { report.hidden = true; report.removeAttribute('href'); }
            const duplicate = drawer.querySelector('[data-import-duplicate]');
            if (duplicate) duplicate.value = 'skip';
            if (cancel) cancel.hidden = false;
            if (back) back.hidden = true;
            if (next) { next.disabled = true; next.textContent = 'Continue to preview →'; }
            show('upload');
        };
        const close = (refresh = false) => {
            if (busy) return;
            layer?.classList.remove('is-open');
            document.body.style.overflow = '';
            window.setTimeout(() => {
                if (layer) layer.hidden = true;
                reset();
                if (refresh) window.location.reload();
            }, 350);
        };
        const open = () => {
            reset();
            if (layer) layer.hidden = false;
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(() => layer?.classList.add('is-open'));
        };
        const render = (data) => {
            preview = data;
            const summary = drawer.querySelector('[data-import-summary]');
            summary?.replaceChildren();
            Object.entries(data.counts || {}).forEach(([key, value]) => { const item = document.createElement('span'); item.textContent = `${key}: ${value}`; summary?.append(item); });
            const mapping = drawer.querySelector('[data-import-mapping]');
            mapping?.replaceChildren();
            (data.fields || []).forEach((field) => { const label = document.createElement('label'); label.textContent = field; const select = document.createElement('select'); select.dataset.importMap = field; const blank = document.createElement('option'); blank.value = ''; blank.textContent = 'Ignore'; select.append(blank); (data.headers || []).forEach((header) => { const option = document.createElement('option'); option.value = header; option.textContent = header; option.selected = data.mapping?.[field] === header; select.append(option); }); label.append(select); mapping?.append(label); });
            const head = drawer.querySelector('[data-import-head]'); head?.replaceChildren(); (data.fields || []).forEach((field) => { const th = document.createElement('th'); th.textContent = field; head?.append(th); });
            const body = drawer.querySelector('[data-import-body]'); body?.replaceChildren(); (data.rows || []).forEach((row) => { const tr = document.createElement('tr'); (data.fields || []).forEach((field) => { const td = document.createElement('td'); td.textContent = row[field] ?? ''; tr.append(td); }); body?.append(tr); });
            const errors = drawer.querySelector('[data-import-errors]'); errors?.replaceChildren(); (data.errors || []).slice(0, 100).forEach((error) => { const p = document.createElement('p'); p.textContent = `Row ${error.row}: ${error.message}`; errors?.append(p); });
            const previewSummary = drawer.querySelector('[data-import-preview-summary]');
            if (previewSummary) { previewSummary.replaceChildren(); Object.entries(data.counts || {}).forEach(([key, value]) => { const item = document.createElement('span'); item.textContent = `${key}: ${value}`; previewSummary.append(item); }); }
            show('mapping');
            if (next) { next.disabled = false; next.textContent = 'Preview →'; }
        };
        const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
        const requestPreview = async () => { const formData = new FormData(); if (file) formData.append('file', file); const response = await fetch(`/admin/module/${encodeURIComponent(module)}/import/preview`, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body: formData }); const data = await readImportResponse(response, 'The file could not be read.'); render(data); };
        const renderResult = (created, updated, skipped, failed, kind, message) => {
            const result = drawer.querySelector('[data-import-result]');
            if (!result) return;
            result.replaceChildren();
            const text = document.createElement('p'); text.textContent = message; result.append(text);
            const counters = document.createElement('div'); counters.className = 'vp-import-result-counters';
            [['Imported records', created], ['Updated records', updated], ['Skipped records', skipped], ['Failed records', failed]].forEach(([label, value]) => { const item = document.createElement('span'); item.innerHTML = `<strong>${value}</strong><small>${label}</small>`; counters.append(item); });
            result.append(counters); result.classList.toggle('is-error', kind === 'error'); result.classList.toggle('is-info', kind === 'info');
        };
        const commit = async () => {
            const mapping = {}; drawer.querySelectorAll('[data-import-map]').forEach((select) => { mapping[select.dataset.importMap] = select.value || null; });
            const response = await fetch(`/admin/module/${encodeURIComponent(module)}/import/commit`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ previewId: preview.previewId, duplicateMode: drawer.querySelector('[data-import-duplicate]').value, mapping, createReferences: drawer.querySelector('[data-import-create-references]')?.checked === true }) });
            const data = await readImportResponse(response, 'Import failed.');
            const created = Number(data.successful || 0), updated = Number(data.updated || 0), skipped = Number(data.skipped || 0), failed = Number(data.failed || 0), changed = created + updated;
            let message = '', title = '', kind = 'success';
            if (!data.ok) {
                message = data.message || 'Import failed.'; title = 'Import failed'; kind = 'error';
                renderResult(created, updated, skipped, failed, kind, message);
                showImportToast(title, message, kind);
                if (next) { next.disabled = false; next.textContent = 'Import records →'; }
                return;
            }
            else if (failed > 0) { message = 'Import completed with errors.'; title = 'Import completed with errors'; kind = 'error'; }
            else if (changed === 0 && skipped > 0) { message = `${skipped} existing records were skipped. No records were changed.`; title = 'No changes made'; kind = 'info'; }
            else { message = 'Import completed successfully.'; title = 'Import completed'; }
            renderResult(created, updated, skipped, failed, kind, message);
            showImportToast(title, message, kind);
            if (report && data.historyId && failed > 0) { report.href = `/admin/module/import-history/${data.historyId}/errors`; report.hidden = false; }
            completed = true;
            if (cancel) cancel.hidden = true;
            if (next) { next.disabled = false; next.textContent = 'Done'; }
            show('result');
        };
        const choose = (selected) => { if (!selected) return; file = selected; if (next) next.disabled = false; if (drop?.querySelector('p')) drop.querySelector('p').textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(2)} MB`; };
        document.querySelector('[data-import-open]')?.addEventListener('click', open);
        drawer.querySelector('[data-import-close]')?.addEventListener('click', () => close());
        cancel?.addEventListener('click', () => close());
        drawer.querySelector('[data-import-browse]')?.addEventListener('click', () => fileInput?.click());
        fileInput?.addEventListener('change', () => choose(fileInput.files[0]));
        drop?.addEventListener('dragover', (event) => { event.preventDefault(); drop.classList.add('is-dragging'); });
        drop?.addEventListener('dragleave', () => drop.classList.remove('is-dragging'));
        drop?.addEventListener('drop', (event) => { event.preventDefault(); drop.classList.remove('is-dragging'); choose(event.dataTransfer.files[0]); });
        drop?.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); fileInput?.click(); } });
        back?.addEventListener('click', () => { if (busy) return; if (stage === 'preview') show('mapping'); else if (stage === 'mapping') { preview = null; show('upload'); if (next) { next.disabled = !file; next.textContent = 'Continue to preview →'; } } });
        next?.addEventListener('click', async () => { if (completed) { close(true); return; } if (busy) return; if (stage === 'mapping') { show('preview'); next.textContent = 'Import records →'; return; } busy = true; next.disabled = true; try { if (!preview) await requestPreview(); else await commit(); } catch (error) { showImportToast('Import failed', error.message || 'The import could not be completed.', 'error'); next.disabled = false; } finally { busy = false; } });
        layer?.addEventListener('click', (event) => { if (event.target === layer && !busy) close(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && layer && !layer.hidden && !busy) close(); });
    });
}

function initBulkSelectionLegacy() {
    document.querySelectorAll('.admin-table').forEach((table) => {
        const module = location.pathname.split('/').filter(Boolean).pop();
        if (['users', 'admin-users', 'roles-permissions', 'payments', 'subscriptions', 'invoices', 'refunds', 'proxy-sessions', 'usage-analytics', 'usage-records', 'bandwidth-usage', 'audit-logs', 'backups-restore', 'login-attempts', 'stripe-webhook-events', 'email-delivery-logs'].includes(module)) return;
        const rows = [...table.querySelectorAll('tbody tr')].filter((row) => row.querySelector('td') && row.querySelector('td')?.textContent.trim() && !row.querySelector('td[colspan]'));
        if (!rows.length) return;
        const card = table.closest('.table-card, .users-table-card');
        const supportsStatus = ['countries', 'locations', 'proxy-servers', 'packages', 'feature-manager', 'notifications', 'offers-campaigns', 'coupon-codes'].includes(module);
        const toolbar = document.createElement('div'); toolbar.className = 'bulk-toolbar'; toolbar.hidden = true; toolbar.innerHTML = `<strong><span data-bulk-count>0</span> selected</strong><button type="button" class="secondary" data-bulk-clear>Clear selection</button>${supportsStatus ? '<button type="button" class="secondary" data-bulk-enable>Enable</button><button type="button" class="secondary" data-bulk-disable>Disable</button>' : ''}<button type="button" class="danger" data-bulk-delete>Delete selected</button>`; card?.before(toolbar);
        const selectAll = document.createElement('input'); selectAll.type = 'checkbox'; selectAll.setAttribute('aria-label', 'Select all records on this page'); const head = table.tHead?.rows[0]?.insertCell(0); head?.classList.add('selection-cell'); head?.append(selectAll);
        const checks = rows.map((row) => { const cell = row.insertCell(0); cell.className = 'selection-cell'; const box = document.createElement('input'); box.type = 'checkbox'; const actionId = (row.querySelector('form[action*="/admin/module/"]')?.getAttribute('action') || '').split('/').pop(); box.value = actionId || row.querySelector('td:nth-child(2)')?.textContent.trim() || row.querySelector('td')?.textContent.trim() || ''; box.setAttribute('aria-label', 'Select record'); cell.append(box); box.addEventListener('change', update); return box; });
        const update = () => { const selected = checks.filter((box) => box.checked); toolbar.hidden = selected.length === 0; toolbar.querySelector('[data-bulk-count]').textContent = String(selected.length); selectAll.checked = selected.length === checks.length; selectAll.indeterminate = selected.length > 0 && selected.length < checks.length; rows.forEach((row, index) => row.classList.toggle('is-selected', checks[index].checked)); };
        selectAll.addEventListener('change', () => { checks.forEach((box) => { box.checked = selectAll.checked; }); update(); });
        toolbar.querySelector('[data-bulk-clear]').addEventListener('click', () => { checks.forEach((box) => { box.checked = false; }); update(); });
        const selectedForm = (action, fields = {}) => { const selected = checks.filter((box) => box.checked); if (!selected.length) return null; const form = document.createElement('form'); form.method = 'post'; form.action = `${location.pathname}/${action}`; form.innerHTML = `<input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]')?.content || ''}">`; selected.forEach((box) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'ids[]'; input.value = box.value; form.append(input); }); Object.entries(fields).forEach(([name, value]) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = String(value); form.append(input); }); return { form, selected }; };
        toolbar.querySelector('[data-bulk-delete]').addEventListener('click', () => { const payload = selectedForm('bulk-delete'); if (!payload) return; payload.form.dataset.confirm = `Delete ${payload.selected.length} selected record${payload.selected.length === 1 ? '' : 's'}?`; document.body.append(payload.form); showConfirm(payload.form); });
        toolbar.querySelector('[data-bulk-enable]')?.addEventListener('click', () => { const payload = selectedForm('bulk-status', { enabled: 1 }); if (!payload) return; payload.form.dataset.confirm = `Enable ${payload.selected.length} selected record${payload.selected.length === 1 ? '' : 's'}?`; document.body.append(payload.form); showConfirm(payload.form); });
        toolbar.querySelector('[data-bulk-disable]')?.addEventListener('click', () => { const payload = selectedForm('bulk-status', { enabled: 0 }); if (!payload) return; payload.form.dataset.confirm = `Disable ${payload.selected.length} selected record${payload.selected.length === 1 ? '' : 's'}?`; document.body.append(payload.form); showConfirm(payload.form); });
    });
}

/* Shared selection controller: rows and IDs are rendered by Blade, JS only manages state. */
function initBulkSelection() {
    const protectedModules = ['admin-users', 'roles-permissions', 'payments', 'subscriptions', 'invoices', 'refunds', 'proxy-sessions', 'usage-analytics', 'usage-records', 'bandwidth-usage', 'audit-logs', 'backups-restore', 'login-attempts', 'stripe-webhook-events', 'email-delivery-logs'];
    const module = location.pathname.split('/').filter(Boolean).pop();
    document.querySelectorAll('.admin-table[data-bulk-table], .admin-table').forEach((table) => {
        const checks = [...table.querySelectorAll('[data-bulk-checkbox]')];
        const selectAll = table.querySelector('[data-bulk-select-all]');
        if (!checks.length || !selectAll || protectedModules.includes(module)) return;
        const card = table.closest('.table-card');
        const supportsStatus = ['countries', 'locations', 'proxy-servers', 'packages', 'feature-manager', 'notifications', 'offers-campaigns', 'coupon-codes'].includes(module);
        const archiveAction = ['countries', 'packages', 'proxy-servers', 'feature-manager', 'notifications', 'offers-campaigns', 'coupon-codes'].includes(module);
        const destructiveAction = archiveAction ? (['countries', 'feature-manager', 'notifications', 'offers-campaigns', 'coupon-codes'].includes(module) ? 'Disable' : 'Archive') : 'Delete';
        const toolbar = document.createElement('div');
        toolbar.className = 'bulk-toolbar';
        toolbar.hidden = true;
        toolbar.innerHTML = `<strong><span data-bulk-count>0</span> selected</strong><button type="button" class="secondary" data-bulk-clear>Clear selection</button>${supportsStatus ? '<button type="button" class="secondary" data-bulk-enable>Enable selected</button><button type="button" class="secondary" data-bulk-disable>Disable selected</button>' : ''}<button type="button" class="danger" data-bulk-delete>${destructiveAction} selected</button>`;
        card?.before(toolbar);
        const update = () => {
            const selected = checks.filter((box) => box.checked);
            toolbar.hidden = selected.length === 0;
            toolbar.querySelector('[data-bulk-count]').textContent = String(selected.length);
            selectAll.checked = selected.length === checks.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < checks.length;
            checks.forEach((box) => box.closest('tr')?.classList.toggle('is-selected', box.checked));
        };
        checks.forEach((box) => box.addEventListener('change', update));
        selectAll.addEventListener('change', () => { checks.forEach((box) => { box.checked = selectAll.checked; }); update(); });
        toolbar.querySelector('[data-bulk-clear]').addEventListener('click', () => { checks.forEach((box) => { box.checked = false; }); update(); });
        const selectedForm = (action, fields = {}) => {
            const selected = checks.filter((box) => box.checked);
            if (!selected.length) return null;
            const form = document.createElement('form'); form.method = 'post'; form.action = `${location.pathname}/${action}`;
            form.innerHTML = `<input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]')?.content || ''}">`;
            [...new Set(selected.map((box) => box.value).filter(Boolean))].forEach((id) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'ids[]'; input.value = id; form.append(input); });
            Object.entries(fields).forEach(([name, value]) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = String(value); form.append(input); });
            return { form, selected };
        };
        toolbar.querySelector('[data-bulk-delete]').addEventListener('click', () => { const payload = selectedForm('bulk-delete'); if (!payload) return; payload.form.dataset.confirmTitle = `${destructiveAction} selected records?`; payload.form.dataset.confirm = `You selected ${payload.selected.length} record${payload.selected.length === 1 ? '' : 's'}. Protected records are never permanently deleted.`; document.body.append(payload.form); showConfirm(payload.form); });
        toolbar.querySelector('[data-bulk-enable]')?.addEventListener('click', () => { const payload = selectedForm('bulk-status', { enabled: 1 }); if (!payload) return; payload.form.dataset.confirmTitle = 'Enable selected records?'; payload.form.dataset.confirm = `Enable ${payload.selected.length} selected record${payload.selected.length === 1 ? '' : 's'}?`; document.body.append(payload.form); showConfirm(payload.form); });
        toolbar.querySelector('[data-bulk-disable]')?.addEventListener('click', () => { const payload = selectedForm('bulk-status', { enabled: 0 }); if (!payload) return; payload.form.dataset.confirmTitle = 'Disable selected records?'; payload.form.dataset.confirm = `Disable ${payload.selected.length} selected record${payload.selected.length === 1 ? '' : 's'}?`; document.body.append(payload.form); showConfirm(payload.form); });
        update();
    });
    document.querySelectorAll('[data-copy-id]').forEach((button) => button.addEventListener('click', async () => { try { await navigator.clipboard.writeText(button.dataset.copyId || ''); button.textContent = 'Copied'; window.setTimeout(() => { button.textContent = 'Copy'; }, 1200); } catch { showImportToast('Copy failed', 'The full ID could not be copied.', 'error'); } }));
}

function initAdmin() {
    const shell = document.querySelector('.admin-shell');
    if (!shell) return;
    initSidebar(shell);
    initCustomSelects();
    initGlobalSearch(shell);
    initAccountSettings();
    initBulkImportFixed();
    initBulkSelection();
    document.body.classList.add('vp-motion-ready');
    document.querySelectorAll('a,button').forEach((element) => element.classList.add('vp-interactive'));
    document.querySelectorAll('form').forEach((form) => {
        if (form.getAttribute('onsubmit')?.includes('confirm' + '(')) { form.removeAttribute('onsubmit'); form.dataset.confirm = 'Remove this record? This operation cannot be undone.'; }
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
    document.querySelectorAll('[data-profile-trigger]').forEach((trigger) => {
        const menu = trigger.closest('.vp-profile-menu');
        const popover = menu?.querySelector('[data-profile-popover]');
        if (!menu || !popover) return;
        let closeTimer;
        const close = (restoreFocus = false) => {
            if (!menu.classList.contains('is-open')) return;
            menu.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            popover.classList.remove('is-visible');
            popover.classList.add('is-closing');
            window.clearTimeout(closeTimer);
            closeTimer = window.setTimeout(() => { popover.hidden = true; popover.classList.remove('is-closing'); }, 250);
            if (restoreFocus) trigger.focus();
        };
        const open = () => {
            window.clearTimeout(closeTimer);
            popover.hidden = false;
            popover.classList.remove('is-closing');
            menu.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            requestAnimationFrame(() => popover.classList.add('is-visible'));
        };
        trigger.addEventListener('click', () => menu.classList.contains('is-open') ? close() : open());
        trigger.addEventListener('keydown', (event) => { if (event.key === 'ArrowDown' && !menu.classList.contains('is-open')) { event.preventDefault(); open(); requestAnimationFrame(() => popover.querySelector('[role="menuitem"]')?.focus()); } });
        popover.addEventListener('click', (event) => { if (event.target.closest('a,button')) close(); });
        popover.addEventListener('keydown', (event) => { if (event.key === 'Escape') { event.preventDefault(); close(true); } });
        document.addEventListener('click', (event) => { if (!menu.contains(event.target)) close(); });
    });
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
