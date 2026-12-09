<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The thirteen APEX themes are FRONT-END themes and ship no admin-only template.
 *
 * Every theme declares it (`apex_theme.info.yml`: "APEX Theme (front-end)...
 * Admin UI theming is not the focus"), but a claim nothing checks lets an
 * admin-only template ship unnoticed.
 *
 * A deny-list, not a clever rule: "is this template admin-only?" cannot be
 * answered from a filename. `templates/content-edit/` sounds admin-only, yet
 * `filter-tips` is core's public `/filter/tips` route and
 * `text-format-wrapper`, `filter-guidelines` and `file-upload-help` render on
 * any front-end form with a text format or file field; local tasks and
 * actions are the View/Edit tabs an editor sees on a node page. The list
 * names only hooks whose route is administrative, each checked.
 *
 * When this fails, do not add the template to an allowed set. Either the theme
 * grew an admin responsibility it does not claim (delete the template), or the
 * entry is wrong (prove the hook renders on a front-end route and remove it,
 * saying where).
 *
 * @see \Drupal\Tests\apex_theme\Unit\ThemeReadmeCoreVersionDriftTest
 */
#[Group('apex_theme')]
final class FrontEndScopeDriftTest extends TestCase {

  /**
   * The directory holding all thirteen themes.
   */
  private const THEMES_DIR = __DIR__ . '/../../../..';

  /**
   * Templates whose theme hook only ever renders on an administrative route.
   *
   * Deliberately short. Every entry is a hook a visitor cannot reach.
   *
   * @var list<string>
   */
  private const ADMIN_ONLY = [
    // Node add/edit form.
    'node-edit-form.html.twig',
    // The /admin landing pages and their blocks.
    'admin-page.html.twig',
    'admin-block.html.twig',
    'admin-block-content.html.twig',
    'system-admin-index.html.twig',
    // Extend / Uninstall.
    'system-modules-details.html.twig',
    'system-modules-uninstall.html.twig',
    // Appearance.
    'system-themes-page.html.twig',
    'system-themes-block.html.twig',
    // The installer and the update runner: not a themed surface at all.
    'install-page.html.twig',
    'maintenance-task-list.html.twig',
    'update-report.html.twig',
    'update-version.html.twig',
    // Views UI.
    'views-ui-display-tab-bucket.html.twig',
    'views-ui-view-info.html.twig',
    // The admin toolbar.
    'toolbar.html.twig',
  ];

  /**
   * Every APEX theme directory, keyed by machine name.
   *
   * @return array<string, string>
   *   Theme name mapped to its absolute directory.
   */
  private function themes(): array {
    $found = [];

    foreach ((array) glob(self::THEMES_DIR . '/apex_*', GLOB_ONLYDIR) as $dir) {
      if (!is_string($dir)) {
        continue;
      }
      $name = basename($dir);
      if (is_file($dir . '/' . $name . '.info.yml')) {
        $found[$name] = $dir;
      }
    }

    return $found;
  }

  /**
   * The control: the scan finds the themes that exist.
   *
   * Otherwise every assertion below passes on an empty list.
   */
  public function testTheScanFindsTheThemes(): void {
    $themes = $this->themes();

    self::assertGreaterThanOrEqual(13, count($themes), sprintf(
      'Only %d theme(s) found under %s. The glob is wrong, so every other '
      . 'assertion in this class is passing on an empty list.',
      count($themes),
      realpath(self::THEMES_DIR) ?: self::THEMES_DIR,
    ));
  }

  /**
   * The control's other half: the themes actually ship templates to grade.
   */
  public function testTheThemesShipTemplatesToGrade(): void {
    $total = 0;

    foreach ($this->themes() as $dir) {
      $total += count((array) glob($dir . '/templates/**/*.html.twig', GLOB_BRACE));
      $total += count((array) glob($dir . '/templates/*.html.twig'));
    }

    self::assertGreaterThan(50, $total, sprintf(
      'Only %d template(s) discovered across all themes. The template glob is '
      . 'wrong, so "no admin-only templates" would be true of nothing.',
      $total,
    ));
  }

  /**
   * No APEX theme ships a template for an administrative-only theme hook.
   */
  public function testNoThemeShipsAnAdminOnlyTemplate(): void {
    $offenders = [];

    foreach ($this->themes() as $name => $dir) {
      foreach ($this->templatesOf($dir) as $file) {
        if (in_array(basename($file), self::ADMIN_ONLY, TRUE)) {
          $offenders[] = $name . ': ' . str_replace($dir . '/', '', $file);
        }
      }
    }

    sort($offenders);

    self::assertSame([], $offenders, sprintf(
      "%d admin-only template(s) ship in a theme that declares itself "
      . "front-end:\n  %s\n\n"
      . 'These themes state "Admin UI theming is not the focus". Delete the '
      . 'template, or prove the hook renders on a front-end route and remove '
      . 'its entry from ADMIN_ONLY, saying where it renders.',
      count($offenders),
      implode("\n  ", $offenders),
    ));
  }

  /**
   * The front-end claim is declared once, by the base theme, and inherited.
   *
   * Repeating "front-end" in twelve `.info.yml` descriptions would be twelve
   * copies of one fact. The verticals inherit the scope structurally via
   * `base theme: apex_theme`, so this asserts the base theme states it and
   * every vertical is bound to it.
   */
  public function testTheFrontEndClaimIsDeclaredOnceAndInherited(): void {
    $themes = $this->themes();

    $base = @file_get_contents(($themes['apex_theme'] ?? '') . '/apex_theme.info.yml');
    self::assertIsString($base, 'apex_theme.info.yml could not be read.');
    self::assertStringContainsStringIgnoringCase('front-end', $base, sprintf(
      'The BASE theme no longer describes itself as front-end. That sentence '
      . 'is the single owner of this scope -- the twelve verticals inherit it '
      . 'rather than repeating it, so if it goes, nothing states it at all.',
    ));

    $unbound = [];

    foreach ($themes as $name => $dir) {
      if ($name === 'apex_theme') {
        continue;
      }

      $info = @file_get_contents($dir . '/' . $name . '.info.yml');

      if ($info === FALSE) {
        continue;
      }

      if (preg_match('/^base theme:\s*apex_theme\s*$/m', $info) !== 1) {
        $unbound[] = $name;
      }
    }

    // Control: an empty list means agreement, not an empty loop.
    self::assertGreaterThanOrEqual(12, count($themes) - 1, sprintf(
      'Only %d vertical(s) found beside the base theme.',
      count($themes) - 1,
    ));

    self::assertSame([], $unbound, sprintf(
      "%d vertical(s) do not declare `base theme: apex_theme`, so they do not "
      . "inherit the front-end scope:\n  %s",
      count($unbound),
      implode("\n  ", $unbound),
    ));
  }

  /**
   * Every .html.twig file under a theme's templates directory.
   *
   * @param string $dir
   *   The theme directory.
   *
   * @return list<string>
   *   Absolute template paths.
   */
  private function templatesOf(string $dir): array {
    $base = $dir . '/templates';

    if (!is_dir($base)) {
      return [];
    }

    $found = [];
    $iterator = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
      if ($file instanceof \SplFileInfo && str_ends_with($file->getFilename(), '.html.twig')) {
        $found[] = $file->getPathname();
      }
    }

    return $found;
  }

}
