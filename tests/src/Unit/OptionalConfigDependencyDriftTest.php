<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * No theme hard-depends on a module that only its config/optional needs.
 *
 * A hard `dependencies:` entry on a module that only `config/optional` asks
 * for adds no gate: core's `ConfigInstaller::installOptionalConfig()`
 * (ConfigInstaller.php:219) validates the config's own `dependencies` and
 * silently unsets it when unmet. It is also harmful: a hard dependency on a
 * module core is removing (core Search moves to contrib before 12.0.0,
 * drupal.org 3476883, 3565780) makes a Drupal 12 site fail at install on an
 * unresolvable module instead of skipping the placement. `apex_theme.info.yml`
 * once declared `- search` for that reason.
 *
 * Scoped to modules outside the APEX suite. An `apex_*` dependency is an
 * internal contract released together, and the theme's settings, regions and
 * templates genuinely require those sub-modules even when an optional block
 * names them too. A core or third-party module is one the project cannot
 * promise across the range it advertises. The rule names no specific module,
 * so repeating the mistake with another core module is also caught.
 *
 * @see \Drupal\Tests\apex_theme\Unit\ThemeReadmeCoreVersionDriftTest
 */
#[Group('apex_theme')]
final class OptionalConfigDependencyDriftTest extends TestCase {

  /**
   * The themes directory, holding all thirteen.
   */
  private const THEMES_DIR = __DIR__ . '/../../../..';

  /**
   * Every APEX theme, machine name => directory.
   *
   * @return array<string, string>
   *   Theme name mapped to its absolute directory.
   */
  private function themes(): array {
    $found = [];

    foreach ((array) glob(self::THEMES_DIR . '/apex_*', GLOB_ONLYDIR) as $dir) {
      if (!is_string($dir)) {
        continue;
      }
      $name = basename($dir);
      if (is_file($dir . '/' . $name . '.info.yml')) {
        $found[$name] = $dir;
      }
    }

    return $found;
  }

  /**
   * The control: the scan finds the thirteen themes.
   */
  public function testTheScanFindsTheThemes(): void {
    self::assertGreaterThanOrEqual(13, count($this->themes()), sprintf(
      'Only %d theme(s) found under %s, so every assertion here is passing '
      . 'on an empty list.',
      count($this->themes()),
      realpath(self::THEMES_DIR) ?: self::THEMES_DIR,
    ));
  }

  /**
   * A hard dependency is never a module only config/optional asks for.
   */
  public function testNoHardDependencyIsOnlyNeededByOptionalConfig(): void {
    $wrong = [];
    $themesRead = 0;

    foreach ($this->themes() as $name => $dir) {
      $declared = $this->hardDependencies($dir, $name);

      if ($declared === []) {
        continue;
      }

      $themesRead++;

      $optional = $this->modulesNamedBy($dir . '/config/optional');
      $install = $this->modulesNamedBy($dir . '/config/install');

      foreach ($declared as $module) {
        // Suite modules are an internal contract; only outside modules are
        // graded.
        if (str_starts_with($module, 'apex')) {
          continue;
        }

        // Only a module optional config asks for and install config does not;
        // one wanted by config/install is genuinely required.
        if (in_array($module, $optional, TRUE) && !in_array($module, $install, TRUE)) {
          $wrong[] = sprintf(
            '%s: hard-declares the non-APEX module "%s", which only '
            . 'config/optional asks for. Optional config validates its own '
            . 'dependencies and is skipped when they are unmet, so this '
            . 'declaration adds no gate -- it only turns a graceful skip into '
            . 'an install failure on any core version lacking that module.',
            $name,
            $module,
          );
        }
      }
    }

    // Control: verticals declare dependencies through the base theme, so an
    // empty $wrong is expected and reads the same as parsing no manifests.
    self::assertGreaterThanOrEqual(1, $themesRead, sprintf(
      'Only %d theme(s) had a readable dependencies block. The parser is not '
      . 'reaching the manifests, so the assertion below proves nothing.',
      $themesRead,
    ));

    self::assertSame([], $wrong, sprintf(
      "%d hard dependency/dependencies exist only to satisfy optional "
      . "config:\n  %s",
      count($wrong),
      implode("\n  ", $wrong),
    ));
  }

  /**
   * The module names a theme's info.yml hard-declares.
   *
   * Comment lines are skipped rather than parsed (a regex stopping at the
   * first `#` line reports no dependencies).
   *
   * @param string $dir
   *   The theme directory.
   * @param string $name
   *   The theme machine name.
   *
   * @return list<string>
   *   The declared module names, without any project namespace.
   */
  private function hardDependencies(string $dir, string $name): array {
    $info = @file_get_contents($dir . '/' . $name . '.info.yml');

    if ($info === FALSE) {
      return [];
    }

    $found = [];
    $inBlock = FALSE;

    foreach (explode("\n", $info) as $line) {
      if (preg_match('/^dependencies:\s*$/', $line) === 1) {
        $inBlock = TRUE;
        continue;
      }

      if (!$inBlock) {
        continue;
      }

      // A new top-level key ends the block. Comments and blanks do not.
      if (preg_match('/^[a-zA-Z]/', $line) === 1) {
        break;
      }

      if (preg_match('/^\s*-\s*(\S+)\s*$/', $line, $m) === 1) {
        // Strip any `project:module` namespace.
        $parts = explode(':', $m[1]);
        $found[] = end($parts);
      }
    }

    return $found;
  }

  /**
   * Every module named in the `dependencies.module` of a config directory.
   *
   * @param string $dir
   *   The config directory to read. A missing directory yields no modules.
   *
   * @return list<string>
   *   The module names, deduplicated.
   */
  private function modulesNamedBy(string $dir): array {
    if (!is_dir($dir)) {
      return [];
    }

    $found = [];

    foreach ((array) glob($dir . '/*.yml') as $file) {
      if (!is_string($file)) {
        continue;
      }

      $yaml = @file_get_contents($file);

      if ($yaml === FALSE) {
        continue;
      }

      // The `module:` list inside a `dependencies:` mapping.
      if (preg_match('/^dependencies:\s*\n(?:.*\n)*?\s+module:\s*\n((?:\s+-\s+.+\n)+)/m', $yaml, $m) === 1) {
        preg_match_all('/-\s*(\S+)/', $m[1], $names);
        foreach ($names[1] as $module) {
          $found[] = $module;
        }
      }
    }

    return array_values(array_unique($found));
  }

}
