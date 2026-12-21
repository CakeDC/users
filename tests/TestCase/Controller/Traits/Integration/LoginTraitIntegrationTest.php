<?php
declare(strict_types=1);

/**
 * Copyright 2010 - 2026, Cake Development Corporation (https://www.cakedc.com)
 *
 * Licensed under The MIT License
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright 2010 - 2026, Cake Development Corporation (https://www.cakedc.com)
 * @license MIT License (http://www.opensource.org/licenses/mit-license.php)
 */

namespace CakeDC\Users\Test\TestCase\Controller\Traits\Integration;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Core\Configure;
use Cake\Event\EventManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class LoginTraitIntegrationTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
        'plugin.CakeDC/Users.FailedPasswordAttempts',
    ];

    /**
     * Sets up the session as a logged in user for an user with id $id
     *
     * @param $id
     * @return void
     */
    public function loginAsUserId($id)
    {
        $user = TableRegistry::getTableLocator()
            ->get('CakeDC/Users.Users')
            ->get($id);

        $this->session(['Auth' => $user]);
    }

    /**
     * Test login action with get request
     *
     * @return void
     */
    public function testRedirectToLogin()
    {
        Configure::write('debug', false);
        $this->enableRetainFlashMessages();
        $this->get('/pages/home');

        $this->assertRedirectContains('/login?redirect=%2Fpages%2Fhome');
        $this->assertFlashMessage('You are not authorized to access that location.');
    }

    public function testRedirectToLoginDebug()
    {
        Configure::write('debug', true);
        $this->enableRetainFlashMessages();
        $this->get('/pages/home');

        $this->assertRedirectContains('/login?redirect=%2Fpages%2Fhome');
        $this->assertFlashMessage('You are not authorized to access that location.Location = http://localhost/pages/home');
    }

    /**
     * Test login action with get request
     *
     * @return void
     */
    public function testLoginGetRequestNoSocialLogin()
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function () {
            Configure::write(['Users.Social.login' => false]);
        });

        $this->get('/login');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Username or password is incorrect');
        $this->assertResponseContains('<form method="post" accept-charset="utf-8" action="/login">');
        $this->assertResponseContains('<legend>Please enter your username and password</legend>');
        $this->assertResponseContains('<input type="text" name="username" required="required" autofocus="autofocus" id="username"');
        $this->assertResponseContains('<input type="password" name="password" required="required" id="password"');
        $this->assertResponseContains('<input type="checkbox" name="remember_me" value="1" checked="checked" id="remember-me"');
        $this->assertResponseContains('<button type="submit">Login</button>');
        $this->assertResponseContains('<a href="/register">Register</a>');
        $this->assertResponseContains('<a href="/users/request-reset-password">Reset Password</a>');

        $this->assertResponseNotContains('auth/facebook');
        $this->assertResponseNotContains('auth/twitter');
        $this->assertResponseNotContains('auth/google');
        $this->assertResponseNotContains('auth/cognito');
        $this->assertResponseNotContains('auth/amazon');
    }

    /**
     * Test login action with get request
     *
     * @return void
     */
    public function testLoginGetRequest()
    {
        $this->get('/login');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Username or password is incorrect');
        $this->assertResponseContains('<form method="post" accept-charset="utf-8" action="/login">');
        $this->assertResponseContains('<legend>Please enter your username and password</legend>');
        $this->assertResponseContains('<input type="text" name="username" required="required" autofocus="autofocus" id="username"');
        $this->assertResponseContains('<input type="password" name="password" required="required" id="password"');
        $this->assertResponseContains('<input type="checkbox" name="remember_me" value="1" checked="checked" id="remember-me"');
        $this->assertResponseContains('<button type="submit">Login</button>');
        $this->assertResponseContains('<a href="/register">Register</a>');
        $this->assertResponseContains('<a href="/users/request-reset-password">Reset Password</a>');

        $this->assertResponseContains('<a href="/auth/facebook" class="btn btn-social btn-facebook"><i class="fa fa-facebook"></i>Sign in with Facebook</a>');
        $this->assertResponseContains('<a href="/auth/twitter" class="btn btn-social btn-twitter"><i class="fa fa-twitter"></i>Sign in with Twitter</a>');
        $this->assertResponseContains('<a href="/auth/google" class="btn btn-social btn-google"><i class="fa fa-google"></i>Sign in with Google</a>');
        $this->assertResponseNotContains('/auth/cognito');
        $this->assertResponseNotContains('/auth/amazon');
    }

    /**
     * Test login action with post request
     *
     * @return void
     */
    public function testLoginPostRequestInvalidPassword()
    {
        $this->post('/login', [
            'username' => 'user-2',
            'password' => '123456789',
        ]);
        $this->assertResponseOk();
        $this->assertResponseContains('Username or password is incorrect');
        $this->assertResponseContains('<form method="post" accept-charset="utf-8" action="/login">');
        $this->assertResponseContains('<legend>Please enter your username and password</legend>');
        $this->assertResponseContains('<input type="text" name="username" required="required" autofocus="autofocus" id="username" value="user-2"');
        $this->assertResponseContains('<input type="password" name="password" required="required" id="password" value="123456789"');
        $this->assertResponseContains('<input type="checkbox" name="remember_me" value="1" checked="checked" id="remember-me"');
        $this->assertResponseContains('<button type="submit">Login</button>');
    }

    /**
     * Test login action with post request
     *
     * @return void
     */
    public function testLoginPostRequestRightPasswordWithBaseRedirectUrl()
    {
        $this->enableRetainFlashMessages();
        $this->post('/login?redirect=http://localhost/articles', [
            'username' => 'user-2',
            'password' => '12345',
        ]);
        $this->assertRedirect('http://localhost/articles');
    }

    /**
     * Test login action with post request
     *
     * @return void
     */
    public function testLoginPostRequestRightPasswordNoBaseRedirectUrl()
    {
        $this->enableRetainFlashMessages();
        $this->post('/login', [
            'username' => 'user-2',
            'password' => '12345',
        ]);
        $this->assertRedirect('/pages/home');
    }

    /**
     * Test login action with post request
     *
     * @return void
     */
    public function testLoginPostRequestRightPasswordWithBaseRedirectUrlButCantAccess()
    {
        $this->enableRetainFlashMessages();
        $this->post('/login?redirect=http://localhost/articles', [
            'username' => 'user-4',
            'password' => '12345',
        ]);
        $this->assertRedirect('/pages/home');
    }

    /**
     * Test login action with post request
     *
     * @return void
     */
    public function testLoginPostRequestRightPasswordIsEnabledOTP()
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function () {
            Configure::write(['OneTimePasswordAuthenticator.login' => true]);
        });
        $this->enableRetainFlashMessages();
        $this->post('/login', [
            'username' => 'user-2',
            'password' => '12345',
        ]);
        $this->assertRedirectContains('/verify');
    }

    /**
     * Test login action with post request
     *
     * @return void
     */
    public function testLoginPostRequestRightPasswordIsEnabledWebauthn2fa()
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function () {
            Configure::write(['Webauthn2fa.enabled' => true, 'Webauthn2fa.appName' => 'TestUsers']);
            Configure::write([
                'TwoFactorProcessors' => [
                    \CakeDC\Auth\Authentication\TwoFactorProcessor\Webauthn2faProcessor::class,
                ],
            ]);
        });
        $this->enableRetainFlashMessages();
        $this->post('/login', [
            'username' => 'user-2',
            'password' => '12345',
        ]);
        $this->assertRedirectContains('/users/webauthn2fa');
    }

    /**
     * Test logout action
     *
     * @return void
     */
    public function testLogout()
    {
        $this->loginAsUserId('00000000-0000-0000-0000-000000000002');
        $this->get('/logout');
        $this->assertRedirect('/login');
    }

    /**
     * Test logout action
     *
     * @return void
     */
    public function testLogoutNoUser()
    {
        $this->get('/logout');
        $this->assertRedirect('/login');
    }

    /**
     * Test redirect should not happen if the host is not defined as a known host
     *
     * @return void
     */
    public function testRedirectAfterLoginToHostUnknown()
    {
        $this->post('/login?redirect=http://unknown.com/', [
            'username' => 'user-4',
            'password' => '12345',
        ]);
        $this->assertRedirect('/pages/home');
    }

    /**
     * Test redirect should happen for defaul localhost
     *
     * @return void
     */
    public function testRedirectAfterLoginToAllowedHost()
    {
        Configure::write('Users.AllowedRedirectHosts', ['example.com']);
        $this->post('/login?redirect=http://example.com/login', [
            'username' => 'user-4',
            'password' => '12345',
        ]);
        // /login is authorized for this user, and example.com is in the allowed hosts
        $this->assertRedirect('http://example.com/login');
    }

    public function testRedirectAfterLoginToFullBase(): void
    {
        $this->post('/login?redirect=http://example.com/login', [
            'username' => 'user-4',
            'password' => '12345',
        ]);
        // /login is authorized for this user, and example.com is in the allowed hosts
        $this->assertRedirect('http://example.com/login');
    }

    /**
     * Test redirect fails if url is not allowed
     *
     * @return void
     */
    public function testRedirectFailsIfUrlNotAllowed()
    {
        $this->post('/login?redirect=http://localhost/not-allowed', [
            'username' => 'user-4',
            'password' => '12345',
        ]);
        $this->assertRedirect('/pages/home');
    }

    /**
     * Set a password hash that needs to be rehashed (bcrypt with a lower cost than the default).
     *
     * @param string $userId User id.
     * @param string $password Plain password.
     * @return string The stored hash.
     */
    protected function setOutdatedPasswordHash(string $userId, string $password): string
    {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
        TableRegistry::getTableLocator()
            ->get('CakeDC/Users.Users')
            ->updateAll(['password' => $hash], ['id' => $userId]);

        return $hash;
    }

    /**
     * Assert that the outdated hash was replaced by a current hash of the same password.
     *
     * @param string $userId User id.
     * @param string $password Plain password.
     * @param string $oldHash The hash stored before the login.
     * @return void
     */
    protected function assertPasswordRehashed(string $userId, string $password, string $oldHash): void
    {
        $hash = TableRegistry::getTableLocator()
            ->get('CakeDC/Users.Users')
            ->get($userId)
            ->get('password');
        $hasher = new DefaultPasswordHasher();

        $this->assertNotSame($oldHash, $hash, 'The password was not rehashed');
        $this->assertTrue($hasher->check($password, $hash), 'The user can not log in with the password anymore');
        $this->assertFalse($hasher->needsRehash($hash));
    }

    /**
     * Test that a login with the default configuration rehashes an outdated password hash
     *
     * @return void
     */
    public function testLoginRehashesPassword()
    {
        $userId = '00000000-0000-0000-0000-000000000002';
        $oldHash = $this->setOutdatedPasswordHash($userId, '12345');

        $this->post('/login', [
            'username' => 'user-2',
            'password' => '12345',
        ]);

        $this->assertRedirect('/pages/home');
        $this->assertPasswordRehashed($userId, '12345', $oldHash);
    }

    /**
     * Test that the password is read with the field name of the authenticator, which can be
     * different from the field name of the identifier
     *
     * @return void
     */
    public function testLoginRehashesPasswordWithCustomFormField()
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function () {
            Configure::write('Auth.Authenticators.Form.fields', [
                'username' => 'username',
                'password' => 'passwd',
            ]);
        });
        $userId = '00000000-0000-0000-0000-000000000002';
        $oldHash = $this->setOutdatedPasswordHash($userId, '12345');

        $this->post('/login', [
            'username' => 'user-2',
            'passwd' => '12345',
        ]);

        $this->assertRedirect('/pages/home');
        $this->assertPasswordRehashed($userId, '12345', $oldHash);
    }

    /**
     * Test that an identifier declared with className, like the account lockout, is found.
     * It is registered with its full name 'Authentication.Password'.
     *
     * @return void
     */
    public function testLoginRehashesPasswordWithIdentifierClassName()
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function () {
            Configure::write('Auth.Authenticators.Form.identifier', [
                'Authentication.Password' => [
                    'className' => 'CakeDC/Users.PasswordLockout',
                    'fields' => [
                        'username' => ['username', 'email'],
                        'password' => 'password',
                    ],
                    'resolver' => [
                        'className' => 'Authentication.Orm',
                        'finder' => 'active',
                    ],
                ],
            ]);
        });
        $userId = '00000000-0000-0000-0000-000000000002';
        $oldHash = $this->setOutdatedPasswordHash($userId, '12345');

        $this->post('/login', [
            'username' => 'user-2',
            'password' => '12345',
        ]);

        $this->assertRedirect('/pages/home');
        $this->assertPasswordRehashed($userId, '12345', $oldHash);
    }
}
