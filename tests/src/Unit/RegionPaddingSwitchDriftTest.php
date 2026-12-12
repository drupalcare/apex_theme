<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Every theme rule that pads a region inner obeys the owner's padding switches.
 *
 * Apex_width gives each region two switches, "Remove side padding" and
 * "Remove top and bottom padding". The region partials turn them into
 * `apex-padding-inline-off` and `apex-padding-block-off`, and the base rule in
 * apex-layout.css skips each property only for its own class.
 *
 * A theme rule that sets padding on the same element without the matching
 * `:not()` breaks the switch in one of two ways, both measured on dd.test
 * 2026-10-30 by adding a rule in `@layer apex.layout` after the base rule:
 * below the base rule's specificity it never shows while the switch is off
 * (77px asked, 24px computed) and then appears when the owner switches
 * padding off; at or above it, it beats the switch outright (55px asked and
 * computed). With the `:not()` for every axis it sets, the rule shows by
 * default and steps aside when the owner switches that axis off.
 *
 * The region-inner classes are read from the apex_theme partials, their one
 * owner. Comments are stripped first. Not graded: `@media print` (a print
 * layout is not the owner's screen choice) and the selectors in EXEMPT.
 *
 * Sub-themes go further (owner, 2026-10-30: "in all apex themes we are
 * removing any custom padding to any regions in the code or gap"): outside
 * apex_theme no rule may give a region element a non-zero padding or gap at
 * all, guarded or not. Region spacing is the owner's, through apex_width.
 */
#[Group('apex_theme')]
final class RegionPaddingSwitchDriftTest extends UnitTestCase {

  /**
   * Selectors allowed to pad a region inner without the switch, with reasons.
   *
   * @var array<string, string>
   */
  private const EXEMPT = [
    // Full-width hero mode removes the padding with the site-width cap; the
    // owner chose that with the hero's own full-width switch.
    '#hero > .apex-container__inner' => 'hero full-width mode',
  ];

  /**
   * The minimum number of padding rules the scan must grade.
   */
  private const FLOOR = 4;

  /**
   * Every graded rule carries the `:not()` for each axis it sets.
   */
  public function testEveryRegionPaddingRuleObeysTheSwitch(): void {
    $classes = $this->regionInnerClasses();
    $graded = 0;
    $failures = [];

    foreach ($this->cssFiles() as $path) {
      if (!str_starts_with($this->relative($path), 'apex_theme/')) {
        continue;
      }
      foreach ($this->violations((string) file_get_contents($path), $classes, $graded) as $violation) {
        $failures[] = $this->relative($path) . ' ' . $violation;
      }
    }

    $this->assertGreaterThanOrEqual(self::FLOOR, $graded, 'The scan graded too few rules to be trusted.');
    $this->assertSame([], $failures, "These rules pad a region inner but ignore the owner's padding switch. Add :not(.apex-padding-block-off) and/or :not(.apex-padding-inline-off) to the selector for each axis the rule sets:\n" . implode("\n", $failures));
  }

  /**
   * No sub-theme gives a region element its own padding or gap.
   */
  public function testNoSubThemeSpacesRegion(): void {
    $classes = $this->regionClasses();
    $graded = 0;
    $failures = [];

    foreach ($this->cssFiles() as $path) {
      if (str_starts_with($this->relative($path), 'apex_theme/')) {
        continue;
      }
      foreach ($this->violations((string) file_get_contents($path), $classes, $graded, TRUE) as $violation) {
        $failures[] = $this->relative($path) . ' ' . $violation;
      }
    }

    $this->assertSame([], $failures, "Region spacing belongs to apex_width's settings; remove these declarations:\n" . implode("\n", $failures));
  }

  /**
   * The scanner flags an unguarded rule and passes a guarded one.
   */
  public function testTheScannerCanGoRed(): void {
    $classes = ['apex-title__inner'];
    $graded = 0;

    $bad = $this->violations('@layer apex.layout { .x .apex-title__inner { padding-block: 1rem; padding-inline: 2px; } }', $classes, $graded);
    $this->assertCount(1, $bad, 'An unguarded rule is flagged.');
    $this->assertStringContainsString('block', $bad[0]);
    $this->assertStringContainsString('inline', $bad[0]);

    $half = $this->violations('.x .apex-title__inner:not(.apex-padding-block-off) { padding: 1rem; }', $classes, $graded);
    $this->assertCount(1, $half, 'A shorthand needs both guards.');

    $strictCss = '.x .apex-title__inner:not(.apex-padding-block-off) { padding-block: 1rem; }'
      . ' .x .apex-title { gap: 1rem; } .x .apex-title { padding: 0; }';
    $strict = $this->violations($strictCss, ['apex-title__inner', 'apex-title'], $graded, TRUE);
    $this->assertCount(2, $strict, 'Strict mode flags guarded padding and gap, not zero.');

    $good = $this->violations('.x .apex-title__inner:not(.apex-padding-block-off) { padding-block-end: 1rem; } /* .y .apex-title__inner { padding: 1rem } */ @media print { .apex-title__inner { padding: 1rem; } } .apex-title__inner a { padding: 1rem; } .z .apex-title__inner { padding-block: 0; padding-inline: 0 0; }', $classes, $graded);
    $this->assertSame([], $good, 'Guarded, commented, print, descendant and zero rules pass.');
  }

  /**
   * The region-inner classes the apex_theme partials emit.
   *
   * @return list<string>
   *   Class names such as `apex-container__inner` and `apex-top__slot-inner`.
   */
  private function regionInnerClasses(): array {
    $found = [];
    foreach (glob($this->themesRoot() . '/apex_theme/partials/*.html.twig') ?: [] as $partial) {
      preg_match_all('/\bapex-[a-z0-9-]+__(?:slot-)?inner(?:--[a-z0-9-]+)?\b/', (string) file_get_contents($partial), $m);
      $found = [...$found, ...$m[0]];
    }
    $found = array_values(array_unique([...$found, 'apex-region-slot__inner']));
    $this->assertContains('apex-container__inner', $found, 'The partials were read.');
    $this->assertContains('apex-top__slot-inner', $found, 'Slot inners were read.');

    return $found;
  }

  /**
   * Every region element class: inners plus the outer and slot wrappers.
   *
   * @return list<string>
   *   Class names.
   */
  private function regionClasses(): array {
    $yml = (string) file_get_contents(ApexThemePaths::requireSibling('modules/apex') . '/config/install/apex.regions.yml');
    preg_match_all('/^  ([a-z_]+):\s*$/m', $yml, $m);
    $this->assertContains('content_above', $m[1], 'The region list was read.');
    $classes = ['apex-container', 'apex-region-slot', 'apex-region', 'apex-region--single'];
    foreach ([...$m[1], 'top', 'main', 'bottom', 'footer'] as $id) {
      $base = 'apex-' . str_replace('_', '-', $id);
      $classes = [...$classes, $base, $base . '__slot'];
    }
    return array_values(array_unique([...$classes, ...$this->regionInnerClasses()]));
  }

  /**
   * Lists the violations in one stylesheet.
   *
   * @param string $css
   *   The stylesheet source.
   * @param list<string> $classes
   *   The region-inner classes.
   * @param int $graded
   *   Incremented once per graded selector.
   * @param bool $strict
   *   TRUE to flag any non-zero padding or gap, guarded or not.
   *
   * @return list<string>
   *   One line per violation.
   */
  private function violations(string $css, array $classes, int &$graded, bool $strict = FALSE): array {
    // Blank comments and print blocks out, keeping their newlines, so the
    // reported line numbers are the file's.
    $css = (string) preg_replace_callback('#/\*.*?\*/#s', static fn(array $m): string => str_repeat("\n", substr_count($m[0], "\n")), $css);
    $css = $this->withoutPrintBlocks($css);
    $out = [];

    preg_match_all('/([^{};]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    foreach ($rules as $rule) {
      $axes = $this->axes($rule[2][0], $strict);
      if ($axes === []) {
        continue;
      }
      // Split on top-level commas only: `:is(.a, .b)` is one selector.
      foreach (preg_split('/,(?![^()]*\))/', $rule[1][0]) ?: [] as $selector) {
        $selector = trim(preg_replace('/^@[^{]*$/', '', trim($selector)) ?? '');
        if ($selector === '' || isset(self::EXEMPT[$selector]) || !$this->targetsRegionInner($selector, $classes)) {
          continue;
        }
        $graded++;
        $missing = $strict ? $axes : array_values(array_filter(
          $axes,
          static fn(string $axis): bool => !str_contains($selector, ":not(.apex-padding-{$axis}-off)"),
        ));
        if ($missing !== []) {
          $line = substr_count(substr($css, 0, $rule[1][1] + strlen($rule[1][0])), "\n") + 1;
          $out[] = sprintf('line %d: %s (missing %s)', $line, $selector, implode(', ', $missing));
        }
      }
    }

    return $out;
  }

  /**
   * Whether the selector's subject is a region inner.
   *
   * @param string $selector
   *   One selector.
   * @param list<string> $classes
   *   The region-inner classes.
   */
  private function targetsRegionInner(string $selector, array $classes): bool {
    $parts = preg_split('/\s*[\s>+~]\s*/', (string) preg_replace('/:not\([^)]*\)/', '', $selector)) ?: [];
    $subject = (string) end($parts);
    foreach ($classes as $class) {
      if (preg_match('/\.' . preg_quote($class, '/') . '(?![\w-])/', $subject)) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * The padding axes a declaration block sets to something other than zero.
   *
   * A zero cannot fight the switch, which only ever removes padding: with the
   * switch on the rule's design applies or loses as before, and with it off
   * both say zero (the empty-region rule in apex-layout.css is one).
   *
   * @param string $body
   *   The declarations.
   * @param bool $withGap
   *   TRUE to report `gap`, `row-gap` and `column-gap` as `gap`.
   *
   * @return list<string>
   *   `block`, `inline`, `gap`, or several.
   */
  private function axes(string $body, bool $withGap = FALSE): array {
    if ($withGap && preg_match('/(?:^|[;\s])(?:row-|column-)?gap\s*:\s*(?!\s*0(?:px|rem)?\s*(?:;|$))/', $body)) {
      $axes['gap'] = TRUE;
    }
    preg_match_all('/(?:^|[;\s])(padding(?:-(?:block|inline|top|bottom|left|right)(?:-(?:start|end))?)?)\s*:\s*([^;]*)/', $body, $m, PREG_SET_ORDER);
    $axes ??= [];
    foreach ($m as [, $property, $value]) {
      if (preg_match('/^\s*(0(px|rem|em)?\s*)+(!important)?\s*$/', $value)) {
        continue;
      }
      if ($property === 'padding') {
        $axes['block'] = $axes['inline'] = TRUE;
      }
      elseif (preg_match('/-(block|top|bottom)/', $property)) {
        $axes['block'] = TRUE;
      }
      else {
        $axes['inline'] = TRUE;
      }
    }
    return array_keys($axes);
  }

  /**
   * Removes `@media print { ... }` blocks, nested braces included.
   *
   * @param string $css
   *   The stylesheet without comments.
   */
  private function withoutPrintBlocks(string $css): string {
    while (preg_match('/@media\s+print\s*\{/', $css, $m, PREG_OFFSET_CAPTURE)) {
      $start = $m[0][1];
      $depth = 0;
      $length = strlen($css);
      for ($i = $start + strlen($m[0][0]) - 1; $i < $length; $i++) {
        $depth += $css[$i] === '{' ? 1 : ($css[$i] === '}' ? -1 : 0);
        if ($depth === 0) {
          break;
        }
      }
      $css = substr($css, 0, $start) . str_repeat("\n", substr_count(substr($css, $start, $i + 1 - $start), "\n")) . substr($css, $i + 1);
    }
    return $css;
  }

  /**
   * Every stylesheet under themes/, tests and node_modules excluded.
   *
   * @return list<string>
   *   Absolute paths.
   */
  private function cssFiles(): array {
    $files = [];
    // Only the APEX themes: a flat checkout beside this theme also holds
    // modules and unrelated projects, which are not "sub-themes".
    foreach (ApexThemePaths::apexThemeDirsIn($this->themesRoot()) as $dir) {
      $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
      foreach ($iterator as $file) {
        $path = $file->getPathname();
        if ($file->getExtension() === 'css' && !preg_match('#/(tests|node_modules)/#', $path)) {
          $files[] = $path;
        }
      }
    }
    sort($files);
    return $files;
  }

  /**
   * The themes/ directory.
   */
  private function themesRoot(): string {
    return ApexThemePaths::requireSubThemes();
  }

  /**
   * A path relative to themes/.
   *
   * @param string $path
   *   An absolute path.
   */
  private function relative(string $path): string {
    return substr($path, strlen($this->themesRoot()) + 1);
  }

}
