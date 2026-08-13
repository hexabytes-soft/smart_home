<?php

namespace App\Services\HaAi;

/**
 * Full dashboard themes — not just colors.
 * Each theme packs layout, cards, icons, header, density, fonts, gradient style.
 * Inspired by common HA dashboard styles (Mushroom, Bubble, Minimalist, iOS, Noctis, etc.).
 */
class LovelaceThemeCatalog
{
    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return [
            $this->theme('aurora_glass', 'Aurora Glass', 'Reference aurora: hero + weather, soft glass tiles.', [
                '#1a0533', '#4c1d95', '#db2777', '#fb923c', '#ffffff', '#f5d0fe', 'rgba(18,10,36,0.38)', 'rgba(255,255,255,0.18)', 'rgba(219,39,119,0.28)',
            ], 'dark', [
                'layout' => 'hero', 'card' => 'tile', 'shape' => 'rect', 'density' => 'cozy', 'columns' => 4,
                'header' => 'clock_weather', 'order' => 'media_mid', 'icons' => 'glow',
                'gradient' => 'diagonal', 'radius' => 'soft', 'font' => 'modern', 'vertical' => false,
            ]),
            $this->theme('mushroom_soft', 'Mushroom Soft', 'Vertical square tiles (مربعات).', [
                '#14121c', '#1e1a2e', '#7c6af7', '#b8a9ff', '#f5f3ff', '#c4b5fd', 'rgba(30,26,46,0.75)', 'rgba(124,106,247,0.25)', 'rgba(124,106,247,0.18)',
            ], 'dark', [
                'layout' => 'sections', 'card' => 'tile', 'shape' => 'block', 'density' => 'cozy', 'columns' => 3,
                'header' => 'title_weather', 'order' => 'lights_first', 'icons' => 'soft',
                'gradient' => 'radial', 'radius' => 'soft', 'font' => 'modern', 'vertical' => true,
            ]),
            $this->theme('bubble_night', 'Bubble Night', 'Round circle controls (دوائر).', [
                '#0a0a12', '#161625', '#5b8cff', '#9ec1ff', '#eef3ff', '#93c5fd', 'rgba(22,22,40,0.8)', 'rgba(91,140,255,0.3)', 'rgba(91,140,255,0.2)',
            ], 'dark', [
                'layout' => 'dense', 'card' => 'button', 'shape' => 'circle', 'density' => 'compact', 'columns' => 4,
                'header' => 'chips', 'order' => 'status_first', 'icons' => 'bold',
                'gradient' => 'mesh', 'radius' => 'pill', 'font' => 'modern', 'vertical' => false,
            ]),
            $this->theme('ios_daylight', 'iOS Daylight', 'Soft pill buttons.', [
                '#eef1f6', '#ffffff', '#007aff', '#5ac8fa', '#111827', '#6b7280', 'rgba(255,255,255,0.92)', 'rgba(0,122,255,0.18)', 'rgba(0,122,255,0.12)',
            ], 'light', [
                'layout' => 'hero', 'card' => 'button', 'shape' => 'pill', 'density' => 'spacious', 'columns' => 3,
                'header' => 'clock_weather', 'order' => 'lights_first', 'icons' => 'outline',
                'gradient' => 'vertical', 'radius' => 'pill', 'font' => 'modern', 'vertical' => false,
            ]),
            $this->theme('noctis_pro', 'Noctis Pro', 'Classic entity list rows.', [
                '#0d1117', '#161b22', '#58a6ff', '#79c0ff', '#e6edf3', '#8b949e', 'rgba(22,27,34,0.95)', 'rgba(88,166,255,0.22)', 'rgba(88,166,255,0.12)',
            ], 'dark', [
                'layout' => 'list', 'card' => 'entities', 'shape' => 'list', 'density' => 'compact', 'columns' => 2,
                'header' => 'title_only', 'order' => 'lights_first', 'icons' => 'outline',
                'gradient' => 'solid', 'radius' => 'sharp', 'font' => 'mono', 'vertical' => false,
            ]),
            $this->theme('minimal_snow', 'Minimal Snow', 'Clean list rows.', [
                '#f7f7f8', '#ffffff', '#111111', '#444444', '#111111', '#737373', 'rgba(255,255,255,0.98)', 'rgba(0,0,0,0.08)', 'rgba(0,0,0,0.04)',
            ], 'light', [
                'layout' => 'minimal', 'card' => 'entities', 'shape' => 'list', 'density' => 'spacious', 'columns' => 2,
                'header' => 'title_only', 'order' => 'lights_first', 'icons' => 'outline',
                'gradient' => 'solid', 'radius' => 'sharp', 'font' => 'modern', 'vertical' => false,
            ]),
            $this->theme('cyber_neon', 'Cyber Neon', 'Neon square button grid.', [
                '#050510', '#12081f', '#39ff14', '#ff00e5', '#f0fff4', '#a3e635', 'rgba(10,8,24,0.85)', 'rgba(57,255,20,0.35)', 'rgba(255,0,229,0.25)',
            ], 'dark', [
                'layout' => 'dense', 'card' => 'button', 'shape' => 'square', 'density' => 'compact', 'columns' => 4,
                'header' => 'chips', 'order' => 'status_first', 'icons' => 'neon',
                'gradient' => 'mesh', 'radius' => 'sharp', 'font' => 'mono', 'vertical' => false,
            ]),
            $this->theme('coastal_breeze', 'Coastal Breeze', 'Vertical square blocks.', [
                '#e7f6f8', '#f7fcfd', '#0ea5e9', '#67e8f9', '#0f172a', '#64748b', 'rgba(255,255,255,0.9)', 'rgba(14,165,233,0.2)', 'rgba(14,165,233,0.12)',
            ], 'light', [
                'layout' => 'hero', 'card' => 'tile', 'shape' => 'block', 'density' => 'spacious', 'columns' => 3,
                'header' => 'weather_first', 'order' => 'climate_first', 'icons' => 'soft',
                'gradient' => 'horizontal', 'radius' => 'soft', 'font' => 'display', 'vertical' => true,
            ]),
            $this->theme('loft_industrial', 'Loft Industrial', 'Industrial list rows.', [
                '#1a1a1a', '#2a2a2a', '#c4a574', '#e7d3b0', '#f5f5f4', '#a8a29e', 'rgba(42,42,42,0.92)', 'rgba(196,165,116,0.28)', 'rgba(196,165,116,0.14)',
            ], 'dark', [
                'layout' => 'list', 'card' => 'entities', 'shape' => 'list', 'density' => 'cozy', 'columns' => 2,
                'header' => 'title_only', 'order' => 'lights_first', 'icons' => 'bold',
                'gradient' => 'solid', 'radius' => 'sharp', 'font' => 'serif', 'vertical' => false,
            ]),
            $this->theme('villa_sun', 'Villa Sun', 'Wide rectangle tiles.', [
                '#fff7ed', '#fffbeb', '#d97706', '#fbbf24', '#1c1917', '#78716c', 'rgba(255,251,235,0.94)', 'rgba(217,119,6,0.22)', 'rgba(251,191,36,0.16)',
            ], 'light', [
                'layout' => 'hero', 'card' => 'tile', 'shape' => 'rect', 'density' => 'cozy', 'columns' => 4,
                'header' => 'clock_weather', 'order' => 'media_mid', 'icons' => 'glow',
                'gradient' => 'diagonal', 'radius' => 'soft', 'font' => 'display', 'vertical' => false,
            ]),
            $this->theme('theater_noir', 'Theater Noir', 'Cinema square pads.', [
                '#050505', '#141414', '#ef4444', '#fca5a5', '#fafafa', '#a3a3a3', 'rgba(20,20,20,0.9)', 'rgba(239,68,68,0.3)', 'rgba(239,68,68,0.18)',
            ], 'dark', [
                'layout' => 'media', 'card' => 'button', 'shape' => 'square', 'density' => 'cozy', 'columns' => 3,
                'header' => 'media_banner', 'order' => 'media_first', 'icons' => 'bold',
                'gradient' => 'radial', 'radius' => 'soft', 'font' => 'display', 'vertical' => false,
            ]),
            $this->theme('zen_garden', 'Zen Garden', 'Calm vertical blocks.', [
                '#f4f7f2', '#ffffff', '#4d7c5a', '#a3c9a8', '#1f2933', '#6b7280', 'rgba(255,255,255,0.95)', 'rgba(77,124,90,0.2)', 'rgba(77,124,90,0.1)',
            ], 'light', [
                'layout' => 'minimal', 'card' => 'tile', 'shape' => 'block', 'density' => 'spacious', 'columns' => 2,
                'header' => 'title_weather', 'order' => 'climate_first', 'icons' => 'soft',
                'gradient' => 'vertical', 'radius' => 'soft', 'font' => 'serif', 'vertical' => true,
            ]),
            $this->theme('metro_pulse', 'Metro Pulse', 'Dense square metro grid.', [
                '#0b1020', '#172554', '#f59e0b', '#fde68a', '#fff7ed', '#fdba74', 'rgba(23,37,84,0.75)', 'rgba(245,158,11,0.3)', 'rgba(245,158,11,0.18)',
            ], 'dark', [
                'layout' => 'dense', 'card' => 'button', 'shape' => 'square', 'density' => 'compact', 'columns' => 4,
                'header' => 'chips', 'order' => 'status_first', 'icons' => 'bold',
                'gradient' => 'horizontal', 'radius' => 'sharp', 'font' => 'modern', 'vertical' => false,
            ]),
            $this->theme('arctic_frost', 'Arctic Frost', 'Circular glance chips (دوائر).', [
                '#f0f9ff', '#ffffff', '#0284c7', '#7dd3fc', '#0c4a6e', '#64748b', 'rgba(255,255,255,0.95)', 'rgba(2,132,199,0.18)', 'rgba(125,211,252,0.16)',
            ], 'light', [
                'layout' => 'sections', 'card' => 'button', 'shape' => 'chip', 'density' => 'cozy', 'columns' => 4,
                'header' => 'weather_first', 'order' => 'lights_first', 'icons' => 'outline',
                'gradient' => 'radial', 'radius' => 'pill', 'font' => 'modern', 'vertical' => false,
            ]),
            $this->theme('desert_mirage', 'Desert Mirage', 'Tall square blocks.', [
                '#2a1810', '#4a2c1a', '#ea580c', '#fdba74', '#fff7ed', '#fdba74', 'rgba(42,24,16,0.72)', 'rgba(234,88,12,0.28)', 'rgba(253,186,116,0.18)',
            ], 'dark', [
                'layout' => 'hero', 'card' => 'tile', 'shape' => 'block', 'density' => 'cozy', 'columns' => 3,
                'header' => 'clock_weather', 'order' => 'climate_first', 'icons' => 'glow',
                'gradient' => 'diagonal', 'radius' => 'soft', 'font' => 'serif', 'vertical' => true,
            ]),
            $this->theme('midnight_ops', 'Midnight Ops', 'Ops list rows.', [
                '#020617', '#0f172a', '#22d3ee', '#67e8f9', '#ecfeff', '#94a3b8', 'rgba(15,23,42,0.92)', 'rgba(34,211,238,0.28)', 'rgba(34,211,238,0.14)',
            ], 'dark', [
                'layout' => 'list', 'card' => 'entities', 'shape' => 'list', 'density' => 'compact', 'columns' => 2,
                'header' => 'chips', 'order' => 'status_first', 'icons' => 'outline',
                'gradient' => 'solid', 'radius' => 'sharp', 'font' => 'mono', 'vertical' => false,
            ]),
            $this->theme('candy_pop', 'Candy Pop', 'Big round bubbles (دوائر).', [
                '#2b123c', '#4c1d95', '#f472b6', '#fbbf24', '#fff1f2', '#fbcfe8', 'rgba(76,29,149,0.45)', 'rgba(244,114,182,0.35)', 'rgba(251,191,36,0.2)',
            ], 'dark', [
                'layout' => 'dense', 'card' => 'button', 'shape' => 'circle', 'density' => 'spacious', 'columns' => 3,
                'header' => 'clock_weather', 'order' => 'media_mid', 'icons' => 'neon',
                'gradient' => 'mesh', 'radius' => 'pill', 'font' => 'display', 'vertical' => true,
            ]),
            $this->theme('executive_suite', 'Executive Suite', 'Boardroom list.', [
                '#111827', '#1f2937', '#c9a227', '#e8d48b', '#f9fafb', '#9ca3af', 'rgba(31,41,55,0.9)', 'rgba(201,162,39,0.28)', 'rgba(201,162,39,0.14)',
            ], 'dark', [
                'layout' => 'sidebar', 'card' => 'entities', 'shape' => 'list', 'density' => 'cozy', 'columns' => 3,
                'header' => 'title_weather', 'order' => 'lights_first', 'icons' => 'bold',
                'gradient' => 'solid', 'radius' => 'sharp', 'font' => 'serif', 'vertical' => false,
            ]),
            $this->theme('family_hub', 'Family Hub', 'Family rectangle tiles.', [
                '#1e1b4b', '#312e81', '#38bdf8', '#a78bfa', '#eef2ff', '#c7d2fe', 'rgba(49,46,129,0.55)', 'rgba(56,189,248,0.28)', 'rgba(167,139,250,0.2)',
            ], 'dark', [
                'layout' => 'hero', 'card' => 'tile', 'shape' => 'rect', 'density' => 'cozy', 'columns' => 4,
                'header' => 'clock_weather', 'order' => 'media_first', 'icons' => 'glow',
                'gradient' => 'diagonal', 'radius' => 'soft', 'font' => 'modern', 'vertical' => false,
            ]),
            $this->theme('studio_bento', 'Studio Bento', 'Bento square pads.', [
                '#0c0a09', '#1c1917', '#f43f5e', '#fb923c', '#fff1f2', '#fda4af', 'rgba(28,25,23,0.7)', 'rgba(244,63,94,0.3)', 'rgba(251,146,60,0.18)',
            ], 'dark', [
                'layout' => 'bento', 'card' => 'button', 'shape' => 'square', 'density' => 'cozy', 'columns' => 4,
                'header' => 'media_banner', 'order' => 'media_first', 'icons' => 'bold',
                'gradient' => 'mesh', 'radius' => 'soft', 'font' => 'display', 'vertical' => false,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        foreach ($this->all() as $theme) {
            if ($theme['id'] === $id) {
                return $theme;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultThemeState(): array
    {
        $theme = $this->find('aurora_glass') ?? $this->all()[0];

        return $this->toThemeState($theme);
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return array<string, mixed>
     */
    public function toThemeState(array $theme): array
    {
        return [
            'id' => $theme['id'],
            'name' => $theme['name'],
            'mode' => $theme['mode'] ?? 'dark',
            'colors' => $theme['colors'],
            'ui' => $theme['ui'] ?? $this->defaultUi(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultUi(): array
    {
        return [
            'layout' => 'hero',
            'card' => 'tile',
            'density' => 'cozy',
            'columns' => 4,
            'header' => 'clock_weather',
            'order' => 'media_mid',
            'icons' => 'glow',
            'gradient' => 'diagonal',
            'radius' => 'soft',
            'font' => 'modern',
            'vertical' => false,
            'shape' => 'rect',
        ];
    }

    /**
     * Resolve UI pack from document theme (fills missing keys).
     *
     * @param  array<string, mixed>  $themeState
     * @return array<string, mixed>
     */
    public function resolveUi(array $themeState): array
    {
        $fromCatalog = $this->find((string) ($themeState['id'] ?? ''));
        $base = is_array($fromCatalog['ui'] ?? null) ? $fromCatalog['ui'] : $this->defaultUi();
        $override = is_array($themeState['ui'] ?? null) ? $themeState['ui'] : [];

        return array_merge($this->defaultUi(), $base, $override);
    }

    /**
     * @param  array<string, mixed>  $themeState
     */
    public function toHaThemeYaml(array $themeState): string
    {
        $id = (string) ($themeState['id'] ?? 'smart_home_studio');
        $name = 'smart_home_'.$id;
        $c = is_array($themeState['colors'] ?? null) ? $themeState['colors'] : [];
        $ui = $this->resolveUi($themeState);
        $mode = (($themeState['mode'] ?? 'dark') === 'light') ? 'light' : 'dark';

        $bg0 = (string) ($c['bg0'] ?? '#12141a');
        $bg1 = (string) ($c['bg1'] ?? '#1c1f28');
        $accent = (string) ($c['accent'] ?? '#c6a87c');
        $accent2 = (string) ($c['accent2'] ?? $accent);
        $text = (string) ($c['text'] ?? '#f4f1ea');
        $muted = (string) ($c['muted'] ?? '#9a958c');
        $card = (string) ($c['card'] ?? 'rgba(18, 10, 36, 0.42)');
        $gradient = app(LovelaceGlassStyle::class)->gradient($c, (string) ($ui['gradient'] ?? 'diagonal'));
        $radius = match ($ui['radius'] ?? 'soft') {
            'sharp' => '8px',
            'pill' => '28px',
            default => '18px',
        };

        $block = <<<YAML
    {$mode}:
      primary-color: "{$accent}"
      accent-color: "{$accent2}"
      primary-background-color: "{$bg0}"
      secondary-background-color: "{$bg1}"
      card-background-color: "{$card}"
      ha-card-background: "{$card}"
      primary-text-color: "{$text}"
      secondary-text-color: "{$muted}"
      disabled-text-color: "{$muted}"
      divider-color: "{$accent}55"
      app-header-background-color: "{$bg0}"
      app-header-text-color: "{$text}"
      ha-card-border-radius: "{$radius}"
      ha-card-box-shadow: "0 12px 36px rgba(0,0,0,0.22)"
      ha-card-border-width: "1px"
      markdown-code-background-color: "{$bg1}"
      lovelace-background: "{$gradient}"
YAML;

        return "{$name}:\n  modes:\n{$block}\n";
    }

    /**
     * @param  array{0:string,1:string,2:string,3:string,4:string,5:string,6:string,7:string,8:string}  $c
     * @param  array<string, mixed>  $ui
     * @return array<string, mixed>
     */
    protected function theme(
        string $id,
        string $name,
        string $description,
        array $c,
        string $mode,
        array $ui,
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'description' => $description,
            'mode' => $mode,
            'swatches' => [$c[0], $c[1], $c[2]],
            'colors' => [
                'bg0' => $c[0],
                'bg1' => $c[1],
                'accent' => $c[2],
                'accent2' => $c[3],
                'text' => $c[4],
                'muted' => $c[5],
                'card' => $c[6],
                'border' => $c[7],
                'glow' => $c[8],
            ],
            'ui' => array_merge($this->defaultUi(), $ui),
        ];
    }
}
