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
 * Backup task of ALL-E.
 *
 * @package    block_alle
 * @category   backup
 * @copyright  2026 Université TÉLUQ and Université Gaston Berger de Saint-Louis
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/blocks/alle/backup/moodle2/backup_alle_stepslib.php');

/**
 * Backs up the course prompt and, with user data, the learners' recent exchanges.
 *
 * The course documents live in Weaviate, outside Moodle, and are not part of the backup.
 *
 * @package    block_alle
 * @copyright  2026 Université TÉLUQ and Université Gaston Berger de Saint-Louis
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_alle_block_task extends backup_block_task {
    #[\Override]
    protected function define_my_settings() {
    }

    #[\Override]
    protected function define_my_steps() {
        $this->add_step(new backup_alle_block_structure_step('alle_structure', 'alle.xml'));
    }

    #[\Override]
    public function get_fileareas() {
        return [];
    }

    #[\Override]
    public function get_configdata_encoded_attributes() {
        return [];
    }

    #[\Override]
    public static function encode_content_links($content) {
        return $content;
    }
}
