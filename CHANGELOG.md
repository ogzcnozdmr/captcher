# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.1] - 2026-12-07

### Added
- `CHANGELOG.md` and `SECURITY.md`.

### Changed
- CI: bumped `actions/checkout` to v5 (Node 24 runtime).

## [1.0.0] - 2026-12-07

### Added
- `Captcha` entry point with `generate()`, `refresh()`, `verify()`, `validate()` and `invalidate()`.
- `GdRenderer` producing PNG, JPEG or WebP images with TrueType glyphs, per-glyph rotation,
  sine-wave distortion, crossing curves and noise; DejaVu fonts bundled.
- `RandomCodeGenerator` backed by a CSPRNG, with a look-alike-free default charset.
- HMAC-hashed, single-use, expiring challenges with configurable attempt limits.
- `SessionStore`, `Psr16Store` and `ArrayStore`, plus `StoreInterface` for custom storage.
- Detailed results through `VerificationResult` / `VerificationStatus`.

[Unreleased]: https://github.com/ogzcnozdmr/captcher/compare/v1.0.1...HEAD
[1.0.1]: https://github.com/ogzcnozdmr/captcher/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/ogzcnozdmr/captcher/releases/tag/v1.0.0
