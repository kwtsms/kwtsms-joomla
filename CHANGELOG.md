# Changelog

All notable changes to kwtSMS for Joomla will be documented here.

## [Unreleased]

## [1.4.4] - 2026-12-30

### Changed
- A notice shows when kwtSMS refuses the saved API username or API password.
- The checkout waits at most 5 seconds for kwtSMS when the service does not answer.
- The Help page explains ERR038, a number that does not accept SMS from kwtSMS.

### Fixed
- Bug fixes.

## [1.4.2] - 2026-12-24

### Changed
- VirtueMart order SMS (new order, order status, admin alert) now go out as switched on in Integrations. Check these switches before you update: with a switch on, each order uses credits.
- The order total shows the currency, the order number is the one the customer sees, and an order status shows its name.
- The same order SMS is not sent again within 10 minutes, and one phone number gets at most 20 order SMS a day. New order alerts to the admin stop at 200 orders a day.
- Customers can type a local number at checkout. The default country code from Settings is added.
- Arabic: test mode, Sender ID and queue use the same words as the kwtSMS account.

### Fixed
- Bug fixes.

## [1.4.1] - 2026-12-20

- Bug fixes.

## [1.4.0] - 2026-12-05

### Added
- SMS login code: a new "Multi-factor Authentication - kwtSMS" plugin adds a second login step. Users register a mobile number (confirmed with a code) in their profile, then receive a 6-digit code by SMS at every login. Codes are stored hashed, expire (3 to 10 minutes, default 5) and work once.
- Welcome SMS for new users who sign up on the site and have a mobile number (users made by an admin get none). Set the name of the phone field (custom field or profile field) in Integrations > Joomla Users.
- Admin SMS alerts for new user registrations on the site (users made by an admin trigger none) and for new VirtueMart orders (the Notify Admin switch now works). The Admin Phone setting accepts several numbers separated by commas.
- Code abuse limits in Settings: codes per phone and per IP address per hour, SMS per user per day, SMS per day for the whole site, wait before resending, wrong tries before lockout, lockout time. Welcome SMS and new-user admin alerts follow the same limits, so a bot signing up in a loop cannot send without limit.
- Templates for admin alerts and the login code, in English and Arabic.

### Changed
- Upgrading creates one new table for the SMS codes. The new login plugin is installed switched off: enable it under System > Plugins, and turn Test Mode off so codes are delivered.
- A new install turns on the kwtSMS system, task and VirtueMart plugins, so welcome SMS, admin alerts, order SMS and the daily sync work without a trip to System > Plugins. Updates keep your plugin choices; the Integrations page warns when a plugin it needs is off.

### Fixed
- Setting up the SMS login code showed "A code was sent" as a red error. It is now a normal message.
- Logging in right after setting up the SMS login code asked to wait 60 seconds for a code that was never sent.
- Dashboard test SMS: when Test mode is on in your kwtSMS account, the message now says it was queued as a test and not delivered, instead of "sent successfully".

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
