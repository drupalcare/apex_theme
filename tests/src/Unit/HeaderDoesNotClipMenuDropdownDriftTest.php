<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * No header rule may clip an `.apex-menu` nav.
 *
 * A dropdown submenu opens outside its nav's box. `overflow: hidden` (or
 * clip, auto, scroll) on a `nav` that is an APEX menu cuts the submenu off
 * while `aria-expanded` is true and the element is "visible" to every
 * computed-style check. `header.css` clips plain link rows with
 * `nav:not(.apex-menu)`; this test goes red if a rule clips the menu again.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class HeaderDoesNotClipMenuDropdownDriftTest extends UnitTestCase {

  /**
   * The stylesheet under test.
   */
  private static function css(): string {
    return (string) file_get_contents(ApexThemePaths::theme() . '/css/components/header.css');
  }

  /**
   * Selectors whose subject is a nav that can be an APEX menu, and clip it.
   *
   * @return list<string>
   *   Offending selectors.
   */
  private static function clippingSelectors(string $css): array {
    $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
    $bad = [];
    preg_match_all('~([^{}]+)\{([^{}]*)\}~', $css, $rules, PREG_SET_ORDER);
    foreach ($rules as $rule) {
      if (!preg_match('~overflow(-x|-y|-inline|-block)?\s*:\s*(hidden|clip|auto|scroll)~', $rule[2])) {
        continue;
      }
      foreach (explode(',', $rule[1]) as $selector) {
        $selector = trim($selector);
        // The subject is the last compound selector.
        $subject = preg_split('#[\s>+~]+(?![^(]*\))#', $selector);
        $subject = (string) end($subject);
        $is_nav = str_starts_with($subject, 'nav') || str_contains($subject, '.apex-menu');
        if ($is_nav && !str_contains($subject, ':not(.apex-menu)') && !str_contains($subject, '__')) {
          $bad[] = $selector;
        }
      }
    }
    return $bad;
  }

  /**
   * The real stylesheet clips nothing that is an APEX menu.
   */
  public function testHeaderDoesNotClipApexMenu(): void {
    $css = self::css();
    self::assertStringContainsString('.apex-header__inner nav', $css, 'header.css was not read.');
    self::assertSame([], self::clippingSelectors($css));
  }

  /**
   * Red-proof: the checker catches the old rule and passes the new one.
   */
  #[DataProvider('samples')]
  public function testCheckerCanFail(string $css, int $expected): void {
    self::assertCount($expected, self::clippingSelectors($css));
  }

  /**
   * Samples.
   *
   * @return array<string, array{string, int}>
   *   Case name mapped to the CSS and the expected clipping-selector count.
   */
  public static function samples(): array {
    return [
      'the old rule' => ['.apex-header__inner nav { overflow: hidden; }', 1],
      'the menu itself' => ['.x nav.apex-menu { overflow-x: clip; }', 1],
      'the fixed rule' => ['.apex-header__inner nav:not(.apex-menu) { overflow: hidden; }', 0],
      'the logo text' => ['.apex-header__inner .site-name { overflow: hidden; }', 0],
    ];
  }

}
