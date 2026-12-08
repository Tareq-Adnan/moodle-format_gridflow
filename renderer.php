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
 * GridFlow Course Format — Renderer.
 *
 * Handles view-mode rendering (edit mode uses Moodle core output classes):
 *   render_gridflow()       — all-sections overview (cards or accordion)
 *   render_single_section() — single section activity list page
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use format_gridflow\output\course_data;

/**
 * GridFlow renderer.
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class format_gridflow_renderer extends core_courseformat\output\section_renderer {
    /** @var format_gridflow Course format instance. */
    protected $courseformat;

    /**
     * Constructor method, calls the parent constructor.
     *
     * @param moodle_page $page Target page object.
     * @param string $target One of rendering target constants.
     */
    public function __construct(moodle_page $page, $target) {
        parent::__construct($page, $target);
        $this->courseformat = course_get_format($page->course);
    }

    /**
     * Generate the starting container html for a list of sections.
     *
     * @return string HTML to output.
     */
    protected function start_section_list() {
        return html_writer::start_tag('ul', ['class' => 'gridflow-sections']);
    }

    /**
     * Generate the closing container html for a list of sections.
     *
     * @return string HTML to output.
     */
    protected function end_section_list() {
        return html_writer::end_tag('ul');
    }

    /**
     * Generate the title for this section page.
     *
     * @return string Page title.
     */
    protected function page_title() {
        return get_string('sectionname', 'format_gridflow');
    }

    /**
     * Render a single section page (/course/view.php?id=X&section=N).
     *
     * @param stdClass $course Course record.
     * @param int $sectionnum The section number.
     * @param course_modinfo $modinfo Course modinfo cache.
     * @return string Rendered HTML.
     */
    public function render_single_section($course, $sectionnum, $modinfo) {
        global $USER;

        $builder = new course_data($this->courseformat, $course, $modinfo, $USER);
        $data = $builder->build_single_section_data((int)$sectionnum);

        $this->page->requires->js_call_amd('format_gridflow/main', 'init', [[
            'layout' => FORMAT_GRIDFLOW_LAYOUT_GRID,
            'expanded' => 1,
            'courseid' => (int)$course->id,
            'userid' => (int)$USER->id,
        ]]);

        return $this->render_from_template('format_gridflow/layout_single_section', $data);
    }

    /**
     * Render the full course overview (view mode).
     *
     * @param stdClass $course Course record.
     * @param array $settings Format settings.
     * @param int $layout Selected layout constant.
     * @return string Rendered HTML.
     */
    public function render_gridflow($course, $settings, $layout) {
        global $USER;

        $modinfo = get_fast_modinfo($course);
        $page = max(0, optional_param('page', 0, PARAM_INT));

        $builder = new course_data($this->courseformat, $course, $modinfo, $USER);
        $data = $builder->build_overview_data($settings, $page, 12, $this->output);

        $this->page->requires->js_call_amd('format_gridflow/main', 'init', [[
            'layout' => (int)$layout,
            'expanded' => (int)$data['defaultexpanded'],
            'courseid' => (int)$course->id,
            'userid' => (int)$USER->id,
        ]]);

        $template = ((int)$layout === FORMAT_GRIDFLOW_LAYOUT_ACCORDION)
            ? 'format_gridflow/layout_accordion'
            : 'format_gridflow/layout_grid';

        return $this->render_from_template($template, $data);
    }
}
