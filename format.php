<?php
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
 * GridFlow Course Format — format.php
 *
 * Three rendering modes:
 *   1. EDITING ON               -> Moodle core component renderer (full edit UI)
 *   2. EDITING OFF + ?section=N -> Single-section page (activities list for that section)
 *   3. EDITING OFF              -> Custom card/accordion overview
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/completionlib.php');

$format = course_get_format($course);
$course = $format->get_course();
$modinfo = get_fast_modinfo($course);
$renderer = $PAGE->get_renderer('format_gridflow');
$settings = $format->get_settings();
$layout = (int)($settings['gridflowlayout'] ?? FORMAT_GRIDFLOW_LAYOUT_GRID);

// Get requested section number (0 = show all).
$displaysection = max(0, optional_param('section', 0, PARAM_INT));

// Make sure section 0 exists.
course_create_sections_if_missing($course, 0);

// Edit mode: delegate to Moodle 4.x+ core reactive output.
if ($PAGE->user_is_editing()) {
    if ($displaysection > 0) {
        $format->set_sectionnum($displaysection);
    }
    $outputclass = $format->get_output_classname('content');
    $widget = new $outputclass($format);
    echo $renderer->render($widget);
    return;
}

// View mode: single section page (?section=N).
if ($displaysection > 0) {
    $sectioninfo = $modinfo->get_section_info($displaysection);

    if (!$sectioninfo) {
        redirect(course_get_url($course));
    }

    $context = context_course::instance($course->id);
    if (
        !$sectioninfo->uservisible &&
        !has_capability('moodle/course:viewhiddensections', $context)
    ) {
        $message = $sectioninfo->availableinfo ? get_string('notavailable') : '';
        redirect(course_get_url($course), $message);
    }

    echo $renderer->render_single_section($course, $displaysection, $modinfo);
    return;
}

// View mode: all sections overview (card / accordion).
echo $renderer->render_gridflow($course, $settings, $layout);
