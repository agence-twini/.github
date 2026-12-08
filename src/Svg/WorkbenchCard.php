<?php

declare(strict_types=1);

namespace Twini\Workbench\Svg;

use Twini\Workbench\Snapshot;

/** The card shown on the organization page, in the colours of agencetwini.fr. */
final class WorkbenchCard
{
    private const W = 1200;
    private const H = 450;
    private const PAD = 48;

    private const INK = '#030b14';
    private const TEXT = '#e8eef6';
    private const MUTED = '#6f88a8';
    private const BLUE = '#9cc4ff';
    private const HEAT = ['#0c1a2c', '#15345c', '#1f55a6', '#3f86ee', '#bcd9ff'];
    private const LANG = ['#bcd9ff', '#6fa8f5', '#2f6fd6', '#1d4a8f', '#2a3a50'];
    private const LABEL = ['#d6e7ff', '#93bdf8', '#6a9fec', '#5b8edb', '#6f88a8'];

    public function __construct(private readonly string $glyphs)
    {
    }

    public function render(Snapshot $s): string
    {
        $g = new Glyphs($this->glyphs);
        $right = self::W - self::PAD;
        $n = fn (int $v) => number_format($v, 0, '.', ',');

        $updated = (new \DateTimeImmutable($s->updated))->format('j M Y');
        $out = $g->text('agence-twini/', self::PAD, 64, 22, self::MUTED)
            .$g->text('workbench', self::PAD + $g->width('agence-twini/', 22), 64, 22, self::TEXT, 700)
            .$g->text('updated '.$updated, $right, 64, 17, self::MUTED, anchor: 'end');

        // Four numbers, two by two.
        $metrics = [
            [$n($s->commitsThisWeek), 'commits this week'],
            [(string) $s->activeThisWeek, 'projects on the bench'],
            [(string) $s->privateRepositories, 'private repositories'],
            [$n($s->commitsInPeriod), sprintf('commits in %d weeks', Snapshot::WEEKS)],
        ];
        foreach ($metrics as $i => [$value, $caption]) {
            $x = self::PAD + ($i % 2) * 222;
            $y = 168 + intdiv($i, 2) * 112;
            $out .= $g->text($value, $x, $y, 48, self::TEXT, 700).$g->text($caption, $x, $y + 30, 15, self::MUTED);
        }

        // When the workshop is lit: 7 days by 24 hours.
        $x0 = 560.0;
        $y0 = 112.0;
        $step = 24.6;
        $cell = 20.6;
        $max = max(1, ...array_merge(...$s->heatmap));
        $cells = '';
        foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d => $day) {
            $out .= $g->text($day, $x0 - 12, $y0 + $d * $step + 15, 13, self::MUTED, anchor: 'end');
            foreach ($s->heatmap[$d] as $h => $count) {
                $level = $count === 0 ? 0 : 1 + min(3, intdiv(4 * $count - 1, $max));
                $cells .= sprintf(
                    '<rect class="c" style="animation-delay:%dms" x="%s" y="%s" width="%s" height="%s" rx="3" fill="%s"/>',
                    200 + ($h + $d * 2) * 14, Glyphs::n($x0 + $h * $step), Glyphs::n($y0 + $d * $step), $cell, $cell, self::HEAT[$level],
                );
            }
        }
        foreach ([0, 6, 12, 18, 23] as $h) {
            $out .= $g->text(sprintf('%02d', $h), $x0 + $h * $step + $cell / 2, $y0 - 10, 12, self::MUTED, anchor: 'middle');
        }
        $legendY = $y0 + 7 * $step + 22;
        $out .= $g->text(sprintf('COMMIT TIMES, PARIS, LAST %d WEEKS', Snapshot::WEEKS), $x0, $legendY, 12, self::MUTED, tracking: .12);
        // Scale, dim to bright, right-aligned with the grid: "less [] [] [] [] [] more".
        $kx = $x0 + 23 * $step + $cell - $g->width('more', 12);
        $out .= $g->text('more', $kx, $legendY, 12, self::MUTED);
        foreach (array_reverse(self::HEAT) as $i => $color) {
            $cells .= sprintf('<rect x="%s" y="%s" width="12" height="12" rx="2" fill="%s"/>', Glyphs::n($kx - 20 - $i * 16), Glyphs::n($legendY - 11), $color);
        }
        $out .= $g->text('less', $kx - 20 - 4 * 16 - 8, $legendY, 12, self::MUTED, anchor: 'end');

        // Languages of the code we touched in the period.
        $bar = '';
        $legend = '';
        $barY = 360;
        $x = (float) self::PAD;
        $width = self::W - 2 * self::PAD;
        $lx = (float) self::PAD;
        $i = 0;
        foreach ($s->languages as $language => $percent) {
            $w = $width * $percent / 100;
            $bar .= sprintf(
                '<rect class="b" style="animation-delay:%dms" x="%s" y="%d" width="%s" height="10" fill="%s"/>',
                500 + $i * 90, Glyphs::n($x), $barY, Glyphs::n(max(0, $w - 3)), self::LANG[$i],
            );
            $label = sprintf('%s %d%%', $language, $percent);
            $legend .= $g->text($label, $lx, $barY + 40, 16, self::LABEL[$i]);
            $lx += $g->width($label, 16) + 34;
            $x += $w;
            $i++;
        }
        if ($s->languages === []) {
            $legend = $g->text('No commits in the period.', self::PAD, $barY + 40, 16, self::MUTED);
        }

        $defs = $g->defs();
        $title = htmlspecialchars(sprintf(
            'agence-twini workbench: %d commits this week across %d projects, %d private repositories.',
            $s->commitsThisWeek, $s->activeThisWeek, $s->privateRepositories,
        ), ENT_XML1);
        [$w, $h, $ink, $blue] = [self::W, self::H, self::INK, self::BLUE];

        $grid = '';
        for ($gx = 40; $gx < $w; $gx += 40) {
            $grid .= "M{$gx} 0V{$h}";
        }
        for ($gy = 40; $gy < $h; $gy += 40) {
            $grid .= "M0 {$gy}H{$w}";
        }
        $marks = sprintf('M%d 40V28H%d M%d %dV%dH%d M28 %dV%dH40', $w - 28, $w - 40, $w - 28, $h - 40, $h - 28, $w - 40, $h - 40, $h - 28);

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$w} {$h}" width="{$w}" height="{$h}" role="img" aria-label="{$title}">
            <title>{$title}</title>
            <style>
            .c{transform-box:fill-box;transform-origin:center;animation:pop .5s cubic-bezier(.2,.8,.2,1) both}
            .b{transform-box:fill-box;transform-origin:0 50%;animation:grow .7s cubic-bezier(.2,.8,.2,1) both}
            @keyframes pop{from{opacity:0;transform:scale(.4)}}
            @keyframes grow{from{transform:scaleX(0)}}
            @media (prefers-reduced-motion:reduce){*{animation:none!important}}
            </style>
            <defs>
            {$defs}
            <radialGradient id="glow" cx="860" cy="210" r="520" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#2f5bea" stop-opacity=".32"/><stop offset=".5" stop-color="#1b3ea8" stop-opacity=".1"/><stop offset="1" stop-color="{$ink}" stop-opacity="0"/>
            </radialGradient>
            <clipPath id="card"><rect width="{$w}" height="{$h}" rx="16"/></clipPath>
            </defs>
            <g clip-path="url(#card)">
            <rect width="{$w}" height="{$h}" fill="{$ink}"/>
            <rect width="{$w}" height="{$h}" fill="url(#glow)"/>
            <path d="{$grid}" stroke="#ffffff" stroke-opacity=".035" fill="none"/>
            <path d="{$marks}" stroke="{$blue}" stroke-opacity=".35" fill="none"/>
            {$cells}
            {$bar}
            {$out}
            {$legend}
            </g>
            </svg>

            SVG;
    }
}
