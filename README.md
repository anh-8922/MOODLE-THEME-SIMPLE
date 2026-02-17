# MDev Simple — Moodle Theme Plugin

A custom Boost child theme for Moodle 4.4+ that implements the King's Digital course prototype design. It transforms the default course view into a card-based with grid display, visually structured layout with custom navigation, section image cards, activity chips, a "Meet the Tutor" block, and a branded footer.

## Table of Contents

- [Approach and Key Decisions](#approach-and-key-decisions)
- [What the Theme Does](#what-the-theme-does)
- [How It Applies the Figma Design](#how-it-applies-the-figma-design)
- [How the Theme Works](#how-the-theme-works)
- [Installation Instructions](#installation-instructions)
- [Assumptions and Limitations](#assumptions-and-limitations)
- [Improvements With More Time](#improvements-with-more-time)
- [Screenshots](#screenshots)

---

## Approach and Key Decisions

### Minimal footprint, maximum reuse

The theme extends Boost without duplicating its infrastructure. SCSS compilation is delegated entirely to Boost via `theme_boost_get_main_scss_content()`, and custom styles are loaded as plain CSS / native CSS through `$THEME->sheets`. This avoids SCSS compilation issues common with child themes and keeps the plugin lightweight.

### CSS custom properties for design tokens

All colours, border radii, and border styles are defined as CSS custom properties in `:root`. This makes the design easy to re-skin and maintains a single source of truth for the visual language.

### Template overrides, not replacements

Only three Mustache templates are overridden, each with a targeted change:

- **`drawers.mustache`** — Moves secondary navigation above the page header and adds the course tutor block and custom footer.
- **`section/content.mustache`** — Renders section summary/image above the section title instead of below it.
- **`footer.mustache`** — Replaces Boost's default footer with a branded dark footer.

All other template output (navbar, drawers, blocks) is inherited from Boost unchanged.

### Progressive enhancement with JavaScript

Four AMD modules add interactivity that enhances (but does not gate) the core experience. The page is fully functional before JS runs — JavaScript restructures the DOM for a better card layout and adds smooth animations.

### Inclusive card pattern

The card-based section layout follows the [inclusive card pattern](https://inclusive-components.design/cards/) reference — each card is a semantic container with accessible heading structure, and activities are represented as compact pill-shaped chips.

---

## What the Theme Does

1. **Custom course navigation tabs** — Replaces the default secondary navigation with ordered tabs: Course, Getting Started, Completion, Participants, and Checklist (in the More menu).

2. **Card-based section grid** — Course sections display in a responsive grid (1 / 2 / 3 columns at mobile / tablet / desktop) with image thumbnails, titles, descriptions, and activity chips.

3. **Card layout restructuring (JS)** — `cardlayout.js` extracts the image and description from Moodle's summary HTML, splits them into separate containers, removes accordion collapse behaviour, and reorders each card to: Image → Title → Description → Activities.

4. **Activity chips** — Activities within each section are displayed as compact, inline pill-shaped chips instead of full-width list items.

5. **Accordion content page** — The "Course Introduction" page uses native `<details>` / `<summary>` elements with smooth open/close animation powered by `accordion.js`.

6. **Scroll-to-top button** — A floating button that appears after scrolling 300px, implemented via `scrolltop.js`.

7. **Active tab highlighting** — `activetab.js` matches the current URL against nav tab links and applies the active state, with fallback logic for course-view pages.

8. **Meet the Course Tutor** — A tutor card block rendered above the footer on course-view pages. Dynamically queries the first enrolled teacher and displays their avatar, name, and bio.

9. **Branded footer** — A dark-background footer with course branding, login info, and copyright.

10. **Page gradient** — A blue-to-cyan-to-white gradient header area on the main course page.

---

## How It Applies the Figma Design

| Figma element | Implementation |
|---|---|
| Tab navigation bar above page title | Secondary nav repositioned in `drawers.mustache`; tabs rebuilt in `drawers.php` |
| Card grid with section images | CSS Grid on `ul[data-for="course_sectionlist"]` + `cardlayout.js` DOM restructuring |
| Section image above title | Template override in `section/content.mustache` + JS extraction into `.mdev-card__image` |
| Activity pills / chips | Flexbox layout with pill border-radius on `li.activity` elements |
| Accordion on intro page | Native `<details>` elements styled with `.card` class + `accordion.js` animation |
| Blue gradient header | CSS `linear-gradient` on `div[data-region="mainpage"]` |
| Course tutor block | PHP query in `drawers.php` + Mustache rendering in `drawers.mustache` |
| Dark branded footer | Custom `footer.mustache` template |
| Scroll-to-top button | `scrolltop.js` AMD module + CSS for `.mdev-scrolltop` |

---

## How the Theme Works

### File Structure

```
mdev_simple/
├── config.php                          # Theme config: parent (Boost), sheets, layouts, SCSS callback
├── version.php                         # v0.1.0, requires Moodle 4.4, depends on theme_boost
├── lib.php                             # Wires up all AMD modules via before_footer hook
├── lang/en/
│   └── theme_mdev_simple.php           # English strings (plugin name, tab labels)
├── layout/
│   └── drawers.php                     # Course detection, tab injection, tutor block data
├── templates/
│   ├── theme_boost/
│   │   ├── drawers.mustache            # Override: nav above header, tutor block, custom footer
│   │   └── footer.mustache             # Branded dark footer
│   └── core_courseformat/local/content/section/
│       └── content.mustache            # Override: section image above section title
├── amd/
│   ├── src/
│   │   ├── accordion.js                # Smooth animation for <details> elements
│   │   ├── scrolltop.js                # Floating scroll-to-top button
│   │   ├── activetab.js                # Active tab highlighting by URL matching
│   │   └── cardlayout.js               # Card DOM restructuring (image/desc extraction)
│   └── build/                          # Minified AMD bundles (built with grunt)
├── style/
│   └── custom.css                      # All custom styles (design tokens, grid, cards, footer)
└── pix/
    └── favicon.ico                     # Theme favicon
```

### Key Files Explained

**`config.php`** — Registers the theme with Moodle. Sets Boost as the parent, loads `style/custom.css` via `$THEME->sheets`, delegates SCSS to Boost, and maps the `course` and `incourse` layouts to `drawers.php`.

**`layout/drawers.php`** — The core logic file. It:
- Detects course-view pages and adds `mdev-is-courseview` body class for CSS scoping.
- Rebuilds the secondary navigation: pushes all default items into the More menu, then adds custom tabs (Course, Getting Started, Completion, Participants) in the desired order.
- Queries the first enrolled teacher via `get_enrolled_users()` and builds the course tutor template context.
- Manages drawer open/closed state from user preferences.

**`lib.php`** — Implements the `theme_mdev_simple_before_footer()` hook, which loads all four AMD modules on every page via `$PAGE->requires->js_call_amd()`.

**`templates/theme_boost/drawers.mustache`** — Override of Boost's main layout. Moves the `{{#secondarymoremenu}}` block above `{{{ output.full_header }}}` so the tab bar appears above the page heading. Adds the tutor block and custom footer at the bottom.

**`templates/core_courseformat/local/content/section/content.mustache`** — Moves the `{{#summary}}` block to render before the section header. The duplicate summary in the content area below is removed.

**`amd/src/cardlayout.js`** — Restructures section card DOM on course-view pages. For each `li[data-for="section"]` it:
1. Extracts the first `<img>` from the summary into a `.mdev-card__image` container.
2. Moves remaining summary text into a `.mdev-card__desc` container.
3. Removes accordion `collapse` class and forces content visible.
4. Rebuilds the card in order: Image → Title → Description → Activities.

**`style/custom.css`** — All custom styles organised into sections: design tokens (`:root`), global overrides, page gradient, sections grid, card layout, activity chips, accordion, scroll-to-top, tutor block, and footer. All colours reference CSS custom properties.

### CSS Architecture

Custom styles are loaded as plain CSS via `$THEME->sheets`, not through SCSS. This avoids compilation issues and makes the stylesheet independently readable. A full set of design tokens is defined in `:root`:

```css
:root {
    --mdev-primary: #005ad2;
    --mdev-text-dark: #1a1a2e;
    --mdev-bg-white: #fff;
    --mdev-border-color: rgba(0, 0, 0, 0.08);
    --mdev-radius: 12px;
    /* ... */
}
```

### JavaScript (AMD Modules)

All JavaScript follows Moodle's AMD module pattern (`define([], function() { ... })`). Modules are built with `grunt amd` and loaded via `$PAGE->requires->js_call_amd()` in the `before_footer` hook.

| Module | Purpose |
|---|---|
| `cardlayout.js` | Restructures section cards: extracts image/description from summary, removes accordion, reorders DOM |
| `accordion.js` | Animates `<details>` elements with smooth height transitions |
| `scrolltop.js` | Shows/hides a floating scroll-to-top button based on scroll position |
| `activetab.js` | Highlights the current secondary nav tab by matching the page URL |

---

## Installation Instructions

### Option A: Quick install (theme only)

1. Copy `mdev_simple/` into your Moodle installation's `theme/` directory.
2. Log in as site admin → **Site administration > Notifications** → upgrade the database.
3. Go to **Site administration > Appearance > Theme selector** → select **MDev Simple**.
4. Purge caches: **Site administration > Development > Purge all caches**.

### Option B: Full Docker development environment

See **[setup_environment.md](setup_environment.md)** for step-by-step instructions covering Docker setup, Moodle install, theme activation, course backup restore, and JS builds.

### Restoring the demo course

A course backup file (`backup-moon101.mbz`) is included in the project root. To see the full design with section images, activities, and accordion content:

1. Go to **Site administration > Courses > Restore course**.
2. Upload `backup-moon101.mbz` and follow the restore wizard.
3. Navigate to the restored "MOON 101" course to see the theme in action.

---

## Improvements With More Time

- **Admin settings** — Add theme settings (via `settings.php`) for configurable colours, tab labels, footer text, and tutor block visibility.
- **SCSS integration** — Override Boost's SCSS variables (`$primary`, `$body-bg`, etc.) through a proper pre-SCSS callback for tighter integration with Bootstrap's utility classes.
- **Mustache-only card layout** — Replace `cardlayout.js` DOM manipulation with a custom Mustache template that renders the card structure server-side, eliminating the brief layout shift before JS runs.
- **Accessibility audit** — Run a full WCAG 2.1 AA audit. Current implementation uses semantic HTML and ARIA attributes but hasn't been formally tested with screen readers.
- **Responsive refinements** — Further polish the mobile breakpoints for the tutor block, footer, and card grid.
- **Unit and Behat tests** — Add PHPUnit tests for the layout logic and Behat acceptance tests for the card layout, tab navigation, and tutor block rendering.
- **Multi-course support** — Make the navigation tabs dynamic based on course structure rather than hardcoded labels.
- **Performance** — Lazy-load card images and defer non-critical JS for faster initial page render.

---

## Screenshots

### Course page — card-based section grid

![Course page with card-based section grid, activity chips, tutor block, and branded footer](screenshots/course-page.jpeg)

### Course Introduction — accordion content page

![Course Introduction page with accordion sections and inline images](screenshots/course-introduction.jpeg)
