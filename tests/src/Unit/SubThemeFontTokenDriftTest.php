<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The twelve verticals name their font tokens from one vocabulary.
 *
 * A vertical declares its typefaces as `--apex-<vertical>-font-<role>` and
 * feeds the base theme's variables from them, so the token name is an
 * interface, read by the vertical's component CSS and by sub-themes of
 * sub-themes.
 *
 * The four roles:
 *   - `display` -- headings and other display type.
 *   - `body`    -- running text.
 *   - `ui`      -- sans chrome where the body face is a serif (apex_corporate,
 *                  apex_publication); not a synonym for mono.
 *   - `mono`    -- code, numerals, technical UI.
 *
 * A single-typeface vertical still declares both `display` and `body`, the
 * second as a derivation (`--apex-x-font-display: var(--apex-x-font-body);`),
 * never a second copy of the stack. The test asserts both roles are present
 * without requiring different values, since one face for everything is a
 * legitimate brand decision.
 *
 * The feed must sit inside `@layer apex.tokens`. `apex_font` writes the owner's
 * font into `@layer apex.base`, which outranks `apex.tokens`, so a layered feed
 * stays overridable while an un-layered one wins at any specificity (layer
 * rank is compared before specificity) and steals the setting. This includes
 * `--apex-font-mono`: `apex_font` ships no mono setting, so an un-layered feed
 * steals nothing today, but only by accident of what the module offers.
 *
 * @see https://www.w3.org/TR/css-cascade-5/#layering
 */
#[Group('apex_theme')]
final class SubThemeFontTokenDriftTest extends TestCase {

  /**
   * The twelve verticals, by theme directory name.
   */
  private const VERTICALS = [
    'apex_associations',
    'apex_corporate',
    'apex_creative',
    'apex_cultural',
    'apex_events',
    'apex_government',
    'apex_healthcare',
    'apex_nonprofit',
    'apex_publication',
    'apex_saas',
    'apex_studio',
    'apex_university',
  ];

  /**
   * The only role names a vertical's font token may carry.
   */
  private const ROLES = ['display', 'body', 'ui', 'mono'];

  /**
   * The two roles every vertical must declare, whatever its typeface count.
   */
  private const REQUIRED_ROLES = ['display', 'body'];

  /**
   * The base-theme variables a vertical feeds from its own tokens.
   */
  private const PARENT_FEEDS = ['global', 'heading', 'mono'];

  /**
   * Every vertical font token names one of the four roles.
   */
  public function testFontTokensUseTheSharedRoleVocabulary(): void {
    $offenders = [];
    $seen = 0;

    foreach (self::VERTICALS as $theme) {
      $stem = substr($theme, strlen('apex_'));
      foreach ($this->cssFiles($theme) as $file) {
        foreach (file($file) as $number => $line) {
          $pattern = '/--apex-' . preg_quote($stem, '/') . '-font-([a-z-]+)/';
          if (preg_match($pattern, $line, $m) !== 1) {
            continue;
          }
          $seen++;
          if (!in_array($m[1], self::ROLES, TRUE)) {
            $offenders[] = sprintf(
              '%s:%d -> --apex-%s-font-%s',
              $this->relative($file),
              $number + 1,
              $stem,
              $m[1],
            );
          }
        }
      }
    }

    // Control: "no offenders" reads identically on a scan that matched
    // nothing. About 90 references exist; 50 leaves room for removals.
    $this->assertGreaterThanOrEqual(50, $seen, sprintf(
      'Only %d vertical font-token reference(s) were seen, and roughly 90 '
      . 'exist. The scan is looking in the wrong place, so a pass here is a '
      . 'statement about the search rather than about the themes.',
      $seen,
    ));

    $this->assertSame([], array_unique($offenders), sprintf(
      "%d font token(s) name a role outside the shared vocabulary:\n  %s\n\n"
      . "The four roles are: %s. A vertical that uses ONE typeface still "
      . "declares both `display` and `body`, with the second DERIVED from the "
      . "first -- `--apex-<vertical>-font-display: "
      . "var(--apex-<vertical>-font-body);` -- never restated as a second copy "
      . "of the stack. `ui` is the sans chrome that goes with a serif body; it "
      . "is not a synonym for `mono`.",
      count(array_unique($offenders)),
      implode("\n  ", array_unique($offenders)),
      implode(', ', self::ROLES),
    ));
  }

  /**
   * Every vertical declares both required roles.
   */
  public function testEveryVerticalDeclaresDisplayAndBody(): void {
    $missing = [];

    foreach (self::VERTICALS as $theme) {
      $stem = substr($theme, strlen('apex_'));
      $variables = $this->variablesFile($theme);
      $css = file_get_contents($variables);
      self::assertIsString($css, "Unreadable: $variables");

      foreach (self::REQUIRED_ROLES as $role) {
        if (!str_contains($css, "--apex-$stem-font-$role:")) {
          $missing[] = "$theme is missing --apex-$stem-font-$role";
        }
      }
    }

    $this->assertSame([], $missing, sprintf(
      "%d required font-role declaration(s) are absent:\n  %s\n\n"
      . 'Both roles are declared even when one typeface serves both, because '
      . 'the vertical feeds --apex-font-global from `body` and '
      . '--apex-font-heading from `display`, and a feed pointing at a name '
      . 'nothing declares resolves to nothing at all.',
      count($missing),
      implode("\n  ", $missing),
    ));
  }

  /**
   * Every feed of a base-theme font variable sits inside `@layer apex.tokens`.
   */
  public function testParentFontFeedsAreInsideTheTokensLayer(): void {
    $unlayered = [];
    $fed = 0;

    foreach (self::VERTICALS as $theme) {
      $variables = $this->variablesFile($theme);
      $depth = 0;
      $inTokensLayer = FALSE;

      foreach (file($variables) as $number => $line) {
        // Track whether we are inside `@layer apex.tokens { ... }`; layers do
        // not nest here, so the opening depth finds the close.
        if (preg_match('/@layer\s+apex\.tokens\s*\{/', $line) === 1) {
          $inTokensLayer = TRUE;
          $layerDepth = $depth;
        }

        $pattern = '/--apex-font-(' . implode('|', self::PARENT_FEEDS) . ')\s*:/';
        if (preg_match($pattern, $line) === 1) {
          $fed++;
          if (!$inTokensLayer) {
            $unlayered[] = sprintf(
              '%s:%d -> %s',
              $this->relative($variables),
              $number + 1,
              trim($line),
            );
          }
        }

        $depth += substr_count($line, '{') - substr_count($line, '}');
        if ($inTokensLayer && isset($layerDepth) && $depth <= $layerDepth) {
          $inTokensLayer = FALSE;
        }
      }
    }

    // Control: 27 feeds exist (two per vertical plus three mono feeds).
    $this->assertGreaterThanOrEqual(24, $fed, sprintf(
      'Only %d parent font feed(s) were found, and 27 exist (two per vertical '
      . 'plus three mono feeds). The scan found nothing to grade, so its '
      . 'verdict describes the search rather than the themes.',
      $fed,
    ));

    $this->assertSame([], $unlayered, sprintf(
      "%d feed(s) of a base-theme font variable are declared OUTSIDE "
      . "`@layer apex.tokens`:\n  %s\n\n"
      . 'apex_font writes the site owner\'s chosen font into @layer apex.base, '
      . 'which outranks apex.tokens. An un-layered declaration outranks BOTH '
      . 'at any specificity -- the cascade compares layer rank before it ever '
      . 'reaches the selector -- so the vertical would silently override a '
      . 'setting the owner had chosen, and the settings form would report a '
      . 'font the site never renders. Move the line inside the '
      . '`@layer apex.tokens { :root { ... } }` block.',
      count($unlayered),
      implode("\n  ", $unlayered),
    ));
  }

  /**
   * Every vertical's variables file.
   *
   * @param string $theme
   *   The theme directory name.
   *
   * @return string
   *   The absolute path.
   */
  private function variablesFile(string $theme): string {
    $path = dirname(__DIR__, 4) . "/$theme/css/base/variables.css";
    self::assertFileExists($path);

    return $path;
  }

  /**
   * Every CSS file in one vertical.
   *
   * @param string $theme
   *   The theme directory name.
   *
   * @return list<string>
   *   Absolute paths, sorted so failure messages are stable.
   */
  private function cssFiles(string $theme): array {
    $root = dirname(__DIR__, 4) . '/' . $theme;
    $found = [];

    $iterator = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $file) {
      if ($file instanceof \SplFileInfo
        && $file->isFile()
        && str_ends_with($file->getPathname(), '.css')) {
        $found[] = $file->getPathname();
      }
    }
    sort($found);

    return $found;
  }

  /**
   * A path relative to the themes directory, for readable failures.
   *
   * @param string $file
   *   The absolute path.
   *
   * @return string
   *   The relative path.
   */
  private function relative(string $file): string {
    return str_replace(dirname(__DIR__, 4) . '/', '', $file);
  }

}
