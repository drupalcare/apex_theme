<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The theme is the single owner of the `--apex-table-*` colors.
 *
 * The declaration in `apex-base.css` is the only one the sites can see, and
 * deleting it paints every table header transparent with nothing reporting it;
 * the module's `TableCssVariableContractDriftTest` counts a declared property
 * as owned and never asks whether the declaration still exists.
 *
 * Pinned, because each has failed elsewhere:
 *
 * - Losable: the declaration sits in `@layer apex.tokens`, so `apex_table`'s
 *   stored color in `@layer apex.components` outranks it at any specificity
 *   (an un-layered default would beat it).
 * - Scoped, not hoisted: `:where(.apex-page)`, never `:root`. It is the
 *   highest place that still sits above every point the module writes it
 *   (`.apex-table-system`, `.apex-table-views`, `.apex-table-content`).
 * - No consumer re-states it: an inline `var(--apex-table-header-bg, …)`
 *   fallback is a second copy of the default, free to drift.
 *
 * Scope is this tree (the module side is held by the module's own test),
 * plus the verticals in the last test.
 *
 * @see \Drupal\Tests\apex_table\Unit\TableCssVariableContractDriftTest
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class TableColorDeclarationDriftTest extends UnitTestCase {

  /**
   * The table colors this theme owns for all thirteen sites.
   *
   * One test covers the family: one owner, one layer and one selector, all
   * four emitted by `TableStyleBuilder::COLOR_VARIABLE_MAP`. Without a
   * declaration the colors were decided by disagreeing inline fallbacks in
   * two trees (hover fell back to a menu token here and a link tint in the
   * module).
   *
   * @var array<string, array{value: string, consumers: list<string>}>
   */
  private const PROPERTIES = [
    '--apex-table-header-bg' => [
      'value' => 'color-mix(in srgb, var(--r-background, Canvas), '
        . 'var(--r-border, CanvasText) 12%)',
      'consumers' => ['base/apex-base.css', 'components/table.css'],
    ],
    '--apex-table-bg-odd' => [
      'value' => 'var(--r-background, Canvas)',
      'consumers' => ['components/table.css'],
    ],
    '--apex-table-bg-even' => [
      'value' => 'color-mix(in srgb, var(--r-background, Canvas) 95%, '
        . 'var(--r-text, CanvasText) 5%)',
      'consumers' => ['components/table.css'],
    ],
    '--apex-table-bg-hover' => [
      'value' => 'color-mix(in srgb, var(--r-background, Canvas), '
        . 'var(--r-link, Highlight) 8%)',
      'consumers' => ['components/table.css'],
    ],
  ];

  /**
   * The file that declares it, relative to the theme's css directory.
   */
  private const OWNER = 'base/apex-base.css';

  /**
   * The cascade layer the declaration must sit in, so a module can win.
   */
  private const LAYER = 'apex.tokens';

  /**
   * The selector it must be declared on — a table scope, never :root.
   */
  private const SELECTOR = ':where(.apex-page)';

  /**
   * A property known to be declared in this tree — the scanner's control.
   *
   * Chosen from a file this test never edits, so the control cannot be
   * satisfied by the thing it is controlling for.
   */
  private const KNOWN_DECLARED = '--apex-table-border-width';

  /**
   * A property known to be consumed WITH a fallback — the fallback control.
   */
  private const KNOWN_FALLBACK = '--apex-font-global';

  /**
   * The theme's stylesheet root.
   *
   * @return string
   *   Absolute path, no trailing slash.
   */
  private static function cssRoot(): string {
    return ApexThemePaths::theme() . '/css';
  }

  /**
   * Every stylesheet in the theme, keyed by path relative to the css root.
   *
   * Comments are stripped: every assertion is a text search, and prose
   * describing the declaration must not satisfy it.
   *
   * @return array<string, string>
   *   Relative path => comment-free CSS source.
   */
  private static function stylesheets(): array {
    $root = self::cssRoot();
    $iterator = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
    );

    $sheets = [];
    foreach ($iterator as $file) {
      if (!$file->isFile() || $file->getExtension() !== 'css') {
        continue;
      }
      $source = (string) file_get_contents($file->getPathname());
      $sheets[substr($file->getPathname(), strlen($root) + 1)] =
        (string) preg_replace('#/\*.*?\*/#s', '', $source);
    }

    ksort($sheets);

    return $sheets;
  }

  /**
   * Files declaring a custom property, as relative path => byte offsets.
   *
   * A declaration is the property name followed by a colon. A `var()` read is
   * not one, so the pattern requires the name NOT to be preceded by `var(`.
   *
   * @param string $property
   *   The custom-property name, including the leading dashes.
   *
   * @return array<string, list<int>>
   *   Relative path => offsets of each declaration.
   */
  private static function declarations(string $property): array {
    $found = [];
    foreach (self::stylesheets() as $path => $css) {
      $pattern = '/(?<!var\()' . preg_quote($property, '/') . '\s*:/';
      if (preg_match_all($pattern, $css, $matches, PREG_OFFSET_CAPTURE) < 1) {
        continue;
      }
      $found[$path] = array_map(
        static fn (array $match): int => (int) $match[1],
        $matches[0],
      );
    }

    return $found;
  }

  /**
   * The innermost @layer enclosing a byte offset, or NULL if un-layered.
   *
   * Brace-tracked rather than "the nearest @layer above", which would read a
   * closed layer block as still enclosing the offset.
   *
   * @param string $css
   *   Comment-free stylesheet source.
   * @param int $offset
   *   Byte offset to locate.
   *
   * @return string|null
   *   Layer name, or NULL when the offset is outside every @layer block.
   */
  private static function enclosingLayer(string $css, int $offset): ?string {
    $stack = [];
    $blockStart = 0;

    for ($i = 0, $length = strlen($css); $i < $offset && $i < $length; $i++) {
      if ($css[$i] === '{') {
        $prelude = trim(substr($css, $blockStart, $i - $blockStart));
        $stack[] = preg_match('/^@layer\s+([\w.-]+)$/', $prelude, $name) === 1
          ? $name[1]
          : NULL;
        $blockStart = $i + 1;
        continue;
      }
      if ($css[$i] === '}') {
        array_pop($stack);
        $blockStart = $i + 1;
        continue;
      }
      if ($css[$i] === ';') {
        $blockStart = $i + 1;
      }
    }

    foreach (array_reverse($stack) as $layer) {
      if ($layer !== NULL) {
        return $layer;
      }
    }

    return NULL;
  }

  /**
   * The selector of the rule whose opening brace sits at an offset.
   *
   * @param string $css
   *   Comment-free stylesheet source.
   * @param int $braceOffset
   *   Offset of the rule's opening brace.
   *
   * @return string
   *   The prelude between the previous delimiter and that brace.
   */
  private static function selectorFor(string $css, int $braceOffset): string {
    $before = substr($css, 0, $braceOffset);
    $start = 0;

    foreach (['{', '}', ';'] as $delimiter) {
      $position = strrpos($before, $delimiter);
      if ($position !== FALSE && $position + 1 > $start) {
        $start = $position + 1;
      }
    }

    return trim(substr($before, $start));
  }

  /**
   * The scanner finds a property it is known to be able to find.
   *
   * An empty result and a wrong pattern look the same, so both searches are
   * proved against a known positive before their silence counts.
   */
  public function testTheScannerFindsKnownPositive(): void {
    self::assertNotSame(
      [],
      self::stylesheets(),
      'No stylesheets were read at all.',
    );
    self::assertNotSame(
      [],
      self::declarations(self::KNOWN_DECLARED),
      self::KNOWN_DECLARED . ' is declared in this tree; if the scanner '
      . 'cannot see it, the scanner is wrong and not the codebase empty.',
    );

    $fallbacks = [];
    foreach (self::stylesheets() as $path => $css) {
      if (str_contains($css, 'var(' . self::KNOWN_FALLBACK . ',')) {
        $fallbacks[] = $path;
      }
    }
    self::assertNotSame(
      [],
      $fallbacks,
      self::KNOWN_FALLBACK . ' is read with a fallback in this tree; the '
      . 'fallback search must be able to see one before its silence counts.',
    );
  }

  /**
   * The property is declared exactly once, in the file that owns it.
   *
   * Two declarations is the bug; zero repaints every table header transparent.
   */
  public function testTheThemeDeclaresItExactlyOnce(): void {
    foreach (array_keys(self::PROPERTIES) as $property) {
      $declarations = self::declarations($property);

      self::assertSame(
        [self::OWNER],
        array_keys($declarations),
        $property . ' must be declared in ' . self::OWNER . ' and nowhere '
        . 'else in this theme.',
      );
      self::assertCount(
        1,
        $declarations[self::OWNER],
        self::OWNER . ' must declare ' . $property . ' once.',
      );
    }
  }

  /**
   * The declaration is losable, and scoped to tables rather than hoisted.
   *
   * `@layer apex.tokens` so `apex_table`'s stored color (injected into
   * `@layer apex.components`) outranks it; `:where(.apex-page)` so it stays a
   * table property above every selector the module writes it onto.
   */
  public function testTheDeclarationIsLosableAndScoped(): void {
    $css = self::stylesheets()[self::OWNER];

    foreach (array_keys(self::PROPERTIES) as $property) {
      $declarations = self::declarations($property);

      self::assertArrayHasKey(
        self::OWNER,
        $declarations,
        self::OWNER . ' no longer declares ' . $property . ' at all.',
      );
      $offset = $declarations[self::OWNER][0];

      self::assertSame(
        self::LAYER,
        self::enclosingLayer($css, $offset),
        $property . ': a theme default must be losable — an un-layered or '
        . 'higher-layered declaration beats the module rule that carries the '
        . 'owner setting.',
      );

      $brace = strrpos(substr($css, 0, $offset), '{');
      self::assertIsInt($brace);
      self::assertSame(
        self::SELECTOR,
        self::selectorFor($css, $brace),
        $property . ' belongs on ' . self::SELECTOR . ', not on :root and '
        . 'not on a descendant of the elements the module writes it onto.',
      );
    }
  }

  /**
   * The declaration carries the derived value, not a flat color.
   *
   * The region background nudged toward the region border is what makes a
   * header read as a header, and what a module-rendered table already paints.
   */
  public function testTheDeclaredValueIsTheDerivedExpression(): void {
    $css = self::stylesheets()[self::OWNER];

    foreach (self::PROPERTIES as $property => $spec) {
      self::assertStringContainsStringIgnoringCase(
        $property . ': ' . $spec['value'] . ';',
        $css,
        $property . ' must carry the module\'s own expression, so the two '
        . 'halves of the fleet paint the same color. The hover one is the '
        . 'reason this matters: a menu token and a link tint are not the '
        . 'same gray.',
      );
    }
  }

  /**
   * Something reads it, and nothing re-states it with an inline fallback.
   *
   * Either half alone is silent: an unconsumed declaration paints nothing, and
   * a fallback is a second default no gate compares to the first.
   */
  public function testEveryConsumerReadsTheDeclarationWithNoFallback(): void {
    foreach (self::PROPERTIES as $property => $spec) {
      $consumers = [];
      $withFallback = [];

      foreach (self::stylesheets() as $path => $css) {
        if (str_contains($css, 'var(' . $property . ')')) {
          $consumers[] = $path;
        }
        if (str_contains($css, 'var(' . $property . ',')) {
          $withFallback[] = $path;
        }
      }

      self::assertSame(
        [],
        $withFallback,
        $property . ': the declaration IS the fallback (rule 34 clause 3). '
        . 'An inline one is a second default, free to drift from the first — '
        . 'which is exactly what happened to the hover color.',
      );
      foreach ($spec['consumers'] as $expected) {
        self::assertContains(
          $expected,
          $consumers,
          $property . ' must still be read by ' . $expected . '. A '
          . 'declaration no selector consumes paints nothing.',
        );
      }
    }
  }

  /**
   * No vertical redeclares a property this theme owns.
   *
   * The assertions above scan `themes/apex_theme/css` alone, so a vertical
   * could add a second declaration unnoticed. A vertical rule competing with a
   * parent-owned declaration either loses silently or steals a value the site
   * owner set. A vertical that needs a different table color feeds the
   * property from its own scheme.
   */
  public function testNoVerticalRedeclaresTheOwnedProperties(): void {
    $themesDir = ApexThemePaths::requireSubThemes();
    $verticals = array_values(array_filter(
      ApexThemePaths::apexThemeDirsIn($themesDir),
      static fn (string $dir): bool => basename($dir) !== 'apex_theme',
    ));

    // Control: an empty vertical set would read as a clean tree.
    $this->assertGreaterThanOrEqual(12, count($verticals), sprintf(
      'Found %d vertical theme directories and there are twelve. The scan is '
      . 'aimed wrong, so a clean result here describes this test rather than '
      . 'the themes.',
      count($verticals),
    ));

    $offenders = [];
    $scanned = 0;

    foreach ($verticals as $dir) {
      $iterator = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
      );
      foreach ($iterator as $file) {
        if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'css') {
          continue;
        }
        $scanned++;
        $source = (string) preg_replace(
          '#/\*.*?\*/#s',
          '',
          (string) file_get_contents($file->getPathname()),
        );
        foreach (array_keys(self::PROPERTIES) as $property) {
          // A declaration is the name followed by a colon, not a var() read.
          $pattern = '#(?<!var\()' . preg_quote((string) $property, '#') . '\s*:#';
          if (preg_match($pattern, $source) === 1) {
            $offenders[] = basename($dir) . ': ' . $property;
          }
        }
      }
    }

    // Control: an empty file list and a clean one look the same.
    $this->assertGreaterThan(0, $scanned, 'No vertical stylesheet was read.');

    $this->assertSame([], $offenders, sprintf(
      "%d vertical declaration(s) of a property apex_theme owns:\n  %s\n\n"
      . 'apex_theme is the single owner of these (rule 34). A vertical that '
      . 'declares one either loses to the parent silently or overrides a value '
      . 'the site owner set, and both have already cost this project a '
      . 'measured defect. Feed the property from the scheme instead.',
      count($offenders),
      implode("\n  ", $offenders),
    ));
  }

}
