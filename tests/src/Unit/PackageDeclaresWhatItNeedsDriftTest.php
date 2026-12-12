<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Yaml\Yaml;

/**
 * A theme's composer.json requires everything its info.yml hard-depends on.
 *
 * `apex_theme.info.yml` hard-declares 21 apex modules. A `composer.json` that
 * only suggests `drupal/apex` contradicts that: installing the theme package
 * alone makes `drush theme:enable apex_theme` exit 1, name the missing
 * modules (warnings from core's `ModuleInstaller.php:144`) and leave the theme
 * not installed. What `info.yml` hard-depends on is therefore `require`, as in
 * `apex_builder` (`drupal/apex: ^1.0`, `drupal/core: ^11.3 || ^12`) and the
 * twelve verticals (`drupal/apex_theme`).
 *
 * @see \Drupal\Tests\apex_theme\Unit\OptionalConfigDependencyDriftTest
 */
#[Group('apex_theme')]
final class PackageDeclaresWhatItNeedsDriftTest extends UnitTestCase {

  /**
   * The repository root.
   */
  private static function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * Every shipped theme, with its parsed manifest and composer package.
   *
   * @return array<string, array{0: string}>
   *   Test cases keyed by theme name.
   */
  public static function themeProvider(): array {
    // A provider cannot skip: without the monorepo, return one marker row and
    // let the test body skip.
    if (ApexThemePaths::monorepoRoot() === NULL) {
      return ['(monorepo absent)' => ['']];
    }
    $cases = [];
    $dir = self::root() . '/themes';
    foreach ((array) scandir($dir) as $name) {
      if (!is_string($name) || str_starts_with($name, '.')) {
        continue;
      }
      if (is_file("$dir/$name/$name.info.yml")) {
        $cases[$name] = [$name];
      }
    }

    return $cases;
  }

  /**
   * Reads a theme's info.yml.
   *
   * @param string $theme
   *   The theme name.
   *
   * @return array<string, mixed>
   *   The parsed manifest.
   */
  private static function info(string $theme): array {
    return (array) Yaml::parseFile(
      self::root() . "/themes/$theme/$theme.info.yml"
    );
  }

  /**
   * Reads a theme's composer.json.
   *
   * @param string $theme
   *   The theme name.
   *
   * @return array<string, mixed>
   *   The decoded package.
   */
  private static function package(string $theme): array {
    $path = self::root() . "/themes/$theme/composer.json";
    self::assertFileExists($path, "$theme ships no composer.json.");

    return (array) json_decode((string) file_get_contents($path), TRUE);
  }

  /**
   * The control: the scan finds the themes, and finds their real dependencies.
   *
   * An empty provider or YAML read would make every case below vacuous.
   * apex_theme declares 21 apex dependencies, which a regex-based scan got
   * wrong (0), so use a YAML parser.
   */
  public function testTheScanFindsThemesAndTheirDependencies(): void {
    self::root();
    $themes = self::themeProvider();
    self::assertNotEmpty($themes, 'No themes found; the scan is aimed wrong.');
    self::assertArrayHasKey('apex_theme', $themes);

    $deps = self::info('apex_theme')['dependencies'] ?? [];
    self::assertGreaterThan(
      10,
      count($deps),
      'apex_theme declares many module dependencies; reading none means the '
      . 'manifest was not parsed. Use a YAML parser, never a regex.'
    );
  }

  /**
   * Nothing the manifest hard-depends on may be a mere composer suggestion.
   *
   * @param string $theme
   *   The theme name.
   */
  #[DataProvider('themeProvider')]
  public function testNoHardDependencyIsOnlySuggested(string $theme): void {
    self::root();
    $package = self::package($theme);
    $suggest = array_keys((array) ($package['suggest'] ?? []));
    $require = (array) ($package['require'] ?? []);

    $offenders = [];
    foreach (self::info($theme)['dependencies'] ?? [] as $dep) {
      // An apex_* module belongs to the drupal/apex project.
      $pkg = ($dep === 'apex' || str_starts_with((string) $dep, 'apex_'))
        ? 'drupal/apex'
        : 'drupal/' . $dep;
      if (in_array($pkg, $suggest, TRUE) && !isset($require[$pkg])) {
        $offenders[] = "$dep -> $pkg";
      }
    }

    self::assertSame([], $offenders, sprintf(
      "%s: info.yml HARD-depends on these, but composer.json only SUGGESTS "
      . "the package that supplies them:\n  %s\nA hard dependency makes "
      . 'install impossible without it, so it is a require, not a suggestion.',
      $theme,
      implode("\n  ", $offenders)
    ));
  }

  /**
   * A theme depending on apex_* modules requires the drupal/apex package.
   *
   * @param string $theme
   *   The theme name.
   */
  #[DataProvider('themeProvider')]
  public function testApexModuleDependenciesAreRequired(string $theme): void {
    self::root();
    $deps = (array) (self::info($theme)['dependencies'] ?? []);
    $apex = array_filter(
      $deps,
      static fn ($d): bool => $d === 'apex'
        || str_starts_with((string) $d, 'apex_')
    );
    if ($apex === []) {
      $this->expectNotToPerformAssertions();

      return;
    }

    self::assertArrayHasKey(
      'drupal/apex',
      (array) (self::package($theme)['require'] ?? []),
      sprintf(
        '%s hard-depends on %d apex module(s) (%s...) but does not require '
        . 'drupal/apex, so composer would install a theme that cannot be '
        . 'enabled.',
        $theme,
        count($apex),
        implode(', ', array_slice(array_values($apex), 0, 3))
      )
    );
  }

  /**
   * A sub-theme requires the package supplying its base theme.
   *
   * @param string $theme
   *   The theme name.
   */
  #[DataProvider('themeProvider')]
  public function testBaseThemePackageIsRequired(string $theme): void {
    self::root();
    $base = self::info($theme)['base theme'] ?? FALSE;
    if (!is_string($base) || $base === '') {
      $this->expectNotToPerformAssertions();

      return;
    }

    self::assertArrayHasKey(
      'drupal/' . $base,
      (array) (self::package($theme)['require'] ?? []),
      "$theme declares `base theme: $base` but does not require the package "
      . 'that supplies it.'
    );
  }

  /**
   * Core is required, at the range the manifest advertises.
   *
   * @param string $theme
   *   The theme name.
   */
  #[DataProvider('themeProvider')]
  public function testCoreIsRequiredAtTheAdvertisedRange(string $theme): void {
    self::root();
    $declared = (string) (self::info($theme)['core_version_requirement'] ?? '');
    $require = (array) (self::package($theme)['require'] ?? []);

    self::assertArrayHasKey('drupal/core', $require, sprintf(
      '%s advertises core %s in its info.yml but requires no drupal/core, so '
      . 'composer cannot enforce the range the theme claims.',
      $theme,
      $declared !== '' ? $declared : '(unset)'
    ));
    self::assertSame(
      $declared,
      (string) $require['drupal/core'],
      "$theme: info.yml and composer.json disagree about the core range."
    );
  }

}
