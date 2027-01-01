<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\FunctionalJavascript;

use Drupal\Tests\apex\FunctionalJavascript\ApexThemeWebDriverTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Covers the assistive-technology announcement made when a message is closed.
 *
 * The announcement exists only after a click and is visually hidden, so no
 * static gate or sighted live walk can see it; an announcement that never
 * fires is invisible to every instrument except this class.
 *
 * `messages.js` must announce through core's `#drupal-live-announce`, built
 * once by `Drupal.behaviors.drupalAnnounce` (core/misc/announce.js:36-43) and
 * written by `Drupal.announce()` (core/misc/announce.js:105). A second,
 * private live region is worse than redundant: a screen reader watches every
 * one, and core's 200 ms debounce concatenates simultaneous announcements,
 * which a private region cannot join.
 *
 * The contract has two load-bearing halves: core's region carries the text, and
 * no un-id'd live region appears at any point (which keeps the old hand-rolled
 * implementation from returning).
 *
 * The priority assertion compares core's region against the message it
 * describes rather than a literal, so it pins this theme's behavior (an error
 * is announced as urgently as it was shown), not core's message-type mapping.
 *
 * The fixture (ApexThemeWebDriverTestBase) reads apex_theme's dependency list
 * from its own info.yml at run time.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
#[RunTestsInSeparateProcesses]
final class MessageDismissAnnouncementTest extends ApexThemeWebDriverTestBase {

  /**
   * Matches `CONFIG.selectors.message` in js/components/messages.js.
   */
  private const MESSAGE = '[data-drupal-selector="messages"]';

  /**
   * Matches `CONFIG.selectors.closeButton`, the button the behavior injects.
   */
  private const CLOSE = '[data-drupal-selector="messages"] .messages__close';

  /**
   * Core's one live region, created by `Drupal.behaviors.drupalAnnounce`.
   *
   * The id is core's (core/misc/announce.js:38); a rename shows up here.
   */
  private const CORE_REGION = '#drupal-live-announce';

  /**
   * A live region that is NOT core's -- i.e. one somebody hand-rolled.
   *
   * A direct child of <body> carrying aria-live and no `id`. `apex_overlay_login`
   * ships a permanent visually-hidden live region, `#apex-overlay-login-live-region`,
   * identical to the old private one except that it has an `id`; without
   * `:not([id])` the selector matches it whether or not messages.js builds
   * anything.
   */
  private const PRIVATE_REGION = 'body > div[aria-live]:not([id])';

  /**
   * Closing a message announces through core's live region, and only that one.
   */
  public function testCloseAnnouncesThroughCore(): void {
    $assert = $this->assertSession();
    $page = $this->getSession()->getPage();

    // Scope the form to <main>: apex_overlay_login renders a second login form
    // into a closed overlay that comes first in document order, and an
    // unscoped findButton('Log in') picks it ("element not interactable").
    // A failed login is the cheapest way to get a real core message onto a
    // page.
    $this->drupalGet('user/login');
    $main = $page->find('css', 'main');
    $this->assertNotNull($main, 'The page has a main region to scope to.');
    $main->fillField('name', 'nobody-' . $this->randomMachineName());
    $main->fillField('pass', $this->randomMachineName());
    $main->findButton('Log in')->press();

    // The close button exists only because messages.js injected it.
    $this->assertNotNull(
      $assert->waitForElementVisible('css', self::MESSAGE),
      'A message rendered on the failed-login page.',
    );
    $close = $assert->waitForElementVisible('css', self::CLOSE);
    $this->assertNotNull($close, 'messages.js injected its close button.');

    // The urgency the announcement must mirror, read off the live message.
    $message = $page->find('css', self::MESSAGE);
    $this->assertNotNull($message);
    $expectedPriority =
      $message->getAttribute('aria-live') === 'assertive' ? 'assertive' : 'polite';

    // Core's region must exist before the click, else "no text yet" is
    // indistinguishable from "no region".
    $this->assertNotNull(
      $page->find('css', self::CORE_REGION),
      'Core built its live region, so the dependency on core/drupal.announce '
      . 'is actually being loaded on this page.',
    );

    // Negative control one: core's region is empty before the click.
    $this->assertSame(
      '',
      trim($this->coreAnnouncementText()),
      'Nothing has been announced yet; without this the post-click assertion '
      . 'could pass on text some other behavior put there at page load.',
    );

    // Negative control two: no hand-rolled live region exists yet either.
    $this->assertCount(
      0,
      $page->findAll('css', self::PRIVATE_REGION),
      'No un-id\'d live region exists before the click.',
    );

    $close->press();

    // Positive half: core's region carries the text. Core debounces 200 ms
    // (core/misc/announce.js:113-115), so this waits.
    $this->assertJsCondition(
      'document.querySelector(' . json_encode(self::CORE_REGION) . ')'
      . '.textContent.trim() === "Message closed"',
      5000,
      'Closing the message announced "Message closed" through core\'s live '
      . 'region.',
    );

    $region = $page->find('css', self::CORE_REGION);
    $this->assertNotNull($region);
    $this->assertSame(
      $expectedPriority,
      (string) $region->getAttribute('aria-live'),
      'The announcement is as urgent as the message it describes.',
    );

    // Negative half: closing a message must not add a live region of its
    // own. The old implementation removed its region after 1000 ms, so this is
    // checked immediately and again past that window.
    $this->assertCount(
      0,
      $page->findAll('css', self::PRIVATE_REGION),
      'Closing the message did not hand-roll a second live region.',
    );
    $this->assertJsCondition('true', 1500);
    $this->assertCount(
      0,
      $page->findAll('css', self::PRIVATE_REGION),
      'Still no hand-rolled live region once the old 1000 ms removal window '
      . 'has passed -- so this is not merely catching one that was cleaned up.',
    );
  }

  /**
   * A message inside a form keeps its close button after an Ajax call.
   *
   * Core detaches a form's behaviors with the trigger "serialize" before every
   * Ajax request and attaches them again after it (Drupal.Ajax
   * beforeSerialize() and success() in core/misc/ajax.js). The message stays on
   * the page all along, so its close button has to as well.
   */
  public function testCloseButtonSurvivesFormAjax(): void {
    $this->drupalGet('user/login');
    $main = $this->getSession()->getPage()->find('css', 'main');
    $this->assertNotNull($main, 'The page has a main region to scope to.');
    $main->fillField('name', 'nobody-' . $this->randomMachineName());
    $main->fillField('pass', $this->randomMachineName());
    $main->findButton('Log in')->press();
    $this->assertNotNull($this->assertSession()->waitForElementVisible('css', self::CLOSE));

    // Put the message inside the form, then do what core's Ajax does to it.
    $count = 'document.querySelectorAll(' . json_encode('main form ' . self::CLOSE) . ').length';
    $this->getSession()->executeScript(
      'document.querySelector("main form").prepend(document.querySelector(' . json_encode(self::MESSAGE) . '));'
    );
    $this->assertSame(1, (int) $this->getSession()->evaluateScript($count), 'Control: the message in the form has its close button.');
    $this->getSession()->executeScript(
      'const form = document.querySelector("main form");'
      . 'Drupal.detachBehaviors(form, drupalSettings, "serialize");'
      . 'Drupal.attachBehaviors(form, drupalSettings);'
    );
    $this->assertSame(1, (int) $this->getSession()->evaluateScript($count), 'The close button is still there after the Ajax call.');
  }

  /**
   * Reads core's live region as text.
   *
   * Reads textContent, not getText(): WebDriver returns only rendered text and
   * core's region is `visually-hidden`. Mink wraps evaluateScript's argument as
   * an expression, so a statement body is a JavaScriptError.
   *
   * @return string
   *   The region's text, or '' when the region is absent.
   */
  private function coreAnnouncementText(): string {
    return (string) $this->getSession()->evaluateScript(
      '(document.querySelector(' . json_encode(self::CORE_REGION) . ') || {})'
      . '.textContent || ""'
    );
  }

}
