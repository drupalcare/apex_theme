<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * A partial that is included many times per page carries no `id` attribute.
 *
 * The hamburger bars partial once marked its paths `id="svg-top"` and so on,
 * and its toggle renders seven times per page, so every page shipped duplicate
 * ids: invalid HTML, `getElementById()` returns only the first, and
 * `aria-labelledby` resolves to whichever came first. Duplicate ids exist only
 * in the assembled page, so no linter sees them.
 *
 * The rule is "no id at all", not "unique ids": a partial cannot know how many
 * times it is included, and a class carries the styling just as well.
 *
 * Two copies exist on purpose, in `apex_theme` and `apex_menu` (a module
 * template cannot include a theme's partial, and the module must render its
 * toggle without the theme). This test grades both so they cannot drift.
 */
#[Group('apex_theme')]
final class RepeatedPartialIdDriftTest extends TestCase {

  /**
   * Partials that a single page may include more than once.
   *
   * @var list<string>
   */
  private const REPEATED_PARTIALS = [
    'themes/apex_theme/partials/svg/_svg-bars.html.twig',
    'modules/apex/modules/apex_menu/templates/partials/svg/_svg-bars.html.twig',
  ];

  /**
   * The repository root.
   */
  private function repoRoot(): string {
    return ApexThemePaths::requireMonorepo();
  }

  /**
   * The control: the detector finds an id when one is present.
   *
   * Otherwise "no offenders" and "the regex is wrong" read the same.
   */
  public function testTheDetectorFindsAnIdAttribute(): void {
    $this->assertSame(
      ['id="svg-top"'],
      $this->idsIn('<path id="svg-top" d="M10,10"></path><path class="x"></path>'),
      'The id detector missed a plain id attribute, so every other result in '
      . 'this class is meaningless.',
    );
  }

  /**
   * The negative control: a class-only partial is not flagged.
   */
  public function testClassOnlyPartialIsNotFlagged(): void {
    $this->assertSame([], $this->idsIn('<path class="svg-top"></path>'));
  }

  /**
   * No repeated partial carries an id attribute.
   */
  public function testRepeatedPartialsCarryNoIdAttribute(): void {
    $offenders = [];
    $checked = 0;

    foreach (self::REPEATED_PARTIALS as $relative) {
      $path = $this->repoRoot() . '/' . $relative;
      self::assertFileExists($path, sprintf(
        '%s is missing. If it moved, update this test rather than deleting '
        . 'it -- the duplicate-id defect it guards is invisible to every '
        . 'other gate.',
        $relative,
      ));
      $checked++;
      $found = $this->idsIn((string) file_get_contents($path));
      if ($found !== []) {
        $offenders[$relative] = $found;
      }
    }

    // A constant count, so PHPStan sees an assertion that cannot fail today;
    // it proves the loop visited every declared partial.
    // @phpstan-ignore staticMethod.alreadyNarrowedType
    self::assertSame(count(self::REPEATED_PARTIALS), $checked);

    $message = '';
    foreach ($offenders as $file => $ids) {
      $message .= sprintf("\n  %s: %s", $file, implode(', ', $ids));
    }

    self::assertSame([], $offenders, sprintf(
      "%d repeated partial(s) carry an id attribute:%s\n\n"
      . 'These partials render more than once per page, so an id in them is '
      . 'duplicated in the assembled document. Use a class: the styling works '
      . 'identically and a class may legally repeat.',
      count($offenders),
      $message,
    ));
  }

  /**
   * The id attributes in a fragment of markup.
   *
   * @param string $markup
   *   The markup to scan.
   *
   * @return list<string>
   *   The matched `id="..."` attributes, in document order.
   */
  private function idsIn(string $markup): array {
    preg_match_all('/\bid="[^"]*"/', $markup, $matches);

    return $matches[0];
  }

}
