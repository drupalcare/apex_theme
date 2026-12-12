<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every theme preprocess function only calls its theme's helpers.
 *
 * Theme preprocess logic lives in helpers named `_{theme}_helper_{purpose}()`
 * and the hook itself only calls them; a hook with its own logic cannot be
 * reused or read in isolation. The two OOP preprocess hooks in `apex_theme`'s
 * `ApexThemeHooks` delegate to private methods (the OOP form of the rule) and
 * are not graded, having no `_{theme}_helper_` prefix.
 *
 * A helper call is a statement that is exactly
 * `[return] _{theme}_helper_{name}(...)`, with the theme's OWN prefix -- a
 * sub-theme calling `_apex_theme_helper_*()` directly is logic borrowed from
 * its parent and is reported, so it is wrapped in its own helper instead.
 */
#[Group('apex_theme')]
final class ThemePreprocessHelpersDriftTest extends TestCase {

  /**
   * No preprocess function holds a statement that is not a helper call.
   */
  public function testPreprocessFunctionsOnlyCallHelpers(): void {
    $found = [];
    $graded = 0;
    $files = glob($this->root() . '/themes/*/*.theme') ?: [];
    foreach ($files as $path) {
      $theme = basename($path, '.theme');
      $source = (string) file_get_contents($path);
      foreach ($this->offenders($source, $theme) as $function => $lines) {
        $found[] = basename($path) . '  ' . $function . '():  '
          . implode(' | ', $lines);
      }
      $graded += count($this->preprocessBodies(
        $this->withoutComments($source),
        $theme
      ));
    }

    self::assertGreaterThanOrEqual(
      13,
      count($files),
      'Fewer than 13 .theme files were found.'
    );
    self::assertGreaterThanOrEqual(
      15,
      $graded,
      "Only {$graded} preprocess functions were graded, against 18 when "
      . 'this was written. The parser is broken.'
    );
    self::assertSame(
      [],
      $found,
      sprintf(
        "%d preprocess function(s) hold logic of their own.\n\nRule 7a: move "
        . "each statement into a `_{theme}_helper_{purpose}()` function and "
        . "call that from the hook.\n\n  %s",
        count($found),
        implode("\n  ", $found)
      )
    );
  }

  /**
   * The parser reports logic, ignores comments and accepts helper calls.
   */
  public function testTheParserSeparatesLogicFromHelperCalls(): void {
    $source = <<<'PHP'
      <?php
      /**
       * Doc.
       */
      function foo_preprocess_page(array &$variables): void {
        _foo_helper_a($variables);
        $variables['x'] = 1;
      }

      function foo_preprocess_node(array &$variables): void {
        // $variables['y'] = 2; is a comment.
        _foo_helper_b($variables);
        return _foo_helper_c($variables);
      }

      function foo_preprocess_block(array &$variables): void {
        _bar_helper_d($variables);
      }
      PHP;
    self::assertSame(
      [
        'foo_preprocess_page' => ["\$variables['x'] = 1"],
        'foo_preprocess_block' => ['_bar_helper_d($variables)'],
      ],
      $this->offenders($source, 'foo')
    );
  }

  /**
   * Preprocess functions holding non-helper statements.
   *
   * @param string $source
   *   Contents of a `.theme` file.
   * @param string $theme
   *   The theme machine name.
   *
   * @return array<string, list<string>>
   *   Function name => its offending statements.
   */
  private function offenders(string $source, string $theme): array {
    $helper = '/^(?:return\s+)?_' . preg_quote($theme, '/') . '_helper_\w+\(/';
    $offenders = [];
    $bodies = $this->preprocessBodies($this->withoutComments($source), $theme);
    foreach ($bodies as $function => $body) {
      $statements = array_values(array_filter(
        array_map('trim', explode(';', $body)),
        static fn(string $s): bool => $s !== '' && !preg_match($helper, $s)
      ));
      if ($statements !== []) {
        $offenders[$function] = $statements;
      }
    }

    return $offenders;
  }

  /**
   * The bodies of a theme's preprocess functions.
   *
   * @param string $code
   *   Source without comments.
   * @param string $theme
   *   The theme machine name.
   *
   * @return array<string, string>
   *   Function name => body text between its braces.
   */
  private function preprocessBodies(string $code, string $theme): array {
    preg_match_all(
      '/\bfunction\s+(' . preg_quote($theme, '/') . '_preprocess\w*)'
      . '\s*\([^)]*\)[^{]*\{/',
      $code,
      $matches,
      PREG_OFFSET_CAPTURE
    );
    $bodies = [];
    foreach ($matches[1] as $index => [$name]) {
      [$signature, $offset] = $matches[0][$index];
      $start = $offset + strlen($signature);
      $depth = 1;
      $length = strlen($code);
      for ($i = $start; $i < $length && $depth > 0; $i++) {
        $depth += match ($code[$i]) {
          '{' => 1,
          '}' => -1,
          default => 0,
        };
      }
      $bodies[$name] = substr($code, $start, $i - $start - 1);
    }

    return $bodies;
  }

  /**
   * PHP source with comments removed.
   *
   * @param string $source
   *   PHP source.
   *
   * @return string
   *   The source without comments or docblocks.
   */
  private function withoutComments(string $source): string {
    $out = '';
    $comment = [T_COMMENT, T_DOC_COMMENT];
    foreach (token_get_all($source) as $token) {
      if (is_array($token) && in_array($token[0], $comment, TRUE)) {
        continue;
      }
      $out .= is_array($token) ? $token[1] : $token;
    }

    return $out;
  }

  /**
   * The repository root.
   *
   * @return string
   *   Absolute path.
   */
  private function root(): string {
    return ApexThemePaths::requireMonorepo();
  }

}
