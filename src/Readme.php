<?php

declare(strict_types=1);

namespace Twini\Workbench;

/** profile/README.md is generated. Edit this file, not the README. */
final class Readme
{
    public function render(Snapshot $s): string
    {
        $alt = htmlspecialchars(sprintf(
            'Our workbench on %s: %d commits this week across %d projects, %d commits in the last %d weeks.',
            $s->updated, $s->commitsThisWeek, $s->activeThisWeek, $s->commitsInPeriod, Snapshot::WEEKS,
        ));

        return <<<MD
            <img src="workbench.svg?v={$s->updated}" width="100%" alt="{$alt}">

            We're twini, a small web agency near Perpignan, in the south of France. We build websites and business software for local companies, mostly on Symfony.

            You can see the finished work on [agencetwini.fr](https://agencetwini.fr) and write to us at coucou@agencetwini.fr.

            MD;
    }
}
