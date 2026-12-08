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
 * GridFlow Course Format — view-mode data builder.
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_gridflow\output;

use context_course;
use core_availability\info as availability_info;
use core_text;
use core_user\fields;
use course_modinfo;
use format_gridflow;
use moodle_url;
use paging_bar;
use renderer_base;
use section_info;
use stdClass;

/**
 * Assembles template contexts for GridFlow overview and single-section views.
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_data {
    /** @var format_gridflow Format instance. */
    protected format_gridflow $format;

    /** @var stdClass Course record. */
    protected stdClass $course;

    /** @var course_modinfo Course modinfo cache. */
    protected course_modinfo $modinfo;

    /** @var context_course Course context. */
    protected context_course $context;

    /** @var activity_builder Activity data builder. */
    protected activity_builder $activities;

    /**
     * Constructor.
     *
     * @param format_gridflow $format Format instance.
     * @param stdClass $course Course record.
     * @param course_modinfo $modinfo Course modinfo cache.
     * @param stdClass $user Current user record.
     */
    public function __construct(
        format_gridflow $format,
        stdClass $course,
        course_modinfo $modinfo,
        stdClass $user
    ) {
        $this->format = $format;
        $this->course = $course;
        $this->modinfo = $modinfo;
        $this->context = context_course::instance($course->id);
        $this->activities = new activity_builder($course, $modinfo, $this->context, $user);
    }

    /**
     * Build template data for the single-section page.
     *
     * @param int $sectionnum Section number.
     * @return array
     */
    public function build_single_section_data(int $sectionnum): array {
        $sectioninfo = $this->modinfo->get_section_info($sectionnum);
        $activities = $this->activities->get_section_activities($sectionnum);
        $nav = $this->build_section_navigation($sectionnum);

        $totalacts = count($activities);
        $completedacts = count(array_filter($activities, fn($act) => $act['completed']));
        $progress = ($totalacts > 0) ? (int)round(($completedacts / $totalacts) * 100) : 0;

        $formatted = $this->format_section_summary($sectioninfo);
        $availinfo = $this->get_section_availability($sectioninfo);

        return array_merge($nav, [
            'courseid' => $this->course->id,
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false),
            'coursename' => format_string($this->course->fullname, true, ['context' => $this->context]),
            'sectionnum' => $sectionnum,
            'sectionid' => $sectioninfo->id,
            'title' => $this->format->get_section_name($sectioninfo),
            'summary' => $formatted,
            'hassummary' => $this->has_visible_content($formatted),
            'availableinfo' => $availinfo,
            'hasavailableinfo' => ($availinfo !== ''),
            'activities' => $activities,
            'hasactivities' => !empty($activities),
            'totalactivities' => $totalacts,
            'completedactivities' => $completedacts,
            'remainingactivities' => max(0, $totalacts - $completedacts),
            'sectionprogress' => $progress,
            'hasprogress' => ($totalacts > 0),
            'hidden' => !$sectioninfo->visible,
        ]);
    }

    /**
     * Build template data for the all-sections overview page.
     *
     * @param array $settings Format settings.
     * @param int $page Zero-based page index.
     * @param int $limit Items per page.
     * @param renderer_base $output Output renderer for paging bar and avatars.
     * @return array
     */
    public function build_overview_data(
        array $settings,
        int $page,
        int $limit,
        renderer_base $output
    ): array {
        $showprogress = !empty($settings['showprogressbar']);
        $overallprogress = $showprogress
            ? $this->activities->get_overall_progress_counts()
            : ['percent' => 0, 'done' => 0, 'total' => 0];
        $progresspercent = $overallprogress['percent'];

        $showteacher = !empty($settings['showteacherinfo']);
        $teachers = $showteacher ? $this->get_course_teachers($output) : [];

        $trunclen = max(0, (int)($settings['summarytruncatelength'] ?? 120));
        $collected = $this->collect_overview_sections($trunclen);

        $total = count($collected['sections']);
        $safeindex = $this->clamp_page($page, $total, $limit);
        $cards = $this->build_paged_cards($collected['sections'], $safeindex, $limit, $trunclen);

        $gridcols = max(1, min(4, (int)($settings['gridcolumns'] ?? 3)));
        $baseurl = new moodle_url('/course/view.php', ['id' => $this->course->id]);
        $pagingbar = new paging_bar($total, $safeindex, $limit, $baseurl);

        $progresssegments = $this->build_progress_segments($cards);

        return [
            'courseid' => $this->course->id,
            'gridcols' => $gridcols,
            'colclass' => 'col-lg-' . (int)(12 / $gridcols) . ' col-md-6 col-12',
            'cardstyleclass' => 'cardstyle-' . (int)($settings['sectioncardstyle'] ?? 0),
            'gridflow_accstyleclass' => 'accstyle-' . (int)($settings['accordionheaderstyle'] ?? 0),
            'showprogress' => $showprogress,
            'progresspercent' => $progresspercent,
            'progressdone' => $overallprogress['done'],
            'progresstotal' => $overallprogress['total'],
            'hastrackableprogress' => ($overallprogress['total'] > 0),
            'progressactivitieslabel' => get_string('ofactivities', 'format_gridflow', (object)[
                'done' => '<strong>' . $overallprogress['done'] . '</strong>',
                'total' => '<strong>' . $overallprogress['total'] . '</strong>',
            ]),
            'progresssegments' => $progresssegments,
            'hasprogresssegments' => !empty($progresssegments),
            'showteacher' => ($showteacher && !empty($teachers)),
            'teachers' => array_values($teachers),
            'showheader' => ($showprogress || ($showteacher && !empty($teachers))),
            'generalsection' => $collected['general'],
            'hasgeneralsection' => !empty($collected['general']),
            'sections' => array_values($cards),
            'hassections' => !empty($cards),
            'defaultexpanded' => (int)($settings['defaultsectionexpanded'] ?? 1),
            'sectionnum' => $collected['count'],
            'sectioncountlabel' => get_string(
                ($collected['count'] === 1) ? 'nsection' : 'nsections',
                'format_gridflow',
                $collected['count']
            ),
            'pagingbar' => $output->render($pagingbar),
            'showcoursecontentsheading' => !empty($settings['showcoursecontentsheading']),
        ];
    }

    /**
     * Build non-hidden section progress segments for the Clean Variant header bar.
     *
     * @param array $cards Built section card contexts for the active page.
     * @return array
     */
    protected function build_progress_segments(array $cards): array {
        $segments = [];
        foreach ($cards as $card) {
            if (!empty($card['hidden'])) {
                continue;
            }
            $secnum = get_string('sectionname', 'format_gridflow') . ' ' . $card['indexpadded'];
            $plainname = html_entity_decode(strip_tags((string)$card['title']), ENT_QUOTES, 'UTF-8');
            $segments[] = [
                'id' => $card['id'],
                'index' => $card['index'],
                'sectionprogress' => $card['sectionprogress'],
                'isallcompleted' => $card['isallcompleted'],
                'segmenttitle' => $secnum . ' · ' . $plainname . ' ('
                    . $card['completedactivities'] . '/' . $card['totalactivities'] . ')',
                'segmentarialabel' => get_string('jumpsectionlabel', 'format_gridflow', (object)[
                    'title' => $plainname,
                    'done' => $card['completedactivities'],
                    'total' => $card['totalactivities'],
                ]),
            ];
        }
        return $segments;
    }

    /**
     * Slice and build section cards for the active page.
     *
     * @param array $sections All visible overview sections.
     * @param int $page Zero-based page index.
     * @param int $limit Items per page.
     * @param int $trunclen Summary truncation length.
     * @return array
     */
    protected function build_paged_cards(array $sections, int $page, int $limit, int $trunclen): array {
        $cards = [];
        foreach (array_slice($sections, $page * $limit, $limit) as [$num, $info]) {
            $card = $this->build_section_card($info, $num, $trunclen);
            if ($card !== null) {
                $cards[] = $card;
            }
        }
        return $cards;
    }

    /**
     * Clamp requested page index to valid bounds.
     *
     * @param int $page Requested page.
     * @param int $total Total items.
     * @param int $limit Page size.
     * @return int
     */
    protected function clamp_page(int $page, int $total, int $limit): int {
        $clamped = max(0, $page);
        $maxpage = ($total > 0) ? (int)ceil($total / $limit) - 1 : 0;
        return min($clamped, $maxpage);
    }

    /**
     * Collect section 0 data and eligible overview sections.
     *
     * @param int $trunclen Summary truncation length.
     * @return array
     */
    protected function collect_overview_sections(int $trunclen): array {
        $hidegeneral = $this->format->hide_general_section_when_empty($this->course);
        $general = null;
        $sections = [];
        $count = 0;

        foreach ($this->modinfo->get_section_info_all() as $num => $info) {
            if (!$this->format->is_section_visible($info)) {
                continue;
            }
            if ((int)$num === 0) {
                if (!$hidegeneral) {
                    $general = $this->build_section_card($info, $num, $trunclen);
                }
                continue;
            }
            if ($this->is_overview_section_visible($num, $info)) {
                $count++;
                $sections[] = [$num, $info];
            }
        }

        return ['general' => $general, 'sections' => $sections, 'count' => $count];
    }

    /**
     * Check whether a non-general section should appear on the overview page.
     *
     * @param int $num Section number.
     * @param section_info $info Section info object.
     * @return bool
     */
    protected function is_overview_section_visible(int $num, section_info $info): bool {
        if ($this->is_section_delegated($info)) {
            return false;
        }
        $hascms = !empty($this->modinfo->sections[$num]);
        $hassummary = trim((string)($info->summary ?? '')) !== '';
        $hasavail = !$info->uservisible && !empty($info->availableinfo);
        return ($hascms || $hassummary || $hasavail);
    }

    /**
     * Build prev/next section navigation URLs and titles.
     *
     * @param int $sectionnum Current section number.
     * @return array
     */
    protected function build_section_navigation(int $sectionnum): array {
        $allsections = $this->modinfo->get_section_info_all();
        ksort($allsections);

        $navnums = [];
        foreach ($allsections as $num => $sec) {
            if ($num > 0 && !$this->is_section_delegated($sec) && $this->format->is_section_visible($sec)) {
                $navnums[] = $num;
            }
        }

        $prev = $this->build_neighbor_link($allsections, $navnums, $sectionnum, -1);
        $next = $this->build_neighbor_link($allsections, $navnums, $sectionnum, 1);

        return [
            'prevurl' => $prev['url'],
            'prevtitle' => $prev['title'],
            'hasprev' => !empty($prev['url']),
            'nexturl' => $next['url'],
            'nexttitle' => $next['title'],
            'hasnext' => !empty($next['url']),
        ];
    }

    /**
     * Build URL and title for a neighboring section.
     *
     * @param array $allsections All course section_info objects.
     * @param int[] $navnums Ordered navigable section numbers.
     * @param int $current Current section number.
     * @param int $offset -1 for previous, +1 for next.
     * @return array
     */
    protected function build_neighbor_link(array $allsections, array $navnums, int $current, int $offset): array {
        $pos = array_search($current, $navnums, true);
        if ($pos === false || !isset($navnums[$pos + $offset])) {
            return ['url' => null, 'title' => null];
        }
        $targetnum = $navnums[$pos + $offset];
        $url = (new moodle_url('/course/view.php', ['id' => $this->course->id, 'section' => $targetnum]))->out(false);
        return ['url' => $url, 'title' => $this->format->get_section_name($allsections[$targetnum])];
    }

    /**
     * Build template context for a single section card/accordion item.
     *
     * @param section_info $info Section info object.
     * @param int $num Section number.
     * @param int $trunclen Summary truncation length.
     * @return array|null
     */
    protected function build_section_card(section_info $info, int $num, int $trunclen): ?array {
        if (!$this->format->is_section_visible($info)) {
            return null;
        }

        $formatted = $this->format_section_summary($info);
        $summarytext = trim(strip_tags($formatted));
        $summaryshort = $this->truncate_summary($summarytext, $trunclen);
        $canseeactivities = ($info->uservisible || has_capability('moodle/course:viewhiddensections', $this->context));
        $activities = $canseeactivities ? $this->activities->get_section_activities($num) : [];
        $totalacts = count($activities);
        $completedacts = count(array_filter($activities, fn($act) => $act['completed']));
        $availinfo = $this->get_section_availability($info);

        return [
            'index' => $num,
            'indexpadded' => str_pad((string)$num, 2, '0', STR_PAD_LEFT),
            'id' => $info->id,
            'title' => $this->format->get_section_name($info),
            'summary' => $formatted,
            'summarytext' => $summarytext,
            'summaryshort' => $summaryshort,
            'hassummaryshort' => ($summaryshort !== ''),
            'usesummaryshort' => ($trunclen > 0 && $summaryshort !== ''),
            'hassummary' => $this->has_visible_content($formatted),
            'availableinfo' => $availinfo,
            'hasavailableinfo' => ($availinfo !== ''),
            'uservisible' => (bool)$info->uservisible,
            'activities' => array_values($activities),
            'hasactivities' => !empty($activities),
            'totalactivities' => $totalacts,
            'completedactivities' => $completedacts,
            'activitycountlabel' => get_string(($totalacts === 1) ? 'nactivity' : 'nactivities', 'format_gridflow', $totalacts),
            'haspartialdone' => ($completedacts > 0 && $completedacts < $totalacts),
            'partialdonelabel' => ($completedacts > 0 && $completedacts < $totalacts)
                ? get_string('ndone', 'format_gridflow', $completedacts)
                : '',
            'completedoutof' => ($totalacts > 0)
                ? get_string('completedoutof', 'format_gridflow', (object)['done' => $completedacts, 'total' => $totalacts])
                : '',
            'completedoutofshort' => ($totalacts > 0)
                ? get_string('ndoneof', 'format_gridflow', (object)['done' => $completedacts, 'total' => $totalacts])
                : '',
            'activityinfostring' => $this->activities->build_type_summary($activities),
            'sectionprogress' => ($totalacts > 0) ? (int)round(($completedacts / $totalacts) * 100) : 0,
            'hasprogress' => ($totalacts > 0),
            'visible' => (bool)$info->visible,
            'hidden' => !$info->visible,
            'sectionurl' => (new moodle_url('/course/view.php', ['id' => $this->course->id, 'section' => $num]))->out(false),
            'isgeneral' => ($num === 0),
            'isallcompleted' => ($totalacts > 0 && $completedacts === $totalacts),
        ];
    }

    /**
     * Truncate plain summary text to the configured maximum length.
     *
     * @param string $text Plain summary text.
     * @param int $trunclen Max characters (0 = no truncation).
     * @return string
     */
    protected function truncate_summary(string $text, int $trunclen): string {
        if ($trunclen > 0 && core_text::strlen($text) > $trunclen) {
            return core_text::substr($text, 0, $trunclen) . '…';
        }
        return $text;
    }

    /**
     * Format section availability info when restricted.
     *
     * @param section_info $sectioninfo Section info object.
     * @return string
     */
    protected function get_section_availability(section_info $sectioninfo): string {
        if (!$sectioninfo->uservisible && !empty($sectioninfo->availableinfo)) {
            return availability_info::format_info($sectioninfo->availableinfo, $this->course);
        }
        return '';
    }

    /**
     * Format a section summary with rewritten pluginfile URLs and Moodle filters.
     *
     * @param section_info $sectioninfo Section info object.
     * @return string Formatted HTML summary.
     */
    protected function format_section_summary(section_info $sectioninfo): string {
        $raw = (string)($sectioninfo->summary ?? '');
        if ($raw === '') {
            return '';
        }

        $rewritten = file_rewrite_pluginfile_urls(
            $raw,
            'pluginfile.php',
            $this->context->id,
            'course',
            'section',
            $sectioninfo->id
        );
        $options = new stdClass();
        $options->noclean = true;
        $options->overflowdiv = true;
        $options->context = $this->context;

        return format_text($rewritten, $sectioninfo->summaryformat ?? FORMAT_HTML, $options);
    }

    /**
     * Check whether formatted HTML contains visible text or embedded media.
     *
     * @param string $html Formatted HTML string.
     * @return bool
     */
    protected function has_visible_content(string $html): bool {
        if (trim(strip_tags($html)) !== '') {
            return true;
        }
        return (bool)preg_match('/<(img|video|audio|iframe|svg|object|embed)\b/i', $html);
    }

    /**
     * Determine whether a section is a delegated subsection safely across Moodle 4.4+.
     *
     * @param section_info $sectioninfo Section info object.
     * @return bool
     */
    protected function is_section_delegated(section_info $sectioninfo): bool {
        if (method_exists($sectioninfo, 'is_delegated')) {
            return $sectioninfo->is_delegated();
        }
        return false;
    }

    /**
     * Fetch unique course contacts / teachers for the course header.
     *
     * @param renderer_base $output Output renderer for user avatars.
     * @return array
     */
    protected function get_course_teachers(renderer_base $output): array {
        $roleids = $this->get_contact_role_ids();
        if (empty($roleids)) {
            return [];
        }

        $fieldselect = fields::for_userpic()->get_sql('u', false, '', '', false)->selects;
        $teachers = [];
        $seen = [];

        foreach ($roleids as $roleid) {
            $list = get_role_users($roleid, $this->context, false, $fieldselect, 'u.lastname, u.firstname, u.id', true, '', 0, 5);
            if (!is_iterable($list)) {
                continue;
            }
            $this->append_unique_teachers($teachers, $seen, $list, $output);
            if (count($teachers) >= 5) {
                break;
            }
        }

        return $teachers;
    }

    /**
     * Append unique teacher records up to the display cap.
     *
     * @param array $teachers Accumulated teachers list.
     * @param array $seen Map of seen user IDs.
     * @param iterable $list Role user list.
     * @param renderer_base $output Output renderer.
     */
    protected function append_unique_teachers(
        array &$teachers,
        array &$seen,
        iterable $list,
        renderer_base $output
    ): void {
        foreach ($list as $teacher) {
            if (isset($seen[$teacher->id])) {
                continue;
            }
            $seen[$teacher->id] = true;
            $teachers[] = [
                'fullname' => fullname($teacher),
                'picture' => $output->user_picture($teacher, ['size' => 35]),
            ];
            if (count($teachers) >= 5) {
                return;
            }
        }
    }

    /**
     * Resolve role IDs used for course contact display.
     *
     * @return int[]
     */
    protected function get_contact_role_ids(): array {
        global $CFG;

        if (!empty($CFG->coursecontact)) {
            $roleids = array_filter(array_map('intval', explode(',', $CFG->coursecontact)));
            if (!empty($roleids)) {
                return $roleids;
            }
        }

        return array_keys(get_roles_with_capability('moodle/course:update', CAP_ALLOW, $this->context));
    }
}
