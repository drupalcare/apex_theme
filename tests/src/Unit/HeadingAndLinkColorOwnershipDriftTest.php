<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * A heading owns its link, and a link owns its span.
 *
 * Two cascade losses this pins, invisible to every other gate because CSS that
 * loses a cascade fight is still valid:
 *
 * 1. A link loses its own text. `apex-variables-regions.css` gives every
 *    `span` a direct `color: var(--r-text)`, which beats inheritance at any
 *    specificity, so `<a><span>text</span></a>` paints the span as body text.
 *    Link children must inherit.
 *
 * 2. Headings must agree by level. The heading block and the link rule's
 *    exclusion must cover h1 to h6, else an `<a>` in an h4 takes `--r-link`
 *    while the same markup in an h2 takes `--r-heading`. `apex-normalize.css`
 *    sets `color: inherit` but lives in `@layer apex.reset`, below this file's
 *    `@layer apex.base`, and layer order beats specificity. Every level also
 *    needs a hover rule.
 */
#[Group('apex_theme')]
final class HeadingAndLinkColorOwnershipDriftTest extends TestCase {

  /**
   * The stylesheet that owns region color ownership.
   *
   * @return string
   *   Its contents.
   */
  private function css(): string {
    $file = ApexThemePaths::theme() . '/css/base/apex-variables-regions.css';
    self::assertFileExists($file, 'The region color stylesheet must exist.');

    return (string) file_get_contents($file);
  }

  /**
   * Every heading level owns its link and its wrapped text.
   */
  public function testHeadingsOwnTheirLinksAtEveryLevel(): void {
    $css = $this->css();

    self::assertMatchesRegularExpression(
      '/\.apex-page :is\(h1, h2, h3, h4, h5, h6\) :where\(a, span/',
      $css,
      'A heading must own a link or span it wraps, at every level. Listing '
      . 'only h1-h3 is how an <a> in an h4 came to take the link color.',
    );
  }

  /**
   * A heading's link has a hover, and it is derived from the heading.
   */
  public function testHeadingLinksHoverTowardTheHeading(): void {
    $css = $this->css();

    self::assertMatchesRegularExpression(
      '/:is\(h1, h2, h3, h4, h5, h6\) a:hover/',
      $css,
      'A heading link with no hover rule does nothing on hover, because the '
      . 'regular link hover deliberately excludes headings.',
    );
    self::assertStringContainsStringIgnoringCase(
      'color-mix(in srgb, var(--r-heading) 80%, var(--r-text))',
      $css,
      'The hover must derive from --r-heading. A --r-heading-hover key would '
      . 'be a second owner of a fact --r-heading already owns.',
    );
  }

  /**
   * A link's own text inherits the link color.
   */
  public function testLinkChildrenInheritTheLinkColor(): void {
    $css = $this->css();

    self::assertMatchesRegularExpression(
      '/\.apex-page a :where\(span, small, strong, em, b, i, time\)\s*\{\s*'
      . 'color: inherit;/',
      $css,
      'Without this, the span rule gives a link\'s text its own color and '
      . 'the link color never reaches the words a visitor actually reads.',
    );
  }

  /**
   * The regular link rule excludes all six heading levels, not three.
   */
  public function testTheLinkRuleExcludesEveryHeadingLevel(): void {
    $css = $this->css();

    self::assertStringNotContainsString(
      ':not(nav a, h1 a, h2 a, h3 a)',
      $css,
      'Excluding only h1-h3 leaves h4-h6 links taking --r-link, which is the '
      . 'inconsistency this test exists to prevent.',
    );
    self::assertStringContainsString(
      ':not(nav a, :is(h1, h2, h3, h4, h5, h6) a)',
      $css,
      'The link rule must stand down for every heading level.',
    );
  }

  /**
   * The controls: these assertions can actually fail.
   *
   * Each predicate is re-run against violating text and must reject it.
   */
  public function testTheAssertionsCanGoRed(): void {
    $broken = '.apex-page :where(a):not(nav a, h1 a, h2 a, h3 a) { color: red; }';

    // Positive control: the old, defective shape must be recognized.
    self::assertStringContainsString(':not(nav a, h1 a, h2 a, h3 a)', $broken);
    self::assertDoesNotMatchRegularExpression(
      '/\.apex-page a :where\(span, small, strong, em, b, i, time\)/',
      $broken,
      'A stylesheet with no link-child rule must not satisfy the predicate.',
    );
    self::assertDoesNotMatchRegularExpression(
      '/:is\(h1, h2, h3, h4, h5, h6\) a:hover/',
      $broken,
      'A stylesheet with no heading hover must not satisfy the predicate.',
    );

    // Negative control: the real file is read, so an empty scan cannot pass.
    $css = $this->css();
    self::assertGreaterThan(
      5000,
      strlen($css),
      'An empty or truncated read would make every assertion above vacuous.',
    );
  }

}
