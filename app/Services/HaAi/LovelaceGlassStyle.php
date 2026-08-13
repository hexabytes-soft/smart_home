<?php

namespace App\Services\HaAi;

/**
 * Visual helpers for Studio → HA publish.
 * No custom cards / card-mod / /local files required.
 */
class LovelaceGlassStyle
{
    /**
     * @param  array<string, mixed>  $colors
     */
    public function gradient(array $colors, string $style = 'diagonal'): string
    {
        $a = $this->hex($colors['bg0'] ?? '#1a0533');
        $b = $this->hex($colors['bg1'] ?? '#4c1d95');
        $c = $this->hex($colors['accent'] ?? '#db2777');
        $d = $this->hex($colors['accent2'] ?? '#ea580c');

        return match ($style) {
            'solid' => "center / cover no-repeat {$a}",
            'vertical' => "center / cover no-repeat linear-gradient(180deg, {$a} 0%, {$b} 45%, {$c} 100%)",
            'horizontal' => "center / cover no-repeat linear-gradient(90deg, {$a} 0%, {$b} 40%, {$c} 75%, {$d} 100%)",
            'radial' => "center / cover no-repeat radial-gradient(120% 90% at 10% 0%, {$c} 0%, {$b} 35%, {$a} 75%)",
            'mesh' => "center / cover no-repeat radial-gradient(900px 420px at 85% 10%, {$d} 0%, transparent 55%), radial-gradient(700px 380px at 15% 80%, {$c} 0%, transparent 55%), linear-gradient(135deg, {$a} 0%, {$b} 55%, {$a} 100%)",
            default => "center / cover no-repeat linear-gradient(135deg, {$a} 0%, {$b} 30%, {$c} 65%, {$d} 100%)",
        };
    }

    /**
     * @param  array<string, mixed>  $colors
     * @return array{opacity: int, color: string}
     */
    public function sectionBackground(array $colors, string $role = 'card'): array
    {
        $color = match ($role) {
            'accent' => $this->hex($colors['accent'] ?? '#db2777'),
            'sidebar' => $this->hex($colors['bg0'] ?? '#1a0533'),
            default => $this->hex($colors['bg1'] ?? '#4c1d95'),
        };

        return [
            'opacity' => $role === 'accent' ? 28 : 42,
            'color' => $color,
        ];
    }

    /**
     * @param  array<string, mixed>  $card
     * @param  array<string, mixed>  $colors
     * @return array<string, mixed>
     */
    public function withGlass(array $card, array $colors, bool $sidebar = false, bool $emphasize = false): array
    {
        unset($colors, $sidebar, $emphasize);

        return $card;
    }

    public function hex(string $value): string
    {
        if (str_starts_with($value, '#') && (strlen($value) === 7 || strlen($value) === 4)) {
            return $value;
        }
        if (preg_match('/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/', $value, $m)) {
            return sprintf('#%02x%02x%02x', (int) $m[1], (int) $m[2], (int) $m[3]);
        }

        return '#ffffff';
    }
}
