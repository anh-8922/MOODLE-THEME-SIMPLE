/**
 * Active tab highlighting for secondary navigation.
 *
 * Compares the current URL against nav tab hrefs and marks
 * the matching tab as active. Falls back to "Course" tab
 * on course-view pages if no exact match is found.
 *
 * @module     theme_mdev_simple/activetab
 * @copyright  2026 Kim-Anh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    return {
        init: function() {
            var navContainer = document.querySelector('.secondary-navigation .nav-tabs');
            if (!navContainer) {
                return;
            }

            var currentUrl = window.location.href;
            var currentPath = window.location.pathname + window.location.search;
            var tabs = navContainer.querySelectorAll('.nav-link');
            var matched = false;

            tabs.forEach(function(tab) {
                tab.classList.remove('active');
                tab.removeAttribute('aria-current');

                // Match by full URL or path+query.
                var href = tab.getAttribute('href') || '';
                var parsed = new URL(href, window.location.origin);
                var tabPath = parsed.pathname + parsed.search;
                if (currentUrl === href || currentPath === tabPath) {
                    tab.classList.add('active');
                    tab.setAttribute('aria-current', 'true');
                    matched = true;
                }
            });

            // Fallback: if on a course-view page with no match, activate "Course" tab.
            if (!matched && document.body.classList.contains('mdev-is-courseview')) {
                tabs.forEach(function(tab) {
                    if (tab.textContent.trim() === 'Course') {
                        tab.classList.add('active');
                        tab.setAttribute('aria-current', 'true');
                    }
                });
            }
        }
    };
});
