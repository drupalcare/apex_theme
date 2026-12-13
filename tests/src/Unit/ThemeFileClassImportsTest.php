<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every class named bare in a `.theme` file is imported.
 *
 * A `.theme` file declares no namespace, so a bare `NodeInterface` resolves to
 * `\NodeInterface`, which exists nowhere, and PHP does not complain:
 * `instanceof` against a missing class is simply FALSE.
 *
 * @code
 *   php -r '$o = new stdClass(); var_dump($o instanceof NotAClass);'
 *   bool(false)
 * @endcode
 *
 * So `if (!$node instanceof NodeInterface) { continue; }` skips every node and
 * the band built on it renders nothing, with no error or failing test; only
 * PHPStan catches it, and it is not what runs before a commit.
 *
 * A static test, not a render test: the defect is namespace resolution, and a
 * Kernel render would catch one instance at the cost of a database, not the
 * next bare symbol. This reads every `.theme` file of the base theme, the starter kit and any
 * sibling APEX theme from the filesystem.
 *
 * It first asserts the extraction finds planted usages, since a regex that
 * matches nothing gives the same green as a file with no bare class names.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ThemeFileClassImportsTest extends TestCase {

  /**
   * Type names that are PHP's own and are never imported.
   */
  private const BUILT_IN = [
    'array', 'bool', 'callable', 'float', 'int', 'iterable', 'mixed',
    'object', 'string', 'void', 'null', 'false', 'true', 'self', 'static',
    'parent', 'never',
  ];

  /**
   * Every `.theme` file of the base theme, the starter kit and sibling themes.
   *
   * @return array<string, array{0: string}>
   *   Test cases keyed by file name.
   */
  public static function themeFileProvider(): array {
    $cases = [];
    foreach (ApexThemePaths::themeDirs() as $dir) {
      foreach (glob($dir . '/*.theme') ?: [] as $path) {
        $cases[basename($path)] = [$path];
      }
    }
    return $cases;
  }

  /**
   * The provider reads the starter kit's `.theme` file.
   *
   * The base theme ships no `.theme` file (its hooks are a class), so the
   * starter kit is the one file every checkout has. Otherwise the class
   * passes vacuously the day the glob stops matching.
   */
  public function testTheProviderFindsThemeFiles(): void {
    $cases = self::themeFileProvider();
    $this->assertArrayHasKey('apex_theme_subtheme.theme', $cases, sprintf(
      'The starter kit theme file was not found. Provider returned: %s',
      $cases === [] ? '(nothing)' : implode(', ', array_keys($cases)),
    ));
  }

  /**
   * The control: a planted bare class is found, an imported one is not.
   *
   * If the extraction stops finding usages, every file passes while checking
   * nothing. No shipped `.theme` names a class bare today, so the control
   * reads a planted source: it names four bare classes in four shapes and
   * imports one of them.
   */
  public function testTheExtractionFindsKnownUsages(): void {
    $planted = "<?php\nuse Drupal\\node\\NodeInterface;\n"
      . "function x_a(Bar \$b): Baz {\n"
      . "  if (\$n instanceof NodeInterface) {}\n"
      . "  return Qux::make();\n}\n"
      . "// Commented::out and /* Also::out */\n";

    $used = $this->barelyNamedClasses($planted);
    sort($used);
    $this->assertSame(['Bar', 'Baz', 'NodeInterface', 'Qux'], $used, 'The extraction missed a planted bare class (or read a comment), so every "all imported" pass below is meaningless.');

    $this->assertSame(
      ['Bar', 'Baz', 'Qux'],
      array_values(array_diff($used, $this->importedClasses($planted))),
      'The planted file imports NodeInterface only; the other three must be reported missing.',
    );
  }

  /**
   * No `.theme` file names a class it has not imported.
   *
   * @param string $path
   *   Absolute path to a `.theme` file.
   */
  #[DataProvider('themeFileProvider')]
  public function testEveryBareClassIsImported(string $path): void {
    $source = (string) file_get_contents($path);
    $imported = $this->importedClasses($source);
    $used = $this->barelyNamedClasses($source);

    $missing = array_values(array_diff($used, $imported));

    $this->assertSame([], $missing, sprintf(
      "%s names %s without importing it.\n\n"
      . "A .theme file has NO namespace, so a bare class name resolves to the "
      . "GLOBAL one. `\\%s` does not exist, and PHP does not complain: an "
      . "`instanceof` against a missing class is FALSE, so a guard using it "
      . "skips everything and the feature silently renders nothing.\n"
      . "Fix: add `use <Fully\\Qualified\\%s>;` to the file's use block.",
      basename($path),
      implode(', ', $missing),
      $missing[0] ?? '',
      $missing[0] ?? '',
    ));
  }

  /**
   * The short class names a file imports.
   *
   * @param string $source
   *   The file's contents.
   *
   * @return list<string>
   *   Short names, for example `NodeInterface`.
   */
  private function importedClasses(string $source): array {
    preg_match_all(
      '/^use\s+(?:function\s+)?([A-Za-z0-9_\\\\]+)(?:\s+as\s+(\w+))?\s*;/m',
      $source,
      $matches,
      PREG_SET_ORDER,
    );

    $names = [];
    foreach ($matches as $match) {
      // An aliased import is known by its alias.
      $names[] = $match[2] ?? '';
      if (($match[2] ?? '') === '') {
        $parts = explode('\\', $match[1]);
        $names[] = (string) end($parts);
      }
    }
    return array_values(array_filter($names));
  }

  /**
   * The short class names a file uses bare as a type.
   *
   * Two shapes fail differently: `instanceof` against a missing class is
   * silently FALSE (the expensive one), and a parameter type hint is a
   * TypeError once a caller passes a real object.
   *
   * Fully-qualified uses are not collected: a leading backslash needs no
   * import, which is why `\Drupal::service()` never appears here.
   *
   * @param string $source
   *   The file's contents.
   *
   * @return list<string>
   *   Short names, unique, in first-seen order.
   */
  private function barelyNamedClasses(string $source): array {
    // Comments and docblocks name classes constantly and none of it is code.
    $code = (string) preg_replace('!/\*.*?\*/!s', '', $source);
    $code = (string) preg_replace('!//[^\n]*!', '', $code);

    $found = [];

    // `$x instanceof Name` — never `instanceof \Name`.
    preg_match_all('/instanceof\s+([A-Z][A-Za-z0-9_]*)/', $code, $m);
    $found = array_merge($found, $m[1]);

    // `Name $var` in a parameter list, and `: Name` as a return type.
    preg_match_all('/[(,]\s*([A-Z][A-Za-z0-9_]*)\s+&?\$/', $code, $m);
    $found = array_merge($found, $m[1]);
    preg_match_all('/\)\s*:\s*\??([A-Z][A-Za-z0-9_]*)/', $code, $m);
    $found = array_merge($found, $m[1]);

    // `Name::` static calls.
    preg_match_all('/(?<![\\\\\w])([A-Z][A-Za-z0-9_]*)::/', $code, $m);
    $found = array_merge($found, $m[1]);

    $found = array_values(array_unique(array_filter(
      $found,
      static fn (string $name): bool => !in_array(
        strtolower($name),
        self::BUILT_IN,
        TRUE,
      ),
    )));

    return $found;
  }

}
