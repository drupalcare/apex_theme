<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme;

use PHPUnit\Framework\Assert;

/**
 * Finds the files a theme test reads, in a standalone checkout or the monorepo.
 *
 * The theme's own files (`css/`, `templates/`, `config/`, `src/`) are always
 * at ::theme(). That is where a drupal.org checkout puts them, so a test that
 * reads only the theme runs there with no skip.
 *
 * Other tests read a SIBLING project: the APEX module, or the twelve vertical
 * sub-themes. On drupal.org those are separate projects at whatever depth the
 * site puts them (`web/modules/contrib/apex`, `web/themes/contrib/apex_*`),
 * and counting `dirname(__DIR__, n)` levels above the theme resolves to an
 * unrelated directory there, so the test fails or scans nothing and passes.
 * This class is the ONE place a test may look above the theme.
 *
 * Every lookup that cannot find what the test needs SKIPS with a reason. A
 * skip is not a pass, and it is reported as one in the run summary. A lookup
 * that finds the monorepo but a tree is missing from it FAILS and names the
 * path, so a renamed tree cannot quietly switch a test off.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
final class ApexThemePaths {

  /**
   * The number of vertical sub-themes a complete suite ships beside the base.
   */
  public const VERTICAL_COUNT = 12;

  /**
   * The theme directory (the checkout root of this project).
   *
   * @return string
   *   Absolute path with no trailing slash.
   */
  public static function theme(): string {
    // tests/src -> tests -> the theme.
    return dirname(__DIR__, 2);
  }

  /**
   * Tells whether a path under the theme belongs to the theme itself.
   *
   * On a drupal.org pipeline the theme's real path is the project root, and
   * that root also holds the whole Drupal checkout (`web/`, `vendor/`). A scan
   * that walks the theme directory must not read core's or a library's files
   * as if the theme shipped them.
   *
   * @param string $path
   *   A path inside $themeDir.
   * @param string $themeDir
   *   The theme directory being walked.
   *
   * @return bool
   *   FALSE for anything under the checkout's `web/`, `vendor/` or
   *   `node_modules/` at the top of the theme directory.
   */
  public static function isThemeFile(string $path, string $themeDir): bool {
    $relative = ltrim(substr($path, strlen(rtrim($themeDir, '/'))), '/');
    $top = explode('/', $relative, 2)[0];
    return !in_array($top, ['web', 'vendor', 'node_modules'], TRUE);
  }

  /**
   * The starter sub-theme the theme ships inside itself.
   *
   * @return string
   *   Absolute path with no trailing slash.
   */
  public static function starterKit(): string {
    return self::theme() . '/apex_theme_subtheme';
  }

  /**
   * The directories whose `.theme` and `src/` files this project owns.
   *
   * The base theme, the starter kit it ships, and every sibling `apex_*` theme
   * found beside it (a sibling counts only when its `<name>.info.yml` declares
   * `type: theme`, so modules such as apex_builder are left out). Scans that
   * look for procedural hooks or class imports
   * read all of them, so the starter kit is never silently outside the scan.
   *
   * @return list<string>
   *   Absolute paths, base theme first.
   */
  public static function themeDirs(): array {
    $dirs = [self::theme(), self::starterKit()];
    $siblings = glob(dirname(self::theme()) . '/apex_*', GLOB_ONLYDIR) ?: [];
    sort($siblings);
    foreach ($siblings as $dir) {
      if (realpath($dir) === realpath(self::theme())) {
        continue;
      }
      // The glob also matches modules (apex_builder). Keep a sibling only when
      // its info file declares `type: theme`.
      $info = $dir . '/' . basename($dir) . '.info.yml';
      if (is_file($info) && preg_match('/^type:\s*[\'"]?theme[\'"]?\s*$/m', (string) file_get_contents($info)) === 1) {
        $dirs[] = $dir;
      }
    }
    return $dirs;
  }

  /**
   * Returns the APEX monorepo root, or NULL outside the monorepo.
   *
   * Candidates, in order: the APEX_MONOREPO_ROOT environment variable, the
   * two levels above the theme (`<root>/themes/apex_theme`), then the working
   * directory and each parent (a symlinked theme resolves __DIR__ elsewhere).
   * A candidate counts only when its `themes/apex_theme` IS this theme and its
   * `composer.json` is the monorepo's own manifest (package `drupalcare/apex`),
   * so a Drupal root that merely has a `themes/` directory is not mistaken
   * for it.
   *
   * It never skips or fails, so a data provider may call it.
   *
   * @return string|null
   *   Absolute path with no trailing slash, or NULL.
   */
  public static function monorepoRoot(): ?string {
    // The answer cannot change during a run. FALSE means "not computed yet",
    // because NULL is a real answer.
    static $cached = FALSE;
    if ($cached !== FALSE) {
      return $cached;
    }
    $cached = NULL;

    $candidates = [];
    $env = getenv('APEX_MONOREPO_ROOT');
    if (is_string($env) && $env !== '') {
      $candidates[] = $env;
    }
    $candidates[] = dirname(self::theme(), 2);
    $dir = getcwd();
    while (is_string($dir) && $dir !== dirname($dir)) {
      $candidates[] = $dir;
      $dir = dirname($dir);
    }

    foreach ($candidates as $candidate) {
      if (realpath($candidate . '/themes/apex_theme') !== realpath(self::theme())) {
        continue;
      }
      $manifest = $candidate . '/composer.json';
      if (!is_file($manifest)) {
        continue;
      }
      $package = json_decode((string) file_get_contents($manifest), TRUE);
      if (is_array($package) && ($package['name'] ?? NULL) === 'drupalcare/apex') {
        return $cached = rtrim($candidate, '/');
      }
    }

    return NULL;
  }

  /**
   * Returns the monorepo root; skips outside it, fails if it is broken.
   *
   * For tests that read repository-level trees (`docs/`, `tools/`, the whole
   * `themes/` and `modules/` set). Call it from a test method or setUp(),
   * never from a data provider.
   *
   * @return string
   *   Absolute path with no trailing slash.
   */
  public static function requireMonorepo(): string {
    $root = self::monorepoRoot();
    if ($root === NULL) {
      Assert::markTestSkipped('Needs the APEX monorepo: this theme is not checked out at <root>/themes/apex_theme beside the drupalcare/apex composer.json.');
    }
    foreach (['docs', 'tools', 'modules/apex'] as $tree) {
      if (!is_dir($root . '/' . $tree)) {
        Assert::fail(sprintf('This is the APEX monorepo (%s), but %s/%s is missing. A renamed or deleted repository-level tree must not silently skip the tests that read it.', $root, $root, $tree));
      }
    }
    return $root;
  }

  /**
   * Returns the directory of a sibling project; skips when it is absent.
   *
   * @param string $project
   *   The project path relative to a Drupal docroot or the monorepo root, as
   *   `modules/apex` or `themes/apex_blog`. Its `<name>.info.yml` must exist.
   *
   * @return string
   *   Absolute path with no trailing slash.
   */
  public static function requireSibling(string $project): string {
    $name = basename($project);
    $candidates = [];
    $root = self::monorepoRoot();
    if ($root !== NULL) {
      $candidates[] = $root . '/' . $project;
    }
    // A Drupal site: <docroot>/themes[/contrib|/custom]/apex_theme.
    $kind = dirname($project);
    foreach ([dirname(self::theme(), 2), dirname(self::theme(), 3)] as $docroot) {
      foreach (['', '/contrib', '/custom'] as $group) {
        $candidates[] = $docroot . '/' . $kind . $group . '/' . $name;
      }
    }
    // The sibling checked out next to this one.
    $candidates[] = dirname(self::theme()) . '/' . $name;

    foreach ($candidates as $candidate) {
      if (is_file($candidate . '/' . $name . '.info.yml')) {
        return rtrim($candidate, '/');
      }
    }
    Assert::markTestSkipped(sprintf('Needs the sibling project %s (not found beside this theme or in the Drupal docroot); a skip is not a pass.', $project));
  }

  /**
   * Returns the APEX theme directories found in a themes directory.
   *
   * Only a directory whose `<name>.info.yml` declares `type: theme` counts, so
   * a flat checkout that also holds modules (apex_builder) is not scanned as
   * if those were themes. The base theme is included; callers that want the
   * verticals alone skip `apex_theme` themselves.
   *
   * @param string $dir
   *   A themes directory.
   *
   * @return list<string>
   *   Absolute paths, sorted by name.
   */
  public static function apexThemeDirsIn(string $dir): array {
    $found = [];
    foreach (glob(rtrim($dir, '/') . '/apex_*', GLOB_ONLYDIR) ?: [] as $path) {
      $info = $path . '/' . basename($path) . '.info.yml';
      if (is_file($info) && preg_match('/^type:\s*[\'"]?theme[\'"]?\s*$/m', (string) file_get_contents($info)) === 1) {
        $found[] = $path;
      }
    }
    sort($found);
    return $found;
  }

  /**
   * Finds the themes directory holding the base and all twelve verticals.
   *
   * The monorepo's `themes/`, or a Drupal themes directory where every
   * vertical is installed beside the base. It never skips or fails, so a data
   * provider may call it.
   *
   * @return string|null
   *   Absolute path with no trailing slash, or NULL when the roster is
   *   incomplete.
   */
  public static function subThemesDir(): ?string {
    $candidates = [dirname(self::theme())];
    $root = self::monorepoRoot();
    if ($root !== NULL) {
      array_unshift($candidates, $root . '/themes');
    }
    foreach ($candidates as $dir) {
      $verticals = array_filter(
        self::apexThemeDirsIn($dir),
        static fn(string $path): bool => !in_array(basename($path), ['apex_theme', 'apex_theme_subtheme'], TRUE),
      );
      if (count($verticals) >= self::VERTICAL_COUNT) {
        return rtrim($dir, '/');
      }
    }
    return NULL;
  }

  /**
   * Returns the themes directory with all verticals; skips when incomplete.
   *
   * Call it from a test method or setUp(), never from a data provider.
   *
   * @return string
   *   Absolute path with no trailing slash.
   */
  public static function requireSubThemes(): string {
    $dir = self::subThemesDir();
    if ($dir === NULL) {
      Assert::markTestSkipped(sprintf('Needs the %d vertical sub-themes beside apex_theme; they are separate projects and are not all installed here. A skip is not a pass.', self::VERTICAL_COUNT));
    }
    return $dir;
  }

}
