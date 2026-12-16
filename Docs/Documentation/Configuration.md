Configuration
=============

Overriding the default configuration
-------------------------

For easier configuration, you can specify an array of config files to override the default plugin keys this way:

Make sure you loaded the plugin and are using a custom `config/users.php` file at `Application::bootstrap`
```php
$this->addPlugin(\CakeDC\Users\Plugin::class);
Configure::write('Users.config', ['users']);
```

Configuration for social login
---------------------

Create the facebook, twitter, etc. applications you want to use and setup the configuration like this:
In this example, we are using 2 providers: facebook and twitter. Note you'll need to add the providers to
your `composer.json` file.

```shell
composer require league/oauth2-facebook:@stable
composer require league/oauth1-client:@stable
```

NOTE: twitter uses `league/oauth1-client` package.

And update your `config/users.php` file:

```php
'Users.Social.login' => true,
'OAuth.providers.facebook.options.clientId' => 'YOUR APP ID',
'OAuth.providers.facebook.options.clientSecret' => 'YOUR APP SECRET',
'OAuth.providers.twitter.options.clientId' => 'YOUR APP ID',
'OAuth.providers.twitter.options.clientSecret' => 'YOUR APP SECRET',
```

Or use the config override option when loading the plugin (see above).

Additionally you will see you can configure two more keys for each provider:

* linkSocialUri (default: `/link-social/**provider**`),
* callbackLinkSocialUri(default: `/callback-link-social/**provider**`)

Those keys are needed to link an existing user account to a third-party account. **Remember to add the callback to your third-party app.**

Configuration for reCaptcha
---------------------
To enable reCaptcha you need to register your site at google reCaptcha console
and add this to your `config/users.php` file:

```php
'Users.reCaptcha.key' => 'YOUR RECAPTCHA KEY',
'Users.reCaptcha.secret' => 'YOUR RECAPTCHA SECRET',
'Users.reCaptcha.version' => '2', //defaults to version 2 (backward compatibility) but you can use version 3 which is recommended
'Users.reCaptcha.registration' => true, //enable on registration
'Users.reCaptcha.login' => true, //enable on login
```

Note you'll need to add `google/recaptcha` to your `composer.json` file.

```shell
composer require google/recaptcha:@stable
```

Configuration for Password Meter
---------------------
Password meter is enabled by default but you can disable it or change config options adding this to your `config/users.php` file:

```php
'Users.passwordMeter.enabled' => true, //enable or disable password meter. Defaults to true
'Users.passwordMeter.requiredScore' => 1, //int value from 1 to 4 (25%,50%,75%,100%). Defaults to 1
'Users.passwordMeter.messagesList' => ['Empty password', 'Too simple', 'Simple', 'That\'s OK', 'Great password!'], //Messages for each password level (0%,25%,50%,75%,100%)
'Users.passwordMeter.pswMinLength' => 8, //Password min length, defaults to 8. It won't affect users validation in backend
'Users.passwordMeter.showMessage' => true, //shows password message
```

Note the score is calculated based on the following rules:

* If you include a lower single character and an upper one ([a-zA-Z]) it increases the score by 1
* If you include a special single character it increases the score by 1
* If you include a digit it increases the score by 1
* If you reach the `pswMinLength` it increases the score by 1

Configuration options
---------------------

The plugin is configured via the `Configure` class. Check the `vendor/cakedc/users/config/users.php`
for a complete list of all the configuration keys.

Loading the plugin and using the right configuration values will setup the Users plugin,
with authentication service, authorization service, and the OAuth components for your application.

This plugin uses by default the [cakephp/authentication](https://github.com/cakephp/authentication)
and [cakephp/authorization](https://github.com/cakephp/authorization) plugins. We suggest you to take a look
at their documentation for more information.

Most authentication/authorization configuration is defined at 'Auth' key. For example,
if you don't want the plugin to autoload the authorization service, you could add this
to your `config/users.php` file:

```php
'Auth.Authorization.enable' => false,
```

Interesting Users options and defaults

NOTE: SOME keys were hidden in this doc page, please refer to `vendor/cakedc/users/config/users.php` for the complete list.

```php
    'Users' => [
        // Table used to manage users
        'table' => 'CakeDC/Users.Users',
        // Controller used to manage users plugin features & actions
        'controller' => 'CakeDC/Users.Users',
        'Email' => [
            // determines if the user should include email
            'required' => true,
            // determines if registration workflow includes email validation
            'validate' => true,
        ],
        'Registration' => [
            // determines if the register is enabled
            'active' => true,
            // determines if the reCaptcha is enabled for registration
            'reCaptcha' => true,
            //ensure user is active (confirmed email) to reset his password
            'ensureActive' => false,
            // default role name used in registration
            'defaultRole' => 'user',
            // usernames that can't be chosen on registration, see "Reserved usernames" below
            'reservedUsernames' => [],
            // ask the user to type the password twice
            'confirmPassword' => true,
            // ask the user to type the email twice
            'confirmEmail' => false,
             // show verbose error to users
            'showVerboseError' => false,
        ],
        'Tos' => [
            // determines if the user should include tos accepted
            'required' => true,
        ],
        'Social' => [
            // enable social login
            'login' => false,
        ],
        // Avatar placeholder
        'Avatar' => ['placeholder' => 'CakeDC/Users.avatar_placeholder.png'],
        'RememberMe' => [
            // configure Remember Me component
            'active' => true,
        ],
        'Superuser' => ['allowedToChangePasswords' => false], // able to reset any users password
    ],
    //Default authentication/authorization setup
    'Auth' => [
        'Authentication' => [
            'serviceLoader' => \CakeDC\Users\Loader\AuthenticationServiceLoader::class
        ],
        'AuthenticationComponent' => [...],
        'Authenticators' => [
             'Form' => [
                 'className' => 'CakeDC/Auth.Form',
                 'identifier' => [
                     'className' => 'Authentication.Password',
                     'fields' => [
                         'username' => ['username', 'email'],
                         'password' => 'password',
                     ],
                     'resolver' => [
                         'className' => 'Authentication.Orm',
                         'finder' => 'active',
                     ],
                 ],
             ],
             // ...
        ],
        "Authorization" => [
            'enable' => true,
            'serviceLoader' => \CakeDC\Users\Loader\AuthorizationServiceLoader::class
        ],
        'AuthorizationMiddleware' => [...],
        'AuthorizationComponent' => [...],
        'SocialLoginFailure' => [...],
        'FormLoginFailure' => [...],
        'RbacPolicy' => [
            'adapter' => [
                'role_field' => 'group_name',
                ...
            ]
        ]
    ],
    'SocialAuthMiddleware' => [...],
    'OAuth' => [...]
];
```

Email and password confirmation on registration
-----------------------------------------------

By default the registration form asks for the password twice. You can ask for the email twice
instead (or too) with these settings in your `config/users.php`:

```php
'Users.Registration.confirmEmail' => true, // default: false
'Users.Registration.confirmPassword' => false, // default: true
```

With `confirmEmail` enabled the form shows an `email_confirm` field that must match `email`. It is
only used for validation and it is not saved. These settings only affect registration, changing the
password still asks to confirm it.

If you override the `register.php` template, add the `email_confirm` field and hide `password_confirm`
according to your settings.

If your users table overrides `validationRegister()` or `validationPasswordConfirm()`, keep the rule name
`password_confirm_check` for the password comparison, or handle `confirmPassword` yourself. Otherwise,
with `confirmPassword` set to `false`, every registration fails with the password mismatch message.

A `Users.Global.beforeRegister` listener that returns an entity must set `email_confirm` in it when
`confirmEmail` is enabled, only the password is taken from the request.

Authentication and Authorization
--------------------------------

This plugin uses the two plugins `cakephp/authentication` and `cakephp/authorization` instead of
the old CakePHP Auth component. The default configuration should be enough for your
projects. We tried to allow you to start quickly without the need to configure a lot of things and also
allow you to configure as much as possible.

To learn more about it please check the configurations for [Authentication](Authentication.md) and [Authorization](Authorization.md).

Reserved usernames
------------------

Usernames listed in `Users.Registration.reservedUsernames` can't be chosen on registration.
The list is empty by default; any list of offensive words must be provided by your application.

```php
Configure::write('Users.Registration.reservedUsernames', ['admin', 'root']);
```

The match is exact, ignoring case, spaces, invisible characters and Unicode compatibility forms
(such as fullwidth letters). Social signups get a numeric suffix instead (`admin` becomes `admin1`).

Look-alike letters of other scripts (a Cyrillic `а` in `аdmin`) are not detected. If that matters,
restrict the allowed characters in your application, with a regular expression for example.
The same applies to bidirectional marks, which can make another text be displayed as a reserved name.

The list is not applied to:

* `register()` calls with their own `validator` option.
* The administration (CRUD) and the console commands, on purpose.
* Any profile edit added by your application that uses the default validation.

To apply it in your own validator, add a rule using `CakeDC\Users\Utility\ReservedUsernames`:

```php
use CakeDC\Users\Utility\ReservedUsernames;

$validator->add('username', 'reservedUsername', [
    'rule' => fn($value) => !is_scalar($value) || !ReservedUsernames::isReserved((string)$value),
    'message' => __('This username is not allowed'),
]);
```

## Using the user's email to login

You need to configure 2 things:

* Change the Form Authenticator configuration to let it use the email instead of the username for
user identify. Add this to your `config/users.php`:

```php
'Auth.Authenticators.Form.identifier.fields.username' => 'email',
```

* Override the `login.php` template to change the `Form->control` to "email".
Add (or copy from the [`/templates/Users/login.php`](../../templates/Users/login.php)) the file `login.php` to path `/templates/plugin/CakeDC/Users/Users/login.php`
and ensure it has the following content:

```php
        // ... inside the Form
        <?= $this->Form->control('email', ['required' => true, 'autofocus' => 'autofocus']) ?>
        <?= $this->Form->control('password', ['required' => true]) ?>
        // ... rest of your login.php code
```




Email Templates
---------------

To modify the templates as needed copy them to your application:

```shell
cp -r vendor/cakedc/users/templates/email/ templates/plugin/CakeDC/Users/email/
```

Then customize the email templates as you need under the `templates/plugin/CakeDC/Users/email/` directory.

Plugin Templates
---------------

Similar to Email Templates customization, follow the CakePHP conventions to put your new templates under
`templates/plugin/CakeDC/Users/[Controller]/[view].php`.

Check https://book.cakephp.org/5/en/plugins.html#overriding-plugin-templates-from-inside-your-application

Flash Messages
---------------

To modify the flash messages, use the standard PO file provided by the plugin and customize the messages.
Check https://book.cakephp.org/5/en/core-libraries/internationalization-and-localization.html#setting-up-translations
for more details about how the PO files should be managed in your application.

We've included an updated POT file with all the `Users` domain keys for your customization.

Password Hasher customization
-----------------------------

Override the `passwordHasher` key in the `Authentication.Password` identifier configuration. See https://book.cakephp.org/authentication/4/en/password-hashers.html

For example:

```php
    'Auth.Authenticators.Form' => [
        'className' => 'CakeDC/Auth.Form',
        'identifier' => [
            'className' => 'Authentication.Password',
            'fields' => [
                'username' => ['username', 'email'],
                'password' => 'password',
            ],
            'resolver' => [
                'className' => 'Authentication.Orm',
                'finder' => 'active',
            ],
            'passwordHasher' => [
                'className' => 'Authentication.Fallback',
                'hashers' => [
                    'Authentication.Default',
                    [
                        'className' => 'Authentication.Legacy',
                        'hashType' => 'md5',
                        'salt' => false, // turn off default usage of salt
                    ],
                ],
            ],
        ],
    ],
```
