<?php

declare(strict_types=1);

namespace Twini\Workbench\Svg;

/**
 * Text without fonts. An SVG shown through an <img> can't load a web font, and system
 * fonts differ from one machine to the next. So every letter is a Geist Mono outline
 * (SIL Open Font License, see data/GEIST-MONO-OFL.txt) drawn once in <defs>, then
 * placed with <use>. Monospace makes the layout trivial: one advance for every glyph.
 */
final class Glyphs
{
    private int $upem;
    private int $advance;
    /** @var array<string, array<string, string>> weight => char => path */
    private array $outlines;
    /** @var array<string, string> id => path */
    private array $used = [];

    public function __construct(string $file)
    {
        $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->upem = $data['unitsPerEm'];
        $this->advance = $data['advance'];
        $this->outlines = $data['weights'];
    }

    public function width(string $text, float $size, float $tracking = 0): float
    {
        $n = mb_strlen($text);

        return $n === 0 ? 0 : ($n * ($this->advance + $tracking * $this->upem) - $tracking * $this->upem) * $size / $this->upem;
    }

    public function text(
        string $text,
        float $x,
        float $y,
        float $size,
        string $fill,
        int $weight = 400,
        string $anchor = 'start',
        float $tracking = 0,
        string $attributes = '',
    ): string {
        $x -= match ($anchor) {
            'end' => $this->width($text, $size, $tracking),
            'middle' => $this->width($text, $size, $tracking) / 2,
            default => 0,
        };
        $step = $this->advance + $tracking * $this->upem;
        $uses = '';
        foreach (mb_str_split($text) as $i => $char) {
            if ($char === ' ') {
                continue;
            }
            $uses .= sprintf('<use href="#%s" x="%d"/>', $this->glyph($char, $weight), (int) round($i * $step));
        }

        return sprintf(
            '<g fill="%s" transform="translate(%s %s) scale(%s)"%s>%s</g>',
            $fill, self::n($x), self::n($y), self::n($size / $this->upem, 5), $attributes ? ' '.$attributes : '', $uses,
        );
    }

    public function defs(): string
    {
        $paths = '';
        foreach ($this->used as $id => $d) {
            $paths .= sprintf('<path id="%s" d="%s"/>', $id, $d);
        }

        return $paths;
    }

    private function glyph(string $char, int $weight): string
    {
        $set = $this->outlines[(string) $weight];
        if (!isset($set[$char])) {
            $char = '?';
        }
        $id = sprintf('g%d-%x', $weight, mb_ord($char));
        $this->used[$id] ??= $set[$char];

        return $id;
    }

    public static function n(float $v, int $precision = 1): string
    {
        $s = rtrim(rtrim(number_format($v, $precision, '.', ''), '0'), '.');

        return $s === '-0' ? '0' : $s;
    }
}
