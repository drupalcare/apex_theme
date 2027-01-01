# APEX Theme

APEX Theme (front-end). A minimal base theme for Drupal 11.3+ focused on
front-end presentation. It provides region structure and settings powered by
APEX modules. Admin UI theming is not the focus; enable apex and its sub-modules
for full functionality.

- Documentation: [docs.flashwebcenter.com/apex-theme](https://docs.flashwebcenter.com/apex-theme)
- Live demo: [apex.flashwebcenter.com/the-theme](https://apex.flashwebcenter.com/the-theme)


## Overview

APEX Theme is part of the [APEX design
system](https://www.drupal.org/project/apex), a Drupal 11.3+ design system
providing region-aware tokens, runtime color schemes, accessibility, and
editorial controls. APEX Theme is a minimal base theme focused on front-end
presentation. It provides region structure and settings powered by APEX modules.
Admin UI theming is not the focus; enable apex and its sub-modules for full
functionality.


## Requirements

- Drupal core `^11.3 || ^12`
- PHP 8.3 or later
- The APEX modules listed under Dependencies below


## Installation

The `drush` commands here need Drush 13. Without it, install APEX Theme and
set it as default on the Appearance page, and clear caches at Configuration >
Development > Performance.

```bash
composer require drupal/apex_theme
drush theme:enable apex_theme
drush config:set system.theme default apex_theme
drush cr
```


## Upgrading

Rebuild caches after an update (`drush cr`), so browsers get the new scripts.


## Configuration

Most APEX module settings live under the active theme's settings page
(`/admin/appearance/settings/<theme>`). Module-specific configuration UI, when
present, is reachable from the same path or from `/admin/config/apex/*`. See
module source for the full list of theme-settings keys this module owns.


## Usage

See the [APEX documentation hub](https://apex.flashwebcenter.com) for end-to-end
usage, screenshots, and integration examples.

Icons offered by the editor's Icon button live in `wysiwyg-icons/` (file name =
icon name). A sub-theme can add or replace icons with its own `wysiwyg-icons/`
folder. Clear caches after adding files.

A sub-theme can load a page's CSS only on that page. Put each page file in its
own library, then map libraries to `<body>` classes in the sub-theme's
`.info.yml`:

```yaml
apex-page-libraries:
  my_theme/page-home: [page-home]
  my_theme/page-work: [page-work, 'page-project--*']
```

A class ending in `--*` matches that class and each of its `--` modifiers.
The base theme attaches the matching libraries on every request. Clear caches
after changing the map.


## Dependencies

- Drupal core `^11.3 || ^12`
<!-- APEX-DERIVED: dependencies -->
- `apex:apex`
- `apex:apex_theme_settings`
- `apex:apex_layout`
- `apex:apex_width`
- `apex:apex_typography`
- `apex:apex_color`
- `apex:apex_color_editor`
- `apex:apex_font`
- `apex:apex_schemes`
- `apex:apex_style`
- `apex:apex_form`
- `apex:apex_menu`
- `apex:apex_display`
- `apex:apex_a11y`
- `apex:apex_breadcrumb`
- `apex:apex_off_canvas`
- `apex:apex_overlay_search`
- `apex:apex_overlay_login`
- `apex:apex_copyright`
- `apex:apex_social`
- `apex:apex_back_to_top`
- `apex:apex_block`
<!-- /APEX-DERIVED -->


## Changelog

See [CHANGELOG.md](./CHANGELOG.md).


## Troubleshooting

**The color scheme does not apply.** A stored scheme id that no longer resolves
is nulled deliberately and silently by `ColorSchemeNegotiator`, so a renamed or
missing scheme looks like "no scheme" rather than an error. Check the scheme
named in `config/install/apex_theme.settings.yml` still exists in
`apex_schemes`.

**A theme setting appears to do nothing.** APEX settings are provided by the
`apex_*` modules, not by this theme: if the module that owns a setting is not
enabled, its control never appears and its value is never read. Enable the
`apex` suite first.

**A style rule here loses to a module's.** APEX Theme is the BASE theme (`base
theme: false`): this paragraph previously called it a sub-theme, which it is
not. It writes its own defaults into `@layer apex.tokens`, which the ladder in
`apex-layers.css` declares BEFORE `apex.base`, so a later layer outranks it and
a site owner's choice still wins. Layer rank is compared before specificity, so
adding specificity will not change the outcome. Feed the parent's custom
property instead of restating its rule.


## License

GPL-2.0-or-later. Part of the [APEX](https://www.drupal.org/project/apex) design
system.

The icons in `wysiwyg-icons/` are Google Material Symbols, Apache-2.0; see
`wysiwyg-icons/LICENSE-APACHE.txt`.
