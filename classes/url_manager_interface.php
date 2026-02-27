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
 * Key manager interface.
 *
 * @package    auth_url
 * @copyright  2026 Willian Mano - willianmano@conecti.me
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_url;

/**
 * Interface url_manager_interface describes url manager behaviour.
 *
 * @package auth_url
 */
interface url_manager_interface {
    /**
     * Create a user url.
     *
     * @param int $userid User ID.
     *
     * @return string Generated url.
     */
    public function create_key($userid);

    /**
     * Delete all urls for a specific user.
     *
     * @param int $userid User ID.
     */
    public function delete_keys($userid);

    /**
     * Validates url and returns url data object if valid.
     *
     * @param string $url Login URL.
     *
     * @return object Key object including userid property.
     *
     * @throws \moodle_exception If provided url is not valid.
     */
    public function validate_key($url);
}
