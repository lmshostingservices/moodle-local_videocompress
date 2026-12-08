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
 * Library functions for Video Compress plugin.
 *
 * Provides core functionality for automatic video compression including
 * FFmpeg detection, compression settings, and file handling.
 *
 * @package    local_videocompress
 * @copyright  2025 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Check if the plugin is enabled.
 *
 * The plugin compresses videos once it is unlocked for this site (LMS Labs licence).
 * To disable it, uninstall the plugin.
 *
 * @return bool True if enabled.
 */
function local_videocompress_is_enabled(): bool {
    return \local_videocompress\unlock_verifier::is_unlocked();
}

/**
 * Get minimum file size in bytes.
 *
 * Fixed at 1MB - videos smaller than this are not compressed
 * as the overhead would exceed the savings.
 *
 * @return int Minimum file size in bytes.
 */
function local_videocompress_get_min_filesize(): int {
    return 1 * 1024 * 1024;
}

/**
 * Check if a file is a video based on mimetype.
 *
 * @param \stored_file $file The file to check.
 * @return bool True if the file is a video.
 */
function local_videocompress_is_video(\stored_file $file): bool {
    $mimetype = $file->get_mimetype();
    $videotypes = [
        'video/mp4',
        'video/mpeg',
        'video/quicktime',
        'video/x-msvideo',
        'video/x-ms-wmv',
        'video/webm',
        'video/x-flv',
        'video/3gpp',
        'video/3gpp2',
        'video/ogg',
        'video/x-matroska',
    ];
    return in_array($mimetype, $videotypes);
}

/**
 * Get the path to FFmpeg executable.
 *
 * Checks configured path first, then common system paths,
 * and finally uses `which` command as fallback.
 *
 * @return string|false Path to FFmpeg or false if not found.
 */
function local_videocompress_get_ffmpeg_path() {
    $configpath = get_config('local_videocompress', 'ffmpegpath');
    if (!empty($configpath) && is_executable($configpath)) {
        return $configpath;
    }

    $paths = ['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/opt/bin/ffmpeg'];
    foreach ($paths as $path) {
        if (is_executable($path)) {
            return $path;
        }
    }

    $output = [];
    $retval = 0;
    exec('which ffmpeg 2>/dev/null', $output, $retval);
    if ($retval === 0 && !empty($output[0]) && is_executable($output[0])) {
        return $output[0];
    }

    return false;
}

/**
 * Get compression settings.
 *
 * Uses optimized settings for maximum compression while maintaining
 * viewable quality: 720p resolution, CRF 30, 96k audio.
 *
 * @param string $quality Ignored - always uses optimized preset.
 * @return array FFmpeg parameters with keys: crf, preset, audio_bitrate, scale.
 */
function local_videocompress_get_compression_params(string $quality = 'optimized'): array {
    return [
        'crf' => '30',
        'preset' => 'faster',
        'audio_bitrate' => '96k',
        'scale' => '720:-2',
    ];
}

/**
 * Compress a video file using FFmpeg.
 *
 * @param string $inputpath Path to input video file.
 * @param string $outputpath Path for output video file.
 * @param string $quality Quality preset (ignored, uses optimized).
 * @return array Result array with keys:
 *               - success (bool): Whether compression succeeded
 *               - error (string): Error message if failed
 *               - input_size (int): Original file size in bytes
 *               - output_size (int): Compressed file size in bytes
 *               - compression_ratio (float): Compression ratio
 *               - output_path (string): Path to output file
 */
function local_videocompress_compress_video(string $inputpath, string $outputpath, string $quality = 'optimized'): array {
    $ffmpeg = local_videocompress_get_ffmpeg_path();
    if (!$ffmpeg) {
        return ['success' => false, 'error' => 'FFmpeg not found on server'];
    }

    $params = local_videocompress_get_compression_params($quality);

    $cmd = escapeshellcmd($ffmpeg) . ' -i ' . escapeshellarg($inputpath) .
           ' -c:v libx264 -crf ' . escapeshellarg($params['crf']) .
           ' -preset ' . escapeshellarg($params['preset']) .
           ' -vf "scale=' . $params['scale'] . '" ' .
           ' -c:a aac -b:a ' . escapeshellarg($params['audio_bitrate']) .
           ' -movflags +faststart' .
           ' -y ' . escapeshellarg($outputpath) . ' 2>&1';

    $output = [];
    $retval = 0;
    exec($cmd, $output, $retval);

    if ($retval !== 0) {
        return [
            'success' => false,
            'error' => 'FFmpeg compression failed: ' . implode("\n", array_slice($output, -5)),
        ];
    }

    if (!file_exists($outputpath)) {
        return ['success' => false, 'error' => 'Output file was not created'];
    }

    $inputsize = filesize($inputpath);
    $outputsize = filesize($outputpath);
    $ratio = $inputsize > 0 ? round($inputsize / $outputsize, 1) : 0;

    return [
        'success' => true,
        'input_size' => $inputsize,
        'output_size' => $outputsize,
        'compression_ratio' => $ratio,
        'output_path' => $outputpath,
    ];
}

/**
 * Replace a stored video with its compressed copy without ever losing the original.
 *
 * The compressed copy is stored under a temporary name first. Only once it is
 * safely in the file store is the original removed and the copy given its final
 * name (the original name with an .mp4 extension). If another file already has
 * that name, the copy is named "<name>-compressed.mp4" instead of overwriting it.
 *
 * @param \stored_file $file The original video.
 * @param string $outputpath Path to the compressed MP4 on disk.
 * @return \stored_file The compressed file now stored in place of the original.
 */
function local_videocompress_replace_file(\stored_file $file, string $outputpath): \stored_file {
    $fs = get_file_storage();
    $fileinfo = [
        'contextid' => $file->get_contextid(),
        'component' => $file->get_component(),
        'filearea' => $file->get_filearea(),
        'itemid' => $file->get_itemid(),
        'filepath' => $file->get_filepath(),
        'filename' => 'videocompress_' . $file->get_id() . '.tmp.mp4',
        'userid' => $file->get_userid(),
        'author' => $file->get_author(),
        'license' => $file->get_license(),
    ];
    $args = [$fileinfo['contextid'], $fileinfo['component'], $fileinfo['filearea'], $fileinfo['itemid'], $fileinfo['filepath']];

    $leftover = $fs->get_file(...array_merge($args, [$fileinfo['filename']]));
    if ($leftover) {
        $leftover->delete();
    }
    // Throws if it cannot be stored, in which case the original is untouched.
    $newfile = $fs->create_file_from_pathname($fileinfo, $outputpath);

    $targetname = pathinfo($file->get_filename(), PATHINFO_FILENAME) . '.mp4';
    $file->delete();
    if ($fs->get_file(...array_merge($args, [$targetname]))) {
        $targetname = pathinfo($targetname, PATHINFO_FILENAME) . '-compressed.mp4';
    }
    $newfile->rename($fileinfo['filepath'], $targetname);
    return $newfile;
}

/**
 * Queue a file for compression.
 *
 * @param \stored_file $file The file to compress.
 * @param int $contextid The context ID.
 * @return bool|int Queue record ID if queued successfully, true if already queued, false on failure.
 */
function local_videocompress_queue_file(\stored_file $file, int $contextid) {
    global $DB;

    if (!local_videocompress_is_enabled()) {
        return false;
    }

    $minsize = local_videocompress_get_min_filesize();
    if ($file->get_filesize() < $minsize) {
        return false;
    }

    // One queue entry per stored file. Two learners can upload the same video
    // (same content hash) and each copy must still be compressed.
    if ($DB->record_exists('local_videocompress_queue', ['fileid' => $file->get_id()])) {
        return true;
    }

    $record = new \stdClass();
    $record->fileid = $file->get_id();
    $record->contextid = $contextid;
    $record->contenthash = $file->get_contenthash();
    $record->filename = $file->get_filename();
    $record->filesize = $file->get_filesize();
    $record->mimetype = $file->get_mimetype();
    $record->status = 'pending';
    $record->timecreated = time();
    $record->timemodified = time();

    return $DB->insert_record('local_videocompress_queue', $record);
}

/**
 * Format bytes to human readable string.
 *
 * @param int $bytes The number of bytes.
 * @return string Formatted string (e.g., "5.23 MB").
 */
function local_videocompress_format_bytes(int $bytes): string {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } else if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } else if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}
