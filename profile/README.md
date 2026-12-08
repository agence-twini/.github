<img src="workbench.svg?v=2026-12-08" width="100%" alt="Our workbench on 2026-12-08: 222 commits this week across 7 projects, 2573 commits in the last 12 weeks.">

We're twini, a small web agency near Perpignan, in the south of France. We build websites and business software for local companies, mostly on Symfony.

30 of our 31 repositories are private, because the code belongs to our clients. The card above is rebuilt every morning from those repositories. It counts our commits, shows the languages we wrote them in and the hours we wrote them at. No client name and no line of code leaves the private repos.

You can see the finished work on [agencetwini.fr](https://agencetwini.fr) and write to us at coucou@agencetwini.fr.

<details>
<summary>How the card is built</summary>

A scheduled [GitHub Actions workflow](https://github.com/agence-twini/.github/blob/main/.github/workflows/workbench.yml) runs [`bin/workbench`](https://github.com/agence-twini/.github/blob/main/bin/workbench), plain PHP with no dependencies. It reads the organization's repositories through the GitHub API with a read-only token, keeps the commits made by people on each default branch, converts their times to Paris time and draws the SVG. Bots don't count, archived repositories either.

The text is drawn with Geist Mono outlines, so the card needs no font and renders the same everywhere.

</details>
