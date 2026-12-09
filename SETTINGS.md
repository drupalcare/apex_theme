# APEX Theme Settings - Migration Documentation

> **Historical record, not current documentation.** This tracked the
> solo_v2 to apex_theme migration, which is finished. For the settings as
> they are now, see `docs/reference/apex-theme-settings.md` in the
> repository and each module's own settings form.

## Overview

This document tracks the feature migration from **solo_v2** theme (using
`apex_solo` modules) to **apex_theme** (using `apex` modules).

### Module Mapping

| Solo Module           | APEX Module         | Status                            |
| --------------------- | ------------------- | --------------------------------- |
| apex_solo             | apex                | Core module                       |
| apex_solo_a11y        | apex_a11y           | Migrated                          |
| apex_solo_ai          | apex_ai_gateway             | Migrated                          |
| apex_solo_animation   | apex_animation      | Migrated                          |
| apex_solo_block       | apex_block          | Migrated                          |
| apex_solo_breadcrumb  | apex_breadcrumb     | Migrated                          |
| apex_solo_color       | apex_color          | Migrated                          |
| apex_solo_comment     | apex_comment        | Migrated                          |
| apex_solo_copyright   | apex_copyright      | Migrated                          |
| apex_solo_display     | apex_display        | Migrated                          |
| apex_solo_font        | apex_font           | Migrated                          |
| apex_solo_form        | apex_form           | Migrated                          |
| apex_solo_injector    | apex_injector       | Migrated                          |
| apex_solo_layout      | apex_layout         | Migrated                          |
| apex_solo_menu        | apex_menu           | Migrated                          |
| apex_solo_popup_login | apex_popup_login    | Migrated                          |
| apex_solo_schemes     | apex_schemes        | Migrated                          |
| apex_solo_search      | *(none)*            | Dropped: v2 owns presentation only |
| apex_solo_sidebar     | apex_sidebar        | Migrated                          |
| apex_solo_social      | apex_social         | Migrated                          |
| apex_solo_style       | apex_style          | Migrated                          |
| apex_solo_typography  | apex_typography     | Migrated                          |
| apex_solo_width       | apex_width          | Migrated                          |
| N/A                   | apex_theme_settings | NEW - Manages theme settings form |

---

## Theme Settings Sections

### 1. Theme Blueprint (Info Section)

| Feature               | solo_v2              | apex_theme            | Module Required |
| --------------------- | -------------------- | --------------------- | --------------- |
| Blueprint description | `settings_blueprint` | `apex_settings` intro | None (theme)    |
| Region showcase       | Yes                  | Yes                   | None            |

**Status:** Done in apex_theme_settings

---

### 2. Global Site Settings (`settings_global_misc`)

#### 2.1 Layout & Dimensions Tab

| Feature                             | solo_v2 | apex_theme | Module Required |
| ----------------------------------- | ------- | ---------- | --------------- |
| Global website width (value + unit) | Yes     | Pending    | apex_width      |
| Per-content-type widths             | Yes     | Pending    | apex_width      |
| Per-node widths                     | Yes     | Pending    | apex_width      |
| Site breakpoints                    | Yes     | Pending    | apex_layout     |
| Menu breakpoints                    | Yes     | Pending    | apex_layout     |
| Region gap spacing                  | Yes     | Pending    | apex_layout     |

#### 2.2 Typography & Content Tab

| Feature                            | solo_v2 | apex_theme | Module Required |
| ---------------------------------- | ------- | ---------- | --------------- |
| Global font size                   | Yes     | Pending    | apex_typography |
| Site name font sizes (small/large) | Yes     | Pending    | apex_typography |
| Page title font sizes              | Yes     | Pending    | apex_typography |
| Date format                        | Yes     | Pending    | apex_typography |
| Google Fonts import (3 fonts)      | Yes     | Pending    | apex_style      |
| Reading mode                       | Yes     | Pending    | apex_style      |

#### 2.3 Block & Visibility Tab

| Feature                        | solo_v2 | apex_theme | Module Required |
| ------------------------------ | ------- | ---------- | --------------- |
| Block title visibility control | Yes     | Pending    | apex_block      |

#### 2.4 Comments Tab

| Feature          | solo_v2 | apex_theme | Module Required |
| ---------------- | ------- | ---------- | --------------- |
| Comment settings | Yes     | Pending    | apex_comment    |

#### 2.5 Custom Code Tab

| Feature      | solo_v2 | apex_theme | Module Required |
| ------------ | ------- | ---------- | --------------- |
| CSS injector | Yes     | Pending    | apex_injector   |
| Dynamic CSS  | Yes     | Pending    | apex_injector   |
| Dynamic JS   | Yes     | Pending    | apex_injector   |

#### 2.6 Interface Behavior Tab

| Feature                      | solo_v2 | apex_theme | Module Required |
| ---------------------------- | ------- | ---------- | --------------- |
| Color-coded system tabs      | Yes     | Pending    | apex_style      |
| Inline taxonomy display      | Yes     | Pending    | apex_style      |
| Centered login page          | Yes     | Pending    | apex_style      |
| Flip header/menu order       | Yes     | Pending    | apex_style      |
| Breadcrumb before title      | Yes     | Pending    | apex_style      |
| Scroll opacity animation     | Yes     | Pending    | apex_style      |
| Page load animation          | Yes     | Pending    | apex_style      |
| **Live Region Color Editor** | Yes     | **Done**   | apex_color      |

---

### 3. Predefined Color Schemes (`settings_predefined_theme`)

| Feature                                                   | solo_v2 | apex_theme | Module Required |
| --------------------------------------------------------- | ------- | ---------- | --------------- |
| Category selection                                        | Yes     | Pending    | apex_schemes    |
| Color scheme dropdown                                     | Yes     | Pending    | apex_schemes    |
| 50+ predefined schemes                                    | Yes     | Pending    | apex_schemes    |
| Custom schemes                                            | Yes     | Pending    | apex_schemes    |
| Conditional rules (per content type, taxonomy, role, URL) | Yes     | Pending    | apex_schemes    |

---

### 4. Apex Page (`settings_apex_page`)

| Tab                   | Feature             | solo_v2 | apex_theme | Module Required |
| --------------------- | ------------------- | ------- | ---------- | --------------- |
| CSS Classes & Styling | Custom CSS classes  | Yes     | Pending    | apex_style      |
| Animation Settings    | Page load animation | Yes     | Pending    | apex_style      |
| **Color Settings**    | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 5. Highlight Region (`settings_highlight`)

| Tab                  | Feature                            | solo_v2 | apex_theme | Module Required                      |
| -------------------- | ---------------------------------- | ------- | ---------- | ------------------------------------ |
| Region Configuration | Visibility, CSS classes, width     | Yes     | Pending    | apex_display, apex_style, apex_width |
| Accessibility        | ARIA landmark for highlight region | Yes     | Pending    | apex_a11y                            |
| **Color Settings**   | 15 color attributes                | Yes     | **Done**   | apex_color                           |

---

### 6. Login Overlay (`overlay_login` / `overlay_login`)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| Styling & Design   | CSS classes         | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 7. Search Overlay (`overlay_search` / `overlay_search`)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| Styling & Design   | CSS classes         | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 8. Header Region (`settings_header`)

| Tab                         | Feature                | solo_v2 | apex_theme | Module Required |
| --------------------------- | ---------------------- | ------- | ---------- | --------------- |
| Header Layout & Positioning | Center header          | Yes     | Pending    | apex_style      |
| Header Layout & Positioning | Stack header           | Yes     | Pending    | apex_style      |
| Header Layout & Positioning | Stack on small screens | Yes     | Pending    | apex_style      |
| Header Layout & Positioning | Flip icons/branding    | Yes     | Pending    | apex_style      |
| Branding Settings           | Logo alt text          | Yes     | Pending    | Theme           |
| Typography Settings         | Site name font sizes   | Yes     | Pending    | apex_typography |
| Typography Settings         | Site name Google font  | Yes     | Pending    | apex_font       |
| Typography Settings         | Site name animation    | Yes     | Pending    | apex_animation  |
| Accessibility               | Skip links             | Yes     | Pending    | apex_a11y       |
| **Color Settings**          | 15 color attributes    | Yes     | **Done**   | apex_color      |

---

### 9. Off-Canvas Navigation (`nav_offcanvas`)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| Styling & Design   | CSS classes         | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 10. Primary Navigation (`nav_primary` / `nav_primary`)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| Layout Settings    | Megamenu layout     | Yes     | Pending    | apex_layout     |
| Styling & Design   | CSS classes         | Yes     | Pending    | apex_style      |
| Menu Animation     | Animation speed     | Yes     | Pending    | apex_menu       |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 11. Hero (`hero`)

| Tab                  | Feature                        | solo_v2 | apex_theme | Module Required                      |
| -------------------- | ------------------------------ | ------- | ---------- | ------------------------------------ |
| Region Configuration | Visibility, CSS classes, width | Yes     | Pending    | apex_display, apex_style, apex_width |
| Accessibility        | ARIA landmark for hero region  | Yes     | Pending    | apex_a11y                            |
| **Color Settings**   | 15 color attributes            | Yes     | **Done**   | apex_color                           |

---

### 12. Top Container (`settings_top_container`)

#### Container-level Settings

| Tab                | Feature                    | solo_v2 | apex_theme | Module Required |
| ------------------ | -------------------------- | ------- | ---------- | --------------- |
| Layout Settings    | 2-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | 3-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | Per-content-type overrides | Yes     | Pending    | apex_layout     |
| Styling & Design   | CSS classes                | Yes     | Pending    | apex_style      |
| Styling & Design   | Border settings            | Yes     | Pending    | apex_style      |
| Styling & Design   | Border animation           | Yes     | Pending    | apex_animation  |
| Styling & Design   | Hover animation            | Yes     | Pending    | apex_animation  |
| Accessibility      | Region visibility          | Yes     | Pending    | apex_display    |
| Accessibility      | ARIA landmarks             | Yes     | Pending    | apex_a11y       |
| **Color Settings** | 15 color attributes        | Yes     | **Done**   | apex_color      |

#### Individual Region Settings (top_first, top_second, top_third)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Region Settings    | CSS classes         | Yes     | Pending    | apex_style      |
| Region Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 13. Messages (`messages`)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| Styling & Design   | CSS classes         | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 14. Title (`title`)

| Tab                | Feature               | solo_v2 | apex_theme | Module Required |
| ------------------ | --------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment       | Yes     | Pending    | apex_style      |
| Typography         | Page title font sizes | Yes     | Pending    | apex_typography |
| Styling & Design   | CSS classes           | Yes     | Pending    | apex_style      |
| Accessibility      | Region visibility     | Yes     | Pending    | apex_display    |
| **Color Settings** | 15 color attributes   | Yes     | **Done**   | apex_color      |

---

### 15. Breadcrumb (`breadcrumb`)

| Tab                 | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------- | ------------------- | ------- | ---------- | --------------- |
| Layout Settings     | Block alignment     | Yes     | Pending    | apex_style      |
| Styling & Design    | CSS classes         | Yes     | Pending    | apex_style      |
| Breadcrumb Settings | Custom settings     | Yes     | Pending    | apex_breadcrumb |
| **Color Settings**  | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 16. Main Container (`settings_main_container`)

#### Container-level Settings

| Tab                | Feature                    | solo_v2 | apex_theme | Module Required |
| ------------------ | -------------------------- | ------- | ---------- | --------------- |
| Layout Settings    | 2-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | 3-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | Per-content-type overrides | Yes     | Pending    | apex_layout     |
| Layout Settings    | Which column for main      | Yes     | Pending    | apex_layout     |
| Styling & Design   | CSS classes                | Yes     | Pending    | apex_style      |
| Styling & Design   | Border animation           | Yes     | Pending    | apex_animation  |
| Styling & Design   | Hover animation            | Yes     | Pending    | apex_animation  |
| Accessibility      | Region visibility          | Yes     | Pending    | apex_display    |
| Accessibility      | ARIA landmarks             | Yes     | Pending    | apex_a11y       |
| **Color Settings** | 15 color attributes        | Yes     | **Done**   | apex_color      |

#### Individual Region Settings (sidebar_first, content, sidebar_second)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Region Settings    | CSS classes         | Yes     | Pending    | apex_style      |
| Region Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 17. Bottom Container (`settings_bottom_container`)

#### Container-level Settings

| Tab                | Feature                    | solo_v2 | apex_theme | Module Required |
| ------------------ | -------------------------- | ------- | ---------- | --------------- |
| Layout Settings    | 2-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | 3-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | 4-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | Per-content-type overrides | Yes     | Pending    | apex_layout     |
| Styling & Design   | CSS classes                | Yes     | Pending    | apex_style      |
| Styling & Design   | Border animation           | Yes     | Pending    | apex_animation  |
| Styling & Design   | Hover animation            | Yes     | Pending    | apex_animation  |
| Accessibility      | Region visibility          | Yes     | Pending    | apex_display    |
| Accessibility      | ARIA landmarks             | Yes     | Pending    | apex_a11y       |
| **Color Settings** | 15 color attributes        | Yes     | **Done**   | apex_color      |

#### Individual Region Settings (bottom_first, bottom_second, bottom_third, bottom_fourth)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Region Settings    | CSS classes         | Yes     | Pending    | apex_style      |
| Region Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 18. Footer Container (`settings_footer_container`)

#### Container-level Settings

| Tab                | Feature                    | solo_v2 | apex_theme | Module Required |
| ------------------ | -------------------------- | ------- | ---------- | --------------- |
| Layout Settings    | 2-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | 3-column layout            | Yes     | Pending    | apex_layout     |
| Layout Settings    | Per-content-type overrides | Yes     | Pending    | apex_layout     |
| Styling & Design   | CSS classes                | Yes     | Pending    | apex_style      |
| Styling & Design   | Border animation           | Yes     | Pending    | apex_animation  |
| Styling & Design   | Hover animation            | Yes     | Pending    | apex_animation  |
| Accessibility      | Region visibility          | Yes     | Pending    | apex_display    |
| Accessibility      | ARIA landmarks             | Yes     | Pending    | apex_a11y       |
| **Color Settings** | 15 color attributes        | Yes     | **Done**   | apex_color      |

#### Individual Region Settings (footer_first, footer_second, footer_third)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Region Settings    | CSS classes         | Yes     | Pending    | apex_style      |
| Region Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 19. Footer Navigation (`nav_footer`)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| Styling & Design   | CSS classes         | Yes     | Pending    | apex_style      |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 20. Credit/Copyright (`credit_copyright`)

| Tab                | Feature             | solo_v2 | apex_theme | Module Required |
| ------------------ | ------------------- | ------- | ---------- | --------------- |
| Layout Settings    | Block alignment     | Yes     | Pending    | apex_style      |
| Styling & Design   | CSS classes         | Yes     | Pending    | apex_style      |
| Copyright Settings | Copyright text      | Yes     | Pending    | apex_copyright  |
| Copyright Settings | Credit link         | Yes     | Pending    | apex_copyright  |
| **Color Settings** | 15 color attributes | Yes     | **Done**   | apex_color      |

---

### 21. Search Results (`settings_search_results`)

| Feature               | solo_v2 | apex_theme | Module Required |
| --------------------- | ------- | ---------- | --------------- |
| Search filter disable | Yes     | Dropped    | *(none)*        |
| Content type filter   | Yes     | Dropped    | *(none)*        |

Both dropped on 2026-09-08 when `apex_search` was rebuilt on Search API. The
module still exists, these two settings do not. They configured core Search's
advanced form, which Search API does not have: the equivalent is which
exposed filters a search View shows, and that is Views config, not ours.

---

### 22. Font Libraries (`settings_libraries_fonts`)

| Feature                | solo_v2 | apex_theme | Module Required |
| ---------------------- | ------- | ---------- | --------------- |
| Font library selection | Yes     | Pending    | apex_font       |
| 25+ Google fonts       | Yes     | Pending    | apex_font       |

---

## Color Attributes (15 per region)

Each region that supports colors has these 15 attributes:

| Attribute Key          | Label                        | CSS Variable                  |
| ---------------------- | ---------------------------- | ----------------------------- |
| `background`           | Region background            | `--r-background`              |
| `text`                 | Region text                  | `--r-text`                    |
| `heading`              | Headings (H1-H3)             | `--r-heading`                 |
| `link`                 | Link text                    | `--r-link`                    |
| `link_hover`           | Link text (hover)            | `--r-link-hover`              |
| `border`               | Borders                      | `--r-border`                  |
| `form_background`      | Form field background        | `--r-form-background`         |
| `menu_link_text`       | Menu link text               | `--r-menu-text`               |
| `menu_link_text_hover` | Menu link text (hover)       | `--r-menu-text-hover`         |
| `menu_link_bg`         | Menu link background         | `--r-menu-background`         |
| `menu_link_bg_hover`   | Menu link background (hover) | `--r-menu-background-hover`   |
| `button_text`          | Button text                  | `--r-button-text`             |
| `button_text_hover`    | Button text (hover)          | `--r-button-text-hover`       |
| `button_bg`            | Button background            | `--r-button-background`       |
| `button_bg_hover`      | Button background (hover)    | `--r-button-background-hover` |

---

## Summary

### What's Working in apex_theme

| Feature                       | Status                     |
| ----------------------------- | -------------------------- |
| Theme settings form structure | Done (apex_theme_settings) |
| Color fields in regions       | Done (apex_color)          |
| Live Color Editor toggle      | Done (apex_color)          |

### Modules Needing Integration

The following modules need to add their settings to apex_theme via
`hook_form_system_theme_settings_alter()`:

| Module          | Features to Add                                 | Priority |
| --------------- | ----------------------------------------------- | -------- |
| apex_layout     | Breakpoints, region gaps, column layouts        | High     |
| apex_width      | Global width, per-type widths, per-node widths  | High     |
| apex_style      | CSS classes, header layout, interface behaviors | High     |
| apex_typography | Font sizes, date format                         | Medium   |
| apex_font       | Google fonts selection                          | Medium   |
| apex_animation  | Region animations, site name animation          | Medium   |
| apex_schemes    | Color scheme selection, conditional rules       | Medium   |
| apex_display    | Region visibility                               | Medium   |
| apex_a11y       | Skip links, ARIA landmarks                      | Medium   |
| apex_block      | Block title visibility                          | Low      |
| apex_comment    | Comment settings                                | Low      |
| apex_injector   | CSS/JS injection                                | Low      |
| apex_copyright  | Copyright text/links                            | Low      |
| apex_breadcrumb | Breadcrumb settings                             | Low      |
| apex_search     | Facets, highlight, empty state, summary line     | Low      |

---

## Architecture Difference

### solo_v2 Approach

- Theme creates all form fields directly in include files
- Modules add their own fields via `hook_form_system_theme_settings_alter()`
- Color fields created by theme when apex_solo_color is enabled

### apex_theme Approach

- **apex_theme_settings** module creates the form structure (regions, tabs)
- Other apex modules add their fields to existing tabs
- **apex_color** module populates color_settings tabs
- Theme has minimal code (just delegates to modules)

This architecture is cleaner and more modular.
