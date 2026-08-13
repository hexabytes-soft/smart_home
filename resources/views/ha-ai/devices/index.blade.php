@extends('layouts.ha-ai')

@section('title', 'Devices')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-white">Home Assistant devices</h1>
            <p class="text-sm text-surface-400 mt-1">
                {{ $entities->count() }} shown
                · {{ $onNow->count() }} on
                · use <span class="text-surface-300">Refresh states</span> for live HA values
            </p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <form method="POST" action="{{ route('ha-ai.devices.refresh', $project) }}">
                @csrf
                <button class="btn-primary text-xs py-2 px-3">Refresh states</button>
            </form>
            <form method="GET" action="{{ route('ha-ai.devices', $project) }}" class="flex flex-wrap gap-2">
                <input type="hidden" name="view" value="{{ $view }}">
                <input type="search" name="q" value="{{ $q }}" placeholder="Search entities…" class="input-dark text-sm min-w-[200px]">
                <button class="btn-secondary text-xs py-2 px-3">Search</button>
            </form>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <a
            href="{{ route('ha-ai.devices', [$project, 'view' => 'controls', 'q' => $q]) }}"
            @class([
                'text-xs px-3 py-1.5 rounded-lg border',
                'border-brand-400/50 bg-brand-500/15 text-brand-200' => $view === 'controls',
                'border-surface-700 text-surface-400 hover:text-surface-200' => $view !== 'controls',
            ])
        >Controls (switches / lights)</a>
        <a
            href="{{ route('ha-ai.devices', [$project, 'view' => 'all', 'q' => $q]) }}"
            @class([
                'text-xs px-3 py-1.5 rounded-lg border',
                'border-brand-400/50 bg-brand-500/15 text-brand-200' => $view === 'all',
                'border-surface-700 text-surface-400 hover:text-surface-200' => $view !== 'all',
            ])
        >All entities</a>
    </div>

    @error('device')
        <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-sm">{{ $message }}</div>
    @enderror

    @if ($onNow->isNotEmpty())
        <section class="card p-4 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-emerald-300">On now ({{ $onNow->count() }})</h2>
                <p class="text-[11px] text-surface-500">Live-controllable entities currently on</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                @foreach ($onNow as $entity)
                    <div class="rounded-lg border border-emerald-500/25 bg-emerald-500/5 px-3 py-2 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm text-white truncate">{{ $entity->friendly_name ?: $entity->entity_id }}</p>
                            <p class="font-mono text-[10px] text-surface-500 truncate">{{ $entity->entity_id }}</p>
                        </div>
                        <form method="POST" action="{{ route('ha-ai.devices.toggle', [$project, $entity]) }}">
                            @csrf
                            <input type="hidden" name="action" value="off">
                            <button class="btn-secondary text-[10px] py-1 px-2">Off</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="space-y-3">
        @forelse ($grouped as $areaName => $areaEntities)
            <div class="card overflow-hidden" x-data="{ expanded: true }">
                <button
                    type="button"
                    class="w-full flex items-center justify-between px-4 py-3 text-left hover:bg-surface-900/50"
                    @click="expanded = !expanded"
                >
                    <span class="font-semibold text-white">{{ $areaName }}</span>
                    <span class="text-xs text-surface-500">
                        {{ $areaEntities->count() }}
                        · <span x-text="expanded ? 'Hide' : 'Show'"></span>
                    </span>
                </button>
                <div class="border-t border-surface-800 divide-y divide-surface-800/80" x-show="expanded">
                    @foreach ($areaEntities as $entity)
                        <div class="px-4 py-3 grid grid-cols-1 lg:grid-cols-12 gap-3 text-sm items-center">
                            <div class="lg:col-span-4 min-w-0">
                                <p class="text-white font-medium truncate">{{ $entity->friendly_name ?: $entity->entity_id }}</p>
                                <p class="font-mono text-[11px] text-brand-300/90 truncate">{{ $entity->entity_id }}</p>
                            </div>
                            <div class="lg:col-span-2 text-surface-400">
                                <span class="text-[10px] uppercase text-surface-500">Domain</span>
                                <p class="capitalize">{{ $entity->domain }}</p>
                            </div>
                            <div class="lg:col-span-2">
                                <span class="text-[10px] uppercase text-surface-500">State</span>
                                <p class="mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border uppercase tracking-wide {{ $entity->stateBadgeClasses() }}">
                                        {{ $entity->displayState() }}
                                    </span>
                                </p>
                            </div>
                            <div class="lg:col-span-4 flex flex-wrap items-center gap-2 justify-start lg:justify-end">
                                @if ($entity->isToggleable())
                                    <form method="POST" action="{{ route('ha-ai.devices.toggle', [$project, $entity]) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="on">
                                        <button type="submit" class="btn-secondary text-[10px] py-1.5 px-2.5 {{ $entity->isOn() ? 'ring-1 ring-emerald-500/40 text-emerald-300' : '' }}">On</button>
                                    </form>
                                    <form method="POST" action="{{ route('ha-ai.devices.toggle', [$project, $entity]) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="off">
                                        <button type="submit" class="btn-secondary text-[10px] py-1.5 px-2.5 {{ $entity->isOff() ? 'ring-1 ring-surface-500/50' : '' }}">Off</button>
                                    </form>
                                    <form method="POST" action="{{ route('ha-ai.devices.toggle', [$project, $entity]) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="toggle">
                                        <button type="submit" class="btn-primary text-[10px] py-1.5 px-2.5">Toggle</button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-surface-500">Read-only</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-surface-400">
                No entities yet. Run <strong class="text-surface-200">Sync Home Assistant</strong> first,
                or switch to <strong class="text-surface-200">All entities</strong>.
            </div>
        @endforelse
    </div>
@endsection
