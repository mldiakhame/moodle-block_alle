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
 * Backup structure of ALL-E.
 *
 * @package    block_alle
 * @category   backup
 * @copyright  2026 Université TÉLUQ and Université Gaston Berger de Saint-Louis
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Writes the course prompt and the learners' recent exchanges to alle.xml.
 *
 * @package    block_alle
 * @copyright  2026 Université TÉLUQ and Université Gaston Berger de Saint-Louis
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_alle_block_structure_step extends backup_block_structure_step {
    #[\Override]
    protected function define_structure() {
        $alle = new backup_nested_element('alle', ['id'], null);
        $prompt = new backup_nested_element('prompt', ['id'], ['prompt', 'usermodified', 'timecreated', 'timemodified']);
        $conversations = new backup_nested_element('conversations');
        $conversation = new backup_nested_element('conversation', ['id'], ['userid', 'question', 'answer', 'timecreated']);

        $alle->add_child($prompt);
        $alle->add_child($conversations);
        $conversations->add_child($conversation);

        $alle->set_source_array([(object) ['id' => $this->task->get_blockid()]]);
        $prompt->set_source_table('block_alle_prompts', ['courseid' => backup::VAR_COURSEID]);
        if ($this->get_setting_value('users')) {
            $conversation->set_source_table('block_alle_conversations', ['courseid' => backup::VAR_COURSEID], 'id ASC');
        }

        $prompt->annotate_ids('user', 'usermodified');
        $conversation->annotate_ids('user', 'userid');

        return $this->prepare_block_structure($alle);
    }
}
