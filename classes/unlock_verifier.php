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
 * LMS Labs licence check: the plugin works once it is unlocked for this site.
 *
 * @package    local_videocompress
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_videocompress;

/**
 * Checks with lms-labs.com that this site has unlocked the plugin, and unlocks it with credits when it can.
 *
 * @package    local_videocompress
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class unlock_verifier {
    /** @var string Plugin id on lms-labs.com. */
    const PLUGIN_ID = 'videocompress';
    /** @var string Frankenstyle component, used for config. */
    const COMPONENT = 'local_videocompress';
    /** @var int Credits the one-time unlock costs (store price). */
    const CREDITS_REQUIRED = 50;
    /** @var string Verify endpoint. */
    const API_URL = 'https://lms-labs.com/api/plugin-unlock/verify';
    /** @var string Unlock endpoint. */
    const UNLOCK_URL = 'https://lms-labs.com/api/plugin-unlock';
    /** @var string Cache key. */
    const CACHE_KEY = 'local_videocompress_unlocked';
    /** @var int How long an unlocked result is cached, in seconds. */
    const CACHE_DURATION = DAYSECS;
    /** @var int How long a locked result is cached, so pages do not wait on the API every time. */
    const LOCKED_CACHE_DURATION = 300;
    /** @var string Config flag written once the site is unlocked. */
    const PERM_KEY = 'unlocked_permanently';

    /**
     * Whether the plugin is unlocked for this site.
     *
     * @param bool $live Ignore a cached "locked" result and ask lms-labs.com now.
     * @return bool
     */
    public static function is_unlocked(bool $live = false): bool {
        // 1. Permanent flag, written once lms-labs.com confirms the unlock.
        if (get_config(self::COMPONENT, self::PERM_KEY) === '1') {
            return true;
        }

        // 2. Cached result. A locked result is kept briefly so busy pages do not call the API on every load.
        $cache = \cache::make('core', 'config');
        $cached = $cache->get(self::CACHE_KEY);
        if (is_array($cached) && isset($cached['expires']) && $cached['expires'] > time()) {
            if (!empty($cached['unlocked'])) {
                return true;
            }
            if (!$live) {
                return false;
            }
        }

        // 3. Ask lms-labs.com, and unlock with credits when the site has enough.
        $result = self::verify_with_api();
        if (!$result['unlocked'] && $result['has_credentials'] && $result['has_credits']) {
            $result['unlocked'] = self::auto_unlock();
        }

        if ($result['unlocked']) {
            $cache->set(self::CACHE_KEY, ['unlocked' => true, 'expires' => time() + self::CACHE_DURATION]);
            set_config(self::PERM_KEY, '1', self::COMPONENT);
        } else {
            $cache->set(self::CACHE_KEY, ['unlocked' => false, 'expires' => time() + self::LOCKED_CACHE_DURATION]);
        }

        return $result['unlocked'];
    }

    /**
     * Forget a cached result.
     */
    public static function clear_cache(): void {
        \cache::make('core', 'config')->delete(self::CACHE_KEY);
    }

    /**
     * Ask lms-labs.com whether this site has unlocked the plugin.
     *
     * @return array
     */
    private static function verify_with_api(): array {
        global $CFG;
        $credentials = self::get_credentials();

        if ($credentials['siteid'] === '' || $credentials['apikey'] === '') {
            return ['unlocked' => false, 'has_credentials' => false, 'has_credits' => false];
        }

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 10, 'CURLOPT_CONNECTTIMEOUT' => 5]);

        $response = $curl->get(self::API_URL, [
            'pluginId' => self::PLUGIN_ID,
            'siteId'   => $credentials['siteid'],
            'apiKey'   => $credentials['apikey'],
        ]);
        $httpcode = (int)($curl->get_info()['http_code'] ?? 0);

        if ($httpcode !== 200 || empty($response)) {
            // Fail closed when lms-labs.com cannot be reached.
            return ['unlocked' => false, 'has_credentials' => true, 'has_credits' => false];
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            return ['unlocked' => false, 'has_credentials' => true, 'has_credits' => false];
        }
        $credits = isset($data['credits']) ? (int)$data['credits'] : 0;

        return [
            'unlocked' => !empty($data['unlocked']),
            'has_credentials' => true,
            'has_credits' => ($credits >= self::CREDITS_REQUIRED) || ($credits === -1),
        ];
    }

    /**
     * Unlock the plugin with the site's credits.
     *
     * @return bool
     */
    private static function auto_unlock(): bool {
        global $CFG;
        $credentials = self::get_credentials();

        if ($credentials['siteid'] === '' || $credentials['apikey'] === '') {
            return false;
        }

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_TIMEOUT'        => 15,
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_HTTPHEADER'     => ['Content-Type: application/json', 'Accept: application/json'],
        ]);

        $response = $curl->post(self::UNLOCK_URL, json_encode([
            'pluginId' => self::PLUGIN_ID,
            'siteId'   => $credentials['siteid'],
            'apiKey'   => $credentials['apikey'],
        ]));
        $httpcode = (int)($curl->get_info()['http_code'] ?? 0);

        if ($httpcode === 200 && !empty($response)) {
            $data = json_decode($response, true);
            return is_array($data) && !empty($data['success']);
        }

        return false;
    }

    /**
     * The site's LMS Labs credentials: Central Config first, then this plugin's own settings.
     *
     * @return array
     */
    private static function get_credentials(): array {
        $siteid = '';
        $apikey = '';

        if (class_exists('\\local_aiconfig\\config')) {
            $siteid = (string)\local_aiconfig\config::get_site_id();
            $apikey = (string)\local_aiconfig\config::get_api_key();
        }
        if ($siteid === '') {
            $siteid = (string)get_config(self::COMPONENT, 'siteid');
        }
        if ($apikey === '') {
            $apikey = (string)get_config(self::COMPONENT, 'apikey');
        }

        return ['siteid' => trim($siteid), 'apikey' => trim($apikey)];
    }

    /**
     * The message shown while the plugin is locked.
     *
     * @return string
     */
    public static function locked_message(): string {
        return get_string('unlock_required', self::COMPONENT, self::CREDITS_REQUIRED);
    }

    /**
     * Show the locked message as a warning notification.
     */
    public static function show_unlock_notice(): void {
        \core\notification::warning(self::locked_message());
    }

    /**
     * Show the locked message when the plugin is locked.
     *
     * @return bool True when unlocked.
     */
    public static function check_and_notify(): bool {
        if (self::is_unlocked()) {
            return true;
        }
        self::show_unlock_notice();
        return false;
    }
}
