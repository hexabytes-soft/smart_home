@php
    $c = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];
    $bg0 = $c['bg0'] ?? '#1a0533';
    $bg1 = $c['bg1'] ?? '#4c1d95';
    $accent = $c['accent'] ?? '#db2777';
    $accent2 = $c['accent2'] ?? '#fb923c';
    $text = $c['text'] ?? '#ffffff';
    $muted = $c['muted'] ?? '#f5d0fe';
    $title = (string) ($document['title'] ?? $project->name);
    $subtitle = (string) ($theme['name'] ?? 'Aurora Glass');
    $cards = is_array($view['cards'] ?? null) ? $view['cards'] : [];

    $welcome = collect($cards)->first(fn ($card) => ($card['component'] ?? '') === 'welcome');
    if (is_array($welcome['config'] ?? null)) {
        $title = (string) ($welcome['config']['title'] ?? $title);
        $subtitle = (string) ($welcome['config']['subtitle'] ?? $subtitle);
    }

    $mainCards = collect($cards)->filter(fn ($card) => ! in_array($card['component'] ?? '', ['welcome'], true))->values();
    $sidebarComponents = ['weather', 'markdown'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        :root {
            --g-bg0: {{ $bg0 }};
            --g-bg1: {{ $bg1 }};
            --g-accent: {{ $accent }};
            --g-accent2: {{ $accent2 }};
            --g-text: {{ $text }};
            --g-muted: {{ $muted }};
            --g-card: rgba(18, 10, 36, 0.42);
            --g-border: rgba(255, 255, 255, 0.16);
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            min-height: 100%;
            font-family: "Segoe UI", "Avenir Next", ui-sans-serif, system-ui, sans-serif;
            color: var(--g-text);
            background:
                radial-gradient(900px 420px at 85% 10%, color-mix(in srgb, var(--g-accent2) 55%, transparent), transparent 55%),
                radial-gradient(700px 380px at 20% 80%, color-mix(in srgb, var(--g-accent) 45%, transparent), transparent 60%),
                linear-gradient(135deg, var(--g-bg0) 0%, var(--g-bg1) 30%, var(--g-accent) 65%, var(--g-accent2) 100%);
        }
        body { padding: 1rem; }
        .shell {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 280px;
            gap: 1rem;
            max-width: 1400px;
            margin: 0 auto;
            min-height: calc(100vh - 2rem);
        }
        @media (max-width: 900px) {
            .shell { grid-template-columns: 1fr; }
            .sidebar { order: -1; }
        }
        .glass {
            background: var(--g-card);
            border: 1px solid var(--g-border);
            border-radius: 22px;
            backdrop-filter: blur(22px) saturate(140%);
            -webkit-backdrop-filter: blur(22px) saturate(140%);
            box-shadow: 0 12px 36px rgba(0,0,0,0.28);
        }
        .sidebar { display: grid; gap: 0.85rem; align-content: start; }
        .side-card { padding: 1.1rem 1.15rem; }
        .clock {
            font-size: 2.6rem;
            font-weight: 650;
            letter-spacing: -0.03em;
            line-height: 1;
        }
        .muted { color: var(--g-muted); font-size: 0.85rem; }
        .main { display: grid; gap: 1rem; align-content: start; }
        .section-title {
            margin: 0 0 0.65rem;
            font-size: 1.05rem;
            font-weight: 650;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.7rem;
        }
        @media (max-width: 720px) {
            .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .tile {
            padding: 0.9rem 0.95rem;
            cursor: pointer;
            transition: 0.18s ease;
            min-height: 92px;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            border: 1px solid var(--g-border);
            background: rgba(18, 10, 36, 0.38);
        }
        .tile:hover { transform: translateY(-2px); }
        .tile.is-on {
            background: rgba(255,255,255,0.9);
            color: #1f1230;
            border-color: rgba(255,255,255,0.7);
        }
        .tile.is-on .state { color: #5b4570; }
        .tile .ico {
            width: 1.55rem;
            height: 1.55rem;
            border-radius: 999px;
            background: color-mix(in srgb, var(--g-accent) 35%, transparent);
        }
        .tile.is-on .ico { background: color-mix(in srgb, var(--g-accent) 70%, #fff); }
        .tile .name { font-size: 0.92rem; font-weight: 600; }
        .tile .state { font-size: 0.75rem; color: var(--g-muted); text-transform: capitalize; }
        .weather { display: flex; align-items: center; gap: 0.75rem; }
        .weather .temp { font-size: 1.8rem; font-weight: 650; }
        .status {
            position: fixed;
            right: 1rem;
            bottom: 1rem;
            font-size: 0.72rem;
            padding: 0.4rem 0.65rem;
            border-radius: 999px;
            background: rgba(0,0,0,0.35);
            color: #fff;
            opacity: 0.85;
        }
    </style>
</head>
<body>
<div class="shell">
    <main class="main" id="main">
        @foreach ($mainCards as $card)
            @php
                $component = (string) ($card['component'] ?? '');
                $cfg = is_array($card['config'] ?? null) ? $card['config'] : [];
                if (in_array($component, $sidebarComponents, true)) continue;
            @endphp

            @if (in_array($component, ['lights', 'entities', 'climate_switches', 'glance', 'scene_row'], true))
                <section class="glass" style="padding:1rem">
                    <h2 class="section-title">{{ $cfg['title'] ?? 'Devices' }}</h2>
                    <div class="grid">
                        @foreach (array_slice((array) ($cfg['entities'] ?? []), 0, 24) as $entityId)
                            @php $e = $entities->get($entityId); @endphp
                            <button type="button"
                                class="glass tile {{ ($e?->state === 'on') ? 'is-on' : '' }}"
                                data-entity="{{ $entityId }}">
                                <span class="ico"></span>
                                <span class="name">{{ $e?->friendly_name ?: $entityId }}</span>
                                <span class="state" data-state>{{ $e?->state ?: 'unknown' }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>
            @elseif ($component === 'media' && !empty($cfg['entity']))
                <section class="glass" style="padding:1rem" data-entity-block="{{ $cfg['entity'] }}">
                    <h2 class="section-title">Media</h2>
                    <p class="muted">{{ $cfg['entity'] }}</p>
                </section>
            @elseif ($component === 'section_header')
                <h2 class="section-title">{{ $cfg['title'] ?? 'Section' }}</h2>
            @endif
        @endforeach
    </main>

    <aside class="sidebar">
        <div class="glass side-card">
            <div class="clock" id="clock">--:--</div>
            <p class="muted" id="date" style="margin:0.35rem 0 0.8rem"></p>
            <strong style="font-size:1.05rem">{{ $title }}</strong>
            <p class="muted" style="margin:0.3rem 0 0">{{ $subtitle }}</p>
            <p class="muted" style="margin:0.55rem 0 0">God dag</p>
        </div>

        @foreach ($mainCards as $card)
            @php
                $component = (string) ($card['component'] ?? '');
                $cfg = is_array($card['config'] ?? null) ? $card['config'] : [];
            @endphp
            @if ($component === 'weather' && !empty($cfg['entity']))
                @php $w = $entities->get($cfg['entity']); @endphp
                <div class="glass side-card weather" data-weather="{{ $cfg['entity'] }}">
                    <div>
                        <div class="temp" data-weather-temp>{{ $w?->state ?: '—' }}</div>
                        <div class="muted">Weather</div>
                    </div>
                    <div class="muted" style="margin-left:auto">{{ $cfg['entity'] }}</div>
                </div>
            @endif
        @endforeach
    </aside>
</div>
<div class="status" id="status">Studio Glass · live</div>
<script>
(() => {
    const statesUrl = @json($statesUrl);
    const toggleUrl = @json($toggleUrl);
    const statusEl = document.getElementById('status');

    function tick() {
        const now = new Date();
        document.getElementById('clock').textContent = now.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
        document.getElementById('date').textContent = now.toLocaleDateString([], {weekday: 'long', day: 'numeric', month: 'short'});
    }
    tick();
    setInterval(tick, 15000);

    function applyState(entityId, state) {
        document.querySelectorAll(`[data-entity="${entityId}"]`).forEach((el) => {
            el.classList.toggle('is-on', state === 'on');
            const s = el.querySelector('[data-state]');
            if (s) s.textContent = state;
        });
    }

    async function refresh() {
        try {
            const res = await fetch(statesUrl, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            (data.states || []).forEach((row) => applyState(row.entity_id, row.state));
        } catch (e) {
            statusEl.textContent = 'State refresh offline';
        }
    }

    document.querySelectorAll('[data-entity]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const entityId = btn.dataset.entity;
            statusEl.textContent = `Toggling ${entityId}…`;
            try {
                const res = await fetch(toggleUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': '',
                    },
                    body: JSON.stringify({ entity_id: entityId, action: 'toggle' }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Toggle failed');
                applyState(entityId, data.state);
                statusEl.textContent = `${entityId} → ${data.state}`;
            } catch (e) {
                statusEl.textContent = e.message || 'Toggle failed';
            }
        });
    });

    refresh();
    setInterval(refresh, 8000);
})();
</script>
</body>
</html>
