<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Every theme ships a color scheme that actually exists.
 *
 * `ColorSchemeNegotiator.php:196-198` checks `schemeExists()` on the stored id
 * and silently returns NULL when it does not resolve ("A global default
 * pointing at a removed scheme yields no scheme rather than a broken link"),
 * which is indistinguishable from a scheme never written: a shipped id naming
 * no template gives a fresh install no color scheme, with no error and no red
 * gate. The value is a YAML string pointing at a filename in another module's
 * tree, so no compiler or linter sees either end.
 *
 * Both ends are files: read what the themes ship, read what the library
 * declares, and require the first to be a subset of the second.
 * ::testTheLibraryIsActuallyRead() refuses a run where the glob found nothing,
 * since an empty roster and a roster with no matches both read "pass".
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ShippedSchemeExistsDriftTest extends UnitTestCase {

  /**
   * Repository root.
   */
  private static function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * Every scheme the library declares, id => category.
   *
   * Read from the templates, which own which schemes exist.
   *
   * @return array<string, string>
   *   Scheme id keyed to the category directory it lives in.
   */
  private static function library(): array {
    $glob = self::root()
      . '/modules/apex/modules/apex_schemes/scheme_templates/*/*.yml';
    $schemes = [];
    foreach (glob($glob) ?: [] as $path) {
      $parsed = Yaml::decode((string) file_get_contents($path));
      if (is_array($parsed) && isset($parsed['id'])) {
        $schemes[(string) $parsed['id']] = basename(dirname($path));
      }
    }

    return $schemes;
  }

  /**
   * Every APEX theme's shipped settings file.
   *
   * @return array<string, array{0: string, 1: array<string, mixed>}>
   *   Test cases keyed by theme name, each carrying the theme name and its
   *   decoded `config/install/<theme>.settings.yml`.
   */
  public static function themeProvider(): array {
    // A provider cannot skip: without the monorepo, return one marker row and
    // let the test body skip.
    if (ApexThemePaths::monorepoRoot() === NULL) {
      return ['(monorepo absent)' => ['', []]];
    }
    $cases = [];
    $glob = self::root() . '/themes/apex_*/config/install/*.settings.yml';
    foreach (glob($glob) ?: [] as $path) {
      $theme = basename($path, '.settings.yml');
      $parsed = Yaml::decode((string) file_get_contents($path));
      $cases[$theme] = [$theme, is_array($parsed) ? $parsed : []];
    }

    return $cases;
  }

  /**
   * The library and the themes were both actually found.
   *
   * Otherwise a moved directory turns every assertion below vacuous.
   */
  public function testTheLibraryIsActuallyRead(): void {
    $library = self::library();
    self::assertGreaterThan(
      40,
      count($library),
      'The scheme library declares ~50 templates; finding fewer means the '
      . 'glob has stopped matching and every assertion in this class is '
      . 'passing on an empty roster.',
    );
    self::assertGreaterThan(
      10,
      count(self::themeProvider()),
      'APEX ships 13 themes; finding fewer means the theme glob is wrong.',
    );
  }

  /**
   * The scheme a theme ships resolves to a template that exists.
   *
   * @param string $theme
   *   The theme machine name.
   * @param array<string, mixed> $settings
   *   Its decoded shipped settings.
   */
  #[DataProvider('themeProvider')]
  public function testShipsSchemeThatExists(
    string $theme,
    array $settings,
  ): void {
    self::root();
    $id = (string) ($settings['schemes__active'] ?? '');

    // An empty value and the two "no scheme" sentinels mean "no scheme
    // chosen", a decision rather than a broken pointer.
    if ($id === '' || $id === 'none' || $id === '_none') {
      $this->addToAssertionCount(1);
      return;
    }

    $library = self::library();
    self::assertArrayHasKey($id, $library, sprintf(
      '%s ships schemes__active: %s, and no scheme template declares that id. '
      . 'ColorSchemeNegotiator returns NULL for an unresolvable id, silently, '
      . 'so this renders with NO color scheme and nothing reports it. Pick '
      . 'one of the %d ids the library declares.',
      $theme,
      $id,
      count($library),
    ));
  }

  /**
   * The category a theme ships is one the library actually has.
   *
   * `schemes__category` filters the scheme dropdown on the settings form
   * (`apex_schemes/js/admin-schemes.js:25`), so a category no scheme belongs
   * to leaves the builder looking at an empty list with nothing explaining
   * why.
   *
   * @param string $theme
   *   The theme machine name.
   * @param array<string, mixed> $settings
   *   Its decoded shipped settings.
   */
  #[DataProvider('themeProvider')]
  public function testShipsCategoryThatExists(
    string $theme,
    array $settings,
  ): void {
    self::root();
    $category = (string) ($settings['schemes__category'] ?? '');

    if ($category === '' || $category === 'none') {
      $this->addToAssertionCount(1);
      return;
    }

    $categories = array_values(array_unique(self::library()));
    self::assertContains($category, $categories, sprintf(
      '%s ships schemes__category: %s, which no scheme belongs to. The '
      . 'library has: %s.',
      $theme,
      $category,
      implode(', ', $categories),
    ));
  }

  /**
   * A theme's scheme belongs to the category the same file names.
   *
   * The negotiator resolves the id and never consults the category, so a
   * disagreement renders correctly while the settings form opens on the wrong
   * filter and hides the active scheme.
   *
   * @param string $theme
   *   The theme machine name.
   * @param array<string, mixed> $settings
   *   Its decoded shipped settings.
   */
  #[DataProvider('themeProvider')]
  public function testTheSchemeBelongsToTheCategory(
    string $theme,
    array $settings,
  ): void {
    self::root();
    $id = (string) ($settings['schemes__active'] ?? '');
    $category = (string) ($settings['schemes__category'] ?? '');
    $library = self::library();

    if ($id === '' || $category === '' || !isset($library[$id])) {
      $this->addToAssertionCount(1);
      return;
    }

    self::assertSame($library[$id], $category, sprintf(
      '%s ships scheme %s, which lives in the %s category, but names %s. The '
      . 'page renders either way — the settings form is what breaks.',
      $theme,
      $id,
      $library[$id],
      $category,
    ));
  }

}
