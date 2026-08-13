function uid() {
    if (crypto?.randomUUID) return crypto.randomUUID();
    return `card-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function clone(value) {
    return JSON.parse(JSON.stringify(value));
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');
}

function escapeAttr(value) {
    return escapeHtml(value).replaceAll("'", '&#39;');
}

function entityLabel(entityOptions, entityId) {
    const found = entityOptions.find((e) => e.entity_id === entityId);
    return found?.friendly_name || entityId;
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('ha-dashboard-studio');
    const dataEl = document.getElementById('ha-dashboard-studio-data');
    if (!root || !dataEl) return;

    const boot = JSON.parse(dataEl.textContent || '{}');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const endpoints = {
        preset: boot.presetUrl,
        draft: boot.draftUrl,
        publish: boot.publishUrl,
    };

    let documentState = clone(boot.document || {});
    const components = boot.components || [];
    const entityOptions = boot.entities || [];
    const presets = boot.presets || [];
    const themes = boot.themes || [];

    ensureTheme();

    let activeViewIndex = 0;
    let selectedCardId = null;
    let dragPayload = null;
    let leftTab = 'themes';

    const els = {
        status: document.querySelector('[data-studio-status]'),
        title: root.querySelector('[data-field="title"]'),
        urlPath: root.querySelector('[data-field="url_path"]'),
        views: root.querySelector('[data-views]'),
        cards: root.querySelector('[data-cards]'),
        inspector: root.querySelector('[data-inspector]'),
        components: root.querySelector('[data-components]'),
        presets: root.querySelector('[data-presets]'),
        themes: root.querySelector('[data-themes]'),
        colors: root.querySelector('[data-colors]'),
        leftTabs: root.querySelector('[data-left-tabs]'),
        leftThemes: root.querySelector('[data-pane="themes"]'),
        leftPresets: root.querySelector('[data-pane="presets"]'),
        leftComponents: root.querySelector('[data-pane="components"]'),
        themeName: root.querySelector('[data-theme-name]'),
        btnDraft: document.querySelector('[data-action="draft"]'),
        btnPublish: document.querySelector('[data-action="publish"]'),
        btnAddView: root.querySelector('[data-action="add-view"]'),
        btnResetColors: root.querySelector('[data-action="reset-colors"]'),
        canvas: root.querySelector('.ha-dash-canvas'),
    };

    function ensureTheme() {
        if (!documentState.theme || typeof documentState.theme !== 'object') {
            const first = themes[0];
            documentState.theme = first
                ? { id: first.id, name: first.name, mode: first.mode || 'dark', colors: clone(first.colors || {}), ui: clone(first.ui || {}) }
                : { id: 'custom', name: 'Custom', mode: 'dark', colors: {}, ui: {} };
        }
        const match = themes.find((t) => t.id === documentState.theme.id) || themes[0];
        if (!documentState.theme.colors) {
            documentState.theme.colors = clone(match?.colors || {});
        }
        if (!documentState.theme.ui) {
            documentState.theme.ui = clone(match?.ui || {});
        }
    }

    function setStatus(message, isError = false) {
        if (!els.status) return;
        els.status.textContent = message || '';
        els.status.classList.toggle('text-rose-300', isError);
        els.status.classList.toggle('text-emerald-300', !isError && !!message);
        els.status.classList.toggle('text-surface-400', !message);
    }

    function activeView() {
        if (!Array.isArray(documentState.views) || documentState.views.length === 0) {
            documentState.views = [{ id: 'home', title: 'Home', icon: 'mdi:home', cards: [] }];
        }
        if (activeViewIndex >= documentState.views.length) activeViewIndex = 0;
        return documentState.views[activeViewIndex];
    }

    function componentMeta(id) {
        return components.find((c) => c.id === id) || { id, name: id, description: '', defaults: {} };
    }

    function applyThemeCss() {
        const c = documentState.theme?.colors || {};
        const ui = documentState.theme?.ui || {};
        const map = {
            '--dash-bg0': c.bg0,
            '--dash-bg1': c.bg1,
            '--dash-accent': c.accent,
            '--dash-accent2': c.accent2,
            '--dash-text': c.text,
            '--dash-muted': c.muted,
            '--dash-card': c.card,
            '--dash-border': c.border,
            '--dash-glow': c.glow,
        };
        Object.entries(map).forEach(([key, value]) => {
            if (value) root.style.setProperty(key, value);
        });

        const font = {
            modern: '"Segoe UI", "Avenir Next", ui-sans-serif, system-ui, sans-serif',
            serif: '"Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif',
            mono: '"Cascadia Mono", "JetBrains Mono", ui-monospace, Consolas, monospace',
            display: '"Segoe UI Variable Display", "Trebuchet MS", "Avenir Next", sans-serif',
        }[ui.font || 'modern'];
        root.style.setProperty('--dash-font', font || '"Segoe UI", sans-serif');

        const radius = { sharp: '0.45rem', soft: '1.15rem', pill: '1.75rem' }[ui.radius || 'soft'];
        root.style.setProperty('--dash-radius-card', radius || '1.15rem');

        if (els.canvas) {
            els.canvas.dataset.uiLayout = ui.layout || 'hero';
            els.canvas.dataset.uiCard = ui.card || 'tile';
            els.canvas.dataset.uiDensity = ui.density || 'cozy';
            els.canvas.dataset.uiHeader = ui.header || 'clock_weather';
            els.canvas.dataset.uiGradient = ui.gradient || 'diagonal';
            els.canvas.dataset.uiShape = ui.shape || 'rect';
            els.canvas.dataset.uiMode = documentState.theme?.mode || 'dark';
        }

        if (els.themeName) {
            const bits = [documentState.theme?.name || 'Theme', ui.shape || ui.card, ui.layout].filter(Boolean);
            els.themeName.textContent = bits.join(' · ');
        }
    }

    function selectTheme(themeId) {
        const theme = themes.find((t) => t.id === themeId);
        if (!theme) return;
        documentState.theme = {
            id: theme.id,
            name: theme.name,
            mode: theme.mode || 'dark',
            colors: clone(theme.colors),
            ui: clone(theme.ui || {}),
        };
        renderThemes();
        renderColors();
        applyThemeCss();
        renderCards();
        setStatus(`Preview: “${theme.name}” — layout/icons/cards changed. Save or Publish when ready.`);
    }

    function renderLeftTabs() {
        if (!els.leftTabs) return;
        const tabs = [
            ['themes', 'Themes'],
            ['presets', 'Layouts'],
            ['components', 'Components'],
        ];
        els.leftTabs.innerHTML = tabs.map(([id, label]) => `
            <button type="button" class="ha-dash-view-tab ${leftTab === id ? 'is-active' : ''}" data-left-tab="${id}">${label}</button>
        `).join('');
        if (els.leftThemes) els.leftThemes.classList.toggle('hidden', leftTab !== 'themes');
        if (els.leftPresets) els.leftPresets.classList.toggle('hidden', leftTab !== 'presets');
        if (els.leftComponents) els.leftComponents.classList.toggle('hidden', leftTab !== 'components');
    }

    function renderThemes() {
        if (!els.themes) return;
        const activeId = documentState.theme?.id;
        els.themes.innerHTML = themes.map((theme) => {
            const s = theme.swatches || ['#111', '#222', '#999'];
            const ui = theme.ui || {};
            return `
            <button type="button" class="ha-theme-card ${theme.id === activeId ? 'is-active' : ''}" data-theme="${theme.id}">
                <div class="ha-theme-preview" data-preview-layout="${escapeAttr(ui.layout || 'hero')}" style="--swatch-a:${s[0]};--swatch-b:${s[1]};--swatch-c:${s[2]}"></div>
                <div class="ha-theme-meta">
                    <div>
                        <strong>${escapeHtml(theme.name)}</strong>
                        <small>${escapeHtml(theme.description)}</small>
                    </div>
                    <span class="ha-theme-badge">${escapeHtml(ui.layout || theme.mode || 'ui')}</span>
                </div>
            </button>`;
        }).join('');
    }

    function renderColors() {
        if (!els.colors) return;
        const c = documentState.theme?.colors || {};
        const fields = [
            ['bg0', 'Background'],
            ['bg1', 'Surface'],
            ['accent', 'Accent'],
            ['accent2', 'Accent 2'],
            ['text', 'Text'],
            ['muted', 'Muted'],
        ];
        els.colors.innerHTML = `
            <div class="ha-color-grid">
                ${fields.map(([key, label]) => `
                    <label class="ha-color-field">
                        ${label}
                        <input type="color" data-color-key="${key}" value="${escapeAttr(toColorInput(c[key]))}">
                    </label>
                `).join('')}
            </div>
        `;
    }

    function toColorInput(value) {
        if (!value) return '#38bdf8';
        if (String(value).startsWith('#')) return value;
        return '#38bdf8';
    }

    function renderPresets() {
        if (!els.presets) return;
        els.presets.innerHTML = presets.map((preset) => `
            <button type="button" class="ha-dash-chip" data-preset="${preset.id}">
                <strong>${escapeHtml(preset.name)}</strong>
                <small>${escapeHtml(preset.description)}</small>
            </button>
        `).join('');
    }

    function renderComponents() {
        if (!els.components) return;
        els.components.innerHTML = components.map((comp) => `
            <button type="button" class="ha-dash-chip" draggable="true" data-component="${comp.id}">
                <strong>${escapeHtml(comp.name)}</strong>
                <small>${escapeHtml(comp.category)} · ${escapeHtml(comp.description)}</small>
            </button>
        `).join('');
    }

    function renderViews() {
        if (!els.views) return;
        els.views.innerHTML = documentState.views.map((view, index) => `
            <button type="button" class="ha-dash-view-tab ${index === activeViewIndex ? 'is-active' : ''}" data-view-index="${index}">
                ${escapeHtml(view.title || `View ${index + 1}`)}
            </button>
        `).join('');
    }

    function entityIcon(entityId) {
        const row = entityOptions.find((e) => e.entity_id === entityId);
        const hay = `${entityId} ${row?.friendly_name || ''} ${row?.domain || ''}`.toLowerCase();
        if (hay.includes('مكيف') || hay.includes('a_c') || hay.includes('a/c') || /\bac\b/.test(hay) || hay.includes('climate')) return '❄️';
        if (hay.includes('fan') || hay.includes('fläkt')) return '🌀';
        if (hay.includes('playstation') || hay.includes('ps5') || hay.includes('ps4')) return '🎮';
        if (hay.includes('tv') || hay.includes('television')) return '📺';
        if (hay.includes('speaker') || hay.includes('media')) return '🎵';
        if (hay.includes('dator') || hay.includes('computer') || /\bpc\b/.test(hay) || hay.includes('monitor')) return '🖥️';
        if (hay.includes('bath') || hay.includes('shower')) return '🚿';
        if (hay.includes('lock')) return '🔒';
        if (hay.includes('cover') || hay.includes('curtain') || hay.includes('blind')) return '🪟';
        if (hay.includes('lamp') || hay.includes('light') || hay.includes('lampa') || (row?.domain === 'light')) return '💡';
        if (row?.domain === 'switch') return '⏻';
        if (row?.domain === 'scene') return '🎨';
        return '⌂';
    }

    function previewBody(card) {
        const cfg = card.config || {};
        const entities = Array.isArray(cfg.entities) ? cfg.entities : [];
        const now = new Date();
        const time = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        const date = now.toLocaleDateString([], { weekday: 'long', day: 'numeric', month: 'short' });
        switch (card.component) {
            case 'welcome':
                return `
                    <div class="ha-preview-hero ha-preview-hero-rich">
                        <div class="ha-preview-clock">${escapeHtml(time)}</div>
                        <div class="ha-preview-date">${escapeHtml(date)}</div>
                        <div class="eyebrow">${escapeHtml(documentState.theme?.name || 'Theme')}</div>
                        <h3>${escapeHtml(cfg.title || documentState.title || 'Welcome')}</h3>
                        <p>${escapeHtml(cfg.subtitle || 'Good day')}</p>
                    </div>`;
            case 'section_header':
                return `<div class="ha-preview-hero"><h3 style="font-size:1.05rem">${escapeHtml(cfg.title || 'Section')}</h3></div>`;
            case 'markdown':
                return `<p style="color:var(--dash-muted);font-size:0.85rem;white-space:pre-wrap">${escapeHtml(cfg.content || '')}</p>`;
            case 'lights':
            case 'entities':
            case 'climate_switches':
            case 'glance':
            case 'scene_row':
                return deviceTiles(entities, card.component === 'climate_switches' ? 8 : 6);
            case 'weather':
                return `
                    <div class="ha-preview-weather">
                        <div>
                            <div class="temp">24°</div>
                            <div style="color:var(--dash-muted);font-size:0.8rem">Partly cloudy · 60%</div>
                            <div style="color:var(--dash-muted);font-size:0.72rem;margin-top:0.25rem">${escapeHtml(cfg.entity || 'weather')}</div>
                        </div>
                        <div class="ha-preview-weather-ico">⛅</div>
                    </div>`;
            case 'media':
                return `
                    <div class="ha-preview-media">
                        <div class="ha-preview-album"></div>
                        <div>
                            <div style="font-weight:600">${escapeHtml(entityLabel(entityOptions, cfg.entity) || 'Media')}</div>
                            <div style="color:var(--dash-muted);font-size:0.75rem;margin-top:0.2rem">▶ Playing now</div>
                        </div>
                    </div>`;
            case 'button':
                return deviceTiles(cfg.entity ? [cfg.entity] : [], 1);
            default:
                return `<p style="color:var(--dash-muted);font-size:0.8rem">${escapeHtml(componentMeta(card.component).description)}</p>`;
        }
    }

    function isFullWidth(component) {
        const layout = documentState.theme?.ui?.layout || 'hero';
        if (layout === 'dense' && ['lights', 'climate_switches', 'glance'].includes(component)) return false;
        if (layout === 'list' || layout === 'minimal') return true;
        return ['welcome', 'section_header', 'markdown', 'media', 'weather'].includes(component);
    }

    function deviceTiles(entities, limit = 6) {
        const ui = documentState.theme?.ui || {};
        const shape = ui.shape || (ui.card === 'entities' ? 'list' : (ui.vertical ? 'block' : 'rect'));
        return `<div class="ha-preview-tiles shape-${escapeAttr(shape)} is-${escapeAttr(ui.density || 'cozy')}">${
            (entities.slice(0, limit).map((id) => {
                const on = (entityOptions.find((e) => e.entity_id === id)?.state || '') === 'on';
                if (shape === 'list') {
                    return `<div class="ha-preview-row ${on ? 'is-on' : ''}">
                        <span class="ha-preview-tile-ico">${entityIcon(id)}</span>
                        <span style="font-size:0.82rem;flex:1">${escapeHtml(entityLabel(entityOptions, id))}</span>
                        <span class="ha-preview-toggle ${on ? 'is-on' : ''}"></span>
                    </div>`;
                }
                if (shape === 'circle' || shape === 'chip') {
                    return `<button type="button" class="ha-preview-circle ${on ? 'is-on' : ''}" tabindex="-1">
                        <span class="ha-preview-tile-ico">${entityIcon(id)}</span>
                        <span class="name">${escapeHtml(entityLabel(entityOptions, id).split(' ').slice(0, 2).join(' '))}</span>
                    </button>`;
                }
                return `
                    <div class="ha-preview-tile ${on ? 'is-on' : ''} shape-${escapeAttr(shape)}">
                        <span class="ha-preview-tile-ico">${entityIcon(id)}</span>
                        <div>
                            <div class="name">${escapeHtml(entityLabel(entityOptions, id))}</div>
                            <div class="state">${on ? 'On' : 'Off'}</div>
                        </div>
                    </div>`;
            }).join('') || '<p style="color:var(--dash-muted);font-size:0.8rem">Select entities in the inspector.</p>')
        }</div>`;
    }

    function renderCards() {
        const view = activeView();
        const cards = Array.isArray(view.cards) ? view.cards : [];
        if (!els.cards) return;

        if (cards.length === 0) {
            els.cards.innerHTML = `
                <div class="ha-dash-cards-grid">
                    <div class="ha-dash-drop" data-drop-zone>
                        Pick a theme, then drag components — they appear side by side.
                    </div>
                </div>`;
        } else {
            els.cards.innerHTML = `
                <div class="ha-dash-cards-grid">
                    ${cards.map((card, index) => {
                        const meta = componentMeta(card.component);
                        const span = isFullWidth(card.component) ? 'span-2' : '';
                        return `
                            <div class="ha-dash-card ${span} ${selectedCardId === card.id ? 'is-selected' : ''}"
                                draggable="true"
                                data-card-id="${card.id}"
                                data-card-index="${index}">
                                <div class="ha-card-top">
                                    <span class="kind">${escapeHtml(meta.name)}</span>
                                    <button type="button" class="remove" data-remove-card="${card.id}">Remove</button>
                                </div>
                                ${previewBody(card)}
                            </div>`;
                    }).join('')}
                    <div class="ha-dash-drop" data-drop-zone>Drop beside / below to add</div>
                </div>`;
        }

        bindCardDnD();
    }

    function renderInspector() {
        if (!els.inspector) return;
        const view = activeView();
        const card = (view.cards || []).find((c) => c.id === selectedCardId);
        if (!card) {
            els.inspector.innerHTML = `
                <div class="space-y-3">
                    <p class="text-sm text-surface-300">Live preview uses your selected theme.</p>
                    <p class="text-xs text-surface-500">Click a card to edit titles and entities. Colors update the canvas instantly.</p>
                </div>`;
            return;
        }

        const meta = componentMeta(card.component);
        const cfg = card.config || {};
        const usesEntities = ['entities', 'lights', 'climate_switches', 'glance', 'scene_row'].includes(card.component);
        const usesEntity = ['weather', 'button', 'media'].includes(card.component);

        els.inspector.innerHTML = `
            <div class="space-y-3">
                <div>
                    <p class="text-[10px] uppercase text-surface-500">Component</p>
                    <p class="text-sm text-white font-medium">${escapeHtml(meta.name)}</p>
                </div>
                ${['welcome', 'section_header', 'entities', 'lights', 'climate_switches', 'glance', 'scene_row'].includes(card.component) ? `
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Title</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="title" value="${escapeAttr(cfg.title || cfg.name || '')}">
                    </label>` : ''}
                ${card.component === 'welcome' ? `
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Subtitle</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="subtitle" value="${escapeAttr(cfg.subtitle || '')}">
                    </label>` : ''}
                ${card.component === 'markdown' ? `
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Markdown</span>
                        <textarea class="input-dark w-full mt-1 text-sm min-h-[120px]" data-inspect="content">${escapeHtml(cfg.content || '')}</textarea>
                    </label>` : ''}
                ${card.component === 'button' ? `
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Button name</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="name" value="${escapeAttr(cfg.name || '')}">
                    </label>
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Icon</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="icon" value="${escapeAttr(cfg.icon || 'mdi:power')}">
                    </label>` : ''}
                ${usesEntity ? `
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Entity</span>
                        <select class="input-dark w-full mt-1 text-sm" data-inspect="entity">
                            <option value="">Select…</option>
                            ${entityOptions.map((e) => `<option value="${escapeAttr(e.entity_id)}">${escapeHtml(e.friendly_name)}</option>`).join('')}
                        </select>
                    </label>` : ''}
                ${usesEntities ? `
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Entities</span>
                        <select class="input-dark w-full mt-1 text-sm min-h-[180px]" data-inspect="entities" multiple>
                            ${entityOptions.map((e) => {
                                const selected = (cfg.entities || []).includes(e.entity_id) ? 'selected' : '';
                                return `<option value="${escapeAttr(e.entity_id)}" ${selected}>${escapeHtml(e.friendly_name)}</option>`;
                            }).join('')}
                        </select>
                    </label>` : ''}
            </div>`;

        if (usesEntity) {
            const select = els.inspector.querySelector('[data-inspect="entity"]');
            if (select) select.value = cfg.entity || '';
        }
    }

    function syncMetaFields() {
        if (els.title) els.title.value = documentState.title || '';
        if (els.urlPath) els.urlPath.value = documentState.url_path || '';
    }

    function renderAll() {
        ensureTheme();
        applyThemeCss();
        syncMetaFields();
        renderLeftTabs();
        renderThemes();
        renderColors();
        renderPresets();
        renderComponents();
        renderViews();
        renderCards();
        renderInspector();
    }

    function addComponent(componentId, index = null) {
        const meta = componentMeta(componentId);
        const card = { id: uid(), component: componentId, config: clone(meta.defaults || {}) };
        const view = activeView();
        if (!Array.isArray(view.cards)) view.cards = [];
        if (index === null || index < 0 || index > view.cards.length) view.cards.push(card);
        else view.cards.splice(index, 0, card);
        selectedCardId = card.id;
        renderAll();
        setStatus(`Added ${meta.name}`);
    }

    function moveCard(fromIndex, toIndex) {
        const view = activeView();
        if (!view.cards?.[fromIndex]) return;
        const [item] = view.cards.splice(fromIndex, 1);
        if (toIndex > fromIndex) toIndex -= 1;
        view.cards.splice(Math.max(0, toIndex), 0, item);
        renderAll();
    }

    function bindCardDnD() {
        els.cards?.querySelectorAll('[data-card-id]').forEach((node) => {
            node.addEventListener('dragstart', (e) => {
                dragPayload = { type: 'reorder', fromIndex: Number(node.dataset.cardIndex) };
                node.classList.add('is-dragging');
                e.dataTransfer.effectAllowed = 'move';
            });
            node.addEventListener('dragend', () => {
                node.classList.remove('is-dragging');
                dragPayload = null;
            });
            node.addEventListener('click', (e) => {
                if (e.target.closest('[data-remove-card]')) return;
                selectedCardId = node.dataset.cardId;
                renderInspector();
                els.cards.querySelectorAll('.ha-dash-card').forEach((n) => {
                    n.classList.toggle('is-selected', n.dataset.cardId === selectedCardId);
                });
            });
            node.addEventListener('dragover', (e) => e.preventDefault());
            node.addEventListener('drop', (e) => {
                e.preventDefault();
                handleDrop(Number(node.dataset.cardIndex));
            });
        });

        els.cards?.querySelectorAll('[data-drop-zone]').forEach((zone) => {
            zone.addEventListener('dragover', (e) => {
                e.preventDefault();
                zone.classList.add('is-over');
            });
            zone.addEventListener('dragleave', () => zone.classList.remove('is-over'));
            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.classList.remove('is-over');
                handleDrop(activeView().cards?.length ?? 0);
            });
        });

        els.cards?.querySelectorAll('[data-remove-card]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-remove-card');
                const view = activeView();
                view.cards = (view.cards || []).filter((c) => c.id !== id);
                if (selectedCardId === id) selectedCardId = null;
                renderAll();
            });
        });
    }

    function handleDrop(toIndex) {
        if (!dragPayload) return;
        if (dragPayload.type === 'component') addComponent(dragPayload.componentId, toIndex);
        if (dragPayload.type === 'reorder') moveCard(dragPayload.fromIndex, toIndex);
    }

    async function postJson(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(body),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || data.error || `Request failed (${res.status})`);
        return data;
    }

    async function applyPreset(presetId) {
        const keptTheme = clone(documentState.theme);
        setStatus('Loading layout…');
        try {
            const data = await postJson(endpoints.preset, { preset: presetId });
            documentState = data.document;
            documentState.theme = keptTheme;
            activeViewIndex = 0;
            selectedCardId = null;
            renderAll();
            setStatus(`Layout “${presetId}” applied with your current theme`);
        } catch (err) {
            setStatus(err.message, true);
        }
    }

    async function save(kind) {
        documentState.title = els.title?.value || documentState.title;
        documentState.url_path = els.urlPath?.value || documentState.url_path;
        const url = kind === 'publish' ? endpoints.publish : endpoints.draft;
        setStatus(kind === 'publish' ? 'Publishing to Home Assistant…' : 'Saving…');
        try {
            const data = await postJson(url, { document: documentState });
            const msg = data.message + (data.url_path ? ` · /${data.url_path}` : '');
            setStatus(msg);
            if (window.haAiToast) window.haAiToast(data.message);
        } catch (err) {
            setStatus(err.message, true);
            if (window.haAiToast) window.haAiToast(err.message, 'error');
        }
    }

    els.leftTabs?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-left-tab]');
        if (!btn) return;
        leftTab = btn.dataset.leftTab;
        renderLeftTabs();
    });

    els.themes?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-theme]');
        if (!btn) return;
        selectTheme(btn.dataset.theme);
    });

    els.colors?.addEventListener('input', (e) => {
        const input = e.target.closest('[data-color-key]');
        if (!input) return;
        const key = input.dataset.colorKey;
        documentState.theme.colors[key] = input.value;
        // Keep glass surfaces related to accent when accent changes
        if (key === 'accent') {
            documentState.theme.colors.border = hexToRgba(input.value, 0.32);
            documentState.theme.colors.glow = hexToRgba(input.value, 0.2);
        }
        if (key === 'bg1') {
            documentState.theme.colors.card = hexToRgba(input.value, 0.78);
        }
        documentState.theme.name = `${documentState.theme.name?.replace(/ \(custom\)$/, '') || 'Theme'} (custom)`;
        applyThemeCss();
        renderThemes();
    });

    els.btnResetColors?.addEventListener('click', () => {
        const base = themes.find((t) => t.id === documentState.theme?.id) || themes[0];
        if (!base) return;
        documentState.theme = {
            id: base.id,
            name: base.name,
            mode: base.mode || 'dark',
            colors: clone(base.colors),
            ui: clone(base.ui || {}),
        };
        renderAll();
        setStatus(`Reset colors to ${base.name}`);
    });

    els.presets?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-preset]');
        if (!btn) return;
        applyPreset(btn.dataset.preset);
    });

    els.components?.addEventListener('dragstart', (e) => {
        const btn = e.target.closest('[data-component]');
        if (!btn) return;
        dragPayload = { type: 'component', componentId: btn.dataset.component };
        e.dataTransfer.effectAllowed = 'copy';
    });

    els.components?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-component]');
        if (!btn) return;
        addComponent(btn.dataset.component);
    });

    els.views?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-view-index]');
        if (!btn) return;
        activeViewIndex = Number(btn.dataset.viewIndex);
        selectedCardId = null;
        renderViews();
        renderCards();
        renderInspector();
    });

    els.btnAddView?.addEventListener('click', () => {
        const n = (documentState.views?.length || 0) + 1;
        documentState.views.push({ id: `view-${n}`, title: `View ${n}`, icon: 'mdi:view-dashboard', cards: [] });
        activeViewIndex = documentState.views.length - 1;
        selectedCardId = null;
        renderAll();
    });

    els.inspector?.addEventListener('input', (e) => {
        const field = e.target.getAttribute('data-inspect');
        if (!field) return;
        const card = (activeView().cards || []).find((c) => c.id === selectedCardId);
        if (!card) return;
        card.config = card.config || {};
        if (field === 'entities') {
            card.config.entities = Array.from(e.target.selectedOptions).map((o) => o.value);
        } else {
            card.config[field] = e.target.value;
        }
        renderCards();
    });

    els.btnDraft?.addEventListener('click', () => save('draft'));
    els.btnPublish?.addEventListener('click', () => save('publish'));

    function hexToRgba(hex, alpha) {
        const raw = String(hex || '').replace('#', '');
        if (raw.length !== 6) return `rgba(56,189,248,${alpha})`;
        const r = parseInt(raw.slice(0, 2), 16);
        const g = parseInt(raw.slice(2, 4), 16);
        const b = parseInt(raw.slice(4, 6), 16);
        return `rgba(${r},${g},${b},${alpha})`;
    }

    renderAll();
    setStatus('Choose a theme, customize, then Publish.');
});
