<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex\Traits\CssRuleReaderTrait;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Pins the one border color that identifies a form control, at its owner.
 *
 * WCAG 2.1 1.4.11 asks 3:1 of the boundary that identifies a control. The
 * region border `--r-border` is deliberately softer (the scheme engine aims
 * it at dividers, GroundSetProvider::BORDER_CONTRAST), so form controls read
 * `--apex-form-border-color`: the region border with a share of the region text
 * mixed in (owner, 2026-10-06: the same color, a little extra), the text
 * color under `prefers-contrast: more`.
 *
 * Here because apex_theme owns the token and a theme-only push runs only
 * this directory. Its readers in apex_form (checkboxes, the text format
 * wrapper, CKEditor) are pinned by apex_form's
 * FormControlBorderConsumerDriftTest; the browser half (3:1 against fill and
 * region) by apex_form's CkeditorRegionContrastTest.
 *
 * - (a) Declared exactly once in the themes, at the color boundary (never
 *   `:root`, rule 35), with one high-contrast override on the same
 *   selectors.
 * - (b) The text input, textarea and select rules read it, and a focused
 *   field draws the theme's focus ring (WCAG 2.4.7): the swap from the
 *   resting border to --r-link alone is not enough at this border contrast.
 * - (c) Fieldset frames and rules stay on `--r-border` (decided in
 *   apex-base.css; no inert second rule in the region rules).
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class FormControlBorderTokenDriftTest extends TestCase {

  use CssRuleReaderTrait;

  /**
   * The token.
   */
  private const TOKEN = '--apex-form-border-color';

  /**
   * The token's value: the region border plus the text 3:1 needs.
   *
   * The share itself has one PHP owner, SchemeStyleRulesValidator::
   * FORM_BORDER_TEXT_SHARE (apex_schemes), and FormBorderShareDriftTest
   * keeps the stylesheet equal to it; here only the shape is pinned.
   */
  private const VALUE = '/^color-mix\(in srgb, var\(--r-text\) \d+%, var\(--r-border\)\)$/i';

  /**
   * Its value under `prefers-contrast: more`.
   */
  private const MORE_VALUE = 'var(--r-text)';

  /**
   * The color boundary's selector list, whitespace-normalized.
   */
  private const BOUNDARY = ':where(.apex-page), :where(.apex-skip-link), :where(.apex-page) :where(.apex-container), :where(.apex-page) :where(.apex-region-slot)';

  /**
   * The stylesheet that owns the token, relative to the theme.
   */
  private const REGIONS = '/css/base/apex-variables-regions.css';

  /**
   * The stylesheet that styles text inputs, relative to the theme.
   */
  private const BASE = '/css/base/apex-base.css';

  /**
   * The text input, textarea and select rule, whitespace-normalized.
   */
  private const FIELDS = '.apex-page input:not([type="checkbox"], [type="radio"], [type="submit"], [type="button"], [type="reset"], [type="file"]), .apex-page textarea, .apex-page select';

  /**
   * Fact (a): one declaration at the boundary, one high-contrast override.
   */
  public function testTheTokenIsDeclaredOnceAtTheColorBoundary(): void {
    $found = [];
    $themes = dirname($this->themeRoot());
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($themes, \FilesystemIterator::SKIP_DOTS));
    $sheets = 0;
    foreach ($files as $file) {
      if ($file->getExtension() !== 'css') {
        continue;
      }
      $sheets++;
      $relative = substr($file->getPathname(), strlen($themes) + 1);
      foreach ($this->cssRules((string) file_get_contents($file->getPathname())) as $rule) {
        foreach ($this->cssDeclarations($rule['body']) as [$name, $value]) {
          if ($name === self::TOKEN) {
            $found[] = [$relative, $rule, $value];
          }
        }
      }
    }
    // Control: the scan must have read the theme stylesheets.
    $this->assertGreaterThan(50, $sheets);

    $this->assertCount(2, $found, sprintf(
      '%s must be declared exactly twice in the themes (the value and its '
      . 'prefers-contrast: more override); found: %s. A second owner drifts '
      . 'from the first.',
      self::TOKEN,
      implode(', ', array_map(static fn (array $f): string => $f[0] . ' `' . $f[1]['selector'] . '`', $found)),
    ));
    $plain = array_values(array_filter($found, fn (array $f): bool => !$this->cssInMedia($f[1]['context'])));
    $more = array_values(array_filter($found, static fn (array $f): bool => in_array('@media (prefers-contrast: more)', $f[1]['context'], TRUE)));
    $this->assertCount(1, $plain, 'Exactly one declaration must apply outside any media query.');
    $this->assertCount(1, $more, 'Exactly one declaration must sit in @media (prefers-contrast: more).');

    $regions = 'apex_theme' . self::REGIONS;
    $this->assertSame($regions, $plain[0][0]);
    $this->assertSame(self::BOUNDARY, $plain[0][1]['selector'], 'The token must be declared on the color boundary, so every region recomputes it (never :root).');
    $this->assertMatchesRegularExpression(self::VALUE, $plain[0][2]);
    $this->assertSame($regions, $more[0][0]);
    $this->assertSame(self::BOUNDARY, $more[0][1]['selector'], 'The high-contrast override must sit on the same boundary selectors.');
    $this->assertSame(self::MORE_VALUE, $more[0][2]);
  }

  /**
   * Fact (b): the field rules read the token and draw a focus ring.
   */
  public function testTheFieldRulesReadTheTokenAndRingOnFocus(): void {
    $reads = 'var(' . self::TOKEN . ')';
    $base = $this->read(self::BASE);
    $border = $this->one($this->cssValuesOf($base, self::FIELDS, 'border'), self::BASE, self::FIELDS, 'border');
    $this->assertStringContainsString($reads, $border, 'Text inputs, textareas and selects must border in ' . self::TOKEN . '.');

    $regions = $this->one($this->cssValuesOf($this->read(self::REGIONS), '.apex-page :where(input, textarea, select)', 'border-color'), self::REGIONS, '.apex-page :where(input, textarea, select)', 'border-color');
    $this->assertSame($reads, $regions);

    $focus = '.apex-page input:not([type="checkbox"], [type="radio"], [type="submit"], [type="button"], [type="reset"], [type="file"]):focus-visible, .apex-page textarea:focus-visible, .apex-page select:focus-visible';
    $this->assertSame(
      'var(--apex-focus-ring-width) solid var(--apex-focus-ring-color)',
      $this->one($this->cssValuesOf($base, $focus, 'outline'), self::BASE, $focus, 'outline'),
      'A focused field must draw the theme focus ring (WCAG 2.4.7).',
    );
  }

  /**
   * Fact (c): fieldset frames and rules stay on --r-border.
   *
   * Apex-base.css decides both (its rules out-weigh any zero-specificity
   * `:where()` color in the same layer), so it is pinned there, and the
   * region rules carry no inert `:where()` color for them.
   */
  public function testFieldsetAndRuleStayOnTheRegionBorder(): void {
    $base = $this->read(self::BASE);
    $this->assertStringContainsString('var(--r-border)', $this->one($this->cssValuesOf($base, '.apex-page fieldset', 'border'), self::BASE, '.apex-page fieldset', 'border'), 'Fieldset frames are dividers; they stay on --r-border.');
    $this->assertStringContainsString('var(--r-border)', $this->one($this->cssValuesOf($base, '.apex-page hr', 'border-block-start'), self::BASE, '.apex-page hr', 'border-block-start'), 'Rules are dividers; they stay on --r-border.');
    foreach ($this->cssRules($this->read(self::REGIONS)) as $rule) {
      // The zero-specificity color the field rule was split from.
      $this->assertDoesNotMatchRegularExpression('/:where\([^)]*\b(fieldset|hr)\b/', $rule['selector'], 'apex-variables-regions.css has a :where() border color for fieldset or hr, which apex-base.css out-weighs: an inert rule.');
    }
  }

  /**
   * Returns the one value found, failing with the rule's address otherwise.
   *
   * @param list<string> $values
   *   The values found.
   * @param string $file
   *   The stylesheet, relative to the theme.
   * @param string $selector
   *   The rule's selector list.
   * @param string $property
   *   The property.
   *
   * @return string
   *   The value.
   */
  private function one(array $values, string $file, string $selector, string $property): string {
    $this->assertCount(1, $values, sprintf(
      'Expected one `%s` in `%s` (outside any @media) in %s; found %d. If it '
      . 'was reformatted, fix this test, do not delete it.',
      $property,
      $selector,
      $file,
      count($values),
    ));
    return $values[0];
  }

  /**
   * Reads a theme file, failing loudly when it is missing.
   *
   * @param string $path
   *   A path relative to the theme, starting with a slash.
   *
   * @return string
   *   The contents.
   */
  private function read(string $path): string {
    $this->assertFileExists($this->themeRoot() . $path);
    return (string) file_get_contents($this->themeRoot() . $path);
  }

  /**
   * Returns apex_theme's directory.
   */
  private function themeRoot(): string {
    return ApexThemePaths::theme();
  }

}
