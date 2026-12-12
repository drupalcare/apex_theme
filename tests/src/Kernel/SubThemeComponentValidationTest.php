<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Kernel;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Validates the SDC components of every APEX sub-theme.
 *
 * Drupal validates all component definitions together, so one malformed
 * .component.yml fatals the whole theme's rendering. This installs all 12
 * sub-themes and asks the SDC plugin manager for its definitions, which
 * validates each against core's metadata schema; a malformed one throws
 * InvalidComponentException naming the component.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
#[RunTestsInSeparateProcesses]
final class SubThemeComponentValidationTest extends SubThemeKernelTestBase {

  /**
   * Every sub-theme's SDC components pass core's component validation.
   */
  public function testAllSubThemeComponentsValidate(): void {
    // Installing a sub-theme pulls its apex_theme base into the theme chain.
    $this->container->get('theme_installer')->install(static::SUB_THEMES);

    // getDefinitions() discovers and validates every component of every
    // installed theme; a malformed .component.yml throws here.
    $definitions = $this->container->get('plugin.manager.sdc')->getDefinitions();

    // Every component a sub-theme ships on disk reaches the plugin manager;
    // counted from disk rather than a fixed number, which would go stale.
    foreach (static::SUB_THEMES as $subTheme) {
      $onDisk = glob(sprintf(
        '%s/%s/components/*/*.component.yml',
        ApexThemePaths::requireSubThemes(),
        $subTheme,
      )) ?: [];

      $exposed = array_filter(
        array_keys($definitions),
        static fn(string $id): bool => str_starts_with($id, $subTheme . ':'),
      );

      $this->assertCount(
        count($onDisk),
        $exposed,
        sprintf(
          '%s exposes every component it ships (%d on disk).',
          $subTheme,
          count($onDisk),
        ),
      );
    }
  }

}
