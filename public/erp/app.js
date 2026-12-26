const sidebarButton = document.querySelector('[data-sidebar]');
const sidebarEl = document.getElementById('sidebar');
const mobileMq = window.matchMedia('(max-width: 760px)');
let sidebarBackdrop = null;

if (sidebarEl) {
    sidebarBackdrop = document.createElement('div');
    sidebarBackdrop.className = 'sidebar-backdrop';
    sidebarEl.insertAdjacentElement('afterend', sidebarBackdrop);
    sidebarBackdrop.addEventListener('click', () => {
        document.body.classList.remove('sidebar-open');
        sidebarButton?.setAttribute('aria-expanded', 'false');
    });
}

if (!mobileMq.matches && localStorage.getItem('erp_sidebar_collapsed') === '1') {
    document.body.classList.add('sidebar-collapsed');
    sidebarButton?.setAttribute('aria-expanded', 'false');
}

sidebarButton?.addEventListener('click', () => {
    if (mobileMq.matches) {
        const open = document.body.classList.toggle('sidebar-open');
        sidebarButton.setAttribute('aria-expanded', String(open));
    } else {
        const collapsed = document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('erp_sidebar_collapsed', collapsed ? '1' : '0');
        sidebarButton.setAttribute('aria-expanded', String(!collapsed));
    }
});

sidebarEl?.querySelectorAll('a.nav-link, .nav-collapse summary').forEach(item => {
    if (!item.title) {
        const txt = item.textContent.replace(/[▾\s]+/g, ' ').trim();
        if (txt) item.title = txt;
    }
});

sidebarEl?.querySelectorAll('.nav-collapse summary').forEach(sum => {
    sum.addEventListener('click', () => {
        if (!mobileMq.matches && document.body.classList.contains('sidebar-collapsed')) {
            document.body.classList.remove('sidebar-collapsed');
            localStorage.setItem('erp_sidebar_collapsed', '0');
            sidebarButton?.setAttribute('aria-expanded', 'true');
        }
    });
});

sidebarEl?.querySelectorAll('a.nav-link, a.nav-sublink').forEach(link => {
    link.addEventListener('click', () => {
        if (mobileMq.matches) {
            document.body.classList.remove('sidebar-open');
            sidebarButton?.setAttribute('aria-expanded', 'false');
        }
    });
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
        document.body.classList.remove('sidebar-open');
        sidebarButton?.setAttribute('aria-expanded', 'false');
    }
});

const menuSearch = document.querySelector('[data-menu-search]');
menuSearch?.addEventListener('input', () => {
    const query = menuSearch.value.trim().toLowerCase();
    document.querySelectorAll('.nav-group').forEach(group => {
        let matches = 0;
        group.querySelectorAll('.nav-link').forEach(link => {
            link.hidden = !link.textContent.toLowerCase().includes(query);
            if (!link.hidden) matches++;
        });
        group.hidden = matches === 0;
    });
    document.querySelectorAll('.nav-collapse').forEach(det => {
        const subs = [...det.querySelectorAll('.nav-sublink')];
        let subMatches = 0;
        subs.forEach(sub => {
            const ok = query === '' || sub.textContent.toLowerCase().includes(query);
            sub.hidden = !ok;
            if (ok) subMatches++;
        });
        const summaryMatch = det.querySelector('summary')?.textContent.toLowerCase().includes(query);
        det.hidden = query !== '' && !summaryMatch && subMatches === 0;
        if (query !== '' && subMatches > 0) det.open = true;
    });
});

const hubSearch = document.querySelector('[data-hub-search]');
const filters = [...document.querySelectorAll('[data-filter]')];
const tiles = [...document.querySelectorAll('[data-module]')];
let activeGroup = 'All';
function filterModules() {
    const query = hubSearch.value.trim().toLowerCase();
    tiles.forEach(tile => {
        tile.hidden = (activeGroup !== 'All' && tile.dataset.module !== activeGroup)
            || !tile.textContent.toLowerCase().includes(query);
    });
    document.querySelector('[data-no-modules]').hidden = tiles.some(tile => !tile.hidden);
}
hubSearch?.addEventListener('input', filterModules);
filters.forEach(button => button.addEventListener('click', () => {
    activeGroup = button.dataset.filter;
    filters.forEach(filter => filter.setAttribute('aria-pressed', String(filter === button)));
    filterModules();
}));

const school = document.querySelector('[data-school]');
function filterReferences() {
    document.querySelectorAll('[data-school-reference]').forEach(select => {
        [...select.options].filter(option => option.value).forEach(option => {
            option.hidden = option.dataset.schoolId !== school.value;
            option.disabled = option.hidden;
        });
        if (select.selectedOptions[0]?.disabled) select.value = '';
    });
}
if (school) {
    school.addEventListener('change', filterReferences);
    filterReferences();
}
document.querySelectorAll('[data-delete]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm('Delete this record?')) event.preventDefault();
}));


// Dropdown menus
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-dropdown-toggle]');
    const insideMenu = e.target.closest('[data-dropdown-menu]');
    if (insideMenu && !toggle) {
        return;
    }
    document.querySelectorAll('[data-dropdown-menu]').forEach(menu => {
        if (!toggle || menu.parentElement !== toggle.parentElement) menu.hidden = true;
    });
    if (toggle) {
        const menu = toggle.parentElement.querySelector('[data-dropdown-menu]');
        if (menu) {
            menu.hidden = !menu.hidden;
            if (!menu.hidden && toggle.closest('.table-wrap')) {
                const rect = toggle.getBoundingClientRect();
                menu.style.position = 'fixed';
                menu.style.top = `${Math.min(rect.bottom + 4, window.innerHeight - menu.offsetHeight - 12)}px`;
                menu.style.right = `${Math.max(12, window.innerWidth - rect.right)}px`;
                menu.style.left = 'auto';
                menu.style.zIndex = '999';
            }
        }
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('[data-dropdown-menu]').forEach(menu => {
            menu.hidden = true;
        });
    }
});

// Modals
document.addEventListener('click', (e) => {
    const openBtn = e.target.closest('[data-modal-open]');
    if (openBtn) {
        const target = document.getElementById(openBtn.dataset.modalOpen);
        if (target) target.hidden = false;
    }
    const closeBtn = e.target.closest('[data-modal-close]');
    if (closeBtn) {
        const modal = closeBtn.closest('[data-modal]');
        if (modal) modal.hidden = true;
    }
});

// Color swatches in Edit School
document.querySelectorAll('[data-swatch]').forEach(btn => {
    btn.addEventListener('click', () => {
        const form = btn.closest('form');
        if (!form) return;
        const map = { primary: btn.dataset.primary, secondary: btn.dataset.secondary, accent: btn.dataset.accent, danger: btn.dataset.danger };
        Object.entries(map).forEach(([k, v]) => {
            const input = form.querySelector(`[name="branding[${k}]"]`);
            if (input && v) input.value = v;
        });
    });
});

// Password visibility toggle on auth pages
document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
        const wrap = btn.closest('.auth-input-wrap');
        const input = wrap?.querySelector('input');
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.setAttribute('aria-pressed', String(show));
    });
});

// Universal DataTable Toolbar (Show N, Copy, CSV, Excel, PDF/Print, Columns toggle, Search)
document.querySelectorAll('[data-dt-toolbar]').forEach(bar => {
    const table = document.getElementById(bar.dataset.dtTable);
    if (!table) return;
    const tbody = table.querySelector('tbody');
    const headers = [...table.querySelectorAll('thead th')];
    const colMenu = bar.querySelector('[data-dt-columns]');
    const lengthSel = bar.querySelector('[data-dt-length]');
    const searchIn = bar.querySelector('[data-dt-search]');

    if (colMenu) {
        headers.forEach((th, idx) => {
            const label = th.innerText.trim() || `Col ${idx + 1}`;
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item';
            item.innerHTML = `<span>${label}</span><span style="margin-left:auto;color:#0284c7" data-chk>✓</span>`;
            item.addEventListener('click', () => {
                const hidden = th.style.display === 'none';
                th.style.display = hidden ? '' : 'none';
                table.querySelectorAll('tbody tr, tfoot tr').forEach(tr => {
                    if (tr.children[idx]) tr.children[idx].style.display = hidden ? '' : 'none';
                });
                item.querySelector('[data-chk]').textContent = hidden ? '✓' : '';
            });
            colMenu.appendChild(item);
        });
    }

    let currentPage = 1;
    const card = table.closest('.card') || table.parentElement;
    const hasServerPager = lengthSel?.hasAttribute('data-server-page-size');
    let dtFooter = null;
    if (!hasServerPager && card) {
        dtFooter = document.createElement('div');
        dtFooter.className = 'dt-footer';
        const wrap = table.closest('.table-wrap') || table;
        wrap.insertAdjacentElement('afterend', dtFooter);
    }

    function applyFilterAndLimit() {
        const q = (searchIn?.value || '').trim().toLowerCase();
        const limit = parseInt(lengthSel?.value || '25', 10);
        const allRows = [...(tbody?.querySelectorAll('tr') || [])].filter(
            tr => !tr.classList.contains('assign-group-detail-row') && !tr.querySelector('td.empty')
        );
        const matched = allRows.filter(tr => q === '' || tr.innerText.toLowerCase().includes(q));
        const total = matched.length;
        const totalPages = Math.max(1, Math.ceil(total / limit));
        if (currentPage > totalPages) currentPage = totalPages;
        const start = (currentPage - 1) * limit;
        const end = start + limit;
        const visibleSet = new Set(hasServerPager ? matched : matched.slice(start, end));

        allRows.forEach(tr => {
            const show = visibleSet.has(tr);
            tr.hidden = !show;
            if (!show && tr.dataset.studentId) {
                const det = document.getElementById('student-groups-' + tr.dataset.studentId);
                if (det) det.style.display = 'none';
            }
        });

        if (dtFooter) {
            const from = total === 0 ? 0 : start + 1;
            const to = Math.min(end, total);
            let btns = `<button type="button" class="page-pill${currentPage <= 1 ? ' disabled' : ''}" data-pg="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>‹</button>`;
            for (let p = 1; p <= totalPages; p++) {
                if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - currentPage) > 1) {
                    if (p === 3 || p === totalPages - 2) btns += `<span class="page-pill disabled">…</span>`;
                    continue;
                }
                btns += `<button type="button" class="page-pill${p === currentPage ? ' active' : ''}" data-pg="${p}">${p}</button>`;
            }
            btns += `<button type="button" class="page-pill${currentPage >= totalPages ? ' disabled' : ''}" data-pg="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>›</button>`;
            dtFooter.innerHTML = `<div>Showing ${from}–${to} of ${total}</div><div class="erp-pager-links">${btns}</div>`;
            dtFooter.querySelectorAll('button[data-pg]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const next = parseInt(btn.dataset.pg, 10);
                    if (next >= 1 && next <= totalPages) {
                        currentPage = next;
                        applyFilterAndLimit();
                    }
                });
            });
        }
    }
    searchIn?.addEventListener('input', () => { currentPage = 1; applyFilterAndLimit(); });
    lengthSel?.addEventListener('change', () => {
        if (hasServerPager) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', lengthSel.value);
            url.searchParams.delete('page');
            window.location.assign(url);
            return;
        }

        currentPage = 1;
        applyFilterAndLimit();
    });
    applyFilterAndLimit();

    function visibleData() {
        const rows = [...table.querySelectorAll('thead tr, tbody tr:not([hidden])')];
        return rows.map(tr => [...tr.children].filter(c => c.style.display !== 'none').map(c => c.innerText.replace(/\s+/g, ' ').trim()));
    }

    bar.querySelector('[data-dt-copy]')?.addEventListener('click', function () {
        const tsv = visibleData().map(r => r.join('\t')).join('\n');
        navigator.clipboard?.writeText(tsv);
        this.textContent = 'Copied!';
        setTimeout(() => this.textContent = 'Copy', 1500);
    });

    function downloadFile(content, mime, ext) {
        const blob = new Blob([content], { type: mime });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `${bar.dataset.dtTable || 'export'}.${ext}`;
        a.click();
    }

    bar.querySelector('[data-dt-csv]')?.addEventListener('click', () => {
        const csv = visibleData().map(r => r.map(v => `"${v.replace(/"/g, '""')}"`).join(',')).join('\n');
        downloadFile('\uFEFF' + csv, 'text/csv;charset=utf-8;', 'csv');
    });

    bar.querySelector('[data-dt-excel]')?.addEventListener('click', () => {
        const rows = visibleData().map(r => '<tr>' + r.map(v => `<td>${v}</td>`).join('') + '</tr>').join('');
        downloadFile(`<table>${rows}</table>`, 'application/vnd.ms-excel', 'xls');
    });

    bar.querySelector('[data-dt-pdf]')?.addEventListener('click', () => window.print());
    bar.querySelector('[data-dt-print]')?.addEventListener('click', () => window.print());
});


const feeReversalDialog = document.getElementById('fee-reversal-dialog');
if (feeReversalDialog) {
    const form = feeReversalDialog.querySelector('form');

    document.querySelectorAll('[data-fee-reversal]').forEach(button => {
        button.addEventListener('click', () => {
            form.reset();
            form.action = button.dataset.feeReversal;
            feeReversalDialog.showModal();
        });
    });

    feeReversalDialog.querySelector('[data-fee-reversal-cancel]')
        .addEventListener('click', () => feeReversalDialog.close());
}
