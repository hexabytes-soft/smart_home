<?php

namespace App\Services\HaAi;

use App\Models\HaEntity;
use App\Models\Project;

class GlassLocalHtmlBuilder
{
    public function __construct(
        private readonly LovelaceThemeCatalog $themes,
    ) {}

    /**
     * Self-contained HTML for HA /config/www/smart-home/glass.html
     * Runs same-origin inside HA and talks via parent.hass (no public Laravel URL).
     *
     * @param  array<string, mixed>  $document
     */
    public function build(Project $project, array $document): string
    {
        $theme = is_array($document['theme'] ?? null)
            ? $document['theme']
            : $this->themes->defaultThemeState();
        $colors = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];
        $view = collect($document['views'] ?? [])->first(fn ($v) => is_array($v)) ?? [
            'title' => 'Home',
            'cards' => [],
        ];

        $title = (string) ($document['title'] ?? $project->name);
        $subtitle = (string) ($theme['name'] ?? 'Aurora Glass');
        foreach ($view['cards'] ?? [] as $card) {
            if (($card['component'] ?? '') === 'welcome' && is_array($card['config'] ?? null)) {
                $title = (string) ($card['config']['title'] ?? $title);
                $subtitle = (string) ($card['config']['subtitle'] ?? $subtitle);
            }
        }

        $sections = [];
        $weatherEntity = null;
        foreach ($view['cards'] ?? [] as $card) {
            if (! is_array($card)) {
                continue;
            }
            $component = (string) ($card['component'] ?? '');
            $cfg = is_array($card['config'] ?? null) ? $card['config'] : [];

            if ($component === 'welcome') {
                continue;
            }
            if ($component === 'weather' && filled($cfg['entity'] ?? null)) {
                $weatherEntity = (string) $cfg['entity'];
                continue;
            }
            if (in_array($component, ['lights', 'entities', 'climate_switches', 'glance', 'scene_row'], true)) {
                $entities = array_values(array_filter((array) ($cfg['entities'] ?? []), 'is_string'));
                if ($entities === []) {
                    continue;
                }
                $sections[] = [
                    'title' => (string) ($cfg['title'] ?? 'Devices'),
                    'entities' => array_slice($entities, 0, 24),
                ];
            }
        }

        $allIds = collect($sections)->pluck('entities')->flatten()->unique()->values()->all();
        if ($weatherEntity) {
            $allIds[] = $weatherEntity;
        }
        $labels = HaEntity::query()
            ->whereIn('entity_id', $allIds)
            ->get(['entity_id', 'friendly_name', 'state'])
            ->mapWithKeys(fn (HaEntity $e) => [
                $e->entity_id => [
                    'name' => $e->friendly_name ?: $e->entity_id,
                    'state' => $e->state ?: 'unknown',
                ],
            ])
            ->all();

        $payload = [
            'title' => $title,
            'subtitle' => $subtitle,
            'colors' => [
                'bg0' => (string) ($colors['bg0'] ?? '#1a0533'),
                'bg1' => (string) ($colors['bg1'] ?? '#4c1d95'),
                'accent' => (string) ($colors['accent'] ?? '#db2777'),
                'accent2' => (string) ($colors['accent2'] ?? '#fb923c'),
                'text' => (string) ($colors['text'] ?? '#ffffff'),
                'muted' => (string) ($colors['muted'] ?? '#f5d0fe'),
            ],
            'sections' => $sections,
            'weather' => $weatherEntity,
            'labels' => $labels,
        ];

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $json = '{}';
        }

        return $this->htmlShell($json);
    }

    protected function htmlShell(string $json): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Studio Glass</title>
<style>
:root {
  --g-bg0: #1a0533; --g-bg1: #4c1d95; --g-accent: #db2777; --g-accent2: #fb923c;
  --g-text: #fff; --g-muted: #f5d0fe; --g-card: rgba(18,10,36,.42); --g-border: rgba(255,255,255,.16);
}
* { box-sizing: border-box; }
html, body {
  margin: 0; min-height: 100%;
  font-family: "Segoe UI", "Avenir Next", ui-sans-serif, system-ui, sans-serif;
  color: var(--g-text);
  background:
    radial-gradient(900px 420px at 85% 10%, color-mix(in srgb, var(--g-accent2) 55%, transparent), transparent 55%),
    radial-gradient(700px 380px at 20% 80%, color-mix(in srgb, var(--g-accent) 45%, transparent), transparent 60%),
    linear-gradient(135deg, var(--g-bg0) 0%, var(--g-bg1) 30%, var(--g-accent) 65%, var(--g-accent2) 100%);
}
body { padding: 1rem; }
.shell { display: grid; grid-template-columns: minmax(0,1fr) 280px; gap: 1rem; max-width: 1400px; margin: 0 auto; min-height: calc(100vh - 2rem); }
@media (max-width: 900px) { .shell { grid-template-columns: 1fr; } .sidebar { order: -1; } }
.glass {
  background: var(--g-card); border: 1px solid var(--g-border); border-radius: 22px;
  backdrop-filter: blur(22px) saturate(140%); -webkit-backdrop-filter: blur(22px) saturate(140%);
  box-shadow: 0 12px 36px rgba(0,0,0,.28);
}
.sidebar { display: grid; gap: .85rem; align-content: start; }
.side-card { padding: 1.1rem 1.15rem; }
.clock { font-size: 2.6rem; font-weight: 650; letter-spacing: -.03em; line-height: 1; }
.muted { color: var(--g-muted); font-size: .85rem; }
.main { display: grid; gap: 1rem; align-content: start; }
.section { padding: 1rem; }
.section-title { margin: 0 0 .65rem; font-size: 1.05rem; font-weight: 650; }
.grid { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: .7rem; }
@media (max-width: 720px) { .grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
.tile {
  padding: .9rem .95rem; cursor: pointer; transition: .18s ease; min-height: 92px;
  display: flex; flex-direction: column; gap: .35rem; border: 1px solid var(--g-border);
  background: rgba(18,10,36,.38); color: inherit; text-align: left; width: 100%;
}
.tile:hover { transform: translateY(-2px); }
.tile.is-on { background: rgba(255,255,255,.9); color: #1f1230; border-color: rgba(255,255,255,.7); }
.tile.is-on .state { color: #5b4570; }
.tile .ico { width: 1.55rem; height: 1.55rem; border-radius: 999px; background: color-mix(in srgb, var(--g-accent) 35%, transparent); }
.tile.is-on .ico { background: color-mix(in srgb, var(--g-accent) 70%, #fff); }
.tile .name { font-size: .92rem; font-weight: 600; }
.tile .state { font-size: .75rem; color: var(--g-muted); text-transform: capitalize; }
.status {
  position: fixed; right: 1rem; bottom: 1rem; font-size: .72rem; padding: .4rem .65rem;
  border-radius: 999px; background: rgba(0,0,0,.35); color: #fff; opacity: .9;
}
</style>
</head>
<body>
<div class="shell">
  <main class="main" id="main"></main>
  <aside class="sidebar">
    <div class="glass side-card">
      <div class="clock" id="clock">--:--</div>
      <p class="muted" id="date" style="margin:.35rem 0 .8rem"></p>
      <strong id="title" style="font-size:1.05rem"></strong>
      <p class="muted" id="subtitle" style="margin:.3rem 0 0"></p>
      <p class="muted" style="margin:.55rem 0 0">God dag</p>
    </div>
    <div class="glass side-card" id="weatherCard" style="display:none">
      <div style="font-size:1.8rem;font-weight:650" id="weatherTemp">—</div>
      <div class="muted">Weather</div>
    </div>
  </aside>
</div>
<div class="status" id="status">Studio Glass · waiting for Home Assistant…</div>
<script>
const BOOT = {$json};

function applyColors(c) {
  const r = document.documentElement.style;
  r.setProperty('--g-bg0', c.bg0); r.setProperty('--g-bg1', c.bg1);
  r.setProperty('--g-accent', c.accent); r.setProperty('--g-accent2', c.accent2);
  r.setProperty('--g-text', c.text); r.setProperty('--g-muted', c.muted);
}

function getHass() {
  try {
    const el = window.parent?.document?.querySelector('home-assistant');
    return el?.hass || null;
  } catch (e) {
    return null;
  }
}

function label(id) {
  return BOOT.labels?.[id]?.name || id;
}

function render() {
  applyColors(BOOT.colors || {});
  document.getElementById('title').textContent = BOOT.title || 'Home';
  document.getElementById('subtitle').textContent = BOOT.subtitle || 'Aurora Glass';
  const main = document.getElementById('main');
  main.innerHTML = '';
  (BOOT.sections || []).forEach((section) => {
    const wrap = document.createElement('section');
    wrap.className = 'glass section';
    wrap.innerHTML = '<h2 class="section-title"></h2><div class="grid"></div>';
    wrap.querySelector('.section-title').textContent = section.title || 'Devices';
    const grid = wrap.querySelector('.grid');
    (section.entities || []).forEach((id) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'glass tile';
      btn.dataset.entity = id;
      btn.innerHTML = '<span class="ico"></span><span class="name"></span><span class="state" data-state>unknown</span>';
      btn.querySelector('.name').textContent = label(id);
      btn.addEventListener('click', () => toggle(id));
      grid.appendChild(btn);
    });
    main.appendChild(wrap);
  });
  if (BOOT.weather) {
    document.getElementById('weatherCard').style.display = 'block';
  }
}

function setState(id, state) {
  document.querySelectorAll('[data-entity="' + CSS.escape(id) + '"]').forEach((el) => {
    el.classList.toggle('is-on', state === 'on');
    const s = el.querySelector('[data-state]');
    if (s) s.textContent = state;
  });
  if (id === BOOT.weather) {
    document.getElementById('weatherTemp').textContent = state;
  }
}

async function toggle(entityId) {
  const hass = getHass();
  const status = document.getElementById('status');
  if (!hass) {
    status.textContent = 'Open this page inside the HA dashboard iframe (same origin /local).';
    return;
  }
  const domain = entityId.split('.')[0];
  status.textContent = 'Toggling ' + entityId + '…';
  try {
    await hass.callService(domain, 'toggle', { entity_id: entityId });
    const st = hass.states?.[entityId]?.state;
    if (st) setState(entityId, st);
    status.textContent = entityId + ' toggled';
  } catch (e) {
    status.textContent = e?.message || 'Toggle failed';
  }
}

function syncFromHass() {
  const hass = getHass();
  const status = document.getElementById('status');
  if (!hass) {
    status.textContent = 'Put glass.html in HA config/www/ then open this page from the dashboard.';
    return;
  }
  status.textContent = 'Studio Glass · connected';
  Object.keys(hass.states || {}).forEach((id) => {
    if (document.querySelector('[data-entity="' + CSS.escape(id) + '"]') || id === BOOT.weather) {
      setState(id, hass.states[id].state);
    }
  });
}

function tick() {
  const now = new Date();
  document.getElementById('clock').textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  document.getElementById('date').textContent = now.toLocaleDateString([], { weekday: 'long', day: 'numeric', month: 'short' });
}

render();
tick();
setInterval(tick, 15000);
syncFromHass();
setInterval(syncFromHass, 2000);
</script>
</body>
</html>
HTML;
    }
}
