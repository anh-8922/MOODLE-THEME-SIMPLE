/**
 * Smooth accordion animation for <details> elements.
 *
 * Overrides native toggle to animate height open/close
 * on elements matching the given selector.
 *
 * @module     theme_mdev_simple/accordion
 * @copyright  2026 Kim-Anh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    return {
        init: function(selector) {
            var DURATION = 250;

            document.querySelectorAll(selector).forEach(function(details) {
                var summary = details.querySelector('summary');
                if (!summary) {
                    return;
                }

                summary.addEventListener('click', function(e) {
                    e.preventDefault();
                    var content = details.querySelector('.card__body');
                    if (!content) {
                        // Fallback: toggle without animation.
                        details.open = !details.open;
                        return;
                    }

                    if (details.open) {
                        // Closing: animate height to 0 then remove open.
                        var startHeight = content.scrollHeight;
                        content.style.overflow = 'hidden';
                        content.style.height = startHeight + 'px';

                        requestAnimationFrame(function() {
                            content.style.transition = 'height ' + DURATION + 'ms ease';
                            content.style.height = '0px';
                        });

                        setTimeout(function() {
                            details.open = false;
                            content.style.height = '';
                            content.style.overflow = '';
                            content.style.transition = '';
                        }, DURATION);
                    } else {
                        // Opening: set open, then animate from 0 to full height.
                        details.open = true;
                        var fullHeight = content.scrollHeight;
                        content.style.overflow = 'hidden';
                        content.style.height = '0px';

                        requestAnimationFrame(function() {
                            content.style.transition = 'height ' + DURATION + 'ms ease';
                            content.style.height = fullHeight + 'px';
                        });

                        setTimeout(function() {
                            content.style.height = '';
                            content.style.overflow = '';
                            content.style.transition = '';
                        }, DURATION);
                    }
                });
            });
        }
    };
});
