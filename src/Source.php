<?php

declare(strict_types=1);

namespace Twini\Workbench;

interface Source
{
    /** @return list<array{name: string, private: bool, archived: bool, fork: bool}> */
    public function repositories(): array;

    /** @return array<string, int> bytes of code per language */
    public function languages(string $repository): array;

    /** @return list<\DateTimeImmutable> author dates of the human commits on the default branch since $since */
    public function commitDates(string $repository, \DateTimeImmutable $since): array;
}
