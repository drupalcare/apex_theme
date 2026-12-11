<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Stops the theme tree re-implementing what the APEX suite already ships.
 *
 * The enforcement half of the reuse rule. Every other gate measures the tree
 * against itself (well-formed, matches the contract); none asks "does this
 * already exist elsewhere in the project?", and duplicated code is correct,
 * passes review and multiplies the places a bug must be fixed.
 *
 * Two directions:
 *
 * 1. The inventory cannot rot. `APEX-SUITE-CAPABILITIES.md` is read before
 *    building a UI pattern, and a stale one answers "nothing provides that"
 *    with authority, so its lists are compared with the modules on disk both
 *    ways.
 * 2. No component escapes a verdict. Every sub-theme component must appear in
 *    COMPONENT_VERDICTS; a new one turns this red until its author records
 *    what the suite was checked against.
 *
 * The verdicts are seeded from an audit so the test is green on arrival. The
 * DUPLICATE and LIKELY rows are a work list, not an approval; delete-versus-
 * wrap is undecided.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class SuiteCapabilityDriftTest extends UnitTestCase {

  /**
   * The inventory page every lead must read before building a UI pattern.
   */
  private const INVENTORY = 'docs/architecture/APEX-SUITE-CAPABILITIES.md';

  /**
   * Verdict for every sub-theme SDC component.
   *
   * Format: `DUPLICATE:<target>`, `LIKELY:<target>` or `UNIQUE`.
   *
   * A `<target>` is a `paragraphs_bundles` bundle with its
   * `paragraph_bundle_` prefix dropped, a VVJ module machine name, or
   * `core` where Drupal itself supplies the mechanism (a field template, a
   * block, a View with exposed filters). Alternates are noted in comments
   * where a pattern has both a PB and a VVJ answer.
   *
   * @var array<string, string>
   */
  private const COMPONENT_VERDICTS = [
    // Associations. Chapter strip is a stat/logo row.
    'apex-associations-credential-badge' => 'UNIQUE',
    // Corporate. Both strips are stat rows.
    // Creative. Case-study hero: also vvjh as a Views listing.
    'apex-creative-credits-block' => 'UNIQUE',
    // Cultural. Virtual tour: also vvjl.
    // Events. Countdown and day-grouped agenda have no suite equivalent.
    'apex-events-agenda-day' => 'UNIQUE',
    'apex-events-countdown' => 'UNIQUE',
    // Government. Task finder is a View with exposed filters.
    'apex-government-task-finder' => 'LIKELY:core',
    // Healthcare. Service finder is a View with exposed filters.
    'apex-healthcare-appointment-widget' => 'LIKELY:webform',
    'apex-healthcare-service-finder' => 'LIKELY:core',
    // Nonprofit. Impact meter computes progress against a goal.
    'apex-nonprofit-impact-meter' => 'UNIQUE',
    'apex-nonprofit-recurring-giving' => 'UNIQUE',
    // Publication. Byline is a field template; masthead is block chrome.
    'apex-publication-byline' => 'LIKELY:core',
    'apex-publication-masthead' => 'LIKELY:core',
    // SaaS. Pricing table is a grid of cards.
    'apex-saas-code-block' => 'UNIQUE',
    'apex-saas-pricing-table' => 'LIKELY:grid',
    // Studio. Its own page.html.twig says site-header duplicates chrome.
    'apex-studio-site-header' => 'LIKELY:core',
    // University.
    'apex-university-credit-badge' => 'UNIQUE',
  ];

  /**
   * The inventory doc lists exactly the PB bundles that exist on disk.
   */
  public function testInventoryMatchesParagraphsBundlesOnDisk(): void {
    $onDisk = $this->bundlesOnDisk();
    $this->assertNotEmpty(
      $onDisk,
      'No paragraphs_bundles modules found. This test asserts rather than '
      . 'skips: a capability gate that disables itself when it cannot see '
      . 'the suite is exactly the silent-green failure it exists to stop.',
    );

    $documented = $this->tokensInInventory('/paragraph_bundle_[a-z0-9_]+/');

    $this->assertSame(
      $onDisk,
      $documented,
      'docs/architecture/APEX-SUITE-CAPABILITIES.md disagrees with the '
      . 'paragraphs_bundles modules on disk. A stale inventory is worse '
      . 'than none: it answers "nothing provides that" with authority, '
      . 'which is how 45 duplicate components got built.',
    );
  }

  /**
   * The inventory doc lists exactly the VVJ modules that exist on disk.
   */
  public function testInventoryMatchesVvjModulesOnDisk(): void {
    $onDisk = $this->vvjOnDisk();
    $this->assertNotEmpty($onDisk, 'No VVJ modules found.');

    $documented = $this->tokensInInventory('/\bvvj(?:_core|[a-z])\b/');

    $this->assertSame(
      $onDisk,
      $documented,
      'APEX-SUITE-CAPABILITIES.md disagrees with the VVJ modules on disk.',
    );
  }

  /**
   * Every sub-theme component carries a recorded reuse verdict.
   *
   * A new component turns this red until its author records what the suite
   * was checked against.
   */
  public function testEveryComponentHasReuseVerdict(): void {
    $onDisk = $this->componentsOnDisk();
    $recorded = array_keys(self::COMPONENT_VERDICTS);
    sort($recorded);

    $undeclared = array_diff($onDisk, $recorded);
    $this->assertSame(
      [],
      array_values($undeclared),
      'These components have no reuse verdict. Before adding one, read '
      . self::INVENTORY . ' and confirm no paragraphs_bundles bundle, VVJ '
      . 'format or Drupal core feature already renders the pattern '
      . '(CLAUDE.md rule 30). Then record the verdict here.',
    );

    $stale = array_diff($recorded, $onDisk);
    $this->assertSame(
      [],
      array_values($stale),
      'These verdicts name components that no longer exist — delete them.',
    );
  }

  /**
   * Every DUPLICATE / LIKELY verdict names a capability that really exists.
   *
   * Guards the audit: a verdict pointing at a renamed or removed bundle would
   * read as settled while being wrong.
   *
   * @param string $component
   *   The component machine name.
   * @param string $verdict
   *   Its recorded verdict.
   */
  #[DataProvider('verdictProvider')]
  public function testVerdictTargetsExist(
    string $component,
    string $verdict,
  ): void {
    if ($verdict === 'UNIQUE') {
      $this->addToAssertionCount(1);
      return;
    }

    [$kind, $target] = explode(':', $verdict, 2);
    $this->assertContains(
      $kind,
      ['DUPLICATE', 'LIKELY'],
      $component . ' has an unknown verdict kind: ' . $kind,
    );

    if ($target === 'core') {
      $this->addToAssertionCount(1);
      return;
    }

    $known = array_merge(
      $this->bundlesOnDisk(),
      $this->vvjOnDisk(),
    );

    $this->assertContains(
      in_array($target, $this->vvjOnDisk(), TRUE)
        ? $target
        : 'paragraph_bundle_' . $target,
      $known,
      $component . ' claims ' . $target . ' provides its pattern, but no '
      . 'such bundle or VVJ module exists.',
    );
  }

  /**
   * Supplies every recorded verdict.
   *
   * @return list<array{string, string}>
   *   Component name and verdict pairs.
   */
  public static function verdictProvider(): array {
    $rows = [];
    foreach (self::COMPONENT_VERDICTS as $component => $verdict) {
      $rows[] = [$component, $verdict];
    }
    return $rows;
  }

  /**
   * The paragraphs_bundles sub-modules present on disk.
   *
   * The suite is consumed as published contrib, required in `composer.json`
   * and installed by composer/installers at `modules/contrib/{$name}`. The
   * gate asserts rather than skips: it has to be able to see the suite it
   * grades.
   *
   * @return list<string>
   *   Sorted machine names.
   */
  private function bundlesOnDisk(): array {
    $glob = $this->repoRoot()
      . '/modules/contrib/paragraphs_bundles/modules/paragraph_bundle_*';

    return $this->dirNames($glob);
  }

  /**
   * The VVJ modules present on disk.
   *
   * Published contrib, at `modules/contrib/`.
   *
   * @return list<string>
   *   Sorted machine names.
   */
  private function vvjOnDisk(): array {
    return $this->dirNames($this->repoRoot() . '/modules/contrib/vvj*');
  }

  /**
   * The SDC components shipped by the vertical sub-themes.
   *
   * @return list<string>
   *   Sorted component machine names.
   */
  private function componentsOnDisk(): array {
    $names = [];
    $themes = glob($this->repoRoot() . '/themes/apex_*', GLOB_ONLYDIR) ?: [];
    foreach ($themes as $theme) {
      foreach (glob($theme . '/components/*', GLOB_ONLYDIR) ?: [] as $dir) {
        $names[] = basename($dir);
      }
    }
    sort($names);

    return $names;
  }

  /**
   * Directory basenames matching a glob.
   *
   * @param string $glob
   *   The glob pattern.
   *
   * @return list<string>
   *   Sorted basenames.
   */
  private function dirNames(string $glob): array {
    $names = [];
    foreach (glob($glob, GLOB_ONLYDIR) ?: [] as $dir) {
      $names[] = basename($dir);
    }
    sort($names);

    return $names;
  }

  /**
   * Unique tokens matching a pattern in the inventory doc.
   *
   * @param string $pattern
   *   A PCRE pattern.
   *
   * @return list<string>
   *   Sorted unique matches.
   */
  private function tokensInInventory(string $pattern): array {
    $path = $this->repoRoot() . '/' . self::INVENTORY;
    $this->assertFileExists(
      $path,
      'The suite capability inventory is missing. CLAUDE.md rule 30 '
      . 'requires every lead to read it before building a UI pattern.',
    );

    $body = (string) file_get_contents($path);
    preg_match_all($pattern, $body, $matches);

    $tokens = array_values(array_unique($matches[0]));
    sort($tokens);

    return $tokens;
  }

  /**
   * The repository root.
   *
   * @return string
   *   Absolute path.
   */
  private function repoRoot(): string {
    return ApexThemePaths::requireMonorepo();
  }

}
