# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.2] - 2027-01-01

### Fixed

- **The close button of a message inside a form stays after an Ajax request.** Drupal detaches behaviors before a form sends an Ajax request, and the theme removed the button at that moment without adding it back.

## [1.0.1] - 2026-12-31

### Fixed

- **Printed links and abbreviations show their address and title in brackets again.** On paper each link printed the word "button" before its address, and each abbreviation printed "reset" before its title.
- **A menu block with its title turned off is still named for screen readers.** When the APEX block title mode is "none", the menu and secondary menu templates printed no heading but still pointed `aria-labelledby` at it. The navigation is now named by the block label with `aria-label` in that case.
- **Views lists and the layout picker no longer repeat their attributes.** The Views list template printed the view's attributes on both the wrapper and the list, and the layout picker printed one set of attributes on both of its lists, so an id could appear twice on a page. Each list now prints its own attributes, and only one list keeps the id.
- **A logo shown twice on one page no longer repeats its ids.** When the theme's default logo is inlined by two branding blocks (header and footer), each copy's SVG ids and the references to them get the block's id as a suffix, so the page has no duplicate id.
- **Focused links and fields stay clear of the sticky navigation.** The scroll margin that kept jumped-to elements (anything with an id) below a sticky nav now also covers links, buttons, form fields, `summary` and `[tabindex]`, so a control reached by Tab or scrolled into view is not hidden under it (WCAG 2.4.11). It uses the same `--apex-scroll-offset`, which apex_style writes.

### Added

- **`--apex-offset-top`** (0px) in `@layer apex.tokens`: the height of a fixed admin bar at the top of the window. apex_style's admin-offset.js (APEX 1.0.1) writes it for users who have Toolbar or Navigation; the sticky navigation and sticky header stick at that value.

## [1.0.0] - 2026-12-13

### Added

- **Display sizes and three more weights.** `--apex-display-sm`, `-md`, `-lg`, `-xl` and `-2xl` (60 to 152 px at 1400 px, 32 to 48 px at 320 px, linear between) plus `--apex-leading-display` (1.1) for hero titles, big numbers and glyphs above `--apex-text-4xl`. They are a separate family: the generated type scale is unchanged and FluidScaleCalculator does not write them. Weights `--apex-font-extralight` (200), `--apex-font-light` (300) and `--apex-font-extrabold` (800).
- **New APEX mark.** `logo.svg` is the new square mark (four paths, `viewBox` only, no width/height), and `favicon.ico` (16/32/48), `favicon-16x16.png`, `favicon-32x32.png`, `android-chrome-192x192.png`, `android-chrome-512x512.png` and `apple-touch-icon.png` (180 px, opaque `#E9F2F8`) are rendered from it. Nothing in the theme prints the apple-touch or android-chrome links yet.
- **Leading roles derive from the typography setting.** `--apex-leading-tight`, `-snug`, `-normal` and `-relaxed` are now ratios (0.8333, 0.9167, 1, 1.0833) of the body line height times the font adjustment, declared on `:root` and `.apex-page` so they resolve where the owner's value is written. `--apex-leading-none` stays 1.
- **`--apex-body-line-height` and `--apex-font-lh-adjust` have defaults** in `@layer apex.tokens` (`var(--apex-leading-base)` and `1`), so consumers carry no inline fallback.
- **`--apex-target-spacing-min`** (the WCAG 2.5.8 spacing minimum, derived from `--apex-interactive-min-size`). Spacing between stacked links comes from this token, not from a line height.
- **`--apex-stacked-link-row-gap`**, declared on `.apex-field--items-stacked`. The stacked-link spacing rules now live in apex_form (the class's only emitter), which reads this token; the duplicate rules in `apex-base.css` are gone. `--apex-text-2xs` now defaults to `0.875rem`, the scale's value, and `:where(body)` takes `font-size: var(--apex-text-base)`.
- **A hero title channel.** `.apex-hero h1` is `--apex-h1-font-size` times `--apex-hero-title-scale` (default 1). Sub-themes do not set their own hero title size.

### Fixed

- **Header and breadcrumb no longer exceed a phone's width.** A long site name
  wraps inside the branding block, and the last breadcrumb item shrinks to the
  row and ends in an ellipsis (`header.css`, `breadcrumb.css`).
- **Blockquote and figcaption text no longer loses contrast to `opacity`.** The scheme checks measure text at full opacity; the 0.8 and 0.7 opacity tokens then dropped 50 and 79 of 684 signature-scheme text/background pairs below 4.5:1. The two rules set no opacity now. `TextContrastAfterOpacityDriftTest` computes the effective contrast for every signature pair.

### Added (type utilities)

- **`.lede`, `.kicker`, `a.more` and `.pull`** in `css/typography/apex-typography-base.css`, in `@layer apex.components`, moved up from the fwc_apex site theme. Pinned by `TypeUtilityClassesDriftTest`.

### Added (core popups)

- **Core popups (jQuery UI dialogs) are styled.** `apex_theme.info.yml` extends `core/drupal.dialog` with the new `apex_theme/core-dialog` library (`css/components/core-dialog.css`), so the CSS loads only when a popup opens and every sub-theme inherits it. Unlayered on purpose, since core's jQuery UI theme style sheet is unlayered and stays loaded for autocomplete. Colors are CSS system colors (Canvas, CanvasText) for now; scheme colors need `.ui-dialog` in the module's cascade-root companion list. Pinned by `UiDialogCssDriftTest`. Moved here from the dc_apex test copy. Not rendered from this tree yet: QA must open a core popup (for example node 248 on newdc) at 375, 768 and 1440 px.

### Fixed (core pages outside the page wrapper)

- **The maintenance (site offline) page is inside the `.apex-page` scope.** Every base, form and typography rule is scoped to `.apex-page` on purpose, so the admin toolbar and off-canvas UI core prints on a front-end page are never restyled; the theme styles no `body` or `:root` beyond tokens. `maintenance-page.html.twig` printed no wrapper, so the offline page got none of the theme. It now prints `#apex-page.apex-page` and attaches the new `apex_theme/maintenance-page` library (`css/pages/maintenance-page.css`). Status messages print from `page.highlighted`, core's key; the old `page.highlight` was always empty there. Core renders this page without module page attachments, so no scheme loads and colors fall back to the browser's. Pinned by `MaintenancePageWrapperDriftTest`. Not rendered yet: QA must put a site in maintenance mode and view it as an anonymous visitor at 375, 768 and 1440 px.
- **Local action links are a valid list and have their own CSS.** `block--local-actions-block.html.twig` now prints `nav.action-links > ul.action-links__list` around the `<li>` items, and `apex_theme/action-links` ships `css/components/action-links.css`, which draws each `.button-action` with the button tokens (the base button set skips anything inside `<nav>`). Pinned by `LocalActionsMarkupDriftTest`. Not rendered yet: QA must view a page with a local action (for example `/admin/content` under the front-end theme, or any listing with "Add" actions) as an editor.

### Changed

- Reading text takes its size and line height from the typography setting, so it follows auto or fixed. Item lists and search results use the leading tokens instead of fixed numbers.

### Removed

- **The fixed 1.7 line height on stacked field items.** Link spacing no longer depends on a line height.
- **`theme-settings.php` (Drupal 12).** Core deprecates the file in
  drupal:11.5.0 and removes it from drupal:12.0.0
  (https://www.drupal.org/node/3587273).
  The theme's copy held no code; the settings form is built by the
  `apex_theme_settings` module. `NoThemeSettingsPhpDriftTest` keeps any theme
  from shipping one again.

### Fixed

- **Filled controls ring at 3:1 on their region (WCAG 2.4.7, 1.4.11).** A
  button's focus ring is drawn outside its fill, on the region, but took
  `currentcolor` (the button's own text): 1.17:1 for Save on Gallery White
  dark. The button set (`apex-base.css`, which the header utility buttons
  and apex_form's file upload button share) and the menu toggle (`apex-svg-toggle.css`) set
  `--apex-focus-ring-color` to the region text on their own elements; the
  source stays `currentcolor` for links. The menu toggle now rings on
  `:focus-visible`, not on every click.
- **The selected vertical tab reads under a dark scheme.** The un-layered
  style sheet of core's `core/drupal.vertical-tabs` library painted its
  title `#000` (1.24:1 on Gallery White dark) and beat apex_form's layered
  tab layout; the theme now drops it through `libraries-override`, as it
  does for the progress bar and the password meter.
- **Form control borders reach 3:1 (WCAG 2.1 1.4.11).** Text inputs,
  textareas and selects bordered in `--r-border`, which the scheme engine aims
  at dividers (1.22-1.45:1 against a field, measured). They now read
  `--apex-form-border-color`, declared once at the color boundary in
  `apex-variables-regions.css`: the region border with 78% of the region text
  mixed in, the smallest share that reaches 3:1 against the field and the
  region in every shipped scheme, mode and ground set (a light off-canvas
  navigation decides it), and the text color under `prefers-contrast: more`. Fieldset
  frames, rules and every other `--r-border` use are unchanged. A focused
  text input, textarea or select now draws the theme focus ring
  (`:focus-visible`, WCAG 2.4.7), as buttons and checkboxes already did.
- The region text rule (`apex-variables-regions.css`) no longer reaches a
  CKEditor 5 editable (`.ck-content`), where it painted light text on the
  editor's white box under a dark scheme. apex_form feeds CKEditor's own
  color variables from the same region tokens. `:where()` keeps the rule's
  specificity unchanged everywhere else.

### Added

- **Shared node → image → alt → excerpt pipeline** in `apex_theme.theme`, for the front-page bands sub-themes build from real content. Base-theme `.theme` files are loaded before the active sub-theme's by `ThemeInitialization::loadActiveTheme()`, so these are in scope for every sub-theme's preprocess:
  - `_apex_theme_helper_promoted_nodes($metadata, $limit)`: published, access-checked, promoted nodes, **newest first in the query's own order** (not `loadMultiple()`'s ID order), each resolved to the request's translation, with `node_list` + `user.node_grants:view` cacheability collected. Returns an empty list when `node` is not installed, so a sub-theme still renders on a site with no node storage.
  - `_apex_theme_helper_node_image($node, $metadata, $image_style = 'wide')`: first non-empty image field discovered from the field definitions (not a hardcoded `field_image`), **skipping any image with no editor-written alt text**. A theme that invents alt text has described a picture it has never seen; this is the honesty guard `apex_nonprofit` and `apex_cultural` pin with tests.
  - `_apex_theme_helper_image_url($file, $metadata, $image_style)`: image-style URL with the original file as fallback when the style has been deleted.
  - `_apex_theme_helper_node_excerpt($node, $length)`: body summary, else truncated body, flattened to plain text. `$length` is deliberately required: the right cut is a fact about the calling component's tile, not a parent-owned default.
  - `_apex_theme_helper_node_url($node, $metadata)`: canonical URL via `toString(TRUE)` so the URL's own bubbleable metadata reaches the page cache.
  - `_apex_theme_helper_apply_cacheability($variables, $metadata)`: applies collected metadata through a local render array, avoiding the PHPStan `parameterByRef.type` widening that `CacheableMetadata::applyTo()`'s untyped `array &$build` causes.

### Changed

- `apex_saas`, `apex_nonprofit` and `apex_cultural` now derive their front-page bands from the above instead of each carrying a private copy (~200 lines of duplication removed). One-source-of-truth: the promoted-node pick, the alt guard and the `wide` image style are now stated once. Each vertical keeps only its own decisions: the scan depth, the excerpt length, and what it refuses to render.

### Fixed

- **`use Drupal\node\NodeInterface;` was missing from `apex_theme.theme`, and a `.theme` file has no namespace, so every bare `NodeInterface` in it resolved to the global `\NodeInterface`, which exists nowhere.** PHP returns FALSE for `instanceof` against a class that does not exist, so `_apex_theme_helper_promoted_nodes()`'s guard skipped every node and the function returned an empty list. Introduced by commit `c161b7966` (this lane's, 2026-08-16). A scripted edit that removed an import it had not added, and caught by PHPStan as 14 errors across the file. Proved live rather than argued: on `studio.local`, `$node instanceof \NodeInterface` is `false` while `$node instanceof \Drupal\node\NodeInterface` is `true`, and with the import restored the helper returns the promoted node it should. Pinned by `ThemeFileClassImportsTest`, which reads every `.theme` file in the tree and fails by name for any class named bare and not imported; mutation-probed by removing the import and confirming it goes red.

### Corrected: this section described behavior that has never rendered

- **Nothing calls these helpers.** The "Changed" entry above, and the matching entries in `apex_saas`, `apex_studio`, `apex_corporate` and `apex_associations`, name functions such as `_apex_studio_helper_more_from_this_site()` and `_apex_corporate_helper_related_solutions()` **which do not exist in any `.theme` file**. Measured 2026-08-16: a grep across `themes/` for `_apex_theme_helper_promoted_nodes` finds only these CHANGELOG lines and one Twig comment, with no call site, while the same grep finds `function apex_studio_preprocess_page` in those files, so the search is sound and the absence is real.
- So the missing import above **broke nothing a visitor could see**: the pipeline it belongs to has no consumers. The helpers are correct, tested and unused. Whether the front-page bands should be wired to them is a decision for the maintainer, not something to be inferred from a changelog, and until it is made, this file should not claim they are.

### Fixed

- **Retired 232 phantom CSS custom properties across all 13 themes.** `--r-bg`, `--r-bg-elevated`, `--r-text-muted`, `--apex-space-md`, `--apex-space-sm` and `--apex-space-lg` are defined nowhere in the repo, and an unresolved `var()` with no fallback invalidates the whole declaration at computed-value time, so those surfaces never painted at all, silently and with no console error. The real names are `--r-background` and the `-s`/`-m`/`-l` steps of the scale in `css/base/apex-tokens.css`; the two that have no counterpart to rename to (`--r-bg-elevated`, `--r-text-muted`) are now derived with `color-mix()` from the variables that do exist. Renamed inside `var()` only, so the docblocks recording the historical bug stay accurate.
- **Rescoped the phantom selectors in `css/layout/apex-layout.css`.** `.apex-region--overlay`, `.apex-region--child`, `.apex-region__inner` and `.apex-container--nav` are printed by no template. The overlay width exception now reads `.apex-overlay .apex-container__inner` and the print rule `.apex-overlay, .apex-nav--main` (the latter printed by both `_nav-primary` and `_nav-offcanvas`); the child-region rule was deleted, because the markup has no such concept.
- **Corrected the record on `.apex-region--<name>`: it is NOT phantom.** `templates/layout/region.html.twig:21` emits `'apex-region--' ~ region|clean_class` for every region without a passthrough override, so `.apex-region--content`, `--hero`, `--title`, `--sidebar-first`/`-second` and `--top-first`/`-second`/`-third` are all real and all in the live DOM (verified on `thm.local`: `class="region apex-region apex-region--content"`). Only the five regions with passthrough overrides: `header`, `nav_primary`, `nav_offcanvas`, `overlay_search`, `overlay_login` emit no such class. The 125 uses in `apex_saas`, `apex_university` and `apex_government` were therefore left alone rather than swept.

## [1.0.0-alpha1] - 2026-04-27

Initial public alpha. Tagged for v1.0 production-readiness gate (Phase 0 of the APEX v1.0 launch plan).

### Added

- Module shipped as part of the APEX v1.0 alpha. Feature set, services, and integration points captured in the module's `README.md`.

### Notes

- Phase 0 work toward production-readiness (tests, full PHPDoc, security audit, performance audit, docs polish) tracked in W2: apex-v1-readiness.
