<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * No APEX theme ships a theme-settings.php file.
 *
 * Drupal core deprecates the file in drupal:11.5.0 and removes it in
 * drupal:12.0.0: ThemeHookCollectorPass.php:241 triggers "Using a
 * theme-settings.php file in the <theme> theme is deprecated ... Convert the
 * hooks to use attributes or move to the .theme file"
 * (https://www.drupal.org/node/3587273). Every APEX theme declares
 * `^11.3 || ^12`, so the file cannot ship.
 *
 * Nothing is lost without it: core's ThemeSettingsForm only requires the file
 * when it exists (ThemeSettingsForm.php:384, `file_exists()`), and the APEX
 * settings form is built by the apex_theme_settings module
 * (ApexThemeSettingsFormAlterHooks), never by the theme.
 *
 * The walk follows symlinks, and a known positive (apex_theme.info.yml) proves
 * it reaches the theme files before an empty result is believed.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class NoThemeSettingsPhpDriftTest extends UnitTestCase {

  /**
   * No APEX theme (base, starter kit, and any sibling) carries a theme-settings.php file.
   */
  public function testNoThemeShipsThemeSettingsPhp(): void {
    $found = [];
    $control = FALSE;
    foreach (ApexThemePaths::themeDirs() as $themeDir) {
      if (!is_dir($themeDir)) {
        continue;
      }
      $iterator = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator(
          $themeDir,
          \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::FOLLOW_SYMLINKS,
        ),
      );
      foreach ($iterator as $file) {
        if (!ApexThemePaths::isThemeFile($file->getPathname(), $themeDir)) {
          continue;
        }
        $name = $file->getFilename();
        if ($name === 'apex_theme.info.yml') {
          $control = TRUE;
        }
        if ($name === 'theme-settings.php') {
          $found[] = $file->getPathname();
        }
      }
    }

    $this->assertTrue($control, 'The walk did not reach apex_theme.info.yml, so an empty result proves nothing.');
    $this->assertSame([], $found, 'theme-settings.php is deprecated in drupal:11.5.0 and removed from drupal:12.0.0 (ThemeHookCollectorPass.php:241); move any hook to the .theme file or an attribute-based hook class.');
  }

}
