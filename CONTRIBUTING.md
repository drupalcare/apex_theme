# Contributing to APEX Theme

Patches welcome through the drupal.org issue queue. This file covers what is
specific to **this theme**; it does not restate Drupal's general coding
standards, which apply here unchanged.

## The one thing that catches people out

APEX Theme is the base theme for twelve vertical sub-themes and it is designed
to be **overridden by the APEX modules that sit on top of it**. Almost every
mistake made in this tree so far has been the same shape: writing CSS that
competes with something the parent stack already owns, and having it either die
silently or win when it should have lost.

Two failures, both measured in this repository, both with every linter green:

- **138 declarations across the twelve sub-themes never rendered a pixel.** They
  were written into `@layer apex.base` while the property's real owner declared
  it **un-layered**. Un-layered CSS beats layered CSS at *any* specificity: the
  cascade comparison stops at layer rank and never reaches the selector.
- The same code written un-layered would have been **worse**: it would have won,
  and silently overridden the site owner's chosen font. A feature that beats the
  owner's setting looks like it works, right up until someone changes the
  setting and nothing happens.

So, before writing any declaration that touches a property another tree also
sets:

1. Find out **which layer that tree writes into.**
2. Pick a position that **loses** to an explicit owner setting: a default
   belongs in `@layer apex.tokens`.
3. Prefer **feeding the parent's custom property** (`--apex-font-global`,
   `--apex-font-heading`, the `--r-*` region variables, `--pb-*`) over
   restating the parent's rule. The variable name is the interface.
4. If the parent has no channel for what you need, **say so in the issue**: a
   missing channel is a gap to report, not a license to build a local copy.

## CSS rules this theme is actually checked against

| rule | why |
|---|---|
| Every CSS file carries all four media queries: `prefers-reduced-motion`, `prefers-contrast: more`, `forced-colors: active`, `print` | accessibility floor |
| The contrast value is `more`, never `high` | `high` is not a value the spec defines, so the query is invalid and computes as `not all`. 232 rule sites in this project were dead for exactly this reason and no gate noticed |
| No hardcoded colors, lengths, durations or opacities | use the design tokens and `color-mix(in srgb, …)` for derived colors |
| Logical properties only (`margin-inline-start`, not `margin-left`) | RTL |
| `:root` only for genuinely global values | a property belonging to one component is declared on that component's own elements. Hoisting to `:root` is how a scoping problem gets buried instead of fixed |
| No `:where()` on a modifier that must override a base element selector | it loses the specificity it needs |
| No `thead` / `tbody` in selectors | tables may not have them, and it inflates specificity |
| ASCII only in CSS and JS | non-ASCII garbles in DevTools |

## Icons

Every icon is a **Google Material Symbols SVG**, inline, cleaned, and carrying
`class="apex-icon"` **on the `<svg>` element itself**. PNG and GIF icons are not
accepted, at any size.

The class is the part that gets forgotten. An inline `<svg>` is `display:
inline` by default, so it sits on the text baseline and inherits the line box of
whatever wraps it, the same icon then lands at three different heights in a
menu item, a heading and a button, and it reads as sloppy alignment rather than
a missing class. A class on the wrapping `<span>` is **not** a substitute: the
line-height inheritance happens on the `<svg>` box.

`.apex-icon` deliberately sets **no `fill`**, because a CSS rule beats a
presentation attribute and would silently recolor every icon that declares its
own. The class owns alignment; each icon owns its color.

Cleaning a Google download means stripping `<title>`, `<desc>`, unreferenced
`<defs>`, `id=` / `data-name=`, `width=` / `height=` (size comes from CSS),
`fill="#…"` literals, XML prologs and editor comments, and keeping `xmlns`,
`viewBox`, `fill="currentColor"`, `aria-hidden="true"`, the class and the path.

## Templates

139 Twig templates, most of them overrides of core's. If you change one:

- **Keep core's classes.** Contrib modules and core JS select on them. Adding an
  APEX class is fine; removing a core one breaks somebody else's module.
- **Track core.** When core adds a feature or fixes a bug in the upstream
  template, the override needs the same change. An override is a fork, and a
  stale fork silently loses whatever core gained.
- `|raw` is for SVG that is either a literal in this theme or has been through a
  sanitizer. See `SECURITY.md`, which traces all five current uses.

## Local checks

Run from the theme directory. Both configs ship with the theme, so these are the
same checks drupal.org's pipeline runs.

```sh
# Coding standards (Drupal + DrupalPractice, plus this theme's own arguments)
../../vendor/bin/phpcs --standard=phpcs.xml .

# Static analysis, level 6, no baseline
../../vendor/bin/phpstan analyse -c phpstan.neon
```

Both are **binding** in CI (`_PHPCS_ALLOW_FAILURE: 0`, `_PHPSTAN_ALLOW_FAILURE:
0`), so a red one fails the pipeline rather than merely coloring it.

Checking an exit code alone is not enough for phpcs: it also exits 0 when its
queue is **empty**. If you have narrowed the paths, confirm the file count too.

## Before you open the merge request

- [ ] phpcs and phpstan green, with a non-zero file count
- [ ] any new CSS file has all four media queries, with `prefers-contrast: more`
- [ ] no new hardcoded color, length, duration or opacity
- [ ] any new declaration that a module also sets is in a layer that **loses** to
      an owner setting, and you can say which layer that module writes into
- [ ] any new icon is Material, cleaned, and carries `apex-icon` on the `<svg>`
- [ ] a changed core-override template still carries core's classes
- [ ] the change is described in terms of what it fixes, not what it renames
