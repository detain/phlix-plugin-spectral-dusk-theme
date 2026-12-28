# PHP 8.5 wave gate logs — workspace mirror

The php85-upgrade wave (`.candy-code/workflows/php85-upgrade.yaml`) tells the
upgrade lane to leave its gate logs under `/tmp/px-85-phlix-plugin-spectral-dusk-theme/`
and tells the review panel to read them — but the reviewers' tool grant
(Read/Grep/Glob + git read commands + `ls`) is workspace-confined and cannot
open files under `/tmp`. This directory is the repo-side cure for that
acceptance gap (finding M1, matrix_skeptic): a mirror of those logs inside the
workspace so the panel can verify the 8.3-green and 8.5-green claims directly.

The mirrored `.log` files are deliberately **not committed** — the existing
`.gitignore` rule `*.log` (line 34) keeps them out of git, so the tree stays
clean. Only this README is tracked. Canonical copies remain in place at
`/tmp/px-85-phlix-plugin-spectral-dusk-theme/` (wave run) and
`/tmp/px-85-cure-spectral-dusk-theme/` (cure re-run), per wave law 10.

## Contents

| File(s) | Provenance |
| --- | --- |
| `composer-install-8{3,5}.log`, `phpunit-8{3,5}.log`, `phpstan-8{3,5}.log`, `phpcs-8{3,5}.log` | Upgrade-lane gate run of 2026-12-27 19:35–19:36 on tip `28813ca` (the wave's original evidence). |
| `cure-*.log` | Cure-lane re-run of the same four gates on both legs, 2026-12-27 ~19:48, at tip `28813ca` — reproduces the wave results independently. |

Both sets are green: phpunit 55 tests / 1235 assertions OK on PHP 8.3.38 and
8.5.14; phpstan level 9 `[OK] No errors` on both; phpcs PSR-12 clean on both;
`composer install` from the committed lock a no-op on both.

## Refreshing

After any future wave/cure gate run:

    cp /tmp/px-85-phlix-plugin-spectral-dusk-theme/*.log .px-gate-logs/
    cp /tmp/px-85-cure-spectral-dusk-theme/*.log .px-gate-logs/   # rename with cure- prefix
