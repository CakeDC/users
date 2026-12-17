Changelog
=========
Releases for CakePHP 5
-------------
* Unreleased
  * Security fix: a password reset request for an unknown or inactive account redirects to the login page, as for an existing one. The different response told which accounts exist. An email that cannot be sent, an account without email and a user that cannot be saved get the same answer too, and are logged
  * Security fix: resending the validation email gives the same message and redirect for an unknown, an already active and a pending account. It said which accounts exist. The failures listed above get the same answer here
* 17.2.1
  * `PasswordBehavior::resetToken()` returns `null` and sends no email when the user cannot be saved, for example when an application rule of the users table fails. It sent an email with a token that was never stored, then threw a `TypeError` (error 500 on the reset password and resend validation forms)
* 17.2.0
  * Add opt-in JSON and HTMX responses to login, register, profile, the password forms and the two-factor verification (see [Ajax, JSON & HTMX Responses](Docs/Documentation/AjaxAndHtmx.md))
  * `register` ignores the columns managed by the plugin in the request data, such as `active`, `api_token`, `secret`, `token` or `tos_date`
  * `changePassword` saves only the password
  * A `register` request without the reCaptcha token is an invalid reCaptcha, not an error 500
  * `Users.reCaptcha.version` can also be the string `'3'`
  * The password forms only accept text or integers as the password, a JSON `true` was saved as the password `1`
  * Fix `bin/cake users password_email`, it changed the token but never sent the email. Set `App.fullBaseUrl` in your application to use it, the link of the email needs it
* 17.1.2
  * Security fix: hide `login_token` and `login_token_date` when a user is serialized, so apps returning users as JSON do not expose the magic login link
  * The validation and reset password emails only un-hide `token`. Other hidden fields, like `secret` or `additional_data`, are no longer available as view vars in those templates
  * The mailer no longer changes the hidden fields of the user it receives
  * Apps with their own `$_hidden`, or with a User entity that does not extend the plugin's, should hide both fields
  * Security fix: print the link of a social account in the profile page only when it is http or https
  * Apps overriding the profile template should apply the same check
* 17.1.1
  * Escape user names in the profile page and the HTML account emails
  * Apps overriding those templates should apply the same escaping
* 17.1.0
  * Upgrade to web-auth/webauthn-lib 5.3.13 or higher to fix its security advisories; older versions conflict
  * Declare PHP 8.2, already required by CakePHP 5.3
  * Webauthn API change for apps that extend `CakeDC\Users\Webauthn` classes: they use `Webauthn\CredentialRecord` instead of `Webauthn\PublicKeyCredentialSource` (see the 17.0 to 17.1 migration guide)
  * Credentials stored by 17.0 keep working
  * Webauthn no longer offers the non-standard Ed256 (-260) and Ed512 (-261) algorithms
  * Webauthn 2FA no longer works inside an iframe of another origin (webauthn-lib 5 rejects cross-origin responses)
* 17.0.0
  * Upgrade to cakephp/authentication 4.x and cakedc/auth 13
  * Identifiers use the single-identifier format instead of a collection keyed by name
  * Remove `Authentication.CakeRouter`; auth URLs use the default URL checker
  * `Auth.PasswordRehash.identifiers` removed; use `Auth.PasswordRehash.authenticators`
  * `SocialPendingEmail` requires an explicit identifier
  * Remove `AuthenticationServiceLoader::loadIdentifiers()` and the global `Auth.Identifiers` config
* 16.0.5
  * Preserve an existing user's role when linking a social account for the first time
  * Update SimpleCrudTraitIntegrationTest postLink assertions for CakePHP 5.4
  * Resolve PHPStan errors: remove invalid @use generics, add entity property/type annotations, clean stale baseline entries
* 16.0.4
  * Fix timing-safe comparison for social account token validation using hash_equals()
  * Reject empty/partial tokens explicitly in SocialAccountBehavior::validateAccount()
  * Fix UsersFixture missing tableAlias causing incorrect Table class resolution for additional_data json type
  * Fix schema.php discrepancies: users.active default, users.secret length, users.secret_verified default, social_accounts.avatar type, social_accounts.link type and nullability
* 16.0.3
  * Fix type-hint finders with Cake\ORM\Query\SelectQuery for Cake 5 compatibility
  * Fix redundant null-coalescing on always-set array offsets in SocialBehavior (PHPStan)
  * Fix ReCaptcha\Response mock incompatibility with PHP 8.4+ readonly classes
  * Fix correct config keys and hardcoded threshold in OneTimeLoginLinkBehavior
  * Fix clear activation token after email activation
  * Use cryptographically secure random bytes in RandomStringTrait
  * Fix authenticator check before issuing password rehash warning
* 16.0.2
  * fix deprecations
* 16.0.1
  * add event for skipping two-factor authentication verification
* 16.0.0
  * Require CakePHP ^5.3
  * Added `src/Plugin.php` class which extends `UsersPlugin` for backward compatibility.
  * Fix deprecations
* 15.1.3
  * Fix loadIdentifier deprecation
  * Add new configuration backward compatible for password rehash `'Auth.PasswordRehash' => ['authenticators' => ['Form' => 'PasswordLockout']]`
  * Fix new defaults in `config/users.php` to configure identifiers inside of the authenticators array. Old configuration still valid, but deprecated.
* 15.1.1
  * Update EmailDelivery
  * Github social login
* 15.1.0
  * Add finder to pull user correctly on reset password
* 15.0.2
  * Use UsersUrl to get params for generating Url inside UsersMailer::sendToken
  * Documentation improvements 
* 15.0.1
  * Fix bug with password meter configuration and symbols score management
  * Fix code sniffer violations after changes in CakePHP rule set
* 15.0.0
  * Add magic link to login users
* 14.3.4
  * Replace usage of 'admin' by UsersTable::ROLE_ADMIN constant across the plugin.
  * Fix role in UsersAddSuperuserCommand to be 'admin' instead of 'superadmin'.
* 14.3.3
  * Add compatibility with CakePHP 5.1
* 14.3.2
  * Fix missing spanish translations
* 14.3.1
  * Fix duplicated rule name in rules checker
* 14.3.0
  * Update Translations.md by @MarwanSalim in #1089
  * Fix named parameter issue in _createSocialUser method for findExistingForSocialLogin #1091 by @robitmoh in #1092
  * Bug #1084 Fix issue with avatar images long URL by @flohdez in #1094
  * #1096: fixed findExistingForSocialLogin finder by @arusinowski in #1097
* 14.2.1
  * Improve documentation about password meter.
  * Fix minor bugs
* 14.2.0
  * Add password meter to display password quality
  * Add integration with google reCaptcha v3, keep default using v2
* 14.1.1
  * Add config option to customize the user foreign key field in LockoutHandler
* 14.1
  * New feature "Account lockout policy"
* 14.0
  * Set dependecy for CakeDC/Auth to 10.0. Perform 2FA refactoring,

* 12.0
    * Migrated to web-auth/webauthn-lib:^4.4
    * Migrated to robthree/twofactorauth:^2.0
    * Removed deprecated U2F
    * Migrated old UserShell into command classes
    * Added documentation about commands

Releases for CakePHP 4.5
------------------------
* 13.0.0
  * Set dependecy for CakeDC/Auth to 9.0. Perform 2FA refactoring,

* 11.3.5
  * Update ci.yml with php8.2 and php8.3
  * fix: minor fix on last_login datetime format
  * Update Permissions.md
  * fix: config for updateLastLogin
  * fix: remove deprecated code on profile logic
  * feat:flash message on login, on cake4

* 11.3.4
  * Fix `Detected invalid UTF-8 for field...` issue when storing session data from `Webauthn` in a mongo database.

* 11.3.3
  * Add display of unauthorized url in flash message when debug is true

* 11.3.2
  * Improve documentation, coding standards

* 11.3.1
  * Merge changes from diverged branches, including link generator and keep CakePHP 4.5 compatibility

* 11.3.0
  * Require CakePHP ^4.5

Releases for CakePHP 4.4
------------------------
* 11.2.5
  * Fix failed tests and code standards

* 11.2.4
  * Fix dependencies, require CakePHP 4.4.*

* 11.2.3
  * Improved documentation
  * Deprecate (broken) compatibility with Linkedin Oauth based connector, they only provide compatibility with OpenID Connect now
  * Add Dutch translation by Stefan
  * Add `linkGenerator` for emails, useful for API driven apps
  * Fix CakePHP 4.5 deprecations
  * Fix webauthn loading issues

* 11.2.2
  * Fix issue with password rehash with a custom password field

* 11.2.1
  * Use UsersUrl and unify url building for login action

* 11.2.0
  * Feature/microsoft login by @arodu in #1000
  * Add more events into login component (before login, after login failure) by @rochamarcelo in #1007

* 11.1.1
  * Use url builder for login redirect

* 11.1.0
  * German (de) by @LordSimal
  * Fixed labels not using the right translation domain

* 11.0.0
  * Switched tests to new cakephp schema
  * Update to PHPUnit 9.5

* There are NO tags for 10.x we jumped from 9.x to 11.x

Releases for CakePHP 4
----------------------
* 9.3.1
  * Add CI tests for PHP 8.1
  * Add events `EVENT_BEFORE_LOGIN`, `EVENT_AFTER_LOGIN_FAILURE`

* 9.3.0
  * Improve documentation
  * Add webauthn as two factor authentication

* 9.2.1
  * Improve documentation
  * Fix change password issue

* 9.2.0
  * Switch to github actions
  * New event AfterEmailTokenValidation
  * Remove deprecations

* 9.0.5
  * Added change api token shell command

* 9.0.4
  * Fixed deprecations and stan issues
  * Improved docs
  * Fixed issue where RememberMe cookie
  * Fixed deprecated UserHelper::isAuthorized

* 9.0.3
  * Ukrainian (uk) by @yarkm13
  * Docs improvements
  * Fix DebugKit permissions issues

* 9.0.2
  * Added a custom Unauthorized Handler
    * If logged user access unauthorized url he is redirected to referer url or '/' if no referer url
    * If not logged user access unauthorized url he is redirected to configured url (default to login)
    * on login we only use the redirect url from querystring 'redirect' if user can access the target url
    * App can configure a callable for 'url' option to define a custom logic to retrieve the url for unauthorized redirect
  * Added postLink method to AuthLinkHelper
  * UserHelper::welcome now works with request's attribute 'identity'

* 9.0.1
  * Improved routes
  * Improved integration tests
  * Fixed warnings related to arguments in function calls

* 9.0.0
   * Migration to CakePHP 4
   * Compatible with cakephp/authentication
   * Compatible with cakephp/authorization
   * Added/removed/changed some configurations to work with new authentication/authorization plugins, [please check Migration guide for more info](https://github.com/CakeDC/users/blob/9.next/Docs/Documentation/Migration/8.x-9.0.md).
   * Events constants were moved/removed from AuthComponent to Plugin class and their values was also updated, [please check Migration guide for more info](https://github.com/CakeDC/users/blob/9.next/Docs/Documentation/Migration/8.x-9.0.md).
   * Migrated usage of AuthComponent to Authorization/Authentication plugins.

Releases for CakePHP 3
----------------------
* 8.5.2
  * Add optional merge configuration option

* 8.5.1
  * Added new `UsersAuthComponent::EVENT_SOCIAL_LOGIN_EXISTING_ACCOUNT`

* 8.5.0
  * Added new `UsersAuthComponent::EVENT_BEFORE_SOCIAL_LOGIN_REDIRECT`
  * Added finder to get existing social account
  * Improved social login to updated social account when account already exists
  * Improved URLs in template to avoid issue in prefixed routes

* 8.4.0
  * Rehash password if needed at login

* 8.3.0
  * Bootstrap don't need to listen for EVENT_FAILED_SOCIAL_LOGIN

* 8.2.1
  * Fix scope in facebook social login

* 8.2.0
  * Removed deprecations for CakePHP 3.7

* 8.1.0
  * Added Yubico U2F Authentication

* 8.0.3
  * Updated to latest version of Google OAuth
  * Added plugin object
  * Fixed action changePassword to work with post or put request

* 8.0.2
  * Add default role for users registered via social login

* 8.0.1
  * Fixed 2fa link preserve querystring

* 8.0.0
  * Added new events `Users.Component.UsersAuth.onExpiredToken` and `Users.Component.UsersAuth.afterResendTokenValidation`
  * Added 2 factor authentication checkers to allow customization
  * Added Mapper classes to social auth services as a way to generalize url/avatar retrieval
  * Fix issues with recent changes in Facebook API
  * Added new translations
  * Improved customization options for recaptcha integration

* 7.0.2
  * Fixed an issue with 2FA only working on the second try

* 7.0.1
  * Fixed a security issue in 2 factor authentication, reported by @ndm2
  * Updated to cakedc/auth ^3.0
  * Documentation fixes

* 7.0.0
  * Removed deprecations for CakePHP 3.6
  * Added a new `UsersAuthComponent::EVENT_AFTER_CHANGE_PASSWORD`
  * Updated docs

* 6.0.0
  * Removed deprecations and orWhere usage
  * Amazon login implemented
  * Fixed issues with login via twitter
  * Updated Facebook Graph version to 2.8
  * Fixed flash error messages on logic
  * Added link social account feature for twitter
  * Switched to codecov

* 5.2.0
  * Compatible with 3.5, deprecations will be removed in next major version of the plugin
  * Username is now custom in SocialBehavior
  * Better handling of the RememberMe checkbox
  * Updated CakeDC/Auth to use ^2.0
  * Use of UsersMailer class, and allow override of the emails sent by the plugin
  * Better token generation via randomBytes
  * Improved documentation
  * Fixed bugs reported

* 5.1.0
  * New resend validation method in RegisterBehavior
  * Allow upgrade to CakePHP 3.5.x
  * New feature connect social account
  * New polish translations
  * Fixed bugs reported

* 5.0.3
  * Implemented event dispatching on social login
  * Fixed bugs reported
  * Don't check for allowed actions in other controllers

* 5.0.2
  * Fixed bug parsing rule urls when application installed in a subdirectory

* 5.0.1
  * Bugfix release
  * Minor BR language improvements

* 5.0.0
  * Some Auth objects refactored into https://github.com/CakeDC/auth
  * Upgrade to CakePHP 3.4

* 4.2.1
  * Improvements in unit tests

* 4.2.0
  * New configuration param `Users.Registration.defaultRole` to set the default role on user registration or addUser Shell action

* 4.1.3
  * Configurable rememberMe checkbox status
  * Update brazilian portuguese translations
  * Add active finder to SocialAccountsTable
  * Improvements in UsersShell for superuser add options
  * Update to robthree/twofactorauth 1.6
  * UserHelper improvements

* 4.1.2
  * Fix RememberMe redirect
  * Fix AuthLink rendering inside Cells

* 4.1.1
  * Add missing password field in add user

* 4.1.0
  * Add reset action for Google Authenticator

* 4.0.0
  * Add Google Authenticator
  * Add improvements to SimpleRbac, like star to invert rules and `user.` prefix to match values from the user array
  * Add `allowed` to manage the AuthLinkHelper when action is allowed
  * Add option to configure the api table and finder in ApiKeyAuthenticate

* 3.2.5
  * Fixed RegisterBehavior api, make getRegisterValidators public.

* 3.2.3
  * Added compatibility with CakePHP 3.3+
  * Fixed several bugs, including regression issue with Facebook login & improvements

* 3.2.2
  * Fix bug with socialLogin links not being displayed for unauthenticated users

* 3.2.1
  * New Translations (see https://github.com/CakeDC/users/blob/master/Docs/Documentation/Translations.md)
  * Stateless API Authenticate support
  * Prefix and extension support in permission rules (RBAC)
  * Improved registration and reset password user already logged in logic
  * Several bugfixes
  * AuthLinkHelper added to render links if user is allowed only

* 3.1.5
  * SocialAuthenticate improvements
  * Authorize Rules. Owner rule
  * Docs improvements

* 3.1.4
  * SocialAuthenticate refactored to drop Opauth in favor of Muffin/OAuth2 and league/oauth2

* 3.1.3
  * UserHelper improvements

* 3.1.2
  * Fixes in RBAC permission matchers

* 3.1.0 Migration to CakePHP 3.0
  * Unit test coverage improvements
  * Refactor UsersTable to Behavior
  * Add google authentication
  * Add reCaptcha
  * Link social accounts in profile

Releases for CakePHP 2
----------------------

* 2.1.3
  * Fixed unit tests for compatibility with CakePHP 2.7

* 2.1.2
  * Minor improvements
  * New translations (german and portuguese)

* 2.1.1
  * Forgot password

* 2.1.0
  * Bugfixes and improvements
