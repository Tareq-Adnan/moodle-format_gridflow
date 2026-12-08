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

namespace format_gridflow;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Unit tests for GridFlow course format.
 *
 * @package    format_gridflow
 * @copyright  2026 GridFlow
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_gridflow::class)]
final class format_gridflow_test extends \advanced_testcase {
    /**
     * Test section name resolution with default and custom names.
     *
     * @return void
     */
    public function test_get_section_name(): void {
        global $DB;
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(
            ['numsections' => 3, 'format' => 'gridflow'],
            ['createsections' => true]
        );
        $format = course_get_format($course);
        $sections = $DB->get_records('course_sections', ['course' => $course->id], 'section ASC');

        foreach ($sections as $section) {
            $this->assertEquals(
                $format->get_default_section_name($section),
                $format->get_section_name($section)
            );
        }

        // Custom section name with entities must be formatted via format_string, not decoded into raw HTML.
        $sec1 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 1], '*', MUST_EXIST);
        $sec1->name = 'Unit &amp; Intro';
        $DB->update_record('course_sections', $sec1);
        rebuild_course_cache($course->id, true);

        $updatedformat = course_get_format($course);
        $this->assertSame('Unit &amp; Intro', $updatedformat->get_section_name(1));
    }

    /**
     * Test Course Index and component support flags.
     *
     * @return void
     */
    public function test_capabilities_flags(): void {
        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course(['format' => 'gridflow']);
        $format = course_get_format($course);

        $this->assertTrue($format->uses_sections());
        $this->assertTrue($format->uses_course_index());
        $this->assertTrue($format->supports_components());
        $this->assertTrue($format->supports_ajax()->capable);
    }

    /**
     * Test get_view_url routes single sections to /course/view.php?id=X&section=N.
     *
     * @return void
     */
    public function test_get_view_url(): void {
        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course(
            ['numsections' => 3, 'format' => 'gridflow'],
            ['createsections' => true]
        );
        $format = course_get_format($course);

        $courseurl = $format->get_view_url(null);
        $this->assertStringEndsWith('/course/view.php', $courseurl->get_path());
        $this->assertEquals($course->id, $courseurl->get_param('id'));
        $this->assertNull($courseurl->get_param('section'));

        $sec2url = $format->get_view_url(2, ['navigation' => true]);
        $this->assertStringEndsWith('/course/view.php', $sec2url->get_path());
        $this->assertEquals($course->id, $sec2url->get_param('id'));
        $this->assertEquals(2, $sec2url->get_param('section'));
    }

    /**
     * Test admin config defaults propagate into course_format_options.
     *
     * @return void
     */
    public function test_course_format_options_defaults(): void {
        $this->resetAfterTest(true);

        set_config('defaultlayout', GRIDFLOW_LAYOUT_ACCORDION, 'format_gridflow');
        set_config('defaultgridcolumns', 4, 'format_gridflow');
        set_config('defaultshowprogressbar', 0, 'format_gridflow');
        set_config('defaultshowteacherinfo', 0, 'format_gridflow');
        set_config('hidegeneralsectionwhenempty', 1, 'format_gridflow');
        set_config('defaultshowcoursecontentsheading', 0, 'format_gridflow');
        set_config('defaultaccordionheaderstyle', 2, 'format_gridflow');

        $course = $this->getDataGenerator()->create_course(['format' => 'gridflow']);
        $format = course_get_format($course);
        $opts = $format->course_format_options();

        $this->assertSame(GRIDFLOW_LAYOUT_ACCORDION, $opts['gridflowlayout']['default']);
        $this->assertSame(4, $opts['gridcolumns']['default']);
        $this->assertSame(0, $opts['showprogressbar']['default']);
        $this->assertSame(0, $opts['showteacherinfo']['default']);
        $this->assertSame(1, $opts['hidegeneralsectionwhenempty']['default']);
        $this->assertSame(0, $opts['showcoursecontentsheading']['default']);
        $this->assertSame(2, $opts['accordionheaderstyle']['default']);
    }

    /**
     * Test hide_general_section_when_empty respects text and media summaries.
     *
     * @return void
     */
    public function test_hide_general_section_when_empty(): void {
        global $DB;
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course([
            'format' => 'gridflow',
            'hidegeneralsectionwhenempty' => 1,
        ]);
        $format = course_get_format($course);
        $this->assertTrue($format->hide_general_section_when_empty($course));

        // Media-only summary must not be treated as empty.
        $s0 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0], '*', MUST_EXIST);
        $s0->summary = '<p><img src="https://example.com/banner.png" alt="Banner"></p>';
        $DB->update_record('course_sections', $s0);
        rebuild_course_cache($course->id, true);

        $this->assertFalse(course_get_format($course)->hide_general_section_when_empty($course));
    }

    /**
     * Test Grid, Accordion, and Single Section rendering including mod_label and deleted section gaps.
     *
     * @return void
     */
    public function test_renderer_views(): void {
        global $DB, $PAGE;
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(
            ['numsections' => 3, 'format' => 'gridflow', 'accordionheaderstyle' => 2],
            ['createsections' => true]
        );

        // Add an activity in section 1, a label in section 3, and delete section 2 to test gaps.
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'Lesson 1']);
        $this->getDataGenerator()->create_module('label', [
            'course' => $course->id,
            'section' => 3,
            'intro' => '<p>Label content block</p>',
        ]);

        // Add @@PLUGINFILE@@ in section 3 summary to verify pluginfile URL rewriting.
        $sec3 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 3], '*', MUST_EXIST);
        $sec3->summary = '<p><img src="@@PLUGINFILE@@/cover.png" alt="Cover"></p>';
        $sec3->summaryformat = FORMAT_HTML;
        $DB->update_record('course_sections', $sec3);

        $sec2 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 2], '*', MUST_EXIST);
        course_delete_section($course, $sec2, false);
        rebuild_course_cache($course->id, true);

        $PAGE->set_course($course);
        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $renderer = $PAGE->get_renderer('format_gridflow');
        $format = course_get_format($course);
        $settings = $format->get_settings();

        // Grid overview renders Layout A Row Tray structure and counts cleanly.
        $gridhtml = $renderer->render_gridflow($course, $settings, GRIDFLOW_LAYOUT_GRID);
        $this->assertStringContainsString('gridflow-grid', $gridhtml);
        $this->assertStringContainsString('gf-tray-surface', $gridhtml);
        $this->assertStringContainsString('gf-row-tray', $gridhtml);
        $this->assertStringContainsString('2 sections', $gridhtml);
        $this->assertStringContainsString('1 activity', $gridhtml);
        $this->assertStringContainsString('Lesson 1', $gridhtml);
        $this->assertStringContainsString('<button type="button"', $gridhtml);

        // Verify gridcolumns and sectioncardstyle apply to both general and section grids.
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 0, 'name' => 'General Page']);
        rebuild_course_cache($course->id, true);
        $customsettings = array_merge($settings, ['gridcolumns' => 4, 'sectioncardstyle' => 2]);
        $customgrid = $renderer->render_gridflow($course, $customsettings, GRIDFLOW_LAYOUT_GRID);
        $this->assertStringContainsString('cardstyle-2', $customgrid);
        $this->assertStringContainsString('gf-general gf-cols-4', $customgrid);
        $this->assertStringContainsString('gf-grid gf-cols-4', $customgrid);

        // Accordion overview applies accstyle-2 class and rewrites @@PLUGINFILE@@.
        $acchtml = $renderer->render_gridflow($course, $settings, GRIDFLOW_LAYOUT_ACCORDION);
        $this->assertStringContainsString('accstyle-2', $acchtml);
        $this->assertStringNotContainsString('@@PLUGINFILE@@', $acchtml);
        $this->assertStringContainsString('pluginfile.php', $acchtml);

        // Single section view navigates across deleted section 2 (section 1 -> Next -> section 2/3).
        $modinfo = get_fast_modinfo($course);
        $singlehtml = $renderer->render_single_section($course, 1, $modinfo);
        $this->assertStringContainsString('Lesson 1', $singlehtml);
        $this->assertStringContainsString('section=2', $singlehtml);

        // Label renders content without empty href="".
        $singlelast = $renderer->render_single_section($course, 2, $modinfo);
        $this->assertStringContainsString('Label content block', $singlelast);
        $this->assertStringNotContainsString('href=""', $singlelast);
    }

    /**
     * Test formatted section and activity titles are not double-escaped in templates.
     *
     * @return void
     */
    public function test_titles_not_double_escaped(): void {
        global $DB, $PAGE;
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(
            ['numsections' => 2, 'format' => 'gridflow'],
            ['createsections' => true]
        );
        $sec1 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 1], '*', MUST_EXIST);
        $sec1->name = 'Setup & Tooling';
        $DB->update_record('course_sections', $sec1);

        $sec2 = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 2], '*', MUST_EXIST);
        $sec2->name = 'APIs & Testing';
        $DB->update_record('course_sections', $sec2);

        $this->getDataGenerator()->create_module(
            'page',
            ['course' => $course->id, 'section' => 0, 'name' => 'Syllabus & Schedule']
        );
        $this->getDataGenerator()->create_module('forum', ['course' => $course->id, 'section' => 1, 'name' => 'Student Q&A']);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 2, 'name' => 'Contract & Tests']);
        rebuild_course_cache($course->id, true);

        $PAGE->set_course($course);
        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $renderer = $PAGE->get_renderer('format_gridflow');
        $format = course_get_format($course);
        $settings = $format->get_settings();

        foreach ([GRIDFLOW_LAYOUT_GRID, GRIDFLOW_LAYOUT_ACCORDION] as $layout) {
            $html = $renderer->render_gridflow($course, $settings, $layout);
            $this->assertStringContainsString('Syllabus &amp; Schedule', $html);
            $this->assertStringContainsString('Setup &amp; Tooling', $html);
            $this->assertStringContainsString('Student Q&amp;A', $html);
            $this->assertStringNotContainsString('&amp;amp;', $html);
        }

        $singlehtml = $renderer->render_single_section($course, 1, get_fast_modinfo($course));
        $this->assertStringContainsString('Setup &amp; Tooling', $singlehtml);
        $this->assertStringContainsString('Student Q&amp;A', $singlehtml);
        $this->assertStringContainsString('APIs &amp; Testing', $singlehtml);
        $this->assertStringNotContainsString('&amp;amp;', $singlehtml);
    }
}
