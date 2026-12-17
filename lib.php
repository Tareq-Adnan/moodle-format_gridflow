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
 * GridFlow Course Format — main format class.
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/format/lib.php');

// Layout constants — also defined defensively in settings.php.
defined('FORMAT_GRIDFLOW_LAYOUT_GRID') || define('FORMAT_GRIDFLOW_LAYOUT_GRID', 0);
defined('FORMAT_GRIDFLOW_LAYOUT_ACCORDION') || define('FORMAT_GRIDFLOW_LAYOUT_ACCORDION', 1);

/**
 * GridFlow course format.
 *
 * Extends core_courseformat\base (Moodle 4.4 - 5.x).
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class format_gridflow extends core_courseformat\base {
    /** @var array|null Cached format settings. */
    protected ?array $settings = null;

    /**
     * Indicate this format uses sections.
     *
     * @return bool
     */
    public function uses_sections() {
        return true;
    }

    /**
     * Indicate this format uses the Moodle Course Index drawer.
     *
     * @return bool
     */
    public function uses_course_index() {
        return true;
    }

    /**
     * Indicate this format supports the Moodle 4.x+ reactive component system.
     *
     * @return bool
     */
    public function supports_components() {
        return true;
    }

    /**
     * Indicate AJAX is supported.
     *
     * @return stdClass
     */
    public function supports_ajax() {
        $ajaxsupport = new stdClass();
        $ajaxsupport->capable = true;
        return $ajaxsupport;
    }

    /**
     * Generate the title for this section page.
     *
     * @return string
     */
    public function page_title(): string {
        return get_string('sectionoutline');
    }

    /**
     * Get and cache format settings for this course instance.
     *
     * @return array
     */
    public function get_settings(): array {
        if (empty($this->settings)) {
            $this->settings = $this->get_format_options();
        }
        return $this->settings;
    }

    /**
     * Read an integer plugin config with a safe fallback when unset.
     *
     * @param string $name Config key under format_gridflow.
     * @param int $default Fallback value when config is not set.
     * @return int
     */
    protected static function get_int_config(string $name, int $default): int {
        $value = get_config('format_gridflow', $name);
        if ($value === false || $value === '') {
            return $default;
        }
        return (int)$value;
    }

    /**
     * Returns the display name of the given section.
     *
     * @param int|stdClass|section_info $section Section object or section number.
     * @return string
     */
    public function get_section_name($section) {
        $section = $this->get_section($section);
        if (!$section) {
            return '';
        }
        if ((string)$section->name !== '') {
            return format_string($section->name, true, ['context' => $this->get_context()]);
        }
        return $this->get_default_section_name($section);
    }

    /**
     * Returns the default section name.
     *
     * @param int|stdClass|section_info $section Section object or section number.
     * @return string
     */
    public function get_default_section_name($section) {
        $section = $this->get_section($section);
        if (!$section) {
            return '';
        }
        if ((int)$section->section === 0) {
            return get_string('section0name', 'format_gridflow');
        }
        return get_string('sectionname', 'format_gridflow') . ' ' . $section->section;
    }

    /**
     * Return the URL to view the course or a specific section.
     *
     * Routes section navigation through /course/view.php?id=X&section=N so
     * Course Index, breadcrumbs, and cards share the same GridFlow flow.
     *
     * @param int|stdClass|section_info|null $section Section object or number.
     * @param array $options View URL options ('navigation', 'sr', 'expanded').
     * @return moodle_url
     */
    public function get_view_url($section, $options = []) {
        $course = $this->get_course();
        $courseid = $course ? $course->id : $this->courseid;
        $target = is_object($section) || is_null($section)
            ? $section
            : $this->get_section($section, IGNORE_MISSING);

        $pagesection = $this->resolve_page_section($target, $options);
        $params = ['id' => $courseid];
        if ($pagesection && (int)$pagesection->section > 0) {
            $params['section'] = (int)$pagesection->section;
        }

        $url = new moodle_url('/course/view.php', $params);
        if ($this->should_add_section_anchor($target, $pagesection)) {
            $url->set_anchor('section-' . $target->section);
        }

        return $url;
    }

    /**
     * Resolve the target page section for view URL generation.
     *
     * @param stdClass|section_info|null $section Target section.
     * @param array $options View options array.
     * @return stdClass|section_info|null
     */
    protected function resolve_page_section($section, array $options) {
        if (array_key_exists('sr', $options)) {
            return is_null($options['sr']) ? null : $this->get_section($options['sr'], IGNORE_MISSING);
        }
        if (empty($options['navigation'])) {
            return null;
        }
        if ($section && method_exists($section, 'get_component_instance')) {
            $delegate = $section->get_component_instance();
            if ($delegate) {
                return $delegate->get_parent_section();
            }
        }
        return $section;
    }

    /**
     * Determine whether an anchor fragment should be appended to a view URL.
     *
     * @param stdClass|section_info|null $section Target section.
     * @param stdClass|section_info|null $pagesection Page section.
     * @return bool
     */
    protected function should_add_section_anchor($section, $pagesection): bool {
        if (!$this->uses_sections() || !$section) {
            return false;
        }
        $pageid = $pagesection ? $pagesection->id : null;
        return $section->id != $pageid;
    }

    /**
     * Determine whether the general section (section 0) should be hidden.
     *
     * @param stdClass $course Course record.
     * @return bool
     */
    public function hide_general_section_when_empty($course): bool {
        $settings = $this->get_settings();
        if (empty($settings['hidegeneralsectionwhenempty'])) {
            return false;
        }
        $modinfo = get_fast_modinfo($course);
        $general = $modinfo->get_section_info(0);
        if (!$general) {
            return empty($modinfo->sections[0]);
        }
        $summary = (string)($general->summary ?? '');
        $hastext = trim(strip_tags($summary)) !== '';
        $hasmedia = (bool)preg_match('/<(img|video|audio|iframe|svg|object|embed)\b/i', $summary);
        return (!$hastext && !$hasmedia && empty($modinfo->sections[0]));
    }

    /**
     * Define course-level format options.
     *
     * @param bool $foreditform Whether options are being requested for the edit form.
     * @return array
     */
    public function course_format_options($foreditform = false) {
        $options = [
            'hiddensections' => [
                'default' => (int)get_config('moodlecourse', 'hiddensections'),
                'type' => PARAM_INT,
            ],
            'gridflowlayout' => [
                'default' => self::get_int_config('defaultlayout', FORMAT_GRIDFLOW_LAYOUT_GRID),
                'type' => PARAM_INT,
            ],
            'gridcolumns' => [
                'default' => self::get_int_config('defaultgridcolumns', 3),
                'type' => PARAM_INT,
            ],
            'showprogressbar' => [
                'default' => self::get_int_config('defaultshowprogressbar', 1),
                'type' => PARAM_INT,
            ],
            'showteacherinfo' => [
                'default' => self::get_int_config('defaultshowteacherinfo', 1),
                'type' => PARAM_INT,
            ],
            'sectioncardstyle' => [
                'default' => 0,
                'type' => PARAM_INT,
            ],
            'defaultsectionexpanded' => [
                'default' => 1,
                'type' => PARAM_INT,
            ],
            'summarytruncatelength' => [
                'default' => max(0, self::get_int_config('defaultsummarytruncatelength', 120)),
                'type' => PARAM_INT,
            ],
            'hidegeneralsectionwhenempty' => [
                'default' => self::get_int_config('hidegeneralsectionwhenempty', 0),
                'type' => PARAM_INT,
            ],
            'showcoursecontentsheading' => [
                'default' => self::get_int_config('defaultshowcoursecontentsheading', 1),
                'type' => PARAM_INT,
            ],
            'accordionheaderstyle' => [
                'default' => self::get_int_config('defaultaccordionheaderstyle', 0),
                'type' => PARAM_INT,
            ],
        ];

        if ($foreditform) {
            $options = array_merge_recursive($options, $this->get_course_format_form_edits());
        }

        return $options;
    }

    /**
     * Build form element metadata for course format options.
     *
     * @return array
     */
    protected function get_course_format_form_edits(): array {
        $yesno = [1 => new lang_string('yes'), 0 => new lang_string('no')];
        $cols = [
            2 => '2 ' . new lang_string('columns', 'format_gridflow'),
            3 => '3 ' . new lang_string('columns', 'format_gridflow'),
            4 => '4 ' . new lang_string('columns', 'format_gridflow'),
        ];

        $hiddensectionslist = new core\output\choicelist();
        $hiddensectionslist->set_allow_empty(false);
        $hiddensectionslist->add_option(
            1,
            new lang_string('hiddensectionsinvisible'),
            [
                'description' => new lang_string('hiddensectionsinvisible_description'),
            ]
        );
        $hiddensectionslist->add_option(
            0,
            new lang_string('hiddensectionscollapsed'),
            [
                'description' => new lang_string('hiddensectionscollapsed_description'),
            ]
        );

        return [
            'hiddensections' => [
                'label' => new lang_string('hiddensections'),
                'element_type' => 'choicedropdown',
                'element_attributes' => [
                    $hiddensectionslist,
                ],
            ],
            'gridflowlayout' => $this->select_option('gridflowlayout', [
                FORMAT_GRIDFLOW_LAYOUT_GRID => new lang_string('gridflow_layout_grid', 'format_gridflow'),
                FORMAT_GRIDFLOW_LAYOUT_ACCORDION => new lang_string('gridflow_layout_accordion', 'format_gridflow'),
            ]),
            'gridcolumns' => $this->select_option('gridcolumns', $cols),
            'showprogressbar' => $this->select_option('showprogressbar', $yesno),
            'showteacherinfo' => $this->select_option('showteacherinfo', $yesno),
            'sectioncardstyle' => $this->select_option('sectioncardstyle', [
                0 => new lang_string('cardstyle_default', 'format_gridflow'),
                1 => new lang_string('cardstyle_flat', 'format_gridflow'),
                2 => new lang_string('cardstyle_minimal', 'format_gridflow'),
            ]),
            'defaultsectionexpanded' => $this->select_option('defaultsectionexpanded', [
                1 => new lang_string('expanded', 'format_gridflow'),
                0 => new lang_string('collapsed', 'format_gridflow'),
            ]),
            'summarytruncatelength' => [
                'label' => new lang_string('summarytruncatelength', 'format_gridflow'),
                'element_type' => 'text',
                'help' => 'summarytruncatelength',
                'help_component' => 'format_gridflow',
            ],
            'hidegeneralsectionwhenempty' => $this->select_option('hidegeneralsectionwhenempty', [
                0 => new lang_string('show'),
                1 => new lang_string('hide'),
            ]),
            'showcoursecontentsheading' => $this->select_option('showcoursecontentsheading', $yesno),
            'accordionheaderstyle' => $this->select_option('accordionheaderstyle', [
                0 => new lang_string('headerstyle_default', 'format_gridflow'),
                1 => new lang_string('headerstyle_colored', 'format_gridflow'),
                2 => new lang_string('headerstyle_bold', 'format_gridflow'),
            ]),
        ];
    }

    /**
     * Build a select form option entry for format_gridflow.
     *
     * @param string $key Language string and option key.
     * @param array $choices Select option map.
     * @return array
     */
    protected function select_option(string $key, array $choices): array {
        return [
            'label' => new lang_string($key, 'format_gridflow'),
            'element_type' => 'select',
            'element_attributes' => [$choices],
            'help' => $key,
            'help_component' => 'format_gridflow',
        ];
    }

    /**
     * Validate course format edit form fields.
     *
     * @param array $data Submitted form data.
     * @param array $files Uploaded files.
     * @param array $errors Existing errors.
     * @return array Validation errors keyed by element name.
     */
    public function edit_form_validation($data, $files, $errors) {
        $newerrors = [];
        if (isset($data['summarytruncatelength']) && (int)$data['summarytruncatelength'] < 0) {
            $newerrors['summarytruncatelength'] = get_string('err_positive_number', 'format_gridflow');
        }
        return $newerrors;
    }

    /**
     * Sections can be deleted.
     *
     * @param stdClass|section_info $section Section record.
     * @return bool
     */
    public function can_delete_section($section) {
        return true;
    }

    /**
     * Whether to show the news/announcements forum link.
     *
     * @return bool
     */
    public function supports_news() {
        return true;
    }

    /**
     * Returns default blocks for this format.
     *
     * @return array
     */
    public function get_default_blocks() {
        return [BLOCK_POS_LEFT => [], BLOCK_POS_RIGHT => []];
    }

    /**
     * Allow stealth module visibility.
     *
     * @param cm_info $cm Course module info.
     * @param section_info $section Section info.
     * @return bool
     */
    public function allow_stealth_module_visibility($cm, $section) {
        return true;
    }
}
