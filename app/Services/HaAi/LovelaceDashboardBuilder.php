<?php

namespace App\Services\HaAi;

use App\Models\HaEntity;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class LovelaceDashboardBuilder
{
    public function __construct(
        private readonly LovelaceThemeCatalog $themes,
        private readonly LovelaceGlassStyle $glass,
        private readonly ThemeDashboardRenderer $renderer,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function themes(): array
    {
        return $this->themes->all();
    }

    /**
     * @return list<array{id: string, name: string, description: string}>
     */
    public function presets(): array
    {
        return [
            [
                'id' => 'aurora_home',
                'name' => 'Aurora Home',
                'description' => 'Sidebar + glass tiles on a purple/pink/orange gradient (reference look).',
            ],
            [
                'id' => 'glass_overview',
                'name' => 'Glass Overview',
                'description' => 'Welcome, lights, climate, scenes in glass layout.',
            ],
            [
                'id' => 'control_center',
                'name' => 'Control Center',
                'description' => 'Dense switch/light controls grouped by domain.',
            ],
            [
                'id' => 'rooms_grid',
                'name' => 'Rooms Grid',
                'description' => 'One view per area (or Unassigned) with local controls.',
            ],
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, description: string, defaults: array<string, mixed>}>
     */
    public function components(): array
    {
        return [
            [
                'id' => 'welcome',
                'name' => 'Welcome banner',
                'category' => 'Layout',
                'description' => 'Markdown title for the client home.',
                'defaults' => ['title' => 'Welcome home', 'subtitle' => 'Smart controls'],
            ],
            [
                'id' => 'section_header',
                'name' => 'Section header',
                'category' => 'Layout',
                'description' => 'Small markdown section title.',
                'defaults' => ['title' => 'Controls'],
            ],
            [
                'id' => 'entities',
                'name' => 'Entities list',
                'category' => 'Controls',
                'description' => 'Classic HA entities card with toggles.',
                'defaults' => ['title' => 'Devices', 'entities' => []],
            ],
            [
                'id' => 'glance',
                'name' => 'Glance',
                'category' => 'Controls',
                'description' => 'Compact icon row for quick status.',
                'defaults' => ['title' => 'Quick glance', 'entities' => []],
            ],
            [
                'id' => 'lights',
                'name' => 'Lights panel',
                'category' => 'Controls',
                'description' => 'All light/switch entities as an entities card.',
                'defaults' => ['title' => 'Lights', 'entities' => []],
            ],
            [
                'id' => 'climate_switches',
                'name' => 'Climate / AC',
                'category' => 'Climate',
                'description' => 'AC and climate-related switches.',
                'defaults' => ['title' => 'Climate', 'entities' => []],
            ],
            [
                'id' => 'weather',
                'name' => 'Weather',
                'category' => 'Info',
                'description' => 'Weather card (auto-picks weather.* if present).',
                'defaults' => ['entity' => ''],
            ],
            [
                'id' => 'button',
                'name' => 'Action button',
                'category' => 'Actions',
                'description' => 'Single button that toggles an entity.',
                'defaults' => ['name' => 'Toggle', 'entity' => '', 'icon' => 'mdi:power'],
            ],
            [
                'id' => 'scene_row',
                'name' => 'Scene / action row',
                'category' => 'Actions',
                'description' => 'Horizontal buttons for scenes or key switches.',
                'defaults' => ['title' => 'Scenes', 'entities' => []],
            ],
            [
                'id' => 'media',
                'name' => 'Media player',
                'category' => 'Media',
                'description' => 'Media control card.',
                'defaults' => ['entity' => ''],
            ],
            [
                'id' => 'markdown',
                'name' => 'Markdown note',
                'category' => 'Layout',
                'description' => 'Free-form markdown card.',
                'defaults' => ['content' => '### Note\nAdd client tips here.'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultStudioDocument(Project $project): array
    {
        return $this->buildPresetDocument($project, 'aurora_home');
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPresetDocument(Project $project, string $presetId): array
    {
        $entities = $this->controllableEntities();
        $lights = $entities->filter(fn (HaEntity $e) => in_array($e->domain, ['light', 'switch'], true)
            && ! str_contains(strtolower((string) $e->friendly_name), 'a/c')
            && ! str_contains(strtolower((string) $e->entity_id), 'a_c')
            && ! str_contains((string) $e->friendly_name, 'مكيف'))->values();
        $climate = $entities->filter(fn (HaEntity $e) => str_contains(strtolower((string) $e->friendly_name.' '.$e->entity_id), 'a_c')
            || str_contains(strtolower((string) $e->friendly_name.' '.$e->entity_id), 'ac')
            || str_contains((string) $e->friendly_name, 'مكيف')
            || $e->domain === 'climate')->values();
        $weather = HaEntity::query()->where('domain', 'weather')->orderBy('entity_id')->value('entity_id');
        $media = HaEntity::query()->where('domain', 'media_player')->orderBy('entity_id')->value('entity_id');
        $scenes = HaEntity::query()->where('domain', 'scene')->orderBy('friendly_name')->limit(6)->pluck('entity_id')->all();

        $urlPath = 'client-'.Str::slug($project->slug ?: $project->name ?: 'home');
        if (! str_contains($urlPath, '-')) {
            $urlPath .= '-home';
        }

        $base = [
            'title' => ($project->client_name ?: $project->name).' Home',
            'url_path' => $urlPath,
            'theme' => $this->themes->defaultThemeState(),
            'show_in_sidebar' => true,
            'icon' => 'mdi:home-assistant',
            'views' => [],
        ];

        return match ($presetId) {
            'aurora_home' => array_merge($base, [
                'views' => [[
                    'id' => 'home',
                    'title' => 'Home',
                    'icon' => 'mdi:home',
                    'cards' => array_values(array_filter([
                        $this->studioCard('welcome', [
                            'title' => $base['title'],
                            'subtitle' => 'Effortless control · live home',
                        ]),
                        $weather ? $this->studioCard('weather', ['entity' => $weather]) : null,
                        $media ? $this->studioCard('media', ['entity' => $media]) : null,
                        $this->studioCard('lights', [
                            'title' => 'Lights',
                            'entities' => $lights->take(12)->pluck('entity_id')->values()->all(),
                        ]),
                        $this->studioCard('climate_switches', [
                            'title' => 'Climate & A/C',
                            'entities' => $climate->take(8)->pluck('entity_id')->values()->all(),
                        ]),
                        $this->studioCard('scene_row', [
                            'title' => 'Scenes',
                            'entities' => $scenes !== []
                                ? $scenes
                                : $lights->take(4)->pluck('entity_id')->values()->all(),
                        ]),
                        $this->studioCard('glance', [
                            'title' => 'Other',
                            'entities' => $entities->take(12)->pluck('entity_id')->values()->all(),
                        ]),
                    ])),
                ]],
            ]),
            'control_center' => array_merge($base, [
                'views' => [[
                    'id' => 'controls',
                    'title' => 'Controls',
                    'icon' => 'mdi:tune',
                    'cards' => [
                        $this->studioCard('welcome', [
                            'title' => $base['title'],
                            'subtitle' => 'Control center',
                        ]),
                        $this->studioCard('lights', [
                            'title' => 'Lights & switches',
                            'entities' => $lights->take(24)->pluck('entity_id')->values()->all(),
                        ]),
                        $this->studioCard('climate_switches', [
                            'title' => 'Climate',
                            'entities' => $climate->take(12)->pluck('entity_id')->values()->all(),
                        ]),
                        $this->studioCard('glance', [
                            'title' => 'Status',
                            'entities' => $entities->where('state', 'on')->take(8)->pluck('entity_id')->values()->all(),
                        ]),
                    ],
                ]],
            ]),
            'rooms_grid' => array_merge($base, [
                'views' => $this->roomViews($entities, $base['title']),
            ]),
            default => array_merge($base, [
                'views' => [[
                    'id' => 'home',
                    'title' => 'Home',
                    'icon' => 'mdi:home',
                    'cards' => array_values(array_filter([
                        $this->studioCard('welcome', [
                            'title' => $base['title'],
                            'subtitle' => 'Glass overview · live controls',
                        ]),
                        $this->studioCard('lights', [
                            'title' => 'Lights',
                            'entities' => $lights->take(16)->pluck('entity_id')->values()->all(),
                        ]),
                        $this->studioCard('climate_switches', [
                            'title' => 'Climate',
                            'entities' => $climate->take(8)->pluck('entity_id')->values()->all(),
                        ]),
                        $weather ? $this->studioCard('weather', ['entity' => $weather]) : null,
                        $this->studioCard('scene_row', [
                            'title' => 'Scenes & actions',
                            'entities' => $scenes !== []
                                ? $scenes
                                : $lights->take(4)->pluck('entity_id')->values()->all(),
                        ]),
                        $media ? $this->studioCard('media', ['entity' => $media]) : null,
                        $this->studioCard('glance', [
                            'title' => 'On now',
                            'entities' => $entities->filter->isOn()->take(8)->pluck('entity_id')->values()->all(),
                        ]),
                    ])),
                ]],
            ]),
        };
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function toLovelaceConfig(array $document): array
    {
        return $this->renderer->toLovelaceConfig($document);
    }

    /**
     * @param  array<string, mixed>  $cfg
     * @param  array<string, mixed>  $colors
     * @param  \Illuminate\Support\Collection<string, HaEntity>  $entityMeta
     * @return array<string, mixed>|null
     */
    protected function studioCardToSection(string $component, array $cfg, array $colors, $entityMeta = null): ?array
    {
        $title = (string) ($cfg['title'] ?? match ($component) {
            'lights', 'entities' => 'Lights',
            'climate_switches' => 'Climate',
            'glance' => 'Other',
            'scene_row' => 'Scenes',
            'weather' => 'Weather',
            'media' => 'Media',
            'section_header' => (string) ($cfg['title'] ?? 'Section'),
            default => 'Section',
        });

        $sectionIcon = match ($component) {
            'lights', 'entities' => 'mdi:lightbulb-group',
            'climate_switches' => 'mdi:air-conditioner',
            'glance' => 'mdi:dots-grid',
            'scene_row' => 'mdi:palette',
            'media' => 'mdi:play-circle',
            default => 'mdi:home-outline',
        };

        return match ($component) {
            'section_header' => [
                'type' => 'grid',
                'column_span' => 4,
                'cards' => [[
                    'type' => 'heading',
                    'heading' => $title,
                    'heading_style' => 'title',
                    'icon' => $sectionIcon,
                ]],
            ],
            'markdown' => [
                'type' => 'grid',
                'column_span' => 2,
                'background' => $this->glass->sectionBackground($colors, 'sidebar'),
                'cards' => [[
                    'type' => 'markdown',
                    'content' => (string) ($cfg['content'] ?? ''),
                    'grid_options' => ['columns' => 12],
                ]],
            ],
            'entities', 'lights' => $this->tileSection(
                $title,
                array_values(array_filter((array) ($cfg['entities'] ?? []))),
                $colors,
                $entityMeta,
                columnSpan: 4,
                tileColumns: 3,
                headingIcon: 'mdi:lightbulb-group',
            ),
            'climate_switches' => $this->tileSection(
                $title,
                array_values(array_filter((array) ($cfg['entities'] ?? []))),
                $colors,
                $entityMeta,
                columnSpan: 4,
                tileColumns: 3,
                headingIcon: 'mdi:air-conditioner',
            ),
            'glance', 'scene_row' => $this->tileSection(
                $title,
                array_values(array_filter((array) ($cfg['entities'] ?? []))),
                $colors,
                $entityMeta,
                columnSpan: 4,
                tileColumns: 3,
                headingIcon: $component === 'scene_row' ? 'mdi:palette' : 'mdi:dots-grid',
            ),
            'weather' => filled($cfg['entity'] ?? null) ? [
                'type' => 'grid',
                'column_span' => 2,
                'background' => $this->glass->sectionBackground($colors, 'sidebar'),
                'cards' => [
                    [
                        'type' => 'heading',
                        'heading' => 'Weather',
                        'heading_style' => 'title',
                        'icon' => 'mdi:weather-partly-cloudy',
                    ],
                    [
                        'type' => 'weather-forecast',
                        'entity' => (string) $cfg['entity'],
                        'forecast_type' => 'daily',
                        'grid_options' => ['columns' => 12, 'rows' => 'auto'],
                    ],
                ],
            ] : null,
            'button' => filled($cfg['entity'] ?? null) ? [
                'type' => 'grid',
                'column_span' => 1,
                'background' => $this->glass->sectionBackground($colors, 'accent'),
                'cards' => [[
                    'type' => 'tile',
                    'entity' => (string) $cfg['entity'],
                    'name' => (string) ($cfg['name'] ?? 'Toggle'),
                    'icon' => $this->iconForEntity((string) $cfg['entity'], $entityMeta),
                    'color' => $this->tileColorForEntity((string) $cfg['entity'], $entityMeta),
                    'vertical' => false,
                    'grid_options' => ['columns' => 12],
                ]],
            ] : null,
            'media' => filled($cfg['entity'] ?? null) ? [
                'type' => 'grid',
                'column_span' => 4,
                'background' => $this->glass->sectionBackground($colors, 'accent'),
                'cards' => [
                    [
                        'type' => 'heading',
                        'heading' => 'Media',
                        'heading_style' => 'title',
                        'icon' => 'mdi:play-circle',
                    ],
                    [
                        'type' => 'media-control',
                        'entity' => (string) $cfg['entity'],
                        'grid_options' => ['columns' => 12],
                    ],
                ],
            ] : null,
            default => null,
        };
    }

    /**
     * @param  list<string>  $entities
     * @param  array<string, mixed>  $colors
     * @param  \Illuminate\Support\Collection<string, HaEntity>|null  $entityMeta
     * @return array<string, mixed>|null
     */
    protected function tileSection(
        string $title,
        array $entities,
        array $colors,
        $entityMeta = null,
        int $columnSpan = 4,
        int $tileColumns = 3,
        string $headingIcon = 'mdi:home-outline',
    ): ?array {
        if ($entities === []) {
            return null;
        }

        $cards = [[
            'type' => 'heading',
            'heading' => $title,
            'heading_style' => 'title',
            'icon' => $headingIcon,
        ]];

        foreach (array_slice($entities, 0, 24) as $entityId) {
            $cards[] = [
                'type' => 'tile',
                'entity' => $entityId,
                'icon' => $this->iconForEntity($entityId, $entityMeta),
                'color' => $this->tileColorForEntity($entityId, $entityMeta),
                'vertical' => false,
                'show_entity_picture' => false,
                'grid_options' => [
                    'columns' => max(3, min(6, $tileColumns >= 4 ? 3 : 4)),
                    'rows' => 1,
                ],
            ];
        }

        return [
            'type' => 'grid',
            'column_span' => max(1, min(4, $columnSpan)),
            'background' => $this->glass->sectionBackground($colors),
            'cards' => $cards,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<string, HaEntity>|null  $entityMeta
     */
    protected function iconForEntity(string $entityId, $entityMeta = null): string
    {
        /** @var HaEntity|null $entity */
        $entity = $entityMeta instanceof \Illuminate\Support\Collection
            ? $entityMeta->get($entityId)
            : HaEntity::query()->where('entity_id', $entityId)->first();

        $domain = $entity?->domain ?: (explode('.', $entityId)[0] ?? '');
        $hay = strtolower($entityId.' '.($entity?->friendly_name ?? ''));

        return match (true) {
            str_contains($hay, 'مكيف'),
            str_contains($hay, 'a_c'),
            str_contains($hay, 'a/c'),
            preg_match('/\bac\b/', $hay) === 1,
            str_contains($hay, 'climate'),
            str_contains($hay, 'aircond'),
            str_contains($hay, 'air_conditioner'),
            $domain === 'climate' => 'mdi:air-conditioner',
            str_contains($hay, 'fan'), str_contains($hay, 'fläkt'), $domain === 'fan' => 'mdi:fan',
            str_contains($hay, 'playstation'), str_contains($hay, 'ps5'), str_contains($hay, 'ps4') => 'mdi:sony-playstation',
            str_contains($hay, 'tv'), str_contains($hay, 'television') => 'mdi:television',
            str_contains($hay, 'speaker'), str_contains($hay, 'soundbar') => 'mdi:speaker',
            str_contains($hay, 'dator'), str_contains($hay, 'computer'), preg_match('/\bpc\b/', $hay) === 1 => 'mdi:desktop-classic',
            str_contains($hay, 'monitor'), str_contains($hay, 'screen') => 'mdi:monitor',
            str_contains($hay, 'bath'), str_contains($hay, 'shower') => 'mdi:shower',
            str_contains($hay, 'closet'), str_contains($hay, 'wardrobe') => 'mdi:wardrobe',
            str_contains($hay, 'lock'), $domain === 'lock' => 'mdi:lock',
            str_contains($hay, 'cover'), str_contains($hay, 'curtain'), str_contains($hay, 'blind'), $domain === 'cover' => 'mdi:window-shutter',
            str_contains($hay, 'lamp'), str_contains($hay, 'light'), str_contains($hay, 'lampa'), $domain === 'light' => 'mdi:lightbulb',
            $domain === 'media_player' => 'mdi:play-circle',
            $domain === 'scene' => 'mdi:palette',
            $domain === 'switch' => 'mdi:power',
            $domain === 'input_boolean' => 'mdi:toggle-switch',
            default => 'mdi:home-outline',
        };
    }

    /**
     * @param  \Illuminate\Support\Collection<string, HaEntity>|null  $entityMeta
     */
    protected function tileColorForEntity(string $entityId, $entityMeta = null): string
    {
        $icon = $this->iconForEntity($entityId, $entityMeta);

        return match (true) {
            str_contains($icon, 'lightbulb') => 'amber',
            str_contains($icon, 'air-conditioner'), str_contains($icon, 'thermostat') => 'cyan',
            str_contains($icon, 'fan') => 'teal',
            str_contains($icon, 'play'), str_contains($icon, 'television'), str_contains($icon, 'speaker') => 'deep-purple',
            str_contains($icon, 'playstation') => 'green',
            str_contains($icon, 'power') => 'pink',
            default => 'indigo',
        };
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function studioCard(string $component, array $config = []): array
    {
        return [
            'id' => (string) Str::uuid(),
            'component' => $component,
            'config' => $config,
        ];
    }

    /**
     * @param  Collection<int, HaEntity>  $entities
     * @return list<array<string, mixed>>
     */
    protected function roomViews(Collection $entities, string $homeTitle): array
    {
        $grouped = $entities->groupBy(fn (HaEntity $e) => $e->area_id ?: 'unassigned');
        $views = [];

        $views[] = [
            'id' => 'home',
            'title' => 'Home',
            'icon' => 'mdi:home',
            'cards' => [
                $this->studioCard('welcome', [
                    'title' => $homeTitle,
                    'subtitle' => 'Rooms overview',
                ]),
                $this->studioCard('glance', [
                    'title' => 'On now',
                    'entities' => $entities->filter->isOn()->take(10)->pluck('entity_id')->values()->all(),
                ]),
            ],
        ];

        $i = 0;
        foreach ($grouped as $areaId => $areaEntities) {
            if ($i >= 8) {
                break;
            }
            $title = $areaId === 'unassigned' ? 'Unassigned' : (string) $areaId;
            $views[] = [
                'id' => 'room-'.Str::slug($title).'-'.$i,
                'title' => Str::limit($title, 24, ''),
                'icon' => 'mdi:floor-plan',
                'cards' => [
                    $this->studioCard('section_header', ['title' => $title]),
                    $this->studioCard('entities', [
                        'title' => $title.' devices',
                        'entities' => $areaEntities->take(20)->pluck('entity_id')->values()->all(),
                    ]),
                ],
            ];
            $i++;
        }

        return $views;
    }

    /**
     * @return Collection<int, HaEntity>
     */
    protected function controllableEntities(): Collection
    {
        return HaEntity::query()
            ->whereIn('domain', HaEntity::TOGGLEABLE_DOMAINS)
            ->where(function ($q) {
                $q->whereNull('disabled')->orWhere('disabled', false);
            })
            ->orderBy('friendly_name')
            ->limit(400)
            ->get();
    }
}
