<?php

declare(strict_types=1);

namespace Twini\Workbench;

use Random\Randomizer;

/** Made-up repositories and commits, to preview the card without a token. */
final class FakeSource implements Source
{
    public function __construct(private readonly Randomizer $random, private readonly \DateTimeImmutable $now)
    {
    }

    public function repositories(): array
    {
        $repos = [];
        for ($i = 1; $i <= 31; $i++) {
            $repos[] = ['name' => 'client-'.$i, 'private' => true, 'archived' => false, 'fork' => false];
        }
        $repos[] = ['name' => 'twini-xmas', 'private' => false, 'archived' => false, 'fork' => false];

        return $repos;
    }

    public function languages(string $repository): array
    {
        return [
            'PHP' => $this->random->getInt(40_000, 400_000),
            'Twig' => $this->random->getInt(5_000, 90_000),
            'JavaScript' => $this->random->getInt(2_000, 60_000),
            'CSS' => $this->random->getInt(1_000, 30_000),
            'Vue' => $this->random->getInt(0, 1) * $this->random->getInt(5_000, 80_000),
            'Shell' => $this->random->getInt(200, 4_000),
        ];
    }

    public function commitDates(string $repository, \DateTimeImmutable $since): array
    {
        // A third of the repositories saw work in the period, a few of them a lot.
        if ($this->random->getInt(1, 3) !== 1) {
            return [];
        }
        $tz = new \DateTimeZone(Snapshot::TIMEZONE);
        $span = $this->now->getTimestamp() - $since->getTimestamp();
        $dates = [];
        for ($i = 0, $n = $this->random->getInt(5, 140); $i < $n; $i++) {
            $day = (new \DateTimeImmutable('@'.($since->getTimestamp() + $this->random->getInt(0, $span))))->setTimezone($tz);
            $weekend = (int) $day->format('N') >= 6;
            if ($weekend && $this->random->getInt(1, 4) > 1) {
                continue;
            }
            $hour = match (true) {
                $this->random->getInt(1, 10) === 1 => $this->random->getInt(21, 23),
                $this->random->getInt(1, 2) === 1 => $this->random->getInt(9, 11),
                default => $this->random->getInt(14, 18),
            };
            $dates[] = $day->setTime($hour, $this->random->getInt(0, 59));
        }

        return $dates;
    }
}
