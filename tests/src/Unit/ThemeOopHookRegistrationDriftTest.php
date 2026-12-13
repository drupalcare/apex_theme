<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * A theme's OOP hook class is discoverable, and never runs a hook twice.
 *
 * Drupal 11.3 lets a theme implement hooks as a class in
 * `Drupal\<theme>\Hook` with `#[Hook()]` attributes (the
 * theme's move off the procedural `.theme` file). It brings two silent failure
 * modes the procedural form lacked.
 *
 * Failure 1: the class is never found.
 * `ThemeHookCollectorPass::collectThemeHookImplementations()` derives the
 * class name from the file path
 * (`preg_replace('#^src/#', "Drupal/$theme/", $subPath)` plus the basename)
 * and skips the file unless `class_exists($class)`. A namespace that
 * disagrees with the directory stops every hook in it with no exception, log
 * or failed install.
 *
 * Failure 2: the hook runs twice.
 * `getFilteredImplementations()` keys procedural implementations
 * `"{$theme}_{$hook}"` and OOP ones `"{$class}::{$method}"` and merges them
 * with `+=`, so the keys never collide and a procedural
 * `apex_theme_preprocess_node()` beside `ApexThemeHooks::preprocessNode()`
 * does not override it: both run. Core offers `#[LegacyHook]` for back-compat;
 * APEX deletes the procedural half, and this pins the deletion.
 *
 * Every assertion is over a filesystem scan, so the scan is proved against
 * known positives first: `apex_theme` ships a hook class registering at least
 * three hooks, the procedural pattern is proved on a planted source, and the
 * scan is shown to reach the starter kit's `.theme` file, which ships one
 * procedural hook.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ThemeOopHookRegistrationDriftTest extends TestCase {

  /**
   * Every theme hook class in the tree, as [theme, path, class].
   *
   * @return list<array{theme: string, path: string, class: string}>
   *   One entry per `src/Hook/*.php` file under any theme.
   */
  private static function hookClasses(): array {
    $found = [];
    foreach (ApexThemePaths::themeDirs() as $dir) {
      foreach ((array) glob($dir . '/src/Hook/*.php') as $path) {
        $path = (string) $path;
        $theme = basename(dirname($path, 3));
        $found[] = [
          'theme' => $theme,
          'path' => $path,
          // The name core derives from the path, not the one the file declares.
          'class' => 'Drupal\\' . $theme . '\\Hook\\' . basename($path, '.php'),
        ];
      }
    }
    return $found;
  }

  /**
   * The `#[Hook]` names a class registers, by reading its own attributes.
   *
   * @param class-string $class
   *   The hook class.
   *
   * @return list<string>
   *   Hook names, for example `preprocess_node`.
   */
  private static function registeredHooks(string $class): array {
    $hooks = [];
    foreach ((new \ReflectionClass($class))->getMethods() as $method) {
      foreach ($method->getAttributes(Hook::class) as $attribute) {
        $hooks[] = $attribute->newInstance()->hook;
      }
    }
    return $hooks;
  }

  /**
   * The control: the scan finds the base theme's hook class.
   *
   * Otherwise every assertion below is quantified over an empty list.
   */
  public function testTheScanFindsTheBaseThemeHookClass(): void {
    $themes = array_column(self::hookClasses(), 'theme');

    self::assertContains('apex_theme', $themes, sprintf(
      'No src/Hook/*.php found for apex_theme. The glob is aimed wrong, so '
      . 'every assertion in this class is quantified over nothing. Found: %s',
      $themes === [] ? '(nothing)' : implode(', ', $themes),
    ));
  }

  /**
   * The control: the base theme's class really registers hooks.
   *
   * A class with no `#[Hook]` attribute would pass every assertion below
   * while registering nothing (failure 1).
   */
  public function testTheBaseThemeRegistersItsHooks(): void {
    $hooks = self::registeredHooks(
      'Drupal\apex_theme\Hook\ApexThemeHooks',
    );

    foreach ([
      'theme_suggestions_user_alter',
      'preprocess_block',
      'preprocess_node',
      'preprocess_html',
    ] as $expected) {
      self::assertContains($expected, $hooks, sprintf(
        'ApexThemeHooks no longer registers %s. Found: %s',
        $expected,
        $hooks === [] ? '(no #[Hook] attributes at all)' : implode(', ', $hooks),
      ));
    }
  }

  /**
   * Every hook class sits where core will look for it.
   *
   * Failure 1: the name core derives from the path must be the class the file
   * declares, or `class_exists()` is FALSE and the file is skipped.
   */
  public function testEveryHookClassIsWhereCoreDerivesItsName(): void {
    foreach (self::hookClasses() as $entry) {
      self::assertTrue(class_exists($entry['class']), sprintf(
        "%s does not declare %s.\n\n"
        . 'ThemeHookCollectorPass derives that name from the file path '
        . "(preg_replace('#^src/#', 'Drupal/%s/', \$subPath) + basename) and "
        . 'then calls class_exists() on it. A namespace or class name that '
        . 'disagrees with the path is skipped SILENTLY -- every hook in the '
        . 'file stops running and nothing reports it.',
        $entry['path'],
        $entry['class'],
        $entry['theme'],
      ));
    }
  }

  /**
   * No theme hook class uses a parameter core forbids in themes.
   *
   * `checkInvalidHookParametersInThemes()` throws a \LogicException on
   * `module` or `order`, and the collector throws on `#[RemoveHook]` and
   * `#[ReorderHook]`: a container-build failure that white-screens the site.
   */
  public function testNoHookClassUsesParameterThemesMayNotUse(): void {
    foreach (self::hookClasses() as $entry) {
      foreach (
        (new \ReflectionClass($entry['class']))->getMethods() as $method
      ) {
        foreach ($method->getAttributes(Hook::class) as $attribute) {
          $hook = $attribute->newInstance();
          self::assertNull($hook->module, sprintf(
            '%s::%s() passes `module` to #[Hook]. Core rejects it in themes '
            . '(ThemeHookCollectorPass::checkInvalidHookParametersInThemes) '
            . 'and the container build throws.',
            $entry['class'],
            $method->getName(),
          ));
          self::assertNull($hook->order, sprintf(
            '%s::%s() passes `order` to #[Hook]. Core rejects it in themes: a '
            . 'theme cannot reorder hook implementations, and base-theme '
            . 'hooks always run before the active theme\'s. A behavior that '
            . 'needs ordering has to stay procedural.',
            $entry['class'],
            $method->getName(),
          ));
        }
      }
    }
  }

  /**
   * The control: the procedural scan can find a function, and can find none.
   *
   * An empty result is also what a broken pattern returns, and the shipped
   * base theme has no `.theme` file at all, so the duplication assertion below
   * would pass on a pattern that matches nothing. This plants a source with
   * known functions and checks the pattern separately.
   */
  public function testTheProceduralScanFindsPlantedFunctions(): void {
    $planted = "<?php\n"
      . "function mytheme_preprocess_node(array &\$v): void {}\n"
      . "function mytheme_theme_suggestions_block_alter(array &\$s, array \$v): void {}\n"
      . "function mytheme_update_10001(): void {}\n"
      . "function _mytheme_helper_thing(): void {}\n"
      . "function other_preprocess_node(): void {}\n";

    self::assertSame(
      ['preprocess_node', 'theme_suggestions_block_alter'],
      self::proceduralHooksIn($planted, 'mytheme'),
      'The procedural pattern must find a hook function and skip update hooks, underscore helpers and other themes.',
    );
    self::assertSame([], self::proceduralHooksIn("<?php\n// nothing here\n", 'mytheme'));
  }

  /**
   * The scan reads the starter kit, whose one hook lives on its hook class.
   *
   * The glob once reached the themes directory's `*.theme` only, one level
   * above the starter kit, so the starter kit's hook was never read. Since the
   * Drupal 12 update the starter kit ships that hook as
   * `ApexThemeSubthemeHooks::themeSuggestionsBlockAlter()`, so its `.theme`
   * file must be in the scan and carry no procedural hook, and the class must
   * declare the hook (read from source: a generated sub-theme's namespace is
   * not autoloaded here).
   */
  public function testTheScanReadsTheStarterKit(): void {
    $byTheme = self::proceduralHooksByTheme();

    self::assertArrayHasKey('apex_theme_subtheme', $byTheme, 'The starter kit .theme file is not in the scan.');
    self::assertSame([], $byTheme['apex_theme_subtheme'], 'The starter kit .theme file implements a hook procedurally; it belongs on ApexThemeSubthemeHooks.');

    $class = ApexThemePaths::starterKit() . '/src/Hook/ApexThemeSubthemeHooks.php';
    self::assertFileExists($class, 'The starter kit hook class is missing.');
    $source = (string) file_get_contents($class);
    self::assertStringContainsString('namespace Drupal\\apex_theme_subtheme\\Hook;', $source, 'The starter kit hook class namespace does not match its path, so core never finds it.');
    self::assertStringContainsString("#[Hook('theme_suggestions_block_alter')]", $source, 'The starter kit hook class does not declare its block-suggestion hook.');
  }

  /**
   * No hook is implemented both procedurally and on the class.
   *
   * Failure 2: both run, in that order.
   */
  public function testNoHookIsImplementedTwice(): void {
    $procedural = self::proceduralHooksByTheme();

    foreach (self::hookClasses() as $entry) {
      $oop = self::registeredHooks($entry['class']);
      $both = array_intersect($oop, $procedural[$entry['theme']] ?? []);

      self::assertSame([], array_values($both), sprintf(
        "%s implements %s both as a procedural function in %s.theme and as a "
        . "method on %s.\n\n"
        . 'Core does not pick one: getFilteredImplementations() keys the two '
        . 'differently ("theme_hook" vs "Class::method") and merges them, so '
        . 'BOTH run. Delete the procedural half, or mark it #[LegacyHook] if '
        . 'back-compat below 11.2 is genuinely needed here.',
        $entry['theme'],
        implode(', ', $both),
        $entry['theme'],
        $entry['class'],
      ));
    }
  }

  /**
   * Procedural hook names declared in each theme's `.theme` file.
   *
   * Mirrors the collector's own pattern: a function named `<theme>_<hook>`,
   * excluding `<theme>_update_N`. Helper functions here all start with an
   * underscore, which the collector's `^`-anchored pattern cannot match
   * either.
   *
   * @return array<string, list<string>>
   *   Hook names keyed by theme.
   */
  private static function proceduralHooksByTheme(): array {
    $byTheme = [];
    foreach (ApexThemePaths::themeDirs() as $dir) {
      foreach ((array) glob($dir . '/*.theme') as $path) {
        $path = (string) $path;
        $theme = basename($path, '.theme');
        $byTheme[$theme] = self::proceduralHooksIn((string) file_get_contents($path), $theme);
      }
    }
    return $byTheme;
  }

  /**
   * Procedural hook names declared in one `.theme` source.
   *
   * @param string $source
   *   The file's contents.
   * @param string $theme
   *   The theme's machine name.
   *
   * @return list<string>
   *   Hook names without the theme prefix.
   */
  private static function proceduralHooksIn(string $source, string $theme): array {
    preg_match_all(
      '/^function\s+' . preg_quote($theme, '/')
      . '_(?!update_\d)([a-zA-Z0-9_\x80-\xff]+)\s*\(/m',
      $source,
      $matches,
    );
    return $matches[1];
  }

}
