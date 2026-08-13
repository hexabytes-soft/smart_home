<?php

namespace App\Services\HaAi;

use App\Models\HaEntity;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns a Studio document + full theme UI pack into native Lovelace config.
 */
class ThemeDashboardRenderer
{
    public function __construct(
        private readonly LovelaceThemeCatalog $themes,
        private readonly LovelaceGlassStyle $glass,
    ) {}

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function toLovelaceConfig(array $document): array
    {
        $theme = is_array($document['theme'] ?? null) ? $document['theme'] : $this->themes->defaultThemeState();
        $colors = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];
        $ui = $this->themes->resolveUi($theme);
        $themeName = (string) ($theme['name'] ?? 'Studio');
        $background = $this->glass->gradient($colors, (string) ($ui['gradient'] ?? 'diagonal'));
        $accent = $this->glass->hex((string) ($colors['accent'] ?? '#db2777'));

        /** @var Collection<string, HaEntity> $entityMeta */
        $entityMeta = HaEntity::query()
            ->get(['entity_id', 'friendly_name', 'domain'])
            ->keyBy('entity_id');

        $views = [];
        foreach ($document['views'] ?? [] as $view) {
            if (! is_array($view)) {
                continue;
            }
            $views[] = $this->renderView($view, $document, $themeName, $colors, $ui, $accent, $background, $entityMeta);
        }

        if ($views === []) {
            $views[] = [
                'title' => 'Home',
                'path' => 'home',
                'icon' => 'mdi:home',
                'type' => 'sections',
                'max_columns' => 4,
                'background' => $background,
                'sections' => [[
                    'type' => 'grid',
                    'column_span' => 4,
                    'cards' => [['type' => 'markdown', 'content' => '### Empty dashboard']],
                ]],
            ];
        }

        return [
            'title' => (string) ($document['title'] ?? 'Client Home'),
            'views' => $views,
        ];
    }

    /**
     * @param  array<string, mixed>  $view
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $colors
     * @param  array<string, mixed>  $ui
     * @param  Collection<string, HaEntity>  $entityMeta
     * @return array<string, mixed>
     */
    protected function renderView(
        array $view,
        array $document,
        string $themeName,
        array $colors,
        array $ui,
        string $accent,
        string $background,
        Collection $entityMeta,
    ): array {
        $headerTitle = (string) ($document['title'] ?? 'Home');
        $headerSubtitle = $themeName;
        $weatherEntity = null;
        $mediaEntity = null;
        /** @var list<array{component:string,title:string,entities:list<string>}> $groups */
        $groups = [];

        foreach ($view['cards'] ?? [] as $card) {
            if (! is_array($card)) {
                continue;
            }
            $component = (string) ($card['component'] ?? '');
            $cfg = is_array($card['config'] ?? null) ? $card['config'] : [];

            if ($component === 'welcome') {
                $headerTitle = (string) ($cfg['title'] ?? $headerTitle);
                $headerSubtitle = (string) ($cfg['subtitle'] ?? $headerSubtitle);
                continue;
            }
            if ($component === 'weather' && filled($cfg['entity'] ?? null)) {
                $weatherEntity = (string) $cfg['entity'];
                continue;
            }
            if ($component === 'media' && filled($cfg['entity'] ?? null)) {
                $mediaEntity = (string) $cfg['entity'];
                continue;
            }
            if (in_array($component, ['lights', 'entities', 'climate_switches', 'glance', 'scene_row'], true)) {
                $entities = array_values(array_filter((array) ($cfg['entities'] ?? []), 'is_string'));
                if ($entities !== []) {
                    $groups[] = [
                        'component' => $component,
                        'title' => (string) ($cfg['title'] ?? Str::headline($component)),
                        'entities' => array_slice($entities, 0, 24),
                    ];
                }
            }
        }

        $path = Str::slug((string) ($view['id'] ?? $view['title'] ?? 'home')) ?: 'home';
        $layout = (string) ($ui['layout'] ?? 'hero');
        $columns = (int) ($ui['columns'] ?? 4);

        if ($layout === 'sidebar') {
            return $this->sidebarView($view, $path, $headerTitle, $headerSubtitle, $weatherEntity, $mediaEntity, $groups, $colors, $ui, $background, $entityMeta);
        }

        if ($layout === 'masonry' || $layout === 'list' && ($ui['card'] ?? '') === 'entities' && $columns <= 2) {
            // list uses sections with full-width entity cards; masonry uses classic cards
        }

        if (in_array($layout, ['list', 'minimal'], true) || ($ui['card'] ?? '') === 'entities') {
            return $this->listView($view, $path, $headerTitle, $headerSubtitle, $weatherEntity, $mediaEntity, $groups, $colors, $ui, $accent, $background, $entityMeta, $columns);
        }

        return $this->sectionsView($view, $path, $headerTitle, $headerSubtitle, $weatherEntity, $mediaEntity, $groups, $colors, $ui, $accent, $background, $entityMeta, $columns, $layout);
    }

    /**
     * @param  list<array{component:string,title:string,entities:list<string>}>  $groups
     * @param  array<string, mixed>  $colors
     * @param  array<string, mixed>  $ui
     * @param  Collection<string, HaEntity>  $entityMeta
     * @return array<string, mixed>
     */
    protected function sectionsView(
        array $view,
        string $path,
        string $headerTitle,
        string $headerSubtitle,
        ?string $weatherEntity,
        ?string $mediaEntity,
        array $groups,
        array $colors,
        array $ui,
        string $accent,
        string $background,
        Collection $entityMeta,
        int $columns,
        string $layout,
    ): array {
        $sections = [];
        $order = (string) ($ui['order'] ?? 'media_mid');
        $header = (string) ($ui['header'] ?? 'clock_weather');

        $hero = $this->heroSection($header, $headerTitle, $headerSubtitle, $weatherEntity, $colors, $accent, $layout);
        $media = $mediaEntity ? $this->mediaSection($mediaEntity, $colors, $layout === 'bento' ? 2 : 4) : null;
        $deviceSections = [];
        foreach ($groups as $group) {
            $deviceSections[] = $this->deviceSection($group, $colors, $ui, $entityMeta, $layout);
        }

        $blocks = [];
        if ($header !== 'media_banner') {
            $blocks[] = ['type' => 'hero', 'section' => $hero];
        }
        if ($order === 'media_first' && $media) {
            $blocks[] = ['type' => 'media', 'section' => $media];
        }
        if ($header === 'media_banner' && $media) {
            array_unshift($blocks, ['type' => 'media', 'section' => $media]);
            $blocks[] = ['type' => 'hero', 'section' => $hero];
        }
        if ($order === 'climate_first') {
            usort($deviceSections, fn ($a, $b) => (($a['_kind'] ?? '') === 'climate' ? 0 : 1) <=> (($b['_kind'] ?? '') === 'climate' ? 0 : 1));
        }
        if ($order === 'status_first') {
            usort($deviceSections, fn ($a, $b) => (($a['_kind'] ?? '') === 'other' ? 0 : 1) <=> (($b['_kind'] ?? '') === 'other' ? 0 : 1));
        }
        foreach ($deviceSections as $section) {
            unset($section['_kind']);
            $blocks[] = ['type' => 'devices', 'section' => $section];
        }
        if ($order === 'media_mid' && $media && ! collect($blocks)->contains(fn ($b) => $b['type'] === 'media')) {
            // insert media after first device group
            $out = [];
            $inserted = false;
            foreach ($blocks as $i => $block) {
                $out[] = $block;
                if (! $inserted && $block['type'] === 'devices') {
                    $out[] = ['type' => 'media', 'section' => $media];
                    $inserted = true;
                }
            }
            if (! $inserted) {
                $out[] = ['type' => 'media', 'section' => $media];
            }
            $blocks = $out;
        } elseif ($media && ! collect($blocks)->contains(fn ($b) => $b['type'] === 'media')) {
            $blocks[] = ['type' => 'media', 'section' => $media];
        }

        foreach ($blocks as $block) {
            $sections[] = $block['section'];
        }

        if ($sections === []) {
            $sections[] = [
                'type' => 'grid',
                'column_span' => 4,
                'cards' => [['type' => 'markdown', 'content' => '### Empty view', 'grid_options' => ['columns' => 12]]],
            ];
        }

        // Bento: alternate column spans
        if ($layout === 'bento') {
            foreach ($sections as $i => $section) {
                if (($section['type'] ?? '') === 'grid' && ($section['column_span'] ?? 4) < 4) {
                    continue;
                }
                if ($i > 0 && ($section['_kind'] ?? '') !== 'hero') {
                    $sections[$i]['column_span'] = ($i % 2 === 0) ? 2 : 2;
                }
            }
        }

        if ($layout === 'dense') {
            $columns = max($columns, 4);
        }

        return [
            'title' => (string) ($view['title'] ?? 'Home'),
            'path' => $path,
            'icon' => (string) ($view['icon'] ?? 'mdi:home'),
            'type' => 'sections',
            'max_columns' => max(2, min(4, $columns)),
            'dense_section_placement' => ($ui['density'] ?? 'cozy') === 'compact',
            'background' => $background,
            'sections' => $sections,
        ];
    }

    /**
     * @param  list<array{component:string,title:string,entities:list<string>}>  $groups
     * @param  array<string, mixed>  $colors
     * @param  array<string, mixed>  $ui
     * @param  Collection<string, HaEntity>  $entityMeta
     * @return array<string, mixed>
     */
    protected function listView(
        array $view,
        string $path,
        string $headerTitle,
        string $headerSubtitle,
        ?string $weatherEntity,
        ?string $mediaEntity,
        array $groups,
        array $colors,
        array $ui,
        string $accent,
        string $background,
        Collection $entityMeta,
        int $columns,
    ): array {
        $sections = [];
        $sections[] = [
            'type' => 'grid',
            'column_span' => 4,
            'background' => $this->glass->sectionBackground($colors, 'sidebar'),
            'cards' => array_values(array_filter([
                [
                    'type' => 'markdown',
                    'content' => "# {$headerTitle}\n**{$headerSubtitle}**",
                    'grid_options' => ['columns' => $weatherEntity ? 7 : 12],
                ],
                $weatherEntity ? [
                    'type' => 'weather-forecast',
                    'entity' => $weatherEntity,
                    'forecast_type' => 'daily',
                    'grid_options' => ['columns' => 5],
                ] : null,
            ])),
        ];

        if ($mediaEntity) {
            $sections[] = $this->mediaSection($mediaEntity, $colors, 4);
        }

        foreach ($groups as $group) {
            $sections[] = [
                'type' => 'grid',
                'column_span' => max(2, min(4, $columns === 2 ? 2 : 4)),
                'background' => $this->glass->sectionBackground($colors),
                'cards' => [
                    [
                        'type' => 'entities',
                        'title' => $group['title'],
                        'show_header_toggle' => true,
                        'entities' => array_map(fn ($id) => [
                            'entity' => $id,
                            'icon' => $this->iconForEntity($id, $entityMeta, (string) ($ui['icons'] ?? 'glow')),
                        ], $group['entities']),
                        'grid_options' => ['columns' => 12],
                    ],
                ],
            ];
        }

        return [
            'title' => (string) ($view['title'] ?? 'Home'),
            'path' => $path,
            'icon' => (string) ($view['icon'] ?? 'mdi:home'),
            'type' => 'sections',
            'max_columns' => max(2, min(4, $columns)),
            'background' => $background,
            'sections' => $sections,
        ];
    }

    /**
     * @param  list<array{component:string,title:string,entities:list<string>}>  $groups
     * @param  array<string, mixed>  $colors
     * @param  array<string, mixed>  $ui
     * @param  Collection<string, HaEntity>  $entityMeta
     * @return array<string, mixed>
     */
    protected function sidebarView(
        array $view,
        string $path,
        string $headerTitle,
        string $headerSubtitle,
        ?string $weatherEntity,
        ?string $mediaEntity,
        array $groups,
        array $colors,
        array $ui,
        string $background,
        Collection $entityMeta,
    ): array {
        $sidebar = [[
            'type' => 'markdown',
            'content' => "## {$headerTitle}\n**{$headerSubtitle}**\n\n_Executive view_",
            'view_layout' => ['position' => 'sidebar'],
        ]];
        if ($weatherEntity) {
            $sidebar[] = [
                'type' => 'weather-forecast',
                'entity' => $weatherEntity,
                'forecast_type' => 'daily',
                'view_layout' => ['position' => 'sidebar'],
            ];
        }

        $main = [];
        if ($mediaEntity) {
            $main[] = ['type' => 'media-control', 'entity' => $mediaEntity];
        }
        foreach ($groups as $group) {
            $main[] = [
                'type' => 'entities',
                'title' => $group['title'],
                'entities' => array_map(fn ($id) => [
                    'entity' => $id,
                    'icon' => $this->iconForEntity($id, $entityMeta, (string) ($ui['icons'] ?? 'bold')),
                ], $group['entities']),
            ];
        }

        return [
            'title' => (string) ($view['title'] ?? 'Home'),
            'path' => $path,
            'icon' => (string) ($view['icon'] ?? 'mdi:home'),
            'type' => 'sidebar',
            'background' => $background,
            'cards' => array_merge($sidebar, $main !== [] ? $main : [['type' => 'markdown', 'content' => '### Add devices']]),
        ];
    }

    /**
     * @param  array<string, mixed>  $colors
     * @return array<string, mixed>
     */
    protected function heroSection(
        string $header,
        string $title,
        string $subtitle,
        ?string $weatherEntity,
        array $colors,
        string $accent,
        string $layout,
    ): array {
        $span = $layout === 'bento' ? 4 : 4;
        if ($header === 'weather_first' && $weatherEntity) {
            return [
                'type' => 'grid',
                'column_span' => $span,
                'background' => $this->glass->sectionBackground($colors, 'sidebar'),
                'cards' => [
                    [
                        'type' => 'weather-forecast',
                        'entity' => $weatherEntity,
                        'forecast_type' => 'daily',
                        'grid_options' => ['columns' => 7, 'rows' => 'auto'],
                    ],
                    [
                        'type' => 'markdown',
                        'content' => "## {$title}\n<font color=\"{$accent}\">{$subtitle}</font>",
                        'grid_options' => ['columns' => 5],
                    ],
                ],
            ];
        }

        if ($header === 'chips') {
            return [
                'type' => 'grid',
                'column_span' => $span,
                'background' => $this->glass->sectionBackground($colors, 'accent'),
                'cards' => [[
                    'type' => 'markdown',
                    'content' => "# {$title}\n`{$subtitle}` · live",
                    'grid_options' => ['columns' => 12],
                ]],
            ];
        }

        if ($header === 'title_only') {
            return [
                'type' => 'grid',
                'column_span' => $span,
                'cards' => [[
                    'type' => 'markdown',
                    'content' => "# {$title}\n{$subtitle}",
                    'grid_options' => ['columns' => 12],
                ]],
            ];
        }

        // clock_weather / title_weather / media_banner fallback
        $cards = [[
            'type' => 'markdown',
            'content' => "# {$title}\n### <font color=\"{$accent}\">{$subtitle}</font>\n\nGood day",
            'grid_options' => ['columns' => $weatherEntity ? 6 : 12, 'rows' => 'auto'],
        ]];
        if ($weatherEntity) {
            $cards[] = [
                'type' => 'weather-forecast',
                'entity' => $weatherEntity,
                'forecast_type' => 'daily',
                'grid_options' => ['columns' => 6, 'rows' => 'auto'],
            ];
        }

        return [
            'type' => 'grid',
            'column_span' => $span,
            'background' => $this->glass->sectionBackground($colors, 'sidebar'),
            'cards' => $cards,
        ];
    }

    /**
     * @param  array<string, mixed>  $colors
     * @return array<string, mixed>
     */
    protected function mediaSection(string $entity, array $colors, int $span = 4): array
    {
        return [
            'type' => 'grid',
            'column_span' => max(1, min(4, $span)),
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
                    'entity' => $entity,
                    'grid_options' => ['columns' => 12],
                ],
            ],
        ];
    }

    /**
     * @param  array{component:string,title:string,entities:list<string>}  $group
     * @param  array<string, mixed>  $colors
     * @param  array<string, mixed>  $ui
     * @param  Collection<string, HaEntity>  $entityMeta
     * @return array<string, mixed>
     */
    protected function deviceSection(array $group, array $colors, array $ui, Collection $entityMeta, string $layout): array
    {
        $icons = (string) ($ui['icons'] ?? 'glow');
        $density = (string) ($ui['density'] ?? 'cozy');
        $shape = $this->resolveShape($ui);

        $headingIcon = match ($group['component']) {
            'climate_switches' => 'mdi:air-conditioner',
            'scene_row' => 'mdi:palette',
            'glance' => 'mdi:dots-grid',
            default => 'mdi:lightbulb-group',
        };

        $cards = [[
            'type' => 'heading',
            'heading' => $group['title'].' · '.$this->shapeLabel($shape),
            'heading_style' => 'title',
            'icon' => $headingIcon,
        ]];

        $cards = array_merge($cards, $this->shapedDeviceCards($group['entities'], $shape, $density, $icons, $entityMeta));

        $span = match ($layout) {
            'dense' => 4,
            'bento' => 2,
            'minimal' => 4,
            default => 4,
        };

        return [
            'type' => 'grid',
            'column_span' => $span,
            'background' => $this->glass->sectionBackground($colors),
            'cards' => $cards,
            '_kind' => str_contains($group['component'], 'climate') ? 'climate'
                : (in_array($group['component'], ['glance', 'scene_row'], true) ? 'other' : 'lights'),
        ];
    }

    /**
     * @param  array<string, mixed>  $ui
     */
    protected function resolveShape(array $ui): string
    {
        $shape = (string) ($ui['shape'] ?? '');
        if (in_array($shape, ['rect', 'square', 'circle', 'chip', 'pill', 'list', 'block'], true)) {
            return $shape;
        }

        // Fallbacks from older theme fields
        if (($ui['card'] ?? '') === 'entities') {
            return 'list';
        }
        if (($ui['card'] ?? '') === 'button') {
            return (($ui['radius'] ?? '') === 'pill') ? 'circle' : 'square';
        }
        if (! empty($ui['vertical'])) {
            return 'block';
        }

        return 'rect';
    }

    protected function shapeLabel(string $shape): string
    {
        return match ($shape) {
            'square' => 'squares',
            'block' => 'blocks',
            'circle' => 'circles',
            'chip' => 'chips',
            'pill' => 'pills',
            'list' => 'list',
            default => 'rows',
        };
    }

    /**
     * Build device cards in different geometric styles for HA publish.
     *
     * @param  list<string>  $entities
     * @param  Collection<string, HaEntity>  $entityMeta
     * @return list<array<string, mixed>>
     */
    protected function shapedDeviceCards(
        array $entities,
        string $shape,
        string $density,
        string $icons,
        Collection $entityMeta,
    ): array {
        $cols = match ($density) {
            'compact' => 4,
            'spacious' => 2,
            default => 3,
        };

        return match ($shape) {
            // قائمة صفوف
            'list' => [[
                'type' => 'entities',
                'show_header_toggle' => true,
                'entities' => array_map(fn ($id) => [
                    'entity' => $id,
                    'icon' => $this->iconForEntity($id, $entityMeta, $icons),
                ], $entities),
                'grid_options' => ['columns' => 12],
            ]],

            // دوائر / مربعات أيقونة (glance = circular icons in HA)
            'chip', 'circle' => [[
                'type' => 'glance',
                'show_name' => true,
                'show_state' => true,
                'show_icon' => true,
                'columns' => max(3, min(6, count($entities) ?: 4)),
                'entities' => array_map(fn ($id) => [
                    'entity' => $id,
                    'icon' => $this->iconForEntity($id, $entityMeta, $icons),
                    'tap_action' => ['action' => 'toggle'],
                    'hold_action' => ['action' => 'more-info'],
                ], $entities),
                'grid_options' => ['columns' => 12],
            ]],

            // أزرار مربعة (grid square)
            'square' => [[
                'type' => 'grid',
                'columns' => $cols,
                'square' => true,
                'cards' => array_map(fn ($id) => [
                    'type' => 'button',
                    'entity' => $id,
                    'name' => $entityMeta->get($id)?->friendly_name ?: $id,
                    'icon' => $this->iconForEntity($id, $entityMeta, $icons),
                    'show_name' => true,
                    'show_state' => true,
                    'show_icon' => true,
                    'tap_action' => ['action' => 'toggle'],
                    'hold_action' => ['action' => 'more-info'],
                ], $entities),
            ]],

            // حبوب أفقية
            'pill' => [[
                'type' => 'grid',
                'columns' => $density === 'spacious' ? 2 : 3,
                'square' => false,
                'cards' => array_map(fn ($id) => [
                    'type' => 'button',
                    'entity' => $id,
                    'name' => $entityMeta->get($id)?->friendly_name ?: $id,
                    'icon' => $this->iconForEntity($id, $entityMeta, $icons),
                    'show_name' => true,
                    'show_state' => true,
                    'show_icon' => true,
                    'tap_action' => ['action' => 'toggle'],
                    'hold_action' => ['action' => 'more-info'],
                ], $entities),
            ]],

            // بلاطات عمودية (مربعات تقريباً)
            'block' => array_map(fn ($id) => [
                'type' => 'tile',
                'entity' => $id,
                'icon' => $this->iconForEntity($id, $entityMeta, $icons),
                'color' => $this->tileColorForEntity($id, $entityMeta),
                'vertical' => true,
                'grid_options' => [
                    'columns' => match ($density) {
                        'compact' => 3,
                        'spacious' => 6,
                        default => 4,
                    },
                    'rows' => 2,
                ],
            ], $entities),

            // مستطيلات أفقية
            default => array_map(fn ($id) => [
                'type' => 'tile',
                'entity' => $id,
                'icon' => $this->iconForEntity($id, $entityMeta, $icons),
                'color' => $this->tileColorForEntity($id, $entityMeta),
                'vertical' => false,
                'grid_options' => [
                    'columns' => match ($density) {
                        'compact' => 3,
                        'spacious' => 6,
                        default => 4,
                    },
                    'rows' => 1,
                ],
            ], $entities),
        };
    }

    /**
     * @param  Collection<string, HaEntity>  $entityMeta
     */
    protected function iconForEntity(string $entityId, Collection $entityMeta, string $pack = 'glow'): string
    {
        $entity = $entityMeta->get($entityId);
        $domain = $entity?->domain ?: (explode('.', $entityId)[0] ?? '');
        $hay = strtolower($entityId.' '.($entity?->friendly_name ?? ''));

        $base = match (true) {
            str_contains($hay, 'مكيف'), str_contains($hay, 'a_c'), str_contains($hay, 'a/c'),
            preg_match('/\bac\b/', $hay) === 1, str_contains($hay, 'climate'),
            str_contains($hay, 'aircond'), $domain === 'climate' => 'air-conditioner',
            str_contains($hay, 'fan'), $domain === 'fan' => 'fan',
            str_contains($hay, 'playstation'), str_contains($hay, 'ps5') => 'sony-playstation',
            str_contains($hay, 'tv'), str_contains($hay, 'television') => 'television',
            str_contains($hay, 'speaker') => 'speaker',
            str_contains($hay, 'dator'), str_contains($hay, 'computer'), preg_match('/\bpc\b/', $hay) === 1 => 'desktop-classic',
            str_contains($hay, 'bath'), str_contains($hay, 'shower') => 'shower',
            str_contains($hay, 'lock'), $domain === 'lock' => 'lock',
            str_contains($hay, 'cover'), $domain === 'cover' => 'window-shutter',
            str_contains($hay, 'lamp'), str_contains($hay, 'light'), $domain === 'light' => 'lightbulb',
            $domain === 'media_player' => 'play-circle',
            $domain === 'scene' => 'palette',
            $domain === 'switch' => 'power',
            default => 'home-outline',
        };

        // Icon pack variants (still MDI — HA-safe)
        return match ($pack) {
            'outline' => 'mdi:'.match ($base) {
                'lightbulb' => 'lightbulb-outline',
                'air-conditioner' => 'snowflake',
                'fan' => 'fan',
                'power' => 'power-plug-outline',
                'play-circle' => 'play-circle-outline',
                default => $base,
            },
            'bold' => 'mdi:'.match ($base) {
                'lightbulb' => 'lightbulb-on',
                'air-conditioner' => 'air-conditioner',
                'power' => 'power',
                default => $base,
            },
            'neon', 'soft', 'glow' => 'mdi:'.$base,
            default => 'mdi:'.$base,
        };
    }

    /**
     * @param  Collection<string, HaEntity>  $entityMeta
     */
    protected function tileColorForEntity(string $entityId, Collection $entityMeta): string
    {
        $icon = $this->iconForEntity($entityId, $entityMeta, 'glow');

        return match (true) {
            str_contains($icon, 'lightbulb') => 'amber',
            str_contains($icon, 'air-conditioner'), str_contains($icon, 'snowflake') => 'cyan',
            str_contains($icon, 'fan') => 'teal',
            str_contains($icon, 'play'), str_contains($icon, 'television') => 'deep-purple',
            str_contains($icon, 'playstation') => 'green',
            str_contains($icon, 'power') => 'pink',
            default => 'indigo',
        };
    }
}
