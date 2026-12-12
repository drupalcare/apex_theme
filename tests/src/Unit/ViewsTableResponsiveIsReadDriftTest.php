<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * A Views table reads the responsive-scroll variable and can be painted.
 *
 * `apex_table`'s global "Responsive horizontal scroll" checkbox applies to
 * Views and system tables. ApexTableHooks sets `apex_table_responsive` and the
 * table templates turn it into `apex-table__wrapper--scroll`; the Views
 * template must read it or the setting does nothing.
 *
 * Also pinned, since a class nothing paints is useless:
 * - views-view-table.html.twig lazy-attaches `apex_theme/table`, else a page
 *   with only a Views table has no theme table CSS;
 * - `apex_modules.apex_table`, the flag that says the module already supplies
 *   the styling, must be set by the module's hooks, else the template stacks
 *   the theme fallback on the module's CSS.
 *
 * This is a source test: end to end needs a Kernel fixture this theme lacks
 * (see HeaderLogoAltIsRenderedDriftTest).
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class ViewsTableResponsiveIsReadDriftTest extends UnitTestCase {

  /**
   * The one variable apex_table publishes to a table template.
   */
  private const VARIABLE = 'apex_table_responsive';

  /**
   * The class that variable becomes, and the only thing CSS styles.
   */
  private const CLASS_NAME = 'apex-table__wrapper--scroll';

  /**
   * Repository root.
   */
  private static function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * A template's source with every Twig comment removed.
   *
   * Comments are stripped because every assertion is a substring search and
   * the template's docblock names the variable and the class.
   *
   * @param string $path
   *   Path relative to themes/apex_theme/templates/.
   *
   * @return string
   *   Twig source with {# ... #} blocks dropped.
   */
  private static function template(string $path): string {
    $source = (string) file_get_contents(
      self::root() . '/themes/apex_theme/templates/' . $path,
    );

    return (string) preg_replace('/\{#.*?#\}/s', '', $source);
  }

  /**
   * The base theme's .theme source with every comment removed.
   *
   * @return string
   *   PHP source with T_COMMENT and T_DOC_COMMENT tokens dropped.
   */
  private static function themeCode(): string {
    $code = '';
    $source = (string) file_get_contents(
      self::root() . '/themes/apex_theme/apex_theme.theme',
    );

    foreach (token_get_all($source) as $token) {
      if (is_array($token)) {
        if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
          continue;
        }
        $code .= $token[1];
        continue;
      }
      $code .= $token;
    }

    return $code;
  }

  /**
   * All three sources were really read, and they are the files this test means.
   *
   * A substring search over an empty string fails the same way whether the
   * file moved or the code regressed. Each anchor is chosen from a part of the
   * file the change under test does not touch.
   */
  public function testTheSourcesAreActuallyRead(): void {
    self::assertStringContainsString(
      "'views-view-table',",
      self::template('views/views-view-table.html.twig'),
    );
    self::assertStringContainsString(
      "{% if caption %}",
      self::template('dataset/table.html.twig'),
    );
    // `declare()` is the only line guaranteed to outlive every function in
    // apex_theme.theme.
    self::assertStringContainsString(
      'declare(strict_types=1);',
      self::themeCode(),
    );

    // The module file this test now depends on was really read too.
    self::assertStringContainsString(
      'class ApexTableHooks',
      self::tableHooksCode(),
    );
  }

  /**
   * The apex_table hook class source.
   *
   * @return string
   *   Raw PHP source of the module's hook class.
   */
  private static function tableHooksCode(): string {
    return (string) file_get_contents(
      self::root()
      . '/modules/apex/modules/apex_table/src/Hook/ApexTableHooks.php',
    );
  }

  /**
   * The Views table template reads the variable and emits the scroll class.
   *
   * Either half alone is silent: reading the variable into an unused name
   * paints nothing, and emitting the class unconditionally ignores the setting.
   * The class string has no leading space because `attributes.addClass()`
   * joins array elements.
   */
  public function testTheViewsTableReadsTheResponsiveVariable(): void {
    $twig = self::template('views/views-view-table.html.twig');

    self::assertStringContainsString(
      'set wrapper_scroll = ' . self::VARIABLE . ' is defined and '
      . self::VARIABLE,
      $twig,
      'The Views table template must read the variable apex_table sets.',
    );
    self::assertStringContainsString(
      "wrapper_scroll ? '" . self::CLASS_NAME . "'",
      $twig,
      'The class must be conditional on the variable, never unconditional.',
    );
  }

  /**
   * The Views table lazy-attaches the theme fallback the same way.
   *
   * A Views table can be the only table on a page, so it cannot rely on
   * dataset/table.html.twig having attached the stylesheet; the guard is the
   * same one.
   */
  public function testTheViewsTableLazyAttachesTheThemeFallback(): void {
    $twig = self::template('views/views-view-table.html.twig');

    self::assertStringContainsString(
      "{% if not (apex_modules.apex_table is defined "
      . "and apex_modules.apex_table) %}",
      $twig,
    );
    self::assertStringContainsString(
      "{{ attach_library('apex_theme/table') }}",
      $twig,
    );
  }

  /**
   * The flag that guard reads is actually supplied to this template.
   *
   * Without it the guard is always true, and a Views table attaches the theme
   * fallback on top of the module's stylesheet. Both module hooks set it
   * behind the isApexTheme() guard.
   */
  public function testTheViewsTablePreprocessSuppliesTheModuleFlag(): void {
    $code = self::tableHooksCode();
    $flag = "\$variables['apex_modules']['apex_table'] = TRUE;";

    self::assertStringContainsString(
      $flag,
      $code,
      'The module must announce itself to the table templates, or their '
      . 'fallback guard is always true.',
    );

    // Both hooks: a system table and a Views table read the same guard.
    self::assertSame(
      2,
      substr_count($code, $flag),
      'preprocessTable() and preprocessViewsViewTable() must BOTH supply the '
      . 'flag.',
    );
  }

  /**
   * The two table templates name the same variable and the same class.
   *
   * A rename on one side only silently stops the setting reaching half the
   * tables.
   */
  public function testBothTableTemplatesAgreeOnTheNames(): void {
    $views = self::template('views/views-view-table.html.twig');
    $system = self::template('dataset/table.html.twig');

    foreach ([self::VARIABLE, self::CLASS_NAME] as $name) {
      self::assertStringContainsString($name, $system, $name);
      self::assertStringContainsString($name, $views, $name);
    }
  }

  /**
   * The Views table no longer claims a header is sticky.
   *
   * Nothing makes a Views table sticky here (no `drupal.tableheader`, no
   * `position: sticky` rule), and `.sticky-header` is a real class elsewhere
   * (core's `#type => table` adds it for genuinely sticky tables), so the
   * template stops emitting it rather than renaming it. See
   * `modules/apex/modules/apex_table/css/components/apex-table-global.css`.
   */
  public function testTheViewsTableNoLongerClaimsToBeSticky(): void {
    $twig = self::template('views/views-view-table.html.twig');

    self::assertStringNotContainsString(
      "sticky ? 'position-sticky sticky-header'",
      $twig,
      'The Views table must not claim position-sticky/sticky-header when '
      . 'nothing makes it stick.',
    );
    self::assertStringNotContainsString('position-sticky', $twig);
  }

}
