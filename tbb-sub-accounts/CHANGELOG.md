# Changelog

All notable changes to the MemberPress Corporate Auto Registration plugin will be documented in this file.

## [1.0.3.9] - 11/11/2025

## Changed
- Amended files to align to compatability with tbb-login-tracker

## [1.0.3.8] - 31/10/2025

## Fixed

- When a registered [subscribed] user logs in when trying to access their account they are taken to the registration page, this will send them to a random sign up for a random school. Fixed


## [1.0.3.7] - 31/10/2025

## Fixed

- Fixed issue where sign up sticky does not go away after signing up. 

## [1.0.3.6] - 31/10/2025

## Fixed

- Fixed issue where clicking on login just takes the user to the account page and doesn't add them as a sub-account.
- Changed it so that if they are logged in already, then the login changes to 'sign up to ${school}'

## [1.0.3.5] - 31/10/2025

## Added

- Button on the registration page so that it allows previous users to login and then click on a button to sign up to the school account

## [1.0.3.4] - 31/10/2025

## Fixed

- Error when manually adding subscriptions and transactions in the WP backend, this is an issue caused directly by this plugin

## [1.0.3.3] - 31/10/2025

## Added

- Email confirmation on new sign ups send to corporate accounts
- Checkbox added to the sub-accounts main admin page to either enable or disable confirmation emails.

## [1.0.3.2] - 31/10/2025

## Fixed

- Resolved issue where sub-users removed from corp accounts retained their roles

## [1.0.3.1] - 31/10/2025

### Fixed

- Fixed issue where new users using the sign ups where automatically being added with a 'school' role - this is because MP is assigning the role to main corp account.
- Fixed issue where new roles added as primary roles and not secondary roles

## [1.0.2] - 28-10-2025

### Changed 

- Updated the policy URL 

## [1.0.0] - 27-10-2025

### Added
- Initial release of TBB School Accounts Plugin
- Unique URL generation for teacher and parent registration
- Automatic role assignment upon registration (teacher/parent)
- Seamless integration with MemberPress Corporate for sub-account creation
- Admin dashboard for managing school accounts
- School accounts overview page showing all accounts and sub-account counts

### Security
- All AJAX requests protected with nonces
- User input sanitized and validated
- Permission checks on all admin functions
- Secure token generation using cryptographically secure methods
- SQL injection protection using prepared statements
- XSS protection through proper escaping

### Compatibility
- WordPress 5.0+
- PHP 7.4+
- MemberPress (latest version)
- MemberPress Corporate add-on

## Support

For support, bug reports, or feature requests:
- Email: support@lehartpro.co.uk
- Website: https://thebehaviourbank.com

---

**Note:** This plugin is designed specifically for use with MemberPress and MemberPress Corporate. It requires both plugins to be installed and activated for proper functionality.

