<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\apex_theme\Hook\ApexThemeHooks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Which page libraries a set of <body> classes loads.
 *
 * Covers ApexThemeHooks::pageLibraries(), the matcher behind the
 * `apex-page-libraries` info.yml map. Every case that must load nothing sits
 * beside a case with the same map that loads something, so an always-empty
 * matcher fails as surely as an always-match one.
 *
 * @copyright Copyright (c) 2025 Flash Web Center, LLC
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class PageLibrariesMatcherTest extends TestCase {

  /**
   * The map the cases share.
   */
  private const MAP = [
    'my_theme/page-home' => ['hx-pg-home'],
    'my_theme/page-work' => ['hx-pg-listing--work', 'hx-pg-project--*'],
    'my_theme/page-insights' => ['hx-pg-listing'],
  ];

  /**
   * Cases: body classes and the libraries expected.
   *
   * @return array<string, array{list<string>, list<string>}>
   *   Classes, expected libraries.
   */
  public static function cases(): array {
    return [
      'exact class' => [['path-frontpage', 'hx-pg-home'], ['my_theme/page-home']],
      'no page class' => [['path-frontpage'], []],
      'family base class' => [['hx-pg-project'], ['my_theme/page-work']],
      'family modifier' => [['hx-pg-project--castleford'], ['my_theme/page-work']],
      'prefix without the -- separator is not the family' => [['hx-pg-projects'], []],
      'exact entry does not match its modifiers' => [['hx-pg-listing--sitemap'], []],
      'exact modifier entry' => [['hx-pg-listing--work'], ['my_theme/page-work']],
      'exact base entry' => [['hx-pg-listing'], ['my_theme/page-insights']],
      'class string with spaces is split' => [['a hx-pg-home  b'], ['my_theme/page-home']],
    ];
  }

  /**
   * The matcher loads exactly the expected libraries.
   *
   * @param list<string> $classes
   *   The body classes.
   * @param list<string> $expected
   *   The libraries expected.
   */
  #[DataProvider('cases')]
  public function testMatches(array $classes, array $expected): void {
    $split = [];
    foreach ($classes as $class) {
      $split = array_merge($split, preg_split('/\s+/', $class, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }
    $this->assertSame($expected, ApexThemeHooks::pageLibraries($split, self::MAP));
  }

  /**
   * A library named in two maps (base and sub-theme) is attached once.
   */
  public function testLibraryAttachedOnceAcrossMaps(): void {
    $this->assertSame(
      ['my_theme/page-home'],
      ApexThemeHooks::pageLibraries(['hx-pg-home'], self::MAP, ['my_theme/page-home' => ['hx-pg-home']]),
    );
  }

  /**
   * Malformed entries are skipped; a valid entry beside them still loads.
   */
  public function testMalformedEntriesSkipped(): void {
    $map = [
      'not a library' => ['hx-pg-home'],
      'my_theme/bad-list' => 'hx-pg-home',
      'my_theme/empty-star' => ['--*'],
      'my_theme/page-home' => ['', 'hx-pg-home'],
    ];
    $this->assertSame(['my_theme/page-home'], ApexThemeHooks::pageLibraries(['hx-pg-home', ''], $map));
  }

}
