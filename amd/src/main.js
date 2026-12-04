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
 * @copyright  2026 GridFlow
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import {getString} from 'core/str';

const LAYOUT_ACCORDION = 1;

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
 * Initialize Grid card activity drawer toggles.
 *
 * @param {string} showLabel Fallback label when collapsed.
 * @param {string} hideLabel Fallback label when expanded.
 */
const initGrid = (showLabel, hideLabel) => {
    const $wrap = $('#gridflow-wrap.gridflow-grid');
    if (!$wrap.length) {
        return;
    }

    $wrap.off('click.gridflow', '.gf-btn-toggle').on('click.gridflow', '.gf-btn-toggle', (event) => {
        event.stopPropagation();
        const $btn = $(event.currentTarget);
        const $card = $btn.closest('.gf-card');
        const $list = $card.find('.gf-act-list');
        const $icon = $btn.find('.gf-toggle-icon');
        const $lbl = $btn.find('.gf-toggle-label');
        const open = $btn.attr('aria-expanded') === 'true';

        if (open) {
            $list.slideUp(200, function() {
                $(this).attr('hidden', true);
            });
            $btn.attr('aria-expanded', 'false');
            $icon.css('transform', 'rotate(0deg)');
            $lbl.text($btn.data('show') || showLabel);
        } else {
            $list.removeAttr('hidden').hide().slideDown(200);
            $btn.attr('aria-expanded', 'true');
            $icon.css('transform', 'rotate(-180deg)');
            $lbl.text($btn.data('hide') || hideLabel);
        }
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
        const sid = $(this).data('sectionid');
        const $header = $(this).find('.gf-acc-header');
        const $panel = $(this).find('.gf-acc-panel');
        const saved = readStorage(getStorageKey(userid, courseid, sid));

        const shouldOpen = (saved !== null) ? (saved === '1') : defaultExpanded;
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
            const $panel = $header.next('.gf-acc-panel');
            const $icon = $header.find('.gf-chevron');
            const open = $header.attr('aria-expanded') === 'true';

            $header.attr('aria-expanded', open ? 'false' : 'true');
            $icon.css('transform', open ? 'rotate(0deg)' : 'rotate(-180deg)');

            if (open) {
                $panel.slideUp(220, function() {
                    $(this).attr('hidden', true);
                });
            } else {
                $panel.removeAttr('hidden').hide().slideDown(220);
            }

            const sid = $header.closest('.gf-acc-item').data('sectionid');
            writeStorage(getStorageKey(userid, courseid, sid), open ? '0' : '1');
        });

    // Expand all.
    $wrap.off('click.gridflow', '[data-action="expand-all"]')
        .on('click.gridflow', '[data-action="expand-all"]', () => {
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
                getString('hideactivities', 'format_gridflow'),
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
