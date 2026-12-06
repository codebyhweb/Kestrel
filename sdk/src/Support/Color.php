<?php

namespace Kestrel\Support;

/**
 * VSL: Color — color helpers and a Material-inspired palette.
 * 
 *   Color::blue(500)            // "#3B82F6"
 *   Color::parse('#3B82F6')     // ['r' => 59, 'g' => 130, 'b' => 246]
 *   Color::darken('#3B82F6', 0.2)
 *   Color::withOpacity('#3B82F6', 0.5)  // "rgba(59,130,246,0.5)"
 */
class Color
{
    /** Material-style palette (50 → 900) for common colors */
    private const PALETTE = [
        'blue' => [50=>'#EFF6FF',100=>'#DBEAFE',200=>'#BFDBFE',300=>'#93C5FD',400=>'#60A5FA',500=>'#3B82F6',600=>'#2563EB',700=>'#1D4ED8',800=>'#1E40AF',900=>'#1E3A8A'],
        'red' => [50=>'#FEF2F2',100=>'#FEE2E2',200=>'#FECACA',300=>'#FCA5A5',400=>'#F87171',500=>'#EF4444',600=>'#DC2626',700=>'#B91C1C',800=>'#991B1B',900=>'#7F1D1D'],
        'green' => [50=>'#F0FDF4',100=>'#DCFCE7',200=>'#BBF7D0',300=>'#86EFAC',400=>'#4ADE80',500=>'#22C55E',600=>'#16A34A',700=>'#15803D',800=>'#166534',900=>'#14532D'],
        'yellow' => [50=>'#FEFCE8',100=>'#FEF9C3',200=>'#FEF08A',300=>'#FDE047',400=>'#FACC15',500=>'#EAB308',600=>'#CA8A04',700=>'#A16207',800=>'#854D0E',900=>'#713F12'],
        'purple' => [50=>'#FAF5FF',100=>'#F3E8FF',200=>'#E9D5FF',300=>'#D8B4FE',400=>'#C084FC',500=>'#A855F7',600=>'#9333EA',700=>'#7E22CE',800=>'#6B21A8',900=>'#581C87'],
        'gray' => [50=>'#F9FAFB',100=>'#F3F4F6',200=>'#E5E7EB',300=>'#D1D5DB',400=>'#9CA3AF',500=>'#6B7280',600=>'#4B5563',700=>'#374151',800=>'#1F2937',900=>'#111827'],
        'orange' => [50=>'#FFF7ED',100=>'#FFEDD5',200=>'#FED7AA',300=>'#FDBA74',400=>'#FB923C',500=>'#F97316',600=>'#EA580C',700=>'#C2410C',800=>'#9A3412',900=>'#7C2D12'],
        'teal' => [50=>'#F0FDFA',100=>'#CCFBF1',200=>'#99F6E4',300=>'#5EEAD4',400=>'#2DD4BF',500=>'#14B8A6',600=>'#0D9488',700=>'#0F766E',800=>'#115E59',900=>'#134E4A'],
    ];

    /**
     * Get a palette color, e.g. Color::blue(500).
     */
    public static function __callStatic(string $name, array $args): string
    {
        $name = strtolower($name);
        $shade = $args[0] ?? 500;

        if (isset(self::PALETTE[$name][$shade])) {
            return self::PALETTE[$name][$shade];
        }

        throw new \InvalidArgumentException("Unknown color '{$name}' or shade '{$shade}'");
    }

    /**
     * Build a hex color from RGB.
     */
    public static function rgb(int $r, int $g, int $b): string
    {
        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }

    /**
     * Parse a hex color into [r, g, b].
     */
    public static function parse(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6) {
            throw new \InvalidArgumentException("Invalid hex color: #{$hex}");
        }
        return [
            'r' => hexdec(substr($hex, 0, 2)),
            'g' => hexdec(substr($hex, 2, 2)),
            'b' => hexdec(substr($hex, 4, 2)),
        ];
    }

    public static function toRgb(string $hex): array
    {
        return self::parse($hex);
    }

    /**
     * Darken a hex color by a fraction (0..1).
     */
    public static function darken(string $hex, float $amount): string
    {
        $rgb = self::parse($hex);
        return self::rgb(
            (int)round($rgb['r'] * (1 - $amount)),
            (int)round($rgb['g'] * (1 - $amount)),
            (int)round($rgb['b'] * (1 - $amount))
        );
    }

    /**
     * Lighten a hex color by a fraction (0..1).
     */
    public static function lighten(string $hex, float $amount): string
    {
        $rgb = self::parse($hex);
        return self::rgb(
            (int)round($rgb['r'] + (255 - $rgb['r']) * $amount),
            (int)round($rgb['g'] + (255 - $rgb['g']) * $amount),
            (int)round($rgb['b'] + (255 - $rgb['b']) * $amount)
        );
    }

    /**
     * Hex with alpha → rgba() string.
     */
    public static function withOpacity(string $hex, float $opacity): string
    {
        $rgb = self::parse($hex);
        $opacity = max(0, min(1, $opacity));
        return "rgba({$rgb['r']},{$rgb['g']},{$rgb['b']},{$opacity})";
    }

    /**
     * Whether a color is light (good for choosing text color).
     */
    public static function isLight(string $hex): bool
    {
        $rgb = self::parse($hex);
        $luminance = (0.299 * $rgb['r'] + 0.587 * $rgb['g'] + 0.114 * $rgb['b']) / 255;
        return $luminance > 0.5;
    }

    public static function random(): string
    {
        return self::rgb(random_int(0, 255), random_int(0, 255), random_int(0, 255));
    }

    public static function all(): array
    {
        return array_keys(self::PALETTE);
    }
}
