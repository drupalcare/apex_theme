<?php

declare(strict_types=1);

namespace Drupal\apex_theme\Hook;

use Drupal\block\BlockInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Template\Attribute;
use Drupal\Core\Theme\ThemeManagerInterface;

/**
 * Hook implementations for the APEX base theme.
 *
 * An OOP hook class (Drupal 11.3+, `\Drupal\Core\Hook\ThemeHookCollectorPass`)
 * so the hooks get constructor injection instead of `\Drupal::service()`.
 *
 * No `isApexTheme()` guard: a theme hook runs only for the active theme's
 * chain (`core/lib/Drupal/Core/Theme/ThemeManager.php:503-511`), so it cannot
 * fire under Gin or Claro, and it reaches all vertical sub-themes.
 *
 * Core rejects `module`/`order` parameters, `#[RemoveHook]` and
 * `#[ReorderHook]` in theme hooks with a `\LogicException`
 * (`ThemeHookCollectorPass::checkInvalidHookParametersInThemes()`), so
 * anything order-dependent must stay procedural.
 *
 * @copyright Copyright (c) 2025 Flash Web Center, LLC
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
final class ApexThemeHooks {

  use StringTranslationTrait;

  /**
   * Constructs the hook implementations.
   *
   * @param \Drupal\Core\Path\PathMatcherInterface $pathMatcher
   *   Decides whether the current request is the front page.
   * @param \Drupal\Core\Theme\ThemeManagerInterface $themeManager
   *   Supplies the active theme name, which keys both the setting read and
   *   the config cache tag.
   * @param \Drupal\Core\Extension\ThemeSettingsProvider $themeSettings
   *   Reads theme settings owned by `apex_theme_settings`.
   * @param \Drupal\Core\Extension\ThemeExtensionList $themeList
   *   Reads the `apex-page-libraries` map from each theme's info.yml.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   Loads the placed block to read its region.
   */
  public function __construct(
    private readonly PathMatcherInterface $pathMatcher,
    private readonly ThemeManagerInterface $themeManager,
    private readonly ThemeSettingsProvider $themeSettings,
    private readonly ThemeExtensionList $themeList,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * The info.yml key that maps page libraries to body classes.
   */
  public const PAGE_LIBRARIES_KEY = 'apex-page-libraries';

  /**
   * Implements hook_preprocess_HOOK() for html.
   *
   * Loads a theme's page library only on the pages that need it. A theme
   * declares the map in its info.yml, keyed by library, each listing the
   * <body> classes that load it:
   *
   * @code
   * apex-page-libraries:
   *   my_theme/page-home: [hx-pg-home]
   *   my_theme/page-work: [hx-pg-listing--work, hx-pg-project--*]
   * @endcode
   *
   * The map is read for the active theme and each of its base themes, so a
   * sub-theme opts in with data alone and this class names no sub-theme.
   *
   * The key is the final body class list: module preprocess runs before
   * theme preprocess (ThemeManager::render()), so the page class that
   * `apex_builder` adds from the node field `apex_css_class`
   * (ApexBuilderCssClassHooks::preprocessHtml()) is already there.
   *
   * `#attached` and `#cache` set here bubble to the response
   * (ThemeManager::render(), "the officially supported method of attaching
   * bubbleable metadata from preprocess functions"). The `route` context
   * covers the body class, which comes from the route's node; the node's own
   * cache tag on the page covers an edit of that field.
   *
   * @param array<string, mixed> $variables
   *   The html template variables.
   *
   * @param-out array<mixed> $variables
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    $metadata = CacheableMetadata::createFromRenderArray($variables);
    $metadata->addCacheContexts(['route']);
    self::applyCacheability($variables, $metadata);

    $theme = $this->themeManager->getActiveTheme();
    $names = array_merge(
      array_keys($theme->getBaseThemeExtensions()),
      [$theme->getName()],
    );
    $maps = [];
    foreach ($names as $name) {
      $info = $this->themeList->getExtensionInfo($name);
      $map = $info[self::PAGE_LIBRARIES_KEY] ?? NULL;
      if (is_array($map)) {
        $maps[] = $map;
      }
    }
    if ($maps === []) {
      return;
    }

    $libraries = self::pageLibraries(self::bodyClasses($variables), ...$maps);
    foreach ($libraries as $library) {
      $variables['#attached']['library'][] = $library;
    }
  }

  /**
   * The page libraries that a set of body classes loads.
   *
   * A class pattern ending in `--*` matches the base class and every one of
   * its BEM modifiers (`a--*` matches `a` and `a--b`); any other pattern
   * matches one class exactly. Entries that are not a valid
   * `extension/library` name or a list of classes are skipped.
   *
   * @param list<string> $classes
   *   The classes on <body>.
   * @param array<mixed> ...$maps
   *   Maps of library name to a list of class patterns.
   *
   * @return list<string>
   *   The matching library names, each once, in map order.
   */
  public static function pageLibraries(array $classes, array ...$maps): array {
    $found = [];
    foreach ($maps as $map) {
      foreach ($map as $library => $patterns) {
        if (!is_string($library)
          || preg_match('/^[a-z0-9_]+\/[A-Za-z0-9_.-]+$/', $library) !== 1
          || !is_array($patterns)
          || in_array($library, $found, TRUE)) {
          continue;
        }
        foreach ($patterns as $pattern) {
          if (is_string($pattern) && self::classMatches($classes, $pattern)) {
            $found[] = $library;
            break;
          }
        }
      }
    }
    return $found;
  }

  /**
   * Whether one class pattern matches any of the classes.
   *
   * @param list<string> $classes
   *   The classes on <body>.
   * @param string $pattern
   *   A class, or a class followed by `--*`.
   */
  private static function classMatches(array $classes, string $pattern): bool {
    if (str_ends_with($pattern, '--*')) {
      $base = substr($pattern, 0, -3);
      if ($base === '') {
        return FALSE;
      }
      foreach ($classes as $class) {
        if ($class === $base || str_starts_with($class, $base . '--')) {
          return TRUE;
        }
      }
      return FALSE;
    }
    return $pattern !== '' && in_array($pattern, $classes, TRUE);
  }

  /**
   * The classes on <body>, whether attributes are an array or an Attribute.
   *
   * @param array<string, mixed> $variables
   *   The html template variables.
   *
   * @return list<string>
   *   The body classes.
   */
  private static function bodyClasses(array $variables): array {
    $attributes = $variables['attributes'] ?? [];
    if ($attributes instanceof Attribute) {
      $class = $attributes->offsetExists('class') ? $attributes->offsetGet('class')->value() : [];
    }
    else {
      $class = is_array($attributes) ? ($attributes['class'] ?? []) : [];
    }
    $classes = [];
    foreach ((array) $class as $value) {
      foreach (preg_split('/\s+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $one) {
        $classes[] = $one;
      }
    }
    return $classes;
  }

  /**
   * Implements hook_theme_suggestions_HOOK_alter() for user.
   *
   * Core's user module ships no view-mode suggestion (`UserThemeHooks.php`
   * has none; `NodeThemeHooks.php:68` does for nodes), so without this a
   * `user--<view_mode>` template is unreachable. Olivero does the same
   * (`OliveroHooks::themeSuggestionsUserAlter()`).
   *
   * @param list<string> $suggestions
   *   The theme hook suggestions, in ascending specificity.
   * @param array<string, mixed> $variables
   *   The variables the user is being rendered with.
   */
  #[Hook('theme_suggestions_user_alter')]
  public function themeSuggestionsUserAlter(
    array &$suggestions,
    array $variables,
  ): void {
    $mode = $variables['elements']['#view_mode'] ?? '';
    if ($mode !== '') {
      $suggestions[] = 'user__' . strtr($mode, '.', '_');
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for every block.
   *
   * Runs the branding helpers for the system branding block only. The hook is
   * `preprocess_block`, not `preprocess_block__system_branding_block`: a
   * sub-theme template named after a block id (`block--<id>.html.twig`, hook
   * `block__<id>`) does not inherit the plugin-id hook, because core walks
   * only the `__` chain of the hook name
   * (`Registry::completeSuggestion()`), so the inline logo, alt text and
   * heading would be lost. `preprocess_block` runs for every block hook. The
   * base plugin id is set by core's block preprocess, which runs before
   * theme hooks.
   *
   * @param array<string, mixed> $variables
   *   The template variables array.
   *
   * @param-out array<mixed> $variables
   */
  #[Hook('preprocess_block')]
  public function preprocessBlock(array &$variables): void {
    if (($variables['base_plugin_id'] ?? NULL) !== 'system_branding_block') {
      return;
    }
    $this->brandingHeading($variables);
    $this->brandingLogoAlt($variables);
    $this->brandingLogoSvg($variables);
    $this->brandingLogoSize($variables);
  }

  /**
   * Inlines the theme's default logo as SVG markup.
   *
   * Only when the site uses the theme's DEFAULT logo: an uploaded logo stays
   * an <img>. The file is the one core itself serves for the default
   * (ActiveTheme::getLogo(): the info.yml `logo` key, else logo.svg), so a
   * vertical sub-theme inlines its own mark, never the base theme's. Inline
   * rather than <img> so the mark renders with the page and can take the
   * page's colors.
   *
   * The file is theme code, as trusted as the template, so Markup::create()
   * is the right wrapper. Its XML declaration is dropped because an
   * `<?xml ?>` prolog is not valid inside an HTML document.
   *
   * @param array<string, mixed> $variables
   *   The preprocess variables array.
   *
   * @param-out array<mixed> $variables
   */
  private function brandingLogoSvg(array &$variables): void {
    $themeName = $this->themeManager->getActiveTheme()->getName();
    if (!$this->themeSettings->getSetting('logo.use_default', $themeName)) {
      return;
    }

    $logo = (string) $this->themeManager->getActiveTheme()->getLogo();
    if (!str_ends_with($logo, '.svg') || !is_readable($logo)) {
      return;
    }

    $svg = (string) file_get_contents($logo);
    $svg = trim((string) preg_replace('/^\s*<\?xml[^>]*\?>/', '', $svg));
    if ($svg === '') {
      return;
    }

    // The same logo can be placed twice on a page (header and footer branding
    // blocks); its ids are scoped to the block so the page has no duplicate id.
    $blockId = Html::cleanCssIdentifier((string) ($variables['elements']['#id'] ?? ''));
    if ($blockId !== '') {
      $svg = $this->scopeSvgIds($svg, $blockId);
    }

    $variables['logo_svg'] = Markup::create($svg);
  }

  /**
   * Appends a suffix to every id in SVG markup and to each reference to it.
   *
   * References are url(#id), href="#id", xlink:href="#id", and the
   * aria-labelledby and aria-describedby lists.
   *
   * @param string $svg
   *   The SVG markup.
   * @param string $suffix
   *   The suffix, a valid id fragment.
   *
   * @return string
   *   The markup with scoped ids.
   */
  private function scopeSvgIds(string $svg, string $suffix): string {
    if (preg_match_all('/\sid="([^"]+)"/', $svg, $matches) === 0) {
      return $svg;
    }
    $ids = array_flip($matches[1]);
    $scope = static fn (string $id): string => isset($ids[$id]) ? $id . '--' . $suffix : $id;
    $svg = (string) preg_replace_callback('/(\sid="|url\(#|href="#)([^")]+)/', static fn (array $m): string => $m[1] . $scope($m[2]), $svg);
    return (string) preg_replace_callback('/(aria-(?:labelledby|describedby)=")([^"]+)"/', static fn (array $m): string => $m[1] . implode(' ', array_map($scope, preg_split('/\s+/', trim($m[2])) ?: [])) . '"', $svg);
  }

  /**
   * Sets the logo image's real pixel size, so the <img> reserves its space.
   *
   * Reads the file behind `site_logo` (the URL core builds from the theme's
   * logo setting): a raster file with getimagesize(), an SVG from the
   * width/height or viewBox of its root element. Only a file inside the Drupal
   * root is read. When no size can be read (a remote URL, a missing file, an
   * SVG without either), no variable is set and the template prints no size
   * attributes, as before. CSS still sets the drawn size
   * (`.apex-branding__logo-img`); the attributes only give the aspect ratio.
   *
   * Cacheability: `site_logo` comes from the theme's settings, whose config
   * tag and the `theme` context are already on the block
   * (brandingLogoAlt()). A logo uploaded later gets a new URL, so a stale size
   * cannot outlive the setting that names the file; replacing a file in place
   * under the same URL needs a cache clear (needs checking).
   *
   * @param array<string, mixed> $variables
   *   The preprocess variables array.
   *
   * @param-out array<mixed> $variables
   */
  private function brandingLogoSize(array &$variables): void {
    $url = $variables['site_logo'] ?? NULL;
    if (!is_string($url) || $url === '' || !empty($variables['logo_svg'])) {
      return;
    }
    $size = self::imageFileSize($url);
    if ($size !== NULL) {
      $variables['logo_width'] = $size['width'];
      $variables['logo_height'] = $size['height'];
    }
  }

  /**
   * Reads the intrinsic size of a local image file from its URL.
   *
   * @param string $url
   *   A root-relative URL such as `/sites/default/files/logo.png`.
   *
   * @return array{width: int, height: int}|null
   *   The size in pixels, or NULL when it cannot be read.
   */
  private static function imageFileSize(string $url): ?array {
    if (!defined('DRUPAL_ROOT') || parse_url($url, PHP_URL_HOST) !== NULL) {
      return NULL;
    }
    $path = parse_url($url, PHP_URL_PATH);
    $root = realpath(DRUPAL_ROOT);
    if (!is_string($path) || !str_starts_with($path, '/') || $root === FALSE) {
      return NULL;
    }
    // A site in a subdirectory serves /sub/sites/...; the file is at
    // DRUPAL_ROOT/sites/....
    $base = function_exists('base_path') ? base_path() : '/';
    if ($base !== '/' && str_starts_with($path, $base)) {
      $path = '/' . substr($path, strlen($base));
    }
    $path = rawurldecode($path);
    // realpath() throws on a NUL byte; such a path is never a real logo.
    if (str_contains($path, "\0")) {
      return NULL;
    }
    $file = realpath($root . $path);
    if ($file === FALSE || !str_starts_with($file, $root . '/') || !is_file($file)) {
      return NULL;
    }
    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg') {
      $head = (string) file_get_contents($file, FALSE, NULL, 0, 8192);
      if (!preg_match('/<svg\b[^>]*>/is', $head, $tag)) {
        return NULL;
      }
      $width = preg_match('/\swidth\s*=\s*["\']\s*([0-9.]+)(?:px)?\s*["\']/i', $tag[0], $w) ? (float) $w[1] : 0.0;
      $height = preg_match('/\sheight\s*=\s*["\']\s*([0-9.]+)(?:px)?\s*["\']/i', $tag[0], $h) ? (float) $h[1] : 0.0;
      if (($width <= 0 || $height <= 0) && preg_match('/\sviewBox\s*=\s*["\']\s*-?[0-9.]+[\s,]+-?[0-9.]+[\s,]+([0-9.]+)[\s,]+([0-9.]+)\s*["\']/i', $tag[0], $v)) {
        [$width, $height] = [(float) $v[1], (float) $v[2]];
      }
    }
    else {
      $info = @getimagesize($file);
      [$width, $height] = $info === FALSE ? [0.0, 0.0] : [(float) $info[0], (float) $info[1]];
    }
    // An absurd SVG width or height (INF) cannot become an int; no size.
    if (!is_finite($width) || !is_finite($height) || $width > 100000 || $height > 100000) {
      return NULL;
    }
    $width = (int) round($width);
    $height = (int) round($height);
    return $width > 0 && $height > 0 ? ['width' => $width, 'height' => $height] : NULL;
  }

  /**
   * Implements hook_preprocess_HOOK() for node templates.
   *
   * @param array<string, mixed> $variables
   *   The template variables array.
   *
   * @param-out array<mixed> $variables
   */
  #[Hook('preprocess_node')]
  public function preprocessNode(array &$variables): void {
    $this->nodeLabel($variables);
  }

  /**
   * Copies collected cacheability onto a preprocess variables array.
   *
   * Static on purpose: base-theme API. Sub-theme `.theme` files have no
   * container or `$this`, and the procedural
   * `_apex_theme_helper_apply_cacheability()` delegates here.
   *
   * Applied to a local render array because handing $variables to
   * CacheableMetadata::applyTo() widens the by-ref type (PHPStan
   * `parameterByRef.type`). Only contexts, tags and max-age are copied; other
   * #cache keys (e.g. keys) are left alone.
   *
   * @param array<string, mixed> $variables
   *   The preprocess variables array, modified in place.
   * @param \Drupal\Core\Cache\CacheableMetadata $metadata
   *   The metadata collected while building the variables.
   *
   * @param-out array<mixed> $variables
   */
  public static function applyCacheability(
    array &$variables,
    CacheableMetadata $metadata,
  ): void {
    $build = [];
    $metadata->applyTo($build);

    $cache = is_array($variables['#cache'] ?? NULL) ? $variables['#cache'] : [];
    $variables['#cache'] = $build['#cache'] + $cache;
  }

  /**
   * Makes the site name the front page's h1.
   *
   * The front page otherwise has no h1: core's `frontpage` view has an empty
   * title and _title.html.twig suppresses the title region there
   * (`page.title and not is_front`). The site name becomes the h1 on the front
   * page only (the wrapper changes from div to h1); interior pages keep the
   * div because the page title block owns their h1.
   *
   * The `url.path.is_front` context is required: the branding block is
   * render-cached, so without it one variant would be reused on every page.
   * ThemeManager bubbles `#cache` set by a preprocess function.
   *
   * Switched by `theme_settings__front_site_name_h1_on`, owned by
   * `apex_theme_settings` (global > Branding), for a front page whose content
   * prints its own h1. NULL (a sub-theme or an older site without the key)
   * means on, so the default output is unchanged. The
   * setting adds the same tag and context as the logo alt helper.
   *
   * Only a block placed in the `header` region gets the h1: a footer branding
   * block on the front page would otherwise print a second h1. The region is
   * read from the placed block's config entity (the `#block` element, else
   * loaded by `#id`), and the block's cache tags are added so moving it
   * invalidates the render cache. A block with no id (rendered outside block
   * placement, so there is no region to judge) keeps the previous behaviour:
   * the flag follows the setting and the front page alone.
   *
   * @param array<string, mixed> $variables
   *   The preprocess variables array.
   *
   * @param-out array<mixed> $variables
   */
  private function brandingHeading(array &$variables): void {
    $themeName = $this->themeManager->getActiveTheme()->getName();
    $on = $this->themeSettings->getSetting(
      'theme_settings__front_site_name_h1_on',
      $themeName,
    );

    $block = $this->placedBlock($variables);
    $inHeader = $block === NULL || $block->getRegion() === 'header';

    $variables['site_name_is_page_heading'] = ($on === NULL || (bool) $on)
      && $inHeader
      && $this->pathMatcher->isFrontPage();

    $metadata = CacheableMetadata::createFromRenderArray($variables);
    if ($block !== NULL) {
      $metadata->addCacheTags($block->getCacheTags());
    }
    $metadata->addCacheTags(['config:' . $themeName . '.settings']);
    $metadata->addCacheContexts(['url.path.is_front', 'theme']);
    self::applyCacheability($variables, $metadata);
  }

  /**
   * Returns the block config entity behind the rendered block, if any.
   *
   * @param array<string, mixed> $variables
   *   The preprocess variables array.
   *
   * @return \Drupal\block\BlockInterface|null
   *   The placed block, or NULL when the block has no id or no entity.
   */
  private function placedBlock(array $variables): ?BlockInterface {
    $block = $variables['elements']['#block'] ?? NULL;
    if ($block instanceof BlockInterface) {
      return $block;
    }
    $id = $variables['elements']['#id'] ?? NULL;
    if (!is_string($id) || $id === '') {
      return NULL;
    }
    $loaded = $this->entityTypeManager->getStorage('block')->load($id);

    return $loaded instanceof BlockInterface ? $loaded : NULL;
  }

  /**
   * Renders the site owner's own alt text on the header logo.
   *
   * Consumes `theme_settings__header_logo_alt`, owned by
   * `apex_theme_settings` (ThemeSettingsBuilder.php:757). Core supplies no alt
   * variable: the branding block hardcodes `'#alt' => $this->t('Home')`
   * (SystemBrandingBlock.php:152). When the module is not installed the key
   * is absent and getSetting() returns NULL, falling through to 'Home'.
   *
   * The fallback is 'Home', not the site name: the logo is the only content
   * of a link to the front page, so its alt describes the destination (WCAG
   * technique H30). The footer logo (`CopyrightBlock::getSiteLogoMarkup()`)
   * has no anchor, so the site name suits it.
   *
   * Cacheability as in the heading helper: the branding block is
   * render-cached.
   *
   * @param array<string, mixed> $variables
   *   The preprocess variables array.
   *
   * @param-out array<mixed> $variables
   */
  private function brandingLogoAlt(array &$variables): void {
    $themeName = $this->themeManager->getActiveTheme()->getName();
    $alt = trim((string) $this->themeSettings->getSetting(
      'theme_settings__header_logo_alt',
      $themeName,
    ));

    $variables['logo_alt'] = $alt !== '' ? $alt : $this->t('Home');

    $metadata = CacheableMetadata::createFromRenderArray($variables);
    $metadata->addCacheTags(['config:' . $themeName . '.settings']);
    $metadata->addCacheContexts(['theme']);
    self::applyCacheability($variables, $metadata);
  }

  /**
   * Decides who prints a node's heading: the template, or the display.
   *
   * `template_preprocess_node()` moves the title component into
   * `$variables['label']`, which is the title FIELD's render array (not a
   * string). `apex_builder`'s listing-heading template already returns a
   * complete linked heading from it, so the template's own
   * `<h3 class="node__title"><a>` wrapper would nest a heading in a heading
   * and an anchor in an anchor.
   *
   * `compact` needs the opposite of `card` and `row`: it disables the title
   * and promotes `apex_short_title`, yet core builds `label` regardless.
   *
   * @param array<string, mixed> $variables
   *   The node preprocess variables. Keys touched: `view_mode`, `label`
   *   (nulled on `compact`) and `label_is_heading` (read by `node.html.twig`).
   *   Not an `array{...}` shape because PHPStan rejects a narrower by-ref type
   *   (`parameterByRef.type`).
   *
   * @param-out array<mixed> $variables
   */
  private function nodeLabel(array &$variables): void {
    $mode = (string) ($variables['view_mode'] ?? '');

    // Card and row show the title; the template prints `label` bare.
    if ($mode === 'card' || $mode === 'row') {
      $variables['label_is_heading'] = TRUE;
      return;
    }

    // Compact hides the title (core builds `label` anyway). Stated here
    // rather than looked up from the EntityViewDisplay.
    if ($mode === 'compact') {
      $variables['label'] = NULL;
    }
  }

}
