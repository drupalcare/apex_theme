<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every theme that ships an overlay region ships something to put in it.
 *
 * `_overlay-search.html.twig` attaches its library and renders only when the
 * region has content, so a theme shipping the region, trigger, stylesheet and
 * `overlay_search__*` settings but nothing into `overlay_search` gets no
 * markup, error or complaint. A theme that ships a region, a trigger and
 * settings has promised a feature, and an unfilled region breaks that promise
 * silently; hence the test is about regions, not about search.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class OverlayRegionsHaveContentDriftTest extends TestCase {

  /**
   * The overlay regions a theme must fill if it declares them.
   */
  private const OVERLAY_REGIONS = ['overlay_login', 'overlay_search'];

  /**
   * The themes directory.
   */
  private static function themesRoot(): string {
    return ApexThemePaths::requireSubThemes();
  }

  /**
   * Every APEX theme directory that ships optional config.
   *
   * @return list<string>
   *   Theme machine names.
   */
  private static function themes(): array {
    $names = [];
    foreach (ApexThemePaths::apexThemeDirsIn(self::themesRoot()) as $dir) {
      if (is_dir($dir . '/config/optional')) {
        $names[] = basename($dir);
      }
    }
    sort($names);

    return $names;
  }

  /**
   * Which regions a theme ships a block into.
   *
   * @param string $theme
   *   The theme machine name.
   *
   * @return array<string, string>
   *   Region name => the plugin placed there.
   */
  private static function placedRegions(string $theme): array {
    $placed = [];
    $pattern = self::themesRoot() . '/' . $theme
      . '/config/optional/block.block.*.yml';
    foreach (glob($pattern) ?: [] as $file) {
      $data = Yaml::decode((string) file_get_contents($file));
      if (!is_array($data)) {
        continue;
      }
      // A disabled block renders nothing, so it does not fill the region.
      if (($data['status'] ?? FALSE) !== TRUE) {
        continue;
      }

      $region = $data['region'] ?? NULL;
      if (is_string($region)) {
        $placed[$region] = (string) ($data['plugin'] ?? '');
      }
    }

    return $placed;
  }

  /**
   * The themes are found at all.
   *
   * The control. Every assertion below loops over this list, and an empty list
   * asserts nothing while reporting success.
   */
  public function testTheThemesAreFound(): void {
    $themes = self::themes();

    $this->assertGreaterThanOrEqual(13, count($themes), sprintf(
      'Expected at least 13 APEX themes shipping optional config, found %d '
      . '(%s). If a theme was deliberately added or removed this bound may '
      . 'need updating -- it is what stops the rest of this test passing on '
      . 'an empty list.',
      count($themes),
      implode(', ', $themes),
    ));

    $this->assertContains('apex_theme', $themes);
  }

  /**
   * Every theme fills both overlay regions.
   */
  public function testEveryThemeFillsItsOverlayRegions(): void {
    $missing = [];

    foreach (self::themes() as $theme) {
      $placed = self::placedRegions($theme);
      foreach (self::OVERLAY_REGIONS as $region) {
        if (!isset($placed[$region])) {
          $missing[] = $theme . ' -> ' . $region;
        }
      }
    }

    $this->assertSame([], $missing, sprintf(
      "%d theme/region pairs ship an overlay region with nothing in it:\n  %s\n"
      . 'An empty overlay region renders no markup at all, so this fails '
      . 'silently rather than visibly -- which is exactly how overlay_search '
      . 'stayed empty in all thirteen themes until 2026-09-08.',
      count($missing),
      implode("\n  ", $missing),
    ));
  }

  /**
   * The search overlay is filled by APEX's own block, not core's.
   *
   * Core's `search_form_block` left with the Search module. A theme still
   * naming it would install a block whose plugin does not exist.
   */
  public function testTheSearchOverlayUsesTheApexBlock(): void {
    foreach (self::themes() as $theme) {
      $placed = self::placedRegions($theme);
      $plugin = $placed['overlay_search'] ?? NULL;

      $this->assertSame('apex_search_form', $plugin, sprintf(
        'Theme "%s" fills overlay_search with "%s". This suite has decoupled from '
        . 'core Search (policy #3476883), so anything but apex_search_form is '
        . 'a block whose plugin this install does not provide.',
        $theme,
        $plugin ?? '(nothing)',
      ));
    }
  }

}
