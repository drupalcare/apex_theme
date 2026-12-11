<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\apex_back_to_top\BackToTopDefaults;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The theme's back-to-top defaults are the module's, and they are losable.
 *
 * `apex_theme` owns every `--apex-*` default so a module writes only what the
 * site owner changed. `css/components/back-to-top.css` is its half of that
 * contract; CSS cannot read a PHP constant, so this copy gets a drift test.
 * Drift makes the settings form (`BackToTopDefaults`) report a value the
 * stylesheet does not paint for a site that stored nothing.
 *
 * Checked:
 *
 * 1. Every declaration equals the constant that owns it.
 * 2. They are inside `@layer apex.tokens` (load-bearing and silent). The
 *    module injects the owner's values into `@layer apex.components`
 *    (`ApexBackToTopHooks::preprocessHtml()`); un-layered defaults would beat
 *    that at any specificity and every control would go inert while the form
 *    looks right.
 * 3. No property the module consumes is missing a default here.
 *
 * Deliberately not checked: `apex_theme/config/install/apex_theme.settings.yml`
 * ships stored preferences (dark button, blue ring, 24px margins), not
 * defaults; `BackToTopCssFallbackDriftTest` in the module carries the same
 * warning.
 *
 * @group apex_theme
 */
#[Group('apex_theme')]
final class BackToTopThemeDefaultsDriftTest extends UnitTestCase {

  /**
   * The theme stylesheet that declares the defaults.
   */
  private const THEME_CSS = '/css/components/back-to-top.css';

  /**
   * The module files that consume the properties.
   *
   * @var list<string>
   */
  private const CONSUMERS = [
    '/modules/apex/modules/apex_back_to_top/components/button/button.css',
    '/modules/apex/modules/apex_back_to_top/components/button/button.twig',
  ];

  /**
   * Where the module turns the SHAPE setting into a radius.
   */
  private const RADIUS_SOURCE =
    '/modules/apex/modules/apex_back_to_top/src/Hook/ApexBackToTopHooks.php';

  /**
   * The radius the module emits for the default shape.
   *
   * Radius is not a setting: `ApexBackToTopHooks::buildScopedCss()` derives it
   * from SHAPE with a `match` whose default arm is this value, so
   * ::testTheRadiusDefaultMatchesTheDefaultShape() proves it against that
   * source file.
   */
  private const CIRCLE_RADIUS = '9999px';

  /**
   * Property suffix => the value the theme must declare.
   *
   * @return array<string, string>
   *   Keyed by the part after `--apex-back-to-top-`.
   */
  private function expected(): array {
    return [
      'background' => BackToTopDefaults::BACKGROUND_COLOR,
      'border' => BackToTopDefaults::BORDER_COLOR,
      'icon' => BackToTopDefaults::ICON_COLOR,
      'progress' => BackToTopDefaults::PROGRESS_COLOR,
      'hover' => BackToTopDefaults::HOVER_COLOR,
      'size' => BackToTopDefaults::BUTTON_SIZE . 'px',
      'border-size' => BackToTopDefaults::BORDER_SIZE . 'px',
      'icon-size' => BackToTopDefaults::ICON_SIZE . 'px',
      'progress-size' => BackToTopDefaults::PROGRESS_SIZE . 'px',
      'margin-vertical' => BackToTopDefaults::MARGIN_VERTICAL . 'px',
      'margin-horizontal' => BackToTopDefaults::MARGIN_HORIZONTAL . 'px',
      'sentinel-height' => BackToTopDefaults::SCROLL_THRESHOLD . 'px',
      'radius' => self::CIRCLE_RADIUS,
    ];
  }

  /**
   * Every declared default equals the constant that owns it.
   */
  public function testTheThemeDefaultsEqualTheOwningConstants(): void {
    $declared = $this->declarations();

    foreach ($this->expected() as $property => $value) {
      $this->assertArrayHasKey(
        $property,
        $declared,
        sprintf(
          'apex_theme declares --apex-back-to-top-%s. Without it the property '
          . 'has no default anywhere once apex_back_to_top stops emitting '
          . 'unset values, which is the whole point of rule 34.',
          $property,
        ),
      );
      $this->assertSame(
        $this->normalize($value),
        $this->normalize($declared[$property]),
        sprintf(
          'apex_theme declares --apex-back-to-top-%s: %s but BackToTopDefaults '
          . 'owns that default and says %s. The settings form shows the '
          . 'constant while a site that stored nothing paints the stylesheet, '
          . 'so drift makes the form report a value the site never used.',
          $property,
          $declared[$property],
          $value,
        ),
      );
    }
  }

  /**
   * The theme declares nothing the module does not consume.
   *
   * A property left behind after the module stops reading it is dead CSS that
   * still looks like a contract.
   */
  public function testTheThemeDeclaresNothingUnused(): void {
    $this->assertSame(
      [],
      array_diff(
        array_keys($this->declarations()),
        array_keys($this->expected()),
      ),
      'The stylesheet declares a property this test does not know about. '
      . 'Either add it to ::expected() with the constant that owns it, or '
      . 'delete it -- an unowned default is exactly what rule 34 forbids.',
    );
  }

  /**
   * No property the module consumes is missing a default here.
   */
  public function testEveryConsumedPropertyHasThemeDefault(): void {
    $consumed = [];
    foreach (self::CONSUMERS as $relative) {
      $source = $this->read($this->repoRoot() . $relative);
      $matches = [];
      preg_match_all(
        '/var\(\s*--apex-back-to-top-([a-z-]+?)\s*[,)]/',
        $source,
        $matches,
      );
      $consumed = array_merge($consumed, $matches[1]);
    }
    $consumed = array_values(array_unique($consumed));

    // Control: `size` is read by button.css on four lines, so a pattern that
    // stopped matching cannot report an empty pass.
    $this->assertContains(
      'size',
      $consumed,
      'The var() pattern found no --apex-back-to-top-size, which button.css '
      . 'definitely reads. The pattern is broken, not the stylesheet.',
    );

    $this->assertSame(
      [],
      array_diff($consumed, array_keys($this->declarations())),
      'apex_back_to_top reads a custom property apex_theme does not declare. '
      . 'Until the theme declares it the value has no owner at all -- the '
      . 'state every back-to-top color was in before 2026-08-12.',
    );
  }

  /**
   * The defaults sit in `@layer apex.tokens`, so a stored setting beats them.
   *
   * Un-layered, these declarations outrank the module's injected
   * `@layer apex.components` at any specificity.
   */
  public function testTheDefaultsAreDeclaredInTheTokensLayer(): void {
    $css = $this->code();

    $this->assertStringContainsString(
      '@layer apex.tokens {',
      $css,
      'The defaults must open an `@layer apex.tokens` block.',
    );

    // The layer must wrap the whole file, not merely open before the first
    // declaration: an un-layered rule inline above the block would slip past
    // an offset check and beat the module at any specificity.
    $trimmed = trim($css);
    $this->assertStringStartsWith(
      '@layer apex.tokens {',
      $trimmed,
      'The stylesheet has content before the layer opens. Anything out there '
      . 'is un-layered and BEATS the module at any specificity.',
    );
    // Brace-matched rather than "the file ends with `}`", which an appended
    // un-layered rule would also satisfy.
    $this->assertSame(
      '',
      trim(substr($trimmed, $this->layerCloses($trimmed) + 1)),
      'Something is declared after the layer block closes. Un-layered CSS '
      . 'beats every layered rule at any specificity, so a stored setting '
      . 'would stop reaching the page while the settings form kept showing it.',
    );

    $opening = strpos($css, '@layer apex.tokens {');
    $this->assertIsInt($opening);

    // A declaration, not any occurrence of the string; ::code() strips
    // comments so the stylesheet's own prose is not graded.
    $match = [];
    $found = preg_match(
      '/^\s*--apex-back-to-top-[a-z-]+\s*:/m',
      $css,
      $match,
      PREG_OFFSET_CAPTURE,
    );
    $this->assertSame(
      1,
      $found,
      'No --apex-back-to-top-* declaration was found, so this check would '
      . 'pass over nothing.',
    );
    $first = $match[0][1];
    $this->assertLessThan(
      $first,
      $opening,
      'A --apex-back-to-top-* declaration appears before the layer opens, so '
      . 'it is un-layered and BEATS the module at any specificity. That is '
      . 'the apex_form defect: the control saves, the page never changes.',
    );

    $this->assertStringNotContainsString(
      '@layer apex.components',
      $css,
      'The theme must not write these into the layer the module injects into; '
      . 'the default has to LOSE to a stored setting.',
    );
  }

  /**
   * The radius default is the radius the module emits for the default shape.
   *
   * Proved against the default SHAPE and the `match` arm in
   * `ApexBackToTopHooks::buildScopedCss()`, not this class's own constant.
   */
  public function testTheRadiusDefaultMatchesTheDefaultShape(): void {
    // PHPStan sees both sides as the same literal; the pin exists so that
    // editing the constant turns the test red.
    // @phpstan-ignore method.alreadyNarrowedType
    $this->assertSame(
      'circle',
      BackToTopDefaults::SHAPE,
      'The default shape changed, so the radius default below is no longer '
      . 'the one a fresh install paints. Update both.',
    );

    $hooks = $this->read($this->repoRoot() . self::RADIUS_SOURCE);
    $this->assertStringContainsString(
      "default => '" . self::CIRCLE_RADIUS . "'",
      $hooks,
      'buildScopedCss() no longer emits ' . self::CIRCLE_RADIUS . ' for the '
      . 'default shape, so the theme is declaring a radius the module would '
      . 'never have produced.',
    );
  }

  /**
   * The `--apex-back-to-top-*` declarations in the theme stylesheet.
   *
   * Asserts non-empty: a pattern that matched nothing after a reformat would
   * turn every assertion above into a pass over an empty array.
   *
   * @return array<string, string>
   *   Property suffix => declared value.
   */
  private function declarations(): array {
    $css = $this->code();

    $matches = [];
    preg_match_all(
      '/^\s*--apex-back-to-top-([a-z-]+)\s*:\s*([^;]+);/m',
      $css,
      $matches,
      PREG_SET_ORDER,
    );

    $declared = [];
    foreach ($matches as $match) {
      $declared[$match[1]] = trim($match[2]);
    }

    $this->assertNotEmpty(
      $declared,
      'No --apex-back-to-top-* declaration was found in ' . self::THEME_CSS
      . '. The declarations were probably reformatted; fix the pattern rather '
      . 'than accepting an empty match, or this test starts passing without '
      . 'checking anything.',
    );

    return $declared;
  }

  /**
   * Reads a file, failing loudly rather than returning an empty string.
   *
   * @param string $path
   *   Absolute path.
   *
   * @return string
   *   Its contents.
   */
  private function read(string $path): string {
    $this->assertFileExists(
      $path,
      $path . ' was not found. If it moved, update this test -- do not '
      . 'delete it.',
    );
    $contents = file_get_contents($path);
    $this->assertIsString($contents, $path . ' is readable.');
    return $contents;
  }

  /**
   * Expands a 3-digit hex so the same color compares equal to itself.
   *
   * The fact is the color, not its spelling: `BackToTopDefaults` writes
   * `#ffffff`, the stylesheet `#fff` (stylelint's `color-hex-length` rejects
   * the long form). Anything that is not a 3-digit hex is returned untouched.
   *
   * @param string $value
   *   A declared or expected value.
   *
   * @return string
   *   The value, with `#abc` expanded to `#aabbcc`.
   */
  private function normalize(string $value): string {
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $value, $m) !== 1) {
      return $value;
    }
    return strtolower('#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3]);
  }

  /**
   * The offset of the brace that closes the first `@layer` block.
   *
   * A depth count rather than `strrpos('}')`; comments are already stripped
   * and the file has no string literal, so braces are structural.
   *
   * @param string $css
   *   The stylesheet, comments stripped.
   *
   * @return int
   *   The offset of the closing brace.
   */
  private function layerCloses(string $css): int {
    $open = strpos($css, '{');
    $this->assertIsInt($open, 'The layer block opens a brace.');

    $depth = 0;
    $length = strlen($css);
    for ($position = $open; $position < $length; $position++) {
      if ($css[$position] === '{') {
        $depth++;
        continue;
      }
      if ($css[$position] === '}') {
        $depth--;
        if ($depth === 0) {
          return $position;
        }
      }
    }

    $this->fail('The @layer block is never closed.');
  }

  /**
   * The theme stylesheet with its comments removed.
   *
   * Every check is about what the CSS does; the stylesheet's prose names each
   * property and both layers and would cause false failures.
   *
   * @return string
   *   The stylesheet, comments blanked out.
   */
  private function code(): string {
    $stripped = preg_replace(
      '#/\*.*?\*/#s',
      '',
      $this->read($this->themeCssPath()),
    );
    $this->assertIsString($stripped, 'The comment strip succeeded.');
    // Control: the stripped source still contains what every check reads.
    $this->assertStringContainsString(
      '--apex-back-to-top-',
      $stripped,
      'Stripping comments removed the declarations too. Fix the pattern.',
    );
    return $stripped;
  }

  /**
   * Absolute path to the theme stylesheet.
   *
   * @return string
   *   The path.
   */
  private function themeCssPath(): string {
    return ApexThemePaths::theme() . self::THEME_CSS;
  }

  /**
   * Absolute path to the repository root.
   *
   * @return string
   *   The path.
   */
  private function repoRoot(): string {
    return ApexThemePaths::requireMonorepo();
  }

}
