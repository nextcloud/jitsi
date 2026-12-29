# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 0.20.0 - 2026-12-29
### Added
- Nextcloud 33, 34, and 35 compatibility (`min-version="33" max-version="35"`)
- PHP 8.2–8.5 compatibility and PHP 8 controller HTTP attributes
- Unit test suite (PHPUnit 10.5 and Node test runner) and PHPStan level 8 static analysis configuration

### Changed
- Support both JSON and XML responses from `OCP.AppConfig.getValue()` in Admin settings
- Replace `adhocore/jwt` with `firebase/php-jwt` v7 behind `JwtTokenService` and upgrade `ramsey/uuid` to `^4.7`
- Use `IAppContainer::get()` instead of deprecated `query()` in `Application` and add strict return typing on `AdminSettings` and `Config`
- Extract `PolicyBuilder` using Nextcloud `IRequest` host/protocol instead of `$_SERVER['HTTP_HOST']` and hardcoded `nextcloud.local`
- Remove private `OCA\Theming\ThemingDefaults` coupling and hardcoded `'asd'` search subtitle

### Fixed
- Fix admin save error assignment (`this.errorMessage`) in `Admin.vue`

### Removed
- Retire obsolete `AbstractController`, `outdated_browser.php`, `cbschuld/browser.php`, and unused `Doctrine\DBAL` migration import

## 0.19.0
### Added
- Nextcloud 29 support
- Nextcloud 30 support
- Nextcloud 31 support, please report any issues

## 0.18.0
### Added
- Nextcloud 27 support
- Nextcloud 28 support

### Changed
- Translations update

## 0.17.0
### Fixed
- Not all rooms visible in long room list
- Room list button tooltips ([#22](https://github.com/nextcloud/jitsi/issues/22))
- Translation of „Copy to clipboard“ button tooltip ([#23](https://github.com/nextcloud/jitsi/pull/23))

### Changed
- Updated translations

## 0.16.1
### Fixed
- PHP 7.4 compatibility

## 0.16.0
### Changed
- Nextcloud 25 support
- Improved „join with app“ buttons
- Updated translations

## 0.15.0
### Added
- Greek translation

### Fixed
- Browser version 100 support

### Changed
- Nextcloud code-style applied
