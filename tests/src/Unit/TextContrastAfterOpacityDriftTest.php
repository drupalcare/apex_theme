<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex\Traits\CssRuleReaderTrait;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Keeps blockquote and figcaption text at 4.5:1 after any opacity is applied.
 *
 * The scheme checks measure `--r-text` on `--r-background` at full opacity.
 * A rule that then sets `opacity` on the text element lowers the result
 * without any check seeing it: at the old 0.8 and 0.7 tokens, 50 and 79 of
 * the 684 text/background pairs in the 36 signature schemes fell below the
 * WCAG 1.4.3 minimum of 4.5:1. The two rules now set no opacity.
 *
 * This test reads the opacity those two rules really apply (1 when they set
 * none, the token's value when they use one) and computes the contrast of
 * every signature scheme pair at that opacity. It goes red if an opacity
 * comes back that any signature scheme cannot carry.
 *
 * Not covered, needs checking: the 50 scheme templates, whose palettes are
 * derived at run time by the engine (it enforces 4.5 at full opacity only).
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class TextContrastAfterOpacityDriftTest extends TestCase {

  use CssRuleReaderTrait;

  /**
   * The WCAG 1.4.3 minimum for normal text.
   */
  private const MINIMUM = 4.5;

  /**
   * The two text rules, whitespace-normalized.
   */
  private const SELECTORS = [
    '.apex-page blockquote:not(nav blockquote)',
    '.apex-page figcaption:not(nav figcaption)',
  ];

  /**
   * Every signature scheme pair holds 4.5:1 at the rules' real opacity.
   */
  public function testSignatureSchemePairsHoldContrastAfterOpacity(): void {
    $pairs = $this->signaturePairs();
    // Control: the corpus is read, not empty (684 when written).
    $this->assertGreaterThan(600, count($pairs), 'The signature scheme corpus was not read.');
    foreach (self::SELECTORS as $selector) {
      $opacity = $this->effectiveOpacity($selector);
      $failing = [];
      foreach ($pairs as [$file, $text, $background]) {
        $ratio = $this->contrast($this->blend($text, $background, $opacity), $background);
        if ($ratio < self::MINIMUM) {
          $failing[] = sprintf('%s %s on %s = %.2f', $file, $text, $background, $ratio);
        }
      }
      $this->assertSame([], array_slice($failing, 0, 5), sprintf(
        '%s at opacity %s drops %d of %d pairs below %s:1 (first five shown).',
        $selector,
        $opacity,
        count($failing),
        count($pairs),
        self::MINIMUM,
      ));
    }
  }

  /**
   * The contrast math is right: black on white is 21, 0.7 grey fails.
   */
  public function testTheInstrumentCanFail(): void {
    $this->assertEqualsWithDelta(21.0, $this->contrast('#000000', '#ffffff'), 0.001);
    // Dark text on a light ground at 0.4 opacity cannot pass.
    $this->assertLessThan(self::MINIMUM, $this->contrast($this->blend('#33465c', '#ffffff', 0.4), '#ffffff'));
    // The fwc scheme case from the audit: 5.45 at 0.8, 4.15 at 0.7.
    $this->assertEqualsWithDelta(5.45, $this->contrast($this->blend('#33465c', '#ffffff', 0.8), '#ffffff'), 0.05);
    $this->assertEqualsWithDelta(4.15, $this->contrast($this->blend('#33465c', '#ffffff', 0.7), '#ffffff'), 0.05);
  }

  /**
   * Returns the opacity a rule applies: 1 when it sets none.
   */
  private function effectiveOpacity(string $selector): float {
    $regions = (string) file_get_contents($this->themeRoot() . '/css/base/apex-variables-regions.css');
    $values = $this->cssValuesOf($regions, $selector, 'opacity');
    $rules = array_filter($this->cssRules($regions), fn (array $r): bool => $r['selector'] === $selector);
    $this->assertNotEmpty($rules, sprintf('Rule not found: %s', $selector));
    if ($values === []) {
      return 1.0;
    }
    $value = end($values);
    if (preg_match('/^var\((--[a-z-]+)\)$/', $value, $m)) {
      $tokens = (string) file_get_contents($this->themeRoot() . '/css/base/apex-variables.css');
      $this->assertSame(1, preg_match('/' . preg_quote($m[1], '/') . ':\s*([0-9.]+);/', $tokens, $t), 'Opacity token not found: ' . $m[1]);
      return (float) $t[1];
    }
    return (float) $value;
  }

  /**
   * Reads every text/background pair declared together in a signature scheme.
   *
   * @return list<array{0: string, 1: string, 2: string}>
   *   File name, text color, background color.
   */
  private function signaturePairs(): array {
    $root = ApexThemePaths::requireSibling('modules/apex') . '/modules/apex_schemes/signature_schemes';
    $this->assertDirectoryExists($root);
    $pairs = [];
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
      if ($file->getExtension() !== 'css') {
        continue;
      }
      foreach ($this->cssRules((string) file_get_contents($file->getPathname())) as $rule) {
        $has_text = preg_match('/--r-text:\s*(#[0-9a-f]{6})\s*(?:;|$)/i', $rule['body'], $t);
        $has_bg = preg_match('/--r-background:\s*(#[0-9a-f]{6})\s*(?:;|$)/i', $rule['body'], $b);
        if ($has_text && $has_bg) {
          $pairs[] = [$file->getFilename(), strtolower($t[1]), strtolower($b[1])];
        }
      }
    }
    return $pairs;
  }

  /**
   * Returns the color a foreground shows as at an opacity over a background.
   */
  private function blend(string $foreground, string $background, float $opacity): string {
    $f = $this->rgb($foreground);
    $b = $this->rgb($background);
    $out = '#';
    for ($i = 0; $i < 3; $i++) {
      $out .= sprintf('%02x', (int) round($opacity * $f[$i] + (1 - $opacity) * $b[$i]));
    }
    return $out;
  }

  /**
   * Returns the WCAG contrast ratio of two hex colors.
   */
  private function contrast(string $a, string $b): float {
    $la = $this->luminance($a);
    $lb = $this->luminance($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * Returns the relative luminance of a hex color.
   */
  private function luminance(string $hex): float {
    [$r, $g, $b] = array_map(
      static fn (int $c): float => ($c / 255) <= 0.03928 ? ($c / 255) / 12.92 : ((($c / 255) + 0.055) / 1.055) ** 2.4,
      $this->rgb($hex),
    );
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
  }

  /**
   * Returns the red, green and blue of a #rrggbb color.
   *
   * @return list<int>
   *   Three channel values.
   */
  private function rgb(string $hex): array {
    $hex = ltrim($hex, '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
  }

  /**
   * Returns apex_theme's directory.
   */
  private function themeRoot(): string {
    return ApexThemePaths::theme();
  }

}
