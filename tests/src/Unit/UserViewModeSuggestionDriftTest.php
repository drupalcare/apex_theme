<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\apex_theme\Hook\ApexThemeHooks;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Every `user--<view_mode>` override the theme ships can actually be selected.
 *
 * Core's user module ships no view-mode theme suggestion:
 * `core/modules/user/src/Hook/UserThemeHooks.php` implements no
 * `theme_suggestions` hook, where `NodeThemeHooks.php:68` produces
 * `node__<view_mode>`. A user in any view mode gets the bare `user` hook and a
 * `user--*` override sits unreachable. Olivero solves it with
 * `OliveroHooks::themeSuggestionsUserAlter()` appending `user__<view_mode>`,
 * and so does `apex_theme`.
 *
 * The failure is silent (the template parses, the page returns 200 and a less
 * specific template renders in its place), so this asks whether the selecting
 * suggestion is produced, by calling the hook rather than grepping for it.
 */
#[Group('apex_theme')]
final class UserViewModeSuggestionDriftTest extends UnitTestCase {

  /**
   * The theme's hook class, with its services stubbed out.
   *
   * The hook is `ApexThemeHooks::themeSuggestionsUserAlter()`
   * (the theme's OOP hook class). The three constructor
   * services belong to the branding preprocess on the same class and this hook
   * touches none of them, so the stubs are never called.
   */
  private function hooks(): ApexThemeHooks {
    return new ApexThemeHooks(
      $this->createMock(PathMatcherInterface::class),
      $this->createMock(ThemeManagerInterface::class),
      $this->createMock(ThemeSettingsProvider::class),
      $this->createMock(ThemeExtensionList::class),
      $this->createMock(EntityTypeManagerInterface::class),
    );
  }

  /**
   * Every `user--<mode>.html.twig` the theme ships, by view-mode name.
   *
   * @return array<string, array{0: string}>
   *   Test cases keyed by view mode.
   */
  public static function shippedUserOverrideProvider(): array {
    $dir = ApexThemePaths::theme() . '/templates/user';
    $cases = [];
    foreach ((array) glob($dir . '/user--*.html.twig') as $path) {
      $mode = (string) preg_replace(
        '/^user--(.*)\.html\.twig$/',
        '$1',
        basename((string) $path)
      );
      $cases[$mode] = [str_replace('-', '_', $mode)];
    }

    return $cases;
  }

  /**
   * The control: the theme really does ship at least one such override.
   *
   * Otherwise the data provider could silently go empty and every case below
   * vanish rather than fail.
   */
  public function testTheThemeShipsUserViewModeOverrides(): void {
    self::assertNotEmpty(
      self::shippedUserOverrideProvider(),
      'No user--<mode>.html.twig found; the scan is aimed wrong.'
    );
    self::assertArrayHasKey(
      'compact',
      self::shippedUserOverrideProvider(),
      'user--compact.html.twig is the override this test was written for.'
    );
  }

  /**
   * The hook exists at all, AND core will actually discover it.
   *
   * Two assertions, because a method that exists is not a hook: a public
   * method with no `#[Hook]` attribute is never registered
   * (`ThemeHookCollectorPass::collectThemeHookImplementations()` reads it by
   * reflection), yet every call-based assertion below still passes.
   */
  public function testTheThemeImplementsTheSuggestionHook(): void {
    // PHPStan sees the method today; this test exists to fail when it is
    // removed tomorrow, so the always-true call is the point.
    self::assertTrue(
      // @phpstan-ignore function.alreadyNarrowedType
      method_exists(ApexThemeHooks::class, 'themeSuggestionsUserAlter'),
      'apex_theme implements no hook_theme_suggestions_user_alter(), so no '
      . 'user--<view_mode> template can ever be selected. Core ships no such '
      . 'suggestion for users (UserThemeHooks.php has none), which is why '
      . 'Olivero adds its own.'
    );

    $attributes = (new \ReflectionMethod(
      ApexThemeHooks::class,
      'themeSuggestionsUserAlter',
    ))->getAttributes(Hook::class);

    self::assertCount(1, $attributes, 'The method exists but carries no '
      . '#[Hook] attribute, so core never registers it and the suggestion is '
      . 'never produced at runtime -- while every call-based assertion in '
      . 'this class keeps passing, because they call the method directly.');
    self::assertSame(
      'theme_suggestions_user_alter',
      $attributes[0]->newInstance()->hook,
      'The hook is registered under the wrong name.'
    );
  }

  /**
   * Each shipped override's view mode produces its selecting suggestion.
   *
   * @param string $mode
   *   The view-mode machine name the template targets.
   */
  #[DataProvider('shippedUserOverrideProvider')]
  public function testEachOverrideGetsItsSuggestion(string $mode): void {
    $suggestions = [];
    $this->hooks()->themeSuggestionsUserAlter(
      $suggestions,
      ['elements' => ['#view_mode' => $mode]]
    );

    self::assertContains('user__' . $mode, $suggestions, sprintf(
      'user--%s.html.twig ships but nothing produces the `user__%s` '
      . 'suggestion that selects it, so it is dead on arrival.',
      str_replace('_', '-', $mode),
      $mode
    ));
  }

  /**
   * The negative: no view mode, no suggestion.
   *
   * A hook appending unconditionally would add a `user__` suggestion no
   * template answers; this is the control for the positive case.
   */
  public function testAnAbsentViewModeAddsNothing(): void {
    $hooks = $this->hooks();

    $suggestions = [];
    $hooks->themeSuggestionsUserAlter($suggestions, []);
    self::assertSame([], $suggestions, 'A missing view mode must add nothing.');

    $suggestions = [];
    $hooks->themeSuggestionsUserAlter(
      $suggestions,
      ['elements' => ['#view_mode' => '']]
    );
    self::assertSame([], $suggestions, 'An empty view mode must add nothing.');
  }

}
