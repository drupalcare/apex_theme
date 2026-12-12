<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Core popups (jQuery UI dialogs) are styled by apex_theme, and only theirs.
 *
 * `css/components/core-dialog.css` is unlayered and sits on markup core owns,
 * so a loose selector would restyle the page behind the popup. Three facts:
 *
 * - (a) apex_theme.info.yml extends `core/drupal.dialog` with
 *   `apex_theme/core-dialog`, so the CSS loads only when a popup opens and
 *   every sub-theme inherits it;
 * - (b) that library points at a stylesheet that exists;
 * - (c) every selector in the stylesheet starts with `.ui-dialog` or
 *   `.ui-widget-overlay`;
 * - (d) the file stays unlayered (no `@layer`);
 * - (e) `!important` appears only inside the phone `max-width` media block
 *   and the reduced-motion block.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class UiDialogCssDriftTest extends TestCase {

  /**
   * The stylesheet path, relative to the theme.
   */
  private const CSS = 'css/components/core-dialog.css';

  /**
   * Fact (a).
   */
  public function testInfoFileExtendsTheCoreDialogLibrary(): void {
    $info = Yaml::decode((string) file_get_contents(ApexThemePaths::theme() . '/apex_theme.info.yml'));
    $this->assertIsArray($info['libraries-extend']['core/drupal.dialog'] ?? NULL, 'libraries-extend for core/drupal.dialog is gone.');
    $this->assertContains('apex_theme/core-dialog', $info['libraries-extend']['core/drupal.dialog']);
  }

  /**
   * Fact (b).
   */
  public function testLibraryPointsAtAnExistingStylesheet(): void {
    $libraries = Yaml::decode((string) file_get_contents(ApexThemePaths::theme() . '/apex_theme.libraries.yml'));
    $this->assertArrayHasKey(self::CSS, $libraries['core-dialog']['css']['component'] ?? [], 'The core-dialog library no longer declares its stylesheet.');
    $this->assertFileExists(ApexThemePaths::theme() . '/' . self::CSS);
  }

  /**
   * Fact (c), with a control that the scan sees selectors at all.
   */
  public function testEverySelectorStartsWithTheDialogRoot(): void {
    $css = (string) file_get_contents(ApexThemePaths::theme() . '/' . self::CSS);
    $this->assertNotSame('', $css);
    $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
    $selectors = [];
    // Preludes of top-level rules and of rules nested in @media. @-rule
    // preludes are skipped.
    preg_match_all('~(?:^|[};{])\s*([^{};@]+?)\s*\{~', $css, $matches);
    foreach ($matches[1] as $prelude) {
      foreach (self::splitSelectors($prelude) as $selector) {
        $selectors[] = $selector;
      }
    }
    $this->assertGreaterThan(20, count($selectors), 'The scan found too few selectors; it is not reading the file.');
    $bad = array_filter($selectors, static fn (string $s): bool => !preg_match('~^\.(ui-dialog|ui-widget-overlay)(?![\w-])~', $s));
    $this->assertSame([], array_values($bad), 'Selectors outside .ui-dialog / .ui-widget-overlay would restyle the page.');
  }

  /**
   * Fact (d): an @layer wrap would let core's unlayered theme.css win.
   */
  public function testStylesheetStaysUnlayered(): void {
    $css = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(ApexThemePaths::theme() . '/' . self::CSS));
    $this->assertNotSame('', $css);
    $this->assertStringNotContainsString('@layer', $css, 'core-dialog.css must stay unlayered.');
  }

  /**
   * Fact (e), with a control that the scan sees the allowed uses.
   */
  public function testImportantOnlyInsidePhoneAndReducedMotionBlocks(): void {
    $css = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(ApexThemePaths::theme() . '/' . self::CSS));
    $allowed = 0;
    $outside = $css;
    foreach (['max-width: 40rem', 'prefers-reduced-motion: reduce'] as $query) {
      $start = strpos($outside, '@media (' . $query . ')');
      $this->assertNotFalse($start, sprintf('The @media (%s) block is gone.', $query));
      $open = (int) strpos($outside, '{', $start);
      $depth = 0;
      $end = $open;
      for ($n = strlen($outside); $end < $n; $end++) {
        if ($outside[$end] === '{') {
          $depth++;
        }
        elseif ($outside[$end] === '}' && --$depth === 0) {
          break;
        }
      }
      $allowed += substr_count(substr($outside, $open, $end - $open), '!important');
      $outside = substr($outside, 0, $start) . substr($outside, $end + 1);
    }
    $this->assertGreaterThan(0, $allowed, 'The scan saw no !important in the allowed blocks; it is not reading them.');
    $this->assertSame(0, substr_count($outside, '!important'), '!important outside the phone / reduced-motion blocks.');
  }

  /**
   * Splits a selector list on top-level commas (not inside :is(...)).
   *
   * @return list<string>
   *   The trimmed selectors.
   */
  private static function splitSelectors(string $prelude): array {
    $parts = [];
    $depth = 0;
    $current = '';
    foreach (str_split($prelude) as $char) {
      if ($char === '(') {
        $depth++;
      }
      elseif ($char === ')') {
        $depth--;
      }
      if ($char === ',' && $depth === 0) {
        $parts[] = trim($current);
        $current = '';
        continue;
      }
      $current .= $char;
    }
    $parts[] = trim($current);
    return array_values(array_filter($parts, static fn (string $s): bool => $s !== ''));
  }

}
