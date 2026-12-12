<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex\Traits\CssRuleReaderTrait;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * A control painted with the button fill rings in the region text.
 *
 * Bug 6d (2026-10-06). `--apex-focus-ring-color` is `currentcolor` at its
 * source (apex-variables.css), which is right for a link: its text sits on
 * the region, and so does its ring. A control painted with
 * `--r-button-background` has its text on its fill, while the ring is drawn
 * outside it, on the region; `currentcolor` there measured 1.17:1 on
 * Gallery White dark. So every rule that paints a resting control with the
 * button fill sets the token to the region text on that same element, and
 * the browser half (3:1 on the region) is apex_form's
 * FocusRingAndVerticalTabContrastTest.
 *
 * Scans apex_theme and the apex module suite. A rule that paints the fill
 * without setting the token is listed in ::NOT_SET with the reason, written
 * by a person: "covered another way" and "forgotten" look identical to a
 * scanner. The sub-themes are not scanned; they feed the parent's tokens.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class FilledControlFocusRingDriftTest extends TestCase {

  use CssRuleReaderTrait;

  /**
   * The ring token.
   */
  private const TOKEN = '--apex-focus-ring-color';

  /**
   * Its value on a filled control: the region text.
   */
  private const VALUE = 'var(--r-text)';

  /**
   * Its value at its source, kept for links (transparent controls).
   */
  private const SOURCE_VALUE = 'currentcolor';

  /**
   * The rules that must set the token, as "file selector".
   *
   * The control for the scan: each must be found and must set the token.
   *
   * @var list<string>
   */
  private const OWNERS = [
    'themes/apex_theme/css/base/apex-variables-regions.css .apex-page button:not(nav button, :where(.control-btn)), .apex-page .button:not(nav .button, :where(.control-btn)), .apex-page input[type="button"]:not(nav input[type="button"], :where(.control-btn)), .apex-page input[type="reset"]:not(nav input[type="reset"], :where(.control-btn)), .apex-page input[type="submit"]:not(nav input[type="submit"], :where(.control-btn)), .apex-page .form-actions a:not(.button)',
    'themes/apex_theme/css/base/apex-svg-toggle.css .apex-svg-button__wrapper button',
  ];

  /**
   * Rules that paint the button fill without setting the token, and why.
   *
   * @var array<string, string>
   */
  private const NOT_SET = [
    'themes/apex_theme/css/base/apex-variables-regions.css .apex-page ::file-selector-button' => 'a pseudo-element, never focused; apex_theme\'s input--file template replaces it with .apex-file-upload',
    'themes/apex_theme/css/components/header.css .apex-header__utility button' => 'the same elements match apex-variables-regions.css\'s button color set and apex-svg-toggle.css, which set it',
    'themes/apex_theme/css/components/progress-bar.css .progress__bar' => 'not focusable',
    'modules/apex/modules/apex_form/css/components/apex-form-elements.css .apex-file-upload__button' => 'a .button (apex_theme\'s input--file.html.twig:29), so apex-variables-regions.css\'s button color set sets the token on it',
    'modules/apex/modules/apex_form/css/components/apex-form-elements.css .button--primary.apex-button' => 'a .button, so apex-variables-regions.css\'s button color set sets the token on it',
    'themes/apex_theme/css/components/pager.css .apex-pager__item.is-active a' => 'outside bug 6d\'s approved scope; its ring contrast needs checking',
    'themes/apex_theme/css/components/system-tabs.css .tabs.primary > li.is-active > a' => 'outside bug 6d\'s approved scope; its ring contrast needs checking',
    'themes/apex_theme/css/components/system-tabs.css .tabs.secondary > li.is-active > a' => 'outside bug 6d\'s approved scope; its ring contrast needs checking',
    'modules/apex/modules/apex_overlay_login/css/overlay-login.css .apex-overlay-login__trigger--close button' => 'another module (apex_overlay_login), outside bug 6d\'s approved scope; needs checking',
    'modules/apex/modules/apex_overlay_login/css/overlay-login.css .apex-overlay-login__panel form button' => 'another module (apex_overlay_login), outside bug 6d\'s approved scope; needs checking',
  ];

  /**
   * Every rule painting the resting button fill sets the ring token.
   */
  public function testEveryFilledControlRingsInTheRegionText(): void {
    $fills = $this->fillRules();
    // Control: the scan must find the rules this test exists for.
    foreach (self::OWNERS as $owner) {
      $this->assertArrayHasKey($owner, $fills, 'The scan did not find ' . $owner . '; the reader or the selector changed.');
    }

    $missing = [];
    foreach ($fills as $key => $values) {
      if (isset(self::NOT_SET[$key])) {
        continue;
      }
      if (!in_array(self::VALUE, $values, TRUE)) {
        $missing[] = $key . ($values === [] ? ' (no ' . self::TOKEN . ')' : ' (' . self::TOKEN . ': ' . implode(', ', $values) . ')');
      }
    }
    $this->assertSame([], $missing, "These rules paint a control with --r-button-background, but its focus ring stays currentcolor (the button's own text, drawn on the region):\n\n"
      . implode("\n", $missing)
      . "\n\nSet " . self::TOKEN . ': ' . self::VALUE . ' on the rule, or list it in ::NOT_SET with the reason.');
  }

  /**
   * The exclusions still name rules that paint the fill.
   */
  public function testEveryExclusionStillPaintsTheFill(): void {
    $fills = $this->fillRules();
    foreach (self::NOT_SET as $key => $reason) {
      $this->assertArrayHasKey($key, $fills, sprintf('`%s` no longer paints the button fill, so its exclusion ("%s") is stale. Remove it.', $key, $reason));
      $this->assertNotContains(self::VALUE, $fills[$key], sprintf('`%s` now sets the ring token; remove its exclusion.', $key));
    }
  }

  /**
   * The source stays `currentcolor`, and the toggle rings on :focus-visible.
   */
  public function testTheSourceStaysCurrentcolorAndTheToggleRingsForKeyboard(): void {
    $root = $this->repoRoot();
    $variables = (string) file_get_contents($root . '/themes/apex_theme/css/base/apex-variables.css');
    $this->assertSame([self::SOURCE_VALUE], $this->cssValuesOf($variables, ':root', self::TOKEN), 'The ring token\'s source must stay currentcolor: a link is transparent, so its own text color is what sits on the region.');

    $toggle = (string) file_get_contents($root . '/themes/apex_theme/css/base/apex-svg-toggle.css');
    $selectors = array_column($this->cssRules($toggle), 'selector');
    $this->assertContains('.apex-svg-button__wrapper button:focus-visible', $selectors);
    $this->assertNotContains('.apex-svg-button__wrapper button:focus', $selectors, 'The menu toggle must ring on :focus-visible, not on every mouse click.');
  }

  /**
   * Finds every resting rule that paints `--r-button-background`.
   *
   * @return array<string, list<string>>
   *   The ring token's values in each rule, keyed by "file selector".
   */
  private function fillRules(): array {
    $root = $this->repoRoot();
    $found = [];
    $sheets = 0;
    foreach (['themes/apex_theme', 'modules/apex'] as $tree) {
      $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $tree, \FilesystemIterator::SKIP_DOTS));
      foreach ($files as $file) {
        if ($file->getExtension() !== 'css' || str_contains($file->getPathname(), '/node_modules/')) {
          continue;
        }
        $sheets++;
        $relative = substr($file->getPathname(), strlen($root) + 1);
        foreach ($this->cssRules((string) file_get_contents($file->getPathname())) as $rule) {
          if (preg_match('/:(hover|active|focus)/', $rule['selector']) === 1) {
            continue;
          }
          $paints = FALSE;
          $ring = [];
          foreach ($this->cssDeclarations($rule['body']) as [$name, $value]) {
            if (in_array($name, ['background', 'background-color'], TRUE) && str_starts_with($value, 'var(--r-button-background')
              && !str_starts_with($value, 'var(--r-button-background-')) {
              $paints = TRUE;
            }
            if ($name === self::TOKEN) {
              $ring[] = $value;
            }
          }
          if ($paints) {
            $key = $relative . ' ' . $rule['selector'];
            $found[$key] = array_merge($found[$key] ?? [], $ring);
          }
        }
      }
    }
    // Control: the scan must have read both trees.
    $this->assertGreaterThan(100, $sheets);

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
