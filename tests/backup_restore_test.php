<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace block_alle;

use backup;
use backup_controller;
use backup_setting;
use block_alle\local\conversation_store;
use restore_controller;
use restore_dbops;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests of the backup and restore of ALL-E.
 *
 * @package    block_alle
 * @category   test
 * @copyright  2026 Université TÉLUQ and Université Gaston Berger de Saint-Louis
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class backup_restore_test extends \advanced_testcase {
    /** @var \stdClass Course holding the block. */
    protected \stdClass $course;

    /** @var \stdClass Learner with two exchanges. */
    protected \stdClass $learner;

    #[\Override]
    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->backup_file_logger_level = backup::LOG_NONE;

        $this->course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_block('alle', [
            'parentcontextid' => \context_course::instance($this->course->id)->id,
            'pagetypepattern' => 'course-view-*',
        ]);
        $this->learner = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        conversation_store::add($this->course->id, $this->learner->id, 'Q1', 'A1');
        conversation_store::add($this->course->id, $this->learner->id, 'Q2', 'A2');
        $DB->insert_record('block_alle_prompts', (object) [
            'courseid' => $this->course->id,
            'prompt' => 'Course prompt [[ question ]]',
            'usermodified' => get_admin()->id,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Back up the course and restore it into a new course.
     *
     * @param bool $users Whether user data is included.
     * @return int Id of the new course.
     */
    protected function backup_and_restore(bool $users): int {
        global $CFG, $USER;

        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $this->course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value($users);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $CFG->tempdir . '/backup/' . $backupid);
        $bc->destroy();

        $newid = restore_dbops::create_new_course('Restored', 'RESTORED' . (int) $users, $this->course->category);
        $rc = new restore_controller(
            $backupid,
            $newid,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value($users);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newid;
    }

    /**
     * The prompt and the conversations follow the course when user data is included.
     */
    public function test_restore_with_users(): void {
        global $DB;
        $newid = $this->backup_and_restore(true);

        $this->assertEquals('Course prompt [[ question ]]', $DB->get_field('block_alle_prompts', 'prompt', ['courseid' => $newid]));
        $history = conversation_store::get_history($newid, $this->learner->id);
        $this->assertCount(2, $history);
        $this->assertEquals(['Q1', 'Q2'], array_column($history, 'question'));
    }

    /**
     * Without user data, only the prompt is restored.
     */
    public function test_restore_without_users(): void {
        global $DB;
        $newid = $this->backup_and_restore(false);

        $this->assertTrue($DB->record_exists('block_alle_prompts', ['courseid' => $newid]));
        $this->assertSame(0, $DB->count_records('block_alle_conversations', ['courseid' => $newid]));
    }
}
