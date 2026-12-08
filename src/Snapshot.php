<?php

declare(strict_types=1);

namespace Twini\Workbench;

/** What the workbench looks like on a given morning. Numbers only, no names. */
final readonly class Snapshot
{
    public const WEEKS = 12;
    public const TIMEZONE = 'Europe/Paris';

    /**
     * @param array<string, int> $languages percent per language, largest first
     * @param list<list<int>> $heatmap 7 rows (Monday first) of 24 hourly commit counts, Paris time
     */
    public function __construct(
        public string $updated,
        public int $privateRepositories,
        public int $repositories,
        public int $commitsThisWeek,
        public int $activeThisWeek,
        public int $commitsInPeriod,
        public array $languages,
        public array $heatmap,
    ) {
    }

    public static function build(Source $source, \DateTimeImmutable $now): self
    {
        $tz = new \DateTimeZone(self::TIMEZONE);
        $weekAgo = $now->modify('-7 days');
        $since = $now->modify(sprintf('-%d weeks', self::WEEKS));

        $repositories = array_values(array_filter(
            $source->repositories(),
            fn (array $r) => !$r['archived'] && !$r['fork'] && $r['name'] !== '.github',
        ));

        $heatmap = array_fill(0, 7, array_fill(0, 24, 0));
        $commitsThisWeek = $active = $inPeriod = 0;
        $bytes = [];

        foreach ($repositories as $repository) {
            $dates = $source->commitDates($repository['name'], $since);
            $thisWeek = count(array_filter($dates, fn (\DateTimeImmutable $d) => $d >= $weekAgo));
            $commitsThisWeek += $thisWeek;
            $active += $thisWeek > 0 ? 1 : 0;
            $inPeriod += count($dates);

            foreach ($dates as $date) {
                $local = $date->setTimezone($tz);
                $heatmap[(int) $local->format('N') - 1][(int) $local->format('G')]++;
            }

            if ($dates !== []) {
                foreach ($source->languages($repository['name']) as $language => $size) {
                    $bytes[$language] = ($bytes[$language] ?? 0) + $size;
                }
            }
        }

        return new self(
            updated: $now->setTimezone($tz)->format('Y-m-d'),
            privateRepositories: count(array_filter($repositories, fn (array $r) => $r['private'])),
            repositories: count($repositories),
            commitsThisWeek: $commitsThisWeek,
            activeThisWeek: $active,
            commitsInPeriod: $inPeriod,
            languages: self::shares($bytes),
            heatmap: $heatmap,
        );
    }

    /**
     * Top four languages, the rest grouped as "Other". Percentages add up to 100.
     *
     * @param array<string, int> $bytes
     * @return array<string, int>
     */
    private static function shares(array $bytes): array
    {
        $total = array_sum($bytes);
        if ($total === 0) {
            return [];
        }
        arsort($bytes);
        $top = array_slice($bytes, 0, 4, true);
        $rest = $total - array_sum($top);
        if ($rest > 0) {
            $top['Other'] = $rest;
        }

        $shares = array_map(fn (int $b) => (int) round(100 * $b / $total), $top);
        $first = array_key_first($shares);
        $shares[$first] += 100 - array_sum($shares);

        return array_filter($shares, fn (int $p) => $p > 0);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(...$data);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
