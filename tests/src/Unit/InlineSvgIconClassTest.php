<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every inline icon the thirteen themes ship carries `apex-icon` and no size.
 *
 * Every inline `<svg>` must carry the global `apex-icon` class and no
 * `width`/`height` attribute. `modules/apex/tests/src/Unit/InlineSvgIconClassTest.php`
 * roots at `modules/apex` and grades nothing else, so this covers `themes/**`.
 *
 * `apex_theme`'s `css/base/apex-base.css` pins `.apex-icon` to `inline-flex`,
 * `vertical-align: middle`, `line-height: 0`, `flex: none` and `1em` sizing,
 * because an inline `<svg>` is `display: inline` and inherits the line box of
 * its text. It sets no `fill`, so an icon that declares its own keeps it and
 * nothing here asserts on `fill`.
 *
 * The scope is the shipped projects, discovered by each theme's own
 * `*.info.yml`, so a fourteenth vertical is graded automatically.
 *
 * - `themes/layout-html.html` (a design mockup at the root of `themes/`, in no
 *   project) is out of scope.
 * - `modules/apex_builder` is not scanned: it ships no inline `<svg>` today,
 *   and as a separate d.o. project it needs its own copy under its own
 *   `tests/`.
 *
 * Controls: "every icon carries the class" passes identically on a scan that
 * found no icons, so the test also asserts the discovery found the thirteen
 * theme directories, a plausible number of icons, and that every exclusion
 * still matches something.
 */
#[Group('apex_theme')]
final class InlineSvgIconClassTest extends TestCase {

  /**
   * Substrings identifying a tag that is deliberately not a text-flow icon.
   *
   * Keyed by needle, valued by the reason, so a failure says WHY rather than
   * merely that a list disagreed.
   */
  private const NOT_AN_ICON = [
    // The animated hamburger: its 60x40 geometry is the animation, and the
    // same needle excludes it in modules/apex's copy of this test.
    'width="60" height="40"' => 'the animated hamburger; geometry is the effect',
  ];

  /**
   * How many theme directories the thirteen-project fleet has.
   */
  private const EXPECTED_THEMES = 13;

  /**
   * Every icon carries the class, and none carries a size attribute.
   */
  public function testEveryInlineIconIsClassedAndUnsized(): void {
    $unclassed = [];
    $sized = [];
    $icons = 0;
    $excluded = 0;

    foreach ($this->sourceFiles() as $file) {
      $contents = (string) file_get_contents($file);
      preg_match_all('/<svg\b[^>]*>/i', $contents, $matches);

      foreach ($matches[0] as $tag) {
        if ($this->reasonToSkip($tag) !== NULL) {
          $excluded++;
          continue;
        }
        $icons++;

        $where = $this->relative($file) . ': ' . substr($tag, 0, 70);
        if (!preg_match('/\bclass\s*=\s*["\'][^"\']*\bapex-icon\b/i', $tag)) {
          $unclassed[] = $where;
        }
        // `(?<![-\w])` and not `\b`, which would match inside the legitimate
        // `stroke-width="2"`.
        if (preg_match('/(?<![-\w])(width|height)\s*=/i', $tag)) {
          $sized[] = $where;
        }
      }
    }

    // Control one: the discovery works; a wrong root yields an empty list.
    $this->assertGreaterThanOrEqual(
      self::EXPECTED_THEMES,
      $this->themeDirectories(),
      'Fewer than the thirteen theme directories were discovered, so this '
      . 'scan is looking in the wrong place. That is a broken instrument, '
      . 'not a fleet that shed its themes.',
    );

    // Control two: it found real content. The floor sits below the 26 icons
    // present, so ordinary authoring does not trip it.
    $this->assertGreaterThanOrEqual(
      20,
      $icons,
      'Expected at least 20 inline icons across the thirteen themes. A '
      . 'smaller number means this scan stopped seeing them, not that the '
      . 'themes shed their icons.',
    );

    // Control three: the exclusions are still doing work (the hamburger
    // needle matches one tag).
    $this->assertGreaterThanOrEqual(
      1,
      $excluded,
      'The exclusion list matched almost nothing, which means the tags it '
      . 'names have been edited and it is now guarding the wrong things.',
    );

    $this->assertSame([], $unclassed, sprintf(
      "%d inline icon(s) carry no `apex-icon` class, so they inherit the "
      . "line box of the text beside them and sit off the baseline:\n  %s",
      count($unclassed),
      implode("\n  ", $unclassed),
    ));

    $this->assertSame([], $sized, sprintf(
      "%d inline icon(s) carry a width/height attribute. A presentation "
      . "attribute beats a CSS rule, so a caller that needs a fixed size "
      . "sets it in its own stylesheet, never on the file:\n  %s",
      count($sized),
      implode("\n  ", $sized),
    ));
  }

  /**
   * Every excluded tag still exists, so the list cannot rot unnoticed.
   *
   * An exclusion whose target was renamed or deleted guards nothing.
   */
  public function testEveryExclusionStillMatchesSomething(): void {
    $seen = [];
    foreach ($this->sourceFiles() as $file) {
      $contents = (string) file_get_contents($file);
      preg_match_all('/<svg\b[^>]*>/i', $contents, $matches);
      foreach ($matches[0] as $tag) {
        $reason = $this->reasonToSkip($tag);
        if ($reason !== NULL) {
          $seen[$reason] = TRUE;
        }
      }
    }

    foreach (self::NOT_AN_ICON as $reason) {
      $this->assertArrayHasKey(
        $reason,
        $seen,
        "Nothing in the thirteen themes matches the exclusion for "
        . "\"{$reason}\" any more. Either the tag it named was changed — in "
        . 'which case decide again whether it is an icon — or the needle has '
        . 'drifted and this list is now guarding nothing.',
      );
    }
  }

  /**
   * The scanner does not flag markup that is correctly classed.
   *
   * Pins both directions against fixture strings rather than the tree, so it
   * keeps its meaning when the tree changes.
   */
  public function testTheMatcherDistinguishesGoodMarkupFromBad(): void {
    $good = '<svg class="apex-icon" viewBox="0 0 24 24" aria-hidden="true">';
    $bad = '<svg viewBox="0 0 24 24" aria-hidden="true">';
    $goodWithOtherClasses = '<svg class="apex-menu__glyph apex-icon" '
      . 'viewBox="0 0 24 24">';
    $strokeWidth = '<svg class="apex-icon" viewBox="0 0 24 24" '
      . 'stroke-width="2">';

    $classed = '/\bclass\s*=\s*["\'][^"\']*\bapex-icon\b/i';
    $isSized = '/(?<![-\w])(width|height)\s*=/i';

    $this->assertSame(1, preg_match($classed, $good));
    $this->assertSame(0, preg_match($classed, $bad));
    $this->assertSame(1, preg_match($classed, $goodWithOtherClasses));

    // `stroke-width` is legitimate; a plain `\b` would match inside it.
    $this->assertSame(0, preg_match($isSized, $strokeWidth));
    $this->assertSame(1, preg_match($isSized, '<svg width="60" height="40">'));
  }

  /**
   * Why a tag is not an icon, or NULL when it is one.
   *
   * @param string $tag
   *   The matched opening tag.
   *
   * @return string|null
   *   The reason to skip it, or NULL.
   */
  private function reasonToSkip(string $tag): ?string {
    foreach (self::NOT_AN_ICON as $needle => $reason) {
      if (str_contains($tag, $needle)) {
        return $reason;
      }
    }

    return NULL;
  }

  /**
   * How many theme directories were discovered.
   *
   * @return int
   *   The count.
   */
  private function themeDirectories(): int {
    return count($this->themeRoots());
  }

  /**
   * Every shipped theme directory, found by its own `*.info.yml`.
   *
   * Discovered rather than listed, so a new vertical is graded automatically.
   *
   * @return list<string>
   *   Absolute directory paths.
   */
  private function themeRoots(): array {
    $found = [];
    foreach ((array) glob($this->themesRoot() . '/*/*.info.yml') as $info) {
      if (!is_string($info)) {
        continue;
      }
      $dir = dirname($info);
      if (!in_array($dir, $found, TRUE)) {
        $found[] = $dir;
      }
    }

    sort($found);
    return $found;
  }

  /**
   * Every shipped file in the thirteen themes that could hold inline SVG.
   *
   * Excludes `tests/`, where a fixture may hold a deliberately malformed icon.
   *
   * @return list<string>
   *   Absolute paths.
   */
  private function sourceFiles(): array {
    $found = [];

    foreach ($this->themeRoots() as $dir) {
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
        if (preg_match('/\.(twig|php|js|yml|html)$/', $path) !== 1) {
          continue;
        }
        $found[] = $path;
      }
    }

    sort($found);
    return $found;
  }

  /**
   * The `themes/` directory.
   *
   * @return string
   *   The absolute path.
   */
  private function themesRoot(): string {
    return dirname(__DIR__, 4);
  }

  /**
   * A path relative to `themes/`, for readable failure messages.
   *
   * @param string $file
   *   The absolute path.
   *
   * @return string
   *   The relative path.
   */
  private function relative(string $file): string {
    return str_replace($this->themesRoot() . '/', '', $file);
  }

}
