<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex\Traits\CssRuleReaderTrait;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Pins the type utility classes the sites rely on: .lede .kicker a.more .pull.
 *
 * They moved here from the fwc_apex site theme (APEX audit 2026-10-12, item
 * 3), so every site gets them. Three facts keep them honest:
 *
 * - (a) each is declared once, inside `@layer apex.components` (styling, so
 *   a module can outrank it; the tokens layer is for losable defaults);
 * - (b) none carries a literal color: text colors read region variables, so
 *   a scheme change reaches them;
 * - (c) none sets a physical left/right property (the theme is RTL-safe);
 * - (d) every selector in the components layer starts with `.apex-page `, so
 *   nothing outside the page wrapper is styled (owner rule, review 2026-10-12).
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class TypeUtilityClassesDriftTest extends TestCase {

  use CssRuleReaderTrait;

  /**
   * The selectors, whitespace-normalized.
   */
  private const SELECTORS = [
    '.apex-page .lede',
    '.apex-page .kicker',
    '.apex-page a.more',
    '.apex-page a.more:hover',
    '.apex-page .pull',
  ];

  /**
   * Facts (a), (b), (c).
   */
  public function testEachUtilityIsDeclaredOnceInTheComponentsLayerWithoutLiteralColors(): void {
    $path = ApexThemePaths::theme() . '/css/typography/apex-typography-base.css';
    $this->assertFileExists($path);
    $rules = $this->cssRules((string) file_get_contents($path));
    foreach (self::SELECTORS as $selector) {
      $matching = array_values(array_filter($rules, fn (array $r): bool => $r['selector'] === $selector));
      $this->assertCount(1, $matching, sprintf('%s must be declared exactly once.', $selector));
      $this->assertSame(['@layer apex.components'], $matching[0]['context'], sprintf('%s must sit in @layer apex.components.', $selector));
      $this->assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b|\b(?:rgb|hsl|oklch)a?\(/i', $matching[0]['body'], sprintf('%s carries a literal color.', $selector));
      $this->assertDoesNotMatchRegularExpression('/(?:^|[;\s])(?:margin|padding)-(?:left|right)\s*:|(?:^|[;\s])(?:left|right)\s*:|text-align:\s*(?:left|right)/', $matching[0]['body'], sprintf('%s uses a physical direction.', $selector));
    }
    // Fact (d): no unscoped selector anywhere in the components layer.
    $components = array_filter($rules, fn (array $r): bool => $r['context'] === ['@layer apex.components']);
    $this->assertNotSame([], $components, 'The scan found no rules in @layer apex.components.');
    foreach ($components as $rule) {
      foreach (explode(',', $rule['selector']) as $part) {
        $this->assertStringStartsWith('.apex-page ', trim($part), sprintf('%s is not scoped to .apex-page.', trim($part)));
      }
    }
    // Control: the reader sees both layers, so the layer check can fail.
    $contexts = array_unique(array_map(fn (array $r): string => implode('>', $r['context']), $rules));
    $this->assertContains('@layer apex.tokens', $contexts);
  }

}
