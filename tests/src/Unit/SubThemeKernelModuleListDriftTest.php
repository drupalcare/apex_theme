<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The Kernel fixture must list every module apex_theme declares.
 *
 * A pin rather than a derivation: `ApexThemeInstallTrait` reads the dependency
 * list from `.info.yml` at run time, but `KernelTestBase::$modules` is a static
 * property read while the fixture is built, so it cannot call anything. The
 * one copy that cannot be deleted gets a drift test.
 *
 * The assertion is containment, not equality. The base lists six modules the
 * theme does not depend on (`comment`, `apex_animation`, `apex_block`,
 * `apex_comment`, `apex_injector`, `apex_share`) because `apex_theme.settings`
 * ships their default keys, so their schema fragments must exist on install;
 * equality would delete that deliberate decision.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class SubThemeKernelModuleListDriftTest extends UnitTestCase {

  /**
   * A module machine name.
   *
   * The `0-9` is load-bearing: `[a-z_]+` cannot match `apex_a11y`, reporting
   * it missing from a list it is in.
   */
  private const MACHINE_NAME = '[a-z0-9_]+';

  /**
   * The theme root.
   */
  private static function themeRoot(): string {
    return ApexThemePaths::theme();
  }

  /**
   * Modules apex_theme declares as dependencies, read from its `.info.yml`.
   *
   * Hand-parsed because comments are interleaved between the entries; a naive
   * "lines after `dependencies:`" pattern stops at the first `#` and returns an
   * empty list.
   *
   * @return list<string>
   *   Module machine names.
   */
  private static function declaredDependencies(): array {
    $lines = file(self::themeRoot() . '/apex_theme.info.yml') ?: [];
    $deps = [];
    $inBlock = FALSE;

    foreach ($lines as $line) {
      if (preg_match('/^dependencies:\s*$/', $line) === 1) {
        $inBlock = TRUE;
        continue;
      }
      if (!$inBlock) {
        continue;
      }
      if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
        continue;
      }
      if (preg_match('/^\s*-\s*(\S+)/', $line, $m) !== 1) {
        // First non-list, non-comment line ends the block.
        break;
      }
      $parts = explode(':', $m[1]);
      $deps[] = end($parts);
    }

    return $deps;
  }

  /**
   * Module names in `SubThemeKernelTestBase::$modules`.
   *
   * @return list<string>
   *   Module machine names.
   */
  private static function listedModules(): array {
    $src = (string) file_get_contents(
      self::themeRoot() . '/tests/src/Kernel/SubThemeKernelTestBase.php'
    );
    if (preg_match('/protected static \$modules = \[(.*?)\];/s', $src, $m) !== 1) {
      return [];
    }
    preg_match_all("/'(" . self::MACHINE_NAME . ")'/", $m[1], $found);

    return $found[1];
  }

  /**
   * Every declared dependency appears in the Kernel fixture's module list.
   */
  public function testTheKernelBaseListsEveryDeclaredDependency(): void {
    $declared = self::declaredDependencies();
    $listed = self::listedModules();

    // Controls first: an empty `$declared` or `$listed` passes containment
    // vacuously and is what a broken parser produces.
    self::assertNotEmpty(
      $declared,
      'Parsed no dependencies from apex_theme.info.yml -- the parser is '
      . 'broken, and without this check its emptiness would read as success.',
    );
    self::assertNotEmpty(
      $listed,
      'Parsed no modules from SubThemeKernelTestBase -- same failure, other '
      . 'end.',
    );

    $missing = array_values(array_diff($declared, $listed));
    self::assertSame(
      [],
      $missing,
      'apex_theme declares modules the Kernel fixture does not install, so '
      . 'sub-theme Kernel tests run against a theme that cannot fully boot. '
      . 'Add them to SubThemeKernelTestBase::$modules. Missing: '
      . implode(', ', $missing),
    );
  }

  /**
   * CONTROL: both parsers survive a machine name containing digits.
   *
   * `apex_a11y` is declared by the theme and listed by the fixture, so it must
   * appear on both sides.
   */
  public function testBothParsersHandleMachineNameContainingDigits(): void {
    self::assertContains('apex_a11y', self::declaredDependencies());
    self::assertContains('apex_a11y', self::listedModules());
  }

}
