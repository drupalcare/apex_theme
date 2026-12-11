<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Every shipped numeric default matches the type its own schema declares.
 *
 * Dimension defaults such as `width__global_value: 1400` must be float
 * literals where the owning schema declares `type: float`
 * (`apex_width.schema.yml:9` and fifteen others), else a fresh install stores a
 * type the schema does not describe. Nothing renders differently (`1400` and
 * `1400.0` both give `1400px`); the live sites hold floats because the
 * dimension widget writes them on save.
 *
 * The schema is the owner: re-typing it to integer would stop the dimension
 * fields accepting fractional rem values. The sweep runs both ways so a file
 * in the opposite mixed style is also caught.
 *
 * @see modules/apex_author/scripts/config-default-type-check.py
 */
#[Group('apex_theme')]
final class ConfigDefaultTypeDriftTest extends TestCase {

  /**
   * No shipped numeric default disagrees with its schema's declared type.
   */
  public function testEveryNumericDefaultMatchesItsSchemaType(): void {
    $types = $this->schemaTypes();
    $offenders = [];
    $checked = 0;

    foreach ($this->shippedSettings() as $file) {
      $data = Yaml::parseFile($file);
      if (!is_array($data)) {
        continue;
      }
      foreach ($data as $key => $value) {
        if (!is_int($value) && !is_float($value)) {
          continue;
        }
        if (!isset($types[$key])) {
          continue;
        }
        $checked++;
        $declared = $types[$key];
        $shipped = is_int($value) ? 'integer' : 'float';
        if ($declared !== $shipped) {
          $offenders[] = sprintf(
            '%s: %s ships %s, schema declares %s',
            basename($file),
            $key,
            $shipped,
            $declared,
          );
        }
      }
    }

    // Control: "no offenders" reads the same if no schema was found. About 46
    // numeric keys have a declaration.
    $this->assertGreaterThanOrEqual(30, $checked, sprintf(
      'Only %d numeric default(s) could be matched to a schema type, and ~46 '
      . 'exist. The schema sweep or the settings sweep has stopped finding '
      . 'files, so a pass below would describe the search rather than the '
      . 'themes.',
      $checked,
    ));

    $this->assertSame([], $offenders, sprintf(
      "%d shipped default(s) disagree with their own schema:\n  %s\n\n"
      . 'FIX THE VALUE, NEVER THE SCHEMA. These are dimension fields; the '
      . 'schema says `float` because rule 29 requires fractional rem values, '
      . 'so re-typing the schema to integer would remove a capability to '
      . 'silence a check.',
      count($offenders),
      implode("\n  ", $offenders),
    ));
  }

  /**
   * Declared type per settings key, from every apex module's schema.
   *
   * @return array<string, string>
   *   Key to 'integer' or 'float'.
   */
  private function schemaTypes(): array {
    $types = [];
    // Unit -> src -> tests -> apex_theme -> themes -> ROOT: five levels up.
    $dir = ApexThemePaths::requireSibling('modules/apex') . '/modules';
    if (!is_dir($dir)) {
      return $types;
    }
    $it = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
    );
    foreach ($it as $file) {
      $path = $file instanceof \SplFileInfo ? $file->getPathname() : '';
      if (!str_contains($path, '/config/schema/')
        || !str_ends_with($path, '.yml')) {
        continue;
      }
      // Parsed, not pattern-matched: Symfony's parser is what Drupal reads
      // these with, so it cannot disagree about indentation.
      $parsed = Yaml::parseFile($path);
      if (!is_array($parsed)) {
        continue;
      }
      foreach ($parsed as $definition) {
        if (!is_array($definition) || !isset($definition['mapping'])
          || !is_array($definition['mapping'])) {
          continue;
        }
        foreach ($definition['mapping'] as $key => $spec) {
          if (is_array($spec) && isset($spec['type'])
            && in_array($spec['type'], ['integer', 'float'], TRUE)) {
            $types[$key] = $spec['type'];
          }
        }
      }
    }

    return $types;
  }

  /**
   * Every shipped settings file across the thirteen themes.
   *
   * @return list<string>
   *   Absolute paths.
   */
  private function shippedSettings(): array {
    $found = [];
    $themes = ApexThemePaths::requireSubThemes();
    foreach (glob($themes . '/apex_*/config/install/*.settings.yml') ?: [] as $f) {
      $found[] = $f;
    }
    sort($found);

    return $found;
  }

}
