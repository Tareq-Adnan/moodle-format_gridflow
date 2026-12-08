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
 * GridFlow Course Format — activity & completion data builder.
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_gridflow\output;

use cm_info;
use completion_info;
use context_course;
use core_availability\info as availability_info;
use course_modinfo;
use moodle_url;
use stdClass;

/**
 * Builds activity lists and completion metrics for GridFlow templates.
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_builder {
    /** @var stdClass Course record. */
    protected stdClass $course;

    /** @var course_modinfo Course modinfo cache. */
    protected course_modinfo $modinfo;

    /** @var context_course Course context. */
    protected context_course $context;

    /** @var completion_info Completion info helper. */
    protected completion_info $completion;

    /** @var stdClass Current user record. */
    protected stdClass $user;

    /**
     * Constructor.
     *
     * @param stdClass $course Course record.
     * @param course_modinfo $modinfo Course modinfo cache.
     * @param context_course $context Course context.
     * @param stdClass $user Current user record.
     */
    public function __construct(
        stdClass $course,
        course_modinfo $modinfo,
        context_course $context,
        stdClass $user
    ) {
        $this->course = $course;
        $this->modinfo = $modinfo;
        $this->context = $context;
        $this->completion = new completion_info($course);
        $this->user = $user;
    }

    /**
     * Calculate overall course completion counts and percentage.
     *
     * @return array{percent: int, done: int, total: int}
     */
    public function get_overall_progress_counts(): array {
        if (!$this->completion->is_enabled()) {
            return ['percent' => 0, 'done' => 0, 'total' => 0];
        }
        $total = 0;
        $done = 0;
        foreach ($this->modinfo->cms as $mod) {
            if ($this->is_trackable_module($mod)) {
                $total++;
                if ($this->is_module_completed($mod)) {
                    $done++;
                }
            }
        }
        $percent = ($total > 0) ? (int)round(($done / $total) * 100) : 0;
        return ['percent' => $percent, 'done' => $done, 'total' => $total];
    }

    /**
     * Calculate overall course completion percentage.
     *
     * @return int Percentage 0-100.
     */
    public function calculate_overall_progress(): int {
        return $this->get_overall_progress_counts()['percent'];
    }

    /**
     * Build the activity list for a given section.
     *
     * @param int $sectionnum Section number.
     * @return array Zero-indexed list of activity template contexts.
     */
    public function get_section_activities(int $sectionnum): array {
        if (empty($this->modinfo->sections[$sectionnum])) {
            return [];
        }

        $canviewhidden = has_capability('moodle/course:viewhiddensections', $this->context);
        $activities = [];

        foreach ($this->modinfo->sections[$sectionnum] as $cmid) {
            $mod = $this->modinfo->cms[$cmid];
            if ($this->should_include_module($mod, $canviewhidden)) {
                $activities[] = $this->build_single_activity($mod);
            }
        }

        return array_values($activities);
    }

    /**
     * Summarize activity counts by module type.
     *
     * @param array $activities Section activities list.
     * @return string
     */
    public function build_type_summary(array $activities): string {
        $typecounts = [];
        foreach ($activities as $act) {
            $typecounts[$act['modname']] = ($typecounts[$act['modname']] ?? 0) + 1;
        }
        $parts = [];
        $strmgr = get_string_manager();
        foreach ($typecounts as $modname => $count) {
            $strkey = ($count > 1) ? 'modulenameplural' : 'modulename';
            $label = $strmgr->string_exists($strkey, $modname) ? get_string($strkey, $modname) : $modname;
            $parts[] = $count . ' ' . $label;
        }
        return implode(', ', $parts);
    }

    /**
     * Check if a course module counts toward overall completion.
     *
     * @param cm_info $mod Course module info.
     * @return bool
     */
    protected function is_trackable_module(cm_info $mod): bool {
        return ($mod->completion != COMPLETION_TRACKING_NONE && $mod->uservisible && !$mod->is_stealth());
    }

    /**
     * Check whether the current user completed the given module.
     *
     * @param cm_info $mod Course module info.
     * @return bool
     */
    protected function is_module_completed(cm_info $mod): bool {
        if (!$mod->uservisible) {
            return false;
        }
        $data = $this->completion->get_data($mod, true, $this->user->id);
        return in_array($data->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS]);
    }

    /**
     * Check whether a course module should be listed in view mode.
     *
     * @param cm_info $mod Course module info.
     * @param bool $canviewhidden Whether user can view hidden sections.
     * @return bool
     */
    protected function should_include_module(cm_info $mod, bool $canviewhidden): bool {
        if ($mod->is_stealth()) {
            return false;
        }
        return ($mod->is_visible_on_course_page() || $canviewhidden);
    }

    /**
     * Build template context for one course module.
     *
     * @param cm_info $mod Course module info.
     * @return array
     */
    protected function build_single_activity(cm_info $mod): array {
        $hascompletion = ($this->completion->is_enabled($mod) !== COMPLETION_TRACKING_NONE);
        $iconurl = $mod->get_icon_url();
        $activityurl = $this->resolve_activity_url($mod);
        $islabel = ($activityurl === '' && $mod->modname !== 'subsection');
        $description = $islabel ? $mod->get_formatted_content(['overflowdiv' => true, 'noclean' => true]) : '';
        $availinfo = $this->format_module_availability($mod);

        return [
            'id' => $mod->id,
            'title' => $mod->get_formatted_name(),
            'url' => $activityurl,
            'hasurl' => ($activityurl !== '' && $mod->uservisible),
            'islabel' => $islabel,
            'modname' => $mod->modname,
            'modnamestr' => $this->get_module_type_label($mod->modname),
            'iconurl' => $iconurl ? $iconurl->out(false) : '',
            'visible' => (bool)$mod->visible,
            'hidden' => !$mod->visible,
            'uservisible' => (bool)$mod->uservisible,
            'hascompletion' => $hascompletion,
            'completed' => $hascompletion ? $this->is_module_completed($mod) : false,
            'description' => $description,
            'hasdescription' => ($description !== ''),
            'availableinfo' => $availinfo,
            'hasavailableinfo' => ($availinfo !== ''),
            'purpose' => $this->get_activity_purpose($mod),
        ];
    }

    /**
     * Resolve localized module type label.
     *
     * @param string $modname Module frankenstyle shortname.
     * @return string
     */
    protected function get_module_type_label(string $modname): string {
        if (get_string_manager()->string_exists('modulename', $modname)) {
            return get_string('modulename', $modname);
        }
        return $modname;
    }

    /**
     * Format module availability notice when restricted.
     *
     * @param cm_info $mod Course module info.
     * @return string
     */
    protected function format_module_availability(cm_info $mod): string {
        if ($mod->uservisible || empty($mod->availableinfo)) {
            return '';
        }
        return availability_info::format_info($mod->availableinfo, $this->course);
    }

    /**
     * Resolve the target URL for an activity or subsection module.
     *
     * @param cm_info $mod Course module info.
     * @return string
     */
    protected function resolve_activity_url(cm_info $mod): string {
        if ($mod->modname === 'subsection') {
            return $this->resolve_subsection_url($mod);
        }
        return $mod->url ? $mod->url->out(false) : '';
    }

    /**
     * Resolve the target URL for a delegated subsection module.
     *
     * @param cm_info $mod Course module info.
     * @return string
     */
    protected function resolve_subsection_url(cm_info $mod): string {
        $sectionid = $this->extract_subsection_id($mod->customdata);
        if ($sectionid) {
            $section = $this->modinfo->get_section_info_by_id($sectionid);
            if ($section) {
                return (new moodle_url('/course/view.php', [
                    'id' => $mod->course,
                    'section' => $section->sectionnum,
                ]))->out(false);
            }
        }
        return (new moodle_url('/course/view.php', ['id' => $mod->course]))->out(false);
    }

    /**
     * Extract delegated section ID from subsection customdata.
     *
     * @param mixed $customdata Subsection customdata array or object.
     * @return int|null
     */
    protected function extract_subsection_id($customdata): ?int {
        if (is_array($customdata) && isset($customdata['sectionid'])) {
            return (int)$customdata['sectionid'];
        }
        if (is_object($customdata) && isset($customdata->sectionid)) {
            return (int)$customdata->sectionid;
        }
        return null;
    }

    /**
     * Map module purpose constant to CSS modifier class.
     *
     * @param cm_info $mod Course module info.
     * @return string
     */
    protected function get_activity_purpose(cm_info $mod): string {
        $purpose = plugin_supports('mod', $mod->modname, FEATURE_MOD_PURPOSE, MOD_PURPOSE_OTHER);
        if (defined('MOD_PURPOSE_INTERACTIVECONTENT') && $purpose === MOD_PURPOSE_INTERACTIVECONTENT) {
            return 'interactivecontent';
        }

        $map = [
            MOD_PURPOSE_ASSESSMENT => 'assessment',
            MOD_PURPOSE_COMMUNICATION => 'communication',
            MOD_PURPOSE_CONTENT => 'content',
            MOD_PURPOSE_COLLABORATION => 'collaboration',
        ];
        return $map[$purpose] ?? 'other';
    }
}
