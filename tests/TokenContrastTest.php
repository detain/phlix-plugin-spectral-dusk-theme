<?php

declare(strict_types=1);

namespace Phlix\SpectralDusk\Tests;

use Phlix\SpectralDusk\SpectralDuskPlugin;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Contrast contract law for the shipped token palette.
 *
 * The token contract (phlix-tokens src/css/colors.css, consumed by the shipped
 * SPA through phlix-ui applyThemeTokens) assigns each role a WCAG floor,
 * measured on the grounds it is actually painted on:
 *
 *  - `--accent-text` is the accent color AS foreground text/icon — it must
 *    reach AA (>= 4.5:1) on every background and surface. The ui sites
 *    consuming it (`color: var(--accent-text)`) sit on the elevation stack —
 *    spinner, avatar initials, wordmark dot, toast action, combobox
 *    selection. Spectral's #00ffe5 measures 13.71–16.03:1 on these grounds.
 *    The ink-on-fill role is `--text-on-accent`, pinned against `--accent`.
 *    A near-black duplicated into `--accent-text` renders every accent-text
 *    site invisible on this theme's dark ground (phantom-mint's M1 class,
 *    measured 1.03–1.13:1 there; this palette's own #06030a would measure
 *    1.00–1.17:1 — the step's scratch mutation probe reproduces the red).
 *  - `--text-on-accent` is the dark ink drawn on the accent fill; #06030a on
 *    #00e5cc measures 12.76:1, pinned against the 4.5:1 AA floor.
 *  - `--text-subtle` carries form labels, placeholders and hints (phlix-ui
 *    AuthField.vue renders labels at --text-2xs semibold with this token;
 *    Input `::placeholder`, Combobox and secondary metadata consume it —
 *    260 live `var(--text-subtle` reads in its src/ excluding dev/,
 *    measured 2026-11-06 at origin/master `eb9e991c`) — body-text tier,
 *    so WCAG 1.4.3 demands AA (>= 4.5:1) on every ground the theme
 *    actually paints. Both built-in
 *    baselines hold that bar for the same token (nocturne 5.36, midnight 5.05
 *    on their own bg); the previously-shipped #7a6b8a measured 4.19/4.05/3.86/3.59 on
 *    bg/surface/surface-2/surface-3 (review theme-spectral-dusk__webux.md M1),
 *    dragging the secondary text system under AA whenever this theme is active.
 *  - `--accent-ring` is the sole desktop focus cue (the ui paints it as
 *    `box-shadow: 0 0 0 Npx var(--accent-ring)` after `outline: none`), so
 *    the COMPOSITED result over each painted ground is the visible boundary
 *    and must reach the WCAG 1.4.11 non-text minimum (>= 3:1) against that
 *    ground. Spectral's owner-gated .45 alpha composites worst at 3.07:1 on
 *    --surface-3 — the estate's thinnest honest 1.4.11 margin (0.07), which
 *    is exactly what this pin protects: an alpha drop to .44 measures 2.99:1
 *    and reddens the law. The FULL cross-adjacency form of this law
 *    (phantom-mint: every painted ground against every adjacent ground) is
 *    NOT asserted on this palette because its wide elevation range drags the
 *    off-diagonal to 2.67:1 (painted on --bg, adjacent --surface-3) at the
 *    owner-watermarked .45 alpha — the cure is a token-value lift the src
 *    KNOWN LIMITATION docblock parks behind the W-min157 ask-quote, so the
 *    weakness is disclosed here rather than silently dropped.
 *
 * Values are parsed from providedThemes() so the law follows the palette;
 * it is not a duplicated constant table. Translucent layers are composited
 * source-over exactly as the browser paints them. The WCAG 2.x math is
 * recomputed here from the hexes themselves — no external fixture to drift.
 *
 * The accent-text, text-on-accent and ring legs are ported from the family
 * law reference phlix-plugin-phantom-mint-theme/tests/TokenContrastTest.php
 * (read-only source), with the ring leg adapted to the composited-per-ground
 * shape the jade/obsidian/emerald siblings use when the alpha is owner-gated;
 * the --text-subtle legs are this repo's original law.
 */
#[CoversClass(SpectralDuskPlugin::class)]
final class TokenContrastTest extends TestCase
{
    /** WCAG 1.4.3 AA floor for normal-size text. */
    private const AA_TEXT_RATIO = 4.5;

    /** WCAG 1.4.11 floor for the focus-indicator boundary against its ground. */
    private const NON_TEXT_RATIO = 3.0;

    private SpectralDuskPlugin $plugin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->plugin = new SpectralDuskPlugin();
    }

    /**
     * @return array<string, string>
     */
    private function tokens(): array
    {
        $themes = $this->plugin->providedThemes();
        /** @var array<string, string> $tokens */
        $tokens = $themes[0]['tokens'];

        return $tokens;
    }

    /**
     * Every opaque or composited ground a painted role is displayed on.
     *
     * @return array<string, string>
     */
    private function grounds(): array
    {
        $tokens = $this->tokens();
        $grounds = [];
        foreach (['--bg', '--surface', '--surface-2', '--surface-3'] as $key) {
            $grounds[$key] = $tokens[$key];
        }

        // Glass panels: rgba layers source-over the deepest background.
        $grounds['--surface-glass on --bg'] = $this->toHex(
            $this->compositeOver($this->parseRgba($tokens['--surface-glass']), $this->parseHex($tokens['--bg']))
        );
        $grounds['--surface-glass-strong on --bg'] = $this->toHex(
            $this->compositeOver(
                $this->parseRgba($tokens['--surface-glass-strong']),
                $this->parseHex($tokens['--bg'])
            )
        );
        // The AuthField input fill: color-mix(--surface 80%) over --bg.
        $surface = $this->parseHex($tokens['--surface']);
        $bg = $this->parseHex($tokens['--bg']);
        $grounds['input fill (surface 80% over bg)'] = $this->toHex([
            (int) round(0.8 * $surface[0] + 0.2 * $bg[0]),
            (int) round(0.8 * $surface[1] + 0.2 * $bg[1]),
            (int) round(0.8 * $surface[2] + 0.2 * $bg[2]),
        ]);

        return $grounds;
    }

    #[Test]
    public function testAccentTextMeetsAaAsForegroundOnEveryGround(): void
    {
        $ink = $this->tokens()['--accent-text'];

        foreach ($this->grounds() as $name => $ground) {
            $ratio = $this->contrastRatio($ink, $ground);
            $this->assertGreaterThanOrEqual(
                self::AA_TEXT_RATIO,
                $ratio,
                sprintf(
                    '--accent-text %s on %s (%s) is %.2f:1 — below the 4.5:1 AA foreground floor; '
                    . 'the accent hue rendered as text is the role (colors.css contract), '
                    . 'the ink-on-accent-fill role belongs to --text-on-accent',
                    $ink,
                    $name,
                    $ground,
                    $ratio
                )
            );
        }
    }

    #[Test]
    public function testTextOnAccentMeetsAaAsInkOnTheAccentFill(): void
    {
        $tokens = $this->tokens();
        $ratio = $this->contrastRatio($tokens['--text-on-accent'], $tokens['--accent']);

        $this->assertGreaterThanOrEqual(
            self::AA_TEXT_RATIO,
            $ratio,
            sprintf(
                '--text-on-accent %s on --accent %s is %.2f:1 — below the 4.5:1 AA floor',
                $tokens['--text-on-accent'],
                $tokens['--accent'],
                $ratio
            )
        );
    }

    #[Test]
    public function testTextFaintMeetsAaOnTheAuthPageAndCardGrounds(): void
    {
        // [S-themes-01] The ui paints --text-faint as visible hint/divider
        // copy on the auth pages (phlix-ui LoginForm, SignupForm) and it is
        // the footnote tier elsewhere - WCAG 1.4.3 has no decorative
        // carve-out for ink that renders readable text. Bind AA on the two
        // card/page grounds and keep the rung strictly dimmer than
        // --text-subtle on every opaque ground (ramp order).
        $tokens = $this->tokens();
        $ink = $tokens['--text-faint'];
        $subtle = $tokens['--text-subtle'];

        foreach (['--bg', '--surface'] as $name) {
            $ground = $tokens[$name];
            $ratio = $this->contrastRatio($ink, $ground);
            $this->assertGreaterThanOrEqual(
                self::AA_TEXT_RATIO,
                $ratio,
                sprintf(
                    '--text-faint %s on %s (%s) is %.2f:1 - below the 4.5:1 AA floor',
                    $ink,
                    $name,
                    $ground,
                    $ratio
                )
            );
        }

        foreach ($this->grounds() as $name => $ground) {
            $this->assertGreaterThan(
                $this->contrastRatio($ink, $ground),
                $this->contrastRatio($subtle, $ground),
                sprintf(
                    '--text-faint must stay dimmer than --text-subtle on %s (ramp order)',
                    $name
                )
            );
        }
    }

    #[Test]
    public function testTextFaintMeetsAaAsPlaceholderInkOnTheSurface2OverlayPanels(): void
    {
        // [S-themes-01] Placeholder ink on the overlay panels: the command
        // palette binds --text-faint on --surface-2, and the sync-play
        // modal inputs bind it on --surface composited at 80 percent over
        // --surface-2. WCAG 1.4.3 grants placeholder text no exemption.
        $tokens = $this->tokens();
        $ink = $this->parseHex($tokens['--text-faint']);
        $surface2 = $this->parseHex($tokens['--surface-2']);

        $this->assertGreaterThanOrEqual(
            self::AA_TEXT_RATIO,
            $this->contrastRatioRgb($ink, $surface2),
            '--text-faint on --surface-2 is below the 4.5:1 AA floor'
        );

        $surface = $this->parseHex($tokens['--surface']);
        $modalGround = $this->compositeOver(
            [$surface[0], $surface[1], $surface[2], 0.8],
            $surface2
        );
        $this->assertGreaterThanOrEqual(
            self::AA_TEXT_RATIO,
            $this->contrastRatioRgb($ink, $modalGround),
            '--text-faint on the modal input ground is below the 4.5:1 AA floor'
        );
    }

    #[Test]
    public function testAccentRingCompositesAboveTheFocusIndicatorFloorOnEveryGround(): void
    {
        $ring = $this->parseRgba($this->tokens()['--accent-ring']);

        foreach ($this->grounds() as $name => $hex) {
            $ground = $this->parseHex($hex);
            $painted = $this->compositeOver($ring, $ground);
            $ratio = $this->contrastRatioRgb($painted, $ground);
            $this->assertGreaterThanOrEqual(
                self::NON_TEXT_RATIO,
                $ratio,
                sprintf(
                    '--accent-ring composited over %s is %s: %.2f:1 — below the 3:1 WCAG 1.4.11 '
                    . 'non-text minimum; the .45 alpha is the estate\'s thinnest honest pass '
                    . '(worst 3.07 on --surface-3, margin 0.07) and lowering it reddens this law',
                    $name,
                    $this->toHex($painted),
                    $ratio
                )
            );
        }
    }

    #[Test]
    public function testTextSubtleMeetsAaAsBodyTierOnEveryGround(): void
    {
        $ink = $this->tokens()['--text-subtle'];

        foreach ($this->grounds() as $name => $ground) {
            $ratio = $this->contrastRatio($ink, $ground);
            $this->assertGreaterThanOrEqual(
                self::AA_TEXT_RATIO,
                $ratio,
                sprintf(
                    '--text-subtle %s on %s (%s) is %.2f:1 — below the 4.5:1 AA floor',
                    $ink,
                    $name,
                    $ground,
                    $ratio
                )
            );
        }
    }

    #[Test]
    public function testTextSubtleSitsStrictlyBetweenMutedAndFaintInLuminance(): void
    {
        $tokens = $this->tokens();
        $muted = $this->relativeLuminance($this->parseHex($tokens['--text-muted']));
        $subtle = $this->relativeLuminance($this->parseHex($tokens['--text-subtle']));
        $faint = $this->relativeLuminance($this->parseHex($tokens['--text-faint']));

        $this->assertLessThan(
            $muted,
            $subtle,
            '--text-subtle must stay dimmer than --text-muted (ramp order)'
        );
        $this->assertGreaterThan(
            $faint,
            $subtle,
            '--text-subtle must stay brighter than --text-faint (ramp order)'
        );
    }

    /**
     * WCAG 2.x relative luminance of an #rrggbb triple.
     *
     * @param array{int, int, int} $rgb
     */
    private function relativeLuminance(array $rgb): float
    {
        $channels = [];
        foreach ($rgb as $channel) {
            $srgb = $channel / 255;
            $channels[] = $srgb <= 0.04045
                ? $srgb / 12.92
                : ((($srgb + 0.055) / 1.055) ** 2.4);
        }

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    private function contrastRatio(string $hexA, string $hexB): float
    {
        return $this->contrastRatioRgb($this->parseHex($hexA), $this->parseHex($hexB));
    }

    /**
     * @param array{int, int, int} $rgbA
     * @param array{int, int, int} $rgbB
     */
    private function contrastRatioRgb(array $rgbA, array $rgbB): float
    {
        $luminanceA = $this->relativeLuminance($rgbA);
        $luminanceB = $this->relativeLuminance($rgbB);
        $brighter = max($luminanceA, $luminanceB);
        $darker = min($luminanceA, $luminanceB);

        return ($brighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @return array{int, int, int}
     */
    private function parseHex(string $hex): array
    {
        $matches = [];
        if (preg_match('/^#([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/', $hex, $matches) !== 1) {
            throw new RuntimeException("Contrast law expects literal #rrggbb, got '$hex'");
        }

        return [
            hexdec($matches[1]),
            hexdec($matches[2]),
            hexdec($matches[3]),
        ];
    }

    /**
     * 8-bit source-over compositing of an rgba token onto an opaque ground.
     *
     * @param array{int, int, int, float} $rgba
     * @param array{int, int, int} $ground
     *
     * @return array{int, int, int}
     */
    private function compositeOver(array $rgba, array $ground): array
    {
        [$r, $g, $b, $alpha] = $rgba;

        return [
            (int) round($alpha * $r + (1 - $alpha) * $ground[0]),
            (int) round($alpha * $g + (1 - $alpha) * $ground[1]),
            (int) round($alpha * $b + (1 - $alpha) * $ground[2]),
        ];
    }

    /**
     * @return array{int, int, int, float}
     */
    private function parseRgba(string $value): array
    {
        $matches = [];
        if (
            preg_match('/^rgba\((\d{1,3}), (\d{1,3}), (\d{1,3}), (0?\.\d+|1|0)\)$/', $value, $matches)
            !== 1
        ) {
            throw new RuntimeException("Contrast law expects literal rgba(r, g, b, a), got '$value'");
        }

        return [
            (int) $matches[1],
            (int) $matches[2],
            (int) $matches[3],
            (float) $matches[4],
        ];
    }

    /**
     * @param array{int, int, int} $rgb
     */
    private function toHex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}
