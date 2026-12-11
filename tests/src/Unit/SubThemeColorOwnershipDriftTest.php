<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * A world theme's CSS carries no color of its own.
 *
 * THEME-PLAN F5 and 2.5-1. Color is the site's scheme: apex_schemes writes
 * it, apex_theme hands it to every region as `--r-*`. apex_corporate
 * hard-coded a slate/copper/cyan palette that ignored the owner's chosen
 * scheme, which is a second owner of the fact, and the owner's scheme
 * picker silently stopped working on that site.
 *
 * Fails on a hex, `rgb()`/`rgba()` or `hsl()`/`hsla()` literal in a declaration
 * in `css/**` of a theme on ::ROSTER. The one exception is
 * `@media (forced-colors: active)`, where the system color keywords are the
 * point and a literal is never right either, but is not this test's to
 * judge. Comments are ignored.
 *
 * The roster is named debt: a world theme joins when its own theme step
 * lands (THEME-PLAN 5). Measured 2026-10-08: apex_associations
 * `css/base/variables.css` alone carries 7 hex lines.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class SubThemeColorOwnershipDriftTest extends TestCase {

  /**
   * World themes whose CSS has been brought onto the region colors.
   *
   * @var array<string, string>
   */
  private const ROSTER = [
    'apex_corporate' => 'THEME-PLAN step 2 deleted its palette (F5)',
  ];

  /**
   * A color literal.
   */
  private const LITERAL = '/#[0-9a-fA-F]{3,8}\b|\b(?:rgba?|hsla?)\(/';

  /**
   * The only at-rule a literal may sit inside.
   */
  private const EXEMPT = '/^@media\s*\(\s*forced-colors\s*:\s*active\s*\)$/';

  /**
   * No roster theme's CSS carries a color literal.
   */
  public function testRosterThemesCarryNoColorLiteral(): void {
    $problems = [];
    foreach (array_keys(self::ROSTER) as $theme) {
      $dir = $this->repoRoot() . '/themes/' . $theme . '/css';
      $this->assertDirectoryExists($dir, 'A roster theme has no css/ directory; remove it from ::ROSTER or fix the path.');
      $sheets = 0;
      $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
      foreach ($files as $file) {
        if ($file->getExtension() !== 'css') {
          continue;
        }
        $sheets++;
        $relative = substr($file->getPathname(), strlen($this->repoRoot()) + 1);
        $problems = array_merge($problems, $this->literalsIn((string) file_get_contents($file->getPathname()), $relative));
      }
      $this->assertGreaterThan(0, $sheets, 'No stylesheet was read in ' . $dir . '.');
    }
    $this->assertSame([], $problems, "A world theme's colors come from the region (var(--r-*)) or the scheme (var(--apex-scheme-*)); a literal ignores the owner's scheme:\n" . implode("\n", $problems));
  }

  /**
   * The controls: each literal kind is caught, and the exemptions hold.
   */
  public function testTheScanCanGoRed(): void {
    $css = <<<'CSS'
/* #abcdef in a comment is not a declaration */
#title .a { color: #fff; }
.b { background: rgb(0 0 0 / 50%); }
.c { border-color: hsla(10, 50%, 50%, 1); }
.d { color: var(--r-text); }
@media (forced-colors: active) {
  .e { color: #000; }
}
@media (prefers-contrast: more) {
  .f { color: #111; }
}
CSS;
    $this->assertSame([
      'planted.css:2 color: #fff',
      'planted.css:3 background: rgb(0 0 0 / 50%)',
      'planted.css:4 border-color: hsla(10, 50%, 50%, 1)',
      'planted.css:10 color: #111',
    ], $this->literalsIn($css, 'planted.css'));
  }

  /**
   * The color literals in one stylesheet's declarations.
   *
   * Walks the sheet once, keeping the at-rule stack, so a literal knows
   * whether it sits in `forced-colors`. Only declaration blocks are read:
   * an id selector (`#title`) is not a color.
   *
   * @param string $css
   *   A stylesheet.
   * @param string $file
   *   Its path, for messages.
   *
   * @return list<string>
   *   "file:line declaration" for each offending declaration.
   */
  private function literalsIn(string $css, string $file): array {
    // Blank comments out but keep their newlines, so line numbers hold.
    $css = (string) preg_replace_callback('#/\*.*?\*/#s', static fn (array $m): string => (string) preg_replace('/[^\n]/', ' ', $m[0]), $css);
    $found = [];
    $stack = [];
    $buffer = '';
    $length = strlen($css);
    for ($i = 0; $i < $length; $i++) {
      $char = $css[$i];
      if ($char === '{') {
        $prelude = (string) preg_replace('/\s+/', ' ', trim($buffer));
        $buffer = '';
        if (str_starts_with($prelude, '@')) {
          $stack[] = $prelude;
          continue;
        }
        $close = strpos($css, '}', $i);
        if ($close === FALSE) {
          break;
        }
        $exempt = FALSE;
        foreach ($stack as $at) {
          $exempt = $exempt || preg_match(self::EXEMPT, $at) === 1;
        }
        if (!$exempt) {
          $offset = $i + 1;
          foreach (explode(';', substr($css, $offset, $close - $offset)) as $declaration) {
            if (preg_match(self::LITERAL, $declaration) === 1) {
              $line = substr_count($css, "\n", 0, $offset + strspn($declaration, " \t\n\r")) + 1;
              $found[] = $file . ':' . $line . ' ' . preg_replace('/\s+/', ' ', trim($declaration));
            }
            $offset += strlen($declaration) + 1;
          }
        }
        $i = $close;
        continue;
      }
      if ($char === '}') {
        array_pop($stack);
        $buffer = '';
        continue;
      }
      if ($char === ';' && str_starts_with(trim($buffer), '@')) {
        $buffer = '';
        continue;
      }
      $buffer .= $char;
    }
    return $found;
  }

  /**
   * The repository root.
   *
   * @return string
   *   An absolute path.
   */
  private function repoRoot(): string {
    return ApexThemePaths::requireMonorepo();
  }

}
