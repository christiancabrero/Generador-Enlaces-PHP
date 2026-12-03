<?php

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

use App\Config\ExampleSites;

$presets = ExampleSites::all();
$presetsJson = json_encode($presets, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$phpVersion = htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#09090b">
    <title>Generador de Enlaces PHP 8.6</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <div class="ambient-glow" aria-hidden="true"></div>

    <header class="topbar">
        <div class="topbar-inner">
            <a href="./" class="brand">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong data-i18n="appTitle">Generador de Enlaces</strong>
                    <span class="php-badge">PHP <?= $phpVersion ?></span>
                </span>
            </a>

            <nav class="main-nav" role="tablist" aria-label="Navigation">
                <button type="button" class="nav-tab active" data-tab="generator" role="tab" aria-selected="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    <span data-i18n="tabGenerator">Generador</span>
                </button>
                <button type="button" class="nav-tab" data-tab="presets" role="tab" aria-selected="false">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    <span data-i18n="tabPresets">Sitios de ejemplo</span>
                    <span class="pill-count"><?= count($presets) ?></span>
                </button>
                <button type="button" class="nav-tab" data-tab="history" role="tab" aria-selected="false">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                    <span data-i18n="tabHistory">Historial SQLite</span>
                    <span class="pill-count" id="historyCountBadge">0</span>
                </button>
            </nav>

            <div class="topbar-actions">
                <div class="lang-switcher" role="group" aria-label="Language">
                    <button type="button" class="lang-btn active" data-lang="es">ES</button>
                    <button type="button" class="lang-btn" data-lang="en">EN</button>
                    <button type="button" class="lang-btn" data-lang="fr">FR</button>
                    <button type="button" class="lang-btn" data-lang="jp">日本語</button>
                    <button type="button" class="lang-btn" data-lang="cn">中文</button>
                </div>
                <button type="button" id="themeToggle" class="icon-btn" title="Toggle theme" aria-label="Toggle theme">
                    <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </button>
                <a href="https://github.com/christiancabrero/Generador-Enlaces-PHP" target="_blank" rel="noopener noreferrer" class="icon-btn" title="GitHub">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.57.1.78-.25.78-.55v-1.94c-3.2.7-3.87-1.54-3.87-1.54-.52-1.33-1.28-1.69-1.28-1.69-1.04-.71.08-.7.08-.7 1.15.08 1.76 1.18 1.76 1.18 1.03 1.76 2.69 1.25 3.35.96.1-.74.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.1 11.1 0 0 1 5.8 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.42-2.69 5.39-5.26 5.68.42.36.79 1.07.79 2.15v3.19c0 .31.21.66.79.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>
                </a>
            </div>
        </div>
    </header>

    <main class="container">
        <!-- TAB 1: GENERATOR -->
        <section id="tab-generator" class="tab-panel active" role="tabpanel">
            <div class="hero-strip">
                <div>
                    <h1 data-i18n="heroTitle">Indexador Concurrente de URLs y Query Strings</h1>
                    <p class="subtitle" data-i18n="heroSubtitle">Explora, extrae títulos y exporta enlaces numerados en tiempo real con PHP 8.6, curl_multi, Dom\HTMLDocument y SQLite.</p>
                </div>
                <div class="quick-presets" id="quickPresets"></div>
            </div>

            <div class="workspace-grid">
                <!-- Left Config Card -->
                <form id="scanForm" class="card config-card" novalidate>
                    <div class="card-header">
                        <h2 data-i18n="configTitle">Configuración del escaneo</h2>
                        <button type="button" id="openPresetsBtn" class="link-btn" data-i18n="browsePresets">Ver 20 ejemplos →</button>
                    </div>

                    <div class="field">
                        <label for="urlInput" data-i18n="labelUrl">Plantilla o prefijo URL</label>
                        <input
                            type="url"
                            id="urlInput"
                            name="url"
                            required
                            placeholder="https://news.ycombinator.com/item?id={id}"
                            value="https://news.ycombinator.com/item?id={id}"
                            autocomplete="off"
                        >
                        <div class="url-preview" id="urlPreview"></div>
                    </div>

                    <div class="grid-4">
                        <div class="field">
                            <label for="startInput" data-i18n="labelStart">Inicio</label>
                            <input type="number" id="startInput" name="start" value="1" required>
                        </div>
                        <div class="field">
                            <label for="endInput" data-i18n="labelEnd">Fin</label>
                            <input type="number" id="endInput" name="end" value="8" required>
                        </div>
                        <div class="field">
                            <label for="stepInput" data-i18n="labelStep">Paso</label>
                            <input type="number" id="stepInput" name="step" value="1" min="1" max="1000">
                        </div>
                        <div class="field">
                            <label for="paddingInput" data-i18n="labelPadding">Ceros</label>
                            <input type="number" id="paddingInput" name="padding" value="0" min="0" max="12">
                        </div>
                    </div>

                    <div class="field">
                        <label data-i18n="labelMode">Motor de extracción</label>
                        <div class="segmented" id="modeSegment">
                            <button type="button" class="seg-btn" data-mode="auto">Auto</button>
                            <button type="button" class="seg-btn active" data-mode="css">CSS</button>
                            <button type="button" class="seg-btn" data-mode="regex">Regex</button>
                            <button type="button" class="seg-btn" data-mode="json">JSON</button>
                        </div>
                        <input type="hidden" id="modeInput" name="mode" value="css">
                    </div>

                    <div class="field">
                        <label for="patternInput" data-i18n="labelPattern">Selector / Patrón / Campo JSON</label>
                        <input
                            type="text"
                            id="patternInput"
                            name="pattern"
                            value=".titleline > a"
                            placeholder=".titleline > a, h1, title"
                        >
                    </div>

                    <details class="advanced-box">
                        <summary data-i18n="advancedOptions">Opciones avanzadas (concurrencia, timeout, orden)</summary>
                        <div class="advanced-body">
                            <div class="grid-3">
                                <div class="field">
                                    <label for="concurrencyInput"><span data-i18n="labelConcurrency">Concurrencia</span>: <strong id="concurrencyVal">5</strong></label>
                                    <input type="range" id="concurrencyInput" name="concurrency" min="1" max="15" value="5">
                                </div>
                                <div class="field">
                                    <label for="timeoutInput" data-i18n="labelTimeout">Timeout (s)</label>
                                    <input type="number" id="timeoutInput" name="timeout" value="12" min="3" max="60">
                                </div>
                                <div class="field">
                                    <label for="delayInput" data-i18n="labelDelay">Pausa (ms)</label>
                                    <input type="number" id="delayInput" name="delay_ms" value="0" min="0" max="2000" step="50">
                                </div>
                            </div>
                            <div class="grid-2">
                                <div class="field">
                                    <label for="sortByInput" data-i18n="labelSortBy">Ordenar por</label>
                                    <select id="sortByInput" name="sort_by">
                                        <option value="index" data-i18n="sortIndex">Índice (#ID)</option>
                                        <option value="status" data-i18n="sortStatus">Código HTTP</option>
                                        <option value="title" data-i18n="sortTitle">Título (A-Z)</option>
                                        <option value="latency" data-i18n="sortLatency">Latencia (ms)</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="sortDirInput" data-i18n="labelSortDir">Dirección (SortDirection)</label>
                                    <select id="sortDirInput" name="sort_dir">
                                        <option value="asc" data-i18n="sortAsc">Ascendente</option>
                                        <option value="desc" data-i18n="sortDesc">Descendente</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </details>

                    <div class="toggles-row">
                        <label class="toggle">
                            <input type="checkbox" id="onlyOkInput" name="only_ok">
                            <span data-i18n="toggleOnlyOk">Solo HTTP 2xx</span>
                        </label>
                        <label class="toggle">
                            <input type="checkbox" id="saveSqliteInput" name="save_sqlite" checked>
                            <span data-i18n="toggleSqlite">Guardar en SQLite</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" id="scanBtn" class="btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                            <span data-i18n="btnGenerate">Generar enlaces</span>
                        </button>
                        <button type="button" id="stopBtn" class="btn-danger hidden">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="6" y="6" width="12" height="12"/></svg>
                            <span data-i18n="btnStop">Detener</span>
                        </button>
                    </div>
                </form>

                <!-- Right Live Results Card -->
                <div class="card results-card">
                    <div class="stats-grid">
                        <div class="stat-tile">
                            <span class="stat-label" data-i18n="statProcessed">Procesados</span>
                            <strong class="stat-value mono" id="statProcessed">0</strong>
                        </div>
                        <div class="stat-tile stat-ok">
                            <span class="stat-label" data-i18n="statOk">Válidos (2xx)</span>
                            <strong class="stat-value mono" id="statOk">0</strong>
                        </div>
                        <div class="stat-tile stat-err">
                            <span class="stat-label" data-i18n="statErrors">Errores</span>
                            <strong class="stat-value mono" id="statErrors">0</strong>
                        </div>
                        <div class="stat-tile">
                            <span class="stat-label" data-i18n="statTime">Duración</span>
                            <strong class="stat-value mono" id="statTime">0 ms</strong>
                        </div>
                    </div>

                    <div class="progress-wrap hidden" id="progressWrap">
                        <div class="progress-bar" id="progressBar"></div>
                    </div>

                    <div class="results-toolbar">
                        <div class="search-box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="search" id="filterSearch" data-i18n-placeholder="searchPlaceholder" placeholder="Filtrar por título o URL...">
                        </div>

                        <div class="status-pills" id="statusFilter">
                            <button type="button" class="chip active" data-filter="all" data-i18n="filterAll">Todos</button>
                            <button type="button" class="chip" data-filter="ok">2xx</button>
                            <button type="button" class="chip" data-filter="err" data-i18n="filterErr">Errores</button>
                        </div>

                        <div class="export-group">
                            <button type="button" class="btn-ghost" id="copyUrlsBtn" data-i18n="btnCopyUrls" disabled>Copiar URLs</button>
                            <button type="button" class="btn-ghost export-btn" data-format="html" disabled>HTML</button>
                            <button type="button" class="btn-ghost export-btn" data-format="json" disabled>JSON</button>
                            <button type="button" class="btn-ghost export-btn" data-format="csv" disabled>CSV</button>
                            <button type="button" class="btn-ghost export-btn" data-format="markdown" disabled>MD</button>
                        </div>
                    </div>

                    <div class="table-wrap" id="resultsWrap">
                        <div class="empty-state" id="emptyState">
                            <div class="empty-icon">
                                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            </div>
                            <h3 data-i18n="emptyTitle">Listo para indexar enlaces</h3>
                            <p data-i18n="emptySubtitle">Elige uno de los 12 sitios de ejemplo o escribe tu plantilla URL y pulsa Generar.</p>
                            <div class="empty-actions">
                                <button type="button" class="btn-secondary quick-run" data-preset="elhacker">▶ ElHacker.net</button>
                                <button type="button" class="btn-secondary quick-run" data-preset="debian-forums">▶ Debian Forums</button>
                                <button type="button" class="btn-secondary quick-run" data-preset="moddb">▶ ModDB</button>
                                <button type="button" class="btn-secondary quick-run" data-preset="github-gists">▶ GitHub Gists</button>
                            </div>
                        </div>

                        <table class="results-table hidden" id="resultsTable">
                            <thead>
                                <tr>
                                    <th class="col-id">#ID</th>
                                    <th class="col-status">HTTP</th>
                                    <th data-i18n="colResult">Título y Enlace</th>
                                    <th class="col-ms" data-i18n="colLatency">Latencia</th>
                                    <th class="col-act"></th>
                                </tr>
                            </thead>
                            <tbody id="resultsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: EXAMPLE SITES GALLERY -->
        <section id="tab-presets" class="tab-panel" role="tabpanel">
            <div class="section-header">
                <div>
                    <h2 data-i18n="presetsTitle">Galería de sitios de ejemplo</h2>
                    <p class="subtitle" data-i18n="presetsSubtitle">20 sitios públicos verificados: foros clásicos (?topic=, ?t=), portales de descargas, pastebins, query strings y APIs JSON.</p>
                </div>
                <div class="category-pills" id="categoryFilter">
                    <button type="button" class="chip active" data-cat="all" data-i18n="catAll">Todos (20)</button>
                    <button type="button" class="chip" data-cat="forum" data-i18n="catForum">Foros</button>
                    <button type="button" class="chip" data-cat="downloads" data-i18n="catDownloads">Descargas</button>
                    <button type="button" class="chip" data-cat="pastebin">Pastebin</button>
                    <button type="button" class="chip" data-cat="query">Query String</button>
                    <button type="button" class="chip" data-cat="api">Web / JSON</button>
                </div>
            </div>
            <div class="presets-grid" id="presetsGrid"></div>
        </section>

        <!-- TAB 3: SQLITE HISTORY -->
        <section id="tab-history" class="tab-panel" role="tabpanel">
            <div class="section-header">
                <div>
                    <h2 data-i18n="historyTitle">Historial guardado en SQLite</h2>
                    <p class="subtitle" data-i18n="historySubtitle">Persistencia nativa mediante PDO SQLite (data/enlaces.sqlite). Abre o re-exporta cualquier escaneo anterior.</p>
                </div>
                <div class="history-actions">
                    <button type="button" class="btn-secondary" id="refreshHistoryBtn" data-i18n="btnRefresh">Actualizar</button>
                    <button type="button" class="btn-ghost danger-text" id="clearHistoryBtn" data-i18n="btnClearAll">Vaciar historial</button>
                </div>
            </div>

            <div class="card history-card">
                <div id="historyEmpty" class="empty-state">
                    <h3 data-i18n="historyEmptyTitle">Sin escaneos guardados todavía</h3>
                    <p data-i18n="historyEmptySubtitle">Activa "Guardar en SQLite" y ejecuta un escaneo para verlo aquí.</p>
                </div>
                <div class="table-wrap">
                    <table class="results-table hidden" id="historyTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th data-i18n="colTemplate">Plantilla URL</th>
                                <th data-i18n="colRange">Rango</th>
                                <th>OK / Err</th>
                                <th data-i18n="colDuration">Duración</th>
                                <th data-i18n="colDate">Fecha</th>
                                <th data-i18n="colActions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="historyBody"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-inner">
            <span>Generador de Enlaces PHP v2.0 · PHP <?= $phpVersion ?> · Christian Cabrero</span>
            <span class="footer-tech">SSE · curl_multi · Dom\HTMLDocument · Uri\Rfc3986 · Time\Duration · SQLite</span>
        </div>
    </footer>

    <div id="toast" class="toast" role="status" aria-live="polite"></div>

    <script>
        window.__PRESETS__ = <?= $presetsJson ?: '[]' ?>;
    </script>
    <script src="assets/js/i18n.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
