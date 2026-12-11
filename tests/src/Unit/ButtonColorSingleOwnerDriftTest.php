<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex\Traits\CssRuleReaderTrait;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The button's colors are painted in one apex_theme stylesheet.
 *
 * Plan G2 (2026-10-16, apex_sites
 * docs/architecture/PLAN-design-system-one-source-2026-10-16.md). Two rule
 * sets in apex_theme painted the same buttons with --r-button-*:
 * apex-base.css (BUTTONS) and apex-variables-regions.css. The weightier one
 * won on every element, so the other was dead code that read as the owner,
 * and a sub-theme author could not tell which to follow. The colors now
 * live in apex-variables-regions.css only; apex-base.css keeps the shape.
 *
 * Pins: no apex_theme stylesheet other than ::OWNER declares a color
 * property whose value reads `--r-button-*` on a button subject (`.button`,
 * `button`, or `input[type=button|reset|submit]`, the last compound of a
 * selector). Component families with their own markup are listed in
 * ::ELSEWHERE with the reason, written by a person.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ButtonColorSingleOwnerDriftTest extends TestCase {

  use CssRuleReaderTrait;

  /**
   * The one stylesheet that paints the button colors.
   */
  private const OWNER = 'css/base/apex-variables-regions.css';

  /**
   * The color properties a button rule may paint.
   *
   * @var list<string>
   */
  private const PROPERTIES = [
    'color',
    'background',
    'background-color',
    'border',
    'border-color',
    'border-top',
    'border-right',
    'border-bottom',
    'border-left',
    'border-block',
    'border-inline',
    'border-top-color',
    'border-right-color',
    'border-bottom-color',
    'border-left-color',
    'border-block-color',
    'border-inline-color',
  ];

  /**
   * Other rules that paint --r-button-* on a button subject, and why.
   *
   * Keyed by "file selector" (theme-relative path, normalized selector).
   *
   * @var array<string, string>
   */
  private const ELSEWHERE = [
    'css/components/header.css .apex-header__utility button' => 'the header utility bar\'s own control (header.css), a component family with its own markup; plan G-row, not this rule set',
    'css/base/apex-svg-toggle.css .apex-svg-button__wrapper button' => 'the menu toggle (apex-svg-toggle.css), its own component; it sits in nav, which the button set excludes',
    'css/base/apex-svg-toggle.css .apex-svg-button__wrapper button:hover' => 'the menu toggle\'s hover, same component',
    'css/base/apex-base.css .apex-page button.button--secondary:not(nav button, :where(.control-btn)), .apex-page .button.button--secondary:not(nav .button, :where(.control-btn)), .apex-page input[type="button"].button--secondary:not(nav input[type="button"], :where(.control-btn)), .apex-page input[type="reset"].button--secondary:not(nav input[type="reset"], :where(.control-btn)), .apex-page input[type="submit"].button--secondary:not(nav input[type="submit"], :where(.control-btn)), .apex-page .form-actions a.button--secondary:not(.button)' => 'the .button--secondary variant (outline border in the button fill), one class above the base set; ButtonVariantVocabularyDriftTest pins it in apex-base.css (plan G3 moves variants)',
    'css/base/apex-base.css .apex-page button.button--secondary:not(nav button, :where(.control-btn)):hover, .apex-page .button.button--secondary:not(nav .button, :where(.control-btn)):hover, .apex-page input[type="button"].button--secondary:not(nav input[type="button"], :where(.control-btn)):hover, .apex-page input[type="reset"].button--secondary:not(nav input[type="reset"], :where(.control-btn)):hover, .apex-page input[type="submit"].button--secondary:not(nav input[type="submit"], :where(.control-btn)):hover, .apex-page .form-actions a.button--secondary:not(.button):hover' => 'the .button--secondary hover, same variant',
  ];

  /**
   * Only the owner paints --r-button-* on a button.
   */
  public function testOnlyTheOwnerPaintsButtonColors(): void {
    $found = $this->paintersIn($this->themeRoot());
    // Control: the owner's own rules are found, so the scan reads them.
    $owner = array_filter(array_keys($found), static fn (string $key): bool => str_starts_with($key, self::OWNER . ' '));
    $this->assertCount(2, $owner, 'The scan did not find the two button color rules (rest, hover) in ' . self::OWNER . '; the reader or the rules changed.');

    $others = array_diff_key(array_filter($found, static fn (string $key): bool => !str_starts_with($key, self::OWNER . ' '), ARRAY_FILTER_USE_KEY), self::ELSEWHERE);
    $this->assertSame([], array_keys($others), "A second apex_theme rule paints a button with --r-button-*. The button colors have one home, " . self::OWNER . ":\n" . implode("\n", array_keys($others)));
  }

  /**
   * Every exception still paints a button, or it is stale.
   */
  public function testEveryExceptionIsStillReal(): void {
    $found = $this->paintersIn($this->themeRoot());
    foreach (array_keys(self::ELSEWHERE) as $key) {
      $this->assertArrayHasKey($key, $found, 'Stale exception, remove it: ' . $key);
    }
  }

  /**
   * The control: a planted second rule set is seen; a non-button is not.
   */
  public function testTheScanCanGoRed(): void {
    $planted = "/* .x .button { color: var(--r-button-text); } a comment */\n"
      . ".apex-page .apex-hero .button { color: var(--r-button-text); }\n"
      . ".apex-page :where(input[type=\"submit\"], .button) { background: var(--r-button-background); }\n"
      . ".apex-page .card { background-color: var(--r-button-background); }\n"
      . ".apex-page .button .icon { color: var(--r-button-text); }\n"
      . ".apex-page .button { padding: 0; color: var(--r-text); }\n"
      . ".apex-page .apex-footer .button { border: 1px solid var(--r-button-background); }\n"
      . ".apex-page .apex-hero .form-submit { color: var(--r-button-text); }\n"
      . ".apex-page .apex-hero [type=\"reset\"] { border-inline-color: var(--r-button-background); }\n"
      . "@media (forced-colors: active) { .apex-page button:hover { border-color: var(--r-button-background-hover); } }\n";
    $this->assertSame([
      'planted.css .apex-page .apex-hero .button',
      'planted.css .apex-page :where(input[type="submit"], .button)',
      'planted.css .apex-page .apex-footer .button',
      'planted.css .apex-page .apex-hero .form-submit',
      'planted.css .apex-page .apex-hero [type="reset"]',
      'planted.css .apex-page button:hover',
    ], array_keys($this->paintersInCss($planted, 'planted.css')));
  }

  /**
   * The menu button lives in apex_menu, and apex_theme no longer paints it.
   *
   * Plan G10, owner's choice (b), 2026-10-17: the element is apex_menu's, so
   * its button look is too. apex_menu's link rules paint from --r-menu-*;
   * apex-menu-button.css points those four tokens at --r-button-* on a
   * `.button` link, in the menu rules' own layer, so every menu type paints
   * the button pair (the owner's bug was teal text on a teal hover fill).
   */
  public function testMenuButtonIsOwnedByApexMenu(): void {
    $file = ApexThemePaths::requireSibling('modules/apex') . '/modules/apex_menu/css/base/apex-menu-button.css';
    $this->assertFileExists($file);
    $this->assertSame([], $this->menuButtonGaps((string) file_get_contents($file)), 'apex_menu apex-menu-button.css does not map the menu color tokens to the button tokens.');

    $themeRules = [];
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->themeRoot() . '/css', \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $sheet) {
      if ($sheet->getExtension() !== 'css') {
        continue;
      }
      foreach ($this->cssRules((string) file_get_contents($sheet->getPathname())) as $rule) {
        $layered = in_array('@layer apex.utilities', $rule['context'], TRUE);
        if ($layered || str_contains($rule['selector'], '.button.apex-menu__link')) {
          $themeRules[] = substr($sheet->getPathname(), strlen($this->themeRoot()) + 1) . ' ' . $rule['selector'];
        }
      }
    }
    $this->assertSame([], $themeRules, 'apex_theme paints the menu button again, or uses apex.utilities; the menu button is apex_menu\'s (plan G10).');
  }

  /**
   * The control: a stylesheet without the token mapping is reported.
   */
  public function testTheMenuButtonCheckCanGoRed(): void {
    $planted = "@layer apex.base { nav.apex-menu a.apex-menu__link.button { --r-menu-text: var(--r-button-text); } }\n"
      . "@layer apex.components { nav.apex-menu a.apex-menu__link.button { --r-menu-background: var(--r-button-background); } }\n";
    $this->assertSame([
      '--r-menu-text-hover',
      '--r-menu-background-hover',
      '--r-menu-text (not in apex.components)',
    ], $this->menuButtonGaps($planted));
  }

  /**
   * What a menu button stylesheet fails to map, in apex.components.
   *
   * @param string $css
   *   A stylesheet.
   *
   * @return list<string>
   *   Each menu token not mapped to its button token on a `.button` menu
   *   link, or mapped outside `@layer apex.components`.
   */
  private function menuButtonGaps(string $css): array {
    $want = [
      '--r-menu-text' => 'var(--r-button-text)',
      '--r-menu-background' => 'var(--r-button-background)',
      '--r-menu-text-hover' => 'var(--r-button-text-hover)',
      '--r-menu-background-hover' => 'var(--r-button-background-hover)',
    ];
    $layerOf = [];
    foreach ($this->cssRules($css) as $rule) {
      if (!str_contains($rule['selector'], 'a.apex-menu__link.button')) {
        continue;
      }
      foreach ($this->cssDeclarations($rule['body']) as [$name, $value]) {
        if (isset($want[$name]) && $want[$name] === $value) {
          $layerOf[$name] = $rule['context'][0] ?? '';
        }
      }
    }
    $gaps = [];
    $wrong = [];
    foreach (array_keys($want) as $name) {
      if (!isset($layerOf[$name])) {
        $gaps[] = $name;
      }
      elseif ($layerOf[$name] !== '@layer apex.components') {
        $wrong[] = $name . ' (not in apex.components)';
      }
    }
    return array_merge($gaps, $wrong);
  }

  /**
   * The button color painters under a theme directory.
   *
   * @param string $root
   *   The theme directory.
   *
   * @return array<string, true>
   *   Keyed by "file selector".
   */
  private function paintersIn(string $root): array {
    $found = [];
    $sheets = 0;
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/css', \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
      if ($file->getExtension() !== 'css') {
        continue;
      }
      $sheets++;
      $relative = substr($file->getPathname(), strlen($root) + 1);
      $found += $this->paintersInCss((string) file_get_contents($file->getPathname()), $relative);
    }
    $this->assertGreaterThan(20, $sheets, 'The scan read too few stylesheets under ' . $root . '/css.');
    return $found;
  }

  /**
   * The button color painters in one stylesheet.
   *
   * @param string $css
   *   A stylesheet.
   * @param string $file
   *   Its theme-relative path.
   *
   * @return array<string, true>
   *   Keyed by "file selector".
   */
  private function paintersInCss(string $css, string $file): array {
    $found = [];
    foreach ($this->cssRules($css) as $rule) {
      $paints = FALSE;
      foreach ($this->cssDeclarations($rule['body']) as [$name, $value]) {
        if (in_array($name, self::PROPERTIES, TRUE) && str_contains($value, 'var(--r-button-')) {
          $paints = TRUE;
        }
      }
      if ($paints && $this->targetsButton($rule['selector'])) {
        $found[$file . ' ' . $rule['selector']] = TRUE;
      }
    }
    return $found;
  }

  /**
   * Whether any selector in a list has a button as its subject.
   *
   * @param string $list
   *   A normalized selector list.
   *
   * @return bool
   *   TRUE when a subject is `.button`, `button` or a button-type input,
   *   directly or inside a `:where()`/`:is()` list.
   */
  private function targetsButton(string $list): bool {
    // Drop :not(...) arguments: an exclusion is not a subject.
    $flat = (string) preg_replace('/:not(\((?:[^()]++|(?1))*\))/', '', $list);
    // Unwrap :where()/:is() into their members.
    $flat = (string) preg_replace('/:(?:where|is)\(([^()]*)\)/', ' $1 ', $flat);
    foreach (preg_split('/,/', $flat) ?: [] as $selector) {
      $parts = preg_split('/[\s>+~]+/', trim($selector)) ?: [];
      $subject = (string) end($parts);
      if (preg_match('/^(?:button(?![\w-])|[\w-]*\.(?:button|form-submit)(?![\w-])|(?:input)?\[type=["\']?(?:button|reset|submit)["\']?\])/', $subject) === 1) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * The apex_theme directory.
   *
   * @return string
   *   An absolute path.
   */
  private function themeRoot(): string {
    return ApexThemePaths::theme();
  }

}
