<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * No theme reads Paragraphs Bundles' pixel tokens.
 *
 * THEME-PLAN F11 and 2.5-2. `--pb-pxN` belongs to Paragraphs Bundles, which
 * is not a theme dependency: a theme reading it renders with no value on a
 * site without PB. The mockups use `--pb-pxN` freely, so every one becomes
 * `--apex-pxN` (`css/base/apex-variables.css`) or an `--apex-space-*` step
 * when a world is built (THEME-PLAN 2.4).
 *
 * Fails on any `var(--pb-px` in any text file of the theme and of every sibling APEX theme beside it, comments
 * included: a commented-out read is the next one to be uncommented.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ThemePbPxDriftTest extends TestCase {

  /**
   * The read this test forbids.
   */
  private const NEEDLE = 'var(--pb-px';

  /**
   * No file in the theme (or a sibling APEX theme) reads a `--pb-px*` token.
   */
  public function testNoThemeReadsPbPixelTokens(): void {
    $found = [];
    $read = 0;
    foreach (ApexThemePaths::themeDirs() as $themeDir) {
      // The starter kit sits inside the base theme and is read with it.
      if ($themeDir === ApexThemePaths::starterKit() || !is_dir($themeDir)) {
        continue;
      }
      $root = dirname($themeDir);
      $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($themeDir, \FilesystemIterator::SKIP_DOTS));
      foreach ($files as $file) {
        // This file names the needle to forbid it; it is the one exclusion.
        if (!$file->isFile() || !ApexThemePaths::isThemeFile($file->getPathname(), $themeDir) || str_contains($file->getPathname(), '/node_modules/') || $file->getRealPath() === __FILE__) {
          continue;
        }
        $text = (string) file_get_contents($file->getPathname());
        // Binary files (pictures, fonts) cannot carry a CSS read.
        if (str_contains($text, "\0")) {
          continue;
        }
        $read++;
        $found = array_merge($found, $this->readsIn($text, substr($file->getPathname(), strlen($root) + 1)));
      }
    }
    // Control: the whole tree was read, not an empty or wrong directory. The
    // base theme alone ships over 500 files; the full suite far more.
    $this->assertGreaterThan(500, $read, 'Too few files were read under the theme for the scan to mean anything.');
    $this->assertSame([], $found, "A theme reads Paragraphs Bundles' pixel tokens. Use --apex-pxN or an --apex-space-* step:\n" . implode("\n", $found));
  }

  /**
   * The control: a planted read is caught, a declaration name is not.
   */
  public function testTheScanCanGoRed(): void {
    $this->assertSame(
      ['planted.css:2'],
      $this->readsIn(".a { --pb-px8-note: 1; }\n.b { padding: var(--pb-px8); }", 'planted.css'),
    );
  }

  /**
   * The lines in one file that read a `--pb-px*` token.
   *
   * @param string $text
   *   The file's contents.
   * @param string $file
   *   Its path, for messages.
   *
   * @return list<string>
   *   "file:line" for each line that reads one.
   */
  private function readsIn(string $text, string $file): array {
    $found = [];
    foreach (explode("\n", $text) as $index => $line) {
      if (str_contains($line, self::NEEDLE)) {
        $found[] = $file . ':' . ($index + 1);
      }
    }
    return $found;
  }

}
