# MDev Simple — Theme Build Guide

## Overview

`mdev_simple` is a Moodle Boost child theme for the MDev prototype. It adds
course navigation tabs and an activity card grid on top of Boost's default
drawer-based layout.

**Moodle version:** 4.5+
**Parent theme:** Boost
**Status:** Alpha (0.1.0)

---

## Architecture

```
moodle/theme/mdev_simple/
├── version.php                              # Plugin metadata + Boost dependency
├── config.php                               # Theme wiring (SCSS, sheets, layouts)
├── lib.php                                  # Empty — reserved for future callbacks
├── lang/en/theme_mdev_simple.php            # Language strings
├── layout/
│   └── drawers.php                          # Boost drawers.php + course tab context
├── templates/
│   ├── theme_boost/
│   │   └── drawers.mustache                 # Boost template + tab injection point
│   └── mdev/
│       └── course_tabs.mustache             # Tab navigation partial
└── style/
    └── custom.css                           # All custom styling (plain CSS)
```

### Design decisions

| Decision | Rationale |
|----------|-----------|
| **Plain CSS** via `$THEME->sheets` | Avoids SCSS compilation issues. Boost handles its own SCSS; we layer plain CSS on top. |
| **Delegate SCSS to Boost** | `config.php` calls `theme_boost_get_main_scss_content()` directly. No custom SCSS callback, no preset file loading. |
| **Minimal layout overrides** | Only `course` and `incourse` layouts are overridden (they need tab injection). All other 15+ layouts inherit from Boost. |
| **No custom renderers** | No `$THEME->rendererfactory`. Keeps things simple until renderer overrides are actually needed. |
| **CSS custom properties** | Design tokens (radius, borders, colours) defined as `--mdev-*` variables in `:root`. Easy to adjust without touching SCSS. |

---

## File-by-file reference

### version.php

```php
$plugin->component    = 'theme_mdev_simple';
$plugin->dependencies = ['theme_boost' => 2024042200];
```

Declares the Boost dependency. Moodle will refuse to install the theme if Boost
is missing or too old.

### config.php

```php
$THEME->parents = ['boost'];

$THEME->scss = function($theme) {
    return theme_boost_get_main_scss_content($theme);
};

$THEME->sheets = ['custom'];  // → style/custom.css
```

- **`$THEME->scss`** — Closure that returns Boost's preset SCSS
  (`preset/default.scss`). The Moodle SCSS compiler processes this into CSS.
  Our theme adds nothing here.
- **`$THEME->sheets`** — Array of CSS filenames (without `.css`) in the
  `style/` directory. These are loaded *after* compiled SCSS, so our rules
  can override Boost's defaults.
- **Layouts** — Only `course` and `incourse` point to our custom
  `drawers.php`. Everything else (login, admin, dashboard, popup, etc.)
  falls through to Boost's built-in layouts.

### lib.php

Empty for now. This is where you'd add:
- `theme_mdev_simple_get_pre_scss()` — SCSS variables to prepend
- `theme_mdev_simple_get_extra_scss()` — SCSS to append
- `theme_mdev_simple_process_css()` — runtime CSS tag replacement
- `theme_mdev_simple_pluginfile()` — serve uploaded files (logos, etc.)

### layout/drawers.php

A near-exact copy of Boost's `theme/boost/layout/drawers.php` with two
additions:

1. **Course-view detection** — Checks `$PAGE->pagetype` for `course-view-*`
   and adds a `mdev-is-courseview` body class.
2. **Tab context** — Builds a `$mdevcontext['tabs']` array and passes it
   to the template as `$templatecontext['mdev']`.

The rest (drawers, navigation, blocks, secondary nav) is identical to Boost.

### templates/theme_boost/drawers.mustache

Overrides Boost's `drawers.mustache`. The only change is inside
`<div id="region-main">`, before `{{{ output.main_content }}}`:

```mustache
{{#mdev.iscourseview}}
    {{> theme_mdev_simple/mdev/course_tabs }}
{{/mdev.iscourseview}}
```

On non-course pages, the `mdev.iscourseview` flag is false and the tabs
partial is skipped — the template behaves identically to Boost.

### templates/mdev/course_tabs.mustache

Renders a horizontal tab bar from `mdev.tabs`:

```mustache
<nav class="mdev-course-tabs" aria-label="Course tabs">
    <ul class="mdev-course-tabs__list">
        {{#mdev.tabs}}
        <li class="mdev-course-tabs__item">
            <a class="mdev-course-tabs__link{{#active}} is-active{{/active}}"
               href="{{{url}}}"
               {{#active}}aria-current="page"{{/active}}>
                {{label}}
            </a>
        </li>
        {{/mdev.tabs}}
    </ul>
</nav>
```

### style/custom.css

All custom styling in plain CSS. Three sections:

1. **Design tokens** — CSS custom properties under `:root`
2. **Course tabs** — Background bar, horizontal layout, active indicator
3. **Activity card grid** — CSS grid on `ul.section[data-for="cmlist"]`,
   responsive breakpoints (1 → 2 → 3 columns), card borders and hover

Targets are scoped to `body.mdev-is-courseview` so they only apply on
course-view pages.

---

## How Moodle loads the theme

```
1. Moodle reads config.php
     ↓
2. $THEME->scss callback → theme_boost_get_main_scss_content()
     → returns content of theme/boost/scss/preset/default.scss
     ↓
3. SCSS compiler processes it (Bootstrap + Boost styles)
     ↓
4. $THEME->sheets → loads style/custom.css on top
     ↓
5. For course pages: layout/drawers.php runs
     → builds tab context
     → renders templates/theme_boost/drawers.mustache
       → includes templates/mdev/course_tabs.mustache
     ↓
6. For non-course pages: Boost's own drawers.php runs (inherited)
```

---

## Adding features

### Adding a new CSS component

1. Add rules to `style/custom.css` (or create a new file in `style/`
   and add its name to `$THEME->sheets` in `config.php`).
2. Purge caches.

### Adding a new template partial

1. Create `templates/mdev/my_partial.mustache`.
2. Include it from `drawers.mustache`:
   `{{> theme_mdev_simple/mdev/my_partial}}`.
3. Pass any needed context from `layout/drawers.php`.

### Adding admin settings

1. Create `settings.php` (or a `settings/` directory with modular files).
2. Use `theme_boost_admin_settingspage_tabs` for the settings page.
3. Read settings in `layout/drawers.php` via `get_config('theme_mdev_simple', 'key')`.
4. Use `$setting->set_updatedcallback('theme_reset_all_caches')` on each setting.

### Adding a custom renderer

1. Create `classes/output/core_renderer.php` extending `\core_renderer`.
2. Add `$THEME->rendererfactory = 'theme_overridden_renderer_factory'`
   to `config.php`.

### Switching to SCSS for custom styles

If plain CSS becomes limiting (need Boost variables, mixins, etc.):

1. Create `scss/pre.scss` and/or `scss/post.scss`.
2. Add a custom SCSS function in `lib.php` that sandwiches Boost's
   preset between pre and post (see `nice/lib.php` for the pattern).
3. Update `$THEME->scss` in `config.php` to use the new function.
4. Remove the equivalent rules from `style/custom.css`.

---

## Useful commands

```bash
# Purge all caches (run inside the moodle container)
docker exec mdev_theme_simple-web php admin/cli/purge_caches.php

# Watch for PHP errors
docker logs -f mdev_theme_simple-web

# Check theme is detected
docker exec mdev_theme_simple-web php -r "
    define('CLI_SCRIPT', true);
    require('/var/www/html/config.php');
    echo core_plugin_manager::instance()->get_plugin_info('theme_mdev_simple')
        ? 'theme_mdev_simple found' : 'NOT FOUND';
    echo PHP_EOL;
"
```

---

## Reference

- **Nice theme** (`nice/`) — Production-quality Boost child theme used as
  the reference for this build. See `NOTE.md` for detailed analysis.
- **Boost source** — `moodle/theme/boost/` — the parent theme.
- **Moodle theme docs** — https://moodledev.io/docs/apis/plugintypes/themes
