<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * A partial's documented `width__*` variables are the ones it actually reads.
 *
 * Partials once documented per-child `width__*_fullwidth_on` variables they
 * never read and omitted the two container variables they do read; the
 * templates' code and `apex_width`'s schema agree exactly (14 used, 14
 * declared). `_top-container.html.twig` is the in-tree precedent.
 *
 * The design the code follows: full-width and gap-off are container decisions
 * (a column cannot break out of a grid its parent constrains), so `apex_width`
 * publishes them once at the container, while padding-off is per child because
 * each column owns its inset.
 *
 * A docblock listing variables a template does not read is invisible to every
 * other gate, and the next reader takes it as the contract.
 */
#[Group('apex_theme')]
final class PartialWidthVariableDocDriftTest extends TestCase {

  /**
   * Every partial documents exactly the width variables it reads.
   */
  public function testDocumentedWidthVariablesMatchUsedOnes(): void {
    $partials = glob($this->partialsRoot() . '/*.html.twig');
    self::assertNotEmpty($partials, 'No partials found — the path is wrong.');

    $withWidth = 0;
    $problems = [];
    foreach ($partials as $file) {
      [$documented, $used] = $this->widthVariables($file);
      if ($documented === [] && $used === []) {
        continue;
      }
      $withWidth++;
      $name = basename($file);
      foreach (array_diff($documented, $used) as $variable) {
        $problems[] = $name . ': documents ' . $variable . ' but never reads it';
      }
      foreach (array_diff($used, $documented) as $variable) {
        $problems[] = $name . ': reads ' . $variable . ' but does not document it';
      }
    }

    // Anti-vacuous guard: a scan finding no width variables looks like a
    // clean tree.
    self::assertGreaterThanOrEqual(
      10,
      $withWidth,
      'Only ' . $withWidth . ' partial(s) mention a width__ variable. The scan '
      . 'is probably broken, and a broken scan reports success.',
    );

    self::assertSame([], $problems, implode("\n", $problems));
  }

  /**
   * The scan can tell a docblock line from a code line.
   *
   * A scanner that classifies everything as a comment finds no "used"
   * variables and therefore no mismatches.
   */
  public function testScanSeparatesCodeFromComments(): void {
    $file = $this->partialsRoot() . '/_main-container.html.twig';
    [$documented, $used] = $this->widthVariables($file);

    self::assertContains(
      'width__main_container_fullwidth_on',
      $used,
      'The container full-width variable is read at the bottom of this '
      . 'template; a scan that cannot see it is reading only comments.',
    );
    self::assertContains(
      'width__main_container_fullwidth_on',
      $documented,
      'The same variable is documented in the head comment; a scan that '
      . 'cannot see that is reading only code.',
    );
    self::assertNotContains(
      'width__sidebar_first_fullwidth_on',
      $used,
      'This partial must NOT read a per-child full-width variable — '
      . 'full-width is a container-level decision in apex_width.',
    );
  }

  /**
   * Extracts documented and used `width__*` variable names from a partial.
   *
   * @param string $file
   *   Absolute path to the Twig partial.
   *
   * @return array{0: list<string>, 1: list<string>}
   *   Documented names, then names read by code.
   */
  private function widthVariables(string $file): array {
    $documented = [];
    $used = [];
    foreach (file($file) ?: [] as $line) {
      if (preg_match_all('/width__[a-z_]+/', $line, $matches) === 0) {
        continue;
      }
      // In a Twig `{# ... #}` docblock every continuation line starts with an
      // asterisk; code lines never do.
      $isComment = str_starts_with(ltrim($line), '*');
      foreach ($matches[0] as $variable) {
        if ($isComment) {
          $documented[] = $variable;
        }
        else {
          $used[] = $variable;
        }
      }
    }

    return [array_values(array_unique($documented)), array_values(array_unique($used))];
  }

  /**
   * Absolute path to the base theme's partials directory.
   *
   * @return string
   *   The directory path.
   */
  private function partialsRoot(): string {
    // tests/src/Unit -> tests/src -> tests -> apex_theme.
    return ApexThemePaths::theme() . '/partials';
  }

}
