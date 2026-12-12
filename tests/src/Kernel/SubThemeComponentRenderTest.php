<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Kernel;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Compiles and renders every SDC component of every APEX sub-theme.
 *
 * SubThemeComponentValidationTest asks the plugin manager for its definitions,
 * which validates each .component.yml against core's metadata schema. It never
 * renders, so nothing in the tree ever compiles or executes the 60 .twig files
 * — an unknown filter, a bad function call or a broken tag ships green. None of
 * the components is emitted by a page template either, so browsing the demo
 * site cannot exercise one. This test closes that hole.
 *
 * Each component is rendered twice, because the two passes exercise opposite
 * branches of the same conditionals:
 * - "required props only" — every optional prop is absent, so `{% if %}` and
 *   `|default` fall to their empty branch and optional booleans take their
 *   schema default (almost always FALSE).
 * - "all props" — every declared prop is populated and every boolean is TRUE,
 *   so the other branch runs. Only this pass asserts non-empty output; a
 *   component whose root element sits behind an `{% if %}` can legitimately
 *   render nothing on the minimal pass.
 *
 * Fixtures are derived from each prop's own schema, so they stay correct when a
 * component gains a prop. Two rules are name-based rather than schema-based,
 * because JSON Schema does not carry the information the templates need:
 * a string prop whose name ends in "_iso" is fed a real ISO 8601 datetime
 * (31 `|date` filter calls across the tree, every one of them on a `*_iso`
 * prop), and one whose name ends in "_url" is fed a URL.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
#[RunTestsInSeparateProcesses]
final class SubThemeComponentRenderTest extends SubThemeKernelTestBase {

  /**
   * Glob matching every component manifest the sub-themes ship on disk.
   *
   * The count is derived from disk rather than declared, since verticals hold
   * a varying number of components.
   */
  private const COMPONENT_GLOB = '/apex_*/components/*/*.component.yml';

  /**
   * Fixture for any string prop whose name ends in "_iso".
   */
  private const ISO_DATE = '2026-06-15T09:30:00+00:00';

  /**
   * Fixture for any string prop whose name ends in "_url".
   */
  private const URL = 'https://example.com/apex';

  /**
   * Rows generated for an array prop.
   *
   * Two, so that a `{% for %}` body reaches both loop.first and loop.last.
   */
  private const ARRAY_ROWS = 2;

  /**
   * Matches an opening tag whose name is followed by two or more spaces.
   *
   * Attribute::__toString() prepends its own space, so the house form is
   * `<tag{{ attrs }}>`; `<tag {{ attrs }}>` renders `<tag  class=`. Only the
   * rendered string shows it, not twig-cs-fixer or check-twig-hygiene.py.
   */
  private const DOUBLE_SPACE = '/<[a-zA-Z][a-zA-Z0-9]*  /';

  /**
   * Every sub-theme component compiles and renders on both prop passes.
   */
  public function testEverySubThemeComponentRenders(): void {
    $this->container->get('theme_installer')->install(static::SUB_THEMES);
    $components = $this->subThemeComponents();

    // Guard the gate: a discovery regression must fail, not render nothing.
    $onDisk = glob(ApexThemePaths::requireSubThemes() . self::COMPONENT_GLOB) ?: [];
    $onDisk = array_filter(
      $onDisk,
      static fn(string $path): bool
        => !str_contains($path, '/themes/apex_theme/'),
    );

    if ($onDisk === []) {
      // The verticals shipped here carry settings only. Nothing to render is
      // not a pass, so it is reported as a skip.
      $this->markTestSkipped('No vertical sub-theme ships an SDC component; there is nothing to render. A skip is not a pass.');
    }
    $this->assertCount(
      count($onDisk),
      $components,
      'Every sub-theme exposes its components to the plugin manager.',
    );

    $failures = [];
    foreach ($components as $id => $definition) {
      $schema = $definition['props'] ?? [];
      $slots = array_keys($definition['slots'] ?? []);
      foreach ([FALSE, TRUE] as $withOptional) {
        $pass = $withOptional ? 'all props' : 'required props only';
        $props = $this->buildProps($schema, $withOptional);
        try {
          $html = $this->renderComponent(
            $id,
            $props,
            $withOptional ? $slots : [],
          );
        }
        catch (\Throwable $e) {
          $failures[] = sprintf(
            '%s [%s] threw %s: %s',
            $id,
            $pass,
            get_class($e),
            $e->getMessage(),
          );
          continue;
        }
        if ($withOptional && trim($html) === '') {
          $failures[] = sprintf(
            '%s [%s] rendered an empty string.',
            $id,
            $pass,
          );
        }
        if (preg_match(self::DOUBLE_SPACE, $html, $match) === 1) {
          $failures[] = sprintf(
            '%s [%s] emits a double space in an opening tag: "%s".',
            $id,
            $pass,
            $match[0],
          );
        }
      }
    }

    $this->assertSame([], $failures, sprintf(
      "%d of %d component renders failed:\n%s",
      count($failures),
      count($components) * 2,
      implode("\n", $failures),
    ));
  }

  /**
   * The SDC definitions belonging to the 12 sub-themes.
   *
   * @return array<string, array<string, mixed>>
   *   Component definitions, keyed by plugin ID.
   */
  private function subThemeComponents(): array {
    $definitions = $this->container->get('plugin.manager.sdc')->getDefinitions();

    return array_filter(
      $definitions,
      static fn(string $id): bool => in_array(
        explode(':', $id)[0],
        static::SUB_THEMES,
        TRUE,
      ),
      ARRAY_FILTER_USE_KEY,
    );
  }

  /**
   * Renders one component and returns its markup.
   *
   * @param string $id
   *   The component plugin ID.
   * @param array<string, mixed> $props
   *   Prop values, already schema-valid.
   * @param list<string> $slots
   *   Names of the slots to fill.
   *
   * @return string
   *   The rendered markup.
   */
  private function renderComponent(
    string $id,
    array $props,
    array $slots,
  ): string {
    $build = [
      '#type' => 'component',
      '#component' => $id,
      '#props' => $props,
    ];
    foreach ($slots as $slot) {
      $build['#slots'][$slot] = sprintf('Slot %s content.', $slot);
    }

    return (string) $this->container
      ->get('renderer')
      ->renderInIsolation($build);
  }

  /**
   * Builds a prop set from an object schema.
   *
   * @param array<string, mixed> $schema
   *   A JSON Schema object node — the component's `props`, or the `items` node
   *   of an array prop.
   * @param bool $withOptional
   *   TRUE to populate every declared property, FALSE for required only.
   *
   * @return array<string, mixed>
   *   The generated values, keyed by property name.
   */
  private function buildProps(array $schema, bool $withOptional): array {
    $required = $schema['required'] ?? [];
    $values = [];
    foreach ($schema['properties'] ?? [] as $name => $property) {
      if (!$withOptional && !in_array($name, $required, TRUE)) {
        continue;
      }
      $values[$name] = $this->fixtureValue($name, $property, $withOptional);
    }

    return $values;
  }

  /**
   * Builds one schema-valid value for a single property.
   *
   * @param string $name
   *   The property name, which drives the `_iso` and `_url` string rules.
   * @param array<string, mixed> $schema
   *   The property's JSON Schema node.
   * @param bool $withOptional
   *   Passed through to nested objects.
   *
   * @return mixed
   *   A value satisfying the schema.
   */
  private function fixtureValue(
    string $name,
    array $schema,
    bool $withOptional,
  ): mixed {
    if (isset($schema['enum'])) {
      // The first listed value is always valid, whatever the prop means.
      return $schema['enum'][0];
    }

    // ComponentMetadata appends 'object' to every top-level prop type, so the
    // type can be a list; the declared type is the one that is not 'object'.
    $types = array_values(array_diff((array) ($schema['type'] ?? 'string'), [
      'object',
    ]));
    $type = $types[0] ?? ($schema['type'] ?? 'string');

    return match ($type) {
      'boolean' => TRUE,
      'integer', 'number' => $this->numericFixture($schema),
      'array' => array_fill(
        0,
        self::ARRAY_ROWS,
        $this->fixtureValue($name, $schema['items'] ?? [], $withOptional),
      ),
      'object' => $this->buildProps($schema, $withOptional),
      default => $this->stringFixture($name),
    };
  }

  /**
   * Picks a number inside the schema's declared range.
   *
   * Never zero even where the minimum allows it: a nonprofit impact meter
   * divides by its goal amount.
   *
   * @param array<string, mixed> $schema
   *   The property's JSON Schema node.
   *
   * @return int
   *   A value within [minimum, maximum].
   */
  private function numericFixture(array $schema): int {
    $value = max(1, (int) ($schema['minimum'] ?? 1));
    if (isset($schema['maximum'])) {
      $value = min($value, (int) $schema['maximum']);
    }

    return $value;
  }

  /**
   * Builds a string a template can actually use.
   *
   * @param string $name
   *   The property name.
   *
   * @return string
   *   An ISO date, a URL, or a readable label.
   */
  private function stringFixture(string $name): string {
    if (str_ends_with($name, '_iso')) {
      return self::ISO_DATE;
    }
    if (str_ends_with($name, '_url') || $name === 'url') {
      return self::URL;
    }

    return ucfirst(str_replace('_', ' ', $name)) . ' fixture';
  }

}
