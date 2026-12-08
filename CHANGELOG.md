## [1.2.8] - 2026-12-08

### Fixed
- **No more lost submissions.** The original video was deleted before the compressed copy was stored, so if storing failed (for example because a file with the new .mp4 name already existed) the learner's submission was lost. The copy is now stored first, and the original is removed only after that succeeds. An existing file with the same .mp4 name is never overwritten: the copy is named "<name>-compressed.mp4".
- Two learners who upload the same video file are now both compressed. The queue matched files by content, so only the first copy was processed.

### Changed
- README rewritten: what is compressed, FFmpeg requirement, unlock, privacy and support.
- The settings page now says that learner submissions (not every upload) are compressed.

## [1.2.7] - 2026-12-06

### Changed
- **Licence check.** Video Compress now needs a one-time unlock for your site (50 LMS Labs credits), like the other LMS Labs paid plugins. Sites that already bought it unlock automatically once the LMS Labs Site ID and API key are entered (in LMS Labs Central Config or in the plugin's settings). Until then uploaded videos are not compressed, and the compression dashboard says why, and the plugin's settings page explains how to unlock it.

### Fixed
- Settings refer to LMS Labs rather than AI Grader.

## [v1.2.6] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

# Changelog - Video Compress Local Plugin

All notable changes to this plugin will be documented in this file.

## [1.2.1] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [1.2.0] - 2025-12-01

### Added
- Enhanced video compression
- Multiple quality presets
- Progress indicators

## [1.0.0] - 2025-06-01

### Added
- Initial release
- Video compression for Moodle
- Moodle 4.0+ compatibility
