<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * No shipped theme turns a copyright legal link on.
 *
 * A theme ships no content, aliases or routes, so an enabled legal link
 * (privacy, terms, cookie, accessibility, sitemap, contact) resolves to
 * nothing on a fresh install. `/contact` is a real core route
 * (`core/modules/contact/contact.routing.yml:34`) but is a 403 for anonymous
 * visitors unless the site grants the contact permission and is absent on a
 * minimal profile, so all six are forbidden.
 *
 * `CopyrightBlock::getDefaultLegalLinks()` already defaults every type to
 * `'enabled' => FALSE` (`CopyrightBlock.php:160`) and `build()` renders
 * whatever is truthy with no existence check (`CopyrightBlock.php:1034-1038`),
 * correctly for a block plugin. The defect is a theme's block config overriding
 * that safe default, so this pins the vertical themes' behavior (all six rows
 * off) against the base theme's regressing. Nothing renders red for it: the
 * links are styled and the page returns 200.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ShippedLegalLinksDisabledDriftTest extends UnitTestCase {

  /**
   * Repository root.
   */
  private static function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * Every shipped copyright block config, keyed by theme.
   *
   * @return array<string, array{0: string, 1: array<string, mixed>}>
   *   Test cases keyed by file basename, each carrying the theme name and the
   *   decoded block config.
   */
  public static function blockProvider(): array {
    // A provider cannot skip: without the monorepo, return one marker row and
    // let the test body skip.
    if (ApexThemePaths::monorepoRoot() === NULL) {
      return ['(monorepo absent)' => ['', []]];
    }
    $cases = [];
    $glob = self::root()
      . '/themes/apex_*/config/optional/block.block.*_copyright.yml';
    foreach (glob($glob) ?: [] as $path) {
      $parsed = Yaml::decode((string) file_get_contents($path));
      $parsed = is_array($parsed) ? $parsed : [];
      $cases[basename($path)] = [
        (string) ($parsed['theme'] ?? basename($path)),
        $parsed,
      ];
    }

    return $cases;
  }

  /**
   * The blocks were found and at least one really declares link rows.
   *
   * Two controls, for two ways to pass on nothing: a moved directory empties
   * the provider, and a renamed `copyright__legal_links` leaves configs that
   * all declare zero links.
   */
  public function testTheBlocksAreActuallyRead(): void {
    self::root();
    $cases = self::blockProvider();
    self::assertGreaterThan(10, count($cases), sprintf(
      'APEX ships 13 themes, each with a copyright block; the glob found %d. '
      . 'Every assertion below is passing on an empty roster.',
      count($cases),
    ));

    $withRows = 0;
    foreach ($cases as [, $config]) {
      $links = $config['settings']['copyright__legal_links'] ?? [];
      if (is_array($links) && $links !== []) {
        $withRows++;
      }
    }
    self::assertGreaterThan(0, $withRows, sprintf(
      'Not one of the %d shipped copyright blocks declares a single legal '
      . 'link row, so ::testShipsNoEnabledLegalLink() never inspects one and '
      . 'cannot fail. Either the setting key was renamed or the rows were '
      . 'deleted; check CopyrightBlock::getDefaultLegalLinks() for the '
      . 'current key before trusting a green run here.',
      count($cases),
    ));
  }

  /**
   * A shipped theme enables no legal link.
   *
   * @param string $theme
   *   The theme machine name.
   * @param array<string, mixed> $config
   *   The decoded block config.
   */
  #[DataProvider('blockProvider')]
  public function testShipsNoEnabledLegalLink(
    string $theme,
    array $config,
  ): void {
    self::root();
    $links = $config['settings']['copyright__legal_links'] ?? [];
    $links = is_array($links) ? $links : [];

    $enabled = [];
    foreach ($links as $key => $link) {
      // Recursive domain guard: sequence values arrive with integer keys.
      if (!is_string($key) || !is_array($link)) {
        continue;
      }
      if (!empty($link['enabled'])) {
        $enabled[] = $key . ' -> ' . (string) ($link['url'] ?? '?');
      }
    }

    self::assertSame([], $enabled, sprintf(
      '%s ships %d enabled copyright legal link(s): %s. A theme creates no '
      . 'pages, so these are 404s in the footer of every fresh install — and '
      . '/contact, the one real core route, is a 403 for anonymous visitors '
      . 'unless the site grants the contact permission. Ship them '
      . 'enabled: false, like CopyrightBlock.php:160 does, and let the site '
      . 'owner tick the ones whose pages exist.',
      $theme,
      count($enabled),
      implode(', ', $enabled),
    ));
  }

}
