import './bootstrap';
import * as bootstrap from 'bootstrap';
import DateRangePicker from 'daterangepicker';

const workspaceSpringButtonSelector = 'button, .btn, .workspace-primary-action, [role="button"], input[type="button"], input[type="submit"], input[type="reset"], .page-link, .workspace-sort-link, .dropdown-item';
const workspaceSpringButtonExclusionSelector = '.dropdown-menu, .workspace-table-action-menu, .workspace-project-client-menu, .workspace-project-opportunity-menu, .accordion-button, [data-bs-toggle="collapse"], [aria-expanded][aria-controls], [data-workspace-sidebar-toggle], .workspace-topbar .dropdown, .workspace-user-menu, .workspace-account-menu';
const decorateWorkspaceSpringButton = (control) => {
    if (control.closest(workspaceSpringButtonExclusionSelector)) {
        control.classList.remove('workspace-spring-button');
        return;
    }
    control.classList.add('workspace-spring-button');
};
const initializeProjectLinkSwitch = (root) => {
    const forms = [];
    if (root instanceof Element && root.matches('[data-project-link-switch]')) forms.push(root);
    root.querySelectorAll?.('[data-project-link-switch]').forEach((form) => forms.push(form));
    forms.forEach((fieldset) => {
        if (fieldset.dataset.initialized === 'true') return;
        fieldset.dataset.initialized = 'true';
        const form = fieldset.closest('form');
        const manualPanel = fieldset.querySelector('[data-project-link-manual]');
        const opportunityPanel = fieldset.querySelector('[data-project-link-opportunity]');
        const clientSelect = fieldset.querySelector('[name="client_company_id"]');
        const clientPicker = fieldset.querySelector('[data-project-client-picker]');
        const opportunitySelect = fieldset.querySelector('[name="crm_opportunity_id"]');
        const companySelect = form?.querySelector('[name="company_id"]');
        const opportunityCompanySummary = fieldset.querySelector('[data-project-opportunity-company-summary]');
        const clientSummary = fieldset.querySelector('[data-project-link-client-summary]');
        const opportunityPicker = fieldset.querySelector('[data-project-opportunity-picker]');
        const opportunityTrigger = opportunityPicker?.querySelector('[data-project-opportunity-trigger]');
        const opportunityMenu = opportunityPicker?.querySelector('[data-project-opportunity-menu]');
        const opportunitySearch = opportunityPicker?.querySelector('[data-project-opportunity-search]');
        const opportunityValue = opportunityPicker?.querySelector('[data-project-opportunity-value]');
        let opportunityBodyOverflow = null;
        const closeOpportunityPicker = () => {
            if (!opportunityMenu) return;
            if (opportunityMenu.classList.contains('is-mobile-dialog') && opportunityBodyOverflow !== null) {
                document.body.style.overflow = opportunityBodyOverflow;
                opportunityBodyOverflow = null;
            }
            opportunityMenu.classList.remove('is-open');
            opportunityMenu.classList.remove('is-mobile-dialog');
            opportunityMenu.hidden = true;
            ['top', 'left', 'width', 'max-height', 'min-width', 'position', 'transform', 'box-shadow'].forEach((property) => opportunityMenu.style.removeProperty(property));
            opportunityMenu.setAttribute('aria-modal', 'false');
            if (opportunityMenu.parentElement === document.body) opportunityPicker.append(opportunityMenu);
            opportunityTrigger?.setAttribute('aria-expanded', 'false');
        };
        if (opportunitySelect && opportunityPicker && opportunityTrigger && opportunityMenu && opportunitySearch && opportunityValue) {
            const updateOpportunityPicker = () => {
                opportunityValue.textContent = opportunitySelect.selectedOptions[0]?.textContent.trim() || 'Pilih Opportunity Won';
                opportunityMenu.querySelectorAll('[data-project-opportunity-row]').forEach((row) => {
                    row.classList.toggle('is-selected', row.dataset.projectOpportunityId === opportunitySelect.value);
                });
            };
            const filterOpportunities = () => {
                const term = opportunitySearch.value.trim().toLocaleLowerCase();
                let visible = 0;
                opportunityMenu.querySelectorAll('[data-project-opportunity-row]').forEach((row) => {
                    row.hidden = !row.dataset.projectOpportunitySearch.includes(term);
                    if (!row.hidden) visible++;
                });
                opportunityMenu.querySelector('[data-project-opportunity-empty]').hidden = visible > 0;
            };
            opportunityTrigger.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (opportunityMenu.classList.contains('is-open')) { closeOpportunityPicker(); return; }
                closeOpportunityPicker();
                const rect = opportunityTrigger.getBoundingClientRect();
                const viewportWidth = document.documentElement.clientWidth;
                const mobileDialog = window.matchMedia('(max-width: 767.98px)').matches;
                const width = mobileDialog ? Math.max(280, viewportWidth - 24) : rect.width;
                document.body.append(opportunityMenu);
                opportunityMenu.style.setProperty('position', 'fixed', 'important');
                opportunityMenu.style.setProperty('width', `${width}px`, 'important');
                if (mobileDialog) {
                    opportunityBodyOverflow = document.body.style.overflow;
                    document.body.style.overflow = 'hidden';
                    opportunityMenu.classList.add('is-mobile-dialog');
                    opportunityMenu.setAttribute('aria-modal', 'true');
                    opportunityMenu.style.setProperty('top', '50%', 'important');
                    opportunityMenu.style.setProperty('left', '50%', 'important');
                    opportunityMenu.style.setProperty('transform', 'translate(-50%, -50%)', 'important');
                    opportunityMenu.style.setProperty('box-shadow', '0 0 0 100vmax rgba(17,24,39,.48), 0 18px 48px rgba(17,24,39,.28)', 'important');
                    opportunityMenu.style.maxHeight = 'calc(100dvh - 24px)';
                } else {
                    opportunityMenu.setAttribute('aria-modal', 'false');
                    opportunityMenu.style.setProperty('top', `${Math.min(rect.bottom + 4, window.innerHeight - 24)}px`, 'important');
                    opportunityMenu.style.setProperty('left', `${Math.max(16, Math.min(rect.left, viewportWidth - width - 16))}px`, 'important');
                    opportunityMenu.style.maxHeight = `${Math.max(180, window.innerHeight - rect.bottom - 32)}px`;
                }
                opportunityMenu.hidden = false;
                opportunityMenu.classList.add('is-open');
                opportunityTrigger.setAttribute('aria-expanded', 'true');
                opportunitySearch.value = '';
                filterOpportunities();
                opportunitySearch.focus();
            });
            opportunityMenu.addEventListener('click', (event) => {
                const row = event.target.closest('[data-project-opportunity-row]');
                const option = row?.querySelector('[data-project-opportunity-option]');
                if (!option) return;
                opportunitySelect.value = option.dataset.projectOpportunityOption;
                opportunitySelect.dispatchEvent(new Event('change', { bubbles: true }));
                closeOpportunityPicker();
                opportunityTrigger.focus();
            });
            opportunityMenu.addEventListener('keydown', (event) => {
                if (event.key !== 'Tab' || !opportunityMenu.classList.contains('is-mobile-dialog')) return;
                const controls = [...opportunityMenu.querySelectorAll('input:not(:disabled), button:not(:disabled)')];
                const first = controls[0];
                const last = controls[controls.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
            });
            opportunitySearch.addEventListener('input', filterOpportunities);
            opportunityPicker.querySelector('[data-project-opportunity-close]').addEventListener('click', () => { closeOpportunityPicker(); opportunityTrigger.focus(); });
            opportunitySelect.addEventListener('change', updateOpportunityPicker);
            document.addEventListener('click', (event) => {
                if (!opportunityPicker.contains(event.target) && !opportunityMenu.contains(event.target)) closeOpportunityPicker();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && opportunityMenu.classList.contains('is-open')) { closeOpportunityPicker(); opportunityTrigger.focus(); }
            });
            updateOpportunityPicker();
        }
        if (clientPicker && clientSelect) {
            const trigger = clientPicker.querySelector('[data-project-client-trigger]');
            const menu = clientPicker.querySelector('[data-project-client-menu]');
            const search = clientPicker.querySelector('[data-project-client-search]');
            const value = clientPicker.querySelector('[data-project-client-value]');
            const updateClientPicker = () => {
                value.textContent = clientSelect.selectedOptions[0]?.textContent.trim() || 'Tanpa client';
                trigger.disabled = clientSelect.disabled;
            };
            const filterClientRows = () => {
                const term = search.value.trim().toLocaleLowerCase();
                let visible = 0;
                clientPicker.querySelectorAll('[data-project-client-row]').forEach((row) => {
                    row.hidden = !`${row.dataset.projectClientName} ${row.dataset.projectClientScope} ${row.dataset.projectClientContact} ${row.dataset.projectClientPic}`.includes(term);
                    if (!row.hidden) visible++;
                });
                clientPicker.querySelector('[data-project-client-empty]').hidden = visible > 0;
            };
            trigger.addEventListener('click', () => {
                menu.hidden = !menu.hidden;
                trigger.setAttribute('aria-expanded', String(!menu.hidden));
                if (!menu.hidden) { search.value = ''; filterClientRows(); search.focus(); }
            });
            menu.addEventListener('click', (event) => {
                const row = event.target.closest('[data-project-client-row]');
                const option = row?.querySelector('[data-project-client-option]');
                if (!option) return;
                clientSelect.value = option.dataset.projectClientOption;
                clientSelect.dispatchEvent(new Event('change', { bubbles: true }));
                menu.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            });
            search.addEventListener('input', filterClientRows);
            clientSelect.addEventListener('change', updateClientPicker);
            document.addEventListener('click', (event) => {
                if (!clientPicker.contains(event.target)) { menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !menu.hidden) { menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); trigger.focus(); }
            });
            updateClientPicker();
        }
        const sync = () => {
            const mode = fieldset.querySelector('[name="project_link_mode"]:checked')?.value || 'manual';
            const fromOpportunity = mode === 'opportunity';
            if (!fromOpportunity) closeOpportunityPicker();
            if (manualPanel) manualPanel.hidden = fromOpportunity;
            if (opportunityPanel) opportunityPanel.hidden = !fromOpportunity;
            if (clientSelect) clientSelect.disabled = fromOpportunity;
            if (clientPicker) clientPicker.querySelector('[data-project-client-trigger]').disabled = fromOpportunity;
            if (companySelect) companySelect.disabled = fromOpportunity || companySelect.dataset.projectCompanyLocked === 'true';
            if (opportunitySelect) {
                opportunitySelect.disabled = !fromOpportunity;
                if (opportunityTrigger) opportunityTrigger.disabled = !fromOpportunity;
                const current = opportunitySelect.selectedOptions[0];
                if (clientSummary) clientSummary.textContent = current?.dataset.clientCompanyName ? `Client : ${current.dataset.clientCompanyName}` : '';
                if (opportunityCompanySummary) opportunityCompanySummary.textContent = current?.dataset.projectCompanyName ? `Perusahaan operasional: ${current.dataset.projectCompanyName}` : '';
            }
        };
        fieldset.querySelectorAll('[name="project_link_mode"]').forEach((radio) => radio.addEventListener('change', sync));
        opportunitySelect?.addEventListener('change', sync);
        sync();
    });
};
const initializeWorkspaceSearchableDropdowns = (root) => {
    const wrappers = [];
    if (root instanceof Element && root.matches('[data-searchable-dropdown]')) wrappers.push(root);
    root.querySelectorAll?.('[data-searchable-dropdown]').forEach((wrapper) => wrappers.push(wrapper));
    wrappers.forEach((wrapper) => {
        if (wrapper.dataset.searchableDropdownInitialized === 'true') return;
        wrapper.dataset.searchableDropdownInitialized = 'true';
        const search = wrapper.querySelector('[data-dropdown-search]');
        const label = wrapper.querySelector('[data-dropdown-label]');
        const items = [...wrapper.querySelectorAll('[data-dropdown-item]')];
        const update = () => {
            const selected = items.filter((item) => item.checked);
            const selectedLabels = selected.map((item) => item.dataset.dropdownValue || item.closest('[data-dropdown-option]')?.querySelector('span')?.textContent.trim() || item.value);
            if (label) {
                label.textContent = selectedLabels.length
                    ? (wrapper.dataset.dropdownSummary === 'count' ? `${selectedLabels.length} dipilih` : selectedLabels.join(', '))
                    : (wrapper.dataset.dropdownEmptyLabel || 'Pilih dari daftar');
                label.title = selectedLabels.join(', ');
            }
            const query = search?.value.trim().toLowerCase() || '';
            wrapper.querySelectorAll('[data-dropdown-option]').forEach((option) => {
                option.classList.toggle('is-filtered', query !== '' && !option.textContent.toLowerCase().includes(query));
            });
        };
        search?.addEventListener('input', update);
        items.forEach((item) => item.addEventListener('change', () => {
            if (wrapper.dataset.singleSelect === 'true' && item.checked) {
                items.forEach((other) => { if (other !== item) other.checked = false; });
            }
            update();
            if (wrapper.dataset.singleSelect === 'true' && item.checked) {
                const toggle = wrapper.querySelector('[data-bs-toggle="dropdown"]');
                if (toggle) bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
            }
        }));
        wrapper.querySelectorAll('[data-dropdown-option]').forEach((option) => option.addEventListener('click', (event) => {
            if (event.target.closest('input, label, button, a')) return;
            const item = option.querySelector('[data-dropdown-item]');
            if (!item) return;
            item.checked = item.type === 'checkbox' ? !item.checked : true;
            item.dispatchEvent(new Event('change', { bubbles: true }));
        }));
        update();
    });
};
const applyWorkspaceSpringButtonClass = (root) => {
    if (root instanceof Element && root.matches(workspaceSpringButtonSelector)) decorateWorkspaceSpringButton(root);
    root.querySelectorAll?.(workspaceSpringButtonSelector).forEach(decorateWorkspaceSpringButton);
    initializeProjectLinkSwitch(root);
    initializeWorkspaceSearchableDropdowns(root);
};
const submitProjectDetailMutation = async (form) => {
    const root = form.closest('[data-pm-project-detail]');
    const feedback = root?.querySelector('[data-pm-project-feedback]');
    if (!root || !feedback) return;
    const formData = new FormData(form);
    const controls = [...form.querySelectorAll('button, input, select, textarea')];
    controls.forEach((control) => { control.disabled = true; });
    root.setAttribute('aria-busy', 'true');
    root.classList.add('is-loading');
    try {
        const requestUrl = new URL(form.action, window.location.href);
        const sendMutation = () => fetch(requestUrl, {
            method: (form.method || 'POST').toUpperCase(),
            body: formData,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-Workspace-Project-Detail': 'true',
                'X-CSRF-TOKEN': formData.get('_token') || document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            credentials: 'same-origin',
        });
        let response = await sendMutation();
        if (response.status === 419) {
            const refreshedPage = await fetch(window.location.href, { credentials: 'same-origin', headers: { Accept: 'text/html' } });
            if (refreshedPage.ok && !refreshedPage.redirected) {
                const refreshedHtml = await refreshedPage.text();
                const refreshedToken = new DOMParser().parseFromString(refreshedHtml, 'text/html').querySelector('meta[name="csrf-token"]')?.content;
                if (refreshedToken) {
                    formData.set('_token', refreshedToken);
                    const tokenField = form.querySelector('input[name="_token"]');
                    if (tokenField) tokenField.value = refreshedToken;
                    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', refreshedToken);
                    response = await sendMutation();
                }
            }
        }
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const messages = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
            throw new Error(messages || payload.message || 'Perubahan tidak dapat disimpan.');
        }
        const modal = form.closest('.modal');
        const modalInstance = modal ? bootstrap.Modal.getInstance(modal) : null;
        if (modalInstance) {
            await new Promise((resolve) => {
                modal.addEventListener('hidden.bs.modal', resolve, { once: true });
                modalInstance.hide();
            });
        }
        if (payload.tasks_html) root.querySelector('[data-pm-project-tasks-wrap]')?.replaceWith(document.createRange().createContextualFragment(payload.tasks_html));
        if (payload.documents_html) root.querySelector('[data-pm-project-documents]')?.replaceWith(document.createRange().createContextualFragment(payload.documents_html));
        if (payload.notes_html) root.querySelector('[data-pm-project-notes-wrap]')?.replaceWith(document.createRange().createContextualFragment(payload.notes_html));
        if (payload.members_html) root.querySelector('[data-pm-project-members-content]')?.replaceChildren(document.createRange().createContextualFragment(payload.members_html));
        if (payload.deleted_document_id) {
            const row = root.querySelector(`[data-pm-document-row="${CSS.escape(String(payload.deleted_document_id))}"]`);
            const body = row?.closest('tbody');
            row?.remove();
            if (body && !body.querySelector('[data-pm-document-row]')) body.innerHTML = '<tr><td colspan="4" class="text-center text-secondary py-4">Belum ada dokumen.</td></tr>';
        }
        if (payload.deleted_note_id) {
            const row = form.closest('tr');
            const body = row?.closest('tbody');
            row?.remove();
            if (body && body.children.length === 0) body.innerHTML = '<tr><td colspan="5" class="text-center text-secondary py-4">Belum ada catatan pada Project ini.</td></tr>';
        }
        feedback.textContent = payload.message || 'Perubahan berhasil disimpan.';
        feedback.className = 'small text-success mb-3';
        feedback.hidden = false;
    } catch (error) {
        const errorPanel = form.querySelector('[data-workspace-mutation-error]') || (() => {
            const panel = document.createElement('div');
            panel.className = 'alert alert-danger mb-3';
            panel.dataset.workspaceMutationError = '';
            panel.setAttribute('role', 'alert');
            form.querySelector('.modal-body')?.prepend(panel);
            return panel;
        })();
        errorPanel.textContent = error.message || 'Koneksi gagal. Periksa jaringan lalu coba kembali.';
        feedback.textContent = errorPanel.textContent;
        feedback.className = 'small text-danger mb-3';
        feedback.hidden = false;
    } finally {
        root.classList.remove('is-loading');
        root.removeAttribute('aria-busy');
        controls.forEach((control) => { control.disabled = false; });
    }
};

document.addEventListener('workspace:before-confirmed-submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-pm-project-mutation')) return;
    event.preventDefault();
    submitProjectDetailMutation(form);
});
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-pm-project-mutation') || event.defaultPrevented) return;
    if (form.dataset.confirm && form.dataset.confirmHandled !== 'true') return;
    event.preventDefault();
    submitProjectDetailMutation(form);
}, true);

const submitProjectMemberMutation = async (form, submitter) => {
    const root = form.closest('[data-pm-project-members]');
    const content = root?.querySelector('[data-pm-project-members-content]');
    const feedback = root?.querySelector('[data-pm-member-feedback]');
    if (!root || !content || !feedback) return;

    const formData = new FormData(form);
    if (submitter?.name) formData.set(submitter.name, submitter.value);
    const controls = [...root.querySelectorAll('button, input, select')];
    controls.forEach((control) => { control.disabled = true; });
    root.classList.add('is-loading');
    root.setAttribute('aria-busy', 'true');
    feedback.textContent = 'Memproses perubahan anggota...';
    feedback.className = 'alert alert-info mb-3';
    feedback.setAttribute('role', 'status');
    feedback.hidden = false;

    try {
        const response = await fetch(new URL(form.action, window.location.href), {
            method: (form.method || 'POST').toUpperCase(),
            body: formData,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const validationMessages = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
            throw new Error(validationMessages || payload.message || 'Perubahan anggota tidak dapat disimpan.');
        }
        if (typeof payload.html !== 'string') throw new Error('Daftar anggota tidak dapat diperbarui.');
        content.innerHTML = payload.html;
        feedback.textContent = payload.message || 'Daftar anggota diperbarui.';
        feedback.className = 'alert alert-success mb-3';
        feedback.setAttribute('role', 'status');
    } catch (error) {
        feedback.textContent = error.message || 'Koneksi gagal. Periksa jaringan lalu coba kembali.';
        feedback.className = 'alert alert-warning mb-3';
        feedback.setAttribute('role', 'alert');
    } finally {
        root.classList.remove('is-loading');
        root.removeAttribute('aria-busy');
        controls.forEach((control) => { control.disabled = false; });
    }
};

document.addEventListener('workspace:before-confirmed-submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-pm-member-mutation')) return;
    event.preventDefault();
    submitProjectMemberMutation(form, event.detail?.submitter);
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-pm-member-mutation') || event.defaultPrevented) return;
    event.preventDefault();
    submitProjectMemberMutation(form, event.submitter);
});

const pwaLaunchScreen = document.querySelector('[data-workspace-pwa-launch-screen]');
if (pwaLaunchScreen && document.documentElement.classList.contains('workspace-pwa-launch-pending')) {
    const launchStartedAt = performance.now();
    let launchFinished = false;
    const visualViewport = window.visualViewport;
    const sizePwaLaunchScreen = () => {
        if (!visualViewport) return;
        const root = document.documentElement;
        root.style.setProperty('--workspace-pwa-launch-left', `${visualViewport.offsetLeft}px`);
        root.style.setProperty('--workspace-pwa-launch-top', `${visualViewport.offsetTop}px`);
        root.style.setProperty('--workspace-pwa-launch-width', `${visualViewport.width}px`);
        root.style.setProperty('--workspace-pwa-launch-height', `${visualViewport.height}px`);
    };
    sizePwaLaunchScreen();
    visualViewport?.addEventListener('resize', sizePwaLaunchScreen);
    visualViewport?.addEventListener('scroll', sizePwaLaunchScreen);
    const finishPwaLaunch = () => {
        if (launchFinished) return;
        launchFinished = true;
        const minimumDuration = 950;
        window.setTimeout(() => {
            pwaLaunchScreen.classList.add('is-leaving');
            window.setTimeout(() => {
                visualViewport?.removeEventListener('resize', sizePwaLaunchScreen);
                visualViewport?.removeEventListener('scroll', sizePwaLaunchScreen);
                document.documentElement.classList.remove('workspace-pwa-launch-pending');
                pwaLaunchScreen.remove();
            }, 380);
        }, Math.max(0, minimumDuration - (performance.now() - launchStartedAt)));
    };
    if (document.readyState === 'complete') finishPwaLaunch();
    else window.addEventListener('load', finishPwaLaunch, { once: true });
    window.setTimeout(finishPwaLaunch, 5000);
}

// Shared image lightbox for small inline screenshots and other opted-in images.
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-workspace-image-zoom]');
    if (!trigger) return;

    let dialog = document.querySelector('[data-workspace-image-lightbox]');
    if (!dialog) {
        dialog = document.createElement('dialog');
        dialog.className = 'workspace-image-lightbox';
        dialog.setAttribute('data-workspace-image-lightbox', '');
        dialog.setAttribute('aria-labelledby', 'workspaceImageLightboxTitle');
        dialog.innerHTML = `
            <div class="workspace-image-lightbox-panel">
                <header class="workspace-image-lightbox-header">
                    <h2 id="workspaceImageLightboxTitle" class="workspace-image-lightbox-title"></h2>
                    <div class="workspace-image-lightbox-controls" aria-label="Kontrol gambar">
                        <button type="button" data-image-zoom-out aria-label="Perkecil gambar">−</button>
                        <output data-image-zoom-level aria-live="polite">100%</output>
                        <button type="button" data-image-zoom-in aria-label="Perbesar gambar">+</button>
                        <button type="button" data-image-zoom-reset aria-label="Atur ulang zoom">Atur ulang</button>
                        <button type="button" data-image-lightbox-close aria-label="Tutup gambar">Tutup</button>
                    </div>
                </header>
                <div class="workspace-image-lightbox-viewport" data-image-lightbox-viewport>
                    <img class="workspace-image-lightbox-image" data-image-lightbox-image alt="">
                </div>
                <p class="workspace-image-lightbox-help">Gunakan tombol zoom atau Ctrl + roda mouse untuk memperbesar dan memperkecil gambar.</p>
            </div>`;
        document.body.append(dialog);

        const image = dialog.querySelector('[data-image-lightbox-image]');
        const viewport = dialog.querySelector('[data-image-lightbox-viewport]');
        const level = dialog.querySelector('[data-image-zoom-level]');
        let zoom = 1;
        let fitWidth = 0;
        let fitHeight = 0;
        let lastTrigger = null;
        const renderZoom = () => {
            const width = Math.max(1, Math.round(fitWidth * zoom));
            image.style.width = `${width}px`;
            image.style.height = 'auto';
            level.value = `${Math.round(zoom * 100)}%`;
            level.textContent = `${Math.round(zoom * 100)}%`;
        };
        const fitImage = () => {
            if (!image.naturalWidth || !image.naturalHeight) return;
            const maxWidth = Math.max(240, Math.min(window.innerWidth - 56, 1120));
            const maxHeight = Math.max(180, Math.min(window.innerHeight - 176, 760));
            const ratio = Math.min(maxWidth / image.naturalWidth, maxHeight / image.naturalHeight, 1);
            fitWidth = image.naturalWidth * ratio;
            fitHeight = image.naturalHeight * ratio;
            renderZoom();
        };
        const open = (button) => {
            lastTrigger = button;
            zoom = 1;
            dialog.querySelector('.workspace-image-lightbox-title').textContent = button.dataset.imageAlt || 'Tangkapan layar';
            image.alt = button.dataset.imageAlt || 'Tangkapan layar';
            image.src = button.dataset.imageSrc || button.querySelector('img')?.currentSrc || '';
            if (!dialog.open) dialog.showModal();
            if (image.complete) fitImage();
            else image.addEventListener('load', fitImage, { once: true });
            viewport.scrollTop = 0;
            viewport.scrollLeft = 0;
            dialog.querySelector('[data-image-lightbox-close]').focus();
        };

        dialog.querySelector('[data-image-lightbox-close]').addEventListener('click', () => dialog.close());
        dialog.querySelector('[data-image-zoom-in]').addEventListener('click', () => { zoom = Math.min(4, zoom * 1.25); renderZoom(); });
        dialog.querySelector('[data-image-zoom-out]').addEventListener('click', () => { zoom = Math.max(.4, zoom / 1.25); renderZoom(); });
        dialog.querySelector('[data-image-zoom-reset]').addEventListener('click', () => { zoom = 1; renderZoom(); viewport.scrollTo({ top: 0, left: 0 }); });
        dialog.addEventListener('click', (clickEvent) => { if (clickEvent.target === dialog) dialog.close(); });
        dialog.addEventListener('close', () => lastTrigger?.focus());
        dialog.addEventListener('keydown', (keyEvent) => {
            if (keyEvent.key === '+' || keyEvent.key === '=') { keyEvent.preventDefault(); zoom = Math.min(4, zoom * 1.25); renderZoom(); }
            if (keyEvent.key === '-') { keyEvent.preventDefault(); zoom = Math.max(.4, zoom / 1.25); renderZoom(); }
            if (keyEvent.key === '0') { zoom = 1; renderZoom(); viewport.scrollTo({ top: 0, left: 0 }); }
        });
        image.addEventListener('wheel', (wheelEvent) => {
            if (!wheelEvent.ctrlKey && !wheelEvent.metaKey) return;
            wheelEvent.preventDefault();
            zoom = Math.min(4, Math.max(.4, zoom * (wheelEvent.deltaY < 0 ? 1.12 : 1 / 1.12)));
            renderZoom();
        }, { passive: false });
        window.addEventListener('resize', () => { if (dialog.open) fitImage(); });
        dialog._workspaceOpenImage = open;
    }

    dialog._workspaceOpenImage(trigger);
});



document.querySelectorAll('[data-workspace-avatar-photo]').forEach((image) => {
    image.addEventListener('error', () => {
        image.hidden = true;
        const fallback = image.nextElementSibling;
        if (fallback?.matches('[data-workspace-avatar-fallback]')) fallback.hidden = false;
    });
});

document.querySelectorAll('[data-account-profile-photo-form]').forEach((form) => {
    const input = form.querySelector('[data-account-profile-photo-input]');
    const error = form.querySelector('[data-account-profile-photo-error]');
    const name = form.querySelector('[data-account-profile-photo-name]');
    const preview = document.querySelector('[data-account-photo-preview]');
    const fallback = document.querySelector('[data-account-photo-fallback]');
    const saveButton = form.querySelector('button[type="submit"]:not([form])');
    const maxBytes = 2 * 1024 * 1024;
    if (!input || !error) return;

    let selectionVersion = 0;
    let isCompressing = false;
    let compressedFile = null;

    preview?.addEventListener('error', () => {
        preview.hidden = true;
        if (fallback) fallback.hidden = false;
    });

    const setError = (message) => {
        input.setCustomValidity(message);
        input.classList.toggle('is-invalid', Boolean(message));
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        error.textContent = message;
        error.hidden = !message;
    };

    const formatBytes = (bytes) => bytes >= 1024 * 1024
        ? `${(bytes / (1024 * 1024)).toFixed(2)} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;

    const canvasToBlob = (canvas, type, quality) => new Promise((resolve, reject) => {
        canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error('Gambar tidak dapat dikompresi.')), type, quality);
    });

    const compressProfilePhoto = async (file) => {
        let source;
        let sourceUrl = null;
        let isBitmap = false;
        try {
            if ('createImageBitmap' in window) {
                source = await createImageBitmap(file);
                isBitmap = true;
            } else {
                sourceUrl = URL.createObjectURL(file);
                source = new Image();
                source.src = sourceUrl;
                await source.decode();
            }

            const sourceWidth = source.width || source.naturalWidth;
            const sourceHeight = source.height || source.naturalHeight;
            if (!sourceWidth || !sourceHeight) throw new Error('Dimensi gambar tidak dapat dibaca.');

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d', { alpha: false });
            if (!context) throw new Error('Browser tidak dapat memproses gambar.');

            let scale = Math.min(1, 1600 / Math.max(sourceWidth, sourceHeight));
            let outputType = 'image/webp';
            let outputBlob = null;
            for (let resizeAttempt = 0; resizeAttempt < 10; resizeAttempt += 1) {
                canvas.width = Math.max(1, Math.round(sourceWidth * scale));
                canvas.height = Math.max(1, Math.round(sourceHeight * scale));
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(source, 0, 0, canvas.width, canvas.height);

                for (const quality of [0.84, 0.70, 0.56, 0.42]) {
                    outputBlob = await canvasToBlob(canvas, outputType, quality);
                    if (outputType === 'image/webp' && outputBlob.type !== 'image/webp') {
                        outputType = 'image/jpeg';
                        context.fillStyle = '#ffffff';
                        context.fillRect(0, 0, canvas.width, canvas.height);
                        context.drawImage(source, 0, 0, canvas.width, canvas.height);
                        outputBlob = await canvasToBlob(canvas, outputType, quality);
                    }
                    if (outputBlob.size <= maxBytes) {
                        const extension = outputType === 'image/webp' ? 'webp' : 'jpg';
                        return new File([outputBlob], `profile-photo.${extension}`, { type: outputType, lastModified: Date.now() });
                    }
                }

                if (Math.max(canvas.width, canvas.height) <= 320) break;
                scale *= 0.8;
            }

            throw new Error('Foto masih lebih dari 2 MB setelah dikompresi. Pilih gambar lain dengan resolusi lebih rendah.');
        } finally {
            if (isBitmap) source.close();
            if (sourceUrl) URL.revokeObjectURL(sourceUrl);
        }
    };

    input.addEventListener('change', async () => {
        const version = ++selectionVersion;
        const file = input.files?.[0];
        compressedFile = null;
        if (!file) {
            isCompressing = false;
            if (saveButton) saveButton.disabled = false;
            setError('');
            if (name) name.textContent = 'Belum ada file dipilih.';
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const extensionAllowed = /\.(jpe?g|png|webp)$/i.test(file.name);
        if (!(allowedTypes.includes(file.type) || (!file.type && extensionAllowed))) {
            isCompressing = false;
            if (saveButton) saveButton.disabled = false;
            setError('Pilih gambar JPG, PNG, atau WebP.');
            if (name) name.textContent = file.name;
            return;
        }

        isCompressing = true;
        setError('');
        if (saveButton) saveButton.disabled = true;
        if (name) name.textContent = `Mengompresi ${file.name} di perangkat...`;

        try {
            const result = await compressProfilePhoto(file);
            if (version !== selectionVersion) return;

            compressedFile = result;
            try {
                const transfer = new DataTransfer();
                transfer.items.add(result);
                input.files = transfer.files;
            } catch (_) {
                // FormData fallback di bawah tetap mengirim hasil kompresi.
            }

            if (name) name.textContent = `Kompresi selesai: ${formatBytes(file.size)} → ${formatBytes(result.size)}. File siap diunggah.`;
            if (preview) {
                if (preview.dataset.previewObjectUrl) URL.revokeObjectURL(preview.dataset.previewObjectUrl);
                const objectUrl = URL.createObjectURL(result);
                preview.dataset.previewObjectUrl = objectUrl;
                preview.src = objectUrl;
                preview.hidden = false;
                if (fallback) fallback.hidden = true;
            }
            setError('');
        } catch (compressionError) {
            if (version !== selectionVersion) return;
            setError(compressionError?.message || 'Foto gagal dikompresi. Pilih gambar lain.');
            if (name) name.textContent = file.name;
        } finally {
            if (version === selectionVersion) {
                isCompressing = false;
                if (saveButton) saveButton.disabled = false;
            }
        }
    });

    form.addEventListener('formdata', (event) => {
        if (compressedFile) event.formData.set('photo', compressedFile, compressedFile.name);
    });

    form.addEventListener('submit', (event) => {
        if (isCompressing) setError('Tunggu sampai kompresi foto selesai.');
        else if (!compressedFile) setError('Pilih foto profil terlebih dahulu.');
        else if (compressedFile.size > maxBytes) setError('Ukuran foto maksimal 2 MB setelah kompresi.');
        if (!form.reportValidity()) event.preventDefault();
    });
});

const claimMutationFeedbackKey = 'workspace.claim-mutation-feedback';
const workspaceMutationFeedbackKey = 'workspace.mutation-feedback';
const placeWorkspaceFeedbackBelowPageTitle = () => {
    const content = document.querySelector('.workspace-content');
    if (!content) return;

    const title = content.querySelector('h1');
    if (!title) return;

    let titleBlock = title.closest('.workspace-page-header');
    if (!titleBlock) {
        let candidate = title;
        while (candidate.parentElement && candidate.parentElement !== content) {
            candidate = candidate.parentElement;
            const display = window.getComputedStyle(candidate).display;
            if (display === 'flex' || display === 'grid') {
                titleBlock = candidate;
                break;
            }
        }

        if (!titleBlock) {
            titleBlock = title;
            while (titleBlock.parentElement && titleBlock.parentElement !== content) {
                titleBlock = titleBlock.parentElement;
            }
        }
    }
    if (!titleBlock) return;

    let insertionPoint = titleBlock;
    content.querySelectorAll('.workspace-alert, :scope > .alert').forEach((alert) => {
        if (alert.hidden || alert.classList.contains('d-none') || titleBlock.contains(alert)) return;
        if (alert.matches('.workspace-system-health-result, [data-workspace-ajax-error], [data-claim-ajax-errors]')) return;
        alert.classList.add('workspace-feedback');
        insertionPoint.insertAdjacentElement('afterend', alert);
        insertionPoint = alert;
    });
};
const showWorkspaceFeedback = (message, type = 'success') => {
    const content = document.querySelector('.workspace-content');
    if (!content) return;

    const alert = document.createElement('div');
    alert.className = `alert alert-${type} workspace-alert`;
    alert.setAttribute('role', type === 'danger' ? 'alert' : 'status');
    alert.setAttribute('aria-live', type === 'danger' ? 'assertive' : 'polite');
    alert.textContent = message;
    content.append(alert);
    placeWorkspaceFeedbackBelowPageTitle();
};
placeWorkspaceFeedbackBelowPageTitle();

try {
    const pendingFeedback = JSON.parse(window.sessionStorage.getItem(workspaceMutationFeedbackKey) || window.sessionStorage.getItem(claimMutationFeedbackKey) || 'null');
    window.sessionStorage.removeItem(workspaceMutationFeedbackKey);
    window.sessionStorage.removeItem(claimMutationFeedbackKey);
    if (pendingFeedback?.path === window.location.pathname && typeof pendingFeedback.message === 'string') {
        const content = document.querySelector('.workspace-content');
        if (content) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-success workspace-alert';
            alert.setAttribute('role', 'status');
            alert.setAttribute('aria-live', 'polite');
            alert.textContent = pendingFeedback.message;
            alert.classList.add('workspace-feedback');
            content.append(alert);
            placeWorkspaceFeedbackBelowPageTitle();
        }
    }
} catch (_) {}

const DEFAULT_UPLOAD_MAX_BYTES = 5 * 1024 * 1024;
const uploadError = (input) => {
    let feedback = input.closest('.claim-attachment-field')?.querySelector('[data-workspace-upload-error]')
        || input.parentElement?.querySelector('[data-workspace-upload-error]');
    if (!feedback) {
        feedback = document.createElement('div');
        feedback.dataset.workspaceUploadError = '';
        feedback.className = 'invalid-feedback';
        const panel = input.closest('.claim-attachment-field');
        if (panel) panel.append(feedback);
        else input.insertAdjacentElement('afterend', feedback);
    }
    return feedback;
};
const validateUploadInput = (input) => {
    const oversized = [...(input.files || [])].some((file) => file.size > DEFAULT_UPLOAD_MAX_BYTES);
    input.setCustomValidity(oversized ? 'Ukuran setiap file maksimal 5 MB.' : '');
    const feedback = uploadError(input);
    feedback.textContent = oversized ? 'Ukuran setiap file maksimal 5 MB.' : '';
    feedback.classList.toggle('d-block', oversized);
    input.classList.toggle('is-invalid', oversized);
    return !oversized;
};

const workspaceDateLocale = 'id-ID';
const workspaceDateFormatters = {
    date: new Intl.DateTimeFormat(workspaceDateLocale, { day: 'numeric', month: 'long', year: 'numeric' }),
    time: new Intl.DateTimeFormat(workspaceDateLocale, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }),
    month: new Intl.DateTimeFormat(workspaceDateLocale, { month: 'long' }),
    weekday: new Intl.DateTimeFormat(workspaceDateLocale, { weekday: 'short' }),
};
const workspaceDateParts = (value) => {
    const [date = '', time = '00:00'] = value.split('T');
    const [year, month, day] = date.split('-').map(Number);
    const [hour = 0, minute = 0] = time.split(':').map(Number);
    return { year: year || new Date().getFullYear(), month: (month || 1) - 1, day: day || 1, hour, minute, date, time };
};
const workspaceDateInputValue = (parts, withTime) => `${parts.year}-${String(parts.month + 1).padStart(2, '0')}-${String(parts.day).padStart(2, '0')}${withTime ? `T${String(parts.hour).padStart(2, '0')}:${String(parts.minute).padStart(2, '0')}` : ''}`;
const workspaceDateToLocal = (parts) => new Date(parts.year, parts.month, parts.day, parts.hour || 0, parts.minute || 0);
const workspaceDateDisplay = (value, withTime) => {
    if (!value) return '';
    const parts = workspaceDateParts(value);
    const date = workspaceDateToLocal(parts);
    if (!withTime) return workspaceDateFormatters.date.format(date);
    const timeParts = Object.fromEntries(workspaceDateFormatters.time.formatToParts(date).map(({ type, value: part }) => [type, part]));
    return `${workspaceDateFormatters.date.format(date)} ${timeParts.hour}:${timeParts.minute}`;
};
const workspaceInitializedDateFields = new WeakSet();
const initializeWorkspaceDateInputs = (scope = document) => {
    const clonedFields = [];
    if (scope instanceof Element && scope.matches('.workspace-localized-date-field')) clonedFields.push(scope);
    clonedFields.push(...(scope.querySelectorAll?.('.workspace-localized-date-field') || []));
    clonedFields.forEach((field) => {
        if (workspaceInitializedDateFields.has(field)) return;
        const source = field.nextElementSibling?.matches('.workspace-date-source[data-workspace-date-enhanced]')
            ? field.nextElementSibling
            : null;
        const visible = field.querySelector('.workspace-localized-date-input');
        if (!source || !visible) return;

        source.type = source.dataset.workspaceDateOriginalType || 'date';
        source.required = visible.required;
        source.id = visible.id;
        source.classList.remove('workspace-date-source');
        source.classList.add('form-control');
        source.classList.toggle('is-invalid', visible.classList.contains('is-invalid'));
        delete source.dataset.workspaceDateEnhanced;
        delete source.dataset.workspaceDateOriginalType;
        field.before(source);
        field.remove();
    });

    const inputs = [];
    if (scope instanceof HTMLInputElement && ['date', 'datetime-local'].includes(scope.type)) inputs.push(scope);
    inputs.push(...(scope.querySelectorAll?.('input[type="date"], input[type="datetime-local"]') || []));
    inputs.forEach((source) => {
        if (source.dataset.workspaceDateEnhanced) return;
        source.dataset.workspaceDateEnhanced = 'true';
        const withTime = source.type === 'datetime-local';
        source.dataset.workspaceDateOriginalType = source.type;
        const wasRequired = source.required;
        const wasInvalid = source.classList.contains('is-invalid');
        const originalId = source.id;
        source.type = 'hidden';
        source.required = false;
        source.removeAttribute('id');
        source.classList.remove('form-control', 'is-invalid');
        source.classList.add('workspace-date-source');

        const field = document.createElement('div');
        field.className = 'workspace-localized-date-field';
        const visible = document.createElement('input');
        visible.type = 'text';
        visible.className = 'form-control workspace-localized-date-input';
        visible.readOnly = true;
        visible.placeholder = ' ';
        visible.autocomplete = 'off';
        visible.setAttribute('role', 'combobox');
        visible.setAttribute('aria-haspopup', 'dialog');
        visible.setAttribute('aria-expanded', 'false');
        visible.setAttribute('aria-readonly', 'true');
        if (originalId) visible.id = originalId;
        if (wasRequired || source.hasAttribute('data-required')) visible.required = true;
        visible.setAttribute('aria-label', withTime ? 'Pilih tanggal dan waktu' : 'Pilih tanggal');
        if (wasInvalid) visible.classList.add('is-invalid');
        visible.value = workspaceDateDisplay(source.value, withTime);
        let serverInvalid = wasInvalid;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'workspace-localized-date-trigger';
        trigger.setAttribute('aria-label', withTime ? 'Buka kalender tanggal dan waktu' : 'Buka kalender');
        trigger.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3v4M16.5 3v4M3.5 9h17M7.5 12.5h2M12 12.5h2M7.5 16.5h2"/></svg>';
        field.append(visible, trigger);
        source.before(field);
        workspaceInitializedDateFields.add(field);
        const label = field.parentElement?.querySelector('label[for="' + CSS.escape(originalId || '') + '"]');
        if (label) label.htmlFor = visible.id;

        const feedback = field.parentElement?.querySelector('.invalid-feedback');
        const syncValidity = () => {
            const outOfRange = Boolean(source.value && ((source.min && source.value < source.min) || (source.max && source.value > source.max)));
            const invalid = (visible.required && !source.value) || outOfRange || serverInvalid;
            visible.setCustomValidity(outOfRange ? 'Tanggal dan waktu harus berada dalam rentang yang diizinkan.' : invalid ? 'Pilih tanggal dan waktu yang valid.' : '');
            visible.classList.toggle('is-invalid', invalid);
            if (feedback && !source.classList.contains('is-invalid')) feedback.classList.toggle('d-block', invalid);
        };
        const updateFromSource = () => {
            serverInvalid = false;
            visible.value = workspaceDateDisplay(source.value, withTime);
            syncValidity();
        };
        source.addEventListener('change', updateFromSource);
        source.form?.addEventListener('reset', () => window.setTimeout(updateFromSource, 0));

        let panel;
        let backdrop;
        let viewYear;
        let viewMonth;
        let pendingValue = '';
        let pendingHasSelection = false;
        let mobileDialog = false;
        const close = () => {
            panel?.remove();
            backdrop?.remove();
            panel = null;
            backdrop = null;
            document.body.classList.remove('workspace-leave-date-dialog-open');
            visible.setAttribute('aria-expanded', 'false');
        };
        const open = () => {
            close();
            mobileDialog = Boolean(source.form?.matches('[data-leave-form], #overtime-form, #claim-form, [data-client-validation="employee"], [data-workspace-holiday-form], [data-workspace-announcement-form], [data-workspace-hris-settings-form], [data-workspace-mobile-date-dialog]') && window.matchMedia('(max-width: 767.98px)').matches);
            pendingValue = source.value;
            pendingHasSelection = Boolean(source.value);
            const now = new Date();
            const selected = workspaceDateParts(source.value || workspaceDateInputValue({ year: now.getFullYear(), month: now.getMonth(), day: now.getDate(), hour: now.getHours(), minute: now.getMinutes() }, withTime));
            viewYear = selected.year;
            viewMonth = selected.month;
            panel = document.createElement('div');
            panel.className = `workspace-localized-date-popover${mobileDialog ? ' workspace-localized-date-dialog' : ''}`;
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-label', withTime ? 'Pilih tanggal dan waktu' : 'Pilih tanggal');
            panel.addEventListener('click', (event) => event.stopPropagation());
            const render = () => {
                const firstDay = new Date(viewYear, viewMonth, 1);
                const offset = (firstDay.getDay() + 6) % 7;
                const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                const current = mobileDialog && !pendingHasSelection
                    ? { year: -1, month: -1, day: -1 }
                    : workspaceDateParts((mobileDialog ? pendingValue : source.value) || workspaceDateInputValue(selected, withTime));
                panel.replaceChildren();
                const header = document.createElement('div');
                header.className = 'workspace-localized-date-header';
                const previous = document.createElement('button');
                previous.type = 'button'; previous.className = 'workspace-localized-date-nav'; previous.textContent = '‹'; previous.setAttribute('aria-label', 'Bulan sebelumnya');
                previous.addEventListener('click', () => { viewMonth--; if (viewMonth < 0) { viewMonth = 11; viewYear--; } render(); });
                const title = document.createElement('strong');
                title.textContent = `${workspaceDateFormatters.month.format(new Date(viewYear, viewMonth, 1))} ${viewYear}`;
                const next = document.createElement('button');
                next.type = 'button'; next.className = 'workspace-localized-date-nav'; next.textContent = '›'; next.setAttribute('aria-label', 'Bulan berikutnya');
                next.addEventListener('click', () => { viewMonth++; if (viewMonth > 11) { viewMonth = 0; viewYear++; } render(); });
                header.append(previous, title, next);
                const grid = document.createElement('div'); grid.className = 'workspace-localized-date-grid';
                const monday = new Date(2024, 0, 1);
                for (let index = 0; index < 7; index++) {
                    const weekday = document.createElement('span'); weekday.className = 'workspace-localized-date-weekday';
                    weekday.textContent = workspaceDateFormatters.weekday.format(new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + index));
                    grid.append(weekday);
                }
                for (let index = 0; index < 42; index++) {
                    const day = index - offset + 1;
                    const cellDate = new Date(viewYear, viewMonth, day);
                    const cell = document.createElement('button'); cell.type = 'button'; cell.className = 'workspace-localized-date-day';
                    if (cellDate.getMonth() !== viewMonth) cell.classList.add('is-outside');
                    if (cellDate.getFullYear() === current.year && cellDate.getMonth() === current.month && cellDate.getDate() === current.day) cell.classList.add('is-selected');
                    const value = `${cellDate.getFullYear()}-${String(cellDate.getMonth() + 1).padStart(2, '0')}-${String(cellDate.getDate()).padStart(2, '0')}`;
                    const candidate = `${value}${withTime ? `T${String(selected.hour).padStart(2, '0')}:${String(selected.minute).padStart(2, '0')}` : ''}`;
                    cell.disabled = Boolean((source.min && candidate < source.min) || (source.max && candidate > source.max));
                    cell.textContent = String(cellDate.getDate());
                    cell.setAttribute('aria-label', workspaceDateFormatters.date.format(cellDate));
                    cell.addEventListener('click', () => {
                        const chosen = { year: cellDate.getFullYear(), month: cellDate.getMonth(), day: cellDate.getDate(), hour: selected.hour, minute: selected.minute };
                        if (mobileDialog) {
                            pendingValue = workspaceDateInputValue(chosen, withTime);
                            pendingHasSelection = true;
                            Object.assign(selected, chosen);
                            render();
                            panel.querySelector('.workspace-localized-date-day.is-selected:not(:disabled)')?.focus();
                        } else {
                            source.value = workspaceDateInputValue(chosen, withTime);
                            source.dispatchEvent(new Event('input', { bubbles: true }));
                            source.dispatchEvent(new Event('change', { bubbles: true }));
                            close();
                            visible.focus();
                        }
                    });
                    grid.append(cell);
                }
                panel.append(header, grid);
                if (withTime) {
                    const time = document.createElement('div'); time.className = 'workspace-localized-date-time';
                    const label = document.createElement('span'); label.textContent = 'Waktu';
                    const hour = document.createElement('select'); hour.setAttribute('aria-label', 'Jam');
                    for (let value = 0; value < 24; value++) { const option = new Option(String(value).padStart(2, '0'), String(value).padStart(2, '0')); option.selected = value === selected.hour; hour.add(option); }
                    const separator = document.createElement('span'); separator.textContent = ':';
                    const minute = document.createElement('select'); minute.setAttribute('aria-label', 'Menit');
                    for (let value = 0; value < 60; value++) { const option = new Option(String(value).padStart(2, '0'), String(value).padStart(2, '0')); option.selected = value === selected.minute; minute.add(option); }
                    const applyTime = () => {
                        selected.hour = Number(hour.value);
                        selected.minute = Number(minute.value);
                        if (mobileDialog) {
                            if (pendingHasSelection) pendingValue = workspaceDateInputValue(selected, true);
                        } else {
                            source.value = workspaceDateInputValue(selected, true);
                            source.dispatchEvent(new Event('input', { bubbles: true }));
                            source.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    };
                    hour.addEventListener('change', applyTime);
                    minute.addEventListener('change', applyTime);
                    time.append(label, hour, separator, minute); panel.append(time);
                }
                if (!source.required) {
                    const clear = document.createElement('button'); clear.type = 'button'; clear.className = 'workspace-localized-date-clear'; clear.textContent = 'Hapus tanggal';
                    clear.addEventListener('click', () => {
                        if (mobileDialog) { pendingValue = ''; pendingHasSelection = false; render(); }
                        else { source.value = ''; source.dispatchEvent(new Event('input', { bubbles: true })); source.dispatchEvent(new Event('change', { bubbles: true })); close(); visible.focus(); }
                    });
                    panel.append(clear);
                }
                if (mobileDialog) {
                    const footer = document.createElement('div'); footer.className = 'workspace-localized-date-dialog-actions';
                    const cancel = document.createElement('button'); cancel.type = 'button'; cancel.className = 'btn btn-outline-secondary'; cancel.textContent = 'Batal';
                    cancel.addEventListener('click', () => { close(); visible.focus(); });
                    const confirm = document.createElement('button'); confirm.type = 'button'; confirm.className = 'btn btn-primary'; confirm.textContent = 'OK';
                    confirm.addEventListener('click', () => {
                        source.value = pendingValue;
                        source.dispatchEvent(new Event('input', { bubbles: true }));
                        source.dispatchEvent(new Event('change', { bubbles: true }));
                        close(); visible.focus();
                    });
                    footer.append(cancel, confirm); panel.append(footer);
                } else {
                    const footer = document.createElement('div'); footer.className = 'workspace-localized-date-desktop-actions';
                    const clear = panel.querySelector('.workspace-localized-date-clear');
                    if (clear) footer.append(clear);
                    const closeButton = document.createElement('button'); closeButton.type = 'button'; closeButton.className = 'btn btn-sm btn-outline-secondary'; closeButton.textContent = 'Tutup';
                    closeButton.addEventListener('click', () => { close(); visible.focus(); });
                    footer.append(closeButton); panel.append(footer);
                    const rect = visible.getBoundingClientRect();
                    panel.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - Math.min(340, window.innerWidth - 16) - 8))}px`;
                    panel.style.top = `${Math.max(8, Math.min(rect.bottom + 6, window.innerHeight - 420))}px`;
                }
            };
            render();
            if (mobileDialog) {
                backdrop = document.createElement('div'); backdrop.className = 'workspace-localized-date-dialog-backdrop';
                backdrop.addEventListener('click', () => { close(); visible.focus(); });
                document.body.append(backdrop);
                document.body.classList.add('workspace-leave-date-dialog-open');
            }
            document.body.append(panel); visible.setAttribute('aria-expanded', 'true');
            panel.querySelector('.workspace-localized-date-day.is-selected:not(:disabled)')?.focus();
        };
        visible.addEventListener('click', open);
        visible.addEventListener('beforeinput', (event) => event.preventDefault());
        visible.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); open(); return; }
            if (!['Tab', 'Escape', 'Shift', 'Control', 'Alt', 'Meta'].includes(event.key)) event.preventDefault();
        });
        trigger.addEventListener('click', open);
        document.addEventListener('click', (event) => { if (panel && !panel.contains(event.target) && !field.contains(event.target)) close(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && panel) { close(); visible.focus(); } });
        source.form?.addEventListener('submit', () => syncValidity(), true);
        syncValidity();
    });
};
window.workspaceInitializeDateInputs = initializeWorkspaceDateInputs;
document.addEventListener('change', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.type === 'file') validateUploadInput(event.target);
});
document.addEventListener('submit', (event) => {
    const invalid = [...event.target.querySelectorAll('input[type="file"]')].find((input) => !validateUploadInput(input));
    if (!invalid) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    invalid.closest('.claim-attachment-field')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    const visibleControl = invalid.closest('.claim-attachment-field')?.querySelector('[data-choose-claim-file], [data-capture-claim-photo]');
    (visibleControl || invalid).focus({ preventScroll: true });
}, true);

window.workspaceRenderPdfThumbnail = async (blob) => {
    const [pdfjsLib, workerModule] = await Promise.all([
        import('pdfjs-dist'),
        import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
    ]);
    pdfjsLib.GlobalWorkerOptions.workerSrc = workerModule.default;
    const loadingTask = pdfjsLib.getDocument({ data: await blob.arrayBuffer() });
    const pdfDocument = await loadingTask.promise;
    try {
        const page = await pdfDocument.getPage(1);
        const viewport = page.getViewport({ scale: 1 });
        const scaled = page.getViewport({ scale: 96 / viewport.width });
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(scaled.width);
        canvas.height = Math.ceil(scaled.height);
        await page.render({ canvas, canvasContext: canvas.getContext('2d'), viewport: scaled }).promise;
        return canvas.toDataURL('image/jpeg', 0.78);
    } finally {
        await loadingTask.destroy();
    }
};

const workspacePdfModule = Promise.all([
    import('pdfjs-dist'),
    import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
]).then(([pdfjsLib, workerModule]) => {
    pdfjsLib.GlobalWorkerOptions.workerSrc = workerModule.default;
    return pdfjsLib;
});
const workspacePdfViewers = new WeakMap();
window.workspacePdfViewer = {
    mount(host, url, downloadUrl = url) {
        if (!host || !url) return null;
        this.destroy(host.firstElementChild);
        host.replaceChildren();
        const viewer = document.createElement('section');
        viewer.className = 'workspace-pdf-viewer';
        viewer.dataset.workspacePdfViewer = '';
        viewer.dataset.pdfUrl = url;
        viewer.dataset.downloadUrl = downloadUrl;
        viewer.setAttribute('aria-label', 'Pratinjau PDF');
        viewer.innerHTML = '<div class="workspace-pdf-toolbar" role="toolbar" aria-label="Kontrol PDF"><div class="workspace-pdf-page-controls"><button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-previous aria-label="Halaman sebelumnya" disabled>‹</button><span data-pdf-page-status aria-live="polite">Memuat PDF…</span><button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-next aria-label="Halaman berikutnya" disabled>›</button></div><div class="workspace-pdf-zoom-controls"><button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-zoom-out aria-label="Perkecil PDF" disabled>−</button><span data-pdf-zoom-label>100%</span><button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-zoom-in aria-label="Perbesar PDF" disabled>+</button></div><a class="btn btn-sm btn-outline-primary" data-pdf-download>Unduh</a></div><div class="workspace-pdf-pages" data-pdf-page-viewport tabindex="0" aria-label="Semua halaman PDF"></div><div class="workspace-pdf-error" data-pdf-error role="alert" hidden>PDF tidak dapat ditampilkan. Silakan unduh file untuk membukanya.</div>';
        host.append(viewer);
        if (host.closest('.modal.show')) this.load(viewer, url, downloadUrl);
        return viewer;
    },
    async load(container, url, downloadUrl = url) {
        if (!container || !url) return;
        this.destroy(container);
        const viewer = { token: 0, document: null, task: null, renderTasks: [], resizeObserver: null, pageObserver: null, page: 1, zoom: 1, isRendering: false, scrollHandler: null };
        workspacePdfViewers.set(container, viewer);
        const viewport = container.querySelector('[data-pdf-page-viewport]');
        const status = container.querySelector('[data-pdf-page-status]');
        const zoomLabel = container.querySelector('[data-pdf-zoom-label]');
        const error = container.querySelector('[data-pdf-error]');
        const download = container.querySelector('[data-pdf-download]');
        const resetControl = (selector) => {
            const control = container.querySelector(selector);
            if (!control) return null;
            const replacement = control.cloneNode(true);
            control.replaceWith(replacement);
            return replacement;
        };
        const previous = resetControl('[data-pdf-previous]');
        const next = resetControl('[data-pdf-next]');
        const zoomOut = resetControl('[data-pdf-zoom-out]');
        const zoomIn = resetControl('[data-pdf-zoom-in]');
        if (!viewport || !status || !zoomLabel || !error) return;
        if (download) download.href = downloadUrl;
        error.textContent = 'PDF tidak dapat ditampilkan. Silakan unduh file untuk membukanya.';
        error.hidden = true;
        viewport.replaceChildren();
        status.textContent = 'Memuat PDF…';
        try {
            const pdfjsLib = await workspacePdfModule;
            if (workspacePdfViewers.get(container) !== viewer) return;
            viewer.task = pdfjsLib.getDocument({ url, withCredentials: true });
            viewer.document = await viewer.task.promise;
            const updateControls = () => {
                status.textContent = `Halaman ${viewer.page} dari ${viewer.document.numPages} · Semua halaman ditampilkan`;
                zoomLabel.textContent = `${Math.round(viewer.zoom * 100)}%`;
                if (previous) previous.disabled = viewer.page <= 1;
                if (next) next.disabled = viewer.page >= viewer.document.numPages;
                if (zoomOut) zoomOut.disabled = viewer.zoom <= .5;
                if (zoomIn) zoomIn.disabled = viewer.zoom >= 2.5;
            };
            const scrollToPage = (pageNumber, behavior = 'smooth') => {
                const pageShell = viewport.querySelector(`[data-pdf-page-number="${pageNumber}"]`);
                if (!pageShell) return;
                viewer.page = pageNumber;
                const viewportRect = viewport.getBoundingClientRect();
                const pageRect = pageShell.getBoundingClientRect();
                viewport.scrollTo({ top: viewport.scrollTop + pageRect.top - viewportRect.top - 12, behavior });
                updateControls();
            };
            const showRenderError = () => {
                viewer.isRendering = false;
                error.hidden = false;
            };
            const renderAllPages = async () => {
                viewer.renderTasks.forEach((renderTask) => renderTask.cancel());
                viewer.renderTasks = [];
                if (workspacePdfViewers.get(container) !== viewer) return;
                const token = ++viewer.token;
                viewer.isRendering = true;
                viewport.replaceChildren();
                for (let pageNumber = 1; pageNumber <= viewer.document.numPages; pageNumber += 1) {
                    if (workspacePdfViewers.get(container) !== viewer || token !== viewer.token) return;
                    const page = await viewer.document.getPage(pageNumber);
                    if (workspacePdfViewers.get(container) !== viewer || token !== viewer.token) return;
                    const naturalViewport = page.getViewport({ scale: 1 });
                    const fitScale = Math.max(.35, Math.min(2, (viewport.clientWidth - 24) / naturalViewport.width));
                    const scale = fitScale * viewer.zoom;
                    const pageViewport = page.getViewport({ scale });
                    const pageShell = document.createElement('div');
                    pageShell.className = 'workspace-pdf-page-shell';
                    pageShell.dataset.pdfPageNumber = String(pageNumber);
                    pageShell.style.width = `${Math.max(viewport.clientWidth - 24, pageViewport.width)}px`;
                    const canvas = document.createElement('canvas');
                    canvas.className = 'workspace-pdf-page';
                    canvas.width = Math.ceil(pageViewport.width);
                    canvas.height = Math.ceil(pageViewport.height);
                    canvas.style.width = `${pageViewport.width}px`;
                    canvas.style.height = `${pageViewport.height}px`;
                    canvas.setAttribute('aria-label', `Halaman ${pageNumber} dari ${viewer.document.numPages}`);
                    pageShell.appendChild(canvas);
                    viewport.appendChild(pageShell);
                    const renderTask = page.render({ canvas, canvasContext: canvas.getContext('2d'), viewport: pageViewport });
                    viewer.renderTasks.push(renderTask);
                    try {
                        await renderTask.promise;
                    } catch (renderError) {
                        if (renderError?.name !== 'RenderingCancelledException') throw renderError;
                    }
                    if (workspacePdfViewers.get(container) !== viewer || token !== viewer.token) return;
                }
                if (workspacePdfViewers.get(container) !== viewer || token !== viewer.token) return;
                viewer.isRendering = false;
                viewer.page = Math.min(viewer.page, viewer.document.numPages);
                updateControls();
                scrollToPage(viewer.page, 'auto');
                container.dispatchEvent(new CustomEvent('workspace:pdf-loaded', { bubbles: true }));
            };
            previous?.addEventListener('click', () => scrollToPage(Math.max(1, viewer.page - 1)));
            next?.addEventListener('click', () => scrollToPage(Math.min(viewer.document.numPages, viewer.page + 1)));
            zoomOut?.addEventListener('click', () => {
                viewer.zoom = Math.max(.5, Math.round((viewer.zoom / 1.2) * 100) / 100);
                renderAllPages().catch(showRenderError);
            });
            zoomIn?.addEventListener('click', () => {
                viewer.zoom = Math.min(2.5, Math.round((viewer.zoom * 1.2) * 100) / 100);
                renderAllPages().catch(showRenderError);
            });
            viewer.scrollHandler = () => {
                if (viewer.isRendering) return;
                const viewportTop = viewport.getBoundingClientRect().top + 24;
                const visiblePages = [...viewport.querySelectorAll('[data-pdf-page-number]')];
                const currentPage = visiblePages.filter((pageShell) => pageShell.getBoundingClientRect().top <= viewportTop).at(-1);
                const pageNumber = Number(currentPage?.dataset.pdfPageNumber || 1);
                if (pageNumber !== viewer.page) {
                    viewer.page = pageNumber;
                    updateControls();
                }
            };
            viewport.addEventListener('scroll', viewer.scrollHandler, { passive: true });
            await renderAllPages();
            let observedWidth = viewport.clientWidth;
            viewer.resizeObserver = new ResizeObserver(() => {
                if (!viewer.document || viewport.clientWidth === observedWidth) return;
                observedWidth = viewport.clientWidth;
                renderAllPages().catch(showRenderError);
            });
            viewer.resizeObserver.observe(viewport);
        } catch (loadError) {
            if (workspacePdfViewers.get(container) !== viewer) return;
            viewer.isRendering = false;
            console.error('Gagal merender PDF di viewer aplikasi.', loadError);
            status.textContent = 'PDF tidak dapat dimuat';
            error.hidden = false;
            const fallback = document.createElement('a');
            fallback.className = 'btn btn-primary btn-sm';
            fallback.href = downloadUrl;
            fallback.textContent = 'Unduh PDF';
            error.append(' ', fallback);
            container.dispatchEvent(new CustomEvent('workspace:pdf-loaded', { bubbles: true }));
        }
    },
    destroy(container) {
        const viewer = workspacePdfViewers.get(container);
        if (!viewer) return;
        workspacePdfViewers.delete(container);
        viewer.renderTasks.forEach((renderTask) => renderTask.cancel());
        viewer.resizeObserver?.disconnect();
        viewer.pageObserver?.disconnect();
        if (viewer.scrollHandler) container.querySelector('[data-pdf-page-viewport]')?.removeEventListener('scroll', viewer.scrollHandler);
        viewer.task?.destroy().catch(() => {});
        container.querySelector('[data-pdf-page-viewport]')?.replaceChildren();
    },
};
document.addEventListener('shown.bs.modal', (event) => {
    event.target.querySelectorAll('[data-workspace-pdf-viewer][data-pdf-url]').forEach((container) => {
        window.workspacePdfViewer.load(container, container.dataset.pdfUrl, container.dataset.downloadUrl || container.dataset.pdfUrl);
    });
});
document.addEventListener('hidden.bs.modal', (event) => {
    event.target.querySelectorAll('[data-workspace-pdf-viewer]').forEach((container) => window.workspacePdfViewer.destroy(container));
});

// Inline Blade widgets use Bootstrap's modal/dropdown API as well.
window.bootstrap = bootstrap;

const themeStorageKey = 'basilindo-workspace-theme';
const sidebarStorageKey = 'basilindo-workspace-sidebar-collapsed';
const savedTheme = window.localStorage.getItem(themeStorageKey);
let deferredInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
});

if (savedTheme === 'dark' || savedTheme === 'light') {
    document.documentElement.dataset.theme = savedTheme;
}

const decorateMobilePagination = (scope = document) => {
    const paginations = [];
    if (scope.matches?.('nav .d-sm-none .pagination')) paginations.push(scope);
    paginations.push(...scope.querySelectorAll('nav .d-sm-none .pagination'));
    paginations.forEach((pagination) => {
            if (pagination.dataset.workspacePaginationDecorated === 'true') return;
            pagination.classList.add('workspace-pagination-mobile');
            const navigation = pagination.closest('nav');
            const desktopPagination = navigation?.querySelector('.d-sm-flex .pagination');
            const pageEntries = [...(desktopPagination?.querySelectorAll(':scope > .page-item') || [])]
                .map((item) => ({
                    item,
                    page: Number(item.querySelector('.page-link')?.textContent.trim()),
                    href: item.querySelector('.page-link')?.getAttribute('href'),
                    active: item.classList.contains('active'),
                }))
                .filter((entry) => Number.isInteger(entry.page));
            const currentPage = pageEntries.find((entry) => entry.active)?.page || 1;
            const items = pagination.querySelectorAll(':scope > .page-item');
            const previous = items.item(0);
            const next = items.item(items.length - 1);
            previous?.classList.add('workspace-pagination-mobile-nav', 'workspace-pagination-mobile-nav--previous');
            next?.classList.add('workspace-pagination-mobile-nav', 'workspace-pagination-mobile-nav--next');
            const decorateIconControl = (item, label, icon) => {
                const control = item?.querySelector('.page-link');
                if (!control) return null;
                control.setAttribute('aria-label', label);
                const iconElement = document.createElement('span');
                iconElement.className = 'workspace-pagination-mobile-icon';
                iconElement.setAttribute('aria-hidden', 'true');
                iconElement.textContent = icon;
                control.replaceChildren(iconElement);
                return item;
            };
            decorateIconControl(previous, 'Sebelumnya', '‹');
            decorateIconControl(next, 'Berikutnya', '›');

            const createBoundaryControl = (page, kind, label, icon, disabled) => {
                if (!page) return null;
                const item = document.createElement('li');
                item.className = `page-item workspace-pagination-mobile-nav workspace-pagination-mobile-nav--${kind}${disabled ? ' disabled' : ''}`;
                if (disabled) item.setAttribute('aria-disabled', 'true');
                const control = disabled ? document.createElement('span') : document.createElement('a');
                control.className = 'page-link';
                control.setAttribute('aria-label', label);
                if (!disabled && page.href) control.href = page.href;
                const iconElement = document.createElement('span');
                iconElement.className = 'workspace-pagination-mobile-icon';
                iconElement.setAttribute('aria-hidden', 'true');
                iconElement.textContent = icon;
                control.append(iconElement);
                item.append(control);
                return item;
            };
            const firstPage = pageEntries[0];
            const lastPage = pageEntries.at(-1);
            const firstControl = createBoundaryControl(firstPage, 'first', 'Halaman pertama', '«', currentPage === firstPage?.page);
            const lastControl = createBoundaryControl(lastPage, 'last', 'Halaman terakhir', '»', currentPage === lastPage?.page);
            if (firstControl && previous) pagination.insertBefore(firstControl, previous);

            const firstPageNumber = firstPage?.page || 1;
            const lastPageNumber = lastPage?.page || currentPage;
            const visiblePageCount = Math.min(4, lastPageNumber - firstPageNumber + 1);
            const visiblePageStart = Math.min(
                Math.max(firstPageNumber, currentPage - 1),
                lastPageNumber - visiblePageCount + 1,
            );
            const linkedEntry = pageEntries.find((entry) => entry.href);
            const linkedUrl = linkedEntry ? new URL(linkedEntry.href, window.location.origin) : null;
            const pageParameter = linkedUrl
                ? [...linkedUrl.searchParams.keys()].find((key) => pageEntries.some((entry) => entry.href
                    && new URL(entry.href, window.location.origin).searchParams.get(key) === String(entry.page))) || 'page'
                : 'page';
            const visiblePages = Array.from({ length: visiblePageCount }, (_, index) => {
                const page = visiblePageStart + index;
                const entry = pageEntries.find((candidate) => candidate.page === page);
                let href = entry?.href || null;
                if (!entry && linkedUrl) {
                    const url = new URL(linkedUrl);
                    url.searchParams.set(pageParameter, String(page));
                    href = url.href;
                }
                return { page, active: page === currentPage, href };
            });
            visiblePages.forEach((entry) => {
                const pageItem = document.createElement('li');
                pageItem.className = `page-item workspace-pagination-mobile-page${entry.active ? ' active' : ''}`;
                if (entry.active) {
                    pageItem.setAttribute('aria-current', 'page');
                    const activePage = document.createElement('span');
                    activePage.className = 'page-link';
                    activePage.setAttribute('aria-label', `Halaman ${entry.page} dari ${lastPageNumber}`);
                    activePage.textContent = String(entry.page);
                    pageItem.append(activePage);
                } else if (entry.href) {
                    const pageLink = document.createElement('a');
                    pageLink.className = 'page-link';
                    pageLink.href = entry.href;
                    pageLink.setAttribute('aria-label', `Halaman ${entry.page} dari ${lastPageNumber}`);
                    pageLink.textContent = String(entry.page);
                    pageItem.append(pageLink);
                }
                if (pageItem.firstElementChild) pagination.insertBefore(pageItem, next);
            });
            if (lastControl && next) pagination.insertBefore(lastControl, next.nextSibling);
            pagination.dataset.workspacePaginationDecorated = 'true';
    });
};

const decorateWorkspaceTableViewButtons = (scope = document) => {
    const toggleScope = scope instanceof Element ? scope : document;
    toggleScope.querySelectorAll?.('.workspace-table-view-toggle > button').forEach((button) => {
        button.classList.add('workspace-table-view-button');
        if (button.querySelector('svg')) return;
        const mode = button.textContent.trim().toLowerCase().includes('tabel') ? 'table' : 'card';
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('fill', 'none');
        icon.setAttribute('aria-hidden', 'true');
        const addShape = (name, attributes) => {
            const shape = document.createElementNS('http://www.w3.org/2000/svg', name);
            Object.entries(attributes).forEach(([key, value]) => shape.setAttribute(key, value));
            shape.setAttribute('stroke', 'currentColor');
            shape.setAttribute('stroke-width', '1.7');
            shape.setAttribute('stroke-linejoin', 'round');
            icon.append(shape);
        };
        if (mode === 'table') addShape('path', { d: 'M4 5.5h16v13H4zM4 10h16M9 5.5v13' });
        else {
            addShape('rect', { x: '4', y: '4.5', width: '16', height: '6', rx: '1.5' });
            addShape('rect', { x: '4', y: '13.5', width: '16', height: '6', rx: '1.5' });
        }
        button.prepend(icon);
    });
};

const applyWorkspaceTableView = (scope = document) => {
    decorateWorkspaceTableViewButtons(scope);
    const roots = [];
    if (scope instanceof Element && scope.matches('[data-workspace-table-view-root]')) roots.push(scope);
    roots.push(...(scope.querySelectorAll?.('[data-workspace-table-view-root]') || []));
    roots.forEach((root) => {
        const container = root.closest('[data-workspace-ajax-table-container]');
        if (!container) return;
        const storageKey = root.dataset.workspaceTableViewStorage;
        let layout = 'table';
        try { layout = window.localStorage.getItem(storageKey) || 'table'; } catch (_) { /* Use the table layout if storage is unavailable. */ }
        container.dataset.approvalsLayout = layout === 'card' ? 'card' : 'table';
        root.querySelectorAll('[data-workspace-table-view]').forEach((button) => {
            const selected = button.dataset.workspaceTableView === container.dataset.approvalsLayout;
            button.setAttribute('aria-pressed', String(selected));
            button.classList.toggle('active', selected);
        });
    });
};

const initializeWorkspaceTableView = () => applyWorkspaceTableView();
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeWorkspaceTableView, { once: true });
else initializeWorkspaceTableView();

const closeWorkspaceColorPickers = (keepOpen = null) => {
    document.querySelectorAll('[data-workspace-color-picker]').forEach((picker) => {
        if (picker === keepOpen) return;
        picker.querySelector('[data-workspace-color-popover]')?.setAttribute('hidden', '');
        picker.querySelector('[data-workspace-color-toggle]')?.setAttribute('aria-expanded', 'false');
    });
};

document.addEventListener('click', (event) => {
    const toggle = event.target.closest?.('[data-workspace-color-toggle]');
    if (toggle) {
        const picker = toggle.closest('[data-workspace-color-picker]');
        const popover = picker?.querySelector('[data-workspace-color-popover]');
        const shouldOpen = popover?.hasAttribute('hidden');
        closeWorkspaceColorPickers(shouldOpen ? picker : null);
        if (popover) {
            popover.toggleAttribute('hidden', !shouldOpen);
            toggle.setAttribute('aria-expanded', String(shouldOpen));
            const mobileDialog = shouldOpen && window.matchMedia('(max-width: 768px)').matches;
            popover.setAttribute('aria-modal', String(mobileDialog));
            if (mobileDialog) window.requestAnimationFrame(() => popover.querySelector('[data-workspace-color-option]')?.focus());
        }
        return;
    }

    const option = event.target.closest?.('[data-workspace-color-option]');
    if (option) {
        const picker = option.closest('[data-workspace-color-picker]');
        const input = picker?.querySelector('[data-workspace-color-value]');
        const swatch = picker?.querySelector('[data-workspace-color-swatch]');
        const color = option.dataset.workspaceColorOption;
        if (input && /^#[0-9a-fA-F]{6}$/.test(color || '')) {
            input.value = color;
            if (swatch) swatch.style.backgroundColor = color;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        closeWorkspaceColorPickers();
        picker?.querySelector('[data-workspace-color-toggle]')?.focus();
        return;
    }

    if (!event.target.closest?.('[data-workspace-color-picker]')) closeWorkspaceColorPickers();
});

document.addEventListener('input', (event) => {
    const input = event.target.closest?.('[data-workspace-color-value]');
    if (!input) return;
    if (/^#[0-9a-fA-F]{6}$/.test(input.value)) {
        input.closest('[data-workspace-color-picker]')?.querySelector('[data-workspace-color-swatch]')?.style.setProperty('background-color', input.value);
    }
});

document.addEventListener('keydown', (event) => {
    const openPopover = document.querySelector('[data-workspace-color-popover]:not([hidden])');
    if (!openPopover) return;
    const openPicker = document.querySelector('[data-workspace-color-picker]:has([data-workspace-color-popover]:not([hidden]))');
    if (event.key === 'Escape') {
        closeWorkspaceColorPickers();
        openPicker?.querySelector('[data-workspace-color-toggle]')?.focus();
        return;
    }
    if (event.key !== 'Tab' || openPopover.getAttribute('aria-modal') !== 'true') return;
    const focusable = [...openPopover.querySelectorAll('button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])')];
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (!first || !last) return;
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-workspace-table-view]');
    const root = button?.closest('[data-workspace-table-view-root]');
    const container = root?.closest('[data-workspace-ajax-table-container]');
    if (!button || !root || !container || !['table', 'card'].includes(button.dataset.workspaceTableView)) return;
    const layout = button.dataset.workspaceTableView;
    container.dataset.approvalsLayout = layout;
    try { window.localStorage.setItem(root.dataset.workspaceTableViewStorage, layout); } catch (_) { /* The view remains selectable for this page. */ }
    root.querySelectorAll('[data-workspace-table-view]').forEach((item) => {
        const selected = item.dataset.workspaceTableView === layout;
        item.setAttribute('aria-pressed', String(selected));
        item.classList.toggle('active', selected);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    initializeWorkspaceDateInputs();
    decorateMobilePagination();
    document.querySelectorAll('[data-workspace-system-health-ajax]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const page = form.closest('.workspace-system-health-page');
            const kind = form.dataset.workspaceSystemHealthAjax;
            const target = page?.querySelector(kind === 'push' ? '[data-system-health-push-result]' : '[data-system-health-report]');
            const feedback = page?.querySelector('[data-system-health-feedback]');
            const button = form.querySelector('button[type="submit"]');
            if (!target || !button || button.disabled) return;

            const originalButtonHtml = button.innerHTML;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Memproses...</span>';
            form.setAttribute('aria-busy', 'true');
            feedback?.replaceChildren();

            try {
                const response = await fetch(new URL(form.action, window.location.href), {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(response.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.' : 'Pengujian gagal diproses. Periksa koneksi lalu coba lagi.');
                if (typeof payload.html !== 'string') throw new Error('Respons server tidak lengkap. Coba lagi.');
                target.innerHTML = payload.html;
                target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } catch (error) {
                if (feedback) {
                    const alert = document.createElement('div');
                    alert.className = 'alert alert-danger workspace-system-health-result';
                    alert.setAttribute('role', 'alert');
                    alert.textContent = error.message || 'Pengujian gagal diproses. Periksa koneksi lalu coba lagi.';
                    feedback.replaceChildren(alert);
                }
            } finally {
                button.innerHTML = originalButtonHtml;
                button.disabled = false;
                button.removeAttribute('aria-busy');
                form.removeAttribute('aria-busy');
            }
        });
    });
    const workspacePaginationObserver = new MutationObserver((records) => {
        records.forEach(({ addedNodes }) => addedNodes.forEach((node) => {
            if (node instanceof Element) {
                decorateMobilePagination(node);
                initializeWorkspaceDateInputs(node);
            }
        }));
    });
    workspacePaginationObserver.observe(document.body, { childList: true, subtree: true });

    const mobileSidebar = document.querySelector('#workspaceSidebar');
    const mobileSidebarClose = mobileSidebar?.querySelector('[data-workspace-sidebar-close]');
    mobileSidebarClose?.addEventListener('click', (event) => {
        event.preventDefault();
        bootstrap.Offcanvas.getOrCreateInstance(mobileSidebar).hide();
    });

    const installButtons = [...document.querySelectorAll('[data-pwa-install]')];
    const installHelp = document.querySelector('#workspacePwaInstallHelp');
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (isStandalone) installButtons.forEach((button) => { button.hidden = true; });

    const showInstallHelp = () => {
        if (!installHelp) {
            window.alert('Untuk memasang Basilindo Workspace, gunakan Chrome pada Android atau Safari pada iPhone/iPad. Perangkat Android harus membuka aplikasi melalui HTTPS.');
            return;
        }

        const secureWarning = installHelp.querySelector('[data-pwa-secure-warning]');
        const intro = installHelp.querySelector('[data-pwa-install-intro]');
        if (secureWarning) secureWarning.hidden = window.isSecureContext;
        if (intro) intro.hidden = !window.isSecureContext;
        if (typeof installHelp.showModal === 'function') {
            if (!installHelp.open) installHelp.showModal();
        } else {
            window.alert(window.isSecureContext
                ? 'Di Chrome Android, buka menu ⋮ lalu pilih Install app atau Add to Home screen.'
                : 'Pemasangan di Android memerlukan HTTPS. Alamat HTTP melalui IP komputer tidak dapat dipasang sebagai PWA.');
        }
    };

    installButtons.forEach((installButton) => {
        installButton.addEventListener('click', async () => {
            if (!deferredInstallPrompt) {
                showInstallHelp();
                return;
            }

            try {
                const installPrompt = deferredInstallPrompt;
                deferredInstallPrompt = null;
                await installPrompt.prompt();
                const choice = await installPrompt.userChoice;
                if (choice.outcome === 'accepted') installButtons.forEach((button) => { button.hidden = true; });
            } catch (_) {
                showInstallHelp();
            }
        });
    });

    document.querySelectorAll('[data-pwa-help-open]').forEach((button) => {
        button.addEventListener('click', showInstallHelp);
    });

    installHelp?.querySelectorAll('[data-pwa-help-close]').forEach((button) => button.addEventListener('click', () => installHelp.close()));
    installHelp?.addEventListener('click', (event) => {
        if (event.target === installHelp) installHelp.close();
    });

    if (installButtons.length && 'serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    }

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        bootstrap.Tooltip.getOrCreateInstance(element);
    });
    document.addEventListener('shown.bs.modal', (event) => {
        event.target.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
            bootstrap.Tooltip.getInstance(element)?.dispose();
            bootstrap.Tooltip.getOrCreateInstance(element, { container: 'body' });
        });
    });

    const pushToggles = [...document.querySelectorAll('[data-web-push-toggle]')];
    const pushStatuses = [...document.querySelectorAll('[data-web-push-status]')];
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const unreadBadge = document.querySelector('[data-workspace-unread-badge]');
    const unreadLabel = document.querySelector('[data-workspace-unread-label]');
    const updateUnreadState = async () => {
        if (!unreadBadge) return;
        try {
            const response = await fetch('/workspace/notifications/unread-state', { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) return;
            const { unread_count: count } = await response.json();
            unreadBadge.textContent = count > 99 ? '99+' : String(count);
            unreadBadge.hidden = count < 1;
            if (unreadLabel) unreadLabel.textContent = `${count} belum dibaca`;
            if (count > 0 && typeof navigator.setAppBadge === 'function') await navigator.setAppBadge(count);
            else if (count === 0 && typeof navigator.clearAppBadge === 'function') await navigator.clearAppBadge();
        } catch (_) {}
    };
    updateUnreadState();
    window.setInterval(() => {
        if (document.visibilityState === 'visible') updateUnreadState();
    }, 20000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') updateUnreadState();
    });

    const notificationFeed = document.querySelector('[data-notification-feed]');
    if (notificationFeed) {
        const notificationItems = notificationFeed.querySelector('[data-notification-items]');
        const loadMorePanel = notificationFeed.querySelector('[data-notification-load-more]');
        const loadMoreButton = notificationFeed.querySelector('[data-notification-load-button]');
        const loadStatus = notificationFeed.querySelector('[data-notification-load-status]');
        let loadingMore = false;
        let loadCheckScheduled = false;
        const isNearViewport = () => {
            if (!loadMorePanel || loadMorePanel.hidden) return false;
            const panelRect = loadMorePanel.getBoundingClientRect();
            const margin = 320;
            if (panelRect.top <= window.innerHeight + margin && panelRect.bottom >= -margin) return true;

            // Some mobile layouts scroll an inner workspace container instead of the document.
            let parent = loadMorePanel.parentElement;
            while (parent && parent !== document.body) {
                const overflowY = window.getComputedStyle(parent).overflowY;
                if (/(auto|scroll|overlay)/.test(overflowY) && parent.scrollHeight > parent.clientHeight) {
                    const rootRect = parent.getBoundingClientRect();
                    return panelRect.top <= rootRect.bottom + margin && panelRect.bottom >= rootRect.top - margin;
                }
                parent = parent.parentElement;
            }
            return false;
        };
        const checkForMoreNotifications = () => {
            if (loadCheckScheduled) return;
            loadCheckScheduled = true;
            window.requestAnimationFrame(() => {
                loadCheckScheduled = false;
                if (notificationFeed.dataset.hasMore === '1' && isNearViewport()) loadMoreNotifications();
            });
        };
        const loadMoreNotifications = async () => {
            const nextUrl = notificationFeed.dataset.nextUrl;
            if (loadingMore || notificationFeed.dataset.hasMore !== '1' || !nextUrl) return;
            loadingMore = true;
            notificationFeed.setAttribute('aria-busy', 'true');
            loadMoreButton.disabled = true;
            loadMoreButton.textContent = 'Memuat...';
            loadStatus.textContent = 'Memuat notifikasi...';
            try {
                const url = new URL(nextUrl, window.location.href);
                url.searchParams.set('partial', '1');
                const response = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(payload.message || 'Notifikasi berikutnya gagal dimuat.');
                const template = document.createElement('template');
                template.innerHTML = payload.html || '';
                notificationItems.append(template.content);
                notificationFeed.dataset.nextUrl = payload.next_url || '';
                notificationFeed.dataset.hasMore = payload.has_more ? '1' : '0';
                if (payload.has_more) {
                    loadStatus.textContent = 'Gulir ke bawah atau tekan tombol untuk memuat notifikasi berikutnya.';
                    loadMoreButton.textContent = 'Muat notifikasi lainnya';
                } else {
                    loadStatus.textContent = 'Semua notifikasi sudah ditampilkan.';
                    loadMoreButton.hidden = true;
                }
                if (observer && payload.has_more) observer.unobserve(loadMorePanel);
                if (payload.has_more) window.setTimeout(checkForMoreNotifications, 80);
            } catch (error) {
                loadStatus.textContent = error.message || 'Notifikasi gagal dimuat. Coba lagi.';
                loadMoreButton.textContent = 'Coba lagi';
            } finally {
                loadingMore = false;
                notificationFeed.removeAttribute('aria-busy');
                if (!loadMoreButton.hidden) loadMoreButton.disabled = false;
            }
        };
        const observer = 'IntersectionObserver' in window
            ? new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) loadMoreNotifications();
            }, { rootMargin: '240px 0px' })
            : null;
        loadMoreButton?.addEventListener('click', loadMoreNotifications);
        if (loadMorePanel && notificationFeed.dataset.hasMore === '1') {
            if (observer) observer.observe(loadMorePanel);
            // Keep a scroll-based fallback even when IntersectionObserver exists: mobile browsers
            // and nested app scrollers can fail to notify the observer consistently.
            let scrollParent = loadMorePanel.parentElement;
            while (scrollParent && scrollParent !== document.body) {
                const overflowY = window.getComputedStyle(scrollParent).overflowY;
                if (/(auto|scroll|overlay)/.test(overflowY) && scrollParent.scrollHeight > scrollParent.clientHeight) {
                    scrollParent.addEventListener('scroll', checkForMoreNotifications, { passive: true });
                }
                scrollParent = scrollParent.parentElement;
            }
            window.addEventListener('scroll', checkForMoreNotifications, { passive: true });
            window.addEventListener('resize', checkForMoreNotifications, { passive: true });
            window.visualViewport?.addEventListener('scroll', checkForMoreNotifications, { passive: true });
            checkForMoreNotifications();
        }
    }

    const showWebPushToast = (payload) => {
        if (document.visibilityState !== 'visible' || !document.hasFocus()) return;

        let container = document.querySelector('[data-workspace-push-toast-container]');
        if (!container) {
            container = document.createElement('div');
            container.className = 'workspace-push-toast-container';
            container.dataset.workspacePushToastContainer = '';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-relevant', 'additions');
            document.body.append(container);
        }

        const toast = document.createElement('section');
        toast.className = 'workspace-push-toast';
        toast.setAttribute('role', 'status');

        const content = document.createElement('div');
        content.className = 'workspace-push-toast-content';
        const title = document.createElement('strong');
        title.className = 'workspace-push-toast-title';
        title.textContent = payload.title || 'Basilindo Workspace';
        const message = document.createElement('p');
        message.className = 'workspace-push-toast-message';
        message.textContent = payload.body || 'Anda memiliki notifikasi baru.';
        content.append(title, message);

        let targetUrl = null;
        try {
            const candidate = new URL(payload.url || '/workspace/notifications', window.location.origin);
            if (candidate.origin === window.location.origin) targetUrl = candidate.href;
        } catch (_) {}
        if (targetUrl) {
            const link = document.createElement('a');
            link.className = 'workspace-push-toast-link';
            link.href = targetUrl;
            link.textContent = 'Buka notifikasi';
            content.append(link);
        }

        const close = document.createElement('button');
        close.className = 'workspace-push-toast-close';
        close.type = 'button';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.textContent = '×';
        close.addEventListener('click', () => toast.remove(), { once: true });
        toast.append(content, close);
        container.append(toast);
        window.setTimeout(() => toast.remove(), 7000);
    };
    navigator.serviceWorker?.addEventListener('message', (event) => {
        if (event.data?.type !== 'workspace-web-push') return;
        showWebPushToast(event.data);
        updateUnreadState();
    });
    const decodeVapidKey = (value) => Uint8Array.from(atob(`${value.replace(/-/g, '+').replace(/_/g, '/')}${'='.repeat((4 - value.length % 4) % 4)}`), (character) => character.charCodeAt(0));
    const setPushStatus = (message, isError = false) => {
        pushStatuses.forEach((status) => {
            status.textContent = message;
            status.classList.toggle('is-error', isError);
            status.hidden = !message;
        });
    };
    const setPushToggles = (checked, disabled = false) => pushToggles.forEach((toggle) => {
        toggle.checked = checked;
        toggle.disabled = disabled;
    });
    let syncingPushDevices = false;
    const refreshPushDevices = async () => {
        if (syncingPushDevices) return;
        syncingPushDevices = true;
        const list = document.querySelector('[data-push-devices-list]');
        if (!list) { syncingPushDevices = false; return; }
        try {
            const currentSubscription = await navigator.serviceWorker?.ready.then((registration) => registration.pushManager.getSubscription()).catch(() => null);
            const devicesUrl = new URL(list.dataset.devicesUrl, window.location.origin);
            if (currentSubscription) devicesUrl.searchParams.set('endpoint', currentSubscription.endpoint);
            const response = await fetch(devicesUrl, { headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin' });
            if (!response.ok) return;
            const payload = await response.json();
            const devices = payload.devices || [];
            const currentDeviceActive = devices.some((device) => device.is_current);
            const localSubscription = await navigator.serviceWorker?.ready.then((registration) => registration.pushManager.getSubscription()).catch(() => null);
            if (localSubscription && !currentDeviceActive) {
                await localSubscription.unsubscribe().catch(() => false);
            }
            if (pushToggles.length && pushToggles.some((toggle) => toggle.checked !== currentDeviceActive)) {
                setPushToggles(currentDeviceActive);
                setPushStatus(currentDeviceActive ? 'Aktif pada perangkat ini.' : 'Nonaktif pada perangkat ini.');
            }
            list.replaceChildren();
            if (!devices.length) {
                const empty = document.createElement('div');
                empty.className = 'account-active-sessions-empty';
                empty.textContent = 'Belum ada perangkat notifikasi push aktif.';
                list.append(empty);
                return;
            }
            devices.forEach((device) => {
                const ua = device.user_agent || '';
                const browser = /Edg\//.test(ua) ? 'Microsoft Edge' : /Firefox\//.test(ua) ? 'Mozilla Firefox' : /Chrome\//.test(ua) ? 'Google Chrome' : /Safari\//.test(ua) ? 'Safari' : 'Browser tidak diketahui';
                const platform = /iPhone|iPad/.test(ua) ? 'iOS' : /Android/.test(ua) ? 'Android' : /Windows/.test(ua) ? 'Windows' : /Mac OS/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : 'Perangkat tidak diketahui';
                const row = document.createElement('article'); row.className = 'account-active-session-row';
                const icon = document.createElement('span'); icon.className = 'account-active-session-icon'; icon.setAttribute('aria-hidden', 'true'); icon.textContent = '▣';
                const details = document.createElement('div'); details.className = 'account-active-session-details';
                const name = document.createElement('strong'); name.textContent = `${browser} · ${platform}`;
                if (device.is_current) { const badge = document.createElement('span'); badge.className = 'account-current-session-badge'; badge.textContent = 'Perangkat ini'; badge.style.marginLeft = '8px'; name.append(badge); }
                const time = document.createElement('small'); time.textContent = `Terakhir digunakan ${device.last_used_at ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(device.last_used_at)) : 'belum tercatat'}`;
                details.append(name, time);
                const form = document.createElement('form'); form.method = 'POST'; form.action = list.dataset.revokeUrl;
                const token = document.createElement('input'); token.type = 'hidden'; token.name = '_token'; token.value = list.dataset.csrf;
                const id = document.createElement('input'); id.type = 'hidden'; id.name = 'subscription_id'; id.value = device.id;
                const button = document.createElement('button'); button.type = 'submit'; button.className = 'btn btn-sm btn-outline-danger'; button.textContent = 'Cabut';
                form.dataset.confirm = 'Cabut notifikasi push pada perangkat ini?'; form.dataset.confirmAction = 'Cabut perangkat';
                form.append(token, id, button);
                form.addEventListener('workspace:before-confirmed-submit', async (event) => {
                    event.preventDefault();
                    const body = new URLSearchParams(new FormData(form));
                    const result = await fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json', 'X-CSRF-TOKEN': list.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body });
                    if (result.ok) { await refreshPushDevices(); window.dispatchEvent(new Event('workspace-push-subscriptions-changed')); }
                });
                row.append(icon, details, form); list.append(row);
            });
        } catch (_) {} finally { syncingPushDevices = false; }
    };
    window.addEventListener('workspace-push-subscriptions-changed', refreshPushDevices);
    window.addEventListener('storage', (event) => { if (event.key === 'workspace-push-subscriptions-changed') refreshPushDevices(); });
    refreshPushDevices();
    window.setInterval(() => { if (document.visibilityState === 'visible') refreshPushDevices(); }, 10000);
    const sendSubscription = async (method, subscription) => {
        const response = await fetch('/workspace/notifications/push/subscriptions', {
            method,
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ endpoint: subscription.endpoint, ...(method === 'POST' ? subscription.toJSON() : {}) }),
        });
        if (!response.ok) throw new Error('Pengaturan notifikasi perangkat gagal disimpan.');
    };
    const setupWebPush = async () => {
        if (!pushToggles.length) return;
        if (!window.isSecureContext) {
            setPushStatus('Notifikasi perangkat memerlukan HTTPS atau localhost.');
            return;
        }
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            setPushStatus('Browser ini belum mendukung notifikasi perangkat.');
            return;
        }
        try {
            const response = await fetch('/workspace/notifications/push/config', { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error('Status konfigurasi notifikasi tidak dapat dimuat.');
            const config = await response.json();
            if (!config.enabled) {
                setPushStatus('Notifikasi perangkat belum dikonfigurasi di server.');
                return;
            }

            const registration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
            const getSubscription = () => registration.pushManager.getSubscription();
            let subscription = await getSubscription();
            const serverUrl = new URL('/workspace/notifications/push/devices', window.location.origin);
            if (subscription) serverUrl.searchParams.set('endpoint', subscription.endpoint);
            const serverResponse = await fetch(serverUrl, { headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin' });
            const serverPayload = serverResponse.ok ? await serverResponse.json() : { devices: [] };
            let pushActive = Boolean(subscription && serverPayload.devices?.some((device) => device.is_current));
            if (subscription && pushActive) {
                setPushToggles(true);
                setPushStatus('Aktif pada perangkat ini.');
            } else if (subscription) {
                await subscription.unsubscribe().catch(() => false);
                subscription = null;
                setPushToggles(false);
                setPushStatus('Nonaktif pada perangkat ini.');
            } else if (Notification.permission === 'denied') {
                setPushStatus('Izin diblokir browser. Ubah izin notifikasi pada pengaturan situs.');
            } else {
                setPushStatus('Nonaktif pada perangkat ini.');
            }

            setPushToggles(pushActive);
            pushToggles.forEach((pushToggle) => pushToggle.addEventListener('change', async () => {
                const enable = pushToggle.checked;
                setPushToggles(enable, true);
                try {
                    if (enable) {
                        const permission = Notification.permission === 'granted'
                            ? 'granted'
                            : await Notification.requestPermission();
                        if (permission !== 'granted') {
                            setPushToggles(false);
                            setPushStatus(permission === 'denied'
                                ? 'Izin diblokir browser. Ubah izin notifikasi pada pengaturan situs.'
                                : 'Izin notifikasi belum diberikan.');
                            return;
                        }
                        subscription = await getSubscription();
                        if (!subscription) subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: decodeVapidKey(config.publicKey) });
                        await sendSubscription('POST', subscription);
                        pushActive = true;
                        setPushStatus('Aktif pada perangkat ini.');
                        refreshPushDevices();
                        localStorage.setItem('workspace-push-subscriptions-changed', String(Date.now()));
                    } else {
                        subscription = await getSubscription();
                        if (subscription) {
                            await sendSubscription('DELETE', subscription);
                            await subscription.unsubscribe();
                        }
                        pushActive = false;
                        setPushStatus('Nonaktif pada perangkat ini. Izin browser tetap dikelola di pengaturan Android.');
                        refreshPushDevices();
                        localStorage.setItem('workspace-push-subscriptions-changed', String(Date.now()));
                    }
                } catch (_) {
                    setPushToggles(!enable);
                    setPushStatus(enable
                        ? 'Tidak dapat mengaktifkan notifikasi. Periksa koneksi dan izin browser.'
                        : 'Tidak dapat menonaktifkan notifikasi. Coba lagi.', true);
                } finally {
                    setPushToggles(pushActive);
                }
            }));
        } catch (_) {
            setPushStatus('Status notifikasi perangkat tidak dapat dimuat. Coba buka kembali menu ini.', true);
        }
    };
    setupWebPush();

    const enhanceFloatingFields = () => {
        document.querySelectorAll('label.form-label').forEach((label) => {
            const field = label.nextElementSibling;
            if (!field || !field.matches('input:not([type="file"]).form-control, select.form-select, textarea.form-control, .workspace-dropdown-multiselect')) return;
            if (label.parentElement?.classList.contains('workspace-floating-field')) return;

            const wrapper = document.createElement('div');
            wrapper.className = 'workspace-floating-field workspace-floating-field--auto';
            label.parentNode.insertBefore(wrapper, label);
            wrapper.append(field, label);

            if (field.matches('.workspace-dropdown-multiselect')) return;

            if (!field.id) {
                const fieldName = field.name || 'field';
                field.id = `workspace-${fieldName.replace(/[^a-zA-Z0-9_-]/g, '-')}-${Math.random().toString(36).slice(2, 7)}`;
            }
            label.htmlFor = field.id;
            if (!field.getAttribute('placeholder')) field.setAttribute('placeholder', ' ');
            field.addEventListener('input', () => wrapper.classList.toggle('has-value', field.value !== ''));
            field.addEventListener('change', () => wrapper.classList.toggle('has-value', field.value !== ''));
            wrapper.classList.toggle('has-value', field.value !== '');
        });
    };

    const formatWorkspaceDate = (value) => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        return match ? `${match[3]}/${match[2]}/${match[1]}` : '';
    };
    const parseWorkspaceDate = (value) => {
        const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value || '');
        if (!match) return '';
        const day = Number(match[1]);
        const month = Number(match[2]);
        const year = Number(match[3]);
        const date = new Date(Date.UTC(year, month - 1, day));
        return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day
            ? `${year.toString().padStart(4, '0')}-${month.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}`
            : '';
    };
    const enhanceDateInputs = () => {
        document.querySelectorAll('input[type="date"]:not([data-workspace-date-enhanced]):not([data-workspace-date-value])').forEach((input) => {
            const fieldName = input.name;
            const hidden = document.createElement('input');
            hidden.type = 'date';
            hidden.className = 'workspace-date-picker-source';
            hidden.name = fieldName;
            hidden.value = input.value || '';
            hidden.dataset.workspaceDateValue = 'true';
            hidden.tabIndex = -1;
            hidden.setAttribute('aria-hidden', 'true');

            const dateRow = input.closest('[data-date-row]');
            const dateControl = dateRow ? document.createElement('div') : input.parentElement;
            if (dateRow) {
                dateControl.className = 'workspace-date-control';
                input.parentElement.insertBefore(dateControl, input);
                dateControl.append(input);
            }

            input.dataset.workspaceDateEnhanced = 'true';
            input.dataset.workspaceDateName = fieldName || '';
            input.type = 'text';
            input.name = '';
            input.inputMode = 'numeric';
            input.autocomplete = 'off';
            input.placeholder = 'dd/mm/yyyy';
            const mobileDateQuery = window.matchMedia('(max-width: 768px)');
            const syncMobileDateInputMode = () => {
                input.readOnly = mobileDateQuery.matches;
                input.inputMode = mobileDateQuery.matches ? 'none' : 'numeric';
            };
            syncMobileDateInputMode();
            mobileDateQuery.addEventListener('change', syncMobileDateInputMode);
            input.value = formatWorkspaceDate(hidden.value);
            input.setAttribute('aria-label', input.getAttribute('aria-label') || 'Tanggal (dd/mm/yyyy)');
            dateControl?.classList.add('workspace-date-control');
            input.insertAdjacentElement('afterend', hidden);
            const pickerButton = document.createElement('button');
            pickerButton.type = 'button';
            pickerButton.className = 'workspace-date-picker-button';
            pickerButton.dataset.workspaceDatePicker = 'true';
            pickerButton.setAttribute('aria-label', 'Buka kalender');
            pickerButton.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"></rect><path d="M8 3v4M16 3v4M4 10h16"></path></svg>';
            input.insertAdjacentElement('afterend', pickerButton);

            const sync = () => {
                const digits = input.value.replace(/\D/g, '').slice(0, 8);
                const formatted = digits.length > 4
                    ? `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`
                    : (digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2)}` : digits);
                if (input.value !== formatted) input.value = formatted;
                hidden.value = parseWorkspaceDate(formatted);
            };
            input.addEventListener('input', sync);
            input.addEventListener('blur', sync);
            input.addEventListener('click', () => {
                if (!mobileDateQuery.matches) return;
                try {
                    if (typeof hidden.showPicker === 'function') hidden.showPicker();
                    else hidden.click();
                } catch (error) {
                    hidden.click();
                }
            });
        });
    };

    document.addEventListener('change', (event) => {
        const source = event.target.closest?.('[data-workspace-date-value]');
        if (!source) return;
        const display = source.parentElement?.querySelector('[data-workspace-date-enhanced]');
        if (display) display.value = formatWorkspaceDate(source.value);
    });
    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-workspace-date-picker]');
        if (!button) return;
        event.preventDefault();
        const source = button.parentElement?.querySelector('[data-workspace-date-value]');
        if (!source) return;
        try {
            if (typeof source.showPicker === 'function') source.showPicker();
            else source.click();
        } catch (error) {
            source.click();
        }
    });

    enhanceFloatingFields();
    enhanceDateInputs();

    const bindMobilePanelToggle = (toggle) => {
        if (toggle.dataset.mobileToggleBound === 'true') return;
        toggle.dataset.mobileToggleBound = 'true';
        toggle.addEventListener('click', () => {
            const panel = toggle.closest('[data-mobile-panel]');
            if (!panel) return;
            const expanded = panel.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            const icon = toggle.querySelector('[data-mobile-toggle-icon]');
            if (icon) icon.textContent = expanded ? '−' : '+';
        });
    };

    const enhanceMobileFilterPanels = () => {
        if (!window.matchMedia('(max-width: 768px)').matches) return;

        document.querySelectorAll('.workspace-content form[method="GET"], .workspace-content form.workspace-search-form:not([method])').forEach((form) => {
            if (form.matches('[data-no-mobile-collapse]')) return;

            let panel = form.closest('[data-mobile-panel]');
            if (!panel) {
                panel = document.createElement('section');
                panel.className = 'workspace-mobile-panel workspace-auto-filter-panel';
                panel.dataset.mobilePanel = '';

                const toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'workspace-mobile-panel-toggle';
                toggle.dataset.mobileToggle = '';
                const openOnMobile = form.hasAttribute('data-mobile-open');
                toggle.setAttribute('aria-expanded', openOnMobile ? 'true' : 'false');
                const filterTitle = form.dataset.filterTitle
                    || (window.location.pathname === '/workspace/hris/approvals' ? 'Filter pengajuan' : 'Filter data');
                toggle.innerHTML = `${filterTitle}<span data-mobile-toggle-icon>${openOnMobile ? '−' : '+'}</span>`;

                form.parentNode.insertBefore(panel, form);
                form.classList.remove('mb-3', 'mt-3');
                form.classList.add('workspace-mobile-panel-content');
                if (openOnMobile) panel.classList.add('is-open');
                panel.append(toggle, form);
            }

            if (form.hasAttribute('data-mobile-open')) {
                panel.classList.add('is-open');
                const toggle = panel.querySelector('[data-mobile-toggle]');
                toggle?.setAttribute('aria-expanded', 'true');
                const icon = toggle?.querySelector('[data-mobile-toggle-icon]');
                if (icon) icon.textContent = '−';
            }

            panel.querySelectorAll('[data-mobile-toggle]').forEach(bindMobilePanelToggle);
        });

        document.querySelectorAll('[data-mobile-toggle]').forEach(bindMobilePanelToggle);
    };

    enhanceMobileFilterPanels();
    window.matchMedia('(max-width: 768px)').addEventListener('change', (event) => {
        if (event.matches) enhanceMobileFilterPanels();
    });

    if (window.location.pathname === '/workspace/hris/leave-requests') {
        document.querySelectorAll('table tbody tr').forEach((row) => {
            const cell = row.children[2];
            if (!cell || !cell.textContent.includes('/')) return;
            const dates = cell.textContent.split(',').map((date) => date.trim()).filter(Boolean);
            if (!dates.length) return;
            const badges = document.createElement('div');
            badges.className = 'workspace-leave-date-badges';
            dates.forEach((date) => {
                const badge = document.createElement('span');
                badge.className = 'badge rounded-pill text-bg-light';
                badge.textContent = date;
                badges.append(badge);
            });
            cell.replaceChildren(badges);
        });
    }

    if (window.location.pathname === '/workspace/settings/hris/workflow') {
        const workflowTable = document.querySelector('.workspace-list-pagination')?.closest('.card')?.querySelector('table');
        const sortableColumns = { Perusahaan: 'company_id', Workflow: 'workflow_key', Approver: 'user_id' };
        workflowTable?.querySelectorAll('thead th').forEach((header) => {
            const label = header.textContent.trim();
            const column = sortableColumns[label];
            if (!column) return;
            const params = new URLSearchParams(window.location.search);
            const active = params.get('sort') === column;
            const currentDirection = params.get('direction') === 'desc' ? 'desc' : 'asc';
            const direction = active && currentDirection === 'asc' ? 'desc' : 'asc';
            params.set('sort', column);
            params.set('direction', direction);
            params.delete('page');
            const link = document.createElement('a');
            link.className = `workspace-sort-link${active ? ' active' : ''}`;
            link.href = `${window.location.pathname}?${params.toString()}`;
            link.textContent = label;
            const indicator = document.createElement('span');
            indicator.setAttribute('aria-hidden', 'true');
            indicator.textContent = active ? (currentDirection === 'desc' ? ' ↓' : ' ↑') : ' ↕';
            link.append(indicator);
            header.replaceChildren(link);
        });
    }

    document.querySelectorAll('[data-subject-audit-toggle]').forEach((toggle) => {
        const panel = toggle.closest('[data-subject-audit-panel]');
        if (!panel) return;

        toggle.addEventListener('click', () => {
            const collapsed = panel.classList.toggle('is-collapsed');
            toggle.setAttribute('aria-expanded', String(!collapsed));
            toggle.setAttribute('title', collapsed ? 'Buka audit trail' : 'Tutup audit trail');
        });
    });

    document.querySelectorAll('[data-document-upload]').forEach((upload) => {
        const input = upload.querySelector('[data-document-upload-input]');
        const preview = upload.querySelector('[data-document-upload-preview]');
        if (!input || !preview) return;

        let previewUrl = null;
        const formatBytes = (bytes) => {
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
            return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        };
        const fileIcon = (file) => {
            const icon = document.createElement('span');
            icon.className = 'workspace-document-file-icon';
            icon.textContent = file.type === 'application/pdf'
                ? 'PDF'
                : (file.name.split('.').pop()?.slice(0, 4).toUpperCase() || 'FILE');
            return icon;
        };
        const renderFile = () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            preview.replaceChildren();
            const file = input.files?.[0];
            if (!file) {
                preview.innerHTML = '<div class="workspace-document-preview-empty"><span class="workspace-document-preview-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v5h5M9 13h6M9 17h4"/></svg></span><span>Pilih file untuk melihat preview</span></div>';
                return;
            }

            const body = document.createElement('div');
            body.className = 'workspace-document-preview-body';
            if (file.type.startsWith('image/')) {
                previewUrl = URL.createObjectURL(file);
                const image = document.createElement('img');
                image.src = previewUrl;
                image.alt = `Preview ${file.name}`;
                image.className = 'workspace-document-image-preview';
                body.append(image);
            } else {
                body.append(fileIcon(file));
            }

            const meta = document.createElement('div');
            meta.className = 'workspace-document-preview-meta';
            const name = document.createElement('strong');
            name.textContent = file.name;
            const details = document.createElement('span');
            details.textContent = `${file.type || 'Format file'} · ${formatBytes(file.size)}`;
            meta.append(name, details);
            preview.append(body, meta);
        };

        input.addEventListener('change', renderFile);
    });

    const richTextEditors = document.querySelectorAll('.workspace-richtext-editor:not(.workspace-announcement-richtext-editor)');
    const announcementEditors = document.querySelectorAll('.workspace-announcement-richtext-editor');
    if (window.jQuery?.fn?.summernote) {
        window.jQuery(richTextEditors).summernote({
            height: 60,
            placeholder: 'Tulis deskripsi dokumen...',
            dialogsInBody: true,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'table']],
                ['view', ['undo', 'redo', 'codeview']],
            ],
        });
        window.jQuery(announcementEditors).summernote({
            height: 130,
            placeholder: 'Tulis isi pengumuman... Gunakan format seperlunya.',
            dialogsInBody: true,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link']],
                ['history', ['undo', 'redo']],
            ],
        });
    }

    const floatingObserver = new MutationObserver(() => {
        enhanceFloatingFields();
        enhanceDateInputs();
    });
    floatingObserver.observe(document.body, { childList: true, subtree: true });

    document.querySelectorAll('[data-company-brand-upload]').forEach((upload) => {
        const input = upload.querySelector('[data-company-brand-input]');
        const preview = upload.querySelector('[data-company-brand-preview]');
        if (!input || !preview) return;

        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file || !file.type.startsWith('image/')) return;

            const url = URL.createObjectURL(file);
            preview.innerHTML = `<img src="${url}" alt="Preview logo perusahaan" data-company-brand-preview-image>`;
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const input = document.querySelector(toggle.dataset.passwordToggle);
        if (!input) return;
        toggle.addEventListener('click', () => {
            input.type = input.type === 'password' ? 'text' : 'password';
            toggle.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        });
    });

    const previewModalElement = document.querySelector('#workspacePreviewModal');
    const previewStage = document.querySelector('[data-workspace-preview-stage]');
    const previewFrame = previewStage?.querySelector('[data-workspace-preview-frame]');
    const previewPdf = previewStage?.querySelector('[data-workspace-preview-pdf]');
    const previewTitle = document.querySelector('#workspacePreviewTitle');
    const previewNumber = previewModalElement?.querySelector('[data-workspace-preview-number]');
    const previewFallback = document.querySelector('[data-workspace-preview-fallback]');
    const previewModal = previewModalElement ? bootstrap.Modal.getOrCreateInstance(previewModalElement) : null;

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-workspace-preview]');
        if (!trigger || !previewModal || !previewStage || !previewFrame || !previewPdf) return;

        event.preventDefault();
        const url = trigger.dataset.previewUrl || trigger.href;
        const mime = (trigger.dataset.previewType || '').split(';', 1)[0].trim().toLowerCase();
        const title = trigger.dataset.previewTitle || 'Dokumen pendukung';
        const leaveRequestMatch = title.match(/^Dokumen pendukung\s+(.+)$/);
        previewTitle.textContent = trigger.dataset.previewHeading || (leaveRequestMatch ? 'Dokumen pendukung' : title);
        if (previewNumber) {
            const requestNumber = trigger.dataset.previewNumber || leaveRequestMatch?.[1] || '';
            previewNumber.textContent = requestNumber;
            previewNumber.hidden = !requestNumber;
        }
        previewFallback.href = trigger.dataset.previewFallbackUrl || url;
        previewFallback.hidden = false;
        previewStage.querySelector('.workspace-preview-unavailable')?.remove();
        previewFrame.hidden = false;
        previewPdf.hidden = true;
        previewFrame.title = `Preview dokumen: ${title}`;
        previewFrame.onload = hideLoading;
        showLoading('Memuat dokumen...');

        if (mime === 'application/pdf' || mime === 'application/x-pdf' || /\.pdf(?:$|[?#])/i.test(url)) {
            previewFallback.hidden = true;
            previewFrame.title = `Preview PDF: ${title}`;
            previewFrame.hidden = true;
            previewPdf.hidden = false;
            const downloadUrl = trigger.dataset.previewFallbackUrl || url;
            const viewer = previewPdf.querySelector('[data-workspace-pdf-viewer]');
            if (viewer) {
                viewer.dataset.pdfUrl = url;
                viewer.dataset.downloadUrl = downloadUrl;
                viewer.querySelector('[data-pdf-download]')?.setAttribute('href', downloadUrl);
                viewer.querySelector('[data-pdf-page-status]')?.replaceChildren('Memuat PDF…');
                viewer.querySelector('[data-pdf-error]')?.setAttribute('hidden', '');
                viewer.addEventListener('workspace:pdf-loaded', hideLoading, { once: true });
            }
        } else if (mime.startsWith('image/')) {
            previewFrame.src = url;
        } else {
            const message = document.createElement('div');
            message.className = 'workspace-preview-loading workspace-preview-unavailable';
            message.textContent = 'Format file ini tidak dapat ditampilkan langsung. Gunakan tombol buka di tab baru.';
            previewStage.append(message);
            previewFrame.hidden = true;
            hideLoading();
        }

        previewModal.show();
    });

    previewModalElement?.addEventListener('hidden.bs.modal', () => {
        if (previewFrame) {
            previewFrame.onload = null;
            previewFrame.src = 'about:blank';
            previewFrame.hidden = false;
        }
        if (previewPdf) {
            window.workspacePdfViewer.destroy(previewPdf.querySelector('[data-workspace-pdf-viewer]'));
            previewPdf.hidden = true;
        }
        previewStage?.querySelector('.workspace-preview-unavailable')?.remove();
        if (previewFallback) previewFallback.removeAttribute('href');
    });

    const confirmModalElement = document.querySelector('#workspaceConfirmModal');
    const confirmMessage = document.querySelector('[data-workspace-confirm-message]');
    const confirmCommentWrap = document.querySelector('[data-workspace-confirm-comment-wrap]');
    const confirmComment = document.querySelector('[data-workspace-confirm-comment]');
    const confirmCancel = document.querySelector('[data-workspace-confirm-cancel]');
    const confirmSubmit = document.querySelector('[data-workspace-confirm-submit]');
    const confirmModal = confirmModalElement ? bootstrap.Modal.getOrCreateInstance(confirmModalElement) : null;
    let pendingConfirmForm = null;
    let pendingConfirmSubmitter = null;
    let pendingConfirmResolve = null;
    const loadingOverlay = document.querySelector('[data-workspace-loading]');
    const loadingMessage = loadingOverlay?.querySelector('[data-workspace-loading-message]');
    const showLoading = (message = 'Memproses...') => {
        if (!loadingOverlay) return;
        if (loadingMessage) loadingMessage.textContent = message;
        loadingOverlay.classList.add('is-visible');
        loadingOverlay.setAttribute('aria-hidden', 'false');
    };
    window.addEventListener('workspace:show-loading', (event) => showLoading(event.detail || 'Memproses...'));
    window.workspaceConfirm = (message, options = {}) => new Promise((resolve) => {
        if (!confirmModal || !confirmMessage || !confirmSubmit) {
            resolve(false);
            return;
        }
        pendingConfirmForm = null;
        pendingConfirmSubmitter = null;
        pendingConfirmResolve = resolve;
        confirmMessage.textContent = message;
        if (confirmCancel) confirmCancel.textContent = options.cancel || 'Batal';
        confirmSubmit.textContent = options.action || 'Lanjutkan';
        confirmCommentWrap?.classList.add('d-none');
        if (confirmComment) confirmComment.value = '';
        confirmModal.show();
    });
    const formLoadingMessage = (form) => {
        const method = (form.querySelector('input[name="_method"]')?.value || form.method || 'GET').toUpperCase();
        const actionText = form.querySelector('button[type="submit"], button')?.textContent?.trim().toLowerCase() || '';
        if (method === 'DELETE') return actionText.includes('arsip') ? 'Mengarsipkan data...' : 'Menghapus data...';
        if (method === 'PUT' || method === 'PATCH') return 'Memperbarui data...';
        if (method === 'POST' && !form.classList.contains('workspace-login-form')) return 'Menambahkan data...';
        return 'Loading...';
    };
    const hideLoading = () => {
        loadingOverlay?.classList.remove('is-visible');
        loadingOverlay?.setAttribute('aria-hidden', 'true');
    };
    window.addEventListener('workspace:hide-loading', hideLoading);
    window.addEventListener('beforeunload', () => showLoading('Memuat halaman...'));
    window.addEventListener('pageshow', hideLoading);

    const validateWorkspaceForm = (form) => {
        const type = form.dataset.clientValidation;
        if (!type) return true;
        const claimErrorPanel = type === 'hris-claim' ? form.querySelector('[data-claim-ajax-errors]') : null;
        claimErrorPanel?.classList.add('d-none');
        claimErrorPanel?.replaceChildren();
        form.querySelectorAll('.client-validation-error').forEach((element) => element.remove());
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        const errors = [];
        const field = (name) => {
            const radio = form.querySelector(`[name="${name}"][type="radio"]`);
            return radio?.closest('[data-workspace-searchable-dialog]')?.querySelector('[data-bs-toggle="dropdown"]')
                || form.querySelector(`[name="${name}"]:checked`)
                || form.querySelector(`[name="${name}"]`);
        };
        const value = (name) => {
            if (form.querySelector(`[name="${name}"][type="radio"]`)) return form.querySelector(`[name="${name}"]:checked`)?.value?.trim() || '';
            return field(name)?.value?.trim() || '';
        };
        const addError = (name, message, target = field(name)) => {
            if (!target) return;
            target.classList.add('is-invalid');
            const container = target.closest('.workspace-floating-field, .workspace-dropdown-multiselect, .company-brand-upload-content') || target.parentElement;
            const error = document.createElement('div');
            error.className = 'invalid-feedback d-block client-validation-error';
            error.textContent = message;
            container?.append(error);
            errors.push({ target, message });
        };

        if (type === 'integration-list') {
            if (value('q').length > 120) addError('q', 'Pencarian maksimal 120 karakter.');
            if (value('sync_type') && !['initial', 'incremental'].includes(value('sync_type'))) addError('sync_type', 'Pilih jenis sinkronisasi yang tersedia.');
            if (value('status') && !['running', 'completed', 'failed'].includes(value('status'))) addError('status', 'Pilih status yang tersedia.');
            if (!['10', '25', '50', '100'].includes(value('per_page'))) addError('per_page', 'Pilih jumlah baris yang tersedia.');
        }

        if (type === 'project-management') {
            const resource = form.dataset.pmResource || '';
            const required = (name, message, max = null) => {
                if (!value(name)) addError(name, message);
                else if (max && value(name).length > max) addError(name, `Maksimal ${max} karakter.`);
            };
            if (resource === 'projects') {
                const linkMode = form.querySelector('[name="project_link_mode"]:checked')?.value || '';
                if (!['manual', 'opportunity'].includes(linkMode)) addError('project_link_mode', 'Pilih cara menghubungkan client project.', form.querySelector('[data-project-link-switch]'));
                if (linkMode !== 'opportunity') required('company_id', 'Perusahaan wajib dipilih.');
                required('name', 'Nama project wajib diisi.', 255);
                if (linkMode === 'opportunity' && !value('crm_opportunity_id')) addError('crm_opportunity_id', 'Pilih Opportunity Won yang akan dihubungkan.');
                if (value('ticket_prefix').length > 20) addError('ticket_prefix', 'Prefix kode tugas maksimal 20 karakter.');
                const start = value('start_date'); const end = value('end_date');
                if (start && end && end < start) addError('end_date', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
                if (value('color') && !/^#[0-9a-fA-F]{6}$/.test(value('color'))) addError('color', 'Warna harus memakai format heksadesimal.');
            }
            if (resource === 'tickets') {
                if (!form.hasAttribute('data-pm-project-mutation')) required('project_id', 'Project wajib dipilih.');
                required('name', 'Nama tugas wajib diisi.', 255);
                const start = value('start_date'); const due = value('due_date');
                if (start && due && due < start) addError('due_date', 'Tenggat tidak boleh sebelum tanggal mulai.');
            }
            if (resource === 'notes') {
                if (!form.hasAttribute('data-pm-project-mutation')) required('project_id', 'Project wajib dipilih.');
                required('title', 'Judul catatan wajib diisi.', 255); required('content', 'Isi catatan wajib diisi.');
            }
            if (resource === 'comments') { required('ticket_id', 'Tugas wajib dipilih.'); required('comment', 'Komentar wajib diisi.'); }
            if (resource === 'statuses' || resource === 'priorities') {
                required('name', `Nama ${resource === 'statuses' ? 'status' : 'prioritas'} wajib diisi.`, 100);
                if (value('sort_order') && (!/^\d+$/.test(value('sort_order')) || Number(value('sort_order')) > 9999)) addError('sort_order', 'Urutan harus berupa angka dari 0 sampai 9.999.');
                if (value('color') && !/^#[0-9a-fA-F]{6}$/.test(value('color'))) addError('color', 'Warna harus memakai format heksadesimal.');
            }
        }
        if (type === 'project-management-detail') {
            if (form.dataset.pmResource === 'status' && !value('ticket_status_id')) addError('ticket_status_id', 'Status wajib dipilih.');
            if (form.dataset.pmResource === 'comment' && !value('comment')) addError('comment', 'Komentar wajib diisi.');
            if (form.dataset.pmResource === 'comment' && value('comment').length > 10000) addError('comment', 'Komentar maksimal 10.000 karakter.');
        }
        if (type === 'project-management-import') {
            const file = field('ticket_file')?.files?.[0];
            if (!file) addError('ticket_file', 'Pilih file CSV atau TXT.');
            else if (!/\.(csv|txt)$/i.test(file.name)) addError('ticket_file', 'File harus berformat CSV atau TXT.');
            else if (file.size > 5 * 1024 * 1024) addError('ticket_file', 'Ukuran file maksimal 5 MB.');
        }
        if (type === 'project-management-member' && !form.querySelector('[name="user_ids[]"]:checked')) {
            addError('user_ids[]', 'Pilih minimal satu pengguna yang akan ditambahkan.', form.querySelector('[data-searchable-dropdown] [data-bs-toggle="dropdown"]'));
        }
        if (type === 'project-management-list') {
            if (value('q').length > 120) addError('q', 'Pencarian maksimal 120 karakter.');
            if (value('limit') && !['10', '25', '50', '100'].includes(value('limit'))) addError('limit', 'Pilih jumlah baris yang tersedia.');
            if (value('date_from') && value('date_to') && value('date_to') < value('date_from')) addError('date_to', 'Tanggal sampai tidak boleh sebelum tanggal dari.');
            if (value('integration_source') && !['odoo', 'local'].includes(value('integration_source'))) addError('integration_source', 'Pilih sumber data yang tersedia.');
        }

        if (type === 'company') {
            if (!value('name')) addError('name', 'Nama perusahaan wajib diisi.');
            if (!value('code')) addError('code', 'Kode perusahaan wajib diisi.');
            if (!value('entity_type')) addError('entity_type', 'Jenis entitas wajib dipilih.');
            if (!value('classification')) addError('classification', 'Klasifikasi wajib dipilih.');
            if (!value('status')) addError('status', 'Status wajib dipilih.');
            const logo = field('logo')?.files?.[0];
            if (logo && !['image/jpeg', 'image/png', 'image/webp'].includes(logo.type)) addError('logo', 'Logo harus berupa JPG, PNG, atau WEBP.', field('logo'));
            if (logo && logo.size > 2 * 1024 * 1024) addError('logo', 'Ukuran logo maksimal 2 MB.', field('logo'));
        }
        if (type === 'vendor') {
            if (!value('vendor_company_id')) addError('vendor_company_id', 'Master perusahaan vendor wajib dipilih.');
            if (!value('name')) addError('name', 'Nama vendor wajib diisi.');
            if (!value('status')) addError('status', 'Status wajib dipilih.');
            const operational = [...form.querySelectorAll('[name="operational_company_ids[]"]:checked')];
            if (!operational.length) addError('operational_company_ids[]', 'Pilih minimal satu perusahaan operasional.', form.querySelector('[data-searchable-dropdown]'));
        }
        if (type === 'employee') {
            if (!value('company_id')) addError('company_id', 'Perusahaan wajib dipilih.');
            if (value('employee_number').length > 50) addError('employee_number', 'NIP maksimal 50 karakter.');
            if (!value('full_name')) addError('full_name', 'Nama lengkap wajib diisi.');
            else if (value('full_name').length > 150) addError('full_name', 'Nama lengkap maksimal 150 karakter.');
            if (value('email') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value('email'))) addError('email', 'Format email tidak valid.');
            if (value('job_title') && value('job_title').length > 150) addError('job_title', 'Jabatan maksimal 150 karakter.');
            if (value('phone') && value('phone').length > 50) addError('phone', 'Nomor telepon maksimal 50 karakter.');
            if (!value('status')) addError('status', 'Status wajib dipilih.');
        }
        if (type === 'hris-profile') {
            const phonePattern = /^08[0-9]{8,12}$/;
            ['phone', 'emergency_contact_phone'].forEach((name) => { if (value(name) && !phonePattern.test(value(name))) addError(name, 'Nomor HP harus diawali 08 dan terdiri dari 10–14 digit angka.'); });
            const emergencyFields = ['emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship'];
            if (emergencyFields.some((name) => value(name)) && emergencyFields.some((name) => !value(name))) emergencyFields.filter((name) => !value(name)).forEach((name) => addError(name, 'Lengkapi nama, nomor HP, dan hubungan kontak darurat.'));
            const regionFields = ['province_code', 'city_code', 'district_code', 'village_code'];
            if (regionFields.some((name) => value(name)) && regionFields.some((name) => !value(name))) regionFields.filter((name) => !value(name)).forEach((name) => addError(name, 'Pilih alamat secara berurutan sampai desa/kelurahan.'));
            if (regionFields.some((name) => value(name)) && !value('address_line')) addError('address_line', 'Alamat lengkap wajib diisi.');
            if (value('postal_code') && !/^\d{5}$/.test(value('postal_code'))) addError('postal_code', 'Kode pos harus terdiri dari tepat 5 digit.');
        }
        if (type === 'hris-region-list') {
            if (value('q').length > 120) addError('q', 'Pencarian maksimal 120 karakter.');
            if (value('level') && !['province', 'city', 'district', 'village'].includes(value('level'))) addError('level', 'Pilih tingkat wilayah yang tersedia.');
            if (value('status') && !['active', 'inactive', 'all'].includes(value('status'))) addError('status', 'Pilih status wilayah yang tersedia.');
            if (value('parent_code') && !/^\d{2}(?:\.\d{2}){0,2}$/.test(value('parent_code'))) addError('parent_code', 'Kode induk harus berupa kode provinsi, kabupaten/kota, atau kecamatan.');
            if (!['10', '25', '50', '100'].includes(value('per_page'))) addError('per_page', 'Pilih jumlah baris yang tersedia.');
        }
        if (type === 'hris-workflow') {
            if (!value('company_id')) addError('company_id', 'Perusahaan operasional wajib dipilih.');
            if (!value('user_id')) addError('user_id', 'Approver wajib dipilih.');
        }
        if (type === 'payment-account') {
            if (!form.querySelector('[name="bank_id"]:checked')) addError('bank_id', 'Pilih nama bank dari daftar master.', form.querySelector('[data-account-bank-trigger]'));
            if (!value('account_holder')) addError('account_holder', 'Nama pemilik rekening wajib diisi.');
            else if (value('account_holder').length > 160) addError('account_holder', 'Nama pemilik rekening maksimal 160 karakter.');
            const accountNumber = value('account_number');
            const accountDigits = accountNumber.replace(/\D/g, '');
            if (!accountNumber) addError('account_number', 'Nomor rekening wajib diisi.');
            else if (!/^[0-9 .-]+$/.test(accountNumber) || accountDigits.length < 6 || accountDigits.length > 34) addError('account_number', 'Nomor rekening harus berupa 6 sampai 34 digit.');
        }
        if (type === 'overtime-payroll-period') {
            if (!value('company_id')) addError('company_id', 'Perusahaan wajib dipilih.');
            if (!value('name')) addError('name', 'Nama periode wajib diisi.');
            else if (value('name').length > 120) addError('name', 'Nama periode maksimal 120 karakter.');
            const startDate = value('start_date');
            const endDate = value('end_date');
            if (!startDate) addError('start_date', 'Tanggal mulai wajib diisi.');
            if (!endDate) addError('end_date', 'Tanggal akhir wajib diisi.');
            else if (startDate && endDate < startDate) addError('end_date', 'Tanggal akhir tidak boleh sebelum tanggal mulai.');
        }
        if (type === 'overtime-payroll-entries' && !form.querySelector('[name="request_ids[]"]:checked')) {
            addError('request_ids[]', 'Pilih minimal satu pengajuan lembur yang akan dicatat.', form.querySelector('[data-payroll-select-all]'));
        }
        if (type === 'overtime-payroll-reopen') {
            if (value('reason').length < 10) addError('reason', 'Alasan membuka kembali minimal 10 karakter.');
            else if (value('reason').length > 500) addError('reason', 'Alasan membuka kembali maksimal 500 karakter.');
        }
        if (type === 'hris-claim') {
            const scope = form.querySelector('[name="expense_scope"]:checked')?.value || '';
            const reference = form.querySelector('[name="work_reference_type"]:checked')?.value || '';
            const items = [...form.querySelectorAll('#claim-items .claim-item')];
            const selectedAttachments = items.flatMap((item) => [...(item.querySelector('[data-claim-attachment-input]')?.files || []), ...(item.querySelector('[data-claim-extra-input]')?.files || [])]);
            if (!['internal', 'external_project'].includes(scope)) addError('expense_scope', 'Keperluan wajib dipilih.', form.querySelector('.workspace-claim-scope-grid'));
            if (!items.length) addError('items', 'Tambahkan minimal satu rincian biaya.', form.querySelector('#claim-items'));
            let selectedCurrency = '';
            items.forEach((item, index) => {
                const category = item.querySelector('[name$="[expense_category_id]"]');
                const categoryPicker = category?.parentElement?.querySelector('.workspace-select-picker, [data-select-picker], .dropdown button') || category;
                if (!category?.value) addError(category?.name || 'items', `Rincian ${index + 1}: kategori biaya wajib dipilih.`, categoryPicker);
                const amountField = item.querySelector('[name$="[amount]"]');
                const rawAmount = amountField?.value?.trim() || '';
                const canonicalAmount = rawAmount.includes(',') ? rawAmount.replace(/\./g, '').replace(',', '.') : rawAmount;
                if (!rawAmount) addError(amountField?.name || 'items', `Rincian ${index + 1}: nominal wajib diisi.`, amountField);
                else if (!/^\d+(?:\.\d{1,2})?$/.test(canonicalAmount) || Number(canonicalAmount) <= 0) addError(amountField.name, `Rincian ${index + 1}: nominal harus lebih dari 0 dengan maksimal 2 desimal.`, amountField);
                const description = item.querySelector('[name$="[description]"]');
                if (!description?.value?.trim()) addError(description?.name || 'items', `Rincian ${index + 1}: deskripsi wajib diisi.`, description);
                else if (description.value.trim().length > 2000) addError(description.name, `Rincian ${index + 1}: deskripsi maksimal 2.000 karakter.`, description);
                const attachment = item.querySelector('[data-claim-attachment-input]')?.files?.[0];
                const attachmentToken = item.querySelector('[data-claim-attachment-token]')?.value || '';
                const extraFiles = [...(item.querySelector('[data-claim-extra-input]')?.files || [])];
                const extraTokens = [...item.querySelectorAll('[data-claim-extra-token]')].filter((field) => field.value).length;
                const proofCount = [...item.querySelectorAll('[data-claim-existing-attachment]')].filter((field) => field.value).length + Math.max(attachmentToken ? 1 : 0, attachment ? 1 : 0) + Math.max(extraTokens, extraFiles.length);
                if (proofCount > 3) addError('items', `Rincian ${index + 1}: maksimal tiga file bukti.`, item.querySelector('[data-choose-claim-file]'));
                const attachmentPanels = [...item.querySelectorAll('.claim-attachment-panels > .claim-attachment-field')];
                attachmentPanels.forEach((panel, panelIndex) => {
                    const hasAttachment = Boolean(
                        panel.querySelector('[data-claim-existing-attachment]')?.value
                        || panel.querySelector('[data-claim-attachment-token]')?.value
                        || panel.querySelector('[data-claim-extra-token]')?.value
                        || panel.querySelector('[data-claim-attachment-input]')?.files?.length
                        || panel.querySelector('[data-claim-extra-input]')?.files?.length
                        || (panelIndex === 0 && item.dataset.hasExistingAttachment === 'true')
                    );
                    if (!hasAttachment) {
                        const body = panel.querySelector('[data-claim-panel-body]');
                        if (body) body.hidden = false;
                        const expand = panel.querySelector('[data-toggle-claim-attachment-panel]');
                        expand?.setAttribute('aria-expanded', 'true');
                        expand?.setAttribute('aria-label', 'Ciutkan lampiran');
                        addError('items', `Rincian ${index + 1}, Lampiran-${panelIndex + 1}: pilih file bukti atau hapus panel ini.`, panel.querySelector('[data-choose-claim-file]'));
                    }
                });
                if (attachment && attachment.size > 5 * 1024 * 1024) addError('items', `Rincian ${index + 1}: ukuran bukti maksimal 5 MB.`, item.querySelector('[data-choose-claim-file]'));
                if (attachment && !/\.(pdf|jpe?g|png|webp|heic|heif)$/i.test(attachment.name)) addError('items', `Rincian ${index + 1}: pilih file PDF atau gambar yang didukung.`, item.querySelector('[data-choose-claim-file]'));
                extraFiles.forEach((file) => {
                    if (file.size > 5 * 1024 * 1024) addError('items', `Rincian ${index + 1}: ukuran setiap bukti maksimal 5 MB.`, item.querySelector('[data-claim-extra-input]'));
                    if (!/\.(pdf|jpe?g|png|webp|heic|heif)$/i.test(file.name)) addError('items', `Rincian ${index + 1}: pilih file PDF atau gambar yang didukung.`, item.querySelector('[data-claim-extra-input]'));
                });
                const currency = item.querySelector('[name$="[currency]"]')?.value || '';
                if (!['IDR', 'USD', 'SGD'].includes(currency)) addError(item.querySelector('[name$="[currency]"]')?.name || 'items', `Rincian ${index + 1}: mata uang tidak valid.`, item.querySelector('[name$="[currency]"]'));
                else if (selectedCurrency && selectedCurrency !== currency) addError('items', 'Satu pengajuan hanya dapat menggunakan satu mata uang.', item.querySelector('[name$="[currency]"]'));
                else selectedCurrency = currency;
            });
            if (selectedAttachments.reduce((total, file) => total + file.size, 0) > 50 * 1024 * 1024) addError('items', 'Total ukuran seluruh bukti nota maksimal 50 MB per pengajuan.', items.find((item) => item.querySelector('[data-claim-attachment-input]')?.files?.[0] || item.querySelector('[data-claim-extra-input]')?.files?.length)?.querySelector('[data-choose-claim-file]'));
            if (scope === 'external_project') {
                const referenceRadios = form.querySelector('#claim-reference-field .d-flex');
                if (!['project', 'opportunity', 'none'].includes(reference)) addError('work_reference_type', 'Pilih jenis referensi pekerjaan.', referenceRadios);
                if (reference === 'project' && !value('project_id')) addError('project_id', 'Project wajib dipilih.', form.querySelector('#claim-project-field [data-opportunity-table-picker] button, #claim-project-field button, #claim-project-field select'));
                const opportunityId = value('opportunity_id');
                if (reference === 'opportunity' && !opportunityId) addError('opportunity_id', 'Opportunity wajib dipilih.', form.querySelector('#claim-opportunity-field [data-opportunity-table-picker] button, #claim-opportunity-field button, #claim-opportunity-field select'));
                else if (reference === 'opportunity' && opportunityId.length > 36) addError('opportunity_id', 'ID opportunity maksimal 36 karakter.', form.querySelector('#claim-opportunity-field [data-opportunity-table-picker] button, #claim-opportunity-field button, #claim-opportunity-field select'));
            }
            const purpose = value('purpose');
            if (purpose.length > 2000) addError('purpose', 'Keterangan umum maksimal 2.000 karakter.');
            const poNumber = value('po_number');
            if (poNumber.length > 100) addError('po_number', 'Nomor PO maksimal 100 karakter.');
            form.querySelectorAll('[name^="items["][name$="[receipt_date]"], [name^="items["][name$="[activity_date]"]').forEach((dateField) => {
                if (dateField.name.endsWith('[receipt_date]') && !dateField.value) addError(dateField.name, 'Tanggal nota wajib diisi.', dateField);
                else if (dateField.value && Number.isNaN(Date.parse(dateField.value))) addError(dateField.name, 'Format tanggal tidak valid.', dateField);
            });
        }
        if (type === 'document') {
            if (!value('title')) addError('title', 'Judul dokumen wajib diisi.');
            if (!value('company_id')) addError('company_id', 'Perusahaan internal wajib dipilih.');
            if (!value('document_type_id')) addError('document_type_id', 'Jenis dokumen wajib dipilih.');
            if (!value('document_date')) addError('document_date', 'Tanggal dokumen wajib diisi.');
            const upload = field('upload')?.files?.[0];
            if (field('upload') && !upload) addError('upload', 'File dokumen wajib dipilih.', field('upload'));
            if (upload && !['application/pdf', 'image/jpeg', 'image/png'].includes(upload.type)) addError('upload', 'File harus berupa PDF, JPG, atau PNG.', field('upload'));
            if (upload && upload.size > 50 * 1024 * 1024) addError('upload', 'Ukuran file maksimal 50 MB.', field('upload'));
            const amount = value('amount');
            if (amount) {
                const canonical = amount.includes(',') ? amount.replace(/\./g, '').replace(',', '.') : amount;
                if (!/^\d+(?:\.\d+)?$/.test(canonical)) addError('amount', 'Nominal harus berupa angka desimal yang valid.', field('amount'));
            }
            const currency = form.querySelector('select[name="currency"]');
            if (currency?.required && !currency.value) addError('currency', 'Mata uang wajib dipilih.', currency);
            if (currency?.value && currency.value !== 'IDR') addError('currency', 'Mata uang dokumen hanya dapat menggunakan IDR.', currency);
            form.querySelectorAll('[name^="metadata["][required]').forEach((metadataField) => {
                if (!metadataField.value?.trim()) addError(metadataField.name, 'Metadata wajib diisi.', metadataField);
            });
            form.querySelectorAll('[data-metadata-type="numeric"], [data-metadata-type="numeric_decimal"]').forEach((metadataField) => {
                const value = metadataField.value.trim();
                if (!value) return;
                const canonical = value.replace(/\./g, '').replace(',', '.');
                const pattern = metadataField.dataset.metadataType === 'numeric' ? /^\d+$/ : /^\d+(?:\.\d+)?$/;
                if (!pattern.test(canonical)) addError(metadataField.name, metadataField.dataset.metadataType === 'numeric' ? 'Metadata harus berupa angka bulat dengan format Indonesia.' : 'Metadata harus berupa angka desimal dengan format Indonesia.', metadataField);
            });
        }
        if (type === 'document-type') {
            if (!value('name')) addError('name', 'Nama tipe dokumen wajib diisi.');
            else if (value('name').length > 255) addError('name', 'Nama tipe dokumen maksimal 255 karakter.');
            if (!value('code')) addError('code', 'Kode tipe dokumen wajib diisi.');
            else if (value('code').length > 100) addError('code', 'Kode tipe dokumen maksimal 100 karakter.');

            const allowedMetadataTypes = new Set(['string', 'text', 'numeric', 'numeric_decimal', 'date', 'datetime', 'boolean', 'currency']);
            const metadataNames = new Set();
            form.querySelectorAll('[data-metadata-row]').forEach((row) => {
                const metadataName = row.querySelector('[data-metadata-name]');
                const metadataType = row.querySelector('[data-metadata-type]');
                const fieldName = metadataName?.value?.trim() || '';
                const fieldType = metadataType?.value || '';

                if (!fieldName) addError('metadata-field', 'Nama field metadata wajib diisi.', metadataName);
                else if (!/^[a-z][a-z0-9_]*$/.test(fieldName)) addError('metadata-field', 'Nama field hanya boleh berisi huruf kecil, angka, dan garis bawah.', metadataName);
                else if (metadataNames.has(fieldName)) addError('metadata-field', 'Nama field metadata tidak boleh sama.', metadataName);
                else metadataNames.add(fieldName);
                if (!allowedMetadataTypes.has(fieldType)) addError('metadata-type', 'Tipe input metadata tidak valid.', metadataType);
            });
        }
        if (type === 'leave-request') {
            form.querySelectorAll('[data-date-error], [data-document-error], [data-reason-error]').forEach((element) => {
                element.textContent = '';
                element.hidden = true;
                element.classList.remove('d-block');
            });
            const selectedType = form.querySelector('[name="type"]:checked')?.value || '';
            const dates = [...form.querySelectorAll('[data-date-list] input[type="date"]')];
            const values = dates.map((input) => input.value.trim()).filter(Boolean);
            const holidays = JSON.parse(form.dataset.holidays || '[]');
            const holidayDates = new Map(holidays.map((holiday) => [holiday.date, holiday]));
            if (!selectedType) addError('type', 'Jenis pengajuan wajib dipilih.', form.querySelector('[name="type"]'));
            dates.forEach((input) => { if (!input.value) addError(input.name, 'Tanggal pengajuan wajib diisi.', input); });
            if (values.length !== new Set(values).size) {
                const seen = new Set();
                const duplicate = dates.find((input) => input.value && (seen.has(input.value) || !seen.add(input.value)));
                addError(duplicate?.name || 'dates', 'Tanggal pengajuan tidak boleh duplikat.', duplicate || dates[0]);
            }
            if (selectedType === 'leave' && values.length > Number(form.dataset.remainingLeave || 0)) addError('dates', `Jumlah tanggal tidak boleh melebihi sisa kuota (${form.dataset.remainingLeave || 0} hari).`, dates[0]);
            const holidayInput = dates.find((input) => input.value && holidayDates.has(input.value));
            const holidayWorkdayCheckbox = form.querySelector('[name="holiday_workday_exception"]');
            if (holidayInput && !holidayWorkdayCheckbox?.checked) addError('holiday_workday_exception', 'Konfirmasikan bahwa Anda dijadwalkan bertugas pada tanggal libur yang dipilih.', holidayWorkdayCheckbox);
            if (!value('reason')) addError('reason', 'Alasan pengajuan wajib diisi.');
            if (value('reason').length > 2000) addError('reason', 'Alasan maksimal 2.000 karakter.');
            const file = field('supporting_document')?.files?.[0];
            if (selectedType === 'sick' && !file && !form.dataset.hasSupportingDocument) addError('supporting_document', 'Surat pendukung wajib diunggah untuk pengajuan sakit.', field('supporting_document'));
            if (file && (!/\.(pdf|jpe?g|png)$/i.test(file.name) || file.size > 5 * 1024 * 1024)) addError('supporting_document', 'Dokumen harus PDF/JPG/PNG dan maksimal 5 MB.', field('supporting_document'));
        }
        if (errors.length) {
            if (type === 'employee') {
                const feedback = form.previousElementSibling?.matches('[data-employee-save-feedback]') ? form.previousElementSibling : null;
                if (feedback) {
                    feedback.textContent = `Data karyawan gagal disimpan. ${errors[0].message}`;
                    feedback.classList.remove('d-none');
                    feedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
            if (claimErrorPanel) {
                const heading = document.createElement('strong');
                heading.textContent = 'Data belum dapat disimpan. Periksa kembali:';
                const list = document.createElement('ul');
                list.className = 'mb-0 mt-2';
                errors.forEach(({ message }) => {
                    const item = document.createElement('li');
                    item.textContent = message;
                    list.append(item);
                });
                claimErrorPanel.append(heading, list);
                claimErrorPanel.classList.remove('d-none');
            }
            const claimItem = errors[0].target.closest?.('#claim-items .claim-item');
            if (claimItem) {
                claimItem.dataset.collapsed = 'false';
                claimItem.querySelector('[data-claim-item-body]')?.removeAttribute('hidden');
                claimItem.querySelector('[data-claim-item-summary]')?.setAttribute('hidden', '');
                const toggle = claimItem.querySelector('[data-claim-item-toggle]');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'true');
                    const toggleLabel = toggle.querySelector('[data-claim-toggle-label]');
                    if (toggleLabel) toggleLabel.textContent = `Sembunyikan ${claimItem.querySelector('[data-claim-item-title]')?.textContent || 'rincian'}`;
                }
            }
            errors[0].target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            errors[0].target.focus({ preventScroll: true });
            return false;
        }
        return true;
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement && form.dataset.clientValidation && form.dataset.confirmHandled !== 'true' && !validateWorkspaceForm(form)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.querySelectorAll('form').forEach((form) => {
        const method = form.querySelector('input[name="_method"]')?.value?.toUpperCase();
        if (method === 'DELETE' && !form.dataset.confirm) {
            const actionLabel = form.querySelector('button[type="submit"], button')?.textContent?.trim().toLowerCase();
            form.dataset.confirm = actionLabel?.includes('arsip')
                ? 'Data ini akan dipindahkan ke arsip. Lanjutkan?'
                : 'Data ini akan dihapus. Lanjutkan?';
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.confirmHandled === 'true' || !form.dataset.confirm) return;
        if (form.dataset.confirmValue && event.submitter?.value !== form.dataset.confirmValue) return;

        // Keep destructive/submit confirmations effective even if the shared modal
        // is unavailable on a page (for example, during a partial layout render).
        if (!confirmModal) {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (!window.confirm(form.dataset.confirm)) return;
            form.dataset.confirmHandled = 'true';
            form.requestSubmit(event.submitter || undefined);
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        pendingConfirmForm = form;
        pendingConfirmSubmitter = event.submitter;
        confirmMessage.textContent = form.dataset.confirm;
        if (confirmCancel) confirmCancel.textContent = form.dataset.confirmCancel || 'Batal';
        confirmSubmit.textContent = form.dataset.confirmAction || 'Lanjutkan';
        const hasOptionalComment = form.dataset.confirmComment === 'optional';
        confirmCommentWrap?.classList.toggle('d-none', !hasOptionalComment);
        if (confirmComment) confirmComment.value = '';
        confirmModal.show();
    }, true);

    confirmSubmit?.addEventListener('click', () => {
        if (pendingConfirmResolve) {
            const resolve = pendingConfirmResolve;
            pendingConfirmResolve = null;
            confirmModal.hide();
            resolve(true);
            return;
        }
        if (!pendingConfirmForm) return;
        const form = pendingConfirmForm;
        pendingConfirmForm = null;
        form.dataset.confirmHandled = 'true';
        form.removeAttribute('onsubmit');
        const submitter = pendingConfirmSubmitter || form.querySelector('button[name][value], input[type="submit"][name][value]');
        if (submitter?.name && !form.querySelector(`[name="${CSS.escape(submitter.name)}"][data-workspace-confirm-value]`)) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = submitter.name;
            input.value = submitter.value;
            input.dataset.workspaceConfirmValue = 'true';
            form.append(input);
        }
        if (form.dataset.confirmComment === 'optional') {
            form.querySelector('input[name="comment"][data-workspace-confirm-value]')?.remove();
            const comment = confirmComment?.value?.trim() || '';
            if (comment) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'comment';
                input.value = comment;
                input.dataset.workspaceConfirmValue = 'true';
                form.append(input);
            }
        }
        confirmModal.hide();
        const beforeConfirmedSubmit = new CustomEvent('workspace:before-confirmed-submit', {
            cancelable: true,
            detail: { submitter, submit: () => form.submit() },
        });
        if (!form.dispatchEvent(beforeConfirmedSubmit)) {
            pendingConfirmSubmitter = null;
            return;
        }
        if (form.hasAttribute('data-workspace-ajax-mutation')) {
            pendingConfirmSubmitter = null;
            form.requestSubmit(submitter || undefined);
            return;
        }
        showLoading(formLoadingMessage(form));
        pendingConfirmSubmitter = null;
        form.submit();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented) return;
        if (form instanceof HTMLFormElement && form.hasAttribute('data-workspace-ajax-mutation')) return;
        const confirmationWasSkipped = form instanceof HTMLFormElement && form.dataset.confirmValue && event.submitter?.value !== form.dataset.confirmValue;
        if (form instanceof HTMLFormElement && form.dataset.confirmHandled !== 'true' && (!form.dataset.confirm || confirmationWasSkipped)) showLoading(formLoadingMessage(form));
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-workspace-ajax-mutation') || event.defaultPrevented) return;
        if (form.closest('[data-workspace-ajax-table-container]') && !form.hasAttribute('data-workspace-ajax-decision')) return;

        event.preventDefault();
        const submitter = event.submitter;
        const formData = new FormData(form);
        if (submitter?.name) formData.set(submitter.name, submitter.value);
        const errorPanel = form.querySelector('[data-workspace-mutation-error]') || (() => {
            const panel = document.createElement('div');
            panel.className = 'alert alert-danger d-none mb-0 workspace-form-feedback-panel';
            panel.dataset.workspaceMutationError = '';
            panel.setAttribute('role', 'alert');
            panel.setAttribute('aria-live', 'assertive');
            form.prepend(panel);
            return panel;
        })();
        const submitControls = [...form.querySelectorAll('button[type="submit"], input[type="submit"]')];
        const originalDisabled = submitControls.map((control) => control.disabled);
        let submitSpinner = null;
        submitControls.forEach((control) => { control.disabled = true; });
        form.classList.add('is-loading');
        form.setAttribute('aria-busy', 'true');
        errorPanel.classList.add('d-none');
        errorPanel.textContent = '';
        if (submitter instanceof HTMLButtonElement) {
            submitSpinner = document.createElement('span');
            submitSpinner.className = 'spinner-border spinner-border-sm me-2';
            submitSpinner.setAttribute('aria-hidden', 'true');
            submitter.prepend(submitSpinner);
        }

        try {
            const response = await fetch(new URL(form.getAttribute('action') || window.location.href, window.location.href), {
                method: (form.getAttribute('method') || 'POST').toUpperCase(),
                body: formData,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const messages = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
                throw new Error(messages || payload.message || 'Pengajuan tidak dapat disimpan. Periksa koneksi lalu coba lagi.');
            }
            if (!payload.redirect_url) throw new Error(payload.message || 'Pengajuan tersimpan, tetapi tujuan halaman tidak tersedia.');
            if (typeof payload.message === 'string' && payload.message) {
                try {
                    const destination = new URL(payload.redirect_url, window.location.href);
                    window.sessionStorage.setItem(workspaceMutationFeedbackKey, JSON.stringify({ path: destination.pathname, message: payload.message }));
                } catch (_) {}
            }
            showLoading('Data tersimpan. Memuat halaman...');
            window.location.assign(payload.redirect_url);
        } catch (error) {
            errorPanel.textContent = error.message || 'Koneksi gagal. Periksa jaringan lalu coba kembali.';
            errorPanel.classList.remove('d-none');
            errorPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } finally {
            form.classList.remove('is-loading');
            form.removeAttribute('aria-busy');
            submitControls.forEach((control, index) => { control.disabled = originalDisabled[index]; });
            submitSpinner?.remove();
        }
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented) return;
        const leaveTableCard = link.closest('.card')?.querySelector('.workspace-leave-request-table');
        const ajaxTableContainer = link.closest('[data-workspace-ajax-table-container]');
        const isAjaxTableLink = (link.matches('.workspace-sort-link, [data-workspace-ajax-sort]') && (leaveTableCard || ajaxTableContainer))
            || (link.closest('.pagination') && (leaveTableCard || ajaxTableContainer))
            || (link.hasAttribute('data-workspace-ajax-filter-link') && ajaxTableContainer)
            || (link.hasAttribute('data-workspace-ajax-reset') && link.closest('[data-workspace-ajax-filter]'));
        if (isAjaxTableLink) return;
        const isFileDownload = link.hasAttribute('download')
            || link.closest('.workspace-supporting-document-actions')
            || new URL(link.href).searchParams.get('download') === '1';
        if (isFileDownload || link.dataset.workspaceNoLoading || link.target === '_blank' || link.dataset.workspacePreview || link.closest('.dropdown-menu') || link.getAttribute('href')?.startsWith('#')) return;
        if (link.origin === window.location.origin) showLoading('Memuat halaman...');
    });

    document.querySelectorAll('.workspace-permission-group').forEach((group) => {
        const items = [...group.querySelectorAll('[data-permission-item]')];
        const groupToggle = group.querySelector('[data-permission-group-toggle]');
        const groupCounter = group.querySelector('[data-permission-group-count]');
        const subgroups = [...group.querySelectorAll('.workspace-permission-subgroup')];
        const sync = () => {
            const selectedCount = items.filter((item) => item.checked).length;
            if (groupToggle) {
                groupToggle.checked = items.length > 0 && selectedCount === items.length;
                groupToggle.indeterminate = selectedCount > 0 && !groupToggle.checked;
            }
            if (groupCounter) groupCounter.textContent = `${selectedCount} dipilih`;
            subgroups.forEach((subgroup) => {
                const subgroupItems = [...subgroup.querySelectorAll('[data-permission-item]')];
                const subgroupToggle = subgroup.querySelector('[data-permission-subgroup-toggle]');
                const counter = subgroup.querySelector('.workspace-permission-subgroup-title em');
                const subgroupSelected = subgroupItems.filter((item) => item.checked).length;
                if (subgroupToggle) {
                    subgroupToggle.checked = subgroupItems.length > 0 && subgroupSelected === subgroupItems.length;
                    subgroupToggle.indeterminate = subgroupSelected > 0 && !subgroupToggle.checked;
                }
                if (counter) counter.textContent = `${subgroupSelected} dipilih`;
            });
        };
        const setChecked = (targets, checked) => {
            targets.forEach((item) => { item.checked = checked; });
            sync();
        };
        groupToggle?.addEventListener('change', () => setChecked(items, groupToggle.checked));
        subgroups.forEach((subgroup) => {
            const subgroupToggle = subgroup.querySelector('[data-permission-subgroup-toggle]');
            const subgroupItems = [...subgroup.querySelectorAll('[data-permission-item]')];
            subgroupToggle?.addEventListener('change', () => setChecked(subgroupItems, subgroupToggle.checked));
        });
        items.forEach((item) => item.addEventListener('change', sync));
        sync();
    });

    document.querySelectorAll('[data-searchable-multiselect]').forEach((wrapper) => {
        const search = wrapper.querySelector('[data-multiselect-search]');
        const select = wrapper.querySelector('[data-multiselect-options]');
        const count = wrapper.querySelector('[data-multiselect-count]');
        if (!search || !select) return;
        const update = () => {
            const query = search.value.trim().toLowerCase();
            [...select.options].forEach((option) => {
                option.hidden = query !== '' && !option.text.toLowerCase().includes(query);
            });
            if (count) count.textContent = `${[...select.selectedOptions].length} dipilih`;
        };
        search.addEventListener('input', update);
        select.addEventListener('change', update);
        update();
    });

    let mobileSearchDialogBodyOverflow = null;
    document.addEventListener('shown.bs.dropdown', (event) => {
        const wrapper = event.target instanceof Element ? event.target.closest('[data-workspace-searchable-dialog]') : null;
        if (!wrapper || !window.matchMedia('(max-width: 767.98px)').matches) return;
        const menu = wrapper.querySelector('.dropdown-menu');
        const toggle = wrapper.querySelector('[data-bs-toggle="dropdown"]');
        if (!menu || !toggle) return;
        mobileSearchDialogBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        menu.classList.add('workspace-dropdown-menu--mobile-dialog');
        menu.setAttribute('role', 'dialog');
        menu.setAttribute('aria-modal', 'true');
        menu.setAttribute('aria-labelledby', `${wrapper.id}-dialog-title`);
        toggle.setAttribute('aria-haspopup', 'dialog');
        menu.querySelector('[data-dropdown-search]')?.focus({ preventScroll: true });
    });
    document.addEventListener('hidden.bs.dropdown', (event) => {
        const wrapper = event.target instanceof Element ? event.target.closest('[data-workspace-searchable-dialog]') : null;
        const menu = wrapper?.querySelector('.workspace-dropdown-menu--mobile-dialog');
        if (!wrapper || !menu) return;
        menu.classList.remove('workspace-dropdown-menu--mobile-dialog');
        menu.removeAttribute('role');
        menu.removeAttribute('aria-modal');
        menu.removeAttribute('aria-labelledby');
        wrapper.querySelector('[data-bs-toggle="dropdown"]')?.removeAttribute('aria-haspopup');
        if (mobileSearchDialogBodyOverflow !== null) document.body.style.overflow = mobileSearchDialogBodyOverflow;
        mobileSearchDialogBodyOverflow = null;
        wrapper.querySelector('[data-bs-toggle="dropdown"]')?.focus({ preventScroll: true });
    });
    document.addEventListener('click', (event) => {
        const close = event.target.closest?.('[data-workspace-searchable-dialog-close]');
        if (!close) return;
        const toggle = close.closest('[data-workspace-searchable-dialog]')?.querySelector('[data-bs-toggle="dropdown"]');
        if (!toggle) return;
        event.preventDefault();
        bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const menu = document.querySelector('.workspace-dropdown-menu--mobile-dialog');
        if (!menu) return;
        const focusable = [...menu.querySelectorAll('button:not(:disabled), input:not(:disabled), [href], [tabindex]:not([tabindex="-1"])')].filter((element) => element.getClientRects().length);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    });

    document.querySelectorAll('[data-document-company-select]').forEach((select) => {
        select.addEventListener('change', () => {
            if (window.Livewire) window.Livewire.dispatch('document-company-changed', { companyId: select.value || null });
        });
    });

    const formatLocalNumberInput = (input) => {
        const raw = input.value;
        const cursor = input.selectionStart ?? raw.length;
        const clean = raw.replace(/[^\d.,]/g, '');
        const type = input.dataset.metadataType || 'numeric_decimal';
        const commaIndex = clean.indexOf(',');
        let integer = commaIndex >= 0 ? clean.slice(0, commaIndex) : clean;
        const fraction = type === 'numeric_decimal' && commaIndex >= 0 ? clean.slice(commaIndex + 1).replace(/\D/g, '') : null;

        integer = integer.replace(/[.,]/g, '').replace(/^0+(?=\d)/, '') || (clean ? '0' : '');
        input.value = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (fraction !== null ? `,${fraction}` : '');

        const digitsBeforeCursor = raw.slice(0, cursor).replace(/\D/g, '').length;
        let nextCursor = 0;
        let seenDigits = 0;
        while (nextCursor < input.value.length && seenDigits < digitsBeforeCursor) {
            if (/\d/.test(input.value[nextCursor])) seenDigits += 1;
            nextCursor += 1;
        }
        if (raw.slice(0, cursor).endsWith(',')) {
            const commaPosition = input.value.indexOf(',');
            if (commaPosition >= 0) nextCursor = commaPosition + 1;
        }
        input.setSelectionRange(nextCursor, nextCursor);
    };

    document.addEventListener('input', (event) => {
        if (event.target.matches?.('[data-local-decimal]')) formatLocalNumberInput(event.target);
    });
    document.addEventListener('blur', (event) => {
        if (event.target.matches?.('[data-local-decimal]')) formatLocalNumberInput(event.target);
    }, true);

    document.querySelectorAll('[data-tag-input]').forEach((wrapper) => {
        const hidden = wrapper.querySelector('[data-tag-value]');
        const entry = wrapper.querySelector('[data-tag-entry]');
        const chips = wrapper.querySelector('[data-tag-chips]');
        if (!hidden || !entry || !chips) return;
        let tags = hidden.value.split(',').map((tag) => tag.trim().toLowerCase()).filter(Boolean).filter((tag, index, values) => values.indexOf(tag) === index);
        const sync = () => {
            chips.replaceChildren();
            tags.forEach((tag, index) => {
                const chip = document.createElement('span');
                chip.className = 'workspace-tag-chip';
                chip.textContent = tag;
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'workspace-tag-chip-remove';
                remove.setAttribute('aria-label', `Hapus tag ${tag}`);
                remove.textContent = '×';
                remove.addEventListener('click', () => { tags.splice(index, 1); sync(); });
                chip.append(remove);
                chips.append(chip);
            });
            hidden.value = tags.join(', ');
        };
        const add = () => {
            const value = entry.value.trim().replace(/,$/, '').toLowerCase();
            if (value && !tags.includes(value)) tags.push(value);
            entry.value = '';
            sync();
        };
        entry.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ',') { event.preventDefault(); add(); }
            if (event.key === 'Backspace' && !entry.value && tags.length) { tags.pop(); sync(); }
        });
        entry.addEventListener('blur', add);
        sync();
    });

    const companyEntityType = document.querySelector('select[name="entity_type"]');
    const companyClassification = document.querySelector('select[name="classification"]');
    const companyRoleControl = document.querySelector('[data-company-role-control]');
    const companyVisibilityControl = document.querySelector('[data-company-visibility-control]');
    const companyGroupRoleHint = document.querySelector('[data-company-group-role-hint]');
    const companyRoleTrigger = document.querySelector('[data-company-role-trigger]');
    const companyRoleHint = document.querySelector('[data-company-role-hint]');
    const companyParent = document.querySelector('[data-company-parent]');
    const companyVendorRoleLocked = Boolean(document.querySelector('[data-company-vendor-role][disabled]'));
    if (companyEntityType && (companyRoleControl || companyVisibilityControl)) {
        const syncCompanyRoleField = () => {
            const isGroup = companyEntityType.value === 'group';
            const isExternal = companyClassification?.value === 'external';
            const rolesReady = Boolean(companyEntityType.value && companyClassification?.value);
            companyRoleControl?.classList.toggle('d-none', isGroup);
            companyVisibilityControl?.classList.toggle('d-none', isGroup || !isExternal);
            companyGroupRoleHint?.classList.toggle('d-none', !isGroup);
            companyRoleTrigger && (companyRoleTrigger.disabled = isGroup || !rolesReady);
            if (companyRoleHint) companyRoleHint.textContent = isGroup ? 'Role Group ditetapkan otomatis berdasarkan jenis entitas.' : rolesReady ? 'Pilih satu atau beberapa peran bisnis yang sesuai.' : 'Isi jenis entitas dan klasifikasi terlebih dahulu untuk memilih peran bisnis.';
            companyRoleControl?.querySelectorAll('input[name="roles[]"][data-dropdown-item]').forEach((input) => {
                const isOperatingCompany = input.value === 'operating_company';
                const isVendorRole = input.value === 'vendor';
                input.disabled = isGroup || !rolesReady || (isExternal && isOperatingCompany) || (companyVendorRoleLocked && isVendorRole);
                input.closest('[data-dropdown-option]')?.classList.toggle('is-disabled', input.disabled);
                if ((isGroup || !rolesReady || (isExternal && isOperatingCompany)) && !(companyVendorRoleLocked && isVendorRole)) input.checked = false;
            });
            if (companyParent) {
                companyParent.disabled = !companyClassification?.value;
                [...companyParent.options].forEach((option) => {
                    if (!option.value) return;
                    const allowed = Boolean(companyClassification?.value) && option.dataset.parentClassification === companyClassification.value;
                    option.disabled = !allowed;
                    if (!allowed && option.selected) companyParent.value = '';
                });
            }
            companyVisibilityControl?.querySelectorAll('input[name="visibility_company_ids[]"]').forEach((input) => {
                input.disabled = isGroup || !isExternal;
                if (isGroup || !isExternal) input.checked = false;
            });
        };
        companyEntityType.addEventListener('change', syncCompanyRoleField);
        companyClassification?.addEventListener('change', syncCompanyRoleField);
        syncCompanyRoleField();
    }

    let activeWorkspaceTableAction = null;
    const closeWorkspaceTableAction = (restoreFocus = false) => {
        if (!activeWorkspaceTableAction) return;
        const { menu, toggle, placeholder } = activeWorkspaceTableAction;
        menu.classList.remove('show');
        menu.hidden = true;
        menu.style.removeProperty('left');
        menu.style.removeProperty('top');
        menu.style.removeProperty('visibility');
        toggle.setAttribute('aria-expanded', 'false');
        if (placeholder?.isConnected) placeholder.replaceWith(menu);
        if (restoreFocus) toggle.focus();
        activeWorkspaceTableAction = null;
    };
    const placeWorkspaceTableAction = () => {
        if (!activeWorkspaceTableAction) return;
        const { menu, toggle } = activeWorkspaceTableAction;
        const anchor = toggle.getBoundingClientRect();
        menu.style.visibility = 'hidden';
        menu.style.left = '0px';
        menu.style.top = '0px';
        const box = menu.getBoundingClientRect();
        menu.style.left = `${Math.max(8, Math.min(window.innerWidth - box.width - 8, anchor.right - box.width))}px`;
        const below = anchor.bottom + 8;
        menu.style.top = `${below + box.height <= window.innerHeight - 8 ? below : Math.max(8, anchor.top - box.height - 8)}px`;
        menu.style.visibility = 'visible';
    };
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-workspace-table-action-toggle], .workspace-table-action-toggle');
        if (toggle) {
            event.preventDefault();
            if (activeWorkspaceTableAction?.toggle === toggle) { closeWorkspaceTableAction(); return; }
            closeWorkspaceTableAction();
            const menu = (toggle.dataset.menuId ? document.getElementById(toggle.dataset.menuId) : null)
                || toggle.closest('.workspace-table-action')?.querySelector('.workspace-table-action-menu');
            if (!menu) return;
            menu.hidden = false;
            const placeholder = document.createComment('workspace-table-action-menu');
            menu.before(placeholder);
            document.body.append(menu);
            menu.classList.add('show');
            toggle.setAttribute('aria-expanded', 'true');
            activeWorkspaceTableAction = { menu, toggle, placeholder };
            placeWorkspaceTableAction();
            return;
        }
        if (activeWorkspaceTableAction?.menu.contains(event.target)) {
            if (event.target.closest('a, button')) closeWorkspaceTableAction();
            return;
        }
        if (!toggle) closeWorkspaceTableAction();
    });
    document.querySelectorAll('.workspace-table-action-menu').forEach((menu) => {
        menu.querySelectorAll(':scope > a, :scope > form > button').forEach((item) => {
            item.classList.add('dropdown-item');
            const label = item.textContent.trim().toLowerCase();
            const icon = item.querySelector('.workspace-table-action-icon');
            if (/arsip|hapus|delete|archive/.test(label)) {
                item.classList.add('text-danger');
                icon?.classList.add('is-danger');
            } else if (/ubah|edit/.test(label)) {
                icon?.classList.add('is-edit');
            }
        });
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeWorkspaceTableAction(true); });
    window.addEventListener('resize', placeWorkspaceTableAction);
    window.addEventListener('scroll', placeWorkspaceTableAction, true);

    const myApprovalsTableRoot = document.querySelector('[data-workspace-ajax-table][data-table-key="hris-my-approvals"]');
    if (myApprovalsTableRoot) {
        const layoutStorageKey = 'workspace.hris.my-approvals.layout';
        let savedLayout = 'table';
        try { savedLayout = window.localStorage.getItem(layoutStorageKey) || 'table'; } catch (_) { /* Keep the default if storage is unavailable. */ }
        myApprovalsTableRoot.dataset.approvalsLayout = savedLayout === 'card' ? 'card' : 'table';
        const syncLayoutButtons = () => myApprovalsTableRoot.querySelectorAll('[data-workspace-approvals-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceApprovalsLayout === myApprovalsTableRoot.dataset.approvalsLayout));
        });
        myApprovalsTableRoot.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-approvals-layout]');
            if (!button || !myApprovalsTableRoot.contains(button)) return;
            const layout = button.dataset.workspaceApprovalsLayout;
            if (!['table', 'card'].includes(layout)) return;
            myApprovalsTableRoot.dataset.approvalsLayout = layout;
            try { window.localStorage.setItem(layoutStorageKey, layout); } catch (_) { /* The view toggle still works for this page. */ }
            syncLayoutButtons();
        });
        const tableContent = myApprovalsTableRoot.querySelector('[data-workspace-ajax-table-container]');
        if (tableContent) new MutationObserver(syncLayoutButtons).observe(tableContent, { childList: true });
        syncLayoutButtons();
    }
    const approvalInboxTable = document.querySelector('[data-workspace-ajax-table-container][data-table-owner="hris-approvals"]');
    if (approvalInboxTable) {
        const layoutStorageKey = 'workspace.hris.approvals.layout';
        let savedLayout = 'table';
        try { savedLayout = window.localStorage.getItem(layoutStorageKey) || 'table'; } catch (_) { /* Keep the default if storage is unavailable. */ }
        approvalInboxTable.dataset.approvalsLayout = savedLayout === 'card' ? 'card' : 'table';
        const syncLayoutButtons = () => approvalInboxTable.querySelectorAll('[data-workspace-approval-inbox-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceApprovalInboxLayout === approvalInboxTable.dataset.approvalsLayout));
        });
        approvalInboxTable.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-approval-inbox-layout]');
            if (!button || !approvalInboxTable.contains(button)) return;
            const layout = button.dataset.workspaceApprovalInboxLayout;
            if (!['table', 'card'].includes(layout)) return;
            approvalInboxTable.dataset.approvalsLayout = layout;
            try { window.localStorage.setItem(layoutStorageKey, layout); } catch (_) { /* The view toggle still works for this page. */ }
            syncLayoutButtons();
        });
        new MutationObserver(syncLayoutButtons).observe(approvalInboxTable, { childList: true });
        syncLayoutButtons();
    }
    const leaveSummaryLayoutRoot = document.querySelector('[data-workspace-leave-summary-layout-root]');
    const leaveSummaryTable = document.querySelector('[data-workspace-ajax-table-container][data-table-owner="leave-summary"]');
    if (leaveSummaryLayoutRoot && leaveSummaryTable) {
        const layoutStorageKey = 'workspace.hris.leave-summary.layout';
        let savedLayout = 'table';
        try { savedLayout = window.localStorage.getItem(layoutStorageKey) || 'table'; } catch (_) { /* Keep the default if storage is unavailable. */ }
        leaveSummaryTable.dataset.approvalsLayout = savedLayout === 'card' ? 'card' : 'table';
        const syncLayoutButtons = () => leaveSummaryLayoutRoot.querySelectorAll('[data-workspace-leave-summary-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceLeaveSummaryLayout === leaveSummaryTable.dataset.approvalsLayout));
        });
        leaveSummaryLayoutRoot.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-leave-summary-layout]');
            if (!button || !leaveSummaryLayoutRoot.contains(button)) return;
            const layout = button.dataset.workspaceLeaveSummaryLayout;
            if (!['table', 'card'].includes(layout)) return;
            leaveSummaryTable.dataset.approvalsLayout = layout;
            try { window.localStorage.setItem(layoutStorageKey, layout); } catch (_) { /* The view toggle still works for this page. */ }
            syncLayoutButtons();
        });
        syncLayoutButtons();
    }
    const overtimeSummaryLayoutRoot = document.querySelector('[data-workspace-overtime-summary-layout-root]');
    const overtimeSummaryTable = document.querySelector('[data-workspace-ajax-table-container][data-table-owner="hris-overtime-summary"]');
    if (overtimeSummaryLayoutRoot && overtimeSummaryTable) {
        const layoutStorageKey = 'workspace.hris.overtime-summary.layout';
        let savedLayout = 'table';
        try { savedLayout = window.localStorage.getItem(layoutStorageKey) || 'table'; } catch (_) { /* Keep the default if storage is unavailable. */ }
        overtimeSummaryTable.dataset.approvalsLayout = savedLayout === 'card' ? 'card' : 'table';
        const syncLayoutButtons = () => overtimeSummaryLayoutRoot.querySelectorAll('[data-workspace-overtime-summary-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceOvertimeSummaryLayout === overtimeSummaryTable.dataset.approvalsLayout));
        });
        overtimeSummaryLayoutRoot.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-overtime-summary-layout]');
            if (!button || !overtimeSummaryLayoutRoot.contains(button)) return;
            const layout = button.dataset.workspaceOvertimeSummaryLayout;
            if (!['table', 'card'].includes(layout)) return;
            overtimeSummaryTable.dataset.approvalsLayout = layout;
            try { window.localStorage.setItem(layoutStorageKey, layout); } catch (_) { /* The view toggle still works for this page. */ }
            syncLayoutButtons();
        });
        syncLayoutButtons();
    }

    const overtimeIndexLayoutRoot = document.querySelector('[data-workspace-overtime-index-layout-root]');
    const overtimeIndexTable = document.querySelector('[data-workspace-ajax-table-container][data-table-owner="hris-overtime"]');
    if (overtimeIndexLayoutRoot && overtimeIndexTable) {
        const storageKey = 'workspace.hris.overtime-index.layout';
        let layout = 'table';
        try { layout = window.localStorage.getItem(storageKey) || 'table'; } catch (_) {}
        overtimeIndexTable.dataset.approvalsLayout = layout === 'card' ? 'card' : 'table';
        const syncButtons = () => overtimeIndexLayoutRoot.querySelectorAll('[data-workspace-overtime-index-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceOvertimeIndexLayout === overtimeIndexTable.dataset.approvalsLayout));
        });
        overtimeIndexLayoutRoot.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-overtime-index-layout]');
            if (!button) return;
            const selected = button.dataset.workspaceOvertimeIndexLayout;
            if (!['table', 'card'].includes(selected)) return;
            overtimeIndexTable.dataset.approvalsLayout = selected;
            try { window.localStorage.setItem(storageKey, selected); } catch (_) {}
            syncButtons();
        });
        syncButtons();
    }

    const claimSummaryTable = document.querySelector('[data-workspace-ajax-table-container][data-table-owner="hris-claim-summary"]');
    if (claimSummaryTable) {
        const layoutStorageKey = 'workspace.hris.claim-summary.layout';
        let savedLayout = 'table';
        try { savedLayout = window.localStorage.getItem(layoutStorageKey) || 'table'; } catch (_) { /* Keep the default if storage is unavailable. */ }
        claimSummaryTable.dataset.approvalsLayout = savedLayout === 'card' ? 'card' : 'table';
        const syncLayoutButtons = () => claimSummaryTable.querySelectorAll('[data-workspace-claim-summary-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceClaimSummaryLayout === claimSummaryTable.dataset.approvalsLayout));
        });
        claimSummaryTable.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-claim-summary-layout]');
            if (!button || !claimSummaryTable.contains(button)) return;
            const layout = button.dataset.workspaceClaimSummaryLayout;
            if (!['table', 'card'].includes(layout)) return;
            claimSummaryTable.dataset.approvalsLayout = layout;
            try { window.localStorage.setItem(layoutStorageKey, layout); } catch (_) { /* The view toggle still works for this page. */ }
            syncLayoutButtons();
        });
        new MutationObserver(syncLayoutButtons).observe(claimSummaryTable, { childList: true });
        syncLayoutButtons();
    }

    const claimListLayoutRoot = document.querySelector('[data-workspace-claim-list-layout-root]');
    const claimListTable = document.querySelector('[data-workspace-ajax-table-container][data-table-owner="hris-claims"]');
    if (claimListLayoutRoot && claimListTable) {
        const storageKey = 'workspace.hris.claims-list.layout';
        let layout = 'table';
        try { layout = window.localStorage.getItem(storageKey) || 'table'; } catch (_) { /* Keep the default layout if storage is unavailable. */ }
        claimListTable.dataset.approvalsLayout = layout === 'card' ? 'card' : 'table';
        const syncLayoutButtons = () => claimListLayoutRoot.querySelectorAll('[data-workspace-claim-list-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceClaimListLayout === claimListTable.dataset.approvalsLayout));
        });
        claimListLayoutRoot.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-claim-list-layout]');
            if (!button || !claimListLayoutRoot.contains(button)) return;
            const selectedLayout = button.dataset.workspaceClaimListLayout;
            if (!['table', 'card'].includes(selectedLayout)) return;
            claimListTable.dataset.approvalsLayout = selectedLayout;
            try { window.localStorage.setItem(storageKey, selectedLayout); } catch (_) { /* The view toggle still works on this page. */ }
            syncLayoutButtons();
        });
        syncLayoutButtons();
    }

    const holidayLayoutRoot = document.querySelector('[data-workspace-holiday-layout-root]');
    const holidayTable = document.querySelector('[data-workspace-ajax-table-container][data-table-owner="hris-holidays"]');
    if (holidayLayoutRoot && holidayTable) {
        const storageKey = 'workspace.hris.holidays.layout';
        let layout = 'table';
        try { layout = window.localStorage.getItem(storageKey) || 'table'; } catch (_) { /* Keep the default layout if storage is unavailable. */ }
        holidayTable.dataset.approvalsLayout = layout === 'card' ? 'card' : 'table';
        const syncButtons = () => holidayLayoutRoot.querySelectorAll('[data-workspace-holiday-layout]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceHolidayLayout === holidayTable.dataset.approvalsLayout));
        });
        holidayLayoutRoot.addEventListener('click', (event) => {
            const button = event.target.closest('[data-workspace-holiday-layout]');
            if (!button || !holidayLayoutRoot.contains(button)) return;
            const selectedLayout = button.dataset.workspaceHolidayLayout;
            if (!['table', 'card'].includes(selectedLayout)) return;
            holidayTable.dataset.approvalsLayout = selectedLayout;
            try { window.localStorage.setItem(storageKey, selectedLayout); } catch (_) { /* The view toggle still works for this page. */ }
            syncButtons();
        });
        syncButtons();
    }

    const workspaceDateIso = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const workspaceDateFromIso = (value) => {
        const [year, month, day] = String(value || '').split('-').map(Number);
        return year && month && day ? new Date(year, month - 1, day) : null;
    };
    const workspaceDateLabel = (value) => {
        const date = workspaceDateFromIso(value);
        return date ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date) : '';
    };
    const workspaceDateRangePresets = () => {
        const today = new Date(); today.setHours(0, 0, 0, 0);
        const yesterday = new Date(today); yesterday.setDate(yesterday.getDate() - 1);
        const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
        const startOfLastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
        const endOfLastMonth = new Date(today.getFullYear(), today.getMonth(), 0);
        const startOfYear = new Date(today.getFullYear(), 0, 1);
        const startOfLastYear = new Date(today.getFullYear() - 1, 0, 1);
        const endOfLastYear = new Date(today.getFullYear() - 1, 11, 31);
        const last7 = new Date(today); last7.setDate(today.getDate() - 6);
        const last30 = new Date(today); last30.setDate(today.getDate() - 29);
        return { 'Hari Ini': [today, today], 'Kemarin': [yesterday, yesterday], '7 Hari Terakhir': [last7, today], '30 Hari Terakhir': [last30, today], 'Bulan Ini': [startOfMonth, today], 'Bulan Lalu': [startOfLastMonth, endOfLastMonth], 'Tahun Ini': [startOfYear, today], 'Tahun Lalu': [startOfLastYear, endOfLastYear] };
    };
    document.querySelectorAll('[data-workspace-date-range]').forEach((picker) => {
        const form = picker.closest('form'), input = picker.querySelector('[data-workspace-date-range-trigger]');
        const periodField = picker.querySelector('[data-workspace-date-range-period]');
        const startField = picker.querySelector('[data-workspace-date-range-start]'), endField = picker.querySelector('[data-workspace-date-range-end]');
        if (!form || !input || !periodField || !startField || !endField) return;
        const periodByLabel = { 'Hari Ini': 'today', 'Kemarin': 'yesterday', '7 Hari Terakhir': 'last_7_days', '30 Hari Terakhir': 'last_30_days', 'Bulan Ini': 'month', 'Bulan Lalu': 'last_month', 'Tahun Ini': 'year', 'Tahun Lalu': 'last_year' };
        const dateRangePresets = workspaceDateRangePresets();
        const periodForRange = (startDate, endDate, fallbackLabel) => {
            const startIso = workspaceDateIso(startDate.toDate());
            const endIso = workspaceDateIso(endDate.toDate());
            const matchingPreset = Object.entries(dateRangePresets).find(([, [rangeStart, rangeEnd]]) =>
                workspaceDateIso(rangeStart) === startIso && workspaceDateIso(rangeEnd) === endIso
            )?.[0];
            return periodByLabel[matchingPreset || fallbackLabel] || 'custom';
        };
        const updatePendingRange = (rangePicker) => {
            if (!rangePicker?.startDate || !rangePicker?.endDate) return;
            startField.value = workspaceDateIso(rangePicker.startDate.toDate());
            endField.value = workspaceDateIso(rangePicker.endDate.toDate());
            periodField.value = periodForRange(rangePicker.startDate, rangePicker.endDate, rangePicker.chosenLabel);
            input.value = `${workspaceDateLabel(startField.value)} - ${workspaceDateLabel(endField.value)}`;
            picker.dataset.period = periodField.value; picker.dataset.start = startField.value; picker.dataset.end = endField.value;
        };
        const isMobileDateRange = () => window.matchMedia('(max-width: 767.98px)').matches;
        const pickerInstance = new DateRangePicker(input, {
            startDate: workspaceDateFromIso(startField.value) || new Date(), endDate: workspaceDateFromIso(endField.value) || new Date(),
            ranges: dateRangePresets, alwaysShowCalendars: true, linkedCalendars: true, showCustomRangeLabel: true,
            singleCalendar: window.matchMedia('(max-width: 767.98px)').matches,
            applyOnRangeClick: false, autoApply: false, autoUpdateInput: true, timePicker: false, opens: 'right', drops: 'down', parentEl: document.body,
            buttonClasses: 'btn btn-sm', applyButtonClasses: 'btn-primary', cancelButtonClasses: 'btn-outline-secondary',
            locale: { format: 'DD/MM/YYYY', separator: ' - ', applyLabel: isMobileDateRange() ? 'OK' : 'Terapkan', cancelLabel: 'Batal', customRangeLabel: 'Rentang Kustom', firstDay: 1,
                daysOfWeek: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'], monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] },
        });
        pickerInstance.container.addClass('workspace-date-range-popup');
        const positionMobileDateRangePicker = () => {
            const popup = pickerInstance.container[0];
            if (!popup) return;
            const applyButton = popup.querySelector('.applyBtn');
            if (applyButton) applyButton.textContent = isMobileDateRange() ? 'OK' : 'Terapkan';
            if (!pickerInstance.isShowing) {
                popup.classList.remove('workspace-mobile-open');
                popup.removeAttribute('role');
                popup.removeAttribute('aria-modal');
                popup.removeAttribute('aria-label');
                document.body.classList.remove('workspace-date-range-dialog-open');
                document.documentElement.classList.remove('workspace-date-range-dialog-open');
                return;
            }
            if (!isMobileDateRange()) {
                popup.classList.remove('workspace-mobile-open');
                popup.removeAttribute('role');
                popup.removeAttribute('aria-modal');
                popup.removeAttribute('aria-label');
                document.body.classList.remove('workspace-date-range-dialog-open');
                document.documentElement.classList.remove('workspace-date-range-dialog-open');
                if (popup.style.position === 'fixed') {
                    popup.style.position = '';
                    popup.style.top = '';
                    popup.style.left = '';
                    popup.style.maxHeight = '';
                    popup.style.maxWidth = '';
                    pickerInstance.move();
                }
                return;
            }
            const visualViewport = window.visualViewport;
            const viewportWidth = visualViewport?.width || window.innerWidth;
            const viewportHeight = visualViewport?.height || window.innerHeight;
            const viewportLeft = visualViewport?.offsetLeft || 0;
            const viewportTop = visualViewport?.offsetTop || 0;
            const dialogTop = viewportTop + (viewportHeight / 2);
            const availableHeight = Math.max(280, viewportHeight - 24);
            popup.classList.add('workspace-mobile-open');
            popup.setAttribute('role', 'dialog');
            popup.setAttribute('aria-modal', 'true');
            popup.setAttribute('aria-label', 'Pilih rentang tanggal');
            document.body.classList.add('workspace-date-range-dialog-open');
            document.documentElement.classList.add('workspace-date-range-dialog-open');
            popup.style.position = 'fixed';
            popup.style.left = `${viewportLeft + (viewportWidth / 2)}px`;
            popup.style.top = `${dialogTop}px`;
            popup.style.maxHeight = `${Math.max(280, Math.min(availableHeight, viewportHeight * 0.82, 700))}px`;
            popup.style.maxWidth = `${Math.max(280, viewportWidth - 24)}px`;
        };
        const refreshOpenMobileDateRangePicker = () => window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
            if (!pickerInstance.isShowing) return;
            if (isMobileDateRange()) {
                // Render the calendar through the picker API. Adding only the CSS
                // class can leave the calendar region empty on the first mobile
                // open (notably Safari/iOS and slower Android devices).
                pickerInstance.showCalendars();
                pickerInstance.updateView();
            }
            positionMobileDateRangePicker();
            // Safari iOS can apply the picker's default popover placement after its first show event.
            // Re-measure once that layout pass settles so the first opening matches later openings.
            window.setTimeout(() => {
                if (!pickerInstance.isShowing || !isMobileDateRange()) return;
                pickerInstance.container[0].getBoundingClientRect();
                positionMobileDateRangePicker();
            }, 80);
        }));
        input.addEventListener('apply.daterangepicker', (event) => {
            const appliedPicker = event.detail;
            if (!appliedPicker?.startDate || !appliedPicker?.endDate) return;
            updatePendingRange(appliedPicker);
            if (!isMobileDateRange()) form.requestSubmit();
        });
        input.addEventListener('show.daterangepicker', () => {
            input.setAttribute('aria-expanded', 'true');
            positionMobileDateRangePicker();
            refreshOpenMobileDateRangePicker();
        });
        input.addEventListener('click', refreshOpenMobileDateRangePicker);
        document.addEventListener('pointerdown', (event) => {
            if (!isMobileDateRange() || !pickerInstance.isShowing || picker.contains(event.target) || pickerInstance.container[0].contains(event.target)) return;
            pickerInstance.clickCancel();
        }, true);
        input.addEventListener('showCalendar.daterangepicker', (event) => {
            updatePendingRange(event.detail);
            if (isMobileDateRange()) window.requestAnimationFrame(positionMobileDateRangePicker);
        });
        input.addEventListener('selectEnd.daterangepicker', (event) => updatePendingRange(event.detail));
        input.addEventListener('cancel.daterangepicker', (event) => updatePendingRange(event.detail));
        input.addEventListener('hide.daterangepicker', () => {
            input.setAttribute('aria-expanded', 'false');
            pickerInstance.container.removeClass('workspace-mobile-open');
            pickerInstance.container[0].removeAttribute('role');
            pickerInstance.container[0].removeAttribute('aria-modal');
            pickerInstance.container[0].removeAttribute('aria-label');
            document.body.classList.remove('workspace-date-range-dialog-open');
            document.documentElement.classList.remove('workspace-date-range-dialog-open');
        });
        window.addEventListener('resize', positionMobileDateRangePicker);
        window.visualViewport?.addEventListener('resize', positionMobileDateRangePicker);
        picker.addEventListener('workspace:sync-date-range', () => {
            const start = workspaceDateFromIso(startField.value), end = workspaceDateFromIso(endField.value);
            if (!start || !end) {
                input.value = '';
                picker.dataset.period = periodField.value || 'custom'; picker.dataset.start = startField.value || ''; picker.dataset.end = endField.value || '';
                return;
            }
            pickerInstance.setStartDate(start); pickerInstance.setEndDate(end);
            input.value = `${workspaceDateLabel(startField.value)} - ${workspaceDateLabel(endField.value)}`;
            picker.dataset.period = periodField.value || 'month'; picker.dataset.start = startField.value; picker.dataset.end = endField.value;
        });
    });

    document.querySelectorAll('[data-workspace-ajax-table]').forEach((tableRoot) => {
        const filter = tableRoot.querySelector('[data-workspace-ajax-filter]') || (tableRoot.matches('[data-workspace-ajax-filter]') ? tableRoot : null);
        const container = tableRoot.querySelector('[data-workspace-ajax-table-container]') || document.querySelector(`[data-workspace-ajax-table-container][data-table-owner="${tableRoot.dataset.tableKey || ''}"]`) || (tableRoot.dataset.tableKey === 'leave-requests' ? document.querySelector('.workspace-leave-request-table')?.closest('.card') : null) || (tableRoot.dataset.tableKey === 'hris-claims' ? document.querySelector('.workspace-claim-list-filter + .card') : null);
        const error = tableRoot.querySelector('[data-workspace-ajax-error]');
        let loadingStatus = tableRoot.querySelector('[data-workspace-ajax-loading]');
        if (!filter || !container) return;
        if (tableRoot.dataset.tableKey === 'numbering-rules') {
            const table = container.querySelector('table');
            if (table) {
                table.classList.add('workspace-data-table', 'numbering-rules-table');
                table.querySelectorAll('thead th a[href]').forEach((link) => { link.classList.add('workspace-sort-link'); link.dataset.workspaceAjaxSort = ''; });
                const labels = [...table.querySelectorAll('thead th')].map((cell) => cell.textContent.trim());
                table.querySelectorAll('tbody tr').forEach((row) => {
                    if (row.cells.length !== labels.length) return;
                    row.dataset.numberingRuleRow = '';
                    [...row.cells].forEach((cell, index) => { cell.dataset.label = labels[index]; });
                    const actionCell = row.cells[labels.length - 1];
                    const existingForm = actionCell.querySelector('form');
                    const existingLink = actionCell.querySelector('a');
                    if (!existingForm && !existingLink || actionCell.querySelector('[data-workspace-table-action-toggle]')) return;
                    const wrapper = document.createElement('div'); wrapper.className = 'workspace-table-action';
                    const id = `numbering-rule-actions-${row.rowIndex}`;
                    const toggle = document.createElement('button'); toggle.type = 'button'; toggle.className = 'btn workspace-table-action-toggle'; toggle.dataset.workspaceTableActionToggle = ''; toggle.dataset.menuId = id; toggle.setAttribute('aria-controls', id); toggle.setAttribute('aria-haspopup', 'true'); toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', 'Aksi aturan penomoran');
                    toggle.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';
                    const menu = document.createElement('div'); menu.id = id; menu.className = 'dropdown-menu dropdown-menu-end workspace-table-action-menu'; menu.setAttribute('role', 'menu'); menu.hidden = true;
                    if (existingLink) { existingLink.className = 'dropdown-item'; existingLink.setAttribute('role', 'menuitem'); menu.append(existingLink); }
                    if (existingForm) { existingForm.className = 'm-0'; const button = existingForm.querySelector('button'); if (button) { button.className = 'dropdown-item'; button.type = 'submit'; button.setAttribute('role', 'menuitem'); } menu.append(existingForm); }
                    wrapper.append(toggle, menu); actionCell.replaceChildren(wrapper);
                });
            }
        }
        let prepareLeaveRequestView = () => {};
        if (tableRoot.dataset.tableKey === 'leave-requests') {
            container.dataset.workspaceAjaxTableContainer = '';
            container.dataset.tableOwner = 'leave-requests';
            container.dataset.approvalsLayout = 'table';
            container.classList.remove('card', 'border-0', 'shadow-sm');
            container.classList.add('workspace-table-card', 'leave-request-table-card');
            const ensureToolbar = () => {
                if (!container.querySelector('[data-workspace-table-view-root]')) {
                    const toolbar = document.createElement('div');
                    toolbar.className = 'workspace-table-view-toggle';
                    toolbar.dataset.workspaceTableViewRoot = '';
                    toolbar.dataset.workspaceTableViewStorage = 'workspace.hris.leave-requests.layout';
                    toolbar.setAttribute('role', 'group');
                    toolbar.setAttribute('aria-label', 'Pilihan tampilan daftar cuti dan sakit');
                    toolbar.innerHTML = '<span>Tampilan</span><button type="button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-table-view="card" aria-pressed="false">Kartu</button>';
                    container.prepend(toolbar);
                }
                container.querySelector('.workspace-leave-request-table')?.classList.add('workspace-data-table');
                container.querySelector('.card-footer')?.classList.remove('card-footer', 'bg-white');
                applyWorkspaceTableView(container);
            };
            prepareLeaveRequestView = () => {
                ensureToolbar();
                window.workspaceDecorateLeaveRequestTable?.(container);
            };
            prepareLeaveRequestView();
        }
        if (tableRoot.dataset.tableKey === 'hris-claims') {
            container.dataset.workspaceAjaxTableContainer = '';
            container.dataset.tableOwner = 'hris-claims';
            container.classList.add('workspace-table-card');
            container.querySelector('table')?.classList.add('workspace-data-table');
        }
        if (tableRoot.dataset.tableKey === 'hris-approvals') {
            container.classList.add('workspace-table-card');
            container.querySelector('table')?.classList.add('workspace-data-table');
        }
        if (!loadingStatus) {
            loadingStatus = document.createElement('div');
            loadingStatus.className = 'workspace-ajax-table-loading-overlay';
            loadingStatus.dataset.workspaceAjaxLoading = '';
            loadingStatus.setAttribute('role', 'status');
            loadingStatus.setAttribute('aria-live', 'polite');
            loadingStatus.hidden = true;
            const loadingLogo = document.createElement('img');
            loadingLogo.className = 'workspace-content-loading-logo';
            loadingLogo.alt = '';
            loadingLogo.width = 32;
            loadingLogo.height = 32;
            loadingLogo.src = document.body.dataset.workspaceLoadingLogo || '';
            loadingLogo.hidden = !loadingLogo.src;
            const loadingSpinner = document.createElement('span');
            loadingSpinner.className = 'workspace-content-loading-spinner';
            loadingSpinner.setAttribute('aria-hidden', 'true');
            loadingSpinner.append(loadingLogo);
            const loadingText = document.createElement('span');
            loadingText.textContent = 'Memuat data tabel…';
            loadingStatus.replaceChildren(loadingSpinner, loadingText);
            container.classList.add('workspace-ajax-table-loading-host');
            container.append(loadingStatus);
        }
        let requestController;
        const clientMode = tableRoot.hasAttribute('data-workspace-client-table');
        const syncOvertimeSortHeaders = (target = window.location.href) => {
            if (tableRoot.dataset.tableKey !== 'hris-overtime') return;
            const url = new URL(target, window.location.origin);
            container.classList.add('workspace-table-card', 'workspace-table-card--overtime');
            const legacyCard = container.querySelector(':scope > .card');
            legacyCard?.classList.remove('card', 'border-0', 'shadow-sm');
            const table = container.querySelector('table');
            table?.classList.add('workspace-data-table');
            container.querySelectorAll('[data-overtime-index-toggle]').forEach((toggle) => {
                const menu = document.getElementById(toggle.dataset.menuId);
                toggle.dataset.workspaceTableActionToggle = '';
                toggle.classList.remove('overtime-action-toggle');
                toggle.classList.add('workspace-table-action-toggle');
                toggle.removeAttribute('data-overtime-index-toggle');
                if (menu) {
                    menu.classList.remove('overtime-action-menu');
                    menu.classList.add('workspace-table-action-menu');
                    menu.querySelector('.overtime-action-menu-heading')?.remove();
                    menu.querySelectorAll('small').forEach((description) => description.remove());
                }
                toggle.querySelector('svg')?.setAttribute('aria-hidden', 'true');
            });
            const sortableColumns = new Map([
                ['Nomor', 'request_number'],
                ['Realisasi', 'work_date'],
                ['Total durasi', 'duration_minutes'],
                ['Status', 'status'],
            ]);
            container.querySelectorAll('thead th').forEach((header) => {
                const column = sortableColumns.get(header.textContent.trim());
                if (!column) return;
                const active = url.searchParams.get('sort') === column;
                const direction = active && url.searchParams.get('direction') === 'asc' ? 'desc' : 'asc';
                const sortUrl = new URL(url);
                sortUrl.searchParams.set('sort', column);
                sortUrl.searchParams.set('direction', direction);
                sortUrl.searchParams.set('page', '1');
                const link = document.createElement('a');
                link.className = `workspace-sort-link${active ? ' active' : ''}`;
                link.href = `${sortUrl.pathname}${sortUrl.search}`;
                link.textContent = header.textContent.trim();
                const indicator = document.createElement('span');
                indicator.setAttribute('aria-hidden', 'true');
                indicator.textContent = active ? (url.searchParams.get('direction') === 'asc' ? ' ↑' : ' ↓') : ' ↕';
                link.append(indicator);
                header.replaceChildren(link);
            });
        };
        const syncClientFilter = (url) => {
            if (!clientMode) return;
            filter.querySelectorAll('[name]').forEach((field) => {
                const values = url.searchParams.getAll(field.name);
                if (field.type === 'checkbox' || field.type === 'radio') field.checked = values.includes(field.value);
                else if (field.type !== 'file') field.value = values[0] || '';
            });
        };
        const renderClientTable = (target = window.location.href) => {
            if (!clientMode) return;
            const url = new URL(target, window.location.origin);
            const kind = tableRoot.dataset.tableKey || 'eligible';
            const key = kind === 'recorded' ? 'recorded' : 'eligible';
            if (!url.searchParams.has(`${key}_sort`)) url.searchParams.set(`${key}_sort`, 'work_date');
            if (!url.searchParams.has(`${key}_direction`)) url.searchParams.set(`${key}_direction`, 'asc');
            if (!url.searchParams.has('limit')) url.searchParams.set('limit', '10');
            if (!url.searchParams.has(tableRoot.dataset.pageParam || `${key}_page`)) url.searchParams.set(tableRoot.dataset.pageParam || `${key}_page`, '1');
            syncClientFilter(url);
            const table = container.querySelector('table');
            const body = table?.tBodies[0];
            const items = body ? [...body.rows]
                .filter((row) => row.cells.length > 1 && !row.classList.contains('collapse') && (kind === 'recorded'
                    ? true
                    : row.querySelector('[data-bs-target]')))
                .map((row) => {
                    const targetSelector = row.querySelector('[data-bs-target]')?.getAttribute('data-bs-target');
                    return { row, detail: targetSelector ? container.querySelector(targetSelector) : null };
                }) : [];
            const search = (filter.querySelector(`[name="${key}_q"]`)?.value || '').trim().toLocaleLowerCase();
            const sort = filter.querySelector(`[name="${key}_sort"]`)?.value || 'work_date';
            const direction = filter.querySelector(`[name="${key}_direction"]`)?.value || 'asc';
            const pageSize = Number(filter.querySelector('[name="limit"]')?.value || 10);
            const pageParam = tableRoot.dataset.pageParam || `${key}_page`;
            const cellIndex = kind === 'recorded'
                ? ({ work_date: 2, duration_minutes: 3, recorded_at: 4 }[sort] ?? 2)
                : ({ employee: 1, request_number: 2, work_date: 3, hr_approved_at: 4, duration_minutes: 5 }[sort] ?? 3);
            const valueFor = (item) => (item.row.cells[cellIndex]?.innerText || '').replace(/\s+/g, ' ').trim();
            const sortableValue = (value) => {
                const date = value.match(/(\d{1,2})\/(\d{1,2})\/(\d{4})/);
                if (date) return `${date[3]}-${date[2].padStart(2, '0')}-${date[1].padStart(2, '0')} ${value.slice(date.index + date[0].length)}`;
                const duration = value.match(/(?:(\d+)j)?\s*(?:(\d+)m)?/);
                if (duration && (duration[1] || duration[2])) return Number(duration[1] || 0) * 60 + Number(duration[2] || 0);
                return value.toLocaleLowerCase();
            };
            const matches = items.filter((item) => !search || `${item.row.textContent} ${item.detail?.textContent || ''}`.replace(/\s+/g, ' ').toLocaleLowerCase().includes(search));
            matches.sort((left, right) => {
                const a = sortableValue(valueFor(left));
                const b = sortableValue(valueFor(right));
                const comparison = typeof a === 'number' && typeof b === 'number' ? a - b : String(a).localeCompare(String(b), 'id');
                return direction === 'desc' ? -comparison : comparison;
            });
            matches.forEach((item) => {
                body.append(item.row);
                if (item.detail) body.append(item.detail);
            });
            const requestedPage = Math.max(1, Number(url.searchParams.get(pageParam) || 1));
            const pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
            const currentPage = Math.min(requestedPage, pageCount);
            const first = matches.length ? (currentPage - 1) * pageSize : 0;
            const last = Math.min(first + pageSize, matches.length);
            matches.forEach((item, index) => {
                const visible = index >= first && index < last;
                item.row.hidden = !visible;
                if (item.detail) item.detail.hidden = !visible;
            });
            if (body) {
                const emptyRow = [...body.rows].find((row) => row.cells.length <= 1 && !row.classList.contains('collapse'));
                if (emptyRow) {
                    emptyRow.hidden = matches.length > 0;
                    if (emptyRow.cells[0]) emptyRow.cells[0].textContent = search ? 'Tidak ada data yang cocok dengan pencarian.' : (kind === 'recorded' ? 'Belum ada rincian yang dicatat pada periode ini.' : 'Tidak ada pengajuan lembur yang cocok untuk dicatat.');
                }
            }
            const summary = tableRoot.querySelector('[data-payroll-client-summary]');
            if (summary) summary.textContent = `Menampilkan ${matches.length ? first + 1 : 0}–${last} dari ${matches.length} ${kind === 'recorded' ? 'rincian' : 'pengajuan'}`;
            const pagination = tableRoot.querySelector('[data-payroll-client-pagination]');
            if (pagination) {
                const button = (label, page, disabled = false, active = false) => `<li class="page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}"><button type="button" class="page-link" data-payroll-client-page="${page}" ${disabled ? 'disabled' : ''}>${label}</button></li>`;
                const start = Math.max(1, Math.min(currentPage - 2, pageCount - 4));
                const end = Math.min(pageCount, start + 4);
                pagination.innerHTML = `<ul class="pagination pagination-sm mb-0">${button('‹', currentPage - 1, currentPage <= 1)}${Array.from({ length: end - start + 1 }, (_, index) => button(String(start + index), start + index, false, start + index === currentPage)).join('')}${button('›', currentPage + 1, currentPage >= pageCount)}</ul>`;
            }
            url.searchParams.set(pageParam, String(currentPage));
            url.searchParams.delete('partial');
            url.searchParams.delete('table');
            return url;
        };
        const applyClientUrl = (url, updateHistory = true, replaceHistory = false) => {
            if (!clientMode) return;
            const appliedUrl = renderClientTable(url);
            if (appliedUrl && (updateHistory || replaceHistory)) {
                const method = replaceHistory ? 'replaceState' : 'pushState';
                window.history[method]({}, '', appliedUrl.pathname + appliedUrl.search);
            }
        };
        let clientFilterTimer;
        const applyLocalFilters = (historyMode = 'push') => {
            const url = new URL(window.location.href);
            const formData = new FormData(filter);
            const names = new Set([...formData.keys()]);
            names.forEach((name) => url.searchParams.delete(name));
            for (const [name, value] of formData.entries()) {
                if (typeof value === 'string' && value !== '') url.searchParams.append(name, value);
            }
            url.searchParams.set(tableRoot.dataset.pageParam || 'page', '1');
            applyClientUrl(url, historyMode === 'push', historyMode === 'replace');
        };
        const updatePayrollMetrics = (payload) => {
            ['eligible', 'recorded'].forEach((kind) => {
                const count = document.querySelector(`[data-payroll-${kind}-count]`);
                const duration = document.querySelector(`[data-payroll-${kind}-duration]`);
                const minutes = Number(payload[`${kind}_minutes`]);
                if (count && payload[`${kind}_count`] !== undefined) count.textContent = payload[`${kind}_count`];
                if (duration && Number.isFinite(minutes)) duration.textContent = `${Math.floor(minutes / 60)}j ${minutes % 60}m`;
            });
        };

        const loadTable = async (target, updateHistory = true) => {
            const url = new URL(target, window.location.origin);
            if (tableRoot.dataset.tableKey === 'hris-claims') {
                ['from', 'to', 'limit', 'sort', 'direction'].forEach((name) => {
                    const field = filter.elements.namedItem(name);
                    if (!url.searchParams.has(name) && field?.value) url.searchParams.set(name, field.value);
                });
            }
            const displayUrl = new URL(url);
            displayUrl.searchParams.delete('partial');
            displayUrl.searchParams.delete('table');
            url.searchParams.set('table', tableRoot.dataset.tableParam || tableRoot.dataset.tableKey || 'eligible');
            url.searchParams.set('partial', '1');
            requestController?.abort();
            const currentRequest = new AbortController();
            requestController = currentRequest;
            closeWorkspaceTableAction();
            tableRoot.classList.add('is-loading');
            tableRoot.setAttribute('aria-busy', 'true');
            container.classList.add('is-loading');
            container.setAttribute('aria-busy', 'true');
            if (loadingStatus) loadingStatus.hidden = false;
            error?.classList.add('d-none');
            error?.classList.remove('alert-success');
            error?.classList.add('alert-danger');
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: currentRequest.signal });
                const payload = await response.json();
                if (requestController !== currentRequest) return;
                if (!response.ok || typeof payload.html !== 'string') throw new Error(payload.message || 'Daftar tidak dapat dimuat.');
                if (tableRoot.dataset.tableKey === 'hris-claims' && typeof payload.kpi_html === 'string') {
                    const kpiContainer = document.querySelector('#claim-list-reimbursement-kpis');
                    if (kpiContainer) kpiContainer.innerHTML = payload.kpi_html;
                }
                if (tableRoot.dataset.tableKey === 'hris-claim-summary') {
                    if (typeof payload.summary_kpi_html !== 'string') throw new Error('Ringkasan KPI klaim tidak dapat dimuat.');
                    const parsed = new DOMParser().parseFromString(payload.html, 'text/html');
                    const refreshedTable = parsed.querySelector('.claim-summary-table-container');
                    if (!refreshedTable) throw new Error('Tabel ringkasan klaim tidak dapat dimuat.');
                    payload.html = refreshedTable.innerHTML;
                    const kpiContainer = document.querySelector('#claim-summary-kpis');
                    if (kpiContainer) kpiContainer.innerHTML = payload.summary_kpi_html;
                }
                if (tableRoot.dataset.tableKey === 'leave-summary' && typeof payload.kpi_html === 'string') {
                    const parsed = new DOMParser().parseFromString(payload.kpi_html, 'text/html');
                    const refreshedKpi = parsed.querySelector('.leave-summary-kpi-panel');
                    const currentKpi = document.querySelector('.leave-summary-kpi-panel');
                    if (refreshedKpi && currentKpi) currentKpi.innerHTML = refreshedKpi.innerHTML;
                }
                if ((tableRoot.dataset.tableKey || '') === 'leave-requests') {
                    const parsed = new DOMParser().parseFromString(payload.html, 'text/html');
                    const refreshedTable = parsed.querySelector('[data-workspace-ajax-table-container][data-table-owner="leave-requests"]') || parsed.querySelector('.workspace-leave-request-table')?.closest('.card');
                    if (!refreshedTable) throw new Error('Tabel pengajuan tidak dapat dimuat.');
                    payload.html = refreshedTable.innerHTML;
                }
                if (tableRoot.dataset.tableKey === 'hris-overtime' && typeof payload.summary_html === 'string') {
                    const summaryPanel = document.querySelector('#overtime-summary-panel');
                    if (summaryPanel) summaryPanel.innerHTML = payload.summary_html;
                }
                if (tableRoot.dataset.tableKey === 'hris-overtime-summary' && typeof payload.summary_html === 'string') {
                    const summaryPanel = document.querySelector('#overtime-summary-panel');
                    if (summaryPanel) summaryPanel.innerHTML = payload.summary_html;
                }
                updatePayrollMetrics(payload);
                loadingStatus?.remove();
                container.innerHTML = payload.html;
                if (tableRoot.dataset.tableKey === 'email-queue') {
                    const resultCount = container.querySelector('.queue-result-count')?.textContent;
                    const resultTarget = tableRoot.querySelector('[data-email-queue-result-count]');
                    if (resultCount && resultTarget) resultTarget.textContent = resultCount;
                }
                applyWorkspaceTableView(container);
                if (tableRoot.dataset.tableKey === 'leave-requests') prepareLeaveRequestView();
                decorateMobilePagination(container);
                if (loadingStatus) container.append(loadingStatus);
                filter.querySelectorAll('[name]').forEach((field) => {
                    const values = displayUrl.searchParams.getAll(field.name);
                    if (tableRoot.dataset.tableKey === 'hris-claims' && field.name === 'types[]' && values.length === 0) {
                        values.push(...displayUrl.searchParams.getAll('type'));
                    }
                    if (field.type === 'checkbox' || field.type === 'radio') field.checked = values.includes(field.value);
                    else if (field instanceof HTMLSelectElement && field.multiple) [...field.options].forEach((option) => { option.selected = values.includes(option.value); });
                    else if (field.type !== 'file') field.value = values[0] || '';
                    if (field.hasAttribute('data-workspace-date-value')) field.dispatchEvent(new Event('change', { bubbles: true }));
                });
                filter.querySelector('[data-workspace-date-range]')?.dispatchEvent(new Event('workspace:sync-date-range'));
                filter.querySelectorAll('[data-searchable-dropdown]').forEach((wrapper) => {
                    const selectedItems = [...wrapper.querySelectorAll('[data-dropdown-item]:checked')];
                    const labels = selectedItems.map((item) => item.dataset.dropdownValue || item.closest('[data-dropdown-option]')?.querySelector('span')?.textContent.trim() || item.value);
                    const label = wrapper.querySelector('[data-dropdown-label]');
                    if (label) {
                        label.textContent = labels.length ? labels.join(', ') : (wrapper.dataset.dropdownEmptyLabel || 'Pilih dari daftar');
                        label.title = labels.join(', ');
                    }
                });
                if (tableRoot.dataset.tableKey === 'hris-overtime') {
                    const sortField = filter.querySelector('[name="sort"]');
                    const directionField = filter.querySelector('[name="direction"]');
                    if (sortField) sortField.value = displayUrl.searchParams.get('sort') || 'created_at';
                    if (directionField) directionField.value = displayUrl.searchParams.get('direction') || 'desc';
                }
                if (['numbering-rules', 'roles', 'users', 'announcements', 'integration', 'queue-jobs', 'email-queue', 'hris-employees', 'companies', 'vendors', 'hris-settings', 'hris-workflow', 'hris-expense-categories', 'audit-log', 'project-management-projects', 'project-management-tickets', 'project-management-notes', 'project-management-comments', 'project-management-statuses', 'project-management-priorities'].includes(tableRoot.dataset.tableKey)) {
                    const sortField = filter.querySelector('[name="sort"]');
                    const directionField = filter.querySelector('[name="direction"]');
                    if (sortField) sortField.value = displayUrl.searchParams.get('sort') || ({'numbering-rules':'company_id',announcements:'starts_at',integration:'created_at','queue-jobs':'queued_at','email-queue':'queued_at','hris-employees':'created_at',companies:'created_at',vendors:'created_at','hris-settings':'effective_from','hris-workflow':'company_id','hris-expense-categories':'sort_order','audit-log':'created_at','project-management-projects':'name','project-management-tickets':'name','project-management-notes':'title','project-management-comments':'created_at','project-management-statuses':'name','project-management-priorities':'name'}[tableRoot.dataset.tableKey] || 'name');
                    if (directionField) directionField.value = displayUrl.searchParams.get('direction') || (['announcements', 'integration', 'queue-jobs', 'email-queue', 'hris-employees', 'companies', 'vendors', 'hris-settings', 'audit-log'].includes(tableRoot.dataset.tableKey) ? 'desc' : 'asc');
                    if (tableRoot.dataset.tableKey === 'email-queue') {
                        const perPageField = filter.querySelector('[name="per_page"]');
                        if (perPageField) perPageField.value = displayUrl.searchParams.get('per_page') || '10';
                        const activeStatus = displayUrl.searchParams.get('status') || '';
                        tableRoot.querySelectorAll('.queue-kpi-card[data-workspace-ajax-filter-link]').forEach((card) => {
                            const cardStatus = [...card.classList].find((className) => className.startsWith('queue-kpi-') && !className.startsWith('queue-kpi-card'))?.replace('queue-kpi-', '') || '';
                            card.classList.toggle('is-selected', cardStatus === activeStatus);
                            const nextUrl = new URL(displayUrl);
                            if (activeStatus === cardStatus) nextUrl.searchParams.delete('status');
                            else nextUrl.searchParams.set('status', cardStatus);
                            nextUrl.searchParams.set('page', '1');
                            card.href = `${nextUrl.pathname}${nextUrl.search}`;
                        });
                    }
                    if (tableRoot.dataset.tableKey === 'companies') {
                        const limitField = filter.querySelector('[name="limit"]');
                        if (limitField) limitField.value = displayUrl.searchParams.get('limit') || '10';
                    }
                    if (tableRoot.dataset.tableKey === 'vendors') {
                        const limitField = filter.querySelector('[name="limit"]');
                        if (limitField) limitField.value = displayUrl.searchParams.get('limit') || '10';
                    }
                }
                if (tableRoot.dataset.tableKey === 'hris-payroll-periods') {
                    const sortField = filter.querySelector('[name="period_sort"]');
                    const directionField = filter.querySelector('[name="period_direction"]');
                    const pageField = filter.querySelector('[name="period_page"]');
                    const limitField = filter.querySelector('[name="limit"]');
                    if (sortField) sortField.value = displayUrl.searchParams.get('period_sort') || 'start_date';
                    if (directionField) directionField.value = displayUrl.searchParams.get('period_direction') || 'desc';
                    if (pageField) pageField.value = displayUrl.searchParams.get('period_page') || '1';
                    if (limitField) limitField.value = displayUrl.searchParams.get('limit') || '10';
                }
                if (clientMode) renderClientTable(displayUrl);
                syncOvertimeSortHeaders(displayUrl);
                if (updateHistory) window.history.pushState({}, '', displayUrl.pathname + displayUrl.search);
            } catch (loadError) {
                if (loadError.name !== 'AbortError' && error) {
                    error.textContent = loadError.message || 'Koneksi gagal. Periksa jaringan lalu coba kembali.';
                    error.classList.remove('d-none');
                }
            } finally {
                if (requestController === currentRequest) {
                    tableRoot.classList.remove('is-loading');
                    tableRoot.removeAttribute('aria-busy');
                    container.classList.remove('is-loading');
                    container.removeAttribute('aria-busy');
                    if (loadingStatus) loadingStatus.hidden = true;
                }
            }
        };

        syncOvertimeSortHeaders(window.location.href);

        filter.addEventListener('submit', (event) => {
            if (clientMode) {
                event.preventDefault();
                event.stopImmediatePropagation();
                applyLocalFilters();
                return;
            }
            event.preventDefault();
            const url = new URL(filter.action || window.location.href, window.location.origin);
            const formData = new FormData(filter);
            const names = new Set([...formData.keys()]);
            names.forEach((name) => url.searchParams.delete(name));
            for (const [name, value] of formData.entries()) {
                if (typeof value === 'string' && value !== '') url.searchParams.append(name, value);
            }
            const pageParam = tableRoot.dataset.pageParam || 'page';
            url.searchParams.set(pageParam, '1');
            loadTable(url);
        });
        filter.addEventListener('change', (event) => {
            if (clientMode || !['per_page', 'limit'].includes(event.target.name)) return;
            const url = new URL(window.location.href);
            url.searchParams.set(event.target.name, event.target.value || '10');
            url.searchParams.set(tableRoot.dataset.pageParam || 'page', '1');
            loadTable(url);
        });
        if (clientMode) {
            filter.querySelector('button[type="submit"]')?.addEventListener('click', (event) => {
                event.preventDefault();
                applyLocalFilters();
            });
            filter.addEventListener('input', (event) => {
                if (event.target.name !== `${tableRoot.dataset.tableKey}_q`) return;
                clearTimeout(clientFilterTimer);
                clientFilterTimer = setTimeout(() => applyLocalFilters('replace'), 180);
            });
            filter.addEventListener('change', (event) => {
                if (['limit', `${tableRoot.dataset.tableKey}_sort`, `${tableRoot.dataset.tableKey}_direction`].includes(event.target.name)) applyLocalFilters();
            });
        }

        tableRoot.addEventListener('click', (event) => {
            const reset = event.target.closest('[data-workspace-ajax-reset]');
            const sort = event.target.closest('[data-workspace-ajax-sort], .workspace-sort-link');
            const filterLink = event.target.closest('[data-workspace-ajax-filter-link]');
            const clientPage = event.target.closest('[data-payroll-client-page]');
            if (clientMode && (reset || sort || clientPage)) {
                event.preventDefault();
                event.stopImmediatePropagation();
                let url = new URL(reset ? reset.href : sort ? sort.href : window.location.href, window.location.origin);
                if (clientPage) url.searchParams.set(tableRoot.dataset.pageParam || 'page', clientPage.dataset.payrollClientPage);
                applyClientUrl(url);
                return;
            }
            const page = event.target.closest('[data-workspace-ajax-table-container] .pagination a[href]');
            const link = reset || sort || page || filterLink;
            if (!link) return;
            event.preventDefault();
            if (reset) {
                if (['roles', 'users', 'announcements', 'queue-jobs', 'email-queue', 'hris-employees', 'companies', 'vendors', 'hris-payroll-periods', 'hris-settings', 'hris-workflow', 'hris-expense-categories', 'audit-log', 'leave-requests', 'leave-summary', 'hris-overtime', 'hris-overtime-summary', 'hris-holidays', 'hris-claims', 'hris-claim-summary', 'hris-approvals', 'hris-my-approvals', 'hris-regions', 'numbering-rules'].includes(tableRoot.dataset.tableKey)) {
                    loadTable(reset.href);
                    return;
                }
                if (!tableRoot.dataset.tableKey || tableRoot.dataset.tableKey === 'integration') {
                    loadTable(reset.href);
                    return;
                }
                const resetUrl = new URL(window.location.href);
                const tableKey = tableRoot.dataset.tableKey;
                const fields = tableKey === 'recorded'
                    ? ['recorded_q', 'recorded_sort', 'recorded_direction', 'recorded_page']
                    : ['eligible_q', 'eligible_sort', 'eligible_direction', 'eligible_page'];
                fields.forEach((name) => resetUrl.searchParams.delete(name));
                resetUrl.searchParams.set(tableKey === 'recorded' ? 'recorded_sort' : 'eligible_sort', 'work_date');
                resetUrl.searchParams.set(tableKey === 'recorded' ? 'recorded_direction' : 'eligible_direction', 'asc');
                resetUrl.searchParams.set(tableKey === 'recorded' ? 'recorded_page' : 'eligible_page', '1');
                resetUrl.searchParams.set('limit', '10');
                resetUrl.searchParams.set('table', tableKey);
                loadTable(resetUrl);
                return;
            }
            loadTable(link.href);
        });
        if (tableRoot.dataset.tableKey === 'leave-requests') {
            document.addEventListener('click', (event) => {
                const page = event.target.closest('.card .pagination a[href]');
                const sortLink = event.target.closest('.workspace-sort-link');
                if (page && page.closest('.card')?.querySelector('.workspace-leave-request-table')) {
                    event.preventDefault();
                    loadTable(page.href);
                } else if (sortLink && document.querySelector('.workspace-leave-request-table')) {
                    event.preventDefault();
                    loadTable(sortLink.href);
                }
            });
        }
        if (tableRoot.dataset.tableKey === 'hris-overtime') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="hris-overtime"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="hris-overtime"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        if (tableRoot.dataset.tableKey === 'hris-overtime-summary') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="hris-overtime-summary"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="hris-overtime-summary"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        if (tableRoot.dataset.tableKey === 'hris-holidays') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="hris-holidays"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="hris-holidays"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        if (tableRoot.dataset.tableKey === 'hris-regions') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="hris-regions"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="hris-regions"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        if (tableRoot.dataset.tableKey === 'numbering-rules') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="numbering-rules"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="numbering-rules"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        if (tableRoot.dataset.tableKey === 'hris-claims') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="hris-claims"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="hris-claims"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        if (tableRoot.dataset.tableKey === 'hris-approvals') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="hris-approvals"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="hris-approvals"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        if (tableRoot.dataset.tableKey === 'leave-summary') {
            document.addEventListener('click', (event) => {
                const tableLink = event.target.closest('[data-workspace-ajax-table-container][data-table-owner="leave-summary"] .pagination a[href], [data-workspace-ajax-table-container][data-table-owner="leave-summary"] .workspace-sort-link');
                if (!tableLink) return;
                event.preventDefault();
                loadTable(tableLink.href);
            });
        }
        tableRoot.addEventListener('submit', async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-workspace-ajax-mutation') || event.defaultPrevented) return;
            event.preventDefault();
            if (form.dataset.ajaxConfirm && !window.confirm(form.dataset.ajaxConfirm)) return;
            requestController?.abort();
            tableRoot.classList.add('is-loading');
            tableRoot.setAttribute('aria-busy', 'true');
            if (loadingStatus) loadingStatus.hidden = false;
            error?.classList.add('d-none');
            try {
                const response = await fetch(new URL(form.getAttribute('action') || window.location.href, window.location.href), {
                    method: (form.getAttribute('method') || 'POST').toUpperCase(),
                    body: new FormData(form),
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const payload = await response.json();
                if (!response.ok) {
                    const validationMessages = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
                    throw new Error(validationMessages || payload.message || 'Perubahan tidak dapat disimpan.');
                }
                if (payload.redirect_url) {
                    if (typeof payload.message === 'string' && payload.message) {
                        try {
                            const destination = new URL(payload.redirect_url, window.location.href);
                            window.sessionStorage.setItem(workspaceMutationFeedbackKey, JSON.stringify({ path: destination.pathname, message: payload.message }));
                        } catch (_) {}
                    }
                    showLoading('Memuat halaman...');
                    window.location.assign(payload.redirect_url);
                    return;
                }
                updatePayrollMetrics(payload);
                const statusNotice = document.querySelector('[data-payroll-ajax-status]');
                if (statusNotice) {
                    statusNotice.textContent = payload.message || 'Perubahan berhasil disimpan.';
                    statusNotice.classList.remove('d-none');
                }
                const refreshUrl = new URL(window.location.href);
                refreshUrl.searchParams.delete('table');
                refreshUrl.searchParams.delete('partial');
                refreshUrl.searchParams.set('eligible_page', '1');
                refreshUrl.searchParams.set('recorded_page', '1');
                window.history.pushState({}, '', refreshUrl.pathname + refreshUrl.search);
                window.dispatchEvent(new CustomEvent('workspace:ajax-table-refresh', { detail: { url: refreshUrl.href } }));
            } catch (mutationError) {
                if (form.hasAttribute('data-claim-draft-delete')) {
                    showWorkspaceFeedback(mutationError.message || 'Draft reimbursement gagal dihapus.', 'danger');
                    return;
                }
                if (error) {
                    error.textContent = mutationError.message || 'Koneksi gagal. Periksa jaringan lalu coba kembali.';
                    error.classList.remove('d-none');
                }
            } finally {
                tableRoot.classList.remove('is-loading');
                tableRoot.removeAttribute('aria-busy');
                if (loadingStatus) loadingStatus.hidden = true;
            }
        });
        window.addEventListener('workspace:ajax-table-refresh', (event) => {
            if (event.detail?.url) loadTable(event.detail.url, false);
        });
        window.addEventListener('popstate', () => {
            if (window.location.pathname !== new URL(filter.action, window.location.origin).pathname) return;
            if (clientMode) renderClientTable(window.location.href);
            else loadTable(window.location.href, false);
        });
        if (clientMode) renderClientTable(window.location.href);
    });

    const companyIndex = document.querySelector('[data-company-index]');
    if (companyIndex) {
        const companySearch = companyIndex.querySelector('[data-company-search]');
        const companyTable = companyIndex.querySelector('table');
        const companyPagination = companyIndex.querySelector('[data-company-pagination]');
        let companyRequest;

        const loadCompanies = async (targetUrl, updateHistory = true) => {
            const url = new URL(targetUrl, window.location.origin);
            const displayUrl = new URL(url);
            displayUrl.searchParams.delete('partial');
            url.searchParams.set('partial', '1');
            companyRequest?.abort();
            companyRequest = new AbortController();
            companyIndex.classList.add('is-loading');

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: companyRequest.signal,
                });
                if (!response.ok) throw new Error('Gagal memuat daftar perusahaan.');
                const payload = await response.json();
                const head = companyTable?.querySelector('thead');
                const body = companyTable?.querySelector('tbody');
                if (head) head.outerHTML = payload.head;
                if (body) body.outerHTML = payload.body;
                if (companyPagination) companyPagination.innerHTML = payload.pagination;
                if (companySearch) {
                    ['q', 'entity_type', 'classification', 'status', 'limit'].forEach((name) => {
                        const field = companySearch.querySelector(`[name="${name}"]`);
                        if (field) field.value = displayUrl.searchParams.get(name) || (name === 'limit' ? '10' : '');
                    });
                    const selectedRoles = displayUrl.searchParams.getAll('roles[]');
                    companySearch.querySelectorAll('[name="roles[]"]').forEach((field) => { field.checked = selectedRoles.includes(field.value); });
                    companySearch.querySelectorAll('[data-searchable-dropdown]').forEach((dropdown) => dropdown.querySelector('[data-dropdown-item]')?.dispatchEvent(new Event('change')));
                }
                if (updateHistory) window.history.pushState({}, '', displayUrl.pathname + displayUrl.search);
            } catch (error) {
                if (error.name !== 'AbortError') console.error(error);
            } finally {
                companyIndex.classList.remove('is-loading');
                hideLoading();
            }
        };

        companySearch?.addEventListener('submit', (event) => {
            event.preventDefault();
            const url = new URL(window.location.href);
            url.searchParams.delete('page');
            const formData = new FormData(companySearch);
            ['q', 'entity_type', 'classification', 'status', 'limit'].forEach((name) => {
                const value = formData.get(name)?.toString().trim() || '';
                value ? url.searchParams.set(name, value) : url.searchParams.delete(name);
            });
            url.searchParams.delete('roles[]');
            formData.getAll('roles[]').forEach((role) => url.searchParams.append('roles[]', role.toString()));
            loadCompanies(url);
        });

        companyPagination?.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');
            if (!link) return;
            event.preventDefault();
            loadCompanies(link.href);
        });

        companyTable?.addEventListener('click', (event) => {
            const link = event.target.closest('[data-company-sort]');
            if (!link) return;
            event.preventDefault();
            loadCompanies(link.href);
        });

        window.addEventListener('popstate', () => loadCompanies(window.location.href, false));
    }

    confirmModalElement?.addEventListener('hidden.bs.modal', () => {
        if (pendingConfirmResolve) {
            const resolve = pendingConfirmResolve;
            pendingConfirmResolve = null;
            resolve(false);
        }
        pendingConfirmForm = null;
        pendingConfirmSubmitter = null;
    });

    const metadataEditor = document.querySelector('[data-metadata-editor]');
    if (metadataEditor) {
        const metadataList = metadataEditor.querySelector('[data-metadata-list]');
        const metadataEmpty = metadataEditor.querySelector('[data-metadata-empty]');
        const metadataJson = metadataEditor.querySelector('[data-metadata-json]');
        const metadataAdd = metadataEditor.querySelector('[data-metadata-add]');
        let draggedRow = null;

        const readMetadata = () => {
            try {
                const value = JSON.parse(metadataJson.value || '[]');
                if (Array.isArray(value)) return value;
                return Object.entries(value).map(([field_name, config]) => ({ field_name, ...(typeof config === 'object' ? config : { type: config }) }));
            } catch { return []; }
        };

        const syncMetadata = () => {
            const fields = [...metadataList.querySelectorAll('[data-metadata-row]')].map((row) => ({
                field_name: row.querySelector('[data-metadata-name]').value.trim(),
                type: row.querySelector('[data-metadata-type]').value,
                mandatory: row.querySelector('[data-metadata-required]').checked,
            })).filter((field) => field.field_name !== '');
            metadataJson.value = JSON.stringify(fields);
            metadataEmpty.hidden = metadataList.children.length > 0;
        };

        const createMetadataRow = (field = {}) => {
            const row = document.createElement('div');
            row.className = 'workspace-metadata-row';
            row.draggable = true;
            row.dataset.metadataRow = 'true';
            const types = [['string', 'Teks'], ['text', 'Teks panjang'], ['numeric', 'Angka'], ['numeric_decimal', 'Angka desimal'], ['date', 'Tanggal'], ['datetime', 'Tanggal & waktu'], ['boolean', 'Ya/Tidak'], ['currency', 'Mata uang (IDR)']];
            row.innerHTML = `<span class="workspace-metadata-drag" title="Tarik untuk mengurutkan" aria-label="Tarik untuk mengurutkan">⋮⋮</span><div class="workspace-metadata-row-field"><label>Nama field</label><input type="text" data-metadata-name placeholder="contoh: nomor_invoice"></div><div class="workspace-metadata-row-field"><label>Tipe input</label><select data-metadata-type>${types.map(([value, label]) => `<option value="${value}">${label}</option>`).join('')}</select></div><label class="workspace-metadata-required"><input type="checkbox" data-metadata-required> Wajib</label><button type="button" class="workspace-metadata-remove" data-metadata-remove aria-label="Hapus metadata">&times;</button>`;
            row.querySelector('[data-metadata-name]').value = field.field_name || '';
            row.querySelector('[data-metadata-type]').value = field.type || 'string';
            row.querySelector('[data-metadata-required]').checked = field.mandatory !== false;
            row.querySelectorAll('input, select').forEach((input) => input.addEventListener('input', syncMetadata));
            row.querySelector('[data-metadata-remove]').addEventListener('click', () => { row.remove(); syncMetadata(); });
            row.addEventListener('dragstart', (event) => { draggedRow = row; row.classList.add('is-dragging'); event.dataTransfer.effectAllowed = 'move'; });
            row.addEventListener('dragend', () => { row.classList.remove('is-dragging'); draggedRow = null; syncMetadata(); });
            row.addEventListener('dragover', (event) => {
                event.preventDefault();
                if (!draggedRow || draggedRow === row) return;
                const box = row.getBoundingClientRect();
                metadataList.insertBefore(draggedRow, event.clientY < box.top + box.height / 2 ? row : row.nextSibling);
            });
            return row;
        };

        readMetadata().forEach((field) => metadataList.append(createMetadataRow(field)));
        syncMetadata();
        metadataAdd.addEventListener('click', () => { const row = createMetadataRow(); metadataList.append(row); row.querySelector('[data-metadata-name]').focus(); syncMetadata(); });
        metadataEditor.closest('form')?.addEventListener('submit', syncMetadata);
    }

    document.querySelectorAll('[data-workspace-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = nextTheme;
            window.localStorage.setItem(themeStorageKey, nextTheme);
        });
    });

    document.querySelectorAll('[data-claim-image-viewer]').forEach((viewer) => {
        const frame = viewer.querySelector('iframe');
        const toolbar = viewer.querySelector('[data-claim-image-zoom-toolbar]');
        const levelLabel = viewer.querySelector('[data-claim-zoom-level]');
        if (!frame || !toolbar || !levelLabel) return;

        let image = null;
        let stage = null;
        let scale = 1;
        const applyScale = (nextScale) => {
            if (!image || !stage) return;
            if (!image.naturalWidth || !image.naturalHeight) return;
            scale = Math.min(4, Math.max(1, Math.round(nextScale * 100) / 100));
            levelLabel.textContent = `${Math.round(scale * 100)}%`;
            const document = frame.contentDocument;
            const viewportWidth = Math.max(1, frame.clientWidth - 24);
            const viewportHeight = Math.max(1, frame.clientHeight - 24);
            const fitScale = Math.min(viewportWidth / image.naturalWidth, viewportHeight / image.naturalHeight);
            const imageWidth = Math.max(1, Math.round(image.naturalWidth * fitScale * scale));
            const imageHeight = Math.max(1, Math.round(image.naturalHeight * fitScale * scale));

            if (!document?.body) return;
            document.body.style.margin = '0';
            document.body.style.overflow = 'auto';
            stage.style.display = 'grid';
            stage.style.placeItems = 'center';
            stage.style.width = `${Math.max(viewportWidth, imageWidth)}px`;
            stage.style.height = `${Math.max(viewportHeight, imageHeight)}px`;
            image.style.maxWidth = 'none';
            image.style.maxHeight = 'none';
            image.style.width = `${imageWidth}px`;
            image.style.height = `${imageHeight}px`;
            image.style.objectFit = 'fill';
        };
        const fitToViewport = () => { if (image) applyScale(scale); };

        const loadImageDocument = () => {
            try {
                image = frame.contentDocument?.querySelector('img') ?? null;
            } catch {
                image = null;
            }
            toolbar.hidden = !image;
            if (image) {
                stage = frame.contentDocument.createElement('div');
                stage.append(image);
                frame.contentDocument.body.replaceChildren(stage);
            } else {
                stage = null;
            }
            scale = 1;
            requestAnimationFrame(() => applyScale(1));
        };
        frame.addEventListener('load', loadImageDocument);
        try {
            if (frame.contentDocument?.readyState === 'complete') loadImageDocument();
        } catch {
            toolbar.hidden = true;
        }
        viewer.querySelector('[data-claim-zoom-in]')?.addEventListener('click', () => applyScale(scale + 0.25));
        viewer.querySelector('[data-claim-zoom-out]')?.addEventListener('click', () => applyScale(scale - 0.25));
        viewer.querySelector('[data-claim-zoom-reset]')?.addEventListener('click', () => applyScale(1));
        viewer.closest('.modal')?.addEventListener('shown.bs.modal', fitToViewport);
        window.addEventListener('resize', fitToViewport);
    });

    const appShell = document.querySelector('.workspace-app-shell');
    const sidebarToggle = document.querySelector('[data-workspace-sidebar-toggle]');
    const desktopQuery = window.matchMedia('(min-width: 992px)');

    const setSidebarState = (collapsed, persist = true) => {
        if (!appShell) return;
        appShell.classList.toggle('sidebar-collapsed', collapsed && desktopQuery.matches);
        if (sidebarToggle) {
            const label = collapsed ? 'Tampilkan sidebar' : 'Perkecil sidebar';
            sidebarToggle.setAttribute('aria-label', label);
            sidebarToggle.setAttribute('title', label);
        }
        if (persist) window.localStorage.setItem(sidebarStorageKey, collapsed ? '1' : '0');
    };

    if (appShell) {
        setSidebarState(window.localStorage.getItem(sidebarStorageKey) === '1', false);
        sidebarToggle?.addEventListener('click', () => {
            setSidebarState(!appShell.classList.contains('sidebar-collapsed'));
        });
        desktopQuery.addEventListener?.('change', () => {
            setSidebarState(window.localStorage.getItem(sidebarStorageKey) === '1', false);
        });
    }
});

// Register UI enhancement after delegated submit handlers so an enhancement
// initialization error cannot prevent AJAX mutations from being bound.
try {
    applyWorkspaceSpringButtonClass(document);
} catch (error) {
    console.error('Workspace UI enhancement initialization failed.', error);
}
new MutationObserver((records) => records.forEach(({ addedNodes }) => addedNodes.forEach((node) => {
    if (!(node instanceof Element)) return;
    try {
        applyWorkspaceSpringButtonClass(node);
    } catch (error) {
        console.error('Workspace UI enhancement update failed.', error);
    }
}))).observe(document.documentElement, { childList: true, subtree: true });

document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('[data-announcement-history]');
    if (!page) return;

    let requestController = null;
    const filter = () => page.querySelector('[data-announcement-history-filter]');
    const setFeedback = (message, type = 'success') => {
        const status = page.querySelector('[data-announcement-history-status]');
        const error = page.querySelector('[data-announcement-history-error]');
        if (error) {
            error.classList.add('d-none');
            error.textContent = '';
        }
        if (status) {
            status.classList.remove('d-none', 'alert-success', 'alert-danger');
            status.classList.add(type === 'error' ? 'alert-danger' : 'alert-success');
            status.textContent = message;
        }
    };
    const setError = (message) => {
        const error = page.querySelector('[data-announcement-history-error]');
        const status = page.querySelector('[data-announcement-history-status]');
        status?.classList.add('d-none');
        if (error) {
            error.textContent = message;
            error.classList.remove('d-none');
        }
    };
    const setLoading = (loading, message = 'Memuat riwayat...') => {
        page.classList.toggle('is-loading', loading);
        if (loading) page.setAttribute('aria-busy', 'true');
        else page.removeAttribute('aria-busy');
        const indicator = page.querySelector('[data-announcement-history-loading]');
        const label = page.querySelector('[data-announcement-history-loading-label]');
        if (indicator) indicator.classList.toggle('d-none', !loading);
        if (label && loading) label.textContent = message;
    };
    const cleanUrl = (value) => {
        const url = new URL(value, window.location.href);
        url.searchParams.delete('partial');
        return url;
    };
    const loadHistory = async (target, { push = false, message = '' } = {}) => {
        const displayUrl = cleanUrl(target);
        const requestUrl = new URL(displayUrl);
        requestUrl.searchParams.set('partial', '1');
        requestController?.abort();
        requestController = new AbortController();
        setLoading(true, 'Memuat riwayat...');
        try {
            const response = await fetch(requestUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: requestController.signal,
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.html) throw new Error(payload.message || 'Riwayat pengumuman gagal dimuat.');
            const parsed = new DOMParser().parseFromString(payload.html, 'text/html');
            const updatedPage = parsed.querySelector('[data-announcement-history]');
            if (!updatedPage) throw new Error('Tampilan riwayat yang diterima tidak lengkap.');
            page.innerHTML = updatedPage.innerHTML;
            if (push) window.history.pushState({}, '', `${displayUrl.pathname}${displayUrl.search}${displayUrl.hash}`);
            const requestedPerPage = displayUrl.searchParams.get('per_page');
            const perPageSelect = filter()?.elements.namedItem('per_page');
            if (requestedPerPage && perPageSelect) perPageSelect.value = requestedPerPage;
            if (message) setFeedback(message);
        } catch (error) {
            if (error.name !== 'AbortError') setError(error.message || 'Koneksi gagal. Silakan coba kembali.');
        } finally {
            setLoading(false);
        }
    };

    page.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.matches('[data-announcement-history-filter]')) {
            event.preventDefault();
            const url = cleanUrl(form.getAttribute('action') || window.location.href);
            const selected = new FormData(form).get('per_page');
            if (selected) url.searchParams.set('per_page', selected);
            url.searchParams.delete('page');
            loadHistory(url.href, { push: true });
            return;
        }
        if (!form.matches('.workspace-announcement-history-restore-form')) return;

        event.preventDefault();
        requestController?.abort();
        requestController = new AbortController();
        const button = form.querySelector('button[type="submit"]');
        const originalButtonHtml = button?.innerHTML;
        if (button) {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Memproses...</span>';
        }
        setLoading(true, 'Memproses pengumuman...');
        try {
            const response = await fetch(new URL(form.getAttribute('action') || window.location.href, window.location.href), {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: requestController.signal,
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const messages = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
                throw new Error(messages || payload.message || 'Pengumuman gagal ditampilkan kembali.');
            }
            await loadHistory(window.location.href, { message: payload.message || 'Pengumuman ditampilkan kembali.' });
        } catch (error) {
            if (error.name !== 'AbortError') setError(error.message || 'Koneksi gagal. Silakan coba kembali.');
        } finally {
            if (button && button.isConnected) {
                button.disabled = false;
                button.innerHTML = originalButtonHtml;
            }
            setLoading(false);
        }
    });

    page.addEventListener('click', (event) => {
        const link = event.target.closest('.workspace-announcement-history-list .pagination a[href]');
        if (!link || link.origin !== window.location.origin) return;
        event.preventDefault();
        loadHistory(link.href, { push: true });
    });

    window.addEventListener('popstate', () => {
        if (window.location.pathname === new URL(filter().action, window.location.origin).pathname) {
            loadHistory(window.location.href);
        }
    });
});
