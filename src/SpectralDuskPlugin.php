<?php

/**
 * Phlix Spectral Dusk theme plugin: a twilight theme provider.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\SpectralDusk;

use Phlix\Shared\Plugin\LifecycleInterface;
use Phlix\Theming\ThemeSourceInterface;
use Psr\Container\ContainerInterface;

/**
 * Spectral Dusk UI theme plugin for Phlix.
 *
 * A bioluminescent teal-cyan aesthetic with deep purple undertones,
 * evoking the luminous hush of deep twilight.
 *
 * @package Phlix\SpectralDusk
 * @since 1.0.0
 */
final class SpectralDuskPlugin implements LifecycleInterface, ThemeSourceInterface
{
    /**
     * Canonical provenance key for this source.
     *
     * The host keys the registry's provenance map on this, so re-enabling
     * REPLACES this plugin's themes instead of duplicating them, and disabling
     * removes exactly this id. Keep it constant across versions.
     */
    public const SOURCE_NAME = 'spectral-dusk';

    /**
     * Nothing to do — the host registers the themes off the `instanceof`.
     *
     * @param ContainerInterface $container The host container (unused).
     */
    public function onEnable(ContainerInterface $container): void
    {
    }

    /**
     * Nothing to do — the host deregisters this source by name on disable.
     */
    public function onDisable(): void
    {
    }

    /**
     * A theme plugin subscribes to no events.
     *
     * @return array<class-string, string|callable> Always empty.
     */
    public function subscribedEvents(): array
    {
        return [];
    }

    public function themeSourceName(): string
    {
        return self::SOURCE_NAME;
    }

    /**
     * @inheritDoc
     *
     * @return list<array<array-key, mixed>>
     */
    public function providedThemes(): array
    {
        return [
            [
                'id'      => 'spectral-dusk',
                'name'    => 'Spectral Dusk',
                'dark'    => true,
                'extends' => 'midnight',
                'tokens'  => [
                    // Accent ramp — bioluminescent teal-cyan.
                    '--accent'            => '#00e5cc',
                    '--accent-hover'      => '#33ffe8',
                    '--accent-active'     => '#00b8a3',
                    // KNOWN LIMITATION RESOLVED under owner ruling n23
                    // (phlix-themes::S-themes-004, 2026-12-28): the W-min157
                    // ask-quote is granted and the ring lifted to the
                    // review's own suggestion (.55–.60; .55 chosen).
                    // Measured at this tip via WCAG relative luminance: the
                    // .55 ring composites to #037f75 = 4.19:1 on --bg and
                    // 3.60:1 against --border, so the normal→focus shift is
                    // solid; the full cross-adjacency matrix worst pair is
                    // 3.58:1 (painted on --bg, adjacent --surface-3) and the
                    // same-ground worst is 4.01 on --surface-3. The old .45
                    // composites to #036961 = 3.12:1 — the estate's thinnest
                    // honest pass (midnight's .60 ring composites to 4.04:1
                    // on its own bg) — and only 2.68:1 against --border. The
                    // .12 soft halo is unchanged (1.18:1; midnight uses .16)
                    // — outside this ruling's scope, still parked behind
                    // the ask-quote.
                    // [review webux m1]
                    '--accent-soft'       => 'rgba(0, 229, 204, 0.12)',
                    '--accent-ring'       => 'rgba(0, 229, 204, 0.55)',
                    '--accent-text'       => '#00ffe5',
                    // Background + elevation stack — deep purple undertones.
                    '--bg'                => '#06030a',
                    '--surface'           => '#0d0812',
                    '--surface-2'         => '#170d1f',
                    '--surface-3'         => '#221428',
                    '--surface-glass'     => 'rgba(13, 8, 18, 0.68)',
                    '--surface-glass-strong' => 'rgba(6, 3, 10, 0.85)',
                    // Text ramp — cool lilac whites down to the faint tier.
                    '--text'              => '#e8e0f0',
                    '--text-muted'        => '#a89bb8',
                    '--text-subtle'       => '#8d7ea4',
                    // Cured [S-themes-01] (retires the W-min157 parked
                    // limitation for this tier; evidence corrected in
                    // fix1): the ui paints --text-faint today as the
                    // --surface-2 command-palette placeholder (phlix-ui
                    // CommandPalette.vue .phlix-cmdk__input::placeholder
                    // - a real surface-2 defect this cure fixes) and as
                    // IndexRail empty-state ink on --bg. Modal inputs
                    // and hint rows read --text-subtle today, and ui
                    // tokens/contrast.test.ts still marks --text-faint
                    // WCAG-exempt; the --surface, opaque --surface-2
                    // and modal-composite pins are DEFENSIVE coverage
                    // for the moment that law-sync lands. The old
                    // #4a3d5c measured 1.76-2.06 across the grounds
                    // faint reaches; #837897 clears every asserted
                    // ground (4.97 bg / 4.81 surface / 4.58 surface-2
                    // / 4.76 modal composite) and stays strictly below
                    // --text-subtle's #8d7ea4 in luminance (the ramp-
                    // order law still convicts any flip). Pinned in
                    // tests/TokenContrastTest.php.
                    '--text-faint'        => '#837897',
                    '--text-on-accent'    => '#06030a',
                    // Borders — dusk-tinted hairlines; boundary law carried by the
                    // contrast twin tests/TokenContrastTest.php [S-themes-22].
                    // Measured on the seven graded grounds, --border sits
                    // 1.00..1.16:1 and --border-strong 1.23..1.44:1 — below WCAG 1.4.11's
                    // 3:1 non-text floor on every ground. phlix-ui paints the
                    // tiers as elevation seams (var(--border) rules,
                    // var(--border-strong) card and menu outlines) while its
                    // src/tokens/contrast.test.ts designates --border* as
                    // decoration; this palette keeps the hairline posture, the
                    // ramp stays strict (subtle < border < strong), and every
                    // sub-floor pair is stated as BOUNDARY_DEBT in the twin —
                    // an owner-gated 3:1 lift of --border-strong reddens that
                    // debt law into positive law the moment it lands.
                    '--border'            => '#1e1528',
                    '--border-subtle'     => '#140f1c',
                    '--border-strong'     => '#302640',
                    // Atmosphere.
                    '--grain-opacity'     => '0.035',
                    '--vignette'          => 'rgba(30, 0, 40, 0.65)',
                    '--ambient'           => 'rgba(120, 60, 180, 0.18)',
                    // Legacy `--color-*` aliases — only the ones the shipped SPA still reads.
                    '--color-bg'          => '#06030a',
                    '--color-surface'     => '#0d0812',
                    '--color-text'        => '#e8e0f0',
                    '--color-text-muted'  => '#a89bb8',
                    '--color-border'      => '#1e1528',
                ],
            ],
        ];
    }
}
