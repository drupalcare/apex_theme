<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex\Traits\CssRuleReaderTrait;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * One button vocabulary, declared by apex_theme.
 *
 * THEME-PLAN 2.3 A3 (catalogue B01). Seven world themes each invented their
 * own `.button--*` (ghost, book, donate, sales) while apex_theme declared
 * none, so the same call to action looked different on every site and no
 * module could ask for "the secondary button". apex_theme now declares the
 * vocabulary once in `css/base/apex-base.css`: core's `.button--primary`
 * (the filled base button) plus `.button--secondary` and `.button--ghost`.
 *
 * Pins:
 * - each declared variant's selector list is the base button selector list
 *   with the modifier added to every compound, in order, so the variant is
 *   one class more specific than the base rule on every element it matches
 *   (RULES PATCH 002) and the `:where(.control-btn)` exclusion survives;
 *   the same for `:hover`;
 * - its colors are region colors (`var(--r-*)`) or `transparent`;
 * - apex_theme declares no `.button--*` outside the vocabulary;
 * - a theme on ::ROSTER declares no `.button--*` outside the vocabulary.
 *
 * The roster is named debt: a world theme joins when its own theme step
 * lands (THEME-PLAN 5). Measured 2026-10-08 outside the roster:
 * apex_healthcare `.button--book`, apex_nonprofit `.button--donate`, and
 * `.button--ghost` in associations, creative, cultural and saas.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ButtonVariantVocabularyDriftTest extends TestCase {

  use CssRuleReaderTrait;

  /**
   * The vocabulary.
   *
   * @var list<string>
   */
  private const VOCABULARY = ['primary', 'secondary', 'ghost'];

  /**
   * The variants apex_theme declares a rule for, and why primary has none.
   *
   * `primary` is core's class for a form's primary button and IS the base
   * filled button, so it needs no rule of its own.
   *
   * @var list<string>
   */
  private const DECLARED = ['secondary', 'ghost'];

  /**
   * The owning stylesheet, relative to the repository root.
   */
  private const OWNER = 'themes/apex_theme/css/base/apex-base.css';

  /**
   * The base button selector list, as the CSS reader normalizes it.
   *
   * The same string FilledControlFocusRingDriftTest and
   * TypographyFollowsSettingDriftTest key on.
   */
  private const BASE = '.apex-page button:not(nav button, :where(.control-btn)), .apex-page .button:not(nav .button, :where(.control-btn)), .apex-page input[type="button"]:not(nav input[type="button"], :where(.control-btn)), .apex-page input[type="reset"]:not(nav input[type="reset"], :where(.control-btn)), .apex-page input[type="submit"]:not(nav input[type="submit"], :where(.control-btn)), .apex-page .form-actions a:not(.button)';

  /**
   * World themes whose CSS has been brought onto the vocabulary.
   *
   * @var array<string, string>
   */
  private const ROSTER = [
    'apex_corporate' => 'THEME-PLAN step 2 removed .button--sales (Q3: retired)',
  ];

  /**
   * Each declared variant mirrors the base selector list, at rest and hover.
   */
  public function testEachVariantIsOneClassAboveTheBaseRule(): void {
    $rules = $this->cssRules($this->read(self::OWNER));
    $selectors = array_column($rules, 'selector');
    // Control: the base rule is found, so its selectors can be mirrored.
    $this->assertContains(self::BASE, $selectors, 'The base button rule was not found in ' . self::OWNER . '; the reader or the rule changed.');

    foreach (self::DECLARED as $variant) {
      foreach (['', ':hover'] as $state) {
        $expected = $this->mirror(self::BASE, $variant, $state);
        $this->assertContains($expected, $selectors, sprintf("%s has no `.button--%s%s` rule mirroring the base selector list. Expected:\n%s", self::OWNER, $variant, $state, $expected));
        foreach ($rules as $rule) {
          if ($rule['selector'] === $expected) {
            $this->assertContains('@layer apex.base', $rule['context'], 'A variant must sit in the base rule\'s layer, or layer order, not specificity, decides.');
            $this->assertFalse($this->cssInMedia($rule['context']));
          }
        }
      }
    }
  }

  /**
   * A variant paints with region colors only.
   */
  public function testVariantsPaintWithRegionColorsOnly(): void {
    $problems = [];
    $checked = 0;
    foreach ($this->cssRules($this->read(self::OWNER)) as $rule) {
      if (preg_match('/\.button--(?:' . implode('|', self::DECLARED) . ')\b/', $rule['selector']) !== 1 || $this->cssInMedia($rule['context'])) {
        continue;
      }
      foreach ($this->cssDeclarations($rule['body']) as [$name, $value]) {
        if (!in_array($name, ['color', 'background', 'background-color', 'border-color'], TRUE)) {
          continue;
        }
        $checked++;
        if ($value !== 'transparent' && preg_match('/^var\(--r-[a-z-]+\)$/', $value) !== 1) {
          $problems[] = $rule['selector'] . ' { ' . $name . ': ' . $value . ' }';
        }
      }
    }
    // Control: three colors on each of rest and hover, for each variant.
    $this->assertSame(count(self::DECLARED) * 2 * 3, $checked, 'The color scan did not read the variant rules.');
    $this->assertSame([], $problems, "A variant color must come from the region (var(--r-*)) or be transparent:\n" . implode("\n", $problems));
  }

  /**
   * Apex_theme declares no button variant outside the vocabulary.
   */
  public function testTheBaseThemeDeclaresOnlyTheVocabulary(): void {
    $found = $this->variantsIn('themes/apex_theme');
    // Control: the declared variants are seen.
    foreach (self::DECLARED as $variant) {
      $this->assertArrayHasKey($variant, $found, 'The scan did not find .button--' . $variant . ' in apex_theme.');
    }
    $this->assertSame([], $this->outside($found), 'apex_theme declares a .button--* outside its own vocabulary.');
  }

  /**
   * A theme on the roster declares no button variant outside the vocabulary.
   */
  public function testRosterThemesDeclareOnlyTheVocabulary(): void {
    $problems = [];
    foreach (array_keys(self::ROSTER) as $theme) {
      $this->assertDirectoryExists($this->repoRoot() . '/themes/' . $theme, 'A roster theme no longer exists; remove it from ::ROSTER.');
      foreach ($this->outside($this->variantsIn('themes/' . $theme)) as $variant => $where) {
        $problems[] = $theme . ': .button--' . $variant . ' at ' . implode(', ', $where);
      }
    }
    $this->assertSame([], $problems, "A theme on the roster declares a button variant apex_theme does not own. Use .button--primary, --secondary or --ghost, restyled through the region colors, or bring the variant to apex_theme:\n" . implode("\n", $problems));
  }

  /**
   * The controls: a planted variant outside the vocabulary is seen.
   */
  public function testTheScanCanGoRed(): void {
    $found = $this->variantsInCss("/* .button--comment is not a rule */\n.x .button--book, .button--ghost:hover { color: var(--r-text); }", 'planted.css');
    $this->assertSame(['book' => ['planted.css:2']], $this->outside($found));
    $this->assertArrayNotHasKey('comment', $found, 'A comment is not a declaration.');

    $this->assertSame(
      '.apex-page button.button--ghost:not(nav button, :where(.control-btn)):hover, .apex-page .form-actions a.button--ghost:not(.button):hover',
      $this->mirror('.apex-page button:not(nav button, :where(.control-btn)), .apex-page .form-actions a:not(.button)', 'ghost', ':hover'),
    );
  }

  /**
   * Adds the modifier (and a state) to every selector in a list.
   *
   * The modifier goes on the compound before its first `:not(`, so the
   * selector keeps its shape and gains exactly one class.
   *
   * @param string $list
   *   A normalized selector list.
   * @param string $variant
   *   The variant name.
   * @param string $state
   *   A pseudo-class to append, or ''.
   *
   * @return string
   *   The mirrored list.
   */
  private function mirror(string $list, string $variant, string $state): string {
    $out = [];
    foreach (preg_split('/, (?=\.apex-page )/', $list) ?: [] as $selector) {
      $at = strpos($selector, ':not(');
      $this->assertNotFalse($at, 'Every base selector carries a :not() exclusion: ' . $selector);
      $out[] = substr($selector, 0, $at) . '.button--' . $variant . substr($selector, $at) . $state;
    }
    return implode(', ', $out);
  }

  /**
   * The `.button--*` names declared in a tree's stylesheets.
   *
   * @param string $tree
   *   A directory relative to the repository root.
   *
   * @return array<string, list<string>>
   *   Locations ("file:line"), keyed by variant name.
   */
  private function variantsIn(string $tree): array {
    $root = $this->repoRoot();
    $found = [];
    $sheets = 0;
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $tree, \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
      if ($file->getExtension() !== 'css' || str_contains($file->getPathname(), '/node_modules/')) {
        continue;
      }
      $sheets++;
      $relative = substr($file->getPathname(), strlen($root) + 1);
      foreach ($this->variantsInCss((string) file_get_contents($file->getPathname()), $relative) as $name => $where) {
        $found[$name] = array_merge($found[$name] ?? [], $where);
      }
    }
    $this->assertGreaterThan(0, $sheets, 'No stylesheet was read under ' . $tree . '.');
    return $found;
  }

  /**
   * The `.button--*` names in one stylesheet, comments ignored.
   *
   * @param string $css
   *   A stylesheet.
   * @param string $file
   *   Its path, for messages.
   *
   * @return array<string, list<string>>
   *   Locations ("file:line"), keyed by variant name.
   */
  private function variantsInCss(string $css, string $file): array {
    // Blank comments out but keep their newlines, so line numbers hold.
    $css = (string) preg_replace_callback('#/\*.*?\*/#s', static fn (array $m): string => (string) preg_replace('/[^\n]/', ' ', $m[0]), $css);
    $found = [];
    foreach (explode("\n", $css) as $index => $line) {
      preg_match_all('/\.button--([a-z0-9_-]+)/', $line, $matches);
      foreach (array_unique($matches[1]) as $name) {
        $found[$name][] = $file . ':' . ($index + 1);
      }
    }
    return $found;
  }

  /**
   * The entries whose name is outside the vocabulary.
   *
   * @param array<string, list<string>> $found
   *   Locations keyed by variant name.
   *
   * @return array<string, list<string>>
   *   The same, outside the vocabulary only.
   */
  private function outside(array $found): array {
    return array_diff_key($found, array_flip(self::VOCABULARY));
  }

  /**
   * Reads a file relative to the repository root.
   *
   * @param string $relative
   *   The path.
   *
   * @return string
   *   Its contents.
   */
  private function read(string $relative): string {
    $path = $this->repoRoot() . '/' . $relative;
    $this->assertFileExists($path);
    return (string) file_get_contents($path);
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
