# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Frames can show photos from multiple albums, mixed together, taking turns, or one album at a time

### Fixed

- Frames no longer get stuck on a photos whose files are inaccessible. Such photos are now ignored.
- Frames can no longer show photos from shared albums that the frame creator lost access to.

## [1.9.0] - 2026-09-19

### Added

- Support for Nextcloud 35

## [1.8.1] - 2026-06-13

### Fixed

- Fade animation in some older browsers

## [1.8.0] - 2026-06-12

### Added

- Support for Nextcloud 34

## [1.7.0] - 2026-02-27

### Added

- Support for Nextcloud 33

### Fixed

- Frame creation did not work under some server configurations ([#14](https://github.com/jeppester/nextcloud-photo-frames/issues/14))

## [1.6.4] - 2026-01-23

### Fixed

- Albums containing more than 1000 images failed on Oracle databases

## [1.6.3] - 2025-12-08

### Changed

- Photo frame URLs can now be embedded in iframes on any domain

## [1.6.2] - 2025-11-28

### Fixed

- Improved display of the photo place in older browsers without support for "last baseline"

## [1.6.1] - 2025-11-19

### Changed

- The edit page now shows a disclaimer about photo place availability
- Improved look of the capture date icon in the edit page preview

## [1.6.0] - 2025-11-17

### Added

- Frames can now show the place where a photo was taken
  - Places are sourced from Nextcloud Photos first, then Memories
  - Place names from Photos are not translatable; place names from Memories are not translated yet either

## [1.5.1] - 2025-11-10

### Fixed

- Potential "flashes" when transitioning between images, which happened when rotation was "per minute" and the next image took more than 1 second to load
- Performance regression when fetching metadata, introduced in 1.5.0 with Memories support

## [1.5.0] - 2025-09-18

### Added

- Metadata is read from the Memories app when available, with Nextcloud's own metadata as a per-image fallback

### Fixed

- Imprecise photo dates in some edge cases caused by missing metadata in Nextcloud

## [1.4.2] - 2025-09-16

### Fixed

- Frame not loading for files with missing metadata

## [1.4.1] - 2025-08-07

### Added

- Support for custom JavaScript code

## [1.3.3] - 2025-07-29

### Changed

- Improved image resolution

## [1.3.2] - 2025-07-08

### Added

- Option to favor recently added photos

### Changed

- Selection of the next photo compares photo capture time, falling back to the file's modified time

### Fixed

- Show an error message in the frame if the chosen album is empty
- Frame flashing white before the first image shows up
- Deleted files still present in the album's database table crashing the frame

## [1.3.1] - 2025-07-03

### Changed

- Updated screenshot

## [1.3.0] - 2025-07-03

Major rewrite: all user-facing parts have been rewritten to better accommodate new features.

### Added

- Option for showing a clock
- Options for image size:
  - **Smart fit**: attempt to fit the frame, but keep at least 75% of the photo visible (default for new frames)
  - **Contain**: show the full photo within the frame (old default)
  - **Cover**: cover the full frame, scaling proportionally
  - **Stretch**: stretch the photo to the edges of the frame
- Options for filling uncovered areas:
  - **Aura** effect (default for new and existing frames)
  - Custom background color

### Changed

- Updated design across all pages:
  - Improved options page with time schedule and frame previews
  - Improved index page with real-time display of frames
  - Updated photo date design
  - Photo frame updated to match the new frame features

### Fixed

- Frames now find and show images without a metadata record

## [1.1.3] - 2025-05-23

### Added

- The generic error screen includes a link, with debug information attached, for reporting the error

## [1.1.2] - 2025-05-23

### Fixed

- Frame creation bug introduced in 1.1.1

## [1.1.1] - 2025-05-22

### Changed

- Improved rotation options

## [1.0.3] - 2025-04-21

### Added

- App screenshot

## [1.0.2] - 2025-04-20

### Added

- First release

[Unreleased]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.9.0...HEAD
[1.9.0]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.8.1...1.9.0
[1.8.1]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.8.0...1.8.1
[1.8.0]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.7.0...1.8.0
[1.7.0]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.6.4...1.7.0
[1.6.4]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.6.3...1.6.4
[1.6.3]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.6.2...1.6.3
[1.6.2]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.6.1...1.6.2
[1.6.1]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.6.0...1.6.1
[1.6.0]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.5.1...1.6.0
[1.5.1]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.5.0...1.5.1
[1.5.0]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.4.2...1.5.0
[1.4.2]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.4.1...1.4.2
[1.4.1]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.3.3...1.4.1
[1.3.3]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.3.2...1.3.3
[1.3.2]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.3.1...1.3.2
[1.3.1]: https://github.com/jeppester/nextcloud-photo-frames/compare/1.3.0...1.3.1
[1.3.0]: https://github.com/jeppester/nextcloud-photo-frames/compare/v1.1.3...1.3.0
[1.1.3]: https://github.com/jeppester/nextcloud-photo-frames/compare/v1.1.2...v1.1.3
[1.1.2]: https://github.com/jeppester/nextcloud-photo-frames/compare/v1.1.1...v1.1.2
[1.1.1]: https://github.com/jeppester/nextcloud-photo-frames/compare/v1.0.3...v1.1.1
[1.0.3]: https://github.com/jeppester/nextcloud-photo-frames/compare/v1.0.2...v1.0.3
[1.0.2]: https://github.com/jeppester/nextcloud-photo-frames/releases/tag/v1.0.2
