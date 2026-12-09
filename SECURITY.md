# Security policy

## Reporting a vulnerability

**Do not open a public issue for a security problem.** Drupal.org runs the
disclosure process for every project in its repository, including this one:

- <https://www.drupal.org/security-team/report-issue>

Report it there. Issues filed against this project's public queue are visible
to everyone the moment they are saved, which is the one thing a vulnerability
report must not be.

## Supported versions

Only the most recent stable release receives security fixes. APEX Theme has no
long-term-support branch and does not backport to older minors.

`core_version_requirement: ^11.3 || ^12`. A site on an unsupported Drupal core
version is unsupported here too, whatever version of this theme it runs.

## What a theme can and cannot do here, measured

A theme's attack surface is smaller than a module's and it is worth being
precise about where this one's actually is, rather than reciting a generic
checklist. Measured against the shipped tree on 2026-09-05:

| surface | count | assessment |
|---|---|---|
| PHP files that ship | 2 | `apex_theme.theme` and the sub-theme starter's `.theme`. `scripts/` holds four more and is `export-ignore`d, so it never reaches a site. |
| Twig templates | 139 | |
| `\|raw` filters in Twig | 5 | all five are SVG icons, see below |
| `innerHTML` in JS | 1 | `js/components/messages.js:84`, a hardcoded literal string with no interpolation of any kind |
| forms defined by the theme | 0 | the theme defines no route, no controller and no form; the `apex_theme_settings` module extends core's existing theme-settings form |

### The five `|raw` sites, and where the trust actually comes from

This is the part worth reading, because the guarantee is **not** in this
repository.

Three of the five (`_overlay-search`, `_overlay-login`, `_nav-offcanvas`) print
`svg_bars`, which `templates/layout/page.html.twig:94` sets from
`partials/svg/_svg-bars.html.twig`: a literal authored in this theme. Nothing
outside the theme can reach it.

The other two, in `partials/_header.html.twig:56` and `:69`, print
`overlay_search_trigger_svg` and `offcanvas_trigger_svg`: **variables this
theme never sets.** They are optional overrides supplied by two APEX modules,
from a site builder's theme setting, and both are sanitized before the theme
sees them:

- `apex_overlay_search/src/Hook/ApexOverlaySearchHooks.php:112`: `$this->svgSanitizer->sanitize()`
- `apex_off_canvas/src/Hook/ApexOffCanvasHooks.php:80`: `$this->svgSanitizer->sanitize()`

So the `|raw` is trusted-by-construction, and **the construction lives in
`apex`, not here.** If either module ever passed an unsanitized value, this
theme would print it. That is stated plainly rather than glossed, because a
policy that claims a guarantee it does not own is worse than one that names the
owner.

Both variables fall back to the in-theme literal via `|default()` when the
setting is empty, so an override that fails sanitization renders the shipped
icon rather than nothing.

### Uploading a custom SVG is a privileged action

Setting a custom trigger SVG requires **Administer themes**
(`administer themes`), which is already equivalent to site takeover in Drupal:
that permission can install and enable arbitrary theme code. The sanitizer is
defense in depth for a value that a hostile actor with that permission did not
need in the first place. Do not grant it to untrusted roles.

## Sub-themes

The twelve APEX vertical sub-themes and the `apex_theme_subtheme` starter
inherit these templates. A sub-theme that overrides one of the five partials
above **inherits the obligation with it**. If you re-implement the icon
markup, keep the `|default()` fallback and do not widen `|raw` to a variable
whose provenance you have not traced to a sanitizer or a literal.
