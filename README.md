# MDev Simple - Moodle Theme Plugin

A custom Boost child theme for Moodle 4.4+ that implements the King's Digital course prototype design. It transforms the default course view into a card-based, visually structured layout with custom navigation tabs, section image cards, and an accordion-based content page.

## Table of Contents

- [What the Theme Does](#what-the-theme-does)
- [Approach and Key Decisions](#approach-and-key-decisions)
- [How It Applies the Figma Design](#how-it-applies-the-figma-design)
- [How the Theme Works](#how-the-theme-works)
- [Installation Instructions](#installation-instructions)
- [Assumptions and Limitations](#assumptions-and-limitations)
- [Improvements With More Time](#improvements-with-more-time)
- [Screenshots](#screenshots)

---

## What the Theme Does

1. **Custom course navigation tabs** - Replaces the default secondary navigation with ordered tabs: Course, Getting Started, Completion, Participants, and Checklist.

2. **Card-based section grid** - Course sections display in a responsive grid (1/2/3 columns) with image thumbnails, section titles, and compact activity chips.

3. **Section images above titles** - Section summary images render prominently above each section heading rather than inline with the content.

4. **Horizontal activity pills** - Activities within each section are displayed as compact, inline pill-shaped chips instead of full-width list items.

5. **Accordion content page** - The "Course Introduction" page uses a `<details>`-based accordion with CSS-only chevron icons, supporting text-only and text-with-image layouts.

6. **Branded page gradient** - A blue-to-white gradient header area on the main course page.

7. **Secondary navigation repositioned** - The tab bar sits above the page header, matching the Figma prototype layout.

---

## Approach and Key Decisions

### Minimal footprint, maximum reuse

The theme extends Boost without duplicating its infrastructure. SCSS compilation is delegated entirely to Boost via `theme_boost_get_main_scss_content()`, and custom styles are loaded as plain CSS through `$THEME->sheets`. This avoids SCSS compilation issues and keeps the theme lightweight.

### Template overrides, not replacements

Only two Mustache templates are overridden, each with a single targeted change:

- **`drawers.mustache`** - Moves secondary navigation above the page header (2 blocks swapped).
- **`section/content.mustache`** - Renders section summary/image above the section title instead of below it.

All other template output (navbar, drawers, footer, blocks) is inherited from Boost unchanged.



## How the Theme Works

### File Structure

```
theme/mdev_simple/
  config.php                 # Theme config: parent (Boost), sheets, layouts, SCSS callback
  version.php                # v0.1.0, requires Moodle 4.4+, depends on theme_boost
  lib.php                    # Empty (all logic in layout file)
  lang/en/
    theme_mdev_simple.php    # English strings for plugin name and tab labels
  layout/
    drawers.php              # Custom layout: drawer state, course detection, tab injection
  templates/
    theme_boost/
      drawers.mustache       # Override: secondary nav rendered above page header
    core_courseformat/local/content/section/
      content.mustache       # Override: section image rendered above section title
  style/
    custom.css               # All custom styles (design tokens, grid, pills, accordion, gradient)
```

### Key Files Explained

**`config.php`** - Registers the theme with Moodle. Sets Boost as the parent, loads `style/custom.css` via `$THEME->sheets`, delegates SCSS to Boost, and maps the `course` and `incourse` layouts to the custom `drawers.php`.

**`layout/drawers.php`** - The core logic file. It:
- Detects course-view pages and adds the `mdev-is-courseview` body class for CSS scoping.
- Reads drawer open/closed state from user preferences.
- Rebuilds the secondary navigation: removes default items, injects custom tabs (Course, Getting Started, Completion, Participants, Checklist) in the desired order.
- Builds the template context and renders via Boost's `drawers.mustache`.

**`templates/theme_boost/drawers.mustache`** - A targeted override of Boost's main layout template. The only change is the position of the `{{#secondarymoremenu}}` block, which is moved above `{{{ output.full_header }}}` so the tab bar appears above the page heading.

**`templates/core_courseformat/local/content/section/content.mustache`** - Overrides how section content is rendered. Moves the `{{#summary}}` block (which contains the section image) to render before the section header, and removes the duplicate summary from the content area below.


### CSS vs JS

The theme uses **no custom JavaScript**. All interactivity relies on:
- Native HTML `<details>` / `<summary>` for the accordion (no JS needed).
- Moodle/Boost's built-in JS for drawer toggles and navigation.
- CSS transitions for hover effects and chevron rotation.

This keeps the theme simple, avoids AMD module complexity, and ensures compatibility with Moodle's content security policies.

---

## Installation Instructions

### Prerequisites

- Moodle 4.4 or later
- Boost theme installed (ships with Moodle by default)

### Steps

1. **Copy the plugin** into your Moodle installation:
   ```bash
   cp -r mdev_simple /path/to/moodle/theme/
   ```

2. **Log in as a site administrator** and navigate to:
   ```
   Site administration > Notifications
   ```
   Moodle will detect the new plugin and prompt you to upgrade the database.

3. **Click "Upgrade Moodle database now"** and confirm. The theme will be registered.

4. **Enable the theme** by navigating to:
   ```
   Site administration > Appearance > Theme selector
   ```
   Click **"Change theme"** and select **"MDev Simple"**.

5. **Purge caches** to ensure all styles and templates are loaded:
   ```
   Site administration > Development > Purge all caches
   ```
   Or via CLI:
   ```bash
   php admin/cli/purge_caches.php
   ```

6. **Set up course content** - To see the full design:
   - Create a course with multiple sections, each with a summary image and activities.
   - Create a Page activity called "Course Introduction" and paste the accordion HTML (see `code.md` in the project root) into the page content using the HTML source editor.


---


