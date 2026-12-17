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

namespace CakeDC\Users\Test\TestCase\Controller;

use Cake\Core\Configure;
use Cake\Event\EventManager;
use Cake\Http\ServerRequest;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Controller\UsersController;
use DOMDocument;
use DOMElement;
use DOMXPath;

class AjaxIntegrationTest extends TestCase
{
    use IntegrationTestTrait;

    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
        'plugin.CakeDC/Users.SocialAccounts',
    ];

    /**
     * Headers htmx sends when one of the plugin forms is submitted.
     */
    protected const HTMX_SUBMIT = ['HX-Request' => 'true', 'HX-Target' => 'ajax-login-container'];

    protected function enableAjax(array $config = []): void
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function () use ($config): void {
            Configure::write('Users.Ajax', ['enabled' => true] + $config + Configure::read('Users.Ajax'));
        });
    }

    public function testFormProtectionLoadedForHtmlWhenAjaxEnabled(): void
    {
        Configure::write('Users.Ajax.enabled', true);
        $controller = new UsersController(new ServerRequest());

        $this->assertTrue($controller->components()->has('FormProtection'));
        $this->assertTrue($controller->components()->has('AjaxResponse'));
    }

    public function testFormProtectionSkippedForJsonWhenAjaxEnabled(): void
    {
        Configure::write('Users.Ajax.enabled', true);
        Configure::write('Users.Ajax.skipFormProtectionForJson', true);
        $request = (new ServerRequest())->withHeader('Accept', 'application/json');
        $controller = new UsersController($request);

        $this->assertFalse($controller->components()->has('FormProtection'));
        $this->assertTrue($controller->components()->has('AjaxResponse'));
    }

    public function testNothingLoadsWhenAjaxDisabled(): void
    {
        Configure::write('Users.Ajax.enabled', false);
        $controller = new UsersController(new ServerRequest());

        $this->assertTrue($controller->components()->has('FormProtection'));
        $this->assertFalse($controller->components()->has('AjaxResponse'));
    }

    public function testLoginSuccessRedirectBecomesJson(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/login', ['username' => 'user-2', 'password' => '12345']);

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertArrayHasKey('redirect', $body);
    }

    public function testLoginSuccessRedirectBecomesHxRedirect(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->post('/login', ['username' => 'user-2', 'password' => '12345']);

        $this->assertResponseCode(200);
        // CakePHP's Location header is absolute (built from App.fullBaseUrl); the
        // middleware echoes it verbatim so allowed cross-host redirects via
        // Users.AllowedRedirectHosts survive (rather than being collapsed to a path).
        $this->assertHeader('HX-Redirect', 'http://example.com/pages/home');
    }

    public function testJsonLoginFailureReturns401(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/login', ['username' => 'user-2', 'password' => 'wrong-password']);

        $this->assertResponseCode(401);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertFalse($body['success']);
        $this->assertNotEmpty($body['error']);
    }

    public function testHtmxLoginReturnsFragmentNotFullPage(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->get('/login');

        $this->assertResponseOk();
        // The form content is present...
        $this->assertResponseContains('action="/login"');
        // ...but the full-page skeleton (rendered by the default layout) is not.
        $this->assertResponseNotContains('<!DOCTYPE');
        $this->assertResponseNotContains('<html');
    }

    public function testNonHtmxLoginStillReturnsFullPage(): void
    {
        $this->enableAjax();
        $this->get('/login');

        $this->assertResponseOk();
        $this->assertResponseContains('action="/login"');
    }

    public function testJsonRegisterValidationErrorsReturn422(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        // Missing required fields -> validation errors.
        $this->post('/register', ['username' => '', 'email' => '', 'password' => '']);

        $this->assertResponseCode(422);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertFalse($body['success']);
        $this->assertNotEmpty($body['errors']);
    }

    public function testJsonProfileExcludesSensitiveFields(): void
    {
        $this->enableAjax();
        // Authenticate as a known fixture user.
        $user = TableRegistry::getTableLocator()
            ->get('CakeDC/Users.Users')
            ->get('00000000-0000-0000-0000-000000000002');
        $this->session(['Auth' => $user]);
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/profile');

        $this->assertResponseOk();
        $this->assertContentType('application/json');
        $raw = (string)$this->_response->getBody();

        // Positive: the user IS serialized at the top level (no data envelope).
        $body = json_decode($raw, true);
        $this->assertArrayNotHasKey('data', $body);
        $this->assertArrayHasKey('user', $body);
        $this->assertNotEmpty($body['user']['username']);
        $this->assertSame('user-2', $body['user']['username']);

        // Negative: sensitive fields must be absent.
        $this->assertStringNotContainsString('"password"', $raw);
        $this->assertStringNotContainsString('"api_token"', $raw);
        $this->assertStringNotContainsString('"secret"', $raw);
        $this->assertStringNotContainsString('"token"', $raw);
    }

    public function testFormProtectionStillLoadedForJsonWhenSkipDisabled(): void
    {
        Configure::write('Users.Ajax.enabled', true);
        Configure::write('Users.Ajax.skipFormProtectionForJson', false);
        $request = (new ServerRequest())->withHeader('Accept', 'application/json');
        $controller = new UsersController($request);

        $this->assertTrue($controller->components()->has('FormProtection'));
    }

    public function testHtmxAttributesPresentOnLoginFormWhenEnabled(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->get('/login');

        $this->assertResponseContains('hx-post="/login"');
        $this->assertResponseContains('hx-target="#ajax-login-container"');
    }

    public function testHtmxChangePasswordFormKeepsTargetUserId(): void
    {
        // A superuser changing another user's password must post back to the
        // same /change-password/{id} URL, not to their own change-password.
        $this->enableAjax();
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function () {
            Configure::write('Users.Superuser.allowedToChangePasswords', true);
        });
        $superuser = TableRegistry::getTableLocator()
            ->get('CakeDC/Users.Users')
            ->get('00000000-0000-0000-0000-000000000002');
        $this->session(['Auth' => $superuser]);

        $this->get('/users/change-password/00000000-0000-0000-0000-000000000005');

        $this->assertResponseOk();
        $this->assertResponseContains('hx-post="/users/change-password/00000000-0000-0000-0000-000000000005"');
    }

    public function testHtmxAttributesAbsentWhenDisabled(): void
    {
        // Ajax disabled (default): the form must be unchanged.
        $this->get('/login');

        $this->assertResponseOk();
        $this->assertResponseNotContains('hx-post');
    }

    public function testJsonLoginFailureFlashTypeIsError(): void
    {
        // The JSON `flash` envelope must classify a real auth-failure flash as
        // type "error" (the element name FlashComponent stores for ->error()).
        $this->enableAjax();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/login', ['username' => 'user-2', 'password' => 'wrong-password']);

        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame('error', $body['flash']['type']);
        $this->assertNotEmpty($body['flash']['message']);
    }

    public function testJsonFailureRedirectIsNotReportedAsSuccess(): void
    {
        // A two-factor `verify` failure sets an error flash and redirects to
        // login. With 2FA disabled the same guard fires ("enable Google
        // Authenticator first") without any TOTP setup. The middleware must
        // report that redirect as success:false, not the old hardcoded true.
        $this->enableAjax();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/verify');

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertFalse($body['success']);
        $this->assertNotEmpty($body['error']);
        $this->assertSame('error', $body['flash']['type']);
    }

    public function testJsonProfileOfOtherUserReturnsOnlyPublicFields(): void
    {
        // The profile of another user is readable by default (Users.Profile.viewOthers),
        // so a stored magic link token in the body would allow taking over the account.
        $victimId = '00000000-0000-0000-0000-000000000001';
        $this->enableAjax();
        TableRegistry::getTableLocator()->get('CakeDC/Users.Users')->updateAll(
            ['login_token' => 'magic-link-token', 'login_token_date' => DateTime::now()],
            ['id' => $victimId],
        );
        $this->loginAs('00000000-0000-0000-0000-000000000004');
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/profile/' . $victimId);

        $this->assertResponseOk();
        $this->assertResponseNotContains('magic-link-token');
        $body = $this->jsonBody();
        $this->assertFalse($body['isCurrentUser']);
        $this->assertSame(
            ['id', 'username', 'email', 'first_name', 'last_name', 'avatar'],
            array_keys($body['user']),
        );
        $this->assertSame('user-1', $body['user']['username']);
    }

    public function testJsonProfileFieldsAreConfigurableButNeverHidden(): void
    {
        $this->enableAjax(['userFields' => ['username', 'role', 'login_token', 'api_token']]);
        $this->loginAs('00000000-0000-0000-0000-000000000002');
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/profile');

        $this->assertResponseOk();
        $this->assertSame(['username', 'role'], array_keys($this->jsonBody()['user']));
    }

    public function testJsonChangePasswordOnlySavesThePassword(): void
    {
        $userId = '00000000-0000-0000-0000-000000000001';
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $usersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $usersTable->updateAll(['active' => false], ['id' => $userId]);
        $before = $usersTable->get($userId);
        // Password reset flow: the session only holds the id of the user.
        $this->session([
            Configure::read('Users.Key.Session.resetPasswordUserId') => $userId,
        ]);
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/users/change-password', [
            'password' => 'new-password',
            'password_confirm' => 'new-password',
            'active' => '1',
            'email' => 'attacker@example.com',
            'api_token' => 'attacker-token',
        ]);

        $this->assertResponseOk();
        $this->assertTrue($this->jsonBody()['success']);
        $after = $usersTable->get($userId);
        $this->assertNotSame($before->password, $after->password);
        $this->assertFalse($after->active);
        $this->assertSame($before->email, $after->email);
        $this->assertSame($before->api_token, $after->api_token);
    }

    public function testJsonRegisterIgnoresInternalColumns(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/register', [
            'username' => 'json-user',
            'email' => 'json-user@example.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'Json',
            'tos' => '1',
            'api_token' => 'known-api-token',
            'secret' => 'known-secret',
            'secret_verified' => '1',
            'login_token' => 'known-login-token',
            'lockout_time' => '2000-01-01 00:00:00',
            'tos_date' => '2000-01-01 00:00:00',
            'last_login' => '2000-01-01 00:00:00',
            'created' => '2000-01-01 00:00:00',
            'social_accounts' => 'not-a-list',
        ]);

        $this->assertResponseOk();
        $this->assertTrue($this->jsonBody()['success']);
        $user = TableRegistry::getTableLocator()
            ->get('CakeDC/Users.Users')
            ->find()
            ->where(['username' => 'json-user'])
            ->firstOrFail();
        $this->assertSame('Json', $user->first_name);
        $this->assertEmpty($user->api_token);
        $this->assertEmpty($user->secret);
        $this->assertEmpty($user->secret_verified);
        $this->assertEmpty($user->login_token);
        $this->assertEmpty($user->lockout_time);
        $this->assertEmpty($user->last_login);
        $this->assertTrue($user->tos_date->isToday());
        $this->assertTrue($user->created->isToday());
    }

    public function testJsonBodyIsAccepted(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->postJsonBody('/login', ['username' => 'user-2', 'password' => '12345']);
        $this->assertResponseCode(200);
        $this->assertTrue($this->jsonBody()['success']);
    }

    public function testJsonBodyRegister(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->postJsonBody('/register', [
            'username' => 'json-user',
            'email' => 'json-user@example.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'tos' => true,
        ]);
        $this->assertResponseCode(200);
        $this->assertTrue($this->jsonBody()['success']);
    }

    public function testJsonBodyWithWrongTypesIsAValidationError(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->postJsonBody('/register', [
            'username' => 'json-user',
            'email' => 'json-user@example.com',
            'password' => ['password'],
            'password_confirm' => ['password'],
            'tos' => ['1'],
        ]);

        $this->assertResponseCode(422);
        $this->assertFalse($this->jsonBody()['success']);
        $this->assertArrayHasKey('password', $this->jsonBody()['errors']);
    }

    public function testJsonRegisterOnlyAcceptsTextOrIntegerPasswords(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->postJsonBody('/register', [
            'username' => 'json-user',
            'email' => 'json-user@example.com',
            'password' => true,
            'password_confirm' => true,
            'tos' => true,
        ]);

        $this->assertResponseCode(422);
        $this->assertArrayHasKey('password', $this->jsonBody()['errors']);
        $this->assertFalse(
            TableRegistry::getTableLocator()->get('CakeDC/Users.Users')->exists(['username' => 'json-user']),
        );
    }

    public function testJsonChangePasswordOnlyAcceptsTextOrIntegerPasswords(): void
    {
        $users = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $userId = '00000000-0000-0000-0000-000000000002';
        $password = $users->get($userId)->password;
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->loginAs($userId);
        $this->postJsonBody('/users/change-password', [
            'current_password' => '12345',
            'password' => true,
            'password_confirm' => true,
        ]);

        $this->assertResponseCode(422);
        $this->assertArrayHasKey('password', $this->jsonBody()['errors']);
        $this->assertSame($password, $users->get($userId)->password);
    }

    public function testJsonChangePasswordRejectsAnInvalidCurrentPassword(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->loginAs('00000000-0000-0000-0000-000000000002');
        $this->postJsonBody('/users/change-password', [
            'current_password' => true,
            'password' => 'new-password',
            'password_confirm' => 'new-password',
        ]);

        $this->assertResponseCode(422);
        $this->assertFalse($this->jsonBody()['success']);
    }

    public function testJsonPostNeedsFormProtectionByDefault(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/register', ['username' => 'json-user']);

        $this->assertResponseCode(400);
    }

    public function testJsonWrongCurrentPasswordIsReportedAsFailure(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->loginAs('00000000-0000-0000-0000-000000000002');
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/users/change-password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirm' => 'new-password',
        ]);

        $this->assertResponseCode(422);
        $body = $this->jsonBody();
        $this->assertFalse($body['success']);
        $this->assertSame('The current password does not match', $body['error']);
        $this->assertSame('error', $body['flash']['type']);
        $this->assertArrayNotHasKey('user', $body);
    }

    public function testJsonRegisterWithInvalidReCaptchaIsReportedAsFailure(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->enableRegistrationReCaptcha();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/register', ['username' => 'json-user']);

        $this->assertResponseCode(422);
        $body = $this->jsonBody();
        $this->assertFalse($body['success']);
        $this->assertSame('Invalid reCaptcha', $body['error']);
    }

    public function testJsonLoginWithTwoFactorRedirectsToVerify(): void
    {
        $this->enableAjax(['skipFormProtectionForJson' => true]);
        $this->enableTwoFactor();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/login', ['username' => 'user-2', 'password' => '12345']);

        $this->assertResponseCode(200);
        $body = $this->jsonBody();
        $this->assertTrue($body['success']);
        $this->assertStringContainsString('verify', $body['redirect']);
    }

    public function testHtmxLoginWithTwoFactorRedirectsToVerify(): void
    {
        $this->enableAjax();
        $this->enableTwoFactor();
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->enableSecurityToken();
        $this->post('/login', ['username' => 'user-2', 'password' => '12345']);

        $this->assertResponseCode(200);
        $this->assertHeaderContains('HX-Redirect', 'verify');
    }

    public function testHtmxWrongCurrentPasswordShowsTheError(): void
    {
        $this->enableAjax();
        $this->loginAs('00000000-0000-0000-0000-000000000002');
        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->enableSecurityToken();
        $this->post('/users/change-password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirm' => 'new-password',
        ]);

        $this->assertResponseOk();
        $this->assertResponseContains('The current password does not match');
        $this->assertSession(null, 'Flash.flash');
    }

    public function testHtmxRegisterWithInvalidReCaptchaShowsTheError(): void
    {
        $this->enableAjax();
        $this->enableRegistrationReCaptcha();
        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->enableSecurityToken();
        $this->post('/register', ['username' => 'htmx-user']);

        $this->assertResponseOk();
        $this->assertResponseContains('Invalid reCaptcha');
    }

    public function testHtmxRequestResetPasswordOfUnknownUserGoesToLogin(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->enableSecurityToken();
        $this->post('/users/request-reset-password', ['reference' => 'unknown-user']);

        $this->assertResponseCode(200);
        $this->assertHeader('HX-Redirect', 'http://example.com/login');
    }

    public function testHtmxLoginFailureShowsTheErrorOnce(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->enableSecurityToken();
        $this->post('/login', ['username' => 'user-2', 'password' => 'wrong-password']);

        $this->assertResponseOk();
        $this->assertSame(
            1,
            substr_count((string)$this->_response->getBody(), 'Username or password is incorrect'),
        );
    }

    public function testHtmxFormLoadedIntoAnotherTargetBringsItsOwnContainer(): void
    {
        // Modal flow: hx-get="/login" hx-target="#modal-body". htmx sends no request
        // when a target does not exist, so the form must arrive with its container.
        $this->enableAjax();
        $this->configRequest(['headers' => ['HX-Request' => 'true', 'HX-Target' => 'modal-body']]);
        $this->get('/login');

        $this->assertResponseOk();
        $this->assertResponseNotContains('<html');
        $this->assertResponseContains('hx-target="#ajax-login-container"');
        $this->assertResponseContains('<div id="ajax-login-container">');
    }

    public function testHtmxSubmitDoesNotNestTheContainer(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->enableSecurityToken();
        $this->post('/login', ['username' => 'user-2', 'password' => 'wrong-password']);

        $this->assertResponseOk();
        $this->assertResponseNotContains('<div id="ajax-login-container">');
    }

    public function testHtmxBoostedNavigationReturnsTheFullPage(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['HX-Request' => 'true', 'HX-Boosted' => 'true']]);
        $this->get('/login');

        $this->assertResponseOk();
        $this->assertResponseContains('<html');
        $this->assertResponseContains('<div id="ajax-login-container">');
    }

    public function testHtmxLoginFormKeepsTheQueryString(): void
    {
        $this->enableAjax();
        $this->get('/login?redirect=%2Fprofile&lang=es');

        $this->assertResponseOk();
        $this->assertResponseContains('hx-post="/login?redirect=%2Fprofile&amp;lang=es"');
    }

    public function testHtmxLoginGoesBackToTheRequestedPage(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->enableSecurityToken();
        $this->post('/login?redirect=%2Fprofile', ['username' => 'user-2', 'password' => '12345']);

        $this->assertResponseCode(200);
        $this->assertHeader('HX-Redirect', 'http://example.com/profile');
    }

    /**
     * The token of the form is bound to the url of the page, so the htmx submit only
     * works when it goes to that same url. Uses the real token of the served form,
     * enableSecurityToken() would create a valid one for any url.
     *
     * @param string $url Url of the page.
     * @param string|null $userId Logged in user.
     * @param string $expected Text of the response, or the url of the HX-Redirect.
     * @return void
     * @dataProvider htmxFormPagesProvider
     */
    public function testHtmxSubmitOfTheServedFormIsAccepted(string $url, ?string $userId, string $expected): void
    {
        $this->enableAjax();
        if ($userId !== null) {
            $this->loginAs($userId);
        }
        $this->get($url);
        $this->assertResponseOk();
        [$postUrl, $data] = $this->servedForm();
        $this->assertSame($url, $postUrl);

        if (isset($data['reference'])) {
            $data['reference'] = 'unknown-user';
        }
        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->post($postUrl, $data);

        $this->assertResponseOk();
        if (str_starts_with($expected, 'http')) {
            $this->assertHeader('HX-Redirect', $expected);

            return;
        }
        $this->assertResponseContains($expected);
    }

    public static function htmxFormPagesProvider(): array
    {
        $userId = '00000000-0000-0000-0000-000000000002';
        $loginUrl = 'http://example.com/login';

        return [
            'register' => ['/register?utm_source=news&lang=es', null, 'The user could not be saved'],
            'register, fallback route' => ['/users/register', null, 'The user could not be saved'],
            'request reset' => ['/users/request-reset-password?lang=es', null, $loginUrl],
            'change password' => ['/users/change-password?lang=es', $userId, 'Password could not be changed'],
        ];
    }

    public function testHtmxVerifyKeepsTheRequestedPage(): void
    {
        $this->enableAjax();
        $this->enableTwoFactor();
        $userId = '00000000-0000-0000-0000-000000000002';
        TableRegistry::getTableLocator()->get('CakeDC/Users.Users')
            ->updateAll(['secret' => 'JBSWY3DPEHPK3PXP'], ['id' => $userId]);
        $this->session(['temporarySession' => ['id' => $userId, 'secret_verified' => true]]);
        $this->get('/users/verify?redirect=%2Fprofile');
        $this->assertResponseOk();
        [$postUrl, $data] = $this->servedForm();

        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        $this->post($postUrl, ['code' => '000000'] + $data);

        $this->assertResponseOk();
        $this->assertHeaderContains('HX-Redirect', 'redirect=%2Fprofile');
    }

    public function testHtmxFormKeepsTheBasePathOfTheApplication(): void
    {
        $this->enableAjax();
        Configure::write('App.base', '/subdir');
        $this->get('/register?lang=es');

        $this->assertResponseOk();
        $this->assertResponseContains('hx-post="/subdir/register?lang=es"');
    }

    public function testHtmxFormIsAcceptedUnderTheBasePathOfTheApplication(): void
    {
        $this->enableAjax();
        Configure::write('App.base', '/subdir');
        $this->get('/register?lang=es');
        $this->assertResponseOk();
        [$postUrl, $data] = $this->servedForm();
        $this->assertSame('/subdir/register?lang=es', $postUrl);

        $this->configRequest(['headers' => self::HTMX_SUBMIT]);
        // The test client adds App.base to the url, as it does in the get() above
        $this->post(substr($postUrl, strlen('/subdir')), $data);

        $this->assertResponseOk();
        $this->assertResponseContains('The user could not be saved');
    }

    public function testJsonWithoutSessionReturns401(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/index');

        $this->assertResponseCode(401);
        $this->assertContentType('application/json');
        $this->assertFalse($this->_response->hasHeader('Location'));
        $body = $this->jsonBody();
        $this->assertFalse($body['success']);
        $this->assertStringContainsString('login', $body['redirect']);
        $this->assertStringContainsString('You are not authorized', $body['error']);
    }

    public function testJsonWithoutPermissionReturns403(): void
    {
        $this->enableAjax();
        $this->loginAs('00000000-0000-0000-0000-000000000004');
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/index');

        $this->assertResponseCode(403);
        $body = $this->jsonBody();
        $this->assertFalse($body['success']);
        $this->assertStringContainsString('You are not authorized', $body['error']);
    }

    public function testJsonWithHtmxHeaderReturns401WhenHtmxIsDisabled(): void
    {
        $this->enableAjax(['htmx' => false]);
        $this->configRequest(['headers' => ['Accept' => 'application/json', 'HX-Request' => 'true']]);
        $this->get('/users/index');

        $this->assertResponseCode(401);
        $this->assertFalse($this->jsonBody()['success']);
    }

    public function testHtmxWithoutSessionIsRedirectedByHtmx(): void
    {
        $this->enableAjax();
        $this->configRequest(['headers' => ['Accept' => 'application/json', 'HX-Request' => 'true']]);
        $this->get('/users/index');

        $this->assertResponseCode(200);
        $this->assertHeaderContains('HX-Redirect', '/login');
    }

    public function testUnauthorizedPageStillRedirects(): void
    {
        $this->enableAjax();
        $this->get('/users/index');
        $this->assertRedirectContains('/login');
    }

    public function testUnauthorizedJsonIsNotChangedWhenAjaxDisabled(): void
    {
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/index');
        $this->assertRedirectContains('/login');
    }

    public function testHtmxCanBeDisabledForJsonOnlyApplications(): void
    {
        $this->enableAjax(['htmx' => false]);
        $this->enableRegistrationReCaptcha();
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function (): void {
            Configure::write('Users.reCaptcha.version', 3);
        });
        $this->configRequest(['headers' => ['HX-Request' => 'true']]);
        $this->get('/register');

        $this->assertResponseOk();
        $this->assertResponseContains('<html');
        $this->assertResponseNotContains('hx-post');
        $this->assertResponseNotContains('reCaptchaHtmx');
        $this->assertResponseContains('data-callback="onSubmit"');

        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->post('/login', ['username' => 'user-2', 'password' => '12345']);
        $this->assertTrue($this->jsonBody()['success']);
    }

    public function testResponsesVaryByTheNegotiatedHeaders(): void
    {
        $this->enableAjax();
        $this->get('/login');

        $vary = $this->_response->getHeaderLine('Vary');
        foreach (['Accept', 'HX-Request', 'HX-Target', 'HX-Boosted', 'HX-History-Restore-Request'] as $header) {
            $this->assertStringContainsString($header, $vary);
        }
    }

    public function testNoVaryHeaderWhenAjaxDisabled(): void
    {
        $this->get('/login');
        $this->assertFalse($this->_response->hasHeader('Vary'));
    }

    /**
     * Read the form of the last response as htmx does when it is submitted.
     *
     * @return array{0: string, 1: array} The hx-post url and the data of the form.
     */
    protected function servedForm(): array
    {
        $document = new DOMDocument();
        $document->loadHTML((string)$this->_response->getBody(), LIBXML_NOERROR);
        $xpath = new DOMXPath($document);
        $form = $xpath->query('//form[@hx-post]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $form);
        $pairs = [];
        foreach ($xpath->query('.//input[@name and not(@type="checkbox")]', $form) as $input) {
            $pairs[] = urlencode($input->getAttribute('name')) . '=' . urlencode($input->getAttribute('value'));
        }
        parse_str(implode('&', $pairs), $data);
        $this->assertArrayHasKey('_Token', $data);

        return [$form->getAttribute('hx-post'), $data];
    }

    /**
     * Put the user in the session, as the authenticators do after a login.
     *
     * @param string $id User id.
     * @return void
     */
    protected function loginAs(string $id): void
    {
        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')->get($id);
        $this->session(['Auth' => $user]);
    }

    protected function enableRegistrationReCaptcha(): void
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function (): void {
            Configure::write('Users.reCaptcha.key', 'test-key');
            Configure::write('Users.reCaptcha.secret', 'test-secret');
            Configure::write('Users.reCaptcha.registration', true);
        });
    }

    protected function enableTwoFactor(): void
    {
        EventManager::instance()->on('TestApp.afterPluginBootstrap', function (): void {
            Configure::write('OneTimePasswordAuthenticator.login', true);
        });
    }

    /**
     * Post a JSON body, the test application loads the BodyParserMiddleware.
     *
     * @param string $url Url.
     * @param array $data Data to encode.
     * @return void
     */
    protected function postJsonBody(string $url, array $data): void
    {
        $this->configRequest([
            'headers' => ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
            'input' => (string)json_encode($data),
        ]);
        $this->post($url);
    }

    protected function jsonBody(): array
    {
        return json_decode((string)$this->_response->getBody(), true);
    }
}
