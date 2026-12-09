<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every SDC a vertical ships is rendered, or is recorded as not being.
 *
 * A component that ships is rendered, or it is a deliberate decision
 * (`apex_studio/templates/layout/page.html.twig` records the reasoning for its
 * unwired header). Unwired components are how duplicates of
 * `paragraphs_bundles`, the VVJ formats and core accumulate: nothing renders
 * them, so nothing contradicts them.
 *
 * A ratchet, not an exemption: the twelve below are today's measured state. A
 * new unwired component fails immediately; wiring or deleting one of the
 * twelve also fails until its line is deleted here, so the roster only shrinks
 * by a deliberate edit.
 *
 * Wired means rendered, and a comment is not wiring: Twig comments are
 * stripped and a real `include()` / `embed()` / `theme:component` reference is
 * required.
 *
 * @see \Drupal\Tests\apex_theme\Unit\SuiteCapabilityDriftTest
 */
#[Group('apex_theme')]
final class ComponentIsWiredDriftTest extends TestCase {

  /**
   * Components that ship without the theme rendering them.
   *
   * Each is a pending decision (wire it, remove it, or declare it
   * builder-placeable), not a permission to add another.
   *
   * @var array<string, string>
   */
  private const UNWIRED = [
    'apex_associations/apex-associations-credential-badge' => 'pending decision',
    'apex_creative/apex-creative-credits-block' => 'pending decision',
    'apex_events/apex-events-agenda-day' => 'pending decision',
    'apex_events/apex-events-countdown' => 'pending decision',
    'apex_healthcare/apex-healthcare-appointment-widget' => 'pending decision',
    'apex_nonprofit/apex-nonprofit-impact-meter' => 'pending decision',
    'apex_nonprofit/apex-nonprofit-recurring-giving' => 'pending decision',
    'apex_publication/apex-publication-byline' => 'pending decision',
    'apex_saas/apex-saas-code-block' => 'pending decision',
    'apex_saas/apex-saas-pricing-table' => 'pending decision',
    'apex_studio/apex-studio-site-header' => 'duplicates parent chrome; page.html.twig explains',
    'apex_university/apex-university-credit-badge' => 'pending decision',
  ];

  /**
   * The themes directory.
   */
  private static function themesRoot(): string {
    return dirname(__DIR__, 4);
  }

  /**
   * Every shipped component, as `theme/component`.
   *
   * @return list<string>
   *   Component identifiers.
   */
  private static function components(): array {
    $found = [];
    $root = self::themesRoot();
    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
    );

    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo
        || !str_ends_with($file->getFilename(), '.component.yml')) {
        continue;
      }
      $rel = substr($file->getPathname(), strlen($root) + 1);
      $theme = explode('/', $rel)[0];
      $name = substr($file->getFilename(), 0, -strlen('.component.yml'));
      $found[] = $theme . '/' . $name;
    }

    sort($found);

    return $found;
  }

  /**
   * Whether anything in the theme actually renders the component.
   *
   * @param string $theme
   *   Theme machine name.
   * @param string $name
   *   Component name.
   *
   * @return bool
   *   TRUE when a real render call exists outside the component's own folder.
   */
  private static function isWired(string $theme, string $name): bool {
    $dir = self::themesRoot() . '/' . $theme;

    if (!is_dir($dir)) {
      return FALSE;
    }

    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
    );

    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo) {
        continue;
      }
      $path = $file->getPathname();
      if (str_contains($path, '/components/')
        || !in_array($file->getExtension(), ['twig', 'theme', 'php'], TRUE)) {
        continue;
      }

      // A comment is not wiring. Strip Twig and C-style comments first.
      $source = (string) file_get_contents($path);
      $source = (string) preg_replace('/\{#.*?#\}/s', '', $source);
      $source = (string) preg_replace('#/\*.*?\*/#s', '', $source);

      $quoted = preg_quote($name, '/');
      if (preg_match('/(include|embed)\s*\(\s*[\'"][^\'"]*' . $quoted . '/', $source) === 1
        || preg_match('/' . preg_quote($theme, '/') . ':' . $quoted . '/', $source) === 1) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * The scan finds components at all, and finds a known-wired one.
   *
   * An empty scan also reports "no new unwired component".
   */
  public function testTheScannerWorksInBothDirections(): void {
    $components = self::components();

    $this->assertGreaterThanOrEqual(12, count($components), sprintf(
      'Only %d SDC component(s) were found across the themes and there are '
      . 'fifteen. The scan is aimed wrong, so a clean result describes this '
      . 'test rather than the tree.',
      count($components),
    ));

    // A known positive: this one is rendered from `_masthead.html.twig`.
    $this->assertTrue(
      self::isWired('apex_publication', 'apex-publication-masthead'),
      'apex-publication-masthead is rendered by _masthead.html.twig, so a '
      . 'wiring check that cannot see it cannot see any wiring.',
    );

    // A known negative: nothing renders a component that does not exist.
    $this->assertFalse(self::isWired('apex_publication', 'apex-not-a-component'));
  }

  /**
   * No component ships unwired unless it is on the recorded roster.
   */
  public function testNoNewComponentShipsUnwired(): void {
    $unexpected = [];

    foreach (self::components() as $id) {
      [$theme, $name] = explode('/', $id, 2);
      if (!self::isWired($theme, $name) && !isset(self::UNWIRED[$id])) {
        $unexpected[] = $id;
      }
    }

    $this->assertSame([], $unexpected, sprintf(
      "%d SDC component(s) ship without the theme rendering them:\n  %s\n\n"
      . 'A sub-theme provides styling, not UI patterns (rule 30). Twelve '
      . 'verticals once shipped 60 components of which 45 duplicated the '
      . 'suite, and unwired components are how that accumulated: nothing '
      . 'renders them, so nothing contradicts them. Wire it, delete it, or '
      . 'add it to self::UNWIRED with the reason it is a deliberate decision.',
      count($unexpected),
      implode("\n  ", $unexpected),
    ));
  }

  /**
   * The roster does not outlive what it describes.
   *
   * A component since wired or deleted must leave the list.
   */
  public function testTheRosterHasNoStaleEntries(): void {
    $shipped = self::components();
    $stale = [];

    foreach (array_keys(self::UNWIRED) as $id) {
      [$theme, $name] = explode('/', $id, 2);
      if (!in_array($id, $shipped, TRUE)) {
        $stale[] = $id . ' (no longer ships)';
      }
      elseif (self::isWired($theme, $name)) {
        $stale[] = $id . ' (now wired)';
      }
    }

    $this->assertSame([], $stale, sprintf(
      "%d roster entr(y/ies) no longer describe the tree:\n  %s\n\n"
      . 'Remove them. A roster that is not maintained stops being a ratchet '
      . 'and becomes a list nobody reads.',
      count($stale),
      implode("\n  ", $stale),
    ));
  }

}
