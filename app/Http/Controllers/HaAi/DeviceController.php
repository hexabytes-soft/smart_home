<?php

namespace App\Http\Controllers\HaAi;

use App\Http\Controllers\Controller;
use App\Models\HaArea;
use App\Models\HaEntity;
use App\Models\Project;
use App\Services\HomeAssistant\HomeAssistantClient;
use App\Services\HomeAssistant\HomeAssistantSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class DeviceController extends Controller
{
    public function index(Request $request, Project $project): View
    {
        $this->authorize('view', $project);

        $q = trim((string) $request->query('q', ''));
        $view = (string) $request->query('view', 'controls');
        if (! in_array($view, ['controls', 'all'], true)) {
            $view = 'controls';
        }

        $areas = HaArea::query()->orderBy('name')->get()->keyBy('ha_id');

        $entities = HaEntity::query()
            ->when($view === 'controls', function ($query) {
                $query->whereIn('domain', HaEntity::TOGGLEABLE_DOMAINS);
            })
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.$q.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('entity_id', 'like', $term)
                        ->orWhere('friendly_name', 'like', $term)
                        ->orWhere('domain', 'like', $term)
                        ->orWhere('state', 'like', $term);
                });
            })
            ->orderByRaw("CASE LOWER(COALESCE(state, '')) WHEN 'on' THEN 0 WHEN 'open' THEN 0 WHEN 'playing' THEN 0 ELSE 1 END")
            ->orderBy('area_id')
            ->orderBy('domain')
            ->orderBy('friendly_name')
            ->limit(1000)
            ->get();

        $onNow = $entities->filter(fn (HaEntity $entity) => $entity->isOn())->values();

        /** @var Collection<string, Collection<int, HaEntity>> $grouped */
        $grouped = $entities->groupBy(function (HaEntity $entity) use ($areas) {
            if ($entity->area_id && $areas->has($entity->area_id)) {
                return $areas->get($entity->area_id)->name;
            }

            return 'Unassigned';
        })->sortKeys();

        return view('ha-ai.devices.index', compact('project', 'grouped', 'q', 'entities', 'view', 'onNow'));
    }

    public function refreshStates(
        Project $project,
        HomeAssistantSyncService $sync
    ): RedirectResponse {
        $this->authorize('view', $project);

        try {
            $count = $sync->syncStates();

            return back()->with('status', "States refreshed ({$count} entities).");
        } catch (Throwable $e) {
            return back()->withErrors(['device' => $e->getMessage()]);
        }
    }

    public function toggle(
        Request $request,
        Project $project,
        HaEntity $entity,
        HomeAssistantClient $ha
    ): RedirectResponse {
        $this->authorize('view', $project);

        if (! $entity->isToggleable()) {
            return back()->withErrors(['device' => 'This entity domain cannot be toggled.']);
        }

        $action = $request->validate([
            'action' => ['required', 'in:on,off,toggle'],
        ])['action'];

        $service = match ($action) {
            'on' => 'turn_on',
            'off' => 'turn_off',
            default => 'toggle',
        };

        if ($entity->domain === 'cover') {
            $service = match ($action) {
                'on' => 'open_cover',
                'off' => 'close_cover',
                default => 'toggle',
            };
        } elseif ($entity->domain === 'lock') {
            $service = match ($action) {
                'on' => 'unlock',
                'off' => 'lock',
                default => 'lock',
            };
        }

        $previous = (string) ($entity->state ?? '');

        try {
            $changed = $ha->callService((string) $entity->domain, $service, [
                'entity_id' => $entity->entity_id,
            ]);

            $fresh = $this->extractStateFromServiceResult($changed, $entity->entity_id);

            if ($fresh === null) {
                try {
                    $fresh = $ha->getState($entity->entity_id);
                } catch (Throwable) {
                    $fresh = null;
                }
            }

            if ($fresh === null) {
                usleep(350000);
                try {
                    $fresh = $ha->getState($entity->entity_id);
                } catch (Throwable) {
                    $fresh = null;
                }
            }

            if (is_array($fresh) && array_key_exists('state', $fresh)) {
                $entity->update([
                    'state' => (string) $fresh['state'],
                    'attributes' => is_array($fresh['attributes'] ?? null) ? $fresh['attributes'] : $entity->attributes,
                    'raw' => array_merge(is_array($entity->raw) ? $entity->raw : [], ['state' => $fresh]),
                    'state_changed_at' => now(),
                ]);
            } else {
                $entity->update([
                    'state' => $this->optimisticState($action, $previous),
                    'state_changed_at' => now(),
                ]);
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['device' => $e->getMessage()]);
        }

        return back()->with(
            'status',
            ($entity->friendly_name ?: $entity->entity_id).' → '.$entity->fresh()?->displayState()
        );
    }

    /**
     * @param  list<array<string, mixed>>  $changed
     * @return array<string, mixed>|null
     */
    protected function extractStateFromServiceResult(array $changed, string $entityId): ?array
    {
        foreach ($changed as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (($row['entity_id'] ?? null) === $entityId && array_key_exists('state', $row)) {
                return $row;
            }
        }

        return null;
    }

    protected function optimisticState(string $action, string $previous): string
    {
        return match ($action) {
            'on' => 'on',
            'off' => 'off',
            default => in_array(strtolower($previous), ['on', 'open', 'playing'], true) ? 'off' : 'on',
        };
    }
}
