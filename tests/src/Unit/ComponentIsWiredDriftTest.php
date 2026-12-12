<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Tests\apex_theme\ApexThemePaths;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every SDC a vertical ships is rendered; none ships unwired.
 *
 * The verticals are thin sub-themes and ship no components today (the twelve
 * components once recorded here as unwired were removed with the templates
 * they were meant for). The guard stays so that a component added later fails
 * immediately unless something renders it: unwired components are how
 * duplicates of `paragraphs_bundles`, the VVJ formats and core accumulate,
 * because nothing renders them, so nothing contradicts them.
 *
 * Wired means rendered, and a comment is not wiring: Twig comments are
 * stripped and a real `include()` / `embed()` / `theme:component` reference is
 * required. There is no exemption roster: wire it or delete it.
 *
 * @see \Drupal\Tests\apex_theme\Unit\SuiteCapabilityDriftTest
 */
#[Group('apex_theme')]
final class ComponentIsWiredDriftTest extends TestCase {

  /**
   * The themes directory.
   */
  private static function themesRoot(): string {
    return ApexThemePaths::requireSubThemes();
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
    // Only the APEX themes: a flat checkout beside this theme also holds
    // modules (apex) that ship components of their own.
    foreach (ApexThemePaths::apexThemeDirsIn($root) as $dir) {
      $files = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
      );

      foreach ($files as $file) {
        if (!$file instanceof \SplFileInfo
          || !str_ends_with($file->getFilename(), '.component.yml')) {
          continue;
        }
        $theme = basename($dir);
        $name = substr($file->getFilename(), 0, -strlen('.component.yml'));
        $found[] = $theme . '/' . $name;
      }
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
   * The wiring check can answer "not wired".
   *
   * The thin verticals ship no component, so there is no known-wired case to
   * pin; the negative control still proves the check does not say yes to
   * everything.
   */
  public function testWiringCheckRejectsMissingComponent(): void {
    $this->assertFalse(self::isWired('apex_publication', 'apex-not-a-component'));
  }

  /**
   * No component ships unwired unless it is on the recorded roster.
   */
  public function testNoNewComponentShipsUnwired(): void {
    $unexpected = [];

    foreach (self::components() as $id) {
      [$theme, $name] = explode('/', $id, 2);
      if (!self::isWired($theme, $name)) {
        $unexpected[] = $id;
      }
    }

    $this->assertSame([], $unexpected, sprintf(
      "%d SDC component(s) ship without the theme rendering them:\n  %s\n\n"
      . 'A sub-theme provides styling, not UI patterns (rule 30). Twelve '
      . 'verticals once shipped 60 components of which 45 duplicated the '
      . 'suite, and unwired components are how that accumulated: nothing '
      . 'renders them, so nothing contradicts them. Wire it or delete it.',
      count($unexpected),
      implode("\n  ", $unexpected),
    ));
  }

}
