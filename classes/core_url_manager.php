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

namespace auth_url;

use core\di;
use core\clock;

/**
 * Key manager class.
 *
 * @package    auth_url
 * @copyright  2026 Willian Mano - willianmano@conecti.me
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_url_manager implements url_manager_interface {
    /**
     * This script script required by core create_user_url().
     */
    const CORE_URL_MANAGER_SCRIPT = 'auth/url';

    /**
     * Default life time of the user url in seconds.
     */
    const DEFAULT_URL_LIFE_TIME_IN_SECONDS = 60;

    /**
     * Config object.
     *
     * @var \stdClass
     */
    protected $config;

    /**
     * Constructor.
     *
     * @param \stdClass $config
     */
    public function __construct(\stdClass $config) {
        $this->config = $config;
    }

    /**
     * Create a user url.
     *
     * @param int $userid User ID.
     *
     * @return string Generated url.
     */
    public function create_key($userid) {
        $this->delete_keys($userid);

        if (isset($this->config->urllifetime) && (int)$this->config->urllifetime > 0) {
            $validuntil = di::get(clock::class)->time() + $this->config->urllifetime;
        } else {
            $validuntil = di::get(clock::class)->time() + self::DEFAULT_URL_LIFE_TIME_IN_SECONDS;
        }

        return create_user_key(
            self::CORE_URL_MANAGER_SCRIPT,
            $userid,
            $userid,
            null,
            $validuntil
        );
    }

    /**
     * Delete all keys for a specific user.
     *
     * @param int $userid User ID.
     */
    public function delete_keys($userid) {
        delete_user_key(self::CORE_URL_MANAGER_SCRIPT, $userid);
    }

    /**
     * Validates key and returns key data object if valid.
     *
     * @param string $keyvalue User key value.
     *
     * @return object Key object including userid property.
     *
     * @throws \moodle_exception If provided key is not valid.
     */
    public function validate_key($keyvalue) {
        global $DB;

        $options = [
            'script' => self::CORE_URL_MANAGER_SCRIPT,
            'value' => $keyvalue,
        ];

        if (!$key = $DB->get_record('user_private_key', $options)) {
            throw new \moodle_exception('invalidkey');
        }

        if (!empty($key->validuntil) && $key->validuntil < di::get(clock::class)->time()) {
            throw new \moodle_exception('expiredkey');
        }

        if (!$user = $DB->get_record('user', ['id' => $key->userid])) {
            throw new \moodle_exception('invaliduserid');
        }
        return $key;
    }
}
