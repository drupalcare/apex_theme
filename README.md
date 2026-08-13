# APEX Theme

APEX Theme (front-end). A minimal base theme for Drupal 11.1+ focused on front-end presentation. It provides region structure and settings powered by APEX modules. Admin UI theming is not the focus; enable apex and its sub-modules for full functionality.

## Overview

APEX Theme is part of the [APEX design system](https://www.drupal.org/project/apex) — a Drupal 11.1+ design system providing region-aware tokens, runtime color schemes, accessibility, and editorial controls. APEX Theme APEX Theme (front-end). A minimal base theme for Drupal 11.1+ focused on front-end presentation. It provides region structure and settings powered by APEX modules. Admin UI theming is not the focus; enable apex and its sub-modules for full functionality.

## Installation

```bash
composer require drupal/apex
drush en apex_theme
```

## Configuration

Most APEX module settings live under the active theme's settings page (`/admin/appearance/settings/<theme>`). Module-specific configuration UI, when present, is reachable from the same path or from `/admin/config/apex/*`. See module source for the full list of theme-settings keys this module owns.

## Usage

See the [APEX documentation hub](https://apex.flashwebcenter.com) for end-to-end usage, screenshots, and integration examples. Module-specific authoring guidance pending Phase 5 docs polish per [W2 v1-readiness](../../../../docs/planning/workstreams/2-apex-v1-readiness.md).

## Dependencies

- Drupal core `^11.1`
- apex:apex
- apex_theme_settings:apex_theme_settings
- apex_layout:apex_layout
- apex_width:apex_width
- apex_typography:apex_typography
- apex_color:apex_color
- apex_color_editor:apex_color_editor
- apex_font:apex_font
- apex_schemes:apex_schemes
- apex_style:apex_style
- apex_form:apex_form
- apex_menu:apex_menu
- apex_display:apex_display
- apex_a11y:apex_a11y
- apex_breadcrumb:apex_breadcrumb
- apex_off_canvas:apex_off_canvas
- apex_overlay_search:apex_overlay_search
- apex_overlay_login:apex_overlay_login
- apex_copyright:apex_copyright
- apex_social:apex_social

## Screenshots

_Pending Phase 5 docs polish per [W2 v1-readiness](../../../../docs/planning/workstreams/2-apex-v1-readiness.md)._

## Changelog

See [CHANGELOG.md](./CHANGELOG.md).

## Troubleshooting

_Pending Phase 5 docs polish. For now, see [APEX-KNOWLEDGE-BASE.md](../../../../docs/APEX-KNOWLEDGE-BASE.md) and the [APEX briefing](../../../../docs/APEX-BRIEFING.md)._

## License

GPL-2.0-or-later. Part of the [APEX](https://www.drupal.org/project/apex) design system.
