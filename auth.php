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
 * User key auth method.
 *
 * @package    auth_url
 * @copyright  2016 Dmitrii Metelkin (dmitriim@catalyst-au.net)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use auth_url\core_url_manager;
use auth_url\url_manager_interface;
use core_external\external_value;

require_once($CFG->libdir . '/authlib.php');
require_once($CFG->dirroot . '/user/lib.php');

/**
 * User key authentication plugin.
 */
class auth_plugin_url extends auth_plugin_base {
    /**
     * Default mapping field.
     */
    const DEFAULT_MAPPING_FIELD = 'username';

    /**
     * User key manager.
     *
     * @var url_manager_interface
     */
    protected $urlmanager;

    /**
     * Defaults for config form.
     *
     * @var array
     */
    protected $defaults = [
        'mappingfield' => self::DEFAULT_MAPPING_FIELD,
        'keylifetime' => 60,
        'iprestriction' => 0,
        'ipwhitelist' => '',
        'redirecturl' => '',
        'ssourl' => '',
        'createuser' => false,
        'updateuser' => false,
    ];

    /**
     * Constructor.
     */
    public function __construct() {
        $this->authtype = 'url';
        $this->config = get_config('auth_url');
        $this->urlmanager = new core_url_manager($this->config);
    }

    /**
     * Redirects the user to provided URL.
     *
     * @param string $url URL to redirect to.
     *
     * @throws \moodle_exception If gets running via CLI or AJAX call.
     */
    protected function redirect($url) {
        if (CLI_SCRIPT || AJAX_SCRIPT) {
            throw new moodle_exception('redirecterrordetected', 'auth_url', '', $url);
        }

        redirect($url);
    }

    /**
     * Don't allow login using login form.
     *
     * @param string $username The username (with system magic quotes)
     * @param string $password The password (with system magic quotes)
     *
     * @return bool Authentication success or failure.
     */
    public function user_login($username, $password) {
        return false;
    }

    /**
     * Don't store local passwords.
     *
     * @return bool True.
     */
    public function prevent_local_passwords() {
        return false;
    }

    /**
     * Returns true if this authentication plugin is external.
     *
     * @return bool False.
     */
    public function is_internal() {
        return false;
    }

    /**
     * The plugin can't change the user's password.
     *
     * @return bool False.
     */
    public function can_change_password() {
        return true;
    }

    /**
     * Return login URL.
     *
     * @param array|stdClass $data User data from web service.
     *
     * @return array Array with userid and login url.
     *
     * @throws \invalid_parameter_exception
     */
    public function get_login_data($username, $password) {
        global $CFG;

        $user = $this->get_user($username, $password);

        $url  = $this->generate_user_key($user->id);

        return [
            'id' => $user->id,
            'loginurl' => $CFG->wwwroot . '/auth/url/login.php?key=' . $url
        ];
    }

    /**
     * Logs a user in using url and redirects after.
     *
     * @throws \moodle_exception If something went wrong.
     */
    public function user_login_url() {
        global $SESSION, $CFG, $USER;

        $keyvalue = required_param('key', PARAM_ALPHANUM);
        $wantsurl = optional_param('wantsurl', '', PARAM_URL);

        if (!empty($wantsurl)) {
            $redirecturl = $wantsurl;
        } else {
            $redirecturl = $CFG->wwwroot;
        }

        try {
            $key = $this->urlmanager->validate_key($keyvalue);
        } catch (moodle_exception $exception) {
            // If user is logged in and key is not valid, we'd like to logout a user.
            if (isloggedin()) {
                require_logout();
            }
            throw $exception;
        }

        if (isloggedin()) {
            if ($USER->id != $key->userid) {
                // Logout the current user if it's different to one that associated to the valid key.
                require_logout();
            } else {
                // Don't process further if the user is already logged in.
                $this->urlmanager->delete_keys($key->userid);
                $this->redirect($redirecturl);
            }
        }

        $this->urlmanager->delete_keys($key->userid);

        $user = get_complete_user_data('id', $key->userid);
        complete_user_login($user);

        // Identify this session as using user key auth method.
        $SESSION->url = true;

        $this->redirect($redirecturl);
    }

    /**
     * Set url manager.
     *
     * This function is the only way to inject dependency, because of the way auth plugins work.
     *
     * @param \auth_url\url_manager_interface $keymanager
     */
    public function set_url_manager(url_manager_interface $keymanager) {
        $this->urlmanager = $keymanager;
    }

    /**
     * Check if we need to create a new user.
     *
     * @return bool
     */
    protected function should_create_user() {
        return false;
    }

    /**
     * Check if we need to update users.
     *
     * @return bool
     */
    protected function should_update_user() {
        return false;
    }

    /**
     * Check if restriction by IP is enabled.
     *
     * @return bool
     */
    protected function is_ip_restriction_enabled() {
        return false;
    }

    /**
     * Return user object.
     *
     * @return object A user object.
     *
     * @throws \invalid_parameter_exception If user is not exist and we don't need to create a new.
     */
    protected function get_user($username, $password) {
        global $DB, $CFG;

        $params = [
            'username' => $username,
            'email' => $username,
            'mnethostid' => $CFG->mnet_localhost_id,
        ];

        $user = $DB->get_record_sql('SELECT * FROM {user} WHERE mnethostid = :mnethostid AND (username = :username or email = :email)', $params);

        if (empty($user)) {
            throw new \invalid_parameter_exception('Wrong username or password');
        }

        if (!validate_internal_user_password($user, $password)) {
            throw new \invalid_parameter_exception('Wrong username or password');
        }

        return $user;
    }

    /**
     * Generate login user key.
     *
     * @return string
     * @throws \invalid_parameter_exception
     */
    protected function generate_user_key($userid) {
        return $this->urlmanager->create_key($userid);
    }

    /**
     * Check if we should redirect a user as part of login.
     *
     * @return bool
     */
    protected function should_login_redirect() {
        global $SESSION;

        $skipsso = optional_param('enrolkey_skipsso', 0, PARAM_BOOL);

        // Check whether we've skipped SSO already.
        // This is here because loginpage_hook is called again during form
        // submission (all of login.php is processed) and ?skipsso=on is not
        // preserved forcing us to the SSO.
        if ((isset($SESSION->enrolkey_skipsso) && $SESSION->enrolkey_skipsso == 1)) {
            return false;
        }

        $SESSION->enrolkey_skipsso = $skipsso;

        // If SSO only is set and user is not passing the skip param
        // or has it already set in their session then redirect to the SSO URL.
        if (isset($this->config->ssourl) && $this->config->ssourl != '' && !$skipsso) {
            return true;
        }
    }

    /**
     * Check if we should redirect a user after logout.
     *
     * @return bool
     */
    protected function should_logout_redirect() {
        global $SESSION;

        if (!isset($SESSION->url)) {
            return false;
        }

        if (!isset($this->config->redirecturl)) {
            return false;
        }

        if (empty($this->config->redirecturl)) {
            return false;
        }

        return true;
    }


    /**
     * Logout page hook.
     *
     * Override redirect URL after logout.
     *
     * @see auth_plugin_base::logoutpage_hook()
     */
    public function logoutpage_hook() {
        global $redirect;

        if ($this->should_logout_redirect()) {
            $redirect = $this->config->redirecturl;
        }
    }

    /**
     * Log out user and redirect.
     */
    public function user_logout_url() {
        global $CFG, $USER;

        $redirect = required_param('return', PARAM_LOCALURL);

        // We redirect when user's session in Moodle already has expired
        // or the user is still logged in using "url" auth type.
        if (!isloggedin() || $USER->auth == 'url') {
            require_logout();
            $this->redirect($redirect);
        } else {
            // If logged in with different auth type, then display an error.
            throw new moodle_exception('incorrectlogout', 'auth_url', $CFG->wwwroot);
        }
    }
}
