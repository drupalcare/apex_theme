<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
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
 * The verticals are thin sub-themes: they ship no css/base/variables.css, and
 * a vertical may declare no font token at all (its typefaces then come from
 * apex_font and the scheme). The checks below therefore govern what a vertical
 * DOES declare, in any of its stylesheets, and never require a file or a token
 * it does not ship.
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
    $files = 0;

    foreach (self::VERTICALS as $theme) {
      $stem = substr($theme, strlen('apex_'));
      foreach ($this->cssFiles($theme) as $file) {
        $files++;
        foreach (file($file) as $number => $line) {
          $pattern = '/--apex-' . preg_quote($stem, '/') . '-font-([a-z-]+)/';
          if (preg_match($pattern, $line, $m) !== 1) {
            continue;
          }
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

    // Control: "no offenders" also reads identically on a scan that looked at
    // nothing, so the scan must have read at least one vertical stylesheet. A
    // thin vertical may legitimately declare zero font tokens.
    $this->assertGreaterThan(0, $files, 'No vertical stylesheet was read, so a pass here describes the search, not the themes.');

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
   * A vertical that declares a font role token declares both required roles.
   *
   * A vertical with no font token is valid (thin sub-theme).
   */
  public function testDeclaredFontTokensIncludeDisplayAndBody(): void {
    $missing = [];

    foreach (self::VERTICALS as $theme) {
      $stem = substr($theme, strlen('apex_'));
      $css = '';
      foreach ($this->cssFiles($theme) as $file) {
        $css .= (string) file_get_contents($file);
      }
      if (!str_contains($css, "--apex-$stem-font-")) {
        continue;
      }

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

    foreach (self::VERTICALS as $theme) {
      foreach ($this->cssFiles($theme) as $variables) {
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
    }

    // A thin vertical may feed nothing; the rule governs every feed it has.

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
   * Every CSS file in one vertical.
   *
   * @param string $theme
   *   The theme directory name.
   *
   * @return list<string>
   *   Absolute paths, sorted so failure messages are stable.
   */
  private function cssFiles(string $theme): array {
    $root = ApexThemePaths::requireSubThemes() . '/' . $theme;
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
    return str_replace(ApexThemePaths::requireSubThemes() . '/', '', $file);
  }

}
