<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The entity templates use `view_mode`, not the `page` variable core deprecated.
 *
 * `page` is deprecated in drupal:11.3.0 and removed in drupal:13.0.0
 * (NodeThemeHooks.php:177, TaxonomyThemeHooks.php:88), and core triggers the
 * notice from rendered output when a template reads the name
 * (TwigExtension.php:753-759). Core's instruction is "Use 'view_mode'
 * instead", and stable9, olivero and starterkit_theme all use
 * `view_mode != "full"`.
 *
 * The assertion reads core's template instead of hard-coding the string, so
 * core stays the owner of the decision.
 *
 * The swap is not semantically identical: `page` is TRUE only for the `full`
 * view mode on the entity's own canonical route (NodeThemeHooks.php:181-187,
 * TaxonomyThemeHooks.php:90-93). Core accepts that difference in its own
 * themes, and it is unreachable on the fleet: the only `view_mode: full` is
 * the `taxonomy_term` view's header on the term's canonical route, where the
 * two conditions agree.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class DeprecatedPageVariableDriftTest extends UnitTestCase {

  /**
   * The templates that used to read `page`, and core's counterpart for each.
   *
   * @return array<string, array{0: string, 1: string}>
   *   Case name => [our template, core's stable9 template].
   */
  public static function templatePairs(): array {
    // A provider cannot skip: without the monorepo, return one marker row and
    // let the test body skip.
    if (ApexThemePaths::monorepoRoot() === NULL) {
      return ['(monorepo absent)' => ['', '']];
    }
    return [
      'node' => [
        'themes/apex_theme/templates/content/node.html.twig',
        self::coreNode(),
      ],
      'taxonomy term' => [
        'themes/apex_theme/templates/content/taxonomy-term.html.twig',
        self::coreDir()
          . '/themes/stable9/templates/content/taxonomy-term.html.twig',
      ],
    ];
  }

  /**
   * A bare `page` read, excluding `page.something` (the page render array).
   */
  private const PAGE_READ = '/(?<![\\w.-])page(?![\\w(.-])/';

  /**
   * Core's own node template — the owner of "what core does".
   *
   * @return string
   *   Path relative to the repository root.
   */
  private static function coreNode(): string {
    return self::coreDir() . '/themes/stable9/templates/content/node.html.twig';
  }

  /**
   * Where Drupal core is in this checkout, detected rather than named.
   *
   * Composer/installers puts `drupal/core` at `core/` here, not at
   * `vendor/drupal/core`. Both layouts are supported on purpose, as in
   * `tests/phpunit-bootstrap.php:34-36` and `scripts/hooks/pre-push:51-54`.
   *
   * @return string
   *   Core's directory, relative to the repository root.
   */
  private static function coreDir(): string {
    return is_dir(self::root() . '/core/lib/Drupal')
      ? 'core'
      : 'vendor/drupal/core';
  }

  /**
   * Repository root.
   */
  private static function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * A template's source with every Twig comment removed.
   *
   * Comments name `page` repeatedly, so a raw search would be satisfied by
   * prose rather than by the fix (see HeaderLogoAltIsRenderedDriftTest).
   *
   * @param string $path
   *   Path relative to the repository root.
   *
   * @return string
   *   Twig source with {# ... #} blocks dropped.
   */
  private static function twig(string $path): string {
    $file = self::root() . '/' . $path;
    self::assertFileExists($file, $path . ' is the file this test is about.');

    return (string) preg_replace(
      '/\{#.*?#\}/s',
      '',
      (string) file_get_contents($file),
    );
  }

  /**
   * Core's own condition, extracted from core's own template.
   *
   * @param string $corePath
   *   Path to a core template, relative to the repository root.
   *
   * @return string
   *   The `view_mode` comparison core writes, quotes normalized to single —
   *   stable9 writes `"full"` for nodes and `'full'` for terms, and the quote
   *   style is not the fact under test.
   */
  private static function coreCondition(string $corePath): string {
    $matched = preg_match(
      '/view_mode\s*!=\s*[\'"]full[\'"]/',
      self::twig($corePath),
      $found,
    );
    self::assertSame(
      1,
      $matched,
      'Core no longer writes a view_mode != full condition in ' . $corePath
      . ' — read what it does now before touching our template.',
    );

    return str_replace('"', "'", $found[0]);
  }

  /**
   * Our template asks the same question core's does.
   */
  #[DataProvider('templatePairs')]
  public function testTheTemplateUsesCoresOwnCondition(string $ours, string $core): void {
    self::root();
    self::assertStringContainsString(
      self::coreCondition($core),
      self::twig($ours),
      $ours . ' must gate its title on the same condition core does.',
    );
  }

  /**
   * The deprecated `page` variable is not read in any node or term template.
   *
   * Scoped to the templates core sets the deprecation on: core attaches
   * `deprecations['page']` only in NodeThemeHooks.php:177 and
   * TaxonomyThemeHooks.php:88, so `page` is the deprecated flag only in a node
   * or taxonomy-term template; elsewhere it is the page render array
   * (`not page.header`) and not deprecated.
   */
  public function testNoEntityTemplateStillReadsTheDeprecatedPageVariable(): void {
    $found = [];

    foreach (self::entityTemplates() as $path) {
      $source = self::twig($path);
      if (preg_match(self::PAGE_READ, $source) === 1) {
        $found[] = $path;
      }
    }

    self::assertSame(
      [],
      $found,
      "'page' is deprecated in drupal:11.3.0 and removed in drupal:13.0.0; "
      . 'use view_mode. Reading it triggers the notice from rendered output '
      . '(TwigExtension.php:753-759), so this is a defect a visitor causes.',
    );
  }

  /**
   * The search that found nothing above can find a known positive.
   *
   * An empty result and a wrong pattern look identical. The first string is
   * the forbidden code; the second is the render-array use that must not
   * match.
   */
  public function testTheSearchSeparatesTheFlagFromTheRenderArray(): void {
    self::assertSame(
      1,
      preg_match(self::PAGE_READ, '  {% if label and not page and heading %}'),
      'The pattern must match the code this test exists to forbid.',
    );
    self::assertSame(
      0,
      preg_match(self::PAGE_READ, '    show_nameplate: not page.header,'),
      'The page render array is not the deprecated flag.',
    );
  }

  /**
   * The core-location detection finds a real core, not a plausible string.
   *
   * Positive control: every other assertion reads under `coreDir()`, so a
   * wrong detection would fail them all looking like a template defect. This
   * one names it.
   */
  public function testCoreIsFoundWhereverThisCheckoutPutsIt(): void {
    self::assertDirectoryExists(
      self::root() . '/' . self::coreDir() . '/lib/Drupal',
      self::coreDir() . ' is not a Drupal core. This test derives every '
      . 'assertion from core\'s own templates, so it cannot run without one; '
      . 'the two supported layouts are core/ and vendor/drupal/core.',
    );
    self::assertFileExists(
      self::root() . '/' . self::coreNode(),
      'Core is present but ships no stable9 node template — read what it '
      . 'does now before trusting anything else in this class.',
    );
  }

  /**
   * The `{{ metadata }}` variable stays as long as core's template keeps it.
   *
   * `metadata` is deprecated in drupal:11.1.0 and removed in drupal:12.0.0
   * with no replacement (NodeThemeHooks.php:149), but all three core themes
   * still print it in 11.3.2 (stable9:77, olivero:94, starterkit_theme:88), so
   * following core means keeping it. This asserts the two files agree, and
   * goes red the day core drops the line.
   */
  public function testMetadataIsPrintedOnlyWhileCoreStillPrintsIt(): void {
    $core = str_contains(
      self::twig(self::coreNode()),
      '{{ metadata }}',
    );
    $ours = str_contains(
      self::twig('themes/apex_theme/templates/content/node.html.twig'),
      '{{ metadata }}',
    );

    self::assertSame(
      $core,
      $ours,
      $core
        ? 'Core still prints {{ metadata }}; ours must too, or we diverge.'
        : 'CORE HAS DROPPED {{ metadata }} -- drop it here too. It is '
          . 'deprecated in 11.1.0 and removed in 12.0.0, with no replacement.',
    );
  }

  /**
   * Every node and taxonomy-term template in the theme tree.
   *
   * @return list<string>
   *   Repository-relative paths, frozen trees excluded.
   */
  private static function entityTemplates(): array {
    $found = [];
    $dir = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator(self::root() . '/themes'),
    );

    foreach ($dir as $file) {
      $path = $file->getPathname();
      $name = basename($path);
      if (!str_ends_with($name, '.html.twig')
        || str_contains($path, '/solo/')
        || str_contains($path, '/stable9/')) {
        continue;
      }
      if (str_starts_with($name, 'node')
        || str_starts_with($name, 'taxonomy-term')) {
        $found[] = substr($path, strlen(self::root()) + 1);
      }
    }

    sort($found);

    return $found;
  }

  /**
   * The scan really found the templates, and not an empty list.
   *
   * A foreach over nothing passes every assertion inside it.
   */
  public function testTheEntityTemplatesWereFound(): void {
    $found = self::entityTemplates();

    self::assertContains(
      'themes/apex_theme/templates/content/node.html.twig',
      $found,
    );
    self::assertContains(
      'themes/apex_theme/templates/content/taxonomy-term.html.twig',
      $found,
    );
  }

}
