<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * The theme's shipped settings diverge from module schema only on purpose.
 *
 * Two facts with two owners legitimately differ:
 *
 *   schema `default_value` — what the module does when no theme has an opinion
 *   config/install         — what an APEX site gets
 *
 * `ApexBreadcrumbBuilder::applies()` returns FALSE when
 * `breadcrumb__current_page_on` is off, so the module's FALSE leaves core's
 * breadcrumb alone on other themes and the theme's TRUE turns APEX's on. The
 * reasons live beside the values in the install file.
 *
 * Enforced:
 *
 *  1. Each listed key still ships the recorded value, so a change has to be
 *     re-decided.
 *  2. No unlisted key diverges. A divergence without a recorded reason is the
 *     original defect returning.
 *
 * Adding a divergence is allowed; adding one without writing down why is not.
 *
 * @group apex_theme
 */
#[Group('apex_theme')]
final class ShippedSettingDivergenceDriftTest extends TestCase {

  /**
   * Shipped values that deliberately differ from their module schema default.
   *
   * Keyed by setting name; value is the shipped value. The reasoning lives in
   * `config/install/apex_theme.settings.yml`, beside the values, because that
   * is the file a person edits when they change one.
   */
  private const DELIBERATE = [
    'a11y__skip_header_on' => TRUE,
    'a11y__skip_navigation_on' => TRUE,
    'a11y__skip_footer_on' => TRUE,
    'breadcrumb__current_page_on' => TRUE,
    'breadcrumb__scroll_on' => TRUE,
    'schemes__category' => 'enterprise',
    'schemes__active' => 'enterprise-charcoal',
    'font__global' => '',
    'font__heading' => '',
    'font__site_name' => '',
    'font__title' => '',
    'font__special' => '',
    'font__import_url_1' => '',
    'font__import_url_2' => '',
    'font__import_url_3' => '',
  ];

  /**
   * Every recorded divergence still ships the value that was decided.
   */
  public function testRecordedDivergencesStillShipTheirDecidedValue(): void {
    $shipped = $this->shippedSettings();

    foreach (self::DELIBERATE as $key => $expected) {
      self::assertArrayHasKey(
        $key,
        $shipped,
        $key . ' is recorded as a deliberate divergence but the install file '
        . 'no longer ships it at all. If the key was removed, remove it from '
        . 'this list and say so in the install file.',
      );
      self::assertSame(
        $expected,
        $shipped[$key],
        $key . ' ships a different value than the one recorded as deliberate. '
        . 'Either this is a considered change — update both this list and the '
        . 'reason in config/install/apex_theme.settings.yml — or it is the '
        . 'drift the record exists to catch.',
      );
    }
  }

  /**
   * No setting diverges from its schema default without being recorded.
   *
   * The half that catches a new silent divergence (APEX-FEATURE-REGISTER.md
   * § 5).
   */
  public function testNoUnrecordedDivergenceExists(): void {
    $shipped = $this->shippedSettings();
    $schemaDefaults = $this->schemaDefaults();

    // Anti-vacuous guard: an empty schema scan skips every comparison.
    self::assertGreaterThan(
      50,
      count($schemaDefaults),
      'Only ' . count($schemaDefaults) . ' schema default_value entries were '
      . 'found across the apex modules. The scan is broken, and a broken scan '
      . 'reports success.',
    );

    $unrecorded = [];
    $diverging = [];
    foreach ($schemaDefaults as $key => $default) {
      if (!array_key_exists($key, $shipped)) {
        continue;
      }
      if ($this->sameValue($shipped[$key], $default)) {
        continue;
      }
      $diverging[] = $key;
      if (array_key_exists($key, self::DELIBERATE)) {
        continue;
      }
      $unrecorded[] = sprintf(
        '%s: schema says %s, install ships %s',
        $key,
        var_export($default, TRUE),
        var_export($shipped[$key], TRUE),
      );
    }

    sort($unrecorded);
    self::assertSame(
      [],
      $unrecorded,
      "These shipped settings differ from their module's schema default and "
      . "nothing says why. Either match the schema, or record the key in "
      . "self::DELIBERATE with its reason in "
      . "config/install/apex_theme.settings.yml:\n" . implode("\n", $unrecorded),
    );

    // A recorded divergence that no longer diverges must leave the list.
    $stale = array_values(array_diff(array_keys(self::DELIBERATE), $diverging));
    self::assertSame(
      [],
      $stale,
      'These keys are recorded as deliberate divergences but now match their '
      . 'schema default. Remove them from self::DELIBERATE and their reason '
      . 'from the install file: ' . implode(', ', $stale),
    );
  }

  /**
   * Whether a shipped value and a schema default are the same value.
   *
   * Numeric type is not a divergence: a schema writing `16.0` and an install
   * file writing `16` are the same number, though YAML types them float and int
   * and `===` differs. Everything non-numeric stays strict (`'none'` versus
   * `'solid'`, `NULL` versus `'#cccccc'`).
   *
   * @param mixed $shipped
   *   The value the theme ships.
   * @param mixed $default
   *   The schema's declared default.
   *
   * @return bool
   *   TRUE when the two mean the same thing.
   */
  private function sameValue(mixed $shipped, mixed $default): bool {
    if (is_int($shipped) || is_float($shipped)) {
      if (is_int($default) || is_float($default)) {
        return (float) $shipped === (float) $default;
      }
    }

    return $shipped === $default;
  }

  /**
   * Reads the settings the theme ships on install.
   *
   * @return array<string, mixed>
   *   Setting name => shipped value.
   */
  private function shippedSettings(): array {
    $file = ApexThemePaths::theme() . '/config/install/apex_theme.settings.yml';
    self::assertFileExists($file);
    $parsed = Yaml::parseFile($file);

    return is_array($parsed) ? $parsed : [];
  }

  /**
   * Reads every `default_value` declared in the apex modules' config schema.
   *
   * @return array<string, mixed>
   *   Setting name => schema default.
   */
  private function schemaDefaults(): array {
    $root = ApexThemePaths::requireSibling('modules/apex');

    $defaults = [];
    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
    );
    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo) {
        continue;
      }
      if (!str_ends_with($file->getFilename(), '.schema.yml')) {
        continue;
      }
      $parsed = Yaml::parseFile($file->getPathname());
      if (is_array($parsed)) {
        $this->collectDefaults($parsed, $defaults);
      }
    }

    return $defaults;
  }

  /**
   * Walks a parsed schema file collecting `default_value` declarations.
   *
   * @param array<mixed, mixed> $node
   *   The current schema node.
   * @param array<string, mixed> $defaults
   *   Collected defaults, by reference.
   */
  private function collectDefaults(array $node, array &$defaults): void {
    foreach ($node as $key => $value) {
      if (!is_array($value)) {
        continue;
      }
      if (is_string($key) && array_key_exists('default_value', $value)) {
        $defaults[$key] = $value['default_value'];
      }
      $this->collectDefaults($value, $defaults);
    }
  }

}
