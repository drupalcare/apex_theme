<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Freezes the manifest surface every APEX sub-theme inherits from apex_theme.
 *
 * The 12 vertical sub-themes ship as separate drupal.org projects, and the
 * `base theme:` key carries no version constraint, so this test is the only
 * mechanical guard that they stay compatible with the base.
 *
 * Locks:
 * - the sibling layout (a nested theme cannot be its own Composer package);
 * - the 28 regions, verbatim and in order (Drupal does not inherit regions);
 * - the manifest keys that must agree with the base (package, core, PHP);
 * - the absence of a `version:` key, which drupal.org packaging injects;
 * - the default block placements and that each names a region its theme
 *   declares.
 *
 * Changing anything asserted here is a breaking change to the contract; see
 * docs/architecture/sub-theme-contract.md.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
final class SubThemeContractDriftTest extends UnitTestCase {

  /**
   * The base theme every sub-theme extends.
   */
  private const BASE_THEME = 'apex_theme';

  /**
   * The 12 APEX vertical sub-themes.
   *
   * @var list<string>
   */
  private const SUB_THEMES = [
    'apex_associations',
    'apex_corporate',
    'apex_creative',
    'apex_cultural',
    'apex_events',
    'apex_government',
    'apex_healthcare',
    'apex_nonprofit',
    'apex_publication',
    'apex_saas',
    'apex_studio',
    'apex_university',
  ];

  /**
   * The default block placements every APEX theme ships, by id suffix.
   *
   * Sorted, because the comparison is on the whole list: an extra placement
   * has to fail too, not only a missing one.
   *
   * @var list<string>
   */
  // No `searchform` (core's search_form_block needs core Search, which the
  // themes do not depend on); `searchoverlay` places apex_search's
  // `apex_search_form` into overlay_search, which renders only with content.
  private const BLOCK_ROSTER = [
    'breadcrumbs',
    'content',
    'copyright',
    'footer_menu',
    'loginoverlay',
    'mainnavigation',
    'messages',
    'offcanvas',
    'page_title',
    'primary_admin_actions',
    'primary_local_tasks',
    'searchoverlay',
    'secondary_local_tasks',
    'site_branding',
    'socialicons',
    'useraccountmenu',
  ];

  /**
   * Manifest keys a sub-theme must copy from the base verbatim.
   *
   * These decide what each separately released project CLAIMS to support. A
   * sub-theme announcing a wider core range than its base is a support
   * request waiting to happen.
   *
   * @var list<string>
   */
  private const INHERITED_KEYS = [
    'type',
    'package',
    'core_version_requirement',
    'php',
  ];

  /**
   * Provides each sub-theme machine name as its own test case.
   *
   * @return array<string, array{string}>
   *   Test cases keyed by theme name.
   */
  public static function subThemeProvider(): array {
    $cases = [];
    foreach (self::SUB_THEMES as $name) {
      $cases[$name] = [$name];
    }

    return $cases;
  }

  /**
   * The registered list matches what is actually on disk.
   *
   * Guards both directions: a 13th vertical added without registering it here
   * would never be covered by the rest of this test, and a sub-theme that
   * moved or was renamed would silently drop out of coverage.
   */
  public function testRegisteredSubThemesMatchDisk(): void {
    $found = [];
    foreach (glob($this->themesRoot() . '/apex_*', GLOB_ONLYDIR) ?: [] as $dir) {
      $name = basename($dir);
      if ($name !== self::BASE_THEME) {
        $found[] = $name;
      }
    }
    sort($found);

    $expected = self::SUB_THEMES;
    sort($expected);

    $this->assertSame($expected, $found);
  }

  /**
   * Each sub-theme is a SIBLING of the base, not nested inside it.
   *
   * Composer installs every drupal.org project into its own directory, so a
   * sub-theme nested inside apex_theme's directory could never be published as
   * its own project — the layout and the release model have to agree.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testLivesAsASiblingOfTheBaseTheme(string $name): void {
    $this->assertFileExists($this->infoPath($name));
    $this->assertDirectoryDoesNotExist(
      $this->themesRoot() . '/' . self::BASE_THEME . '/' . $name,
      $name . ' must not be nested inside the base theme.',
    );
  }

  /**
   * Each sub-theme declares the base theme it was built against.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testDeclaresTheBaseTheme(string $name): void {
    $this->assertSame(self::BASE_THEME, $this->info($name)['base theme'] ?? NULL);
  }

  /**
   * Each sub-theme re-declares the base's regions verbatim and in order.
   *
   * Drupal does NOT inherit regions across themes, so every region is a hand
   * copy — exactly the kind of duplication that drifts. Order matters too: it
   * is the order the site builder sees in Block layout.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testInheritsTheFrozenRegionSet(string $name): void {
    $expected = $this->info(self::BASE_THEME)['regions'] ?? [];
    $this->assertNotEmpty($expected, 'The base theme declares regions.');

    $this->assertSame(
      $expected,
      $this->info($name)['regions'] ?? [],
      $name . ' must declare the base regions verbatim, in the same order.',
    );
  }

  /**
   * Each sub-theme claims exactly the base's compatibility.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testClaimsTheSameCompatibilityAsTheBase(string $name): void {
    $base = $this->info(self::BASE_THEME);
    $sub = $this->info($name);

    foreach (self::INHERITED_KEYS as $key) {
      $this->assertArrayHasKey($key, $base, 'The base declares ' . $key . '.');
      $this->assertSame(
        $base[$key],
        $sub[$key] ?? NULL,
        $name . ' must declare the same ' . $key . ' as the base theme.',
      );
    }
  }

  /**
   * Each sub-theme attaches its own global library and no other theme's.
   *
   * A stray cross-theme library reference would break the moment the two are
   * separate projects and only one of them is installed.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testAttachesOnlyItsOwnGlobalLibrary(string $name): void {
    $this->assertSame(
      [$name . '/global'],
      $this->info($name)['libraries'] ?? [],
    );
  }

  /**
   * No theme hardcodes a version; drupal.org packaging injects it.
   *
   * @param string $name
   *   The theme machine name.
   */
  #[DataProvider('everyThemeProvider')]
  public function testDeclaresNoHardcodedVersion(string $name): void {
    $this->assertArrayNotHasKey('version', $this->info($name));
  }

  /**
   * Theme-settings config ships in config/install, never config/optional.
   *
   * ConfigInstaller::installOptionalConfig() keeps only config entities
   * (it keys on ConfigManager::getEntityTypeIdByName(), NULL for simple
   * config), so `<theme>.settings.yml` in config/optional is never installed
   * and its defaults resolve to NULL.
   *
   * The block.block.*.yml files stay in config/optional: they are entities.
   *
   * @param string $name
   *   The theme machine name.
   */
  #[DataProvider('everyThemeProvider')]
  public function testShipsThemeSettingsAsDefaultNotOptionalConfig(
    string $name,
  ): void {
    $root = $this->themesRoot() . '/' . $name . '/config';

    $this->assertFileExists(
      $root . '/install/' . $name . '.settings.yml',
      $name . ' must ship its theme settings in config/install.',
    );
    $this->assertFileDoesNotExist(
      $root . '/optional/' . $name . '.settings.yml',
      $name . ' puts simple config in config/optional, where core never '
      . 'installs it.',
    );
  }

  /**
   * Each sub-theme ships the same set of default block placements as the base.
   *
   * Block placements are the page composition every vertical renders
   * (partials/_composition.html.twig); a vertical that drops one ships a page
   * with a hole (no off-canvas menu, overlays or admin tabs) while every other
   * gate stays green.
   *
   * The comparison is on the id suffix (the full id is per-theme). Contents
   * are not compared: verticals customize settings, and the socialicons block
   * must diverge (the base carries the maintainer's real accounts).
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testShipsTheSameDefaultBlockPlacements(string $name): void {
    $expected = $this->blockPlacementSuffixes(self::BASE_THEME);
    $this->assertNotEmpty(
      $expected,
      'The base theme ships no block.block.*.yml — the derivation broke, so '
      . 'this test would pass vacuously.',
    );

    $this->assertSame(
      $expected,
      $this->blockPlacementSuffixes($name),
      $name . ' does not ship the same default block placements as '
      . self::BASE_THEME . '. Every vertical renders the base theme\'s page '
      . 'composition, so a missing placement is a hole in the page — the '
      . 'off-canvas menu, the search overlay or the admin tabs simply never '
      . 'appear, on a site that otherwise installs and renders cleanly.',
    );
  }

  /**
   * Every theme ships the declared 16-block roster, by name.
   *
   * The test above only proves the thirteen agree; if all drop a placement,
   * its reference moves with them. So the roster is written out here rather
   * than derived. BLOCK_ROSTER is its canonical owner
   * (docs/planning/APEX-SITE-STANDARD.md section 3 points here), and a
   * deliberate composition change is an edit to that list beside the YAML.
   *
   * Covers shipped files only; a site installed earlier keeps its old active
   * config.
   *
   * @param string $name
   *   The theme machine name.
   */
  #[DataProvider('everyThemeProvider')]
  public function testShipsTheDeclaredBlockRoster(string $name): void {
    $this->assertSame(
      self::BLOCK_ROSTER,
      $this->blockPlacementSuffixes($name),
      $name . ' does not ship the declared 16-block roster. This is the '
      . 'page composition every APEX site places, and a theme is free to '
      . 'style it but not to opt out of it. If the change is deliberate, '
      . 'edit BLOCK_ROSTER in this file in the same commit as the YAML — '
      . 'the list is the roster\'s source of truth, and moving it is how a '
      . 'composition change gets reviewed rather than absorbed.',
    );
  }

  /**
   * Every shipped block names a region its own theme declares.
   *
   * On cache rebuild, core's block_rebuild() (block.module) moves any block
   * whose region is not declared into the theme's first region and disables
   * it, warning only via Messenger (nothing in watchdog, nothing on
   * `drush cr`). A stale region name therefore silently deletes site chrome.
   *
   * Applied to the base theme too, since every vertical derives from it.
   *
   * @param string $name
   *   The theme machine name.
   */
  #[DataProvider('everyThemeProvider')]
  public function testPlacesEveryBlockInADeclaredRegion(string $name): void {
    $regions = array_keys($this->info($name)['regions'] ?? []);
    $this->assertNotEmpty($regions, $name . ' declares regions.');

    $offenders = [];
    foreach ($this->blockPlacementFiles($name) as $path) {
      $block = Yaml::decode((string) file_get_contents($path));
      $region = is_array($block) ? ($block['region'] ?? NULL) : NULL;
      if (!is_string($region) || !in_array($region, $regions, TRUE)) {
        $offenders[] = basename($path) . ' -> '
          . (is_string($region) ? $region : '(none)');
      }
    }

    $this->assertSame(
      [],
      $offenders,
      $name . ' places a block in a region it does not declare. On the next '
      . 'cache rebuild core moves each of these into the theme\'s first '
      . 'region and DISABLES it, permanently, warning only via a flash '
      . 'message no deploy ever reads: ' . implode('; ', $offenders),
    );
  }

  /**
   * Lists a theme's default block placement files.
   *
   * @param string $name
   *   The theme machine name.
   *
   * @return list<string>
   *   Absolute paths, sorted.
   */
  private function blockPlacementFiles(string $name): array {
    $found = glob(
      $this->themesRoot() . '/' . $name . '/config/optional/block.block.*.yml',
    ) ?: [];
    // sort() already reindexes, so the list is a list.
    sort($found);

    return $found;
  }

  /**
   * Reduces a theme's block placements to their theme-independent suffixes.
   *
   * `block.block.apex_saas_offcanvas.yml` becomes `offcanvas`, so the twelve
   * verticals and the base can be compared as sets.
   *
   * @param string $name
   *   The theme machine name.
   *
   * @return list<string>
   *   The suffixes, sorted.
   */
  private function blockPlacementSuffixes(string $name): array {
    $prefix = 'block.block.' . $name . '_';
    $suffixes = [];
    foreach ($this->blockPlacementFiles($name) as $path) {
      $file = basename($path);
      $this->assertStringStartsWith(
        $prefix,
        $file,
        $name . ' ships ' . $file . ', whose id is not namespaced to the '
        . 'theme. Core keys block entities globally, so two themes sharing an '
        . 'id collide on any site that installs both.',
      );
      $suffixes[] = substr($file, strlen($prefix), -strlen('.yml'));
    }
    sort($suffixes);

    return $suffixes;
  }

  /**
   * Each vertical feeds its typeface identity into the names the base READS.
   *
   * The base consumes --apex-font-global and --apex-font-heading; a vertical
   * declaring other names leaves its typeface identity inert.
   *
   * The layer assertion is load-bearing: apex_font writes the owner's font
   * into @layer apex.base, above apex.tokens (modules/apex/css/base/
   * apex-layers.css), so a layered default stays overridable while an
   * un-layered one would beat it at any specificity (CSS Cascade L5).
   *
   * Consumed names are read from the base's stylesheets, not hardcoded.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testFeedsTheFontNamesTheBaseTheme(string $name): void {
    $consumed = $this->fontNamesConsumedByBaseTheme();
    foreach (['--apex-font-global', '--apex-font-heading'] as $required) {
      $this->assertContains(
        $required,
        $consumed,
        'The base theme no longer reads ' . $required
        . ' — update this contract instead of deleting the assertion.',
      );
    }

    $path = $this->themesRoot() . '/' . $name . '/css/base/variables.css';
    $this->assertFileExists($path);
    $css = (string) file_get_contents($path);

    foreach (['--apex-font-global', '--apex-font-heading'] as $required) {
      $this->assertMatchesRegularExpression(
        '/^\s*' . preg_quote($required, '/') . '\s*:/m',
        $css,
        $name . ' declares a font stack but never feeds ' . $required
        . ', so its typeface identity never reaches the page.',
      );
    }

    $this->assertMatchesRegularExpression(
      '/@layer\s+apex\.tokens\s*\{[^{]*:root\s*\{[^}]*'
      . '--apex-font-global\s*:[^}]*--apex-font-heading\s*:[^}]*\}/s',
      $css,
      $name . ' must map the font contract inside @layer apex.tokens. '
      . 'Un-layered, it beats apex_font and takes the site owner\'s font '
      . 'setting away.',
    );
  }

  /**
   * A vertical declares no --apex-font-* name the base theme never reads.
   *
   * A name in the shared --apex-font-* namespace reads as a contract name, so
   * a dead alias looks like working wiring. The allowed set is read from
   * apex_theme's own stylesheets. Vertical-namespaced tokens
   * (--apex-<vertical>-font-*) are untouched.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testDeclaresNoFontNameTheBaseIgnores(string $name): void {
    $consumed = $this->fontNamesConsumedByBaseTheme();
    $this->assertNotEmpty(
      $consumed,
      'Could not read any --apex-font-* name out of the base theme\'s CSS — '
      . 'the derivation broke, so this test would fail everything.',
    );

    $offenders = [];
    $root = $this->themesRoot() . '/' . $name . '/css';
    if (!is_dir($root)) {
      $this->markTestSkipped($name . ' ships no CSS directory.');
    }

    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
    );
    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'css') {
        continue;
      }
      $css = $this->stripCssComments((string) file_get_contents(
        $file->getPathname(),
      ));
      $matches = [];
      preg_match_all('/(--apex-font-[a-z0-9-]+)\s*:/', $css, $matches);
      foreach (array_unique($matches[1]) as $declared) {
        if (!in_array($declared, $consumed, TRUE)) {
          $offenders[] = basename($file->getPathname()) . ' ' . $declared;
        }
      }
    }

    $this->assertSame(
      [],
      $offenders,
      $name . ' declares a name in the shared --apex-font-* namespace that '
      . 'apex_theme never reads, so it feeds nothing and only looks like it '
      . 'does. Put sub-theme-local tokens under --'
      . str_replace('_', '-', $name) . '-font-* instead: '
      . implode('; ', $offenders),
    );
  }

  /**
   * A vertical never restates a typography property the base already owns.
   *
   * The parent ships the type scale and apex_typography injects it as a site
   * setting, so a vertical restating font-family, font-weight, font-size or
   * line-height on bare `body` / `h1..h6` is either dead (base rules are
   * un-layered and beat layered ones) or overrides the site owner.
   *
   * The owned property set is read from every base typography stylesheet,
   * layered or not: ownership is about who ships the feature, not who wins
   * the cascade.
   *
   * @param string $name
   *   The sub-theme machine name.
   */
  #[DataProvider('subThemeProvider')]
  public function testDoesNotRestateParentOwnedTypography(string $name): void {
    $owned = $this->typographyOwnedByBaseTheme();
    // Non-empty is not enough: the `@media print` block declares
    // page-break-after / orphans / widows on h1..h6, so the guard names the
    // properties that constitute ownership.
    $mustOwn = [
      'body' => ['font-family', 'line-height'],
      'heading' => ['font-family', 'font-weight', 'font-size', 'line-height'],
    ];
    foreach ($mustOwn as $kind => $properties) {
      $this->assertNotEmpty(
        $owned[$kind] ?? [],
        'Could not read the base theme\'s bare-' . $kind . ' rules — the '
        . 'derivation broke, so this test would pass vacuously.',
      );
      foreach ($properties as $property) {
        $this->assertContains(
          $property,
          $owned[$kind],
          'The base theme no longer declares ' . $property . ' on bare '
          . $kind . ', so this test would stop forbidding it in the twelve '
          . 'verticals. Either the base moved that declaration (update this '
          . 'list and say where it went) or the derivation broke. Do not '
          . 'delete the assertion: the verticals still must not restate it.',
        );
      }
    }
    // Both kinds are guarded because they come from different files: the
    // 'body' properties from apex-base.css and apex-normalize.css, the
    // 'heading' ones from css/typography/apex-typography-base.css alone.
    $offenders = [];
    $root = $this->themesRoot() . '/' . $name . '/css';
    if (!is_dir($root)) {
      $this->markTestSkipped($name . ' ships no CSS directory.');
    }

    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
    );
    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'css') {
        continue;
      }
      $offenders = array_merge($offenders, $this->restatedTypography(
        (string) file_get_contents($file->getPathname()),
        $owned,
        basename($file->getPathname()),
      ));
    }

    $this->assertSame(
      [],
      $offenders,
      $name . ' restates typography apex_theme already owns, and since the '
      . 'base moved into @layer apex.tokens the danger has INVERTED: a '
      . 'vertical rule in apex.base or above now WINS, so it overrides the '
      . 'site owner\'s own apex_typography setting instead of being dead. '
      . 'Feed --apex-font-* from css/base/variables.css instead: '
      . implode('; ', $offenders),
    );
  }

  /**
   * Control: print is exempt, the same restatement on screen is not.
   *
   * The brief's allow-list lets `@media print` keep fixed sizes (the
   * verticals print body at 11pt). The exemption must not leak: the same
   * declaration outside print, or under a print query that also matches a
   * screen, still goes red.
   */
  public function testOnlyPrintOnlyRestatementsAreExempt(): void {
    $owned = ['body' => ['font-size'], 'heading' => ['font-size']];

    $this->assertSame([], $this->restatedTypography(
      '@media print { @layer apex.base { body { font-size: 11pt; } } }',
      $owned,
      'print.css',
    ));
    $this->assertSame(
      ['screen.css [body] font-size'],
      $this->restatedTypography(
        '@layer apex.base { body { font-size: 11pt; } }',
        $owned,
        'screen.css',
      ),
    );
    $this->assertSame(
      ['mixed.css [h1] font-size'],
      $this->restatedTypography(
        '@media print, screen { h1 { font-size: 2rem; } }',
        $owned,
        'mixed.css',
      ),
    );
  }

  /**
   * Lists the owned typography properties a stylesheet restates.
   *
   * @param string $css
   *   The raw stylesheet.
   * @param array<string, list<string>> $owned
   *   Owned property names keyed by 'body' and 'heading'.
   * @param string $label
   *   The file name used in each offender line.
   *
   * @return list<string>
   *   One "file [selector] property" line per restatement.
   */
  private function restatedTypography(string $css, array $owned, string $label): array {
    $offenders = [];
    foreach ($this->ruleBlocks($this->stripCssComments($css)) as [$selector, $body]) {
      $kind = $this->bareElementKind($selector);
      if ($kind === NULL) {
        continue;
      }
      foreach (explode(';', $body) as $declaration) {
        if (!str_contains($declaration, ':')) {
          continue;
        }
        $property = trim(explode(':', $declaration, 2)[0]);
        if (in_array($property, $owned[$kind], TRUE)) {
          $offenders[] = $label . ' [' . $selector . '] ' . $property;
        }
      }
    }
    return $offenders;
  }

  /**
   * Reads which typography properties the base theme owns.
   *
   * Every base stylesheet counts, layered or not: skipping layered files
   * would let a layer change empty the heading set and pass vacuously.
   *
   * @return array<string, list<string>>
   *   Owned property names keyed by 'body' and 'heading'.
   */
  private function typographyOwnedByBaseTheme(): array {
    $owned = ['body' => [], 'heading' => []];
    $root = $this->themesRoot() . '/' . self::BASE_THEME . '/css';
    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
    );

    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'css') {
        continue;
      }
      $css = $this->stripCssComments((string) file_get_contents(
        $file->getPathname(),
      ));
      foreach ($this->ruleBlocks($css) as [$selector, $body]) {
        $kind = $this->bareElementKind($selector);
        if ($kind === NULL) {
          continue;
        }
        foreach (explode(';', $body) as $declaration) {
          if (!str_contains($declaration, ':')) {
            continue;
          }
          $property = trim(explode(':', $declaration, 2)[0]);
          if ($property !== '' && !in_array($property, $owned[$kind], TRUE)) {
            $owned[$kind][] = $property;
          }
        }
      }
    }

    return $owned;
  }

  /**
   * Classifies a selector list as targeting bare body or bare headings.
   *
   * `:where()` is unwrapped first — the base wraps its element rules in it to
   * make them cheap to override, which changes specificity but not which
   * elements are matched, and matching is all that decides ownership here.
   *
   * @param string $selector
   *   The selector list.
   *
   * @return string|null
   *   'body', 'heading', or NULL when the selector targets anything else.
   */
  private function bareElementKind(string $selector): ?string {
    $selector = trim($selector);
    if ($selector === '' || str_starts_with($selector, '@')) {
      return NULL;
    }
    if (preg_match('/^:where\((.*)\)$/s', $selector, $unwrapped) === 1) {
      $selector = $unwrapped[1];
    }

    $parts = array_filter(array_map('trim', explode(',', $selector)));
    if ($parts === []) {
      return NULL;
    }

    $headings = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
    $allBody = TRUE;
    $allHeadings = TRUE;
    foreach ($parts as $part) {
      $allBody = $allBody && $part === 'body';
      $allHeadings = $allHeadings && in_array($part, $headings, TRUE);
    }

    return match (TRUE) {
      $allBody => 'body',
      $allHeadings => 'heading',
      default => NULL,
    };
  }

  /**
   * Yields every innermost rule block as [selector, declarations].
   *
   * Blocks inside a print-only `@media` (e.g. `@media print`) are skipped:
   * the brief's allow-list lets print keep fixed sizes, and print rules do
   * not decide on-screen ownership either. The enclosing at-rules are
   * tracked by brace depth, so nesting under `@layer` is seen too.
   *
   * @param string $css
   *   Comment-free CSS.
   *
   * @return list<array{string, string}>
   *   The rule blocks outside print-only media.
   */
  private function ruleBlocks(string $css): array {
    $blocks = [];
    $stack = [];
    $prelude = '';
    $length = strlen($css);

    for ($i = 0; $i < $length; $i++) {
      $char = $css[$i];
      if ($char === '{') {
        $stack[] = trim(preg_replace('/\s+/', ' ', $prelude) ?? '');
        $prelude = '';
        continue;
      }
      if ($char === '}') {
        $selector = array_pop($stack) ?? '';
        $inPrint = array_filter(
          $stack,
          static fn(string $outer): bool => preg_match('/^@media\s+(only\s+)?print\s*(and\b.*)?$/i', $outer) === 1,
        ) !== [];
        // An innermost block holds declarations, not nested rules.
        if (!$inPrint && !str_starts_with($selector, '@') && $selector !== '') {
          $blocks[] = [$selector, $prelude];
        }
        $prelude = '';
        continue;
      }
      if ($char === ';' && $stack === []) {
        // A top-level statement such as `@import` or `@layer a, b;`.
        $prelude = '';
        continue;
      }
      $prelude .= $char;
    }

    return $blocks;
  }

  /**
   * Removes CSS comments so braces inside them cannot confuse the parser.
   *
   * @param string $css
   *   Raw stylesheet contents.
   *
   * @return string
   *   The stylesheet without comments.
   */
  private function stripCssComments(string $css): string {
    return preg_replace('#/\*.*?\*/#s', '', $css) ?? $css;
  }

  /**
   * Collects every --apex-font-* name the base theme's CSS actually reads.
   *
   * @return list<string>
   *   The custom-property names appearing inside var() in apex_theme's CSS.
   */
  private function fontNamesConsumedByBaseTheme(): array {
    $names = [];
    $root = $this->themesRoot() . '/' . self::BASE_THEME . '/css';
    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
    );

    foreach ($files as $file) {
      if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'css') {
        continue;
      }
      $matches = [];
      preg_match_all(
        '/var\(\s*(--apex-font-[a-z0-9-]+)/',
        (string) file_get_contents($file->getPathname()),
        $matches,
      );
      $names = array_merge($names, $matches[1]);
    }

    return array_values(array_unique($names));
  }

  /**
   * Provides the base theme plus every sub-theme.
   *
   * @return array<string, array{string}>
   *   Test cases keyed by theme name.
   */
  public static function everyThemeProvider(): array {
    $cases = [self::BASE_THEME => [self::BASE_THEME]];
    foreach (self::SUB_THEMES as $name) {
      $cases[$name] = [$name];
    }

    return $cases;
  }

  /**
   * Decodes a theme's info.yml.
   *
   * @param string $name
   *   The theme machine name.
   *
   * @return array<string, mixed>
   *   The decoded manifest.
   */
  private function info(string $name): array {
    $decoded = Yaml::decode((string) file_get_contents($this->infoPath($name)));

    return is_array($decoded) ? $decoded : [];
  }

  /**
   * Builds the path to a theme's info.yml.
   *
   * @param string $name
   *   The theme machine name.
   *
   * @return string
   *   The absolute path.
   */
  private function infoPath(string $name): string {
    return $this->themesRoot() . '/' . $name . '/' . $name . '.info.yml';
  }

  /**
   * Returns the themes directory that holds all 13 themes.
   *
   * @return string
   *   The absolute path to the themes root.
   */
  private function themesRoot(): string {
    return dirname(__DIR__, 4);
  }

}
