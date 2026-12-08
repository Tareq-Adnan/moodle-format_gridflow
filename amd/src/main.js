// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * GridFlow — view-mode visual behaviour.
 *
 * Only loaded in view mode. Handles:
 *   Grid:      toggle activity list inside a card
 *   Accordion: expand/collapse sections, keyboard support,
 *              expand-all / collapse-all, scoped localStorage persistence
 *
 * @module     format_gridflow/main
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import {getString} from 'core/str';

const LAYOUT_ACCORDION = 1;

/**
 * Scroll a target element into view while honoring prefers-reduced-motion.
 *
 * @param {HTMLElement} element Target DOM element.
 */
const scrollElementIntoView = (element) => {
    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    element.scrollIntoView({behavior: reduced ? 'auto' : 'smooth', block: 'center'});
};

/**
 * Build a scoped localStorage key for accordion section state.
 *
 * @param {number} userid Current user ID.
 * @param {number} courseid Current course ID.
 * @param {number|string} sectionid Section record ID.
 * @returns {string}
 */
const getStorageKey = (userid, courseid, sectionid) => `gf_s_${userid}_${courseid}_${sectionid}`;

/**
 * Read a value safely from localStorage.
 *
 * @param {string} key Storage key.
 * @returns {string|null}
 */
const readStorage = (key) => {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
};

/**
 * Write a value safely to localStorage.
 *
 * @param {string} key Storage key.
 * @param {string} value Value to persist.
 */
const writeStorage = (key, value) => {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // Ignore storage errors (e.g. private browsing / quota exceeded).
    }
};

/**
 * Find the last grid column element in the same visual row as the target column.
 *
 * @param {jQuery} $grid Grid container.
 * @param {jQuery} $targetCol Clicked card column wrapper.
 * @returns {jQuery}
 */
const findRowEndCol = ($grid, $targetCol) => {
    const targetTop = $targetCol[0].getBoundingClientRect().top;
    let $lastInRow = $targetCol;
    $grid.children('.gf-col').each(function() {
        const rect = this.getBoundingClientRect();
        if (Math.abs(rect.top - targetTop) < 8) {
            $lastInRow = $(this);
        }
    });
    return $lastInRow;
};

/**
 * Initialize Grid card row-tray activity toggles.
 *
 * @param {string} showLabel Fallback label when collapsed.
 * @param {string} hideLabel Fallback label when expanded.
 */
const initGrid = (showLabel, hideLabel) => {
    const $wrap = $('#gridflow-wrap.gridflow-grid');
    if (!$wrap.length) {
        return;
    }

    const $grid = $wrap.find('.gf-grid');
    const $tray = $grid.find('> .gf-row-tray');
    let $activeCard = null;
    let resizeTimer = null;

    const resetCardButton = ($card) => {
        if (!$card || !$card.length) {
            return;
        }
        const $btn = $card.find('.gf-btn-toggle');
        $card.removeClass('is-active');
        $btn.attr('aria-expanded', 'false');
        $btn.find('.gf-toggle-icon').css('transform', 'rotate(0deg)');
        $btn.find('.gf-toggle-label').text($btn.data('show') || showLabel);
    };

    const closeTray = (restoreFocus) => {
        const $prevCard = $activeCard;
        resetCardButton($prevCard);
        $activeCard = null;

        if ($tray.length && !$tray.attr('hidden')) {
            $tray.stop(true, true).slideUp(180, () => {
                $tray.attr('hidden', true);
                $tray.find('.gf-tray-list').empty();
            });
        }
        if (restoreFocus && $prevCard && $prevCard.length) {
            $prevCard.find('.gf-btn-toggle').trigger('focus');
        }
    };

    const populateTray = ($card) => {
        const title = $card.find('.gf-section-link').text().trim();
        const url = String($card.data('sectionurl') || '');
        const progress = String($card.data('progress') || '');
        const uservisible = String($card.data('uservisible')) === '1';

        const $titleLink = $tray.find('.gf-tray-title').not('.gf-tray-title-static');
        const $titleStatic = $tray.find('.gf-tray-title-static');
        const $openLink = $tray.find('.gf-tray-open');

        if (uservisible && url) {
            $titleLink.text(title).attr('href', url).removeAttr('hidden');
            $titleStatic.attr('hidden', true).text('');
            $openLink.attr('href', url).removeAttr('hidden');
        } else {
            $titleLink.attr('hidden', true).text('');
            $titleStatic.text(title).removeAttr('hidden');
            $openLink.attr('hidden', true);
        }

        $tray.find('.gf-tray-progress').text(progress ? `· ${progress}` : '');

        const $list = $tray.find('.gf-tray-list');
        $list.empty();
        $card.find('.gf-act-list').children('li').each(function() {
            $list.append($(this).clone(false));
        });
    };

    $wrap.off('click.gridflow', '.gf-btn-toggle').on('click.gridflow', '.gf-btn-toggle', (event) => {
        event.stopPropagation();
        const $btn = $(event.currentTarget);
        const $card = $btn.closest('.gf-card');

        if ($activeCard && $activeCard[0] === $card[0]) {
            closeTray(false);
            return;
        }

        if ($activeCard) {
            resetCardButton($activeCard);
        }

        $activeCard = $card;
        $card.addClass('is-active');
        $btn.attr('aria-expanded', 'true');
        $btn.find('.gf-toggle-icon').css('transform', 'rotate(180deg)');
        $btn.find('.gf-toggle-label').text($btn.data('hide') || hideLabel);

        populateTray($card);
        const $rowEnd = findRowEndCol($grid, $card.closest('.gf-col'));
        $tray.stop(true, true).detach().insertAfter($rowEnd);
        $tray.removeAttr('hidden').hide().slideDown(180);
    });

    $wrap.off('click.gridflow', '.gf-seg').on('click.gridflow', '.gf-seg', (event) => {
        const sid = $(event.currentTarget).data('segSectionid');
        const $card = $grid.find(`.gf-card[data-sectionid="${sid}"]`);
        if (!$card.length) {
            return;
        }
        const $btn = $card.find('.gf-btn-toggle');
        if ($btn.length && (!$activeCard || $activeCard[0] !== $card[0])) {
            $btn.trigger('click');
        }
        scrollElementIntoView($card[0]);
    });

    $wrap.off('click.gridflow', '.gf-tray-close').on('click.gridflow', '.gf-tray-close', () => {
        closeTray(true);
    });

    $wrap.off('keydown.gridflow').on('keydown.gridflow', (event) => {
        if (event.key === 'Escape' && $activeCard) {
            closeTray(true);
        }
    });

    $(window).off('resize.gridflow').on('resize.gridflow', () => {
        if (!$activeCard || $tray.attr('hidden')) {
            return;
        }
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
            if ($activeCard && !$tray.attr('hidden')) {
                const $rowEnd = findRowEndCol($grid, $activeCard.closest('.gf-col'));
                $tray.detach().insertAfter($rowEnd);
            }
        }, 120);
    });
};

/**
 * Initialize Accordion expand/collapse interactions and persistence.
 *
 * @param {boolean} defaultExpanded Whether sections start expanded when no saved state exists.
 * @param {number} courseid Current course ID.
 * @param {number} userid Current user ID.
 */
const initAccordion = (defaultExpanded, courseid, userid) => {
    const $wrap = $('#gridflow-wrap.gridflow-accordion');
    if (!$wrap.length) {
        return;
    }

    // Restore per-section saved state from localStorage.
    $wrap.find('.gf-acc-item').each(function() {
        const $item = $(this);
        const sid = $item.data('sectionid');
        const $header = $item.find('.gf-acc-header');
        const $panel = $item.find('.gf-acc-panel');
        const saved = readStorage(getStorageKey(userid, courseid, sid));

        const shouldOpen = (saved !== null) ? (saved === '1') : defaultExpanded;
        $item.toggleClass('is-open', shouldOpen);
        if (shouldOpen) {
            $header.attr('aria-expanded', 'true');
            $panel.removeAttr('hidden').show();
            $header.find('.gf-chevron').css('transform', 'rotate(-180deg)');
        } else {
            $header.attr('aria-expanded', 'false');
            $panel.attr('hidden', true).hide();
            $header.find('.gf-chevron').css('transform', 'rotate(0deg)');
        }
    });

    // Click and keyboard (Enter / Space) toggle.
    $wrap.off('click.gridflow keydown.gridflow', '.gf-acc-header')
        .on('click.gridflow keydown.gridflow', '.gf-acc-header', (event) => {
            if (event.type === 'keydown' && event.which !== 13 && event.which !== 32) {
                return;
            }
            event.preventDefault();

            const $header = $(event.currentTarget);
            const $item = $header.closest('.gf-acc-item');
            const $panel = $header.next('.gf-acc-panel');
            const $icon = $header.find('.gf-chevron');
            const open = $header.attr('aria-expanded') === 'true';

            $item.toggleClass('is-open', !open);
            $header.attr('aria-expanded', open ? 'false' : 'true');
            $icon.css('transform', open ? 'rotate(0deg)' : 'rotate(-180deg)');

            if (open) {
                $panel.slideUp(220, function() {
                    $(this).attr('hidden', true);
                });
            } else {
                $panel.removeAttr('hidden').hide().slideDown(220);
            }

            const sid = $item.data('sectionid');
            writeStorage(getStorageKey(userid, courseid, sid), open ? '0' : '1');
        });

    // Segmented progress bar jump-to-section.
    $wrap.off('click.gridflow', '.gf-seg')
        .on('click.gridflow', '.gf-seg', (event) => {
            const sid = $(event.currentTarget).data('segSectionid');
            const $item = $wrap.find(`.gf-acc-item[data-sectionid="${sid}"]`);
            if (!$item.length) {
                return;
            }
            const $header = $item.find('.gf-acc-header');
            const $panel = $header.next('.gf-acc-panel');
            if ($header.attr('aria-expanded') !== 'true') {
                $item.addClass('is-open');
                $header.attr('aria-expanded', 'true');
                $header.find('.gf-chevron').css('transform', 'rotate(-180deg)');
                $panel.removeAttr('hidden').hide().slideDown(220);
                writeStorage(getStorageKey(userid, courseid, sid), '1');
            }
            scrollElementIntoView($item[0]);
        });

    // Expand all.
    $wrap.off('click.gridflow', '[data-action="expand-all"]')
        .on('click.gridflow', '[data-action="expand-all"]', () => {
            $wrap.find('.gf-acc-item').addClass('is-open');
            $wrap.find('.gf-acc-header').attr('aria-expanded', 'true');
            $wrap.find('.gf-chevron').css('transform', 'rotate(-180deg)');
            $wrap.find('.gf-acc-panel').removeAttr('hidden').slideDown(200);
            $wrap.find('.gf-acc-item').each(function() {
                writeStorage(getStorageKey(userid, courseid, $(this).data('sectionid')), '1');
            });
        });

    // Collapse all.
    $wrap.off('click.gridflow', '[data-action="collapse-all"]')
        .on('click.gridflow', '[data-action="collapse-all"]', () => {
            $wrap.find('.gf-acc-item').removeClass('is-open');
            $wrap.find('.gf-acc-header').attr('aria-expanded', 'false');
            $wrap.find('.gf-chevron').css('transform', 'rotate(0deg)');
            $wrap.find('.gf-acc-panel').slideUp(200, function() {
                $(this).attr('hidden', true);
            });
            $wrap.find('.gf-acc-item').each(function() {
                writeStorage(getStorageKey(userid, courseid, $(this).data('sectionid')), '0');
            });
        });
};

/**
 * Initialize GridFlow view-mode interactions.
 *
 * @param {Object} opts Configuration passed from PHP.
 */
export const init = async(opts) => {
    const layout = parseInt((opts && opts.layout) ?? 0, 10);
    const expanded = parseInt((opts && opts.expanded) ?? 1, 10) === 1;
    const courseid = parseInt((opts && opts.courseid) ?? 0, 10);
    const userid = parseInt((opts && opts.userid) ?? 0, 10);

    let showLabel = '';
    let hideLabel = '';
    if (layout !== LAYOUT_ACCORDION) {
        try {
            [showLabel, hideLabel] = await Promise.all([
                getString('viewactivity', 'format_gridflow'),
                getString('close', 'format_gridflow'),
            ]);
        } catch {
            // Templates already supply data-show and data-hide attributes.
        }
    }

    $(document).ready(() => {
        if (layout === LAYOUT_ACCORDION) {
            initAccordion(expanded, courseid, userid);
        } else {
            initGrid(showLabel, hideLabel);
        }
    });
};
