<?php

declare(strict_types=1);

namespace Phlix\SpectralDusk\Tests;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;
use Phlix\SpectralDusk\SpectralDuskPlugin;

#[CoversClass(SpectralDuskPlugin::class)]
final class SpectralDuskPluginTest extends TestCase
{
    // Verbatim mirror of phlix-server src/Theming/ThemeTokenValidator's
    // accepted token-value shapes, ported with the current-generation value
    // law [S-themes-003, findings themes-003 + themes-004] from the
    // emerald-abyss family shape (EmeraldAbyssPluginTest :109). Server coords
    // at its current master: MAX_VALUE_LENGTH :102, HEX_PATTERN :107-108,
    // NUMBER_PATTERN :115, PX_PATTERN :126, FUNCTION_PATTERN :133-135,
    // ARGUMENT :140, KEYWORDS :147, isSafeValue :255-272. Copied so this
    // suite refuses exactly what the server would refuse at enable time;
    // re-check against the server if they move.
    private const SERVER_MAX_VALUE_LENGTH = 128;
    private const SERVER_HEX_PATTERN =
        '/^#(?:[0-9A-Fa-f]{3}|[0-9A-Fa-f]{4}|[0-9A-Fa-f]{6}|[0-9A-Fa-f]{8})\z/';
    private const SERVER_NUMBER_PATTERN = '/^[+-]?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)\z/';
    private const SERVER_PX_PATTERN = '/^[+-]?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)(?i:px)\z/';
    private const SERVER_ARGUMENT = '[+-]?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)(?:%|(?i:deg))?';
    private const SERVER_FUNCTION_PATTERN =
        '/^(?i:rgba?|hsla?)\((?:[ ]*)' . self::SERVER_ARGUMENT
        . '(?:(?:[ ]*)[,\/](?:[ ]*)' . self::SERVER_ARGUMENT . '){2,3}(?:[ ]*)\)\z/';
    /**
     * @var list<string>
     */
    private const SERVER_KEYWORDS = ['transparent', 'currentcolor'];

    /**
     * Ring table: the translucent tokens tests/TokenContrastTest.php
     * composites through its parseRgba(). The host grammar above would also
     * accept looser colour-function spellings (space-separated channels,
     * percentages, hsl); the contrast law ERRORs on anything outside this
     * exact literal shape, so the value law binds the shipped form as
     * positive law [S-themes-003].
     *
     * @var list<string>
     */
    private const RING_TOKENS = ['--accent-ring', '--surface-glass', '--surface-glass-strong'];
    private const CONTRAST_RGBA_PATTERN =
        '/^rgba\((\d{1,3}), (\d{1,3}), (\d{1,3}), (0?\.\d+|1|0)\)$/';

    /**
     * Adjacency pairs: every ordered pair of raw ground tokens the ring law
     * sweeps. Spectral's contrast suite binds the same-ground ring today and
     * the full cross-adjacency matrix arrives with the S-themes-004 port, so
     * all 4x4 pairs of the elevation stack are pinned here to the strict
     * #rrggbb form those legs' parseHex() consumes. The two composited glass
     * grounds and the input fill of the seven-ground sweep derive from tokens
     * already bound by this table and RING_TOKENS [S-themes-003].
     *
     * @var list<array{0: string, 1: string}>
     */
    private const ADJACENCY_PAIRS = [
        ['--bg', '--bg'],
        ['--bg', '--surface'],
        ['--bg', '--surface-2'],
        ['--bg', '--surface-3'],
        ['--surface', '--bg'],
        ['--surface', '--surface'],
        ['--surface', '--surface-2'],
        ['--surface', '--surface-3'],
        ['--surface-2', '--bg'],
        ['--surface-2', '--surface'],
        ['--surface-2', '--surface-2'],
        ['--surface-2', '--surface-3'],
        ['--surface-3', '--bg'],
        ['--surface-3', '--surface'],
        ['--surface-3', '--surface-2'],
        ['--surface-3', '--surface-3'],
    ];
    private const CONTRAST_HEX_PATTERN = '/^#[0-9a-fA-F]{6}$/';

    private SpectralDuskPlugin $plugin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->plugin = new SpectralDuskPlugin();
    }

    #[Test]
    public function testImplementsLifecycleInterface(): void
    {
        $this->assertInstanceOf(\Phlix\Shared\Plugin\LifecycleInterface::class, $this->plugin);
    }

    #[Test]
    public function testImplementsThemeSourceInterface(): void
    {
        $this->assertInstanceOf(\Phlix\Theming\ThemeSourceInterface::class, $this->plugin);
    }

    #[Test]
    public function testThemeSourceNameReturnsCorrectValue(): void
    {
        $this->assertSame('spectral-dusk', $this->plugin->themeSourceName());
        $this->assertSame('spectral-dusk', SpectralDuskPlugin::SOURCE_NAME);
    }

    #[Test]
    public function testProvidedThemesReturnsExpectedStructure(): void
    {
        $themes = $this->plugin->providedThemes();

        // No assertIsArray here: providedThemes() is declared `: array`, so the
        // language itself enforces arrayness and PHPStan level 9 flagged the
        // assertion as one that can never fail (method.alreadyNarrowedType,
        // the finding that kept tests/ out of the analysed corpus until
        // [S-themes-011]). Count + shape are the real checks.
        $this->assertNotEmpty($themes, 'Plugin must provide at least one theme');

        $theme = $themes[0];
        $this->assertSame('spectral-dusk', $theme['id']);
        $this->assertSame('Spectral Dusk', $theme['name']);
        $this->assertTrue($theme['dark']);
        $this->assertSame('midnight', $theme['extends']);
        $this->assertArrayHasKey('tokens', $theme);
        $this->assertIsArray($theme['tokens']);
    }

    #[Test]
    public function testAllTokensAreValidCssValues(): void
    {
        $themes = $this->plugin->providedThemes();
        $theme = $themes[0];
        $tokens = $theme['tokens'];
        $this->assertIsArray($tokens, 'Theme payload must carry a tokens map');

        foreach ($tokens as $token => $value) {
            $this->assertIsString($value, "Token {$token} must have a string value");
            $this->assertNotEmpty($value, "Token {$token} must not be empty");
            // Current-generation value law [S-themes-003, finding themes-004]:
            // the legacy generation was these two substring denials only, so
            // '#garbage' and 'url(evil)'-shaped values outside the accepted
            // productions sailed through. Every value must pass the server's
            // enable-time isSafeValue() grammar (mirrored below) — var()/url()
            // need no dedicated rejection, since neither matches any accepted
            // production and the grammar refuses ALL off-grammar values, not
            // just self-referencing var() ones.
            $this->assertTrue(
                self::valuePassesServerGrammar($value),
                "Token {$token} value '{$value}' fails the server's isSafeValue() grammar"
            );
        }
    }

    /**
     * Byte-faithful port of the server's ThemeTokenValidator::isSafeValue()
     * (trim, length cap, lowercase keyword, hex/function/number/px grammars).
     */
    private static function valuePassesServerGrammar(string $value): bool
    {
        $trimmed = trim($value);

        if ($trimmed === '' || strlen($trimmed) > self::SERVER_MAX_VALUE_LENGTH) {
            return false;
        }

        if (in_array(strtolower($trimmed), self::SERVER_KEYWORDS, true)) {
            return true;
        }

        return preg_match(self::SERVER_HEX_PATTERN, $trimmed) === 1
            || preg_match(self::SERVER_FUNCTION_PATTERN, $trimmed) === 1
            || preg_match(self::SERVER_NUMBER_PATTERN, $trimmed) === 1
            || preg_match(self::SERVER_PX_PATTERN, $trimmed) === 1;
    }

    /**
     * Ring table law [S-themes-003, findings themes-003 + themes-004]: the
     * translucent tokens the contrast suite composites must carry the exact
     * literal `rgba(r, g, b, a)` shape its parseRgba() consumes — the host
     * grammar accepts looser colour-function spellings the ring law then
     * ERRORs on, so the shipped form is bound as positive law here.
     */
    #[Test]
    public function testRingTokensCarryTheContrastLawRgbaShape(): void
    {
        foreach ($this->plugin->providedThemes() as $theme) {
            // The payload map is array<array-key, mixed>, so 'tokens' reads as
            // mixed and offsetting it is a level-9 finding (the family shape,
            // emerald-abyss :186). The cast keeps the ?? null guard honest:
            // a missing token still fails the assertIsString below.
            $tokens = (array) ($theme['tokens'] ?? []);
            foreach (self::RING_TOKENS as $token) {
                $value = $tokens[$token] ?? null;
                $this->assertIsString($value, "Ring token {$token} must ship a string value");
                $this->assertSame(
                    1,
                    preg_match(self::CONTRAST_RGBA_PATTERN, $value),
                    "Ring token {$token} value '{$value}' is not the literal "
                        . 'rgba(r, g, b, a) shape the contrast law parses'
                );
            }
        }
    }

    /**
     * Adjacency-pairs law [S-themes-003]: every ordered pair of raw ground
     * tokens the ring/adjacency sweep binds must carry the strict 6-digit
     * #rrggbb its parseHex() consumes. A 3- or 8-digit hex passes the host
     * grammar above yet crashes the adjacency leg — this table closes that
     * gap ahead of the full cross-adjacency port (S-themes-004).
     */
    #[Test]
    public function testAdjacencyGroundPairsCarryTheContrastLawHexShape(): void
    {
        foreach ($this->plugin->providedThemes() as $theme) {
            // Mixed-offset law as in the ring test above [S-themes-011].
            $tokens = (array) ($theme['tokens'] ?? []);
            foreach (self::ADJACENCY_PAIRS as [$ground, $adjacent]) {
                foreach ([$ground, $adjacent] as $token) {
                    $value = $tokens[$token] ?? null;
                    $this->assertIsString($value, "Ground token {$token} must ship a string value");
                    $this->assertSame(
                        1,
                        preg_match(self::CONTRAST_HEX_PATTERN, $value),
                        "Adjacency operand {$token} value '{$value}' is not the strict "
                            . '#rrggbb shape the ring adjacency law parses'
                    );
                }
            }
        }
    }

    #[Test]
    public function testOnEnableDoesNotThrow(): void
    {
        // [S-themes-19, finding phlix-themes-027] The former body ended in an
        // always-true assertion; the real contract is that enabling is a cold
        // no-op: zero container interaction, empty event map preserved.
        $container = $this->createMock(\Psr\Container\ContainerInterface::class);
        $container->expects(self::never())->method('get');
        $container->expects(self::never())->method('has');

        $this->plugin->onEnable($container);

        $this->assertSame([], $this->plugin->subscribedEvents());
    }

    #[Test]
    public function testOnDisableDoesNotThrow(): void
    {
        // Same law as onEnable: zero container interaction across disable.
        $container = $this->createMock(\Psr\Container\ContainerInterface::class);
        $container->expects(self::never())->method('get');
        $container->expects(self::never())->method('has');

        $this->plugin->onEnable($container);
        $this->plugin->onDisable();

        $this->assertSame([], $this->plugin->subscribedEvents());
    }

    #[Test]
    public function testSubscribedEventsReturnsEmptyArray(): void
    {
        // Family-standard contract assertion (jade/mystic/sample shape): a
        // theme plugin subscribes to no events; the host contract keys the
        // map by event FQCN, and an empty array is the valid empty map.
        $this->assertSame([], $this->plugin->subscribedEvents());
    }

    /**
     * [S-themes-19, finding phlix-themes-024] The ten `--color-*` aliases with
     * zero `var()` consumers in the shipped SPA, per the 2026-12-02 re-census
     * at phlix-ui `14eb7ca8` that split the S228 thirteen into ten dead and
     * three re-livened names. The live trio — `--color-primary`,
     * `--color-text-secondary` and `--color-error-bg` — gained consumers and is
     * deliberately NOT listed; ported from the sample reference law
     * (SampleThemePluginTest::DEAD_ALIASES). Setting a dead alias is a no-op
     * that only inflates the payload, so it stays forbidden here.
     *
     * @var list<string>
     */
    private const DEAD_ALIASES = [
        '--color-primary-hover',
        '--color-primary-active',
        '--color-text-subtle',
        '--color-surface-hover',
        '--color-surface-elevated',
        '--color-surface-active',
        '--color-border-subtle',
        '--color-success-bg',
        '--color-warning-bg',
        '--color-info-bg',
    ];

    /**
     * Ported family law [S-themes-19, finding phlix-themes-024]: no theme in
     * this payload may set a dead alias token.
     */
    #[Test]
    public function testNoThemeSetsADeadColorAliasToken(): void
    {
        foreach ($this->plugin->providedThemes() as $payload) {
            $id = $payload['id'] ?? null;
            $this->assertIsString($id);
            $tokens = (array) ($payload['tokens'] ?? []);

            foreach (self::DEAD_ALIASES as $dead) {
                $this->assertArrayNotHasKey(
                    $dead,
                    $tokens,
                    "Theme {$id} sets {$dead}, which no shipped SPA rule reads."
                );
            }
        }
    }


    /**
     * [S-themes-19, finding phlix-themes-025] README <-> providedThemes()
     * drift guard: the README palette is the user-facing colour contract, so
     * every colour it documents must exist in a shipped payload. Table rows
     * pairing a backticked `--token` cell with a backticked colour are bound
     * to that token (PAIR law); label-form rows bind their first lone-colour
     * cell to ANY payload value (MEMBERSHIP law); token-led bullets and
     * `--...` prose lines pair each token with its first following colour,
     * and a colour leading a token-free line is membership-checked (the rest
     * of such a line is scoping prose and never parsed). Every other column
     * is documentation prose and deliberately untouched. Each shipped theme
     * id and every `--color-*` token name must appear in the README text.
     * The count floors are the coverage measured 2026-12-10: additions to
     * the palette tables stay free, deletions go loud.
     */
    #[Test]
    public function testTheReadmePaletteMatchesTheShippedPayload(): void
    {
        $path = __DIR__ . '/../README.md';
        $this->assertFileExists($path);
        $readme = (string) file_get_contents($path);

        $tokenValues = [];
        $allValues = [];
        foreach ($this->plugin->providedThemes() as $payload) {
            $id = $payload['id'] ?? null;
            $this->assertIsString($id);
            $this->assertStringContainsString(
                $id,
                $readme,
                "Theme id {$id} is not named in the README."
            );
            foreach ((array) ($payload['tokens'] ?? []) as $key => $value) {
                $this->assertIsString($value);
                $token = strtolower((string) $key);
                $colour = strtolower($value);
                $tokenValues[$token][$colour] = true;
                $allValues[$colour] = true;
            }
        }

        $colourPattern = '(?:#[0-9a-fA-F]{3,8}|rgba\([0-9.,\s]*\)'
            . '|hsla\([0-9.,%\s]*\)|[01]\.\d+)';
        $failures = [];
        $pairs = 0;
        $memberships = 0;

        $scanInline = static function (string $line) use (
            &$pairs,
            &$memberships,
            &$failures,
            $colourPattern,
            $tokenValues,
            $allValues
        ): void {
            $cellPattern = '/`(--[a-z0-9-]+)`|`(' . $colourPattern . ')`/';
            if (preg_match_all($cellPattern, $line, $cells, PREG_SET_ORDER) < 1) {
                return;
            }

            $pending = null;
            $sawToken = false;
            foreach ($cells as $cell) {
                if (($cell[1] ?? '') !== '') {
                    $pending = strtolower($cell[1]);
                    $sawToken = true;
                } elseif (($cell[2] ?? '') !== '') {
                    $value = strtolower($cell[2]);
                    if ($pending !== null) {
                        if (!isset($tokenValues[$pending][$value])) {
                            $failures[] = "line pairs {$pending} with {$value},"
                                . ' which no shipped payload sets for it';
                        }
                        ++$pairs;
                        $pending = null;
                    } elseif (!$sawToken) {
                        if (!isset($allValues[$value])) {
                            $failures[] = "line documents {$value},"
                                . ' which no shipped payload sets';
                        }
                        ++$memberships;
                        return;
                    }
                }
            }
        };

        foreach (explode("\n", $readme) as $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '|')) {
                $cells = array_map('trim', explode('|', $trimmed));
                $cellCount = count($cells);
                $paired = false;
                for ($i = 0; $i + 1 < $cellCount; ++$i) {
                    $tokenPattern = '/^`--[a-z0-9-]+`$/';
                    $valuePattern = '/`(' . $colourPattern . ')`/';
                    if (
                        preg_match($tokenPattern, $cells[$i]) === 1
                        && preg_match($valuePattern, $cells[$i + 1], $hit) === 1
                    ) {
                        $token = strtolower(trim($cells[$i], '`'));
                        $value = strtolower($hit[1]);
                        if (!isset($tokenValues[$token][$value])) {
                            $failures[] = "table row pairs {$token} with {$value},"
                                . ' which no shipped payload sets for it';
                        }
                        ++$pairs;
                        $paired = true;
                        break;
                    }
                }
                if (!$paired) {
                    for ($i = 1; $i < $cellCount; ++$i) {
                        $lonePattern = '/^`(' . $colourPattern . ')`$/';
                        if (preg_match($lonePattern, $cells[$i], $hit) === 1) {
                            $value = strtolower($hit[1]);
                            if (!isset($allValues[$value])) {
                                $failures[] = "table row documents {$value},"
                                    . ' which no shipped payload sets';
                            }
                            ++$memberships;
                            break;
                        }
                    }
                }
            } elseif (
                str_starts_with($trimmed, '- ')
                || str_starts_with($trimmed, '* ')
                || str_starts_with($trimmed, '`--')
            ) {
                $scanInline($trimmed);
            }
        }

        foreach (array_keys($tokenValues) as $token) {
            if (str_starts_with($token, '--color-')) {
                $this->assertStringContainsString(
                    $token,
                    $readme,
                    "Shipped alias token {$token} is not named in the README."
                );
            }
        }

        $this->assertSame(
            [],
            $failures,
            "README palette drifted from providedThemes():\n  - "
                . implode("\n  - ", $failures)
        );

        $this->assertGreaterThanOrEqual(
            31,
            $pairs,
            'README paired-value coverage fell below the measured floor'
                . ' (31): silently dropping palette rows is what this'
                . ' guard exists to catch.'
        );
    }
}
