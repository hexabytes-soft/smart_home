@extends('layouts.ha-ai')

@section('title', 'Studio Unlock')

@section('content')
    <div class="max-w-md mx-auto mt-16">
        <div class="card p-6 sm:p-8 space-y-6">
            <div>
                <p class="text-[11px] uppercase tracking-[0.16em] text-amber-300/80 font-semibold mb-2">Studio secret</p>
                <h1 class="text-2xl font-bold text-white">Dashboard Studio</h1>
                <p class="text-sm text-surface-400 mt-2">
                    Enter <code class="text-surface-300">HA_AI_STUDIO_PASSWORD</code> to design the client Home Assistant dashboard for
                    <span class="text-surface-200">{{ $project->name }}</span>.
                </p>
            </div>
            <form method="POST" action="{{ route('ha-ai.studio.login.submit', $project) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="password" class="block text-xs font-medium text-surface-400 mb-1.5">Studio password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autofocus
                        autocomplete="current-password"
                        class="input-dark w-full"
                    >
                    @error('password')
                        <p class="mt-2 text-sm text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn-primary w-full justify-center">Unlock studio</button>
            </form>
            <a href="{{ route('ha-ai.projects.show', $project) }}" class="block text-center text-xs text-surface-500 hover:text-surface-300">← Back to project</a>
        </div>
    </div>
@endsection
