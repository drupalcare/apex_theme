<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Guards the block-based composition contract.
 *
 * The parent wraps its partials in four container blocks holding sixteen
 * slot blocks; a vertical `{% extends %}` it and re-emits the slots it wants,
 * in its order, with `{{ block('slot_...') }}`. A vertical that overrides
 * `flow` and forgets `{{ block('slot_title_breadcrumb') }}` loses the page
 * title with no error and a passing Twig lint, and nothing else catches it:
 * `SubThemeContractDriftTest` reads only YAML and `SubThemeRenderTestBase`
 * proves regions, not slots that carry no region (`slot_main_container`,
 * `slot_header_nav`).
 *
 * Invariants:
 *
 * 1. The parent's roster is frozen: sixteen slots in four containers,
 *    listed by name.
 * 2. Every slot is defined inside its container. Slots defined at top level
 *    beside the container render twice (once at the definition, once from
 *    `block()`).
 * 3. An overriding vertical re-emits its container's slots exactly once each;
 *    under-emission loses a region, over-emission duplicates a band.
 *
 * This is a source test, not a render test: a rendered page cannot be asked
 * "does each slot appear once" without per-slot markers, which would change
 * the rendered HTML the refactor must keep.
 *
 * @see \Drupal\Tests\apex_theme\Unit\SubThemeContractDriftTest
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class CompositionSlotContractTest extends UnitTestCase {

  /**
   * The parent template, relative to the base theme's root.
   */
  private const PARENT_TEMPLATE = 'templates/layout/page.html.twig';

  /**
   * The same template as Twig addresses it.
   *
   * A theme's `@name` namespace points at its `templates/` directory, so the
   * `{% extends %}` path has that segment stripped. The filesystem path reads
   * the file; this one is what a vertical must have written.
   */
  private const PARENT_NAMESPACED = '@apex_theme/layout/page.html.twig';

  /**
   * The composition file a vertical owns, relative to its theme root.
   */
  private const COMPOSITION = 'partials/_composition.html.twig';

  /**
   * The frozen contract: container block => its slot blocks, in order.
   *
   * `chrome_leading` is absent: an empty extension point above the page flow,
   * so a vertical that merely inserts a band never has to touch `flow`.
   *
   * @var array<string, list<string>>
   */
  private const CONTRACT = [
    'overlays' => [
      'slot_overlay_search',
      'slot_overlay_login',
    ],
    'flow' => [
      'slot_highlight',
      'slot_nav_offcanvas',
      'slot_header_nav',
      'slot_hero',
      'slot_top_container',
      'slot_messages',
      'slot_title_breadcrumb',
      'slot_content_above',
    ],
    'main' => [
      'slot_main_container',
      'slot_content_below',
    ],
    'tail' => [
      'slot_bottom_container',
      'slot_footer_container',
      'slot_nav_footer',
      'slot_copyright',
    ],
  ];

  /**
   * The extension point that carries no slots.
   */
  private const CHROME_LEADING = 'chrome_leading';

  /**
   * Verticals whose composition still predates the contract.
   *
   * A fork not yet converted carries its own copy of the skeleton and has no
   * `extends` to check. The list is asserted, so converting a vertical fails
   * until its name is removed here; ::testEveryForkIsAccountedFor retires with
   * it.
   *
   * @var list<string>
   */
  private const UNCONVERTED = [];

  /**
   * The 12 APEX vertical sub-themes.
   *
   * The composition contract's roster, asserted equal to
   * SubThemeContractDriftTest's by ::testTheRosterMatchesTheManifestContract.
   *
   * @var list<string>
   */
  private const SUB_THEMES = [
    'apex_associations',
    'apex_corporate',
    'apex_creative',
    'apex_cultural',
    'apex_events',
    'apex_government',
    'apex_healthcare',
    'apex_nonprofit',
    'apex_publication',
    'apex_saas',
    'apex_studio',
    'apex_university',
  ];

  /**
   * The parent defines every contracted block, and nothing extra.
   *
   * One removed `{% block %}` in the parent would drop that band from all
   * thirteen themes while every vertical keeps passing its own tests.
   */
  public function testTheParentDefinesTheContractedBlocks(): void {
    $blocks = $this->blockTree($this->parentSource());

    $expected = array_merge(
      [self::CHROME_LEADING],
      array_keys(self::CONTRACT),
      ...array_values(self::CONTRACT),
    );
    sort($expected);

    $found = array_keys($blocks);
    sort($found);

    $this->assertSame(
      $expected,
      $found,
      'apex_theme/' . self::PARENT_TEMPLATE . ' defines exactly the '
      . 'contracted container and slot blocks.',
    );
  }

  /**
   * Every slot is nested inside the container that owns it, in order.
   *
   * Slots defined at top level beside their container render twice, and the
   * page still looks plausible.
   */
  public function testEverySlotIsNestedInsideItsContainer(): void {
    $blocks = $this->blockTree($this->parentSource());

    foreach (self::CONTRACT as $container => $slots) {
      $this->assertSame(
        $slots,
        $blocks[$container]['children'],
        sprintf('Block "%s" nests its slots in contract order.', $container),
      );
    }

    $this->assertSame(
      [],
      $blocks[self::CHROME_LEADING]['children'],
      'chrome_leading is an empty extension point and owns no slots.',
    );
  }

  /**
   * A converted vertical re-emits each overridden container's slots once.
   *
   * Overriding `flow` replaces the parent's emission wholesale, so a missing
   * `{{ block('slot_title_breadcrumb') }}` silently stops the title rendering
   * and a repeated one renders a band twice. A vertical may reorder and override a
   * slot's content, but not change which slots its container emits.
   *
   * @param string $theme
   *   The sub-theme machine name.
   */
  #[DataProvider('convertedVerticals')]
  public function testAnOverriddenContainerEmitsItsSlotsExactlyOnce(
    string $theme,
  ): void {
    $source = $this->compositionSource($theme);
    $this->assertStringContainsString(
      "{% extends '" . self::PARENT_NAMESPACED . "' %}",
      $source,
      sprintf('%s extends the parent page template by namespace.', $theme),
    );

    $blocks = $this->blockTree($source);
    $overridden = array_intersect(
      array_keys($blocks),
      array_keys(self::CONTRACT),
    );

    foreach ($overridden as $container) {
      $emitted = $blocks[$container]['emits'];
      sort($emitted);

      $expected = self::CONTRACT[$container];
      sort($expected);

      $this->assertSame(
        $expected,
        $emitted,
        sprintf(
          '%s overrides "%s" and re-emits its %d slots exactly once each.',
          $theme,
          $container,
          count(self::CONTRACT[$container]),
        ),
      );
    }
  }

  /**
   * A composition never calls block() on a name the parent does not define.
   *
   * A typo in `{{ block('slot_breadcrum') }}` renders nothing in Twig  cspell:disable-line
   * (no exception), so it fails like an omission but hides in a read of the
   * slot list.
   *
   * @param string $theme
   *   The sub-theme machine name.
   */
  #[DataProvider('convertedVerticals')]
  public function testEveryEmittedNameExistsInTheParent(string $theme): void {
    $known = array_merge(
      [self::CHROME_LEADING],
      array_keys(self::CONTRACT),
      ...array_values(self::CONTRACT),
    );

    $blocks = $this->blockTree($this->compositionSource($theme));
    $this->assertNotEmpty(
      $blocks,
      sprintf('%s overrides at least one block; a composition that '
        . 'overrides none has no reason to exist.', $theme),
    );

    foreach ($blocks as $block) {
      foreach ($block['emits'] as $name) {
        $this->assertContains(
          $name,
          $known,
          sprintf('%s emits a block the parent defines.', $theme),
        );
      }
    }
  }

  /**
   * Every vertical that ships a composition is converted or named here.
   *
   * The verticals are thin: most ship no composition at all, and those are
   * skipped. One that does ship it must extend the parent.
   */
  public function testEveryForkIsAccountedFor(): void {
    $converted = [];
    $unconverted = [];

    foreach (self::SUB_THEMES as $theme) {
      $path = $this->themesRoot() . '/' . $theme . '/' . self::COMPOSITION;
      if (!file_exists($path)) {
        // A thin vertical: no fork to convert.
        continue;
      }
      $extends = str_contains(
        (string) file_get_contents($path),
        "{% extends '" . self::PARENT_NAMESPACED . "'",
      );
      $extends ? $converted[] = $theme : $unconverted[] = $theme;
    }

    $expected = self::UNCONVERTED;
    sort($expected);
    sort($unconverted);

    $this->assertSame(
      $expected,
      $unconverted,
      'The un-converted list matches the forks that still copy the skeleton.',
    );
  }

  /**
   * This file's sub-theme roster agrees with the manifest contract's.
   *
   * Neither test can own the list (different contracts), so they are pinned
   * to each other.
   */
  public function testTheRosterMatchesTheManifestContract(): void {
    $reflection = new \ReflectionClass(SubThemeContractDriftTest::class);

    $this->assertSame(
      self::SUB_THEMES,
      $reflection->getConstant('SUB_THEMES'),
      'The composition roster matches the manifest contract roster.',
    );
  }

  /**
   * Supplies the verticals already on the composition contract.
   *
   * @return array<string, list<string>>
   *   Test-name keyed sets of one machine name.
   */
  public static function convertedVerticals(): array {
    $cases = [];

    $themes = ApexThemePaths::subThemesDir();
    foreach (array_diff(self::SUB_THEMES, self::UNCONVERTED) as $theme) {
      if ($themes !== NULL && file_exists($themes . '/' . $theme . '/' . self::COMPOSITION)) {
        $cases[$theme] = [$theme];
      }
    }

    // A provider cannot skip. With the verticals absent, one placeholder case
    // reaches the test body, whose first read skips with the reason.
    return $cases !== [] ? $cases : ['(sub-themes absent)' => [self::SUB_THEMES[0]]];
  }

  /**
   * Parses a Twig template into its block tree.
   *
   * Comments are stripped first: composition docblocks discuss block names in
   * prose, and matching prose invents structure.
   *
   * @param string $source
   *   The template source.
   *
   * @return array<string, array{parent: string|null, children: list<string>, emits: list<string>}>
   *   Block name mapped to its immediate parent block, the blocks defined
   *   directly inside it, and the names it renders with `block()`.
   */
  private function blockTree(string $source): array {
    $source = (string) preg_replace('/\{#.*?#\}/s', '', $source);

    $blocks = [];
    $stack = [];

    $tags = '/\{%-?\s*(block\s+(\w+)|endblock)\s*-?%\}'
      . "|block\(\s*'(\w+)'\s*\)/";
    preg_match_all($tags, $source, $matches, PREG_SET_ORDER);

    foreach ($matches as $match) {
      // A block() call inside whichever block is currently open.
      if (($match[3] ?? '') !== '') {
        if ($stack !== []) {
          $blocks[end($stack)]['emits'][] = $match[3];
        }
        continue;
      }

      if (($match[2] ?? '') === '') {
        array_pop($stack);
        continue;
      }

      $name = $match[2];
      $blocks[$name] = [
        'parent' => $stack === [] ? NULL : end($stack),
        'children' => [],
        'emits' => [],
      ];
      if ($stack !== []) {
        $blocks[end($stack)]['children'][] = $name;
      }
      $stack[] = $name;
    }

    return $blocks;
  }

  /**
   * Returns the parent page template's source.
   *
   * @return string
   *   The template source.
   */
  private function parentSource(): string {
    return (string) file_get_contents(
      ApexThemePaths::theme() . '/' . self::PARENT_TEMPLATE,
    );
  }

  /**
   * Returns a vertical's composition source; skips when it ships none.
   *
   * @param string $theme
   *   The sub-theme machine name.
   *
   * @return string
   *   The template source.
   */
  private function compositionSource(string $theme): string {
    $path = $this->themesRoot() . '/' . $theme . '/' . self::COMPOSITION;
    if (!is_file($path)) {
      // A thin vertical ships no composition partial: nothing to check.
      $this->markTestSkipped(sprintf('%s ships no %s (thin sub-theme).', $theme, self::COMPOSITION));
    }

    return (string) file_get_contents($path);
  }

  /**
   * Returns the themes directory that holds all 13 themes.
   *
   * Skips the calling test when the twelve verticals are not beside the base.
   *
   * @return string
   *   The absolute path to the themes root.
   */
  private function themesRoot(): string {
    return ApexThemePaths::requireSubThemes();
  }

}
