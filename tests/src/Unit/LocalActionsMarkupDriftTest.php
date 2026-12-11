<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Local action links are a valid list, and their library carries CSS.
 *
 * Menu-local-action.html.twig prints each action as an `<li>`. Before
 * 2026-10-12, block--local-actions-block.html.twig printed those items
 * straight into `<nav>` with no `<ul>` (invalid HTML: an `<li>` must sit in
 * a list, and assistive technology does not announce a list), and the
 * `apex_theme/action-links` library attached on every action declared only
 * a dependency, no stylesheet, so the links fell to the nav link rule and
 * read as menu text.
 *
 * A source test: local actions render only for a user with permission on an
 * admin-ish route, which no Unit fixture provides. The rendered half is a
 * QA step (see the CHANGELOG entry).
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class LocalActionsMarkupDriftTest extends UnitTestCase {

  /**
   * The base theme directory.
   */
  private static function theme(): string {
    return ApexThemePaths::theme();
  }

  /**
   * A template's source with its Twig comments removed.
   *
   * @param string $path
   *   Path relative to the theme's templates directory.
   */
  private static function markup(string $path): string {
    $source = (string) @file_get_contents(self::theme() . '/templates/' . $path);
    return (string) preg_replace('/\{#.*?#\}/s', '', $source);
  }

  /**
   * Control: both templates were read and are the templates meant.
   */
  public function testTheSourcesAreActuallyRead(): void {
    self::assertStringContainsString('{% block content %}',
      self::markup('block/block--local-actions-block.html.twig'),
      'block--local-actions-block.html.twig was not found.');
    self::assertStringContainsString('{{ link }}',
      self::markup('navigation/menu-local-action.html.twig'),
      'menu-local-action.html.twig was not found.');
  }

  /**
   * Each action is a list item, and the block wraps them in a list.
   */
  public function testTheActionsAreValidList(): void {
    self::assertMatchesRegularExpression('/<li\b/',
      self::markup('navigation/menu-local-action.html.twig'),
      'menu-local-action.html.twig no longer prints <li>; re-check what the '
      . 'block wrapper must be before changing this test.');

    self::assertMatchesRegularExpression(
      '/<nav\b[^>]*>\s*<ul\b[^>]*>\s*\{\{\s*content\s*\}\}\s*<\/ul>\s*<\/nav>/',
      self::markup('block/block--local-actions-block.html.twig'),
      'The local actions block prints its <li> items without a <ul> inside '
      . 'the <nav>. That is invalid HTML and is not announced as a list.',
    );
  }

  /**
   * The library the action template attaches ships a stylesheet for it.
   */
  public function testTheLibraryShipsCss(): void {
    self::assertStringContainsString(
      "attach_library('apex_theme/action-links')",
      self::markup('navigation/menu-local-action.html.twig'),
      'menu-local-action.html.twig no longer attaches apex_theme/action-links.',
    );

    $libraries = Yaml::decode((string) @file_get_contents(
      self::theme() . '/apex_theme.libraries.yml'));
    $files = array_keys($libraries['action-links']['css']['component'] ?? []);

    self::assertNotSame([], $files, 'apex_theme/action-links declares no '
      . 'stylesheet, so the action links are styled as nav links.');

    foreach ($files as $file) {
      $css = (string) @file_get_contents(self::theme() . '/' . $file);
      self::assertStringContainsString('.action-links__list', $css, sprintf(
        '%s is missing or does not lay out .action-links__list.',
        $file,
      ));
      self::assertStringContainsString('.button-action', $css, sprintf(
        '%s does not style the action link (core class .button-action).',
        $file,
      ));
    }
  }

}
