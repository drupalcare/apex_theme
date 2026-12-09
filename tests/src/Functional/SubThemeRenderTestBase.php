<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Functional;

use Drupal\Tests\apex\Functional\ApexThemeBrowserTestBase;

/**
 * The BEHAVIORAL half of the APEX sub-theme contract, asserted by rendering.
 *
 * SubThemeContractDriftTest freezes what a sub-theme declares but reads only
 * YAML, so it cannot know whether that survives to the page. Verticals own
 * their page order (partials/_composition.html.twig), so the guarantee is by
 * behavior: a fork that stops printing `page.sidebar_second` silently swallows
 * every block placed in it.
 *
 * This class asserts what a fork may not change, and nothing about page order:
 *
 * - the sub-theme installs on its apex_theme base and returns a page;
 * - `#apex-page` carries `apex-page` plus the vertical's identity class;
 * - every declared region is reachable (a placed block reaches the response),
 *   except `hidden`, which must not render;
 * - exactly one banner, one main and one contentinfo landmark (a second
 *   `role="banner"` and `<nav>` once shipped in a masthead);
 * - the skip-link target survives inside the main landmark.
 *
 * The region list is read from the theme's manifest (apex_theme.info.yml owns
 * it). Subclasses supply only the machine name; the identity class derives
 * from it.
 *
 * @see \Drupal\Tests\apex_theme\Unit\SubThemeContractDriftTest
 * @see docs/architecture/sub-theme-contract.md
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
abstract class SubThemeRenderTestBase extends ApexThemeBrowserTestBase {

  /**
   * The sub-theme under test. Subclasses MUST override this.
   */
  protected const SUB_THEME = '';

  /**
   * The one region that is declared but must never render.
   *
   * `hidden` is where the block UI parks a placed-but-not-displayed block;
   * printing it would resurrect blocks taken off the page.
   */
  protected const HIDDEN_REGION = 'hidden';

  /**
   * Prefix for the probe blocks this test places, one per region.
   */
  private const PROBE_PREFIX = 'apexprobe_';

  /**
   * {@inheritdoc}
   *
   * Only what this test needs beyond the theme's stack: `block`, because it
   * places blocks. The apex_theme dependency set is not listed;
   * ::setUp() installs it from
   * `ApexThemeInstallTrait::apexThemeModuleDependencies()`, which reads
   * `apex_theme.info.yml`, its one owner.
   *
   * @var list<string>
   */
  protected static $modules = ['block'];

  /**
   * A path that is guaranteed NOT to be the front page.
   *
   * The testing profile points page.front at /user/login, and apex_theme
   * suppresses the title and breadcrumb regions on the front page, so region
   * coverage has to be measured on an interior page.
   */
  private string $interiorPath = '';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->assertNotSame(
      '',
      static::SUB_THEME,
      'A subclass must declare the sub-theme it covers.',
    );

    // The parent already installed the module stack and made apex_theme the
    // default; switch to the sub-theme and bring in its config/optional
    // block placements.
    $this->container->get('theme_installer')->install([static::SUB_THEME]);
    $this->config('system.theme')->set('default', static::SUB_THEME)->save();
    $this->rebuildAll();

    $account = $this->drupalCreateUser();
    $this->drupalLogin($account);
    $this->interiorPath = 'user/' . $account->id();
  }

  /**
   * The sub-theme is the active theme and stamps its own identity class.
   *
   * `apex-page` alone is also true of the base theme; the
   * `apex-page--<vertical>` modifier is what each vertical's CSS hangs off.
   */
  public function testRendersWithItsOwnIdentityClass(): void {
    $this->drupalGet($this->interiorPath);
    $this->assertSession()->statusCodeEquals(200);

    $classes = $this->apexPageClasses();
    $this->assertContains('apex-page', $classes);
    $this->assertContains($this->identityClass(), $classes);
  }

  /**
   * The front page renders and adds the front-specific identity class.
   *
   * The front page is the composition a fork is most likely to break. Run
   * anonymously, since the testing profile's front page is /user/login.
   */
  public function testFrontPageRendersWithTheFrontIdentityClass(): void {
    $this->drupalLogout();
    $this->drupalGet('');
    $this->assertSession()->statusCodeEquals(200);

    $classes = $this->apexPageClasses();
    $this->assertContains($this->identityClass(), $classes);
    $this->assertContains($this->identityClass() . '-front', $classes);
  }

  /**
   * Every declared region is reachable, and `hidden` is not.
   *
   * Places one probe block per declared region and requires each in the
   * response; a fork that forgets to print a region silently swallows its
   * blocks.
   */
  public function testEveryDeclaredRegionIsReachable(): void {
    $regions = $this->declaredRegions();
    $this->assertNotEmpty($regions, 'The sub-theme declares regions.');
    $this->assertArrayHasKey(
      static::HIDDEN_REGION,
      $regions,
      'The contract keeps a hidden region for un-displayed blocks.',
    );

    foreach (array_keys($regions) as $region) {
      $this->drupalPlaceBlock('system_powered_by_block', [
        'theme' => static::SUB_THEME,
        'region' => $region,
        'id' => self::PROBE_PREFIX . $region,
        'label' => 'APEX region probe ' . $region,
      ]);
    }

    $this->drupalGet($this->interiorPath);
    $assert = $this->assertSession();

    foreach (array_keys($regions) as $region) {
      if ($region === static::HIDDEN_REGION) {
        $assert->elementNotExists('css', $this->probeSelector($region));
        continue;
      }
      $assert->elementExists('css', $this->probeSelector($region));
    }
  }

  /**
   * The page has exactly one banner, one main and one contentinfo landmark.
   *
   * Chrome composed above apex_theme's header risks a second `role="banner"`,
   * which gives assistive technology two answers.
   */
  public function testLandmarksAreUnique(): void {
    // The header and copyright regions need content for their landmarks to
    // exist; do not depend on the optional config placing blocks there.
    $this->drupalPlaceBlock('system_powered_by_block', [
      'theme' => static::SUB_THEME,
      'region' => 'header',
      'id' => self::PROBE_PREFIX . 'header',
    ]);
    $this->drupalPlaceBlock('system_powered_by_block', [
      'theme' => static::SUB_THEME,
      'region' => 'copyright',
      'id' => self::PROBE_PREFIX . 'copyright',
    ]);

    $this->drupalGet($this->interiorPath);
    $page = $this->getSession()->getPage();

    foreach (['banner', 'main', 'contentinfo'] as $role) {
      $this->assertCount(
        1,
        $page->findAll('css', '[role="' . $role . '"]'),
        'Exactly one ' . $role . ' landmark on the page.',
      );
    }
  }

  /**
   * The skip-link target survives, inside the main landmark.
   *
   * The apex_a11y module ships skip links on by default (ApexA11yDefaults:
   * a11y__skip_main_on => TRUE) and apex_theme's html.html.twig emits the link
   * itself; a fork owns the composition that has to keep the anchor reachable.
   */
  public function testSkipLinkTargetIsInsideTheMainLandmark(): void {
    $this->drupalGet($this->interiorPath);
    $this->assertSession()->elementExists(
      'css',
      '[role="main"] a#main-content',
    );
  }

  /**
   * Returns the classes on the `#apex-page` wrapper.
   *
   * @return list<string>
   *   The class list, empty strings removed.
   */
  protected function apexPageClasses(): array {
    $wrapper = $this->assertSession()->elementExists('css', 'div#apex-page');
    $classes = preg_split('/\s+/', (string) $wrapper->getAttribute('class'));

    return array_values(array_filter($classes ?: []));
  }

  /**
   * Returns the identity class the sub-theme must stamp on `#apex-page`.
   *
   * Derived: `apex-page--<vertical>`, the machine name minus `apex_`.
   *
   * @return string
   *   The BEM modifier class.
   */
  protected function identityClass(): string {
    return 'apex-page--' . substr(static::SUB_THEME, strlen('apex_'));
  }

  /**
   * Returns the regions the sub-theme declares, from its own manifest.
   *
   * @return array<string, string>
   *   Region machine names mapped to their labels, in declaration order.
   */
  protected function declaredRegions(): array {
    $info = $this->container->get('extension.list.theme')
      ->getExtensionInfo(static::SUB_THEME);

    return is_array($info['regions'] ?? NULL) ? $info['regions'] : [];
  }

  /**
   * Returns the CSS selector for a region's probe block.
   *
   * Core wraps every block in an id of `block-<entity id>` with underscores
   * converted to dashes (BlockHooks::preprocessBlock()), so the selector is
   * theme-independent as long as the block template prints `attributes`.
   *
   * @param string $region
   *   The region machine name.
   *
   * @return string
   *   The CSS selector.
   */
  protected function probeSelector(string $region): string {
    $id = str_replace('_', '-', self::PROBE_PREFIX . $region);

    return '#block-' . $id;
  }

  /**
   * Asserts one string appears before another in the rendered response.
   *
   * Source order is the only observable form of "this band is above that one"
   * in a Functional test (no layout engine). It lives here, not in the nine
   * subclasses that use it, so the measurement has one owner.
   *
   * @param string $first
   *   The needle expected to appear first.
   * @param string $second
   *   The needle expected to appear after it.
   * @param string $message
   *   Assertion message.
   */
  protected function assertPrecedes(
    string $first,
    string $second,
    string $message,
  ): void {
    $html = $this->getSession()->getPage()->getContent();

    $first_at = strpos($html, $first);
    $second_at = strpos($html, $second);

    $this->assertNotFalse($first_at, sprintf('"%s" is present.', $first));
    $this->assertNotFalse($second_at, sprintf('"%s" is present.', $second));
    $this->assertLessThan($second_at, $first_at, $message);
  }

}
