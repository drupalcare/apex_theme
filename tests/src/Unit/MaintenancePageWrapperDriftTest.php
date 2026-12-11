<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The maintenance page sits inside the `.apex-page` scope and is styled.
 *
 * Every APEX base, form and typography rule is scoped to `.apex-page`
 * (owner, 2026-10-12: "I have everything scoped to #apex-page, I dont use
 * root except if must be"), and page.html.twig prints that wrapper. Core
 * renders the site-offline page with maintenance-page.html.twig instead, so
 * before 2026-10-12 that page had no wrapper, no library and therefore none
 * of the theme: browser defaults on the page a visitor sees while the site
 * is down. The fix brings the page into the scope rather than widening the
 * scope to `body`.
 *
 * It also pins core's message key. BareHtmlPageRenderer::renderBarePage()
 * puts status messages in `page.highlighted`; the template used to print
 * `page.highlight`, which is always empty there, so messages never showed.
 *
 * A source test: rendering the maintenance page needs a site in maintenance
 * mode, which no Unit or Kernel fixture here provides. The rendered half is
 * a QA step (see the CHANGELOG entry).
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class MaintenancePageWrapperDriftTest extends UnitTestCase {

  /**
   * The base theme directory.
   */
  private static function theme(): string {
    return ApexThemePaths::theme();
  }

  /**
   * The maintenance template's source.
   */
  private static function template(): string {
    return (string) @file_get_contents(self::theme()
      . '/templates/layout/maintenance-page.html.twig');
  }

  /**
   * The template's source with every Twig comment removed.
   *
   * The docblock explains `page.highlight` vs `page.highlighted` and the
   * wrapper, so a raw search would be satisfied by the prose.
   */
  private static function markup(): string {
    return (string) preg_replace('/\{#.*?#\}/s', '', self::template());
  }

  /**
   * The theme's library definitions.
   *
   * @return array<string, mixed>
   *   Library name mapped to its definition.
   */
  private static function libraries(): array {
    $yaml = (string) @file_get_contents(self::theme() . '/apex_theme.libraries.yml');
    $parsed = Yaml::decode($yaml);
    return is_array($parsed) ? $parsed : [];
  }

  /**
   * Control: the files are the files this test means.
   */
  public function testTheSourcesAreActuallyRead(): void {
    self::assertStringContainsString('{{ page.content }}', self::markup(),
      'maintenance-page.html.twig was not found, or the comment stripper ate '
      . 'the markup. Every assertion here is searching an empty string.');
    self::assertStringNotContainsString('BareHtmlPageRenderer', self::markup(),
      'The comment stripper left the docblock in place, so a search could be '
      . 'satisfied by prose.');
    self::assertArrayHasKey('global', self::libraries(),
      'apex_theme.libraries.yml was not read or did not parse.');
  }

  /**
   * The page prints the same scope wrapper page.html.twig prints.
   */
  public function testThePagePrintsTheApexPageWrapper(): void {
    self::assertMatchesRegularExpression(
      '/<div\s+id="apex-page"\s+class="[^"]*\bapex-page\b[^"]*"/',
      self::markup(),
      'The maintenance page has no `#apex-page.apex-page` wrapper. Every base, '
      . 'form and typography rule is scoped to `.apex-page`, so without it '
      . 'the offline page renders in browser defaults. Bring the page into '
      . 'the scope; do not widen the scope to body or :root.',
    );
  }

  /**
   * The page attaches its own library, and that library ships a real file.
   */
  public function testThePageAttachesItsStylesheet(): void {
    self::assertStringContainsString(
      "attach_library('apex_theme/maintenance-page')",
      self::markup(),
      'The maintenance template does not attach apex_theme/maintenance-page.',
    );

    $library = self::libraries()['maintenance-page'] ?? NULL;
    self::assertIsArray($library,
      'apex_theme.libraries.yml declares no maintenance-page library.');

    $files = array_keys($library['css']['component'] ?? []);
    self::assertNotSame([], $files,
      'The maintenance-page library declares no component CSS.');

    foreach ($files as $file) {
      self::assertStringStartsWith('css/pages/', (string) $file,
        'A page stylesheet belongs in css/pages/, loaded only on its page.');
      $css = (string) @file_get_contents(self::theme() . '/' . $file);
      self::assertStringContainsString('.apex-maintenance', $css, sprintf(
        '%s is missing or does not style the .apex-maintenance page.',
        $file,
      ));
    }
  }

  /**
   * Messages are printed from core's key, not a region name.
   */
  public function testMessagesUseCoresKey(): void {
    self::assertStringContainsString('page.highlighted', self::markup(),
      'The maintenance page does not print page.highlighted, the key '
      . 'BareHtmlPageRenderer::renderBarePage() puts status messages in.');
    self::assertDoesNotMatchRegularExpression(
      '/page\.highlight\b(?!ed)/',
      self::markup(),
      'The maintenance page prints page.highlight, which is always empty on '
      . 'this page (core uses page.highlighted), so messages never show.',
    );
  }

}
