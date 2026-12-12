<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Every media-feature query in this lane's trees names a value the spec has.
 *
 * The `prefers-contrast` feature accepts `no-preference | less | more |
 * custom`; there is no `high`. Media Queries 4 says an unknown feature name or
 * value "results in the value unknown" and the query "must be replaced with
 * not all", so a block naming an invalid value never applies. The repo's
 * high-contrast overrides once named `high` and were dead.
 *
 * Validity cannot be read from CSSOM `mediaText` or `matchMedia().media`,
 * which echo back bogus names; negation decides it, since an invalid query is
 * `not all` and never matches. Probed in Chrome:
 *
 *   not (prefers-contrast: more)         -> true    valid, not current
 *   not (prefers-contrast: no-preference)-> false   valid AND current
 *   not (prefers-contrast: high)         -> false   INVALID
 *   not (prefers-contrast: banana)       -> false   invalid  -- control
 *   not (prefers-bananas: high)          -> false   invalid  -- control
 *   not (min-width: 999999px)            -> true    positive control
 *   not (min-width: 1px)                 -> false   positive control
 *
 * Stylelint's `media-feature-name-value-no-unknown` is not enabled here
 * (`prefers-contrast: high` exits 0, the same file plus `float: left` exits
 * 2), so this test is the only gate.
 *
 * Scope: `themes/**` and `modules/apex_author/**`. `modules/apex/**` and
 * `modules/apex_builder/**` (a separate drupal.org project) have their own
 * copies; a gate that fails on another tree gets bypassed.
 *
 * Comments are stripped before scanning, because a docblock may quote the
 * broken value to describe it; a second test proves the stripping does not
 * swallow real rules.
 *
 * `@media print` is not graded: it is a media type, and an unknown type is not
 * replaced with `not all`, so the negation probe cannot grade it. Dimension
 * features (`min-width`) take a length, so an allowlist does not fit them.
 */
#[Group('apex_theme')]
final class MediaFeatureValueDriftTest extends UnitTestCase {

  /**
   * The values each media feature these trees use actually accepts.
   *
   * Enumerated from the trees (`prefers-contrast: more`,
   * `prefers-reduced-motion: reduce`, `forced-colors: active`,
   * `prefers-color-scheme: light`). The bare boolean form, e.g.
   * `(prefers-contrast)`, is valid and the pattern does not match it.
   */
  private const VALID_VALUES = [
    'prefers-contrast' => ['no-preference', 'less', 'more', 'custom'],
    'prefers-reduced-motion' => ['no-preference', 'reduce'],
    'forced-colors' => ['none', 'active'],
    'prefers-color-scheme' => ['light', 'dark'],
  ];

  /**
   * No shipped stylesheet names a value its feature does not have.
   */
  public function testEveryMediaFeatureValueIsReal(): void {
    $bad = [];
    $sites = 0;

    // Derived from the allowlist's keys, so a new feature is scanned for
    // without a second edit.
    $names = implode('|', array_map(
      static fn (string $f): string => preg_quote($f, '/'),
      array_keys(self::VALID_VALUES),
    ));

    foreach ($this->sourceFiles() as $file) {
      $css = $this->stripComments((string) file_get_contents($file));
      preg_match_all(
        '/(' . $names . ')\s*:\s*([a-zA-Z-]+)/',
        $css,
        $matches,
        PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
      );

      foreach ($matches as $match) {
        $sites++;
        $feature = $match[1][0];
        $value = $match[2][0];
        if (in_array($value, self::VALID_VALUES[$feature], TRUE)) {
          continue;
        }
        $line = substr_count(substr($css, 0, (int) $match[0][1]), "\n") + 1;
        $bad[] = $this->relative($file) . ':' . $line
          . ' -> ' . $feature . ': "' . $value . '"';
      }
    }

    // Count control: "nothing is invalid" passes identically on a scan that
    // read no files. The floor sits well under the real 247.
    $this->assertGreaterThanOrEqual(
      200,
      $sites,
      'Expected at least 200 media-feature query sites across themes/ and '
      . 'modules/apex_author/. The trees use 247 across four features. A '
      . 'smaller number means this scan is looking in the wrong place, not '
      . 'that the fleet dropped its accessibility overrides.',
    );

    $this->assertSame([], $bad, sprintf(
      "%d media quer(ies) name a value their feature does not have. "
      . "Media Queries 4 is explicit: an unknown feature name or value "
      . "\"results in the value unknown\", and such a query \"must be "
      . "replaced with not all\" -- so the block never applies.\n  %s",
      count($bad),
      implode("\n  ", $bad),
    ));
  }

  /**
   * Comment stripping removes prose without eating the rules beside it.
   *
   * A too-greedy `stripComments()` would make the test above scan nothing and
   * pass.
   */
  public function testCommentStrippingKeepsRealRules(): void {
    $sample = <<<'CSS'
    /* A comment mentioning prefers-contrast: high, which is prose. */
    @media (prefers-contrast: more) {
      .a { color: red; }
    }
    CSS;

    $stripped = $this->stripComments($sample);

    $this->assertStringNotContainsString('high', $stripped);
    $this->assertStringContainsString('prefers-contrast: more', $stripped);
  }

  /**
   * CSS with its comments removed, so prose is never graded as a rule.
   *
   * @param string $css
   *   The file contents.
   *
   * @return string
   *   The same string with every comment replaced by newline-preserving
   *   whitespace, so reported line numbers stay true.
   */
  private function stripComments(string $css): string {
    return (string) preg_replace_callback(
      '#/\*.*?\*/#s',
      static fn (array $m): string
        => str_repeat("\n", substr_count($m[0], "\n")),
      $css,
    );
  }

  /**
   * Every stylesheet this lane ships.
   *
   * Excludes `tests/`, where a fixture may hold a deliberately broken query,
   * and `node_modules/`, which is not ours. `modules/apex/` and
   * `modules/apex_builder/` are not scanned at all -- see the class docblock.
   *
   * @return list<string>
   *   Absolute paths.
   */
  private function sourceFiles(): array {
    $root = $this->repoRoot();
    $found = [];

    foreach (['themes', 'modules/apex_author'] as $tree) {
      $dir = $root . '/' . $tree;
      if (!is_dir($dir)) {
        continue;
      }
      $iterator = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
      );
      foreach ($iterator as $file) {
        if (!$file instanceof \SplFileInfo || !$file->isFile()) {
          continue;
        }
        $path = $file->getPathname();
        if (str_contains($path, '/tests/')
          || str_contains($path, '/node_modules/')) {
          continue;
        }
        if (str_ends_with($path, '.css')) {
          $found[] = $path;
        }
      }
    }

    sort($found);
    return $found;
  }

  /**
   * The repository root.
   *
   * @return string
   *   The absolute path.
   */
  private function repoRoot(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * A path relative to the repository root, for readable failure messages.
   *
   * @param string $file
   *   The absolute path.
   *
   * @return string
   *   The relative path.
   */
  private function relative(string $file): string {
    return str_replace($this->repoRoot() . '/', '', $file);
  }

}
