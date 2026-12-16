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

namespace CakeDC\Users\Test\TestCase\View\Helper;

use Authentication\Identity;
use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\I18n\I18n;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Model\Entity\SocialAccount;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;

/**
 * Users\View\Helper\UserHelper Test Case
 */
#[AllowMockObjectsWithoutExpectations]
class UserHelperTest extends TestCase
{
    /**
     * Keep the original config for oauth
     *
     * @var array
     */
    private $oauthConfig;

    /**
     * Keep original config Users.Social.login
     *
     * @var bool
     */
    private $socialLogin;

    /**
     * @var \CakeDC\Users\View\Helper\UserHelper
     */
    private $User;

    /**
     * @var \CakeDC\Users\View\Helper\AuthLinkHelper
     */
    private $AuthLink;

    /**
     * @var (\Cake\View\View&\PHPUnit\Framework\MockObject\MockObject)|\PHPUnit\Framework\MockObject\MockObject
     */
    private $View;

    /**
     * @var ServerRequest
     */
    private $request;

    /**
     * setUp method
     *
     * @return void
     */
    public function setUp(): void
    {
        if ($this->oauthConfig === null) {
            $this->oauthConfig = (array)Configure::read('OAuth');
            $this->socialLogin = Configure::read('Users.Social.login');
        }

        parent::setUp();
        $this->View = $this->getMockBuilder('Cake\View\View')
                ->onlyMethods(['append'])
                ->getMock();
        //Assuming all these url's are authorized
        $this->AuthLink = $this->getMockBuilder('CakeDC\Users\View\Helper\AuthLinkHelper')
                ->onlyMethods(['isAuthorized'])
                ->setConstructorArgs([$this->View])
                ->getMock();
        $this->AuthLink->method('isAuthorized')
            ->willReturn(true);
        $this->User = $this->getMockBuilder('CakeDC\Users\View\Helper\UserHelper')
            ->onlyMethods(['__get'])
            ->setConstructorArgs([$this->View])
            ->getMock();
        $this->User->method('__get')
            ->willReturnCallback(function ($name) {
                if ($name === 'AuthLink') {
                    return $this->AuthLink;
                }
                // For other properties, call the parent __get
                return $this->User->getView()->helpers()->load($name);
            });
        $this->request = new ServerRequest();
    }

    /**
     * tearDown method
     *
     * @return void
     */
    public function tearDown(): void
    {
        Configure::write('OAuth', $this->oauthConfig);
        Configure::write('Users.Social.login', $this->socialLogin);
        unset($this->User);

        parent::tearDown();
    }

    /**
     * Test login link, it must not depend on authorization rules
     *
     * @return void
     */
    public function testLogin(): void
    {
        $this->connectLoginRoute();
        $this->AuthLink->expects($this->never())->method('isAuthorized');

        $result = $this->User->login();

        $this->assertSame('<a href="/login">Login</a>', $result);
    }

    /**
     * Test login link with custom message and html options
     *
     * @return void
     */
    public function testLoginDifferentMessageAndOptions(): void
    {
        $this->connectLoginRoute();

        $result = $this->User->login('Sign In', ['class' => 'btn', 'redirect' => false]);

        $this->assertSame('<a href="/login" class="btn">Sign In</a>', $result);
    }

    /**
     * Test login link redirecting back to the current page
     *
     * @return void
     */
    public function testLoginRedirect(): void
    {
        $this->connectLoginRoute();
        $this->View->setRequest(new ServerRequest([
            'url' => '/articles/view/1',
            'query' => ['page' => '2', 'sort' => 'title'],
            'environment' => ['QUERY_STRING' => 'page=2&sort=title'],
        ]));

        $result = $this->User->login(null, ['redirect' => true]);

        $this->assertSame(
            '<a href="/login?redirect=%2Farticles%2Fview%2F1%3Fpage%3D2%26sort%3Dtitle">Login</a>',
            $result,
        );
    }

    /**
     * Test login link redirecting back to the current page without query string
     *
     * @return void
     */
    public function testLoginRedirectWithoutQuery(): void
    {
        $this->connectLoginRoute();
        $this->View->setRequest(new ServerRequest(['url' => '/articles']));

        $result = $this->User->login(null, ['redirect' => true]);

        $this->assertSame('<a href="/login?redirect=%2Farticles">Login</a>', $result);
    }

    /**
     * @return array
     */
    public static function dataProviderLoginRedirectSkipped(): array
    {
        $users = ['plugin' => 'CakeDC/Users', 'controller' => 'Users'];

        return [
            'login page' => [['url' => '/login', 'params' => $users + ['action' => 'login']], '/login'],
            'login page keeps its redirect' => [
                [
                    'url' => '/login',
                    'params' => $users + ['action' => 'login'],
                    'query' => ['redirect' => '/articles'],
                ],
                '/login?redirect=%2Farticles',
            ],
            'register page' => [['url' => '/register', 'params' => $users + ['action' => 'register']], '/login'],
            'page rendered by a POST' => [
                ['url' => '/articles/add', 'environment' => ['REQUEST_METHOD' => 'POST']],
                '/login',
            ],
        ];
    }

    /**
     * Pages that make no sense after login are not used as redirect
     *
     * @param array $config Request config
     * @param string $href Expected link url
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderLoginRedirectSkipped')]
    public function testLoginRedirectSkipped(array $config, string $href): void
    {
        $this->connectLoginRoute();
        $this->View->setRequest(new ServerRequest($config));

        $result = $this->User->login(null, ['redirect' => true]);

        $this->assertSame('<a href="' . $href . '">Login</a>', $result);
    }

    /**
     * The allowed option wins over the default
     *
     * @return void
     */
    public function testLoginNotAllowed(): void
    {
        $this->connectLoginRoute();

        $this->assertSame('', $this->User->login(null, ['allowed' => false]));
    }

    /**
     * Connect the login route
     *
     * @return void
     */
    private function connectLoginRoute(): void
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/login', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'login',
        ]);
    }

    /**
     * Test twitterLogin
     *
     * @return void
     */
    public function testLogout(): void
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/logout', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'logout',
        ]);

        $result = $this->User->logout();
        $expected = '<a href="/logout">Logout</a>';
        $this->assertEquals($expected, $result);
    }

    /**
     * Test twitterLogin
     *
     * @return void
     */
    public function testLogoutDifferentMessage(): void
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/logout', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'logout',
        ]);

        $result = $this->User->logout('Sign Out');
        $expected = '<a href="/logout">Sign Out</a>';
        $this->assertEquals($expected, $result);
    }

    /**
     * Test twitterLogin
     *
     * @return void
     */
    public function testLogoutWithOptions(): void
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/logout', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'logout',
        ]);

        $result = $this->User->logout('Sign Out', ['class' => 'logout']);
        $expected = '<a href="/logout" class="logout">Sign Out</a>';
        $this->assertEquals($expected, $result);
    }

    /**
     * Test link
     *
     * @return void
     */
    public function testWelcome(): void
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/profile', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'profile',
        ]);

        $user = [
            'id' => 2,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'username' => 'j04n.d09',
        ];
        $identity = new Identity($user);
        $request = new ServerRequest();
        $request = $request->withAttribute('identity', $identity);
        $this->User->getView()->setRequest($request);
        $expected = '<span class="welcome">Welcome, <a href="/profile">John</a></span>';
        $result = $this->User->welcome();
        $this->assertEquals($expected, $result);
    }

    /**
     * Test link
     *
     * @return void
     */
    public function testWelcomeWillDisplayUsernameInstead(): void
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/profile', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'profile',
        ]);

        $user = [
            'id' => 2,
            'last_name' => 'Doe',
            'username' => 'j04n.d09',
        ];
        $identity = new Identity($user);
        $request = new ServerRequest();
        $request = $request->withAttribute('identity', $identity);
        $this->User->getView()->setRequest($request);
        $expected = '<span class="welcome">Welcome, <a href="/profile">j04n.d09</a></span>';
        $result = $this->User->welcome();
        $this->assertEquals($expected, $result);
    }

    /**
     * Test welcome falls back to the email without first name or username
     *
     * @return void
     */
    public function testWelcomeWillDisplayEmailInstead(): void
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/profile', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'profile',
        ]);

        $user = [
            'id' => 2,
            'first_name' => '',
            'username' => null,
            'email' => 'john@example.com',
        ];
        $identity = new Identity($user);
        $request = new ServerRequest();
        $request = $request->withAttribute('identity', $identity);
        $this->User->getView()->setRequest($request);
        $expected = '<span class="welcome">Welcome, <a href="/profile">john@example.com</a></span>';
        $result = $this->User->welcome();
        $this->assertEquals($expected, $result);
    }

    /**
     * Test link
     *
     * @return void
     */
    public function testWelcomeNotLoggedInUser(): void
    {
        $request = new ServerRequest();
        $this->User->getView()->setRequest($request);
        $result = $this->User->welcome();
        $this->assertEmpty($result);
    }

    /**
     * Test add ReCaptcha field
     *
     * @return void
     */
    public function testAddReCaptcha(): void
    {
        Configure::write('Users.reCaptcha.key', 'testKey');
        Configure::write('Users.reCaptcha.theme', 'light');
        Configure::write('Users.reCaptcha.size', 'normal');
        Configure::write('Users.reCaptcha.tabindex', '3');
        $this->User->Form->create();
        $result = '';
        $this->deprecated(function () use (&$result) {
            $result = $this->User->addReCaptcha();
        });
        $this->assertEquals('<div class="g-recaptcha" data-sitekey="testKey" data-theme="light" data-size="normal" data-tabindex="3"></div>', $result);
    }

    /**
     * Test add ReCaptcha V3
     *
     * @return void
     */
    public function testAddReCaptchaV3(): void
    {
        $this->View->expects($this->exactly(2))
            ->method('append')
            ->willReturn($this->View);
        Configure::write('Users.reCaptcha.key', 'testKey');
        Configure::write('Users.reCaptcha.version', 3);
        Configure::write('Users.reCaptcha.theme', 'light');
        Configure::write('Users.reCaptcha.size', 'normal');
        Configure::write('Users.reCaptcha.tabindex', '3');
        $this->User->Form->create();
        $this->User->addReCaptcha();
    }

    /**
     * reCaptcha v3 keeps the classes of the caller
     *
     * @return void
     */
    public function testButtonReCaptchaV3KeepsClass(): void
    {
        Configure::write('Users.reCaptcha.key', 'testKey');
        Configure::write('Users.reCaptcha.version', 3);

        $this->assertStringContainsString('class="btn g-recaptcha"', $this->User->button('test', ['class' => 'btn']));
        $this->assertStringContainsString(
            'class="btn btn-primary g-recaptcha"',
            $this->User->button('test', ['class' => ['btn', 'btn-primary']]),
        );
    }

    public function testButton(): void
    {
        $title = 'test';
        $options = ['test' => 'test'];
        $this->assertEquals($this->User->Form->button($title, $options), $this->User->button($title, $options));
    }

    public function testButtonReCaptchaV3(): void
    {
        Configure::write('Users.reCaptcha.key', 'testKey');
        Configure::write('Users.reCaptcha.version', 3);
        $title = 'test';
        $options = ['test' => 'test'];
        $reCaptchaOptions = [
            'class' => 'g-recaptcha',
            'data-sitekey' => 'testKey',
            'data-callback' => 'onSubmit',
            'data-action' => 'submit',
        ];
        $this->assertEquals($this->User->Form->button($title, array_merge($options, $reCaptchaOptions)), $this->User->button($title, $options));
    }

    /**
     * HTMX runs the script again each time it replaces the form, a const would be an error
     *
     * @return void
     */
    public function testPasswordMeterScriptCanRunTwice()
    {
        $result = $this->User->addPasswordMeter();
        $this->assertStringContainsString('<div id="pswmeter"></div>', $result);
        $this->assertStringContainsString('var requiredScore = ', $result);
        $this->assertDoesNotMatchRegularExpression('/\b(const|let) /', $result);
    }

    /**
     * Test add ReCaptcha field
     *
     * @return void
     */
    public function testAddReCaptchaEmpty(): void
    {
        $result = $this->User->addReCaptcha();
        $expected = '<p>reCaptcha is not configured! Please configure Users.reCaptcha.key</p>';
        $this->assertEquals($expected, $result);
    }

    /**
     * Test add ReCaptcha field
     *
     * @return void
     */
    public function testAddReCaptchaScript(): void
    {
        $this->View->expects($this->once())
            ->method('append')
            ->with('script', $this->stringContains('https://www.google.com/recaptcha/api.js'))
            ->willReturn($this->View);
        $this->User->addReCaptchaScript();
    }

    /**
     * Test social login link
     *
     * @return void
     */
    public function testSocialLoginLink(): void
    {
        $result = $this->User->socialLogin('facebook');
        $this->assertEquals('<a href="/auth/facebook" class="btn btn-social btn-facebook"><i class="fa fa-facebook"></i>Sign in with Facebook</a>', $result);

        $result = $this->User->socialLogin('twitter', ['label' => 'Register with']);
        $this->assertEquals('<a href="/auth/twitter" class="btn btn-social btn-twitter"><i class="fa fa-twitter"></i>Register with Twitter</a>', $result);
    }

    /**
     * test
     *
     * @return void
     */
    public function testSocialLoginTranslation(): void
    {
        I18n::setLocale('es_ES');
        $result = $this->User->socialLogin('facebook');
        $this->assertEquals('<a href="/auth/facebook" class="btn btn-social btn-facebook"><i class="fa fa-facebook"></i>Iniciar sesión con Facebook</a>', $result);
        I18n::setLocale('en_US');
    }

    /**
     * Test social connect link list
     *
     * @return void
     */
    public function testSocialConnectLinkList(): void
    {
        Configure::write('Users.Social.login', true);

        Configure::write('OAuth.providers.facebook.options.clientId', 'testclientidtestclientid');
        Configure::write('OAuth.providers.facebook.options.clientSecret', 'testclientsecrettestclientsecret');

        Configure::write('OAuth.providers.google.options.clientId', 'testclientidgoogtestclientidgoog');
        Configure::write('OAuth.providers.google.options.clientSecret', 'testclientsecretgoogtestclientsecretgoog');

        $actual = $this->User->socialConnectLinkList();
        $expected = '<a href="/link-social/facebook" class="btn btn-social btn-facebook"><span class="fa fa-facebook"></span> Connect with Facebook</a>';
        $expected .= '<a href="/link-social/google" class="btn btn-social btn-google"><span class="fa fa-google"></span> Connect with Google</a>';
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test social connect link list, user is connected with facebook
     *
     * @return void
     */
    public function testSocialConnectLinkListIsConnectedWithFacebook(): void
    {
        Configure::write('Users.Social.login', true);

        Configure::write('OAuth.providers.facebook.options.clientId', 'testclientidtestclientid');
        Configure::write('OAuth.providers.facebook.options.clientSecret', 'testclientsecrettestclientsecret');

        Configure::write('OAuth.providers.google.options.clientId', 'testclientidgoogtestclientidgoog');
        Configure::write('OAuth.providers.google.options.clientSecret', 'testclientsecretgoogtestclientsecretgoog');

        $socialAccounts = [
            new SocialAccount([
                'id' => '00000000-0000-0000-0000-000000000001',
                'user_id' => '00000000-0000-0000-0000-000000000001',
                'provider' => 'Facebook',
                'username' => 'user-1-fb',
                'reference' => 'reference-1-1234',
                'avatar' => 'Lorem ipsum dolor sit amet',
                'description' => 'Lorem ipsum dolor sit amet, aliquet feugiat. Convallis morbi fringilla gravida, phasellus feugiat dapibus velit nunc, pulvinar eget sollicitudin venenatis cum nullam, vivamus ut a sed, mollitia lectus. Nulla vestibulum massa neque ut et, id hendrerit sit, feugiat in taciti enim proin nibh, tempor dignissim, rhoncus duis vestibulum nunc mattis convallis.',
                'token' => 'token-1234',
                'token_secret' => 'Lorem ipsum dolor sit amet',
                'token_expires' => '2015-05-22 21:52:44',
                'active' => false,
                'data' => '',
                'created' => '2015-05-22 21:52:44',
                'modified' => '2015-05-22 21:52:44',
            ]),
        ];
        $actual = $this->User->socialConnectLinkList($socialAccounts);
        $expected = '<a class="btn btn-social btn-facebook disabled"><span class="fa fa-facebook"></span> Connected with Facebook</a>';
        $expected .= '<a href="/link-social/google" class="btn btn-social btn-google"><span class="fa fa-google"></span> Connect with Google</a>';
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test social connect link list, social is not enabled
     *
     * @return void
     */
    public function testSocialConnectLinkListSocialIsNotEnabled(): void
    {
        Configure::write('Users.Social.login', false);

        Configure::write('OAuth.providers.facebook.options.clientId', 'testclientidtestclientid');
        Configure::write('OAuth.providers.facebook.options.clientSecret', 'testclientsecrettestclientsecret');

        Configure::write('OAuth.providers.google.options.clientId', 'testclientidgoogtestclientidgoog');
        Configure::write('OAuth.providers.google.options.clientSecret', 'testclientsecretgoogtestclientsecretgoog');

        $socialAccounts = [
            new SocialAccount([
                'id' => '00000000-0000-0000-0000-000000000001',
                'user_id' => '00000000-0000-0000-0000-000000000001',
                'provider' => 'Facebook',
                'username' => 'user-1-fb',
                'reference' => 'reference-1-1234',
                'avatar' => 'Lorem ipsum dolor sit amet',
                'description' => 'Lorem ipsum dolor sit amet, aliquet feugiat. Convallis morbi fringilla gravida, phasellus feugiat dapibus velit nunc, pulvinar eget sollicitudin venenatis cum nullam, vivamus ut a sed, mollitia lectus. Nulla vestibulum massa neque ut et, id hendrerit sit, feugiat in taciti enim proin nibh, tempor dignissim, rhoncus duis vestibulum nunc mattis convallis.',
                'token' => 'token-1234',
                'token_secret' => 'Lorem ipsum dolor sit amet',
                'token_expires' => '2015-05-22 21:52:44',
                'active' => false,
                'data' => '',
                'created' => '2015-05-22 21:52:44',
                'modified' => '2015-05-22 21:52:44',
            ]),
        ];
        $actual = $this->User->socialConnectLinkList($socialAccounts);
        $expected = '';
        $this->assertEquals($expected, $actual);
    }

    /**
     * Test social connect link list, social is enabled but any provider was configured
     *
     * @return void
     */
    public function testSocialConnectLinkListSocialEnabledButNotConfiguredProvider(): void
    {
        Configure::write('Users.Social.login', true);

        $socialAccounts = [
            new SocialAccount([
                'id' => '00000000-0000-0000-0000-000000000001',
                'user_id' => '00000000-0000-0000-0000-000000000001',
                'provider' => 'Facebook',
                'username' => 'user-1-fb',
                'reference' => 'reference-1-1234',
                'avatar' => 'Lorem ipsum dolor sit amet',
                'description' => 'Lorem ipsum dolor sit amet, aliquet feugiat. Convallis morbi fringilla gravida, phasellus feugiat dapibus velit nunc, pulvinar eget sollicitudin venenatis cum nullam, vivamus ut a sed, mollitia lectus. Nulla vestibulum massa neque ut et, id hendrerit sit, feugiat in taciti enim proin nibh, tempor dignissim, rhoncus duis vestibulum nunc mattis convallis.',
                'token' => 'token-1234',
                'token_secret' => 'Lorem ipsum dolor sit amet',
                'token_expires' => '2015-05-22 21:52:44',
                'active' => false,
                'data' => '',
                'created' => '2015-05-22 21:52:44',
                'modified' => '2015-05-22 21:52:44',
            ]),
        ];
        $actual = $this->User->socialConnectLinkList($socialAccounts);
        $expected = '';
        $this->assertEquals($expected, $actual);
    }
}
