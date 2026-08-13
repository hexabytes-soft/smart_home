<?php

namespace App\Http\Controllers\HaAi;

use App\Http\Controllers\Controller;
use App\Models\HaEntity;
use App\Models\Project;
use App\Services\HaAi\LovelaceThemeCatalog;
use App\Services\HomeAssistant\HomeAssistantClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;
use Throwable;

class GlassDashboardController extends Controller
{
    public function show(Project $project, string $token): Response
    {
        abort_unless($this->tokenValid($project, $token), 403);

        $document = $this->documentFor($project);

        $theme = is_array($document['theme'] ?? null)
            ? $document['theme']
            : app(LovelaceThemeCatalog::class)->defaultThemeState();

        $view = collect($document['views'] ?? [])->first(fn ($v) => is_array($v)) ?? [
            'title' => 'Home',
            'cards' => [],
        ];

        $entityIds = $this->collectEntityIds($view);
        $entities = HaEntity::query()
            ->whereIn('entity_id', $entityIds)
            ->get()
            ->keyBy('entity_id');

        $html = view('ha-ai.glass.live', [
            'project' => $project,
            'document' => $document,
            'view' => $view,
            'theme' => $theme,
            'entities' => $entities,
            'token' => $token,
            'statesUrl' => route('ha-ai.glass.states', [$project, $token]),
            'toggleUrl' => route('ha-ai.glass.toggle', [$project, $token]),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            // Allow embedding inside Home Assistant (cross-origin iframe).
            'Content-Security-Policy' => 'frame-ancestors *',
        ]);
    }

    public function states(Project $project, string $token, HomeAssistantClient $ha): JsonResponse
    {
        abort_unless($this->tokenValid($project, $token), 403);

        $document = $this->documentFor($project);
        $view = collect($document['views'] ?? [])->first(fn ($v) => is_array($v)) ?? ['cards' => []];
        $ids = $this->collectEntityIds($view);

        $states = [];
        foreach ($ids as $id) {
            $local = HaEntity::query()->where('entity_id', $id)->first();
            $states[$id] = [
                'entity_id' => $id,
                'state' => $local?->state ?? 'unknown',
                'friendly_name' => $local?->friendly_name ?: $id,
                'domain' => $local?->domain ?? explode('.', $id)[0],
            ];
        }

        try {
            foreach (array_slice($ids, 0, 40) as $id) {
                $remote = $ha->getState($id);
                if (isset($remote['state'])) {
                    $states[$id]['state'] = (string) $remote['state'];
                    $name = $remote['attributes']['friendly_name'] ?? null;
                    if (is_string($name) && $name !== '') {
                        $states[$id]['friendly_name'] = $name;
                    }
                }
            }
        } catch (Throwable) {
            // Keep DB states when tunnel is flaky.
        }

        return response()->json(['states' => array_values($states)])
            ->header('Content-Security-Policy', 'frame-ancestors *');
    }

    public function toggle(
        Request $request,
        Project $project,
        string $token,
        HomeAssistantClient $ha
    ): JsonResponse {
        abort_unless($this->tokenValid($project, $token), 403);

        $validated = $request->validate([
            'entity_id' => ['required', 'string', 'max:120'],
            'action' => ['nullable', 'in:on,off,toggle'],
        ]);

        $entityId = $validated['entity_id'];
        $domain = explode('.', $entityId)[0] ?? '';
        $action = $validated['action'] ?? 'toggle';
        $service = match ($action) {
            'on' => 'turn_on',
            'off' => 'turn_off',
            default => 'toggle',
        };

        if ($domain === '') {
            throw new RuntimeException('Invalid entity.');
        }

        try {
            $ha->callService($domain, $service, ['entity_id' => $entityId]);
            $remote = $ha->getState($entityId);
            $state = (string) ($remote['state'] ?? 'unknown');
            HaEntity::query()->where('entity_id', $entityId)->update(['state' => $state]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'entity_id' => $entityId,
            'state' => $state ?? 'unknown',
        ])->header('Content-Security-Policy', 'frame-ancestors *');
    }

    public static function makeToken(Project $project): string
    {
        return hash_hmac('sha256', 'glass|'.$project->id, (string) config('app.key'));
    }

    protected function tokenValid(Project $project, string $token): bool
    {
        return hash_equals(self::makeToken($project), $token);
    }

    /**
     * @return array<string, mixed>
     */
    protected function documentFor(Project $project): array
    {
        $draft = \App\Models\HaDashboardDraft::query()
            ->where('project_id', $project->id)
            ->first();

        if (is_array($draft?->document) && ($draft->document['views'] ?? []) !== []) {
            return $draft->document;
        }

        return app(\App\Services\HaAi\LovelaceDashboardBuilder::class)
            ->defaultStudioDocument($project);
    }

    /**
     * @param  array<string, mixed>  $view
     * @return list<string>
     */
    protected function collectEntityIds(array $view): array
    {
        $ids = [];
        foreach ($view['cards'] ?? [] as $card) {
            if (! is_array($card)) {
                continue;
            }
            $cfg = is_array($card['config'] ?? null) ? $card['config'] : [];
            if (! empty($cfg['entity']) && is_string($cfg['entity'])) {
                $ids[] = $cfg['entity'];
            }
            foreach ((array) ($cfg['entities'] ?? []) as $entityId) {
                if (is_string($entityId) && $entityId !== '') {
                    $ids[] = $entityId;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
