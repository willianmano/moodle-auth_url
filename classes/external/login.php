<?php

namespace auth_url\external;

use core_external\external_api;
use core_external\external_value;
use core_external\external_single_structure;
use core_external\external_function_parameters;

/**
 * Avatar external api class.
 *
 * @package     auth_url
 * @copyright   2022 Willian Mano {@link https://conecti.me}
 * @author      Willian Mano <willianmanoaraujo@gmail.com>
 */
class login extends external_api {
    /**
     * Request URL parameters
     *
     * @return external_function_parameters
     */
    public static function request_login_url_parameters() {
        return new external_function_parameters([
            'username' => new external_value(PARAM_USERNAME, 'Username'),
            'password' => new external_value(PARAM_RAW, 'Password'),
        ]);
    }

    /**
     * Request URL method
     *
     * @param int $username
     * @param int $password
     *
     * @return array
     *
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \invalid_parameter_exception
     * @throws \moodle_exception
     */
    public static function request_login_url($username, $password) {
        global $CFG;

        // We always must pass webservice params through validate_parameters.
        $params = self::validate_parameters(self::request_login_url_parameters(),
            ['username' => $username, 'password' => $password]);

        if (!is_enabled_auth('url')) {
            throw new \webservice_access_exception(get_string('pluginisdisabled', 'auth_url'));
        }

        $context = \core\context\system::instance();
        require_capability('auth/url:generatekey', $context);

        $auth = get_auth_plugin('url');

        return $auth->get_login_data($params['username'], $params['password']);
    }

    /**
     * Request URL return fields
     *
     * @return external_single_structure
     */
    public static function request_login_url_returns() {
        return new external_single_structure(
            [
                'id' => new external_value(PARAM_INT, 'The user ID'),
                'loginurl' => new external_value(PARAM_RAW, 'Login URL for a user to log in'),
            ]
        );
    }
}