<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The header logo's alt text comes from the site owner's setting.
 *
 * `apex_theme_settings` ships a "Site Logo Alt Text" field that writes
 * `theme_settings__header_logo_alt` (ThemeSettingsBuilder.php:757-758). The
 * header branding block must read it: core supplies no alt variable
 * (SystemBrandingBlock::build() hardcodes `'#alt' => $this->t('Home')`,
 * SystemBrandingBlock.php:152), so a template using `logo_alt|default('Home')`
 * renders 'Home' whatever the owner typed. The only other reader is
 * `apex_copyright`, for the footer logo (CopyrightBlock.php:1169-1173).
 *
 * The defect class is a setting with a writer and a form but no reader: the
 * form saves, the page returns 200 and the alt is present and plausible.
 *
 * This is a source test rather than a Kernel render test: installing
 * `apex_theme` in a Kernel test needs a fixture it lacks (it hard-depends on
 * twenty modules, its shipped settings declare keys owned by modules it does
 * not depend on, which strict schema checking rejects, and the shipped
 * page-title block wants its plugin's provider). The runtime half was
 * measured by hand on two live sites.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class HeaderLogoAltIsRenderedDriftTest extends UnitTestCase {

  /**
   * The theme setting the site owner fills in.
   */
  private const SETTING = 'theme_settings__header_logo_alt';

  /**
   * Repository root.
   */
  private static function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * The branding template's source.
   */
  private static function template(): string {
    return (string) file_get_contents(self::root()
      . '/themes/apex_theme/templates/block/'
      . 'block--system-branding-block.html.twig');
  }

  /**
   * The base theme's hook-class source.
   *
   * The branding preprocess is a method on `ApexThemeHooks`
   * (the theme's OOP hook class); the control below catches
   * reading the wrong file, which would pass every substring search.
   */
  private static function themeFile(): string {
    return (string) file_get_contents(
      self::root() . '/themes/apex_theme/src/Hook/ApexThemeHooks.php',
    );
  }

  /**
   * The base theme's hook-class source with every comment removed.
   *
   * A raw-file search is satisfied by a docblock mentioning the key even after
   * the getSetting() call is renamed; stripping comments makes the assertion
   * about the code.
   *
   * @return string
   *   PHP source with T_COMMENT and T_DOC_COMMENT tokens dropped.
   */
  private static function themeCode(): string {
    $code = '';
    foreach (token_get_all(self::themeFile()) as $token) {
      if (is_array($token)) {
        if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
          continue;
        }
        $code .= $token[1];
        continue;
      }
      $code .= $token;
    }

    return $code;
  }

  /**
   * Both files were really read, and they are the files this test means.
   *
   * Every assertion below is a substring search, which fails the same way
   * whether the file moved or the code regressed. Each anchor must be in the
   * file for it to be the file: the template extends the block base template,
   * and the hook class declares the branding preprocess.
   */
  public function testTheSourcesAreActuallyRead(): void {
    self::assertStringContainsString(
      "{% extends 'block.html.twig' %}",
      self::template(),
      'The branding template was not found or is not the branding template. '
      . 'Every assertion in this class is searching an empty string.',
    );
    self::assertStringContainsString(
      'public function preprocessBlock(',
      self::themeCode(),
      'ApexThemeHooks.php was not found or no longer declares the branding '
      . 'preprocess hook. Every assertion in this class is searching an '
      . 'empty string.',
    );
  }

  /**
   * The comment stripper really strips comments and keeps the code.
   *
   * Two anchors: a sentence that exists only in a docblock, and a statement
   * that exists only in code, so the stripper can return neither the raw file
   * nor an empty string.
   */
  public function testTheCommentStripperWorksBothWays(): void {
    $code = self::themeCode();

    self::assertStringNotContainsString(
      'WCAG 2.1 technique H30',
      $code,
      'themeCode() still contains docblock prose, so an assertion about the '
      . 'code can be satisfied by a comment that merely mentions the thing.',
    );
    self::assertStringContainsString(
      '$this->brandingLogoAlt($variables);',
      $code,
      'themeCode() dropped the code along with the comments.',
    );
  }

  /**
   * The theme reads the setting itself, not only apex_copyright.
   *
   * The footer reader hides the gap, so the header reader must be in the
   * theme.
   */
  public function testTheThemeReadsTheSetting(): void {
    self::assertStringContainsString(self::SETTING, self::themeCode(), sprintf(
      'ApexThemeHooks does not read %s, so the header logo cannot be '
      . 'showing the owner\'s alt text. The only other reader in the suite is '
      . 'apex_copyright, and that renders the FOOTER logo '
      . '(CopyrightBlock.php:1169-1173) — a green grep for this key across the '
      . 'repository is exactly how this went unnoticed.',
      self::SETTING,
    ));
    self::assertStringContainsString(
      "\$variables['logo_alt']",
      self::themeCode(),
      'ApexThemeHooks mentions the setting but never assigns logo_alt, '
      . 'which is the variable the branding template prints.',
    );
  }

  /**
   * Every alt attribute in the branding template prints the variable.
   *
   * A hardcoded literal (core's themes ship alt="{{ 'Home'|t }}") is the
   * original defect again.
   */
  public function testTheTemplatePrintsTheVariableAsAlt(): void {
    preg_match_all('/\balt="([^"]*)"/', self::template(), $matches);
    $alts = $matches[1];

    self::assertNotSame([], $alts, 'The branding template declares no alt '
      . 'attribute at all, so this assertion is passing on nothing.');

    foreach ($alts as $alt) {
      self::assertStringContainsString('logo_alt', $alt, sprintf(
        'The branding template renders alt="%s". The header logo\'s alt has '
        . 'to be the logo_alt variable, which carries the owner\'s "Site Logo '
        . 'Alt Text" setting; a literal ignores the setting exactly as this '
        . 'template did before 2026-08-17.',
        $alt,
      ));
    }
  }

  /**
   * The logo_alt value is never printed through the translation filter.
   *
   * The variable carries the owner's own words, so `|t` would look user input
   * up in the catalogue. The fallback is translated in PHP, where it is a
   * literal.
   */
  public function testTheTemplateDoesNotTranslateTheOwnersWords(): void {
    self::assertDoesNotMatchRegularExpression(
      '/\{\{\s*logo_alt\s*\|\s*t\s*\}\}/',
      self::template(),
      'The branding template prints {{ logo_alt|t }}. That variable is the '
      . 'site owner\'s own alt text, so translating it looks user input up in '
      . 'the interface catalogue. Translate the \'Home\' fallback where it is '
      . 'a literal instead.',
    );
  }

  /**
   * The front-page links carry the fixed link type, not the alt text.
   *
   * `rel` takes registered link types; core's olivero and stable9 ship
   * rel="home".
   */
  public function testTheFrontPageLinksDeclareRelHome(): void {
    preg_match_all('/\brel="([^"]*)"/', self::template(), $matches);
    $rels = $matches[1];

    self::assertNotSame([], $rels, 'The branding template declares no rel '
      . 'attribute, so this assertion is passing on nothing. Core ships '
      . 'rel="home" on both front-page links.');

    foreach ($rels as $rel) {
      self::assertSame('home', $rel, sprintf(
        'The branding template renders rel="%s". rel takes registered link '
        . 'types (core: rel="home"), never prose and never a variable.',
        $rel,
      ));
    }
  }

}
