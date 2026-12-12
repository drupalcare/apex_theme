<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Kernel;

use Drupal\Component\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\SchemaCheckTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Every shipped `<theme>.settings` object validates against config schema.
 *
 * Four test base classes disable strict config-schema checking:
 *
 *   themes/apex_theme/tests/src/Kernel/SubThemeKernelTestBase.php
 *   themes/apex_theme/tests/src/Functional/FullSuiteCoexistenceTest.php
 *   modules/apex/tests/src/Functional/ApexThemeBrowserTestBase.php
 *   modules/apex/tests/src/FunctionalJavascript/ApexThemeWebDriverTestBase.php
 *
 * The dual-core monorepo harness does not resolve core's `block.settings.*`
 * fallback for the settings-less core blocks `apex_theme` places on install (a
 * harness artifact), and each points at the per-module `*ConfigSchemaTest`
 * Kernel tests as the enforcer. That covers the modules, not the themes: no
 * theme test used `SchemaCheckTestTrait`, `assertConfigSchema()` or
 * `checkConfigSchema()`, so every `config/install/<theme>.settings.yml` was
 * validated by nothing.
 *
 * A theme's `<theme>.settings` gets no schema unless the theme declares one
 * (no `*.settings` wildcard in core; see `apex_healthcare.schema.yml`'s
 * header). An undeclared or wrongly typed key stays invisible until a
 * `drush cim` rejects it or a render clamp reads `0`.
 *
 * This calls core's `SchemaCheckTestTrait::assertConfigSchema()` directly on
 * the `<theme>.settings` object rather than enabling strict mode globally,
 * which would also validate the `block.block.*` objects that are the harness
 * artifact above. The roster is discovered, so a fourteenth vertical is graded
 * automatically.
 */
#[Group('apex_theme')]
#[RunTestsInSeparateProcesses]
final class ThemeSettingsConfigSchemaTest extends KernelTestBase {

  use SchemaCheckTestTrait;

  /**
   * How many themes the fleet ships.
   */
  private const EXPECTED_THEMES = 13;

  /**
   * {@inheritdoc}
   *
   * The `apex_theme` module dependency set. `apex_theme.settings` is assembled
   * by `ApexConfigSchemaInfo::configSchemaInfoAlter()` from every
   * `apex_<module>.theme_settings` fragment, so a module missing here is a
   * key with no schema. Kept in step with `SubThemeKernelTestBase::$modules`.
   *
   * @var list<string>
   */
  protected static $modules = [
    'system',
    'apex',
    'apex_theme_settings',
    'apex_layout',
    'apex_width',
    'apex_typography',
    'apex_color',
    'apex_color_editor',
    'apex_font',
    'apex_schemes',
    'apex_style',
    'apex_form',
    'apex_menu',
    'apex_display',
    'apex_a11y',
    'apex_breadcrumb',
    'apex_off_canvas',
    'apex_overlay_search',
    'apex_overlay_login',
    'apex_copyright',
    'apex_social',
    'apex_back_to_top',
    'apex_subtheme_helper',
    'apex_animation',
    'apex_block',
    'apex_comment',
    'apex_injector',
    'apex_share',
    'comment',
  ];

  /**
   * Every theme's shipped settings object validates against its schema.
   */
  public function testEveryShippedThemeSettingsObjectHasSchema(): void {
    $themes = $this->shippedThemes();

    // Control one: discovery works; a renamed directory would empty the loop.
    $this->assertGreaterThanOrEqual(
      self::EXPECTED_THEMES,
      count($themes),
      'Fewer than the thirteen themes were discovered, so this test is '
      . 'looking in the wrong place. A broken instrument, not a shrunken fleet.',
    );

    $installer = $this->container->get('theme_installer');
    $installer->install(array_keys($themes));
    $typed = $this->container->get('config.typed');

    $checked = 0;
    $keys = 0;
    foreach ($themes as $theme => $data) {
      // Control two, per theme: an empty settings file would validate
      // vacuously. Every APEX theme ships real keys.
      $this->assertNotEmpty(
        $data,
        $theme . ' ships an empty ' . $theme . '.settings.yml, so validating '
        . 'it proves nothing.',
      );

      $this->assertConfigSchema($typed, $theme . '.settings', $data);
      $checked++;
      $keys += count($data);
    }

    // Control three: the loop actually ran over real content.
    $this->assertSame(count($themes), $checked);
    $this->assertGreaterThan(
      100,
      $keys,
      'The thirteen settings files hold fewer than 100 top-level keys '
      . 'between them, which means they were not read.',
    );
  }

  /**
   * The checker rejects a key that has no schema, and accepts one that has.
   *
   * The negative half: a clean fleet is indistinguishable from a checker that
   * accepts everything, so this plants a key no schema declares and requires
   * that `checkConfigSchema()` names it.
   */
  public function testTheCheckerRejectsAnUndeclaredKey(): void {
    $this->container->get('theme_installer')->install(['apex_theme']);
    $typed = $this->container->get('config.typed');

    $good = $this->settingsOf('apex_theme');
    $this->assertTrue(
      $this->checkConfigSchema($typed, 'apex_theme.settings', $good),
      'The shipped apex_theme.settings must validate, or the planted-key '
      . 'result below says nothing about the plant.',
    );

    $planted = $good;
    $planted['apex__a_key_no_schema_declares'] = 'nonsense';
    $result = $this->checkConfigSchema($typed, 'apex_theme.settings', $planted);

    $this->assertIsArray(
      $result,
      'A key with no schema entry must be reported. Getting TRUE here means '
      . 'the checker accepts anything and every other assertion in this file '
      . 'is worthless.',
    );
    $this->assertArrayHasKey(
      'apex_theme.settings:apex__a_key_no_schema_declares',
      $result,
      'The undeclared key was not the one reported: ' . print_r($result, TRUE),
    );
  }

  /**
   * Every theme directory and the settings data it ships.
   *
   * @return array<string, array<string, mixed>>
   *   Theme machine name => decoded settings.
   */
  private function shippedThemes(): array {
    $found = [];
    foreach ((array) glob($this->themesRoot() . '/*/*.info.yml') as $info) {
      if (!is_string($info)) {
        continue;
      }
      $theme = basename($info, '.info.yml');
      // Other projects can sit beside the APEX themes (a module that ships
      // <name>.settings, another theme family); only the APEX themes count.
      if ($theme !== 'apex_theme' && !str_starts_with($theme, 'apex_')) {
        continue;
      }
      if (preg_match('/^type:\s*theme\s*$/m', (string) file_get_contents($info)) !== 1) {
        continue;
      }
      $settings = dirname($info) . '/config/install/' . $theme . '.settings.yml';
      if (is_file($settings)) {
        $found[$theme] = $this->decode($settings);
      }
    }

    ksort($found);
    return $found;
  }

  /**
   * One theme's shipped settings.
   *
   * @param string $theme
   *   The theme machine name.
   *
   * @return array<string, mixed>
   *   The decoded settings.
   */
  private function settingsOf(string $theme): array {
    return $this->decode(
      $this->themesRoot() . '/' . $theme . '/config/install/'
      . $theme . '.settings.yml',
    );
  }

  /**
   * Decode a settings file.
   *
   * @param string $path
   *   Absolute path to the YAML file.
   *
   * @return array<string, mixed>
   *   The decoded mapping.
   */
  private function decode(string $path): array {
    $parsed = Yaml::decode((string) file_get_contents($path));

    return is_array($parsed) ? $parsed : [];
  }

  /**
   * The `themes/` directory.
   *
   * @return string
   *   The absolute path.
   */
  private function themesRoot(): string {
    return ApexThemePaths::requireSubThemes();
  }

}
