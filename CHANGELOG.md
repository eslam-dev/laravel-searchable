# Laravel Searchable — Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-05-12

### Fixed
- Fixed handling of translatable fields in search operations
- Improved extraction of all translations from translatable attributes
- Added automatic cleaning of search terms using the same rules as stored data

### Changed
- Enhanced `TextCleaner::mergeValues()` to properly handle array values (translatable fields)
- Improved `HasSearchableColumns::getSourceValue()` to extract raw translatable data from attributes
- Updated all search scopes (`search()`, `searchIn()`, `searchLike()`) to clean search terms before querying

## [1.0.0] - 2026-05-02

### Added
- Initial release
- Migration macro for creating searchable LONGTEXT columns with FULLTEXT indexes
- `HasSearchableColumns` trait for automatic column population
- Comprehensive text cleaning service with:
  - HTML tag stripping
  - HTML entity decoding
  - Arabic character normalization
  - Diacritic removal
  - Lowercase conversion
  - Symbol removal
  - Whitespace collapsing
- Search scopes:
  - `search()` - Search across all searchable columns
  - `searchIn()` - Search specific columns
  - `searchLike()` - LIKE-based fallback search
- Support for multiple searchable columns per model
- Relationship field extraction with dot notation
- Translatable field support (Spatie Translatable)
- Queue support for rebuilding large datasets
- Artisan command: `searchable:rebuild`
- Comprehensive configuration file
- Full test suite (unit and feature tests)
- Complete documentation

### Features
- MySQL/MariaDB FULLTEXT search support
- Natural language search mode
- Configurable text cleaning rules
- Per-model cleaning rule overrides
- Automatic eager loading of relationships
- Chunk processing for memory efficiency
- Progress bar for rebuild command
- Job queuing for async processing

