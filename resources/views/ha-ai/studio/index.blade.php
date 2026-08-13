@extends('layouts.ha-ai')

@section('title', 'Dashboard Studio')

@push('head')
    @vite(['resources/css/ha-dashboard-studio.css', 'resources/js/ha-dashboard-studio.js'])
@endpush

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3 -mt-2">
        <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-amber-300/80 font-semibold">Client HA dashboard</p>
            <h1 class="text-xl font-bold text-white mt-1">Dashboard Studio</h1>
            <p class="text-sm text-surface-400 mt-1">
                20 full UI themes (layout · icons · cards · fonts) · live preview → <span class="text-surface-200">Save</span> / <span class="text-surface-200">Publish</span>
                @if ($draft?->published_at)
                    · last published {{ $draft->published_at->diffForHumans() }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <p class="text-xs text-surface-400 min-w-[12rem]" data-studio-status></p>
            <button type="button" class="btn-secondary text-xs py-2 px-3" data-action="draft">Save</button>
            <button type="button" class="btn-primary text-xs py-2 px-3" data-action="publish">Publish</button>
            <form method="POST" action="{{ route('ha-ai.studio.logout', $project) }}">
                @csrf
                <button class="btn-secondary text-xs py-2 px-3">Lock</button>
            </form>
        </div>
    </div>

    @php
        $studioBoot = [
            'document' => $document,
            'components' => $components,
            'presets' => $presets,
            'themes' => $themes,
            'entities' => $entityOptions,
            'presetUrl' => route('ha-ai.studio.preset', $project),
            'draftUrl' => route('ha-ai.studio.draft', $project),
            'publishUrl' => route('ha-ai.studio.publish', $project),
            'downloadUrl' => route('ha-ai.studio.download', $project),
            'downloadThemeUrl' => route('ha-ai.studio.download-theme', $project),
        ];
    @endphp
    <script type="application/json" id="ha-dashboard-studio-data">@json($studioBoot)</script>

    <div id="ha-dashboard-studio" class="ha-dash-studio">
        <aside class="ha-dash-panel">
            <div class="ha-dash-panel-hd">Themes</div>
            <div class="px-3 pt-3 flex flex-wrap gap-1.5" data-left-tabs></div>
            <div class="ha-dash-panel-bd" data-pane="themes">
                <div class="ha-theme-grid" data-themes></div>
            </div>
            <div class="ha-dash-panel-bd hidden" data-pane="presets">
                <div data-presets></div>
            </div>
            <div class="ha-dash-panel-bd hidden" data-pane="components">
                <div data-components></div>
            </div>
        </aside>

        <section class="ha-dash-canvas">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.14em] font-semibold" style="color: var(--dash-accent2)">Live preview</p>
                    <p class="text-sm font-semibold" style="color: var(--dash-text)" data-theme-name>Theme</p>
                </div>
                <button type="button" class="ha-dash-view-tab" data-action="reset-colors">Reset colors</button>
            </div>

            <div class="ha-dash-toolbar">
                <label class="block">
                    <span class="text-[11px]" style="color: var(--dash-muted)">Dashboard title</span>
                    <input class="input-dark w-full mt-1 text-sm" data-field="title" value="{{ $document['title'] ?? '' }}">
                </label>
                <label class="block">
                    <span class="text-[11px]" style="color: var(--dash-muted)">HA path</span>
                    <input class="input-dark w-full mt-1 text-sm font-mono" data-field="url_path" value="{{ $document['url_path'] ?? '' }}">
                </label>
                <button type="button" class="ha-dash-view-tab" data-action="add-view">+ View</button>
            </div>

            <div class="flex flex-wrap gap-1.5" data-views></div>
            <div class="space-y-2.5" data-cards></div>
        </section>

        <aside class="ha-dash-panel">
            <div class="ha-dash-panel-hd">Customize</div>
            <div class="ha-dash-panel-bd space-y-4">
                <div data-colors></div>
                <div class="border-t border-surface-800 pt-3">
                    <p class="text-[10px] uppercase tracking-[0.12em] text-surface-500 font-semibold mb-2">Selected card</p>
                    <div data-inspector></div>
                </div>
            </div>
        </aside>
    </div>
@endsection
