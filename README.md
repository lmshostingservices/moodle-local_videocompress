# Video Compress (local_videocompress)

## Summary

Automatically compresses videos that learners submit in Moodle™, so large phone and screen recordings take up far less storage.

## Description

Video Compress watches for files that learners submit to activities that raise Moodle's "assessable uploaded" event (for example assignment file submissions). Every video over 1 MB is queued and compressed in the background with FFmpeg to a 720p MP4 (H.264, CRF 30, AAC 96k audio, fast start for streaming).

- **Safe replacement.** The compressed copy is stored first. The original is removed only once the copy is safely in Moodle's file store, and only when the copy is smaller. If another file already has the new `.mp4` name, the copy is saved as `<name>-compressed.mp4` instead of overwriting it.
- **Background processing.** Each upload gets its own ad-hoc task, with a scheduled task every 5 minutes as a fallback, so learners never wait for compression.
- **Dashboard.** Site administration > Plugins > Local plugins > Video Compress shows system checks (FFmpeg, cron, pending tasks), queue statistics and a log of every compression with the space saved.
- **Zero configuration.** Install, unlock and it works. An optional setting lets you point to FFmpeg if it is not in a standard location.

## Requirements

- Moodle 4.4 or later.
- **FFmpeg** installed on the web server (for example `apt install ffmpeg`), with PHP allowed to run it (`exec`). The plugin looks in `/usr/bin`, `/usr/local/bin`, `/opt/bin` and the PATH, or uses the path you set.
- Cron running.
- A one-time unlock for your site with your LMS Labs Site ID and API key (from your dashboard at lms-labs.com), entered in the plugin settings or in LMS Labs Central Config. Until it is unlocked, videos are not compressed and the settings page says why.

## Installation

1. Install the plugin (Site administration > Plugins > Install plugins, or copy it to `local/videocompress`) and complete the upgrade.
2. Make sure FFmpeg is installed; the settings page shows whether it was found.
3. Enter your LMS Labs Site ID and API key to unlock it.

## Privacy

The compression log stores the learner's user ID, file name and file sizes; it is covered by the Privacy API (export and delete). Videos are processed on your own server: no video or personal data is sent anywhere. The unlock check sends only the site ID and API key to lms-labs.com.

## Support

Issues: https://github.com/lmshostingservices/moodle-local_videocompress/issues

## Licence

GNU GPL v3 or later. Copyright LMS Labs by LMS Hosting Services.

Moodle™ is a registered trademark of Moodle Pty Ltd.
