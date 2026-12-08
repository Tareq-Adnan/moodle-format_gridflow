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

namespace format_gridflow\privacy;

use core_privacy\local\metadata\null_provider;
use core_privacy\tests\provider_testcase;

/**
 * Privacy Subsystem tests for format_gridflow.
 *
 * @package    format_gridflow
 * @copyright  2026 Tarekul Islam <adnantareq2@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \format_gridflow\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Verify that provider implements null_provider and returns a valid reason string.
     *
     * @return void
     */
    public function test_get_reason(): void {
        $this->assertTrue(is_subclass_of(provider::class, null_provider::class));
        $reason = provider::get_reason();
        $this->assertSame('privacy:metadata', $reason);
        $this->assertTrue(get_string_manager()->string_exists($reason, 'format_gridflow'));
    }
}
