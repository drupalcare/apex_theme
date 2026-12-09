<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every theme README states the core version its own info.yml declares.
 *
 * Each theme is its own drupal.org project, so a README stating a Drupal it
 * cannot run on is on a project page. `ReadmeCoreVersionDriftTest` pins the
 * modules' READMEs but globs `modules/apex/modules/*`, so this is the same
 * check for the themes, in a separate file because the trees ship as
 * different projects.
 *
 * `core_version_requirement` in info.yml is the owner (what Drupal enforces at
 * install); the README derives. The test asserts no literal version: it reads
 * each theme's declaration and requires the README to match, so a floor
 * change needs no edit here.
 *
 * @see \Drupal\Tests\apex\Unit\ReadmeCoreVersionDriftTest
 */
#[Group('apex_theme')]
final class ThemeReadmeCoreVersionDriftTest extends TestCase {

  /**
   * The themes directory, which holds all thirteen.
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
      // A theme is a directory carrying <name>.info.yml.
      if (is_file($dir . '/' . $name . '.info.yml')) {
        $found[$name] = $dir;
      }
    }

    return $found;
  }

  /**
   * The control: the scan finds the thirteen themes that exist.
   *
   * Otherwise every assertion below passes on an empty list.
   */
  public function testTheScanFindsTheThemes(): void {
    $themes = $this->themes();

    self::assertGreaterThanOrEqual(13, count($themes), sprintf(
      'Only %d theme(s) found under %s. The glob is wrong, so every other '
      . 'assertion in this class is passing on an empty list.',
      count($themes),
      realpath(self::THEMES_DIR) ?: self::THEMES_DIR,
    ));
    self::assertArrayHasKey('apex_theme', $themes, 'The base theme was not found.');
  }

  /**
   * Every theme declares a core requirement at all.
   */
  public function testEveryThemeDeclaresACoreRequirement(): void {
    $missing = [];

    foreach ($this->themes() as $name => $dir) {
      if ($this->declaredCoreVersion($dir, $name) === NULL) {
        $missing[] = $name;
      }
    }

    self::assertSame([], $missing, sprintf(
      "%d theme(s) declare no core_version_requirement:\n  %s",
      count($missing),
      implode("\n  ", $missing),
    ));
  }

  /**
   * Every README states exactly what its own info.yml declares.
   */
  public function testEveryReadmeMatchesItsOwnDeclaration(): void {
    $wrong = [];
    $checked = 0;

    foreach ($this->themes() as $name => $dir) {
      $declared = $this->declaredCoreVersion($dir, $name);
      $stated = $this->statedCoreVersion($dir);

      if ($declared === NULL || $stated === NULL) {
        continue;
      }

      $checked++;

      if ($stated !== $declared) {
        $wrong[] = sprintf('%s: README says "%s", info.yml declares "%s"', $name, $stated, $declared);
      }
    }

    // Second control: "no mismatches" also reads true if nothing was compared.
    self::assertGreaterThanOrEqual(13, $checked, sprintf(
      'Only %d README(s) carried a comparable core version. Either the '
      . '"Drupal core `…`" line has been reworded, or this test is asserting '
      . 'almost nothing.',
      $checked,
    ));

    self::assertSame([], $wrong, sprintf(
      "%d theme README(s) state a core version their own info.yml does not:\n"
      . "  %s\n\n"
      . 'info.yml is the owner — it is what Drupal enforces at install. Fix '
      . 'the README, not this test.',
      count($wrong),
      implode("\n  ", $wrong),
    ));
  }

  /**
   * No description advertises a floor its own declaration does not allow.
   *
   * The test above pins the README to info.yml but not info.yml's own
   * `description:`, which Drupal prints on `/admin/appearance` and drupal.org
   * on the project page. `composer.json`'s description is checked too
   * (Packagist prints it).
   *
   * Most themes make no version claim, so the count control below is low: it
   * asserts the scan read the files.
   */
  public function testNoDescriptionAdvertisesAFloorItsDeclarationForbids(): void {
    $wrong = [];
    $filesRead = 0;

    foreach ($this->themes() as $name => $dir) {
      $declared = $this->declaredCoreVersion($dir, $name);

      if ($declared === NULL) {
        continue;
      }

      $floor = $this->lowestMinorAllowedBy($declared);

      if ($floor === NULL) {
        continue;
      }

      foreach ($this->descriptions($dir, $name) as $where => $text) {
        $filesRead++;

        foreach ($this->versionClaimsIn($text) as $claim) {
          if ($claim !== $floor) {
            $wrong[] = sprintf(
              '%s (%s): advertises "Drupal %s+", but core_version_requirement '
              . 'is "%s", whose lowest allowed minor is %s',
              $name,
              $where,
              $claim,
              $declared,
              $floor,
            );
          }
        }
      }
    }

    // Control: an empty $wrong is expected and reads the same as a scan that
    // opened no files.
    self::assertGreaterThanOrEqual(13, $filesRead, sprintf(
      'Only %d description(s) were read across the themes. The scan is not '
      . 'reaching the files, so the assertion below is passing on nothing.',
      $filesRead,
    ));

    self::assertSame([], $wrong, sprintf(
      "%d description(s) advertise a core floor their own declaration "
      . "forbids:\n  %s\n\n"
      . 'core_version_requirement is the owner -- it is what Drupal enforces '
      . 'at install. Fix the description, not this test.',
      count($wrong),
      implode("\n  ", $wrong),
    ));
  }

  /**
   * Every description a theme publishes, keyed by where it is published.
   *
   * @param string $dir
   *   The theme directory.
   * @param string $name
   *   The theme machine name.
   *
   * @return array<string, string>
   *   Source label mapped to the description text.
   */
  private function descriptions(string $dir, string $name): array {
    $found = [];

    $info = @file_get_contents($dir . '/' . $name . '.info.yml');
    if ($info !== FALSE && preg_match('/^description:\s*(.+)$/m', $info, $m) === 1) {
      $found['info.yml description'] = $m[1];
    }

    $composer = @file_get_contents($dir . '/composer.json');
    if ($composer !== FALSE) {
      $decoded = json_decode($composer, TRUE);
      if (is_array($decoded) && isset($decoded['description']) && is_string($decoded['description'])) {
        $found['composer.json description'] = $decoded['description'];
      }
    }

    return $found;
  }

  /**
   * The lowest core minor a constraint permits.
   *
   * Read from the first `^X.Y`, the branch the oldest supported core runs:
   * `^11.3 || ^12` has floor 11.3.
   *
   * @param string $constraint
   *   The declared core_version_requirement.
   *
   * @return string|null
   *   The floor as "major.minor", or NULL when the constraint has no caret
   *   range this can read.
   */
  private function lowestMinorAllowedBy(string $constraint): ?string {
    return preg_match('/\^(\d+)\.(\d+)/', $constraint, $m) === 1
      ? $m[1] . '.' . $m[2]
      : NULL;
  }

  /**
   * Every "Drupal X.Y+" claim in a piece of prose.
   *
   * @param string $text
   *   The prose to read.
   *
   * @return list<string>
   *   Each claimed floor as "major.minor".
   */
  private function versionClaimsIn(string $text): array {
    return preg_match_all('/Drupal(?: core)? (\d+\.\d+)\+/', $text, $m) > 0
      ? $m[1]
      : [];
  }

  /**
   * What a theme's info.yml declares.
   *
   * @param string $dir
   *   The theme directory.
   * @param string $name
   *   The theme machine name.
   *
   * @return string|null
   *   The declared constraint, or NULL when absent.
   */
  private function declaredCoreVersion(string $dir, string $name): ?string {
    $info = @file_get_contents($dir . '/' . $name . '.info.yml');

    if ($info === FALSE) {
      return NULL;
    }

    return preg_match('/^core_version_requirement:\s*(.+?)\s*$/m', $info, $m) === 1
      ? trim($m[1])
      : NULL;
  }

  /**
   * What a theme's README states, read from its "Drupal core `…`" line.
   *
   * @param string $dir
   *   The theme directory.
   *
   * @return string|null
   *   The stated constraint, or NULL when the README has no such line.
   */
  private function statedCoreVersion(string $dir): ?string {
    $readme = @file_get_contents($dir . '/README.md');

    if ($readme === FALSE) {
      return NULL;
    }

    return preg_match('/Drupal core `([^`]+)`/', $readme, $m) === 1
      ? trim($m[1])
      : NULL;
  }

}
