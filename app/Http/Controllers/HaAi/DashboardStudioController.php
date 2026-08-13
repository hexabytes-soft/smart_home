<?php

namespace App\Http\Controllers\HaAi;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureHaAiStudioAccess;
use App\Models\HaDashboardDraft;
use App\Models\HaEntity;
use App\Models\Project;
use App\Services\HaAi\LovelaceDashboardBuilder;
use App\Services\HaAi\LovelacePublishService;
use App\Services\HaAi\LovelaceThemeCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class DashboardStudioController extends Controller
{
    public function showLogin(Request $request, Project $project): View|RedirectResponse
    {
        $this->authorize('view', $project);

        if ($request->session()->get(EnsureHaAiStudioAccess::SESSION_KEY)) {
            return redirect()->route('ha-ai.studio', $project);
        }

        return view('ha-ai.studio.login', compact('project'));
    }

    public function login(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('view', $project);

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $expected = (string) config('services.ha_ai.studio_password');

        if ($expected === '' || ! hash_equals($expected, $validated['password'])) {
            return back()->withErrors(['password' => 'Invalid Dashboard Studio password.']);
        }

        $request->session()->put(EnsureHaAiStudioAccess::SESSION_KEY, true);
        $request->session()->regenerate();

        return redirect()->route('ha-ai.studio', $project);
    }

    public function logout(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('view', $project);
        $request->session()->forget(EnsureHaAiStudioAccess::SESSION_KEY);

        return redirect()->route('ha-ai.studio.login', $project);
    }

    public function index(
        Project $project,
        LovelaceDashboardBuilder $builder
    ): View {
        $this->authorize('view', $project);

        $draft = HaDashboardDraft::query()->where('project_id', $project->id)->first();
        $document = is_array($draft?->document) && ($draft->document['views'] ?? []) !== []
            ? $draft->document
            : $builder->defaultStudioDocument($project);

        $entityOptions = HaEntity::query()
            ->whereIn('domain', array_merge(HaEntity::TOGGLEABLE_DOMAINS, ['scene', 'weather', 'media_player']))
            ->orderBy('domain')
            ->orderBy('friendly_name')
            ->limit(800)
            ->get(['entity_id', 'friendly_name', 'domain', 'state'])
            ->map(fn (HaEntity $e) => [
                'entity_id' => $e->entity_id,
                'friendly_name' => $e->friendly_name ?: $e->entity_id,
                'domain' => $e->domain,
                'state' => $e->state,
            ])
            ->values();

        $catalog = app(\App\Services\HaAi\LovelaceThemeCatalog::class);
        $knownThemeIds = collect($builder->themes())->pluck('id')->all();
        $themeId = is_array($document['theme'] ?? null) ? ($document['theme']['id'] ?? null) : null;
        if (! is_array($document['theme'] ?? null) || ! in_array($themeId, $knownThemeIds, true)) {
            $document['theme'] = $catalog->defaultThemeState();
        } else {
            // Refresh full UI pack from catalog when theme id is known
            $full = $catalog->find((string) $themeId);
            if ($full) {
                $document['theme'] = array_merge(
                    $catalog->toThemeState($full),
                    ['colors' => $document['theme']['colors'] ?? $full['colors']]
                );
            }
        }

        return view('ha-ai.studio.index', [
            'project' => $project,
            'draft' => $draft,
            'document' => $document,
            'presets' => $builder->presets(),
            'components' => $builder->components(),
            'themes' => $builder->themes(),
            'entityOptions' => $entityOptions,
        ]);
    }

    public function applyPreset(
        Request $request,
        Project $project,
        LovelaceDashboardBuilder $builder
    ): JsonResponse {
        $this->authorize('view', $project);

        $presetId = $request->validate([
            'preset' => ['required', 'string', 'in:aurora_home,glass_overview,control_center,rooms_grid'],
        ])['preset'];

        return response()->json([
            'document' => $builder->buildPresetDocument($project, $presetId),
        ]);
    }

    public function saveDraft(
        Request $request,
        Project $project,
        LovelacePublishService $publisher
    ): JsonResponse {
        $this->authorize('view', $project);

        $document = $this->validatedDocument($request);

        try {
            $result = $publisher->saveDraft($project, $document);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Draft saved.',
            'url_path' => $result['url_path'],
            'published_at' => $result['draft']->published_at?->toIso8601String(),
        ]);
    }

    public function publish(
        Request $request,
        Project $project,
        LovelacePublishService $publisher
    ): JsonResponse {
        $this->authorize('view', $project);

        $document = $this->validatedDocument($request);

        try {
            $result = $publisher->publish($project, $document);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Published to Home Assistant. Open the dashboard and hard-refresh (Ctrl+F5).',
            'url_path' => $result['url_path'],
            'mode' => $result['mode'],
            'published_at' => $result['draft']->published_at?->toIso8601String(),
        ]);
    }

    public function download(
        Request $request,
        Project $project,
        LovelacePublishService $publisher,
        LovelaceDashboardBuilder $builder
    ) {
        $this->authorize('view', $project);

        $document = $this->validatedDocument($request);
        $saved = $publisher->saveDraft($project, $document);
        $config = is_array($saved['draft']->lovelace_config)
            ? $saved['draft']->lovelace_config
            : $builder->toLovelaceConfig($document);

        $filename = 'lovelace-'.($saved['url_path'] ?: 'dashboard').'.json';

        return response()->json($config, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function downloadTheme(
        Request $request,
        Project $project,
        LovelaceThemeCatalog $themes
    ) {
        $this->authorize('view', $project);

        $document = $this->validatedDocument($request);
        $themeState = is_array($document['theme'] ?? null)
            ? $document['theme']
            : $themes->defaultThemeState();

        $yaml = $themes->toHaThemeYaml($themeState);
        $filename = 'smart_home_'.($themeState['id'] ?? 'studio').'.yaml';

        return response($yaml, 200, [
            'Content-Type' => 'text/yaml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedDocument(Request $request): array
    {
        $request->validate([
            'document' => ['required', 'array'],
            'document.title' => ['nullable', 'string', 'max:120'],
            'document.url_path' => ['nullable', 'string', 'max:80'],
            'document.icon' => ['nullable', 'string', 'max:80'],
            'document.theme' => ['nullable', 'array'],
            'document.theme.id' => ['nullable', 'string', 'max:60'],
            'document.theme.name' => ['nullable', 'string', 'max:80'],
            'document.theme.mode' => ['nullable', 'string', 'max:20'],
            'document.theme.colors' => ['nullable', 'array'],
            'document.theme.ui' => ['nullable', 'array'],
            'document.views' => ['required', 'array', 'min:1'],
        ]);

        /** @var array<string, mixed> $document */
        $document = $request->input('document', []);

        return $document;
    }
}
