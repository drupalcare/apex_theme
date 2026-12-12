<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\apex\Traits\ApexThemeInstallTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Installs the ENTIRE suite onto a vertical sub-theme and renders it.
 *
 * Every other test here installs only the 21 modules `apex_theme.info.yml`
 * declares, leaving many apex sub-modules and `apex_builder` (17 units)
 * uninstalled in any test. This is a coexistence test, not a feature test: it
 * asserts that the whole suite installs together on a sub-theme and the site
 * still renders, which nothing else asks.
 *
 * A vertical rather than `apex_theme` (which the clean room already proved
 * with `apex_builder`): a vertical adds the sub-theme layer (its own `@layer`
 * CSS, forked composition, config). `apex_government` forks its composition and
 * carries a search-backed finder, so it exercises more of the theme.
 *
 * Modules install in named groups with a count asserted after each: a single
 * failing install call names one module and reverts the rest, whereas groups
 * turn "the suite does not install" into "the AI group does not install".
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
#[Group('apex_suite')]
#[RunTestsInSeparateProcesses]
final class FullSuiteCoexistenceTest extends BrowserTestBase {

  use ApexThemeInstallTrait;

  /**
   * The vertical under test. See the class docblock for why this one.
   */
  private const VERTICAL = 'apex_government';

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  // phpcs:disable DrupalPractice.Objects.StrictSchemaDisabled
  /**
   * {@inheritdoc}
   *
   * Same harness reason as ApexThemeBrowserTestBase: the local dual-core test
   * harness does not resolve core's `block.settings.*` fallback for
   * settings-less core block plugins placed by a theme's optional config.
   */
  protected $strictConfigSchema = FALSE;
  // phpcs:enable DrupalPractice.Objects.StrictSchemaDisabled

  /**
   * {@inheritdoc}
   *
   * `dblog` so the render assertions can read what the site logged: a 200
   * that logs a PHP error would otherwise pass.
   *
   * @var list<string>
   */
  protected static $modules = ['dblog'];

  /**
   * Every apex sub-module on disk, discovered rather than listed.
   *
   * A hardcoded roster would silently stop covering a newly added sub-module.
   *
   * @return list<string>
   *   Machine names, sorted.
   */
  private function apexSubModules(): array {
    return $this->extensionsIn(
      $this->projectDir('modules', 'apex') . '/modules/*/[a-z_]*.info.yml'
    );
  }

  /**
   * The directory a project is installed in, under any of the usual groups.
   *
   * A drupal.org checkout puts projects in `contrib`, a monorepo or a local
   * site in `custom` or directly under the kind directory.
   *
   * @param string $kind
   *   Either `modules` or `themes`.
   * @param string $name
   *   The project machine name.
   *
   * @return string
   *   Absolute path with no trailing slash. The test is skipped when the
   *   project is not installed; a skip is not a pass.
   */
  private function projectDir(string $kind, string $name): string {
    foreach (['/contrib', '/custom', ''] as $group) {
      $dir = $this->root . '/' . $kind . $group . '/' . $name;
      if (is_file($dir . '/' . $name . '.info.yml')) {
        return $dir;
      }
    }
    $this->markTestSkipped("Needs the $name project installed beside the theme; a skip is not a pass.");
  }

  /**
   * Every apex_builder unit on disk, parent included.
   *
   * @return list<string>
   *   Machine names, sorted.
   */
  private function apexBuilderUnits(): array {
    return array_merge(
      ['apex_builder'],
      $this->extensionsIn(
        $this->projectDir('modules', 'apex_builder') . '/modules/*/[a-z_]*.info.yml'
      )
    );
  }

  /**
   * Machine names for the info.yml files matching a glob.
   *
   * @param string $pattern
   *   A glob for *.info.yml files.
   *
   * @return list<string>
   *   Machine names, sorted, deduplicated.
   */
  private function extensionsIn(string $pattern): array {
    $names = [];
    foreach (glob($pattern) ?: [] as $file) {
      $names[] = basename($file, '.info.yml');
    }
    $names = array_values(array_unique($names));
    sort($names);

    return $names;
  }

  /**
   * Installs a named group and asserts every module in it is now enabled.
   *
   * @param string $label
   *   Human name for the group, used in the failure message.
   * @param list<string> $modules
   *   Machine names to install.
   */
  private function installGroup(string $label, array $modules): void {
    $this->assertNotEmpty(
      $modules,
      "The $label group is empty, which means the discovery glob missed. "
      . 'An empty group would install nothing and pass.',
    );

    \Drupal::service('module_installer')->install($modules);
    $this->container = \Drupal::getContainer();

    $handler = \Drupal::service('module_handler');
    $failed = array_values(array_filter(
      $modules,
      static fn (string $m): bool => !$handler->moduleExists($m),
    ));
    $this->assertSame(
      [],
      $failed,
      "These $label modules did not install: " . implode(', ', $failed),
    );
  }

  /**
   * The whole suite installs on a vertical, and the site still renders.
   */
  public function testTheWholeSuiteInstallsAndRenders(): void {
    // The vertical is a separate project; skip when it is not installed.
    $this->projectDir('themes', self::VERTICAL);

    // 1. The theme's own dependency set, read from its info.yml.
    $this->installGroup('apex_theme dependency', $this->apexThemeModuleDependencies());

    // 2. Every apex sub-module, including the 13 nothing else installs.
    $subs = $this->apexSubModules();
    $this->assertGreaterThanOrEqual(
      30,
      count($subs),
      'Discovered too few apex sub-modules; the glob is wrong, and a short '
      . 'list would make this test pass while covering almost nothing.',
    );
    $this->installGroup('apex sub-module', $subs);

    // 3. apex_builder and all of its units.
    $this->installGroup('apex_builder', $this->apexBuilderUnits());

    // 4. The vertical, on top of all of it.
    \Drupal::service('theme_installer')->install([self::VERTICAL]);
    $this->config('system.theme')->set('default', self::VERTICAL)->save();
    $this->rebuildAll();

    // 5. It renders: an interior page and the front page, anonymously, the
    // two entry points a fork may compose differently.
    $assert = $this->assertSession();

    $this->drupalGet('');
    $assert->statusCodeEquals(200);
    $assert->responseContains('apex-page');

    $this->drupalGet('user/login');
    $assert->statusCodeEquals(200);
    $assert->responseContains('apex-page');

    // 6. And it rendered without logging an error.
    $errors = \Drupal::database()->select('watchdog', 'w')
      ->fields('w', ['type', 'message', 'variables'])
      ->condition('severity', 3, '<=')
      ->execute()
      ->fetchAll();

    $rendered = array_map(
      static fn ($row): string => $row->type . ': '
      // allowed_classes FALSE: watchdog variables are untrusted blobs and
      // this only needs their scalars for the failure message.
      . strtr($row->message, unserialize(
        (string) $row->variables,
        ['allowed_classes' => FALSE],
      ) ?: []),
      $errors,
    );
    $this->assertSame([], $rendered, "The site logged errors:\n" . implode("\n", $rendered));
  }

}
