# APEX Theme Sub-theme

Starter sub-theme for [APEX Theme](../). Clone this folder to start
branding your site without touching the parent theme.

## Layer cascade in this sub-theme

APEX wraps every parent-theme, module, and generated CSS rule in
`@layer apex.*`, and **so does this sub-theme**. Sub-theme CSS is layered
and LOSES to APEX module CSS: the modules are the features, and the site
owner's choices reach the page through the theme settings the modules
inject. A sub-theme that beat module CSS would be overriding the owner.
(`docs/architecture/css-cascade-layers.md` § Sub-Theme Authoring records the
maintainer's ruling of 2026-08-17.)

**Never write un-layered CSS in a sub-theme.** It would beat every APEX
module at any specificity: the active color scheme, per-region colors from
the Live Editor, region background images, and the site owner's own
settings with them.

```css
/* Component styling -- the normal case. */
@layer apex.components {
  .apex-header {
    background: var(--r-background);
  }
}

/* A default the owner's settings must be able to beat. */
@layer apex.tokens {
  .apex-card {
    --apex-card-radius: 0;
  }
}
```

| Intent | Use |
|---|---|
| Component styling | `@layer apex.components` |
| Layout | `@layer apex.layout` |
| Base typography and element defaults | `@layer apex.base` |
| A default an owner setting overrides | `@layer apex.tokens` |

**Express identity by feeding the parent's variables** (`--apex-font-*`,
`--r-*`, `--pb-*`), not by restating the parent's rules.
`SubThemeContractDriftTest` enforces this for the shipped verticals.

See `docs/architecture/css-cascade-layers.md` for the full contract.

## Files you'll most likely edit

| File | Purpose |
|---|---|
| `apex_theme_subtheme.info.yml` | Human label, region list (inherit or customize) |
| `css/apex-subtheme-style.css` | All your brand / site CSS. Starts with a big doc comment listing APEX region vars (`--r-*`) and selectors. |
| `js/apex-subtheme-script.js` | Custom JavaScript using `Drupal.behaviors`. |
| `apex_theme_subtheme.theme` | Custom preprocess / hook implementations. |
| `templates/` | Template overrides. Mirrors parent theme's `templates/` layout. |
| `logo.svg`, `favicon.ico`, `screenshot.png` | Drop in your branding. |

## Installing

The `drush` commands here need Drush 13. Without it, enable the APEX modules
on the Extend page, set the theme as default under Appearance and clear caches
at Configuration > Development > Performance.

1. Rename this folder (e.g. `mysite_subtheme`) and update
   `apex_theme_subtheme.info.yml`, `*.libraries.yml`, `*.theme`, and
   `config/**/*.yml` filenames + `apex_theme_subtheme` references
   accordingly.
2. Enable the theme: `drush theme:enable mysite_subtheme` and set it
   as default: `drush config:set system.theme default mysite_subtheme`.
3. Clear caches: `drush cr`.

Install the APEX modules the parent theme depends on **before** enabling
the sub-theme: Drupal refuses to install a theme whose module dependencies
are missing. `drush apex:install --no-theme` installs them in one step.
