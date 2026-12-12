<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * A region partial is a layout container, never a live region.
 *
 * `status-messages.html.twig` gives every message its own `role`,
 * `aria-live`, `aria-atomic` and `aria-relevant`, so wrapping the messages
 * region in `role="status" aria-live="polite"` nests an error (`assertive`)
 * inside a polite region, delivering the wrong urgency, and adds a live region
 * that arrives pre-populated inside `{% if page.messages %}`, which screen
 * readers handle unreliably.
 *
 * The rule covers the whole directory: the same shape occurred in
 * `_breadcrumb.html.twig` (a `<nav>` around the block's own `<nav>`) and the
 * `_nav-*` wrappers. A region wrapper labels whatever is dropped into it; the
 * block carries its own semantics. Core agrees: its `status-messages.html.twig`
 * uses a bare `<div data-drupal-messages>` and Olivero has no `aria-live`.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class RegionWrapperIsNotALiveRegionDriftTest extends UnitTestCase {

  /**
   * Live-region markup: the attribute, or a role that implies one.
   */
  private const LIVE_REGION = '/aria-live|role="(status|alert)"/';

  /**
   * The theme root, derived rather than hardcoded.
   */
  private static function themeRoot(): string {
    return ApexThemePaths::theme();
  }

  /**
   * Reads a Twig file with its comments stripped.
   *
   * `_messages.html.twig` carries a comment explaining why the region must not
   * be a live region, which contains `aria-live` and `role="status"`; a naive
   * grep would flag the file that records the fix.
   *
   * @param string $path
   *   Absolute path to the Twig file.
   *
   * @return string
   *   The file's markup, with every `{# ... #}` block removed.
   */
  private static function markupOf(string $path): string {
    return (string) preg_replace('/\{#.*?#\}/s', '', (string) file_get_contents($path));
  }

  /**
   * No region partial declares a live region in its markup.
   */
  public function testNoRegionPartialIsLiveRegion(): void {
    $partials = glob(self::themeRoot() . '/partials/*.html.twig') ?: [];
    self::assertNotEmpty(
      $partials,
      'Found no region partials at all -- the path is wrong and this test '
      . 'would otherwise pass by reading nothing.',
    );

    $offenders = [];
    foreach ($partials as $partial) {
      if (preg_match(self::LIVE_REGION, self::markupOf($partial)) === 1) {
        $offenders[] = basename($partial);
      }
    }

    self::assertSame(
      [],
      $offenders,
      'A region partial declares a live region. The wrapper is a layout '
      . 'container; the BLOCK inside it owns its own semantics, and doubling '
      . 'them announces one change twice at two urgencies. Offenders: '
      . implode(', ', $offenders),
    );
  }

  /**
   * POSITIVE CONTROL: the scan can find a live region it is meant to find.
   *
   * A broken pattern, wrong path or over-eager comment stripper would
   * otherwise look like a clean theme. `status-messages.html.twig` owns the
   * announcement, so it is a guaranteed positive.
   */
  public function testTheScanFindsTheLiveRegionThatIsSupposedToExist(): void {
    $owner = self::themeRoot() . '/templates/misc/status-messages.html.twig';
    self::assertFileExists($owner);

    self::assertMatchesRegularExpression(
      self::LIVE_REGION,
      self::markupOf($owner),
      'The message template must still carry the announcement. If this fails, '
      . 'either the semantics were removed from the place they belong, or the '
      . 'scan above is broken and its green means nothing.',
    );
  }

}
