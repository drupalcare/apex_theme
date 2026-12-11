<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * No setting apex_theme ships is owned by a module it does not depend on.
 *
 * Installing the theme without a key's owning module throws from core:
 * `SchemaIncompleteException: apex_theme.settings: comment__date_format
 * missing schema` (ConfigSchemaChecker.php:98, via ThemeInstaller).
 *
 * Dependency membership is the rule, derived from the two files that answer
 * it: installing the theme enables its declared dependencies, so a key owned
 * by one always has its schema fragment present, and adding a dependency makes
 * its keys legal with nothing to update here.
 *
 * Shipping a key, or a value that deliberately differs from the schema default
 * (ShippedSettingDivergenceDriftTest), is still allowed; this only asks whether
 * the key's owning module is one the theme guarantees is installed.
 *
 * @see \Drupal\Tests\apex_theme\Unit\ShippedSettingDivergenceDriftTest
 * @see \Drupal\Tests\apex\Kernel\SchemaDefaultReadTest
 */
#[Group('apex_theme')]
final class ShippedKeyOwnershipDriftTest extends TestCase {

  /**
   * The repository root.
   */
  private static function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * Module names apex_theme declares as dependencies.
   *
   * @return list<string>
   *   The declared module names, without any project prefix.
   */
  private static function declaredDependencies(): array {
    $info = (string) file_get_contents(
      self::root() . '/themes/apex_theme/apex_theme.info.yml'
    );
    $deps = [];
    $inList = FALSE;

    foreach (explode("\n", $info) as $line) {
      if (preg_match('/^dependencies:/', $line) === 1) {
        $inList = TRUE;
        continue;
      }
      if (!$inList) {
        continue;
      }
      if (preg_match('/^\s+-\s*([A-Za-z0-9_:]+)\s*$/', $line, $m) === 1) {
        $parts = explode(':', $m[1]);
        $deps[] = end($parts);
        continue;
      }
      // A new top-level key ends the list; comments and blanks do not.
      if (trim($line) !== '' && !str_starts_with(trim($line), '#')
        && !str_starts_with($line, ' ')) {
        break;
      }
    }

    return $deps;
  }

  /**
   * Which module's schema declares each settings key.
   *
   * @return array<string, string>
   *   Module machine name keyed by settings key.
   */
  private static function keyOwners(): array {
    $owners = [];
    $dir = self::root() . '/modules/apex';
    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
    );

    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'yml') {
        continue;
      }
      if (!str_contains($file->getPath(), '/config/schema')) {
        continue;
      }
      // A test fixture's schema re-declares keys only so its own theme can
      // store them; it never ships with the module, so it owns nothing.
      if (str_contains($file->getPath(), '/tests/')) {
        continue;
      }
      $text = (string) file_get_contents($file->getPathname());
      if (!str_contains($text, 'theme_settings')) {
        continue;
      }
      $module = str_replace('.schema', '', $file->getBasename('.yml'));
      preg_match_all('/^    ([A-Za-z0-9_-]+):\s*$/m', $text, $m);
      foreach ($m[1] as $key) {
        $owners[$key] = $module;
      }
    }

    return $owners;
  }

  /**
   * Keys the theme's install preset ships.
   *
   * @return list<string>
   *   The top-level keys.
   */
  private static function shippedKeys(): array {
    $yaml = (string) file_get_contents(
      self::root() . '/themes/apex_theme/config/install/apex_theme.settings.yml'
    );
    preg_match_all('/^([A-Za-z0-9_-]+):/m', $yaml, $m);

    return $m[1];
  }

  /**
   * The instrument reads all three files before anything is judged.
   *
   * Every assertion below is an absence, which a misaimed read also produces.
   */
  public function testTheInstrumentReadsAllThreeSources(): void {
    $deps = self::declaredDependencies();
    $owners = self::keyOwners();
    $shipped = self::shippedKeys();

    $this->assertContains('apex', $deps, 'The dependency list did not parse.');
    $this->assertGreaterThan(15, count($deps));
    $this->assertGreaterThan(300, count($owners), 'Schema fragments did not parse.');
    $this->assertGreaterThan(150, count($shipped), 'The preset did not parse.');

    // Known positive: a key owned by a module that is a dependency.
    $this->assertArrayHasKey('a11y__skip_main_on', $owners);
    $this->assertSame('apex_a11y', $owners['a11y__skip_main_on']);
    $this->assertContains('apex_a11y', $deps);
  }

  /**
   * No shipped key belongs to a module outside the dependency list.
   */
  public function testEveryShippedKeyBelongsToDeclaredDependency(): void {
    $deps = self::declaredDependencies();
    $owners = self::keyOwners();
    $offenders = [];

    foreach (self::shippedKeys() as $key) {
      $owner = $owners[$key] ?? NULL;
      if ($owner !== NULL && !in_array($owner, $deps, TRUE)) {
        $offenders[$key] = $owner;
      }
    }

    $this->assertSame([], $offenders, sprintf(
      "apex_theme ships %d setting(s) owned by a module it does not depend on:"
      . "\n  %s\n\nOn a site without that module the key has no schema, and "
      . "installing the theme throws SchemaIncompleteException from core's "
      . "ConfigSchemaChecker. Fix it by removing the key -- the module's own "
      . 'schema default_value reaches the read path through '
      . 'ThemeSettingsAccessTrait, so nothing is lost -- or, if the theme '
      . 'genuinely requires that module, by adding it to apex_theme.info.yml.',
      count($offenders),
      implode("\n  ", array_map(
        static fn (string $k, string $o): string => $k . ' -> ' . $o,
        array_keys($offenders),
        $offenders,
      )),
    ));
  }

}
