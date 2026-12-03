# Changelog

All notable changes to kwtSMS for Joomla will be documented here.

## [Unreleased]

### Added
- SMS login code: a new "Multi-factor Authentication - kwtSMS" plugin adds a second login step. Users register a mobile number (confirmed with a code) in their profile, then receive a 6-digit code by SMS at every login. Codes are stored hashed, expire (default 5 minutes) and work once.
- Welcome SMS for new users who have a mobile number. Set the name of the phone field (custom field or profile field) in Integrations > Joomla Users.
- Admin SMS alerts for new user registrations and for new VirtueMart orders (the Notify Admin switch now works). The Admin Phone setting accepts several numbers separated by commas.
- Code abuse limits in Settings: codes per phone and per IP address per hour, wait before resending, wrong tries before lockout, lockout time.
- Templates for admin alerts and the login code, in English and Arabic.

### Changed
- Upgrading creates one new table for the SMS codes. The new login plugin is installed switched off: enable it under System > Plugins, and turn Test Mode off so codes are delivered.

## [1.3.1] - 2026-11-07

### Fixed
- Bug fixes.

### Added
- Integration name and version sent with requests.
- Initial release
- Admin panel: Dashboard, Settings, Templates, Integrations, Logs, Help
- VirtueMart order notifications
- Daily sync via Joomla Task Scheduler
- English and Arabic language support
