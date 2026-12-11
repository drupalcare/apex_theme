<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex\Traits\CssRuleReaderTrait;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The page grid, viewport and ratio tokens have one owner: apex_theme.
 *
 * THEME-PLAN 2.3 A1, A2, A8 (apex_sites docs/mockups/THEME-PLAN.md). Twelve
 * of the thirteen mockups each declared their own grid (`--world-layout-*`),
 * viewport height and picture ratios. The base theme now declares them once,
 * in `@layer apex.tokens` so a world theme feeding them wins without a
 * specificity fight, with inert defaults (one column, every line `1 / -1`)
 * so nothing changes until a world feeds them.
 *
 * Pins, for each token: exactly one declaration in apex_theme's CSS, on
 * `:root` in `css/base/apex-variables.css`, inside `@layer apex.tokens` and
 * outside any `@media`; its default value; and that no other theme declares
 * it on `:root` (a world feeds it on `.apex-page--<vertical>`, rule 35). Also
 * pins the three names THEME-PLAN F10/F11 refused, because each already has
 * an owner: no theme declares them.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class LayoutGridTokenDriftTest extends TestCase {

  use CssRuleReaderTrait;

  /**
   * The owning stylesheet, relative to the repository root.
   */
  private const OWNER = 'themes/apex_theme/css/base/apex-variables.css';

  /**
   * The layer the defaults must sit in, so a feeding theme outranks them.
   */
  private const LAYER = '@layer apex.tokens';

  /**
   * Each token and its default.
   *
   * @var array<string, string>
   */
  private const TOKENS = [
    '--apex-layout-columns' => '1',
    '--apex-layout-rail' => '1 / -1',
    '--apex-layout-body' => '1 / -1',
    '--apex-layout-lead' => '1 / -1',
    '--apex-layout-half-1' => '1 / -1',
    '--apex-layout-half-2' => '1 / -1',
    '--apex-viewport-height' => '100dvh',
    '--apex-ratio-wide' => '21 / 9',
    '--apex-ratio-photo' => '3 / 2',
    '--apex-ratio-portrait' => '4 / 5',
    '--apex-ratio-cover' => '3 / 4',
    '--apex-ratio-square' => '1 / 1',
  ];

  /**
   * Names THEME-PLAN refused, and the owner each one already has.
   *
   * @var array<string, string>
   */
  private const REFUSED = [
    '--apex-layout-max' => 'the maximum width is --apex-site-width, written by apex_width (F11)',
    '--apex-layout-gutter' => 'the gutter is --apex-grid-gap, apex-tokens.css (F11)',
    '--apex-header-height' => 'a module that pins the header owns its height; offsets read --apex-scroll-offset (F10)',
  ];

  /**
   * Each token is declared once, in its owner, layer and selector.
   */
  public function testEachTokenIsDeclaredOnceInTheTokensLayer(): void {
    $declarations = $this->declarations(['themes/apex_theme']);
    $problems = [];
    foreach (self::TOKENS as $token => $default) {
      $found = $declarations[$token] ?? [];
      if (count($found) !== 1) {
        $problems[] = sprintf('%s is declared %d times in apex_theme (%s); it must be declared exactly once.', $token, count($found), implode('; ', array_column($found, 'where')));
        continue;
      }
      $only = $found[0];
      if ($only['file'] !== self::OWNER || $only['selector'] !== ':root') {
        $problems[] = sprintf('%s is declared at %s; its home is `:root` in %s.', $token, $only['where'], self::OWNER);
      }
      if (!in_array(self::LAYER, $only['context'], TRUE) || $this->cssInMedia($only['context'])) {
        $problems[] = sprintf('%s must sit in %s and outside any @media, or a world theme feeding it cannot win (context: %s).', $token, self::LAYER, implode(' > ', $only['context']) ?: 'none');
      }
      if ($only['value'] !== $default) {
        $problems[] = sprintf('%s defaults to `%s`; the pinned default is `%s`.', $token, $only['value'], $default);
      }
    }
    $this->assertSame([], $problems, implode("\n", $problems));
  }

  /**
   * No other theme declares a token on `:root`.
   */
  public function testNoOtherThemeRedeclaresTokenAtRoot(): void {
    $declarations = $this->declarations($this->otherThemes());
    $problems = [];
    foreach (array_keys(self::TOKENS) as $token) {
      foreach ($declarations[$token] ?? [] as $declaration) {
        if (preg_match('/(^|,\s*):root\b/', $declaration['selector']) === 1) {
          $problems[] = $declaration['where'] . ' declares ' . $token . ' on :root.';
        }
      }
    }
    $this->assertSame([], $problems, "A world theme feeds the grid on `.apex-page--<vertical>` (rule 35), never on `:root`, where it would be a second owner of apex_theme's default:\n" . implode("\n", $problems));
  }

  /**
   * The names THEME-PLAN refused are declared by no theme.
   */
  public function testTheRefusedNamesAreDeclaredNowhere(): void {
    $declarations = $this->declarations(array_merge(['themes/apex_theme'], $this->otherThemes()));
    $problems = [];
    foreach (self::REFUSED as $token => $owner) {
      foreach ($declarations[$token] ?? [] as $declaration) {
        $problems[] = $declaration['where'] . ' declares ' . $token . ': ' . $owner . '.';
      }
    }
    $this->assertSame([], $problems, implode("\n", $problems));
  }

  /**
   * The controls: the reader finds declarations, and a planted one is seen.
   */
  public function testTheScanCanGoRed(): void {
    // Positive control: a token the owner has always declared is found once,
    // on :root, in the tokens layer.
    $declarations = $this->declarations(['themes/apex_theme']);
    $this->assertCount(1, $declarations['--apex-content-width'] ?? [], 'The reader must find --apex-content-width, declared once in ' . self::OWNER . '.');

    // A digit in a property name must parse (`--apex-layout-half-1`).
    $planted = $this->declarationsIn("@layer apex.tokens { .apex-page--x, :root { --apex-layout-half-1: 2 / 3; } }", 'planted.css');
    $this->assertSame(':root', explode(', ', $planted['--apex-layout-half-1'][0]['selector'])[1]);
    $this->assertSame('2 / 3', $planted['--apex-layout-half-1'][0]['value']);

    // A declaration inside @media is reported as such.
    $media = $this->declarationsIn("@layer apex.tokens { @media (min-width: 1px) { :root { --apex-ratio-wide: 1 / 1; } } }", 'planted.css');
    $this->assertTrue($this->cssInMedia($media['--apex-ratio-wide'][0]['context']));

    // The other themes are found.
    $this->assertGreaterThanOrEqual(12, count($this->otherThemes()));
  }

  /**
   * Every custom property declaration under the given trees.
   *
   * @param list<string> $trees
   *   Directories relative to the repository root.
   *
   * @return array<string, list<array{file: string, where: string, selector: string, context: list<string>, value: string}>>
   *   Declarations keyed by property name.
   */
  private function declarations(array $trees): array {
    $root = $this->repoRoot();
    $found = [];
    $sheets = 0;
    foreach ($trees as $tree) {
      $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $tree, \FilesystemIterator::SKIP_DOTS));
      foreach ($files as $file) {
        if ($file->getExtension() !== 'css' || str_contains($file->getPathname(), '/node_modules/')) {
          continue;
        }
        $sheets++;
        $relative = substr($file->getPathname(), strlen($root) + 1);
        foreach ($this->declarationsIn((string) file_get_contents($file->getPathname()), $relative) as $name => $list) {
          $found[$name] = array_merge($found[$name] ?? [], $list);
        }
      }
    }
    // Control: an empty scan must not read as clean.
    $this->assertGreaterThan(0, $sheets, 'No stylesheet was read under ' . implode(', ', $trees) . '.');

    return $found;
  }

  /**
   * Custom property declarations in one stylesheet.
   *
   * @param string $css
   *   A stylesheet.
   * @param string $file
   *   Its path, for messages.
   *
   * @return array<string, list<array{file: string, where: string, selector: string, context: list<string>, value: string}>>
   *   Declarations keyed by property name.
   */
  private function declarationsIn(string $css, string $file): array {
    $found = [];
    foreach ($this->cssRules($css) as $rule) {
      preg_match_all('/(?:^|;)\s*(--[A-Za-z0-9_-]+)\s*:\s*([^;]*)/', $rule['body'], $matches, PREG_SET_ORDER);
      foreach ($matches as [, $name, $value]) {
        $found[$name][] = [
          'file' => $file,
          'where' => $file . ' ' . $rule['selector'],
          'selector' => $rule['selector'],
          'context' => $rule['context'],
          'value' => $this->cssNormalize($value),
        ];
      }
    }
    return $found;
  }

  /**
   * Every theme directory except apex_theme.
   *
   * @return list<string>
   *   Paths relative to the repository root.
   */
  private function otherThemes(): array {
    $themes = [];
    foreach (glob($this->repoRoot() . '/themes/*', GLOB_ONLYDIR) ?: [] as $dir) {
      if (basename($dir) !== 'apex_theme') {
        $themes[] = 'themes/' . basename($dir);
      }
    }
    return $themes;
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
