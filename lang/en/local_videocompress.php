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
 * Language strings for Video Compress plugin.
 *
 * @package    local_videocompress
 * @copyright  2025 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apicredentials'] = 'LMS Labs licence';
$string['apicredentials_desc'] = 'This plugin needs a one-time unlock for your site. Enter your LMS Labs Site ID and API key here (or once in LMS Labs Central Config). Both are on your dashboard at lms-labs.com.';
$string['apikey'] = 'API key';
$string['apikey_desc'] = 'Your API key from your LMS Labs dashboard.';
$string['centralconfig_fallback'] = 'Only needed if LMS Labs Central Config is not set up; Central Config is used first.';
$string['compressionlogs'] = 'Video Compression Logs';
$string['ffmpeg_found'] = 'FFmpeg found at: {$a}';
$string['ffmpeg_notfound'] = 'FFmpeg not found! Video compression will not work. Please install FFmpeg on your server.';
$string['ffmpegpath'] = 'FFmpeg Path (Optional)';
$string['ffmpegpath_desc'] = 'Custom path to FFmpeg if not in standard locations. Leave blank to auto-detect.';
$string['ffmpegstatus'] = 'FFmpeg Status';
$string['plugin_unlocked'] = 'Unlocked';
$string['plugininfo'] = 'Automatic Video Compression';
$string['plugininfo_desc'] = 'This plugin automatically compresses videos that learners submit to activities such as assignments, to save storage space. Videos over 1 MB are converted to 720p MP4 (H.264, CRF 30, 96k audio). The original is replaced only once the smaller copy is safely stored, and only when the copy is smaller. No configuration is needed.';
$string['pluginname'] = 'Video Compress';
$string['privacy:metadata:log'] = 'Video compression history for the user.';
$string['privacy:metadata:log:compressed_size'] = 'The file size after compression.';
$string['privacy:metadata:log:filename'] = 'The name of the video file.';
$string['privacy:metadata:log:original_size'] = 'The original file size before compression.';
$string['privacy:metadata:log:quality'] = 'The compression quality preset used.';
$string['privacy:metadata:log:timecreated'] = 'When the compression occurred.';
$string['privacy:metadata:log:userid'] = 'The ID of the user who uploaded the video.';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your Site ID from your LMS Labs dashboard.';
$string['statussettings'] = 'Status';
$string['task_cleanup'] = 'Clean up old compression records';
$string['task_processqueue'] = 'Process video compression queue';
$string['unlock_required'] = 'This plugin is locked. It needs a one-time unlock of {$a} LMS Labs credits for this site. Add your LMS Labs Site ID and API key (in LMS Labs Central Config or in this plugin\'s settings) and keep at least {$a} credits in your account: the plugin then unlocks itself. You can buy credits at lms-labs.com.';
$string['videocompress:manage'] = 'Manage video compression settings';
$string['videocompress:viewstats'] = 'View video compression statistics';
