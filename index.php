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
 * Video Compress - Admin dashboard showing queue status and diagnostics.
 *
 * @package    local_videocompress
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/videocompress/index.php'));
$PAGE->set_title(get_string('pluginname', 'local_videocompress') . ' - Dashboard');
$PAGE->set_heading(get_string('pluginname', 'local_videocompress'));
$PAGE->set_pagelayout('admin');

echo $OUTPUT->header();

// LMS Labs licence: say why nothing is being compressed while the plugin is locked.
if (!\local_videocompress\unlock_verifier::is_unlocked(true)) {
    echo $OUTPUT->notification(\local_videocompress\unlock_verifier::locked_message(), 'warning');
}

// Diagnostics section.
echo $OUTPUT->heading('System Diagnostics', 3);

$diagnostics = [];

// Check if enabled.
$enabled = local_videocompress_is_enabled();
$diagnostics[] = [
    'check' => 'Plugin Enabled',
    'status' => $enabled ? 'Yes' : 'No',
    'ok' => $enabled,
];

// Check FFmpeg.
$ffmpeg = local_videocompress_get_ffmpeg_path();
$diagnostics[] = [
    'check' => 'FFmpeg Installed',
    'status' => $ffmpeg ? $ffmpeg : 'NOT FOUND - FFmpeg is required for video compression',
    'ok' => (bool)$ffmpeg,
];

// Check cron.
$lastcron = $DB->get_field_sql("SELECT MAX(lastruntime) FROM {task_scheduled} WHERE component = 'local_videocompress'");
$cronstatus = $lastcron ? userdate($lastcron) : 'Never run';
$cronok = $lastcron && (time() - $lastcron) < 600; // Within 10 minutes.
$diagnostics[] = [
    'check' => 'Cron Last Run',
    'status' => $cronstatus . ($cronok ? '' : ' - Cron may not be running. Ad-hoc tasks require cron.'),
    'ok' => $cronok,
];

// Check ad-hoc tasks pending.
$pendingtasks = $DB->count_records('task_adhoc', ['component' => 'local_videocompress']);
$diagnostics[] = [
    'check' => 'Pending Ad-hoc Tasks',
    'status' => $pendingtasks . ' task(s) waiting to be processed',
    'ok' => true,
];

// Compression settings (fixed).
$diagnostics[] = [
    'check' => 'Compression Settings',
    'status' => '720p, CRF 30, 96k audio (optimised for space savings)',
    'ok' => true,
];

// Min file size (fixed).
$diagnostics[] = [
    'check' => 'Minimum File Size',
    'status' => '1 MB (videos smaller than this are not compressed)',
    'ok' => true,
];

$table = new html_table();
$table->head = ['Check', 'Status'];
$table->attributes['class'] = 'generaltable';
foreach ($diagnostics as $d) {
    $icon = $d['ok'] ? '✓' : '✗';
    $color = $d['ok'] ? 'color: green;' : 'color: red; font-weight: bold;';
    $table->data[] = [
        html_writer::tag('span', $icon, ['style' => $color]) . ' ' . $d['check'],
        html_writer::tag('span', $d['status'], ['style' => $d['ok'] ? '' : $color]),
    ];
}
echo html_writer::table($table);

// Queue statistics.
echo $OUTPUT->heading('Queue Statistics', 3);

$stats = [
    'pending' => $DB->count_records('local_videocompress_queue', ['status' => 'pending']),
    'processing' => $DB->count_records('local_videocompress_queue', ['status' => 'processing']),
    'completed' => $DB->count_records('local_videocompress_queue', ['status' => 'completed']),
    'failed' => $DB->count_records('local_videocompress_queue', ['status' => 'failed']),
];

$table = new html_table();
$table->head = ['Status', 'Count'];
$table->attributes['class'] = 'generaltable';
$table->data[] = ['Pending', $stats['pending']];
$table->data[] = ['Processing', $stats['processing']];
$table->data[] = ['Completed', $stats['completed']];
$table->data[] = ['Failed', $stats['failed']];
echo html_writer::table($table);

// Recent activity.
echo $OUTPUT->heading('Recent Queue Activity', 3);

$recent = $DB->get_records_sql(
    "SELECT * FROM {local_videocompress_queue} ORDER BY timemodified DESC",
    [],
    0,
    20
);

if (empty($recent)) {
    echo html_writer::tag('p', 'No videos have been queued yet. Upload a video to an assignment to trigger compression.');
} else {
    $table = new html_table();
    $table->head = ['Filename', 'Original Size', 'Status', 'Compressed Size', 'Ratio', 'Time'];
    $table->attributes['class'] = 'generaltable';

    foreach ($recent as $item) {
        $statusclass = '';
        if ($item->status === 'completed') {
            $statusclass = 'style="color: green;"';
        } else if ($item->status === 'failed') {
            $statusclass = 'style="color: red;"';
        } else if ($item->status === 'processing') {
            $statusclass = 'style="color: orange;"';
        }

        $compressedsize = $item->compressed_size ? local_videocompress_format_bytes($item->compressed_size) : '-';
        $ratio = $item->compression_ratio ? $item->compression_ratio . 'x' : '-';

        $statustext = ucfirst($item->status);
        if ($item->status === 'failed' && !empty($item->error_message)) {
            $statustext .= ': ' . s(substr($item->error_message, 0, 50));
        }

        $table->data[] = [
            s($item->filename),
            local_videocompress_format_bytes($item->filesize),
            html_writer::tag(
                'span',
                $statustext,
                ['style' => $statusclass ? trim(str_replace(['style="', '"'], '', $statusclass)) : '']
            ),
            $compressedsize,
            $ratio,
            userdate($item->timemodified, '%Y-%m-%d %H:%M'),
        ];
    }
    echo html_writer::table($table);
}

// Compression log (total savings).
echo $OUTPUT->heading('Total Space Saved', 3);

$totals = $DB->get_record_sql(
    "SELECT COUNT(*) as count, SUM(space_saved) as total_saved, SUM(original_size) as total_original
     FROM {local_videocompress_log}"
);

if ($totals && $totals->count > 0) {
    $percentage = 0;
    if ($totals->total_original > 0) {
        $remaining = $totals->total_original - $totals->total_saved;
        $percentage = round((1 - $remaining / $totals->total_original) * 100, 1);
    }
    echo html_writer::tag(
        'p',
        html_writer::tag('strong', $totals->count) . ' videos compressed, saving ' .
        html_writer::tag('strong', local_videocompress_format_bytes($totals->total_saved)) .
        ' (' . $percentage . '% reduction)'
    );
} else {
    echo html_writer::tag('p', 'No videos have been compressed yet.');
}

// Help section.
echo $OUTPUT->heading('Troubleshooting', 3);

$help = [];
if (!$ffmpeg) {
    $help[] = html_writer::tag('strong', 'FFmpeg Not Found:') .
        ' Video compression requires FFmpeg to be installed on your server. ' .
        'Contact your server administrator to install FFmpeg. On Ubuntu/Debian: <code>sudo apt install ffmpeg</code>';
}
if (!$cronok) {
    $help[] = html_writer::tag('strong', 'Cron Not Running:') .
        ' Video Compress uses Moodle\'s task system which requires cron. Make sure cron is configured and running. ' .
        'See <a href="https://docs.moodle.org/en/Cron" target="_blank">Moodle Cron Documentation</a>';
}
if ($stats['pending'] > 0 && !$cronok) {
    $help[] = html_writer::tag('strong', 'Videos Waiting:') . ' There are ' . $stats['pending'] .
        ' videos waiting to be compressed. They will be processed when cron runs.';
}

if (!empty($help)) {
    echo html_writer::alist($help);
} else {
    echo html_writer::tag('p', 'No issues detected. Videos should be compressed automatically when uploaded.');
}

echo $OUTPUT->footer();
