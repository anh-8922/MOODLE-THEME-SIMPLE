# Theme Investigation Notes

## What's wrong with mdev_theme_simple

### SCSS compilation is broken

1. **lib.php referenced a non-existent preset file** (`preset/boost.scss`).
   The actual file is `preset/default.scss`. Because of the `is_readable()` guard,
   Boost SCSS was silently never loaded.

2. **main.scss had `@import "boost"` which doesn't resolve.**
   There is no `boost.scss` or `_boost.scss` anywhere in the SCSS import paths.
   This caused the SCSS compiler to throw an exception.

3. **Moodle fell back to precompiled CSS.**
   When SCSS compilation fails, Moodle uses Boost's `precompiledcsscallback`
   (`theme/boost/style/moodle.css`). So the site looked like vanilla Boost
   but **none of the custom SCSS was ever applied** (tabs, cards, sidebar, course grid).

4. **Removing `@import "boost"` made it worse** because then compilation succeeded
   but only custom SCSS was compiled (no Bootstrap, no Boost). Broken layout.

### Structural issues

- **version.php**: Missing `$plugin->dependencies` for theme_boost.
- **config.php**: `$THEME->rendererfactory` set but no renderers exist.
  Only 4 layouts defined (standard, frontpage, course, base). Missing: incourse,
  admin, login, popup, maintenance, embedded, etc.
- **lib.php**: Manually reads preset file + main.scss. This approach works but
  the nice theme does it better with Boost's own function + pre/post SCSS sandwich.
- **Hardcoded sidebar data**: Quick links and upcoming events were hardcoded strings,
  not from Moodle APIs or blocks.
- **AMD module never loaded**: `amd/src/main.js` had an accordion init() that was
  never called from any template or layout file.
- **lang file**: Missing `defined('MOODLE_INTERNAL') || die()` guard.

---

## How the nice theme does it (reference patterns)

### SCSS strategy

Nice uses **Boost's own function** for SCSS, not a custom one:

```php
// config.php
$THEME->scss = function($theme) {
    return theme_boost_get_main_scss_content($theme);
};
```

`theme_boost_get_main_scss_content()` handles preset selection (default.scss or plain.scss)
with a proper fallback. Nice's own `lib.php` defines a similar function that sandwiches
Boost's preset between `pre.scss` and `post.scss`.

Key insight: Nice primarily uses **plain CSS files** (`$THEME->sheets`) for its own styles,
not SCSS. SCSS is only used for Boost's base. Custom styling goes in `/style/*.css`.

### CSS customization via post-processing

Nice uses `$THEME->csspostprocess = 'theme_nice_process_css'` to replace tags like
`[[setting:brandcolor]]` in CSS with admin setting values at runtime. This avoids
SCSS compilation issues entirely.

### version.php

Properly declares dependency:
```php
$plugin->dependencies = [
    'theme_boost' => 2025041400,
];
```

### config.php

- Defines **15+ layouts** covering all Moodle page types (standard, course, incourse,
  frontpage, admin, login, popup, embedded, maintenance, print, redirect, etc.)
- Uses `$THEME->sheets` for plain CSS files
- Uses `$THEME->javascripts_footer` for JS (not AMD)
- Sets `$THEME->haseditswitch = true` and `$THEME->usescourseindex = true`
- Uses `$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV`
- Multiple block regions per layout: `fullwidth-top`, `fullwidth-bottom`,
  `above-content`, `below-content`, `side-pre`

### Layout architecture

Layout files follow a DRY pattern:
1. Include handler files (`inc/nice_themehandler.php`)
2. Build body classes
3. Build template context (`inc/nice_themehandler_context.php`)
4. Render via Mustache: `$OUTPUT->render_from_template('theme_boost/columns2', $ctx)`

Context building is separated into dedicated files, keeping layout files clean.

### Template overrides

Templates live in `templates/theme_boost/` to override Boost's defaults.
Custom partials in `templates/nice_partials/`. Templates use:
- Bootstrap grid for responsive layout (`col-lg-8` / `col-lg-4`)
- Conditional block rendering (`{{#hasblocks}}`)
- Multiple block region injection

### Custom renderer

`classes/output/core_renderer.php` extends `\core_renderer` with:
- Helper methods (`if_blog()`, `if_course()`, `if_home_pages()`)
- Template injection via `render_from_template()` override
- Custom `context_header()` and `user_menu()`

### Admin settings

Modular settings split across `settings/*.php`:
- general.php (colors, logos)
- footer.php, breadcrumb.php, social_media.php
- advanced_settings.php (raw SCSS textarea)

All use `$setting->set_updatedcallback('theme_reset_all_caches')`.

---

## Guidelines for building the new theme

### Minimum required files

```
theme_mdev_simple/
  version.php          - with $plugin->dependencies on theme_boost
  config.php           - layouts, sheets, scss callback
  lib.php              - SCSS loading, optional post-processing
  lang/en/theme_mdev_simple.php
  layout/drawers.php   - main layout (or columns2.php)
  templates/           - Mustache overrides
  style/               - plain CSS files (safer than SCSS for custom styles)
  scss/                - only if actually needed for SCSS compilation
```

### SCSS approach (pick one)

**Option A: Use Boost's function + plain CSS sheets (like nice theme)**
```php
// config.php
$THEME->scss = function($theme) {
    return theme_boost_get_main_scss_content($theme);
};
$THEME->sheets = ['custom'];  // style/custom.css
```
Safest. Avoids SCSS compilation issues. Custom styles in plain CSS.

**Option B: Custom SCSS callback with proper preset loading**
```php
// lib.php
function theme_mdev_simple_get_main_scss_content($theme) {
    global $CFG;
    $scss = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    $custom = file_get_contents($CFG->dirroot . '/theme/mdev_simple/scss/custom.scss');
    return $scss . "\n" . $custom;
}
```
More flexible but must reference `preset/default.scss` (not `boost.scss`).

### Layout coverage

Define layouts for at least: base, standard, course, incourse, frontpage,
admin, login, popup, embedded, maintenance. Unmapped layouts fall back to
parent theme (Boost), but explicit mapping is safer.

### Block regions

Use Moodle's block system for sidebar content (quick links, events, etc.)
instead of hardcoding. Define regions like `side-pre` and let admins add blocks.

### JavaScript

Prefer `$THEME->javascripts_footer` for simple scripts, or AMD modules
loaded via `{{#js}}require(...){{/js}}` in templates. If using AMD, make sure
the init function is actually called somewhere.
