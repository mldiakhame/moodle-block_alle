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

/**
 * Restore structure of ALL-E.
 *
 * @package    block_alle
 * @category   backup
 * @copyright  2026 Université TÉLUQ and Université Gaston Berger de Saint-Louis
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Reads alle.xml back into the target course.
 *
 * Nothing is restored when the target course already has an ALL-E block, so its
 * own prompt and conversations are kept.
 *
 * @package    block_alle
 * @copyright  2026 Université TÉLUQ and Université Gaston Berger de Saint-Louis
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_alle_block_structure_step extends restore_structure_step {
    #[\Override]
    protected function define_structure() {
        $paths = [new restore_path_element('alle_prompt', '/block/alle/prompt')];
        if ($this->get_setting_value('users')) {
            $paths[] = new restore_path_element('alle_conversation', '/block/alle/conversations/conversation');
        }
        return $paths;
    }

    /**
     * Restore the course prompt, replacing any prompt left in the target course.
     *
     * @param array $data
     */
    public function process_alle_prompt($data) {
        global $DB;

        if (!$this->task->get_blockid()) {
            return;
        }
        $data = (object) $data;
        $courseid = $this->get_courseid();
        $record = (object) [
            'courseid' => $courseid,
            'prompt' => $data->prompt,
            'usermodified' => $this->get_mappingid('user', $data->usermodified, 0),
            'timecreated' => $data->timecreated,
            'timemodified' => $data->timemodified,
        ];
        if ($existing = $DB->get_record('block_alle_prompts', ['courseid' => $courseid])) {
            $record->id = $existing->id;
            $DB->update_record('block_alle_prompts', $record);
        } else {
            $DB->insert_record('block_alle_prompts', $record);
        }
    }

    /**
     * Restore one exchange of a learner, skipped when the learner is not restored.
     *
     * @param array $data
     */
    public function process_alle_conversation($data) {
        global $DB;

        if (!$this->task->get_blockid()) {
            return;
        }
        $data = (object) $data;
        $userid = $this->get_mappingid('user', $data->userid);
        if (!$userid) {
            return;
        }
        $DB->insert_record('block_alle_conversations', (object) [
            'courseid' => $this->get_courseid(),
            'userid' => $userid,
            'question' => $data->question,
            'answer' => $data->answer,
            'timecreated' => $data->timecreated,
        ]);
    }
}
