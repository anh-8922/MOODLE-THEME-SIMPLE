/**
 * Card layout restructuring for course sections.
 *
 * Reorders each section card to: Image -> Title -> Description -> Activities.
 * Removes accordion collapse behaviour so all content is always visible.
 * Follows inclusive card pattern (see inclusive-components.design/cards).
 *
 * @module     theme_mdev_simple/cardlayout
 * @copyright  2026 Kim-Anh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    return {
        init: function() {
            var sections = document.querySelectorAll(
                'body.mdev-is-courseview li[data-for="section"]'
            );

            sections.forEach(function(section) {
                var sectionItem = section.querySelector('.section-item');
                if (!sectionItem) {
                    return;
                }

                var summary = sectionItem.querySelector('.mdev-section-summary');
                var header = sectionItem.querySelector('.course-section-header');
                var content = sectionItem.querySelector(
                    '.content.course-content-item-content'
                );

                // 1. Extract the image from summarytext into its own container.
                var imgContainer = null;
                var descContainer = null;

                if (summary) {
                    var noOverflow = summary.querySelector('.no-overflow');
                    if (noOverflow) {
                        var img = noOverflow.querySelector('img');
                        if (img) {
                            // Create image container.
                            imgContainer = document.createElement('div');
                            imgContainer.className = 'mdev-card__image';

                            // Move img out of its <p> wrapper.
                            var imgParent = img.parentElement;
                            imgContainer.appendChild(img);
                            if (imgParent && imgParent.tagName === 'P') {
                                imgParent.remove();
                            }
                        }

                        // Remaining content in noOverflow is the description.
                        var remainingHTML = noOverflow.innerHTML.trim();
                        if (remainingHTML) {
                            descContainer = document.createElement('div');
                            descContainer.className = 'mdev-card__desc';
                            descContainer.innerHTML = remainingHTML;
                        }
                    }
                    // Remove original summary container.
                    summary.remove();
                }

                // 2. Remove accordion collapse — force content visible.
                if (content) {
                    content.classList.remove('collapse');
                    content.classList.add('show');
                    content.style.display = '';
                }

                // 3. Hide accordion toggle button (CSS already hides it,
                //    but also remove the collapse data attributes).
                if (header) {
                    var toggler = header.querySelector(
                        '[data-for="sectiontoggler"]'
                    );
                    if (toggler) {
                        toggler.style.display = 'none';
                    }
                }

                // 4. Rebuild card order: Image -> Title -> Desc -> Activities.
                //    Clear sectionItem and re-append in order.
                var fragment = document.createDocumentFragment();

                if (imgContainer) {
                    fragment.appendChild(imgContainer);
                }
                if (header) {
                    fragment.appendChild(header);
                }
                if (descContainer) {
                    fragment.appendChild(descContainer);
                }
                if (content) {
                    fragment.appendChild(content);
                }

                // Keep any remaining children (edit controls, etc.).
                while (sectionItem.firstChild) {
                    fragment.appendChild(sectionItem.firstChild);
                }

                sectionItem.appendChild(fragment);
            });
        }
    };
});
