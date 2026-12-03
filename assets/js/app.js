(() => {
    const presets = Array.isArray(window.__PRESETS__) ? window.__PRESETS__ : [];
    const i18n = window.__I18N__ || {};

    const state = {
        lang: localStorage.getItem('ge_lang') || 'es',
        theme: localStorage.getItem('ge_theme') || 'dark',
        results: [],
        meta: {},
        statusFilter: 'all',
        searchQuery: '',
        categoryFilter: 'all',
        eventSource: null,
        scanning: false,
    };

    const $ = (sel) => document.querySelector(sel);
    const $$ = (sel) => Array.from(document.querySelectorAll(sel));

    const el = {
        form: $('#scanForm'),
        url: $('#urlInput'),
        start: $('#startInput'),
        end: $('#endInput'),
        step: $('#stepInput'),
        padding: $('#paddingInput'),
        mode: $('#modeInput'),
        pattern: $('#patternInput'),
        concurrency: $('#concurrencyInput'),
        concurrencyVal: $('#concurrencyVal'),
        timeout: $('#timeoutInput'),
        delay: $('#delayInput'),
        sortBy: $('#sortByInput'),
        sortDir: $('#sortDirInput'),
        onlyOk: $('#onlyOkInput'),
        saveSqlite: $('#saveSqliteInput'),
        urlPreview: $('#urlPreview'),
        scanBtn: $('#scanBtn'),
        stopBtn: $('#stopBtn'),
        statProcessed: $('#statProcessed'),
        statOk: $('#statOk'),
        statErrors: $('#statErrors'),
        statTime: $('#statTime'),
        progressWrap: $('#progressWrap'),
        progressBar: $('#progressBar'),
        filterSearch: $('#filterSearch'),
        emptyState: $('#emptyState'),
        resultsTable: $('#resultsTable'),
        resultsBody: $('#resultsBody'),
        copyUrlsBtn: $('#copyUrlsBtn'),
        exportBtns: $$('.export-btn'),
        quickPresets: $('#quickPresets'),
        presetsGrid: $('#presetsGrid'),
        historyCountBadge: $('#historyCountBadge'),
        historyEmpty: $('#historyEmpty'),
        historyTable: $('#historyTable'),
        historyBody: $('#historyBody'),
        toast: $('#toast'),
    };

    const t = (key) => (i18n[state.lang] && i18n[state.lang][key]) || (i18n.es && i18n.es[key]) || key;

    const escapeHtml = (str) =>
        String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

    let toastTimer = null;
    function showToast(msg) {
        el.toast.textContent = msg;
        el.toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.toast.classList.remove('show'), 2600);
    }

    function applyTheme(theme) {
        state.theme = theme;
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('ge_theme', theme);
    }

    function applyLanguage(lang) {
        if (!i18n[lang]) lang = 'es';
        state.lang = lang;
        localStorage.setItem('ge_lang', lang);
        document.documentElement.lang = lang === 'jp' ? 'ja' : (lang === 'cn' ? 'zh-CN' : lang);

        $$('.lang-btn').forEach((btn) => btn.classList.toggle('active', btn.dataset.lang === lang));
        $$('[data-i18n]').forEach((node) => {
            const key = node.getAttribute('data-i18n');
            if (key) node.textContent = t(key);
        });
        $$('[data-i18n-placeholder]').forEach((node) => {
            const key = node.getAttribute('data-i18n-placeholder');
            if (key) node.setAttribute('placeholder', t(key));
        });

        renderPresetsGallery();
        renderResults();
        loadHistory();
    }

    function switchTab(tabName) {
        $$('.nav-tab').forEach((btn) => {
            const active = btn.dataset.tab === tabName;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        $$('.tab-panel').forEach((panel) => {
            panel.classList.toggle('active', panel.id === `tab-${tabName}`);
        });
        if (tabName === 'history') {
            loadHistory();
        }
    }

    function formatId(id, padWidth) {
        const str = String(id);
        return padWidth > 0 && id >= 0 ? str.padStart(padWidth, '0') : str;
    }

    function expandUrl(template, id, defaultPad) {
        const trimmed = (template || '').trim();
        if (!trimmed) return '';
        const match = trimmed.match(/\{id(?::0?(\d+))?\}/);
        if (match) {
            const width = match[1] ? Math.min(12, Math.max(0, parseInt(match[1], 10))) : defaultPad;
            return trimmed.replace(/\{id(?::0?\d+)?\}/g, formatId(id, width));
        }
        return trimmed + formatId(id, defaultPad);
    }

    function updateUrlPreview() {
        const tpl = el.url.value.trim();
        const start = parseInt(el.start.value, 10) || 0;
        const end = parseInt(el.end.value, 10) || 0;
        const step = Math.max(1, parseInt(el.step.value, 10) || 1);
        const pad = Math.max(0, parseInt(el.padding.value, 10) || 0);
        const lo = Math.min(start, end);
        const hi = Math.max(start, end);
        const count = Math.min(200, Math.floor((hi - lo) / step) + 1);
        const first = expandUrl(tpl, lo, pad);
        const last = expandUrl(tpl, lo + (count - 1) * step, pad);
        el.urlPreview.textContent = count > 1
            ? `${first}  →  ${last}  (${count} URLs)`
            : `${first}  (1 URL)`;
    }

    function updatePatternPlaceholder(mode) {
        const map = {
            auto: 'Auto (<title>, <h1>, JSON title/name)',
            css: '.titleline > a, h1, #ctitle, title',
            regex: '/<h3[^>]*>(.*?)<\\/h3>/is',
            json: 'title  |  name  |  data.title',
        };
        el.pattern.placeholder = map[mode] || '';
    }

    function setMode(mode) {
        el.mode.value = mode;
        $$('#modeSegment .seg-btn').forEach((b) => b.classList.toggle('active', b.dataset.mode === mode));
        updatePatternPlaceholder(mode);
    }

    function applyPreset(presetId, autoRun = false) {
        const preset = presets.find((p) => p.id === presetId);
        if (!preset) return;
        el.url.value = preset.url;
        el.start.value = preset.start;
        el.end.value = preset.end;
        el.step.value = preset.step;
        el.padding.value = preset.padding;
        setMode(preset.mode);
        el.pattern.value = preset.pattern;
        updateUrlPreview();
        switchTab('generator');
        showToast(`${t('toastLoaded')}: ${preset.name}`);
        if (autoRun) {
            startScan();
        }
    }

    function renderQuickPresets() {
        const featured = ['elhacker', 'debian-forums', 'moddb', 'github-gists', 'vim-scripts'];
        el.quickPresets.innerHTML = presets
            .filter((p) => featured.includes(p.id))
            .map(
                (p) => `
                <button type="button" class="quick-chip" data-preset="${escapeHtml(p.id)}">
                    <span>${escapeHtml(p.name)}</span>
                    <code>${escapeHtml(p.badge)}</code>
                </button>`
            )
            .join('');

        $$('.quick-chip').forEach((chip) => {
            chip.addEventListener('click', () => applyPreset(chip.dataset.preset, false));
        });
    }

    function renderPresetsGallery() {
        const list = state.categoryFilter === 'all'
            ? presets
            : presets.filter((p) => p.category === state.categoryFilter);

        el.presetsGrid.innerHTML = list
            .map((p) => {
                const desc = (p.descriptions && (p.descriptions[state.lang] || p.descriptions.es)) || '';
                return `
                <article class="preset-card">
                    <div class="preset-top">
                        <h3>${escapeHtml(p.name)}</h3>
                        <span class="preset-badge">${escapeHtml(p.badge)}</span>
                    </div>
                    <p class="preset-desc">${escapeHtml(desc)}</p>
                    <div class="preset-meta">
                        <div>${escapeHtml(p.url)}</div>
                        <div class="preset-meta-row">
                            <span>#${p.start} → #${p.end}</span>
                            <span>${escapeHtml(p.mode.toUpperCase())}: ${escapeHtml(p.pattern || 'auto')}</span>
                        </div>
                    </div>
                    <div class="preset-actions">
                        <button type="button" class="btn-secondary preset-load-btn" data-preset="${escapeHtml(p.id)}">${escapeHtml(t('presetLoad'))}</button>
                        <button type="button" class="btn-primary preset-run-btn" data-preset="${escapeHtml(p.id)}">▶ ${escapeHtml(t('presetRun'))}</button>
                    </div>
                </article>`;
            })
            .join('');

        $$('.preset-load-btn').forEach((btn) =>
            btn.addEventListener('click', () => applyPreset(btn.dataset.preset, false))
        );
        $$('.preset-run-btn').forEach((btn) =>
            btn.addEventListener('click', () => applyPreset(btn.dataset.preset, true))
        );
    }

    function updateStats(processed, total, elapsedMs = null) {
        const ok = state.results.filter((r) => r.ok).length;
        const err = state.results.length - ok;
        el.statProcessed.textContent = total ? `${processed} / ${total}` : String(state.results.length);
        el.statOk.textContent = String(ok);
        el.statErrors.textContent = String(err);
        if (elapsedMs !== null) {
            el.statTime.textContent = elapsedMs >= 1000
                ? `${(elapsedMs / 1000).toFixed(2)} s`
                : `${Math.round(elapsedMs)} ms`;
        }
    }

    function setExportsEnabled(enabled) {
        el.copyUrlsBtn.disabled = !enabled;
        el.exportBtns.forEach((b) => (b.disabled = !enabled));
    }

    function getFilteredResults() {
        const q = state.searchQuery.trim().toLowerCase();
        return state.results.filter((item) => {
            if (state.statusFilter === 'ok' && !item.ok) return false;
            if (state.statusFilter === 'err' && item.ok) return false;
            if (q) {
                const hay = `${item.index} ${item.title} ${item.snippet} ${item.url} ${item.status_code}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderResults() {
        const items = getFilteredResults();
        const hasAny = state.results.length > 0;
        el.emptyState.classList.toggle('hidden', hasAny);
        el.resultsTable.classList.toggle('hidden', !hasAny);
        setExportsEnabled(hasAny);

        if (!hasAny) {
            el.resultsBody.innerHTML = '';
            return;
        }

        el.resultsBody.innerHTML = items
            .map((item) => {
                const code = Number(item.status_code || 0);
                const badgeClass = item.ok ? 'ok' : code >= 300 && code < 400 ? 'warn' : 'err';
                const title = item.title ? escapeHtml(item.title) : `<span style="color:var(--text-dim)">${escapeHtml(t('noTitle'))}</span>`;
                const snippet = item.snippet ? `<div class="result-snippet">${escapeHtml(item.snippet)}</div>` : '';
                const errText = !item.ok && item.error ? `<div class="result-snippet" style="color:var(--err)">${escapeHtml(item.error)}</div>` : '';
                const safeUrl = escapeHtml(item.url);

                return `
                <tr>
                    <td class="col-id mono">#${escapeHtml(item.index)}</td>
                    <td class="col-status"><span class="status-badge ${badgeClass}">${code || 'ERR'}</span></td>
                    <td>
                        <span class="result-title">${title}</span>
                        ${snippet}
                        ${errText}
                        <a class="result-url" href="${safeUrl}" target="_blank" rel="noopener noreferrer">${safeUrl}</a>
                    </td>
                    <td class="col-ms mono">${Number(item.duration_ms || 0).toFixed(0)} ms</td>
                    <td class="col-act">
                        <button type="button" class="row-btn copy-one-btn" data-url="${safeUrl}" title="Copy">⧉</button>
                        <a class="row-btn" href="${safeUrl}" target="_blank" rel="noopener noreferrer" title="Open">↗</a>
                    </td>
                </tr>`;
            })
            .join('');

        $$('.copy-one-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                navigator.clipboard?.writeText(btn.dataset.url || '');
                showToast(t('toastCopied'));
            });
        });
    }

    function setScanning(active) {
        state.scanning = active;
        el.scanBtn.classList.toggle('hidden', active);
        el.stopBtn.classList.toggle('hidden', !active);
        el.progressWrap.classList.toggle('hidden', !active);
        if (!active) {
            el.progressBar.style.width = '0%';
        }
    }

    function stopScan(notify = true) {
        if (state.eventSource) {
            state.eventSource.close();
            state.eventSource = null;
        }
        if (state.scanning) {
            setScanning(false);
            if (notify) showToast(t('toastStopped'));
        }
    }

    function startScan() {
        stopScan(false);

        const params = new URLSearchParams({
            action: 'stream',
            url: el.url.value.trim(),
            start: el.start.value,
            end: el.end.value,
            step: el.step.value,
            padding: el.padding.value,
            mode: el.mode.value,
            pattern: el.pattern.value.trim(),
            concurrency: el.concurrency.value,
            timeout: el.timeout.value,
            delay_ms: el.delay.value,
            sort_by: el.sortBy.value,
            sort_dir: el.sortDir.value,
            only_ok: el.onlyOk.checked ? '1' : '0',
            save_sqlite: el.saveSqlite.checked ? '1' : '0',
        });

        state.results = [];
        state.meta = { url_template: el.url.value.trim() };
        renderResults();
        updateStats(0, 0, 0);
        setScanning(true);

        const startedAt = performance.now();
        const es = new EventSource(`api.php?${params.toString()}`);
        state.eventSource = es;

        es.addEventListener('start', (evt) => {
            const data = JSON.parse(evt.data);
            updateStats(0, data.total, 0);
        });

        es.addEventListener('item', (evt) => {
            const data = JSON.parse(evt.data);
            state.results.push(data.item);
            const pct = data.total > 0 ? Math.round((data.done / data.total) * 100) : 0;
            el.progressBar.style.width = `${pct}%`;
            updateStats(data.done, data.total, performance.now() - startedAt);
            renderResults();
        });

        es.addEventListener('progress', (evt) => {
            const data = JSON.parse(evt.data);
            const pct = data.total > 0 ? Math.round((data.done / data.total) * 100) : 0;
            el.progressBar.style.width = `${pct}%`;
            updateStats(data.done, data.total, performance.now() - startedAt);
        });

        es.addEventListener('done', (evt) => {
            const data = JSON.parse(evt.data);
            state.results = data.items || state.results;
            state.meta = data.meta || state.meta;
            updateStats(data.summary.total_requested, data.summary.total_requested, data.summary.elapsed_ms);
            renderResults();
            stopScan(false);
            showToast(`${t('toastDone')} (${data.summary.ok_count}/${data.summary.total_requested} OK)`);
            loadHistory();
        });

        es.addEventListener('error', (evt) => {
            let msg = 'Connection error';
            if (evt.data) {
                try {
                    msg = JSON.parse(evt.data).error || msg;
                } catch {}
            }
            stopScan(false);
            showToast(`Error: ${msg}`);
        });
    }

    async function downloadExport(format, scanId = null) {
        const body = scanId
            ? { format, scan_id: scanId }
            : { format, items: getFilteredResults(), meta: state.meta };

        const resp = await fetch('api.php?action=export', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        });
        if (!resp.ok) {
            showToast('Export error');
            return;
        }
        const blob = await resp.blob();
        const ext = format === 'markdown' ? 'md' : format;
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `enlaces_${Date.now()}.${ext}`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(a.href), 1000);
    }

    async function loadHistory() {
        try {
            const resp = await fetch('api.php?action=history');
            if (!resp.ok) return;
            const data = await resp.json();
            const scans = data.scans || [];
            el.historyCountBadge.textContent = String(scans.length);

            const hasScans = scans.length > 0;
            el.historyEmpty.classList.toggle('hidden', hasScans);
            el.historyTable.classList.toggle('hidden', !hasScans);

            el.historyBody.innerHTML = scans
                .map((s) => `
                    <tr>
                        <td class="mono">#${escapeHtml(s.id)}</td>
                        <td class="mono" style="word-break:break-all">${escapeHtml(s.url_template)}</td>
                        <td class="mono">${escapeHtml(s.start_index)}..${escapeHtml(s.end_index)}</td>
                        <td class="mono"><span style="color:var(--ok)">${escapeHtml(s.ok_count)}</span> / <span style="color:var(--err)">${escapeHtml(s.error_count)}</span></td>
                        <td class="mono">${Math.round(Number(s.elapsed_ms || 0))} ms</td>
                        <td class="mono" style="white-space:nowrap">${escapeHtml(s.created_at)}</td>
                        <td>
                            <div class="hist-btns">
                                <button type="button" class="btn-ghost hist-open" data-id="${escapeHtml(s.id)}">${escapeHtml(t('btnOpen'))}</button>
                                <button type="button" class="btn-ghost hist-exp" data-id="${escapeHtml(s.id)}" data-fmt="html">HTML</button>
                                <button type="button" class="btn-ghost hist-exp" data-id="${escapeHtml(s.id)}" data-fmt="json">JSON</button>
                                <button type="button" class="btn-ghost hist-exp" data-id="${escapeHtml(s.id)}" data-fmt="csv">CSV</button>
                                <button type="button" class="btn-ghost danger-text hist-del" data-id="${escapeHtml(s.id)}">✕</button>
                            </div>
                        </td>
                    </tr>`)
                .join('');

            $$('.hist-open').forEach((btn) =>
                btn.addEventListener('click', () => openSavedScan(Number(btn.dataset.id)))
            );
            $$('.hist-exp').forEach((btn) =>
                btn.addEventListener('click', () => downloadExport(btn.dataset.fmt, Number(btn.dataset.id)))
            );
            $$('.hist-del').forEach((btn) =>
                btn.addEventListener('click', () => deleteScan(Number(btn.dataset.id)))
            );
        } catch {}
    }

    async function openSavedScan(id) {
        const resp = await fetch(`api.php?action=history&id=${id}`);
        if (!resp.ok) return;
        const data = await resp.json();
        state.results = data.items || [];
        state.meta = data.scan || {};
        el.url.value = data.scan.url_template || '';
        el.start.value = data.scan.start_index ?? 1;
        el.end.value = data.scan.end_index ?? 10;
        el.step.value = data.scan.step ?? 1;
        setMode(data.scan.extraction_mode || 'auto');
        el.pattern.value = data.scan.pattern || '';
        updateUrlPreview();
        updateStats(data.scan.total_requested, data.scan.total_requested, data.scan.elapsed_ms);
        renderResults();
        switchTab('generator');
    }

    async function deleteScan(id) {
        await fetch('api.php?action=delete_scan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }),
        });
        showToast(t('toastDeleted'));
        loadHistory();
    }

    // Event bindings
    $$('.nav-tab').forEach((btn) => btn.addEventListener('click', () => switchTab(btn.dataset.tab)));
    $('#openPresetsBtn').addEventListener('click', () => switchTab('presets'));
    $$('.lang-btn').forEach((btn) => btn.addEventListener('click', () => applyLanguage(btn.dataset.lang)));
    $('#themeToggle').addEventListener('click', () => applyTheme(state.theme === 'dark' ? 'light' : 'dark'));

    $$('#modeSegment .seg-btn').forEach((btn) => btn.addEventListener('click', () => setMode(btn.dataset.mode)));
    ['input', 'change'].forEach((ev) => {
        [el.url, el.start, el.end, el.step, el.padding].forEach((input) =>
            input.addEventListener(ev, updateUrlPreview)
        );
    });
    el.concurrency.addEventListener('input', () => {
        el.concurrencyVal.textContent = el.concurrency.value;
    });

    el.form.addEventListener('submit', (e) => {
        e.preventDefault();
        startScan();
    });
    el.stopBtn.addEventListener('click', () => stopScan(true));

    $$('.quick-run').forEach((btn) =>
        btn.addEventListener('click', () => applyPreset(btn.dataset.preset, true))
    );

    el.filterSearch.addEventListener('input', () => {
        state.searchQuery = el.filterSearch.value;
        renderResults();
    });

    $$('#statusFilter .chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            state.statusFilter = chip.dataset.filter;
            $$('#statusFilter .chip').forEach((c) => c.classList.toggle('active', c === chip));
            renderResults();
        });
    });

    $$('#categoryFilter .chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            state.categoryFilter = chip.dataset.cat;
            $$('#categoryFilter .chip').forEach((c) => c.classList.toggle('active', c === chip));
            renderPresetsGallery();
        });
    });

    el.copyUrlsBtn.addEventListener('click', () => {
        const urls = getFilteredResults().map((r) => r.url).join('\n');
        if (!urls) return;
        navigator.clipboard?.writeText(urls);
        showToast(t('toastCopied'));
    });

    el.exportBtns.forEach((btn) => {
        btn.addEventListener('click', () => downloadExport(btn.dataset.format));
    });

    $('#refreshHistoryBtn').addEventListener('click', loadHistory);
    $('#clearHistoryBtn').addEventListener('click', async () => {
        if (!confirm(t('confirmClear'))) return;
        await fetch('api.php?action=delete_scan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ all: true }),
        });
        showToast(t('toastDeleted'));
        loadHistory();
    });

    // Init
    applyTheme(state.theme);
    renderQuickPresets();
    applyLanguage(state.lang);
    updatePatternPlaceholder(el.mode.value);
    updateUrlPreview();
})();
