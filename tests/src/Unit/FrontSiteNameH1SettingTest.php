<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\apex_theme\Hook\ApexThemeHooks;
use Drupal\Component\Serialization\Yaml;
use Drupal\block\BlockInterface;
use Drupal\Core\Cache\Context\CacheContextsManager;
use Drupal\Core\Config\Entity\ConfigEntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Theme\ActiveTheme;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\Tests\apex_theme\ApexThemePaths;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * The site name is the front page h1 unless the owner switches it off.
 *
 * `theme_settings__front_site_name_h1_on` is owned by apex_theme_settings
 * (FrontSiteNameH1SettingDriftTest pins the schema and form). A NULL read (the
 * module not installed, a sub-theme or a site older than the key) must behave
 * as on, so existing sites keep their h1.
 *
 * The branding block is render-cached, so the output must vary by front page
 * and by theme, and be invalidated when the theme's settings change.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class FrontSiteNameH1SettingTest extends UnitTestCase {

  /**
   * The setting under test.
   */
  private const SETTING = 'theme_settings__front_site_name_h1_on';

  /**
   * The active theme in these tests.
   */
  private const THEME = 'apex_theme';

  /**
   * {@inheritdoc}
   *
   * `Cache::mergeContexts()` asserts the contexts through the container when
   * assertions are on (as in a development PHP), so the service is stubbed.
   */
  protected function setUp(): void {
    parent::setUp();

    $contexts = $this->createMock(CacheContextsManager::class);
    $contexts->method('assertValidTokens')->willReturn(TRUE);
    $container = new ContainerBuilder();
    $container->set('cache_contexts_manager', $contexts);
    \Drupal::setContainer($container);
  }

  /**
   * Cases: stored value, is front page, expected heading flag.
   *
   * @return array<string, array{0: mixed, 1: bool, 2: bool}>
   *   The cases.
   */
  public static function cases(): array {
    return [
      'absent key, front page: on' => [NULL, TRUE, TRUE],
      'absent key, interior page' => [NULL, FALSE, FALSE],
      'on, front page' => [TRUE, TRUE, TRUE],
      'on, interior page' => [TRUE, FALSE, FALSE],
      'off, front page' => [FALSE, TRUE, FALSE],
      'off, interior page' => [FALSE, FALSE, FALSE],
    ];
  }

  /**
   * The heading flag follows the setting and the front page together.
   */
  #[DataProvider('cases')]
  public function testHeadingFlag(mixed $stored, bool $isFront, bool $expected): void {
    $variables = $this->runBrandingHeading($stored, $isFront);

    self::assertSame($expected, $variables['site_name_is_page_heading']);
  }

  /**
   * Only a block placed in the header region is the page heading.
   *
   * The block comes from the `#block` element, or is loaded by `#id`.
   *
   * @return array<string, array{0: string, 1: ?string, 2: bool}>
   *   Cases: element source, region (NULL = no block), expected flag.
   */
  public static function regionCases(): array {
    return [
      'element, header' => ['element', 'header', TRUE],
      'element, footer' => ['element', 'footer_first', FALSE],
      'loaded by id, header' => ['id', 'header', TRUE],
      'loaded by id, footer' => ['id', 'footer_first', FALSE],
      'no id, no block: unchanged' => ['none', NULL, TRUE],
      'id of a missing block: unchanged' => ['missing', NULL, TRUE],
    ];
  }

  /**
   * A footer branding block on the front page is not the h1.
   */
  #[DataProvider('regionCases')]
  public function testOnlyTheHeaderBlockIsTheHeading(string $source, ?string $region, bool $expected): void {
    $block = $this->createMock(BlockInterface::class);
    $block->method('getRegion')->willReturn($region ?? 'header');
    $block->method('getCacheTags')->willReturn(['config:block.block.probe']);

    $variables = match ($source) {
      'element' => ['elements' => ['#block' => $block, '#id' => 'probe']],
      'id' => ['elements' => ['#id' => 'probe']],
      'missing' => ['elements' => ['#id' => 'gone']],
      default => [],
    };
    $loaded = $source === 'id' ? $block : NULL;
    $result = $this->runBrandingHeading(NULL, TRUE, $variables, $loaded);

    self::assertSame($expected, $result['site_name_is_page_heading']);
    if ($source === 'element' || $source === 'id') {
      self::assertContains('config:block.block.probe', $result['#cache']['tags'], 'The block is a cache dependency, so moving it invalidates the render cache.');
    }
  }

  /**
   * The output carries the front-page and theme contexts and the config tag.
   */
  #[DataProvider('cases')]
  public function testCacheability(mixed $stored, bool $isFront, bool $expected): void {
    $variables = $this->runBrandingHeading($stored, $isFront);
    $cache = $variables['#cache'] ?? [];

    self::assertContains('url.path.is_front', $cache['contexts'] ?? []);
    self::assertContains('theme', $cache['contexts'] ?? []);
    self::assertContains('config:' . self::THEME . '.settings', $cache['tags'] ?? []);
  }

  /**
   * Existing cache metadata on the variables is kept, not replaced.
   */
  public function testExistingCacheMetadataIsKept(): void {
    $variables = $this->runBrandingHeading(NULL, TRUE, [
      '#cache' => ['contexts' => ['user'], 'tags' => ['block_view']],
    ]);

    self::assertContains('user', $variables['#cache']['contexts']);
    self::assertContains('block_view', $variables['#cache']['tags']);
  }

  /**
   * The base theme ships the key on, so a fresh APEX site has the h1.
   */
  public function testTheThemeShipsTheKeyOn(): void {
    $raw = @file_get_contents(ApexThemePaths::theme() . '/config/install/apex_theme.settings.yml');
    self::assertIsString($raw, 'The shipped settings file could not be read.');
    $settings = Yaml::decode($raw);

    self::assertArrayHasKey('theme_settings__header_logo_alt', $settings, 'Control: the shipped settings parse is not the file this test means.');
    self::assertTrue($settings[self::SETTING] ?? NULL);
  }

  /**
   * Runs the private branding heading helper with mocked services.
   *
   * @param mixed $stored
   *   What getSetting() returns for the key.
   * @param bool $isFront
   *   Whether the request is the front page.
   * @param array<string, mixed> $variables
   *   The starting preprocess variables.
   * @param \Drupal\block\BlockInterface|null $loaded
   *   What the block storage returns for any id.
   *
   * @return array<string, mixed>
   *   The variables after the helper ran.
   */
  private function runBrandingHeading(mixed $stored, bool $isFront, array $variables = [], ?BlockInterface $loaded = NULL): array {
    $pathMatcher = $this->createMock(PathMatcherInterface::class);
    $pathMatcher->method('isFrontPage')->willReturn($isFront);

    $activeTheme = $this->createMock(ActiveTheme::class);
    $activeTheme->method('getName')->willReturn(self::THEME);
    $themeManager = $this->createMock(ThemeManagerInterface::class);
    $themeManager->method('getActiveTheme')->willReturn($activeTheme);

    $themeSettings = $this->createMock(ThemeSettingsProvider::class);
    $themeSettings->expects(self::once())
      ->method('getSetting')
      ->with(self::SETTING, self::THEME)
      ->willReturn($stored);

    $storage = $this->createMock(ConfigEntityStorageInterface::class);
    $storage->method('load')->willReturn($loaded);
    $entityTypeManager = $this->createMock(EntityTypeManagerInterface::class);
    $entityTypeManager->method('getStorage')->with('block')->willReturn($storage);

    $hooks = new ApexThemeHooks(
      $pathMatcher,
      $themeManager,
      $themeSettings,
      $this->createMock(ThemeExtensionList::class),
      $entityTypeManager,
    );

    $method = new \ReflectionMethod($hooks, 'brandingHeading');
    $args = [&$variables];
    $method->invokeArgs($hooks, $args);

    return $variables;
  }

}
