/**
 * Scroll-to-top button.
 *
 * Creates a floating button that appears when the user scrolls
 * down, and smoothly scrolls back to the top on click.
 *
 * @module     theme_mdev_simple/scrolltop
 * @copyright  2026 Kim-Anh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    return {
        init: function(threshold) {
            threshold = threshold || 300;

            // Create the button element.
            var btn = document.createElement('button');
            btn.className = 'mdev-scrolltop';
            btn.setAttribute('aria-label', 'Scroll to top');
            btn.innerHTML = '&#8679;'; // Up arrow.
            document.body.appendChild(btn);

            // Show/hide based on scroll position.
            var visible = false;
            window.addEventListener('scroll', function() {
                if (window.scrollY > threshold && !visible) {
                    btn.classList.add('mdev-scrolltop--visible');
                    visible = true;
                } else if (window.scrollY <= threshold && visible) {
                    btn.classList.remove('mdev-scrolltop--visible');
                    visible = false;
                }
            });

            // Smooth scroll to top on click.
            btn.addEventListener('click', function() {
                window.scrollTo({top: 0, behavior: 'smooth'});
            });
        }
    };
});
