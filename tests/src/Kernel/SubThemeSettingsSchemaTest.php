<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Kernel;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Every vertical's `<theme>.settings` object has a real config schema.
 *
 * Each vertical ships `config/install/apex_<vertical>.settings.yml` (its
 * top-level keys) and needs a `config/schema/` declaring it: core has no
 * `*.settings` wildcard (getFallbackName() replaces only the last segment, so
 * determineType() returns `undefined`,
 * core/lib/Drupal/Core/Config/TypedConfigManager.php:245-252). Core's own
 * themes each declare theirs, Claro with nothing but a type and a label.
 *
 * `type: apex_theme.settings` rather than `theme_settings`: once the
 * theme-settings form is saved, a vertical's object holds the same key set as
 * apex_theme's (every `apex_<module>.theme_settings` fragment merged by
 * ApexConfigSchemaInfo::configSchemaInfoAlter()), so the keys stay declared in
 * one place. `theme_settings` alone covers only core's `logo`, `favicon` and
 * `features`, leaving every APEX key (including the three `schemes__*`)
 * unschema'd.
 *
 * That inheritance is an ordering claim about core (the type reference must
 * resolve after the alter runs), measured by
 * ::testVerticalInheritsKeysContributedByFragments, which asserts a key that
 * exists only because the alter merged it.
 *
 * @see \Drupal\apex\Hook\ApexConfigSchemaInfo
 */
#[Group('apex_theme')]
#[RunTestsInSeparateProcesses]
final class SubThemeSettingsSchemaTest extends SubThemeKernelTestBase {

  /**
   * A key that reaches the base object ONLY via a merged fragment.
   *
   * `schemes__active` is in neither core's `theme_settings` nor
   * apex_theme_settings' own base object; it arrives because
   * ApexConfigSchemaInfo merges `apex_schemes.theme_settings`, so it probes
   * whether a vertical inherited the assembled mapping.
   */
  private const FRAGMENT_CONTRIBUTED_KEY = 'schemes__active';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->container->get('theme_installer')
      ->install(array_merge(['apex_theme'], self::SUB_THEMES));
  }

  /**
   * The instrument works: an undeclared object really does read `undefined`.
   *
   * Otherwise a getDefinition() that answered for every name would make every
   * assertion below pass while measuring nothing.
   */
  public function testAnUndeclaredConfigObjectResolvesToUndefined(): void {
    $definition = $this->container->get('config.typed')
      ->getDefinition('apex_not_a_real_theme.settings');

    $this->assertSame(
      'undefined',
      $definition['type'] ?? NULL,
      'A config object nothing declares should resolve to the `undefined` '
      . 'type. It did not, so this test cannot tell a declared object from an '
      . 'undeclared one and its other results mean nothing.',
    );
  }

  /**
   * Every vertical's settings object resolves to a real schema.
   */
  public function testEveryVerticalDeclaresItsSettingsSchema(): void {
    $typed = $this->container->get('config.typed');
    $undefined = [];

    foreach (self::SUB_THEMES as $theme) {
      $definition = $typed->getDefinition($theme . '.settings');
      if (($definition['type'] ?? 'undefined') === 'undefined') {
        $undefined[] = $theme . '.settings';
      }
    }

    $this->assertSame([], $undefined, sprintf(
      "%d vertical settings object(s) have NO config schema:\n  %s\n\n"
      . 'Each theme ships config/schema/<theme>.schema.yml declaring '
      . '`<theme>.settings` with `type: apex_theme.settings`. Core offers no '
      . '`*.settings` fallback, so an undeclared object is not loosely typed -- '
      . 'it is untyped, and every value in it goes unvalidated.',
      count($undefined),
      implode("\n  ", $undefined),
    ));
  }

  /**
   * A vertical inherits keys that only the alter hook contributes.
   *
   * The claim the design rests on, which reading the YAML cannot settle.
   */
  public function testVerticalInheritsKeysContributedByFragments(): void {
    $typed = $this->container->get('config.typed');

    // Control: a key in the base file all along would prove nothing.
    $base = $typed->getDefinition('apex_theme.settings');
    $this->assertArrayHasKey(
      self::FRAGMENT_CONTRIBUTED_KEY,
      $base['mapping'] ?? [],
      'apex_theme.settings does not carry ' . self::FRAGMENT_CONTRIBUTED_KEY
      . ', so the alter hook is not merging fragments at all and this test is '
      . 'measuring the wrong thing.',
    );

    $missing = [];
    foreach (self::SUB_THEMES as $theme) {
      $definition = $typed->getDefinition($theme . '.settings');
      if (!isset($definition['mapping'][self::FRAGMENT_CONTRIBUTED_KEY])) {
        $missing[] = $theme;
      }
    }

    $this->assertSame([], $missing, sprintf(
      "%d vertical(s) did not inherit the fragment-contributed keys:\n  %s\n\n"
      . '`type: apex_theme.settings` must resolve to the ASSEMBLED mapping, '
      . 'after ApexConfigSchemaInfo::configSchemaInfoAlter() has merged every '
      . 'apex_<module>.theme_settings fragment in. A vertical that reads '
      . '`type: theme_settings` instead lands here. Do NOT answer this by '
      . 'copying the module keys into each theme -- that is the duplication '
      . 'this design exists to prevent.',
      count($missing),
      implode("\n  ", $missing),
    ));
  }

  /**
   * What each vertical actually ships is covered by that schema.
   *
   * A schema being present is not the shipped file fitting it: this proves
   * the three `schemes__*` values plus core's logo, favicon and features are
   * covered, not merely that some mapping exists.
   */
  public function testShippedVerticalDefaultsAreCoveredByTheSchema(): void {
    $typed = $this->container->get('config.typed');
    $checked = 0;
    $offenders = [];

    foreach (self::SUB_THEMES as $theme) {
      $mapping = $typed->getDefinition($theme . '.settings')['mapping'] ?? [];
      foreach (array_keys($this->config($theme . '.settings')->get()) as $key) {
        if (!is_string($key) || str_starts_with($key, '_')) {
          continue;
        }
        $checked++;
        if (!isset($mapping[$key])) {
          $offenders[] = $theme . '.settings:' . $key;
        }
      }
    }

    // Control: "no offenders" reads identically on a run that inspected
    // nothing. The expected count comes from the shipped files on disk, so it
    // follows the verticals instead of a number that goes stale.
    $expected = 0;
    foreach (self::SUB_THEMES as $theme) {
      $file = ApexThemePaths::requireSubThemes() . '/' . $theme . '/config/install/' . $theme . '.settings.yml';
      $this->assertFileExists($file);
      $shipped = Yaml::decode((string) file_get_contents($file)) ?? [];
      $expected += count(array_filter(
        array_keys($shipped),
        static fn(mixed $key): bool => is_string($key) && !str_starts_with($key, '_'),
      ));
    }
    $this->assertGreaterThan(0, $expected, 'No vertical ships any setting key.');
    $this->assertSame($expected, $checked, sprintf(
      '%d shipped key(s) were checked and %d exist on disk. The config did '
      . 'not load, so a pass here describes this test rather than the themes.',
      $checked,
      $expected,
    ));

    $this->assertSame([], $offenders, sprintf(
      "%d shipped value(s) have no key in their theme's schema:\n  %s",
      count($offenders),
      implode("\n  ", $offenders),
    ));
  }

}
