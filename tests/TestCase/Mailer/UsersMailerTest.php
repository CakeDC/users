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
namespace CakeDC\Users\Test\TestCase\Email;

use Cake\Mailer\Message;
use Cake\ORM\TableRegistry;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Mailer\UsersMailer;
use CakeDC\Users\Model\Entity\User;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;

/**
 * Test Case
 */
class UsersMailerTest extends TestCase
{
    /**
     * Fixtures
     *
     * @var array
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.SocialAccounts',
        'plugin.CakeDC/Users.Users',
    ];
    /**
     * @var UsersMailer
     */
    private $UsersMailer;

    /**
     * setUp
     *
     * @return void
     */
    public function setUp(): void
    {
        $this->UsersMailer = new UsersMailer();
        parent::setUp();
    }

    /**
     * tearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        unset($this->UsersMailer);
        parent::tearDown();
    }

    /**
     * test sendValidationEmail
     *
     * @return void
     */
    public function testValidation()
    {
        $table = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $expectedViewVars = [
            'activationUrl' => [
                'prefix' => false,
                'plugin' => 'CakeDC/Users',
                'controller' => 'Users',
                'action' => 'validateEmail',
                '_full' => true,
                '12345678',
            ],
            'first_name' => 'FirstName',
            'last_name' => 'Bond',
            'email' => 'test@example.com',
            'token' => '12345678',
        ];

        $user = $table->newEntity([
            'first_name' => 'FirstName',
            'last_name' => 'Bond',
            'email' => 'test@example.com',
            'token' => '12345678',
        ]);
        $this->invokeMethod($this->UsersMailer, 'validation', [$user]);
        $this->assertSame(['test@example.com' => 'test@example.com'], $this->UsersMailer->getTo());
        $this->assertSame('FirstName, Your account validation link', $this->UsersMailer->getSubject());
        $this->assertSame(Message::MESSAGE_BOTH, $this->UsersMailer->getEmailFormat());
        $this->assertSame($expectedViewVars, $this->UsersMailer->viewBuilder()->getVars());
        $this->assertSame('CakeDC/Users.validation', $this->UsersMailer->viewBuilder()->getTemplate());
    }

    /**
     * test SocialAccountValidation
     *
     * @return void
     */
    public function testSocialAccountValidation()
    {
        $social = TableRegistry::getTableLocator()->get('CakeDC/Users.SocialAccounts')
            ->get('00000000-0000-0000-0000-000000000001', contain: ['Users']);
        $this->assertInstanceOf(User::class, $social->user);
        $expectedViewVars = [
            'user' => $social->user,
            'socialAccount' => $social,
            'activationUrl' => [
                '_full' => true,
                'prefix' => false,
                'plugin' => 'CakeDC/Users',
                'controller' => 'SocialAccounts',
                'action' => 'validateAccount',
                'Facebook',
                'reference-1-1234',
                'token-1234',
            ],
        ];

        $this->invokeMethod($this->UsersMailer, 'socialAccountValidation', [$social->user, $social]);
        $this->assertSame(['user-1@test.com' => 'user-1@test.com'], $this->UsersMailer->getTo());
        $this->assertSame('first1, Your social account validation link', $this->UsersMailer->getSubject());
        $this->assertSame(Message::MESSAGE_BOTH, $this->UsersMailer->getEmailFormat());
        $this->assertSame($expectedViewVars, $this->UsersMailer->viewBuilder()->getVars());
        $this->assertSame('CakeDC/Users.socialAccountValidation', $this->UsersMailer->viewBuilder()->getTemplate());
    }

    /**
     * The mailer only needs to un-hide the token, and only for the email.
     *
     * @param string $action Mailer action.
     * @return void
     */
    #[TestWith(['validation'])]
    #[TestWith(['resetPassword'])]
    public function testSecretsStayHidden(string $action)
    {
        $user = new User([
            'email' => 'test@example.com',
            'token' => '12345',
            'password' => 'the-password',
            'additional_data' => ['key' => 'value'],
            'secret' => 'two-factor-secret',
            'login_token' => 'magic-link-token',
            'login_token_date' => '2026-01-01 00:00:00',
            'app_secret' => 'hidden-by-the-app',
        ]);
        $user->setHidden(['app_secret'], true);
        $hidden = $user->getHidden();

        $this->invokeMethod($this->UsersMailer, $action, [$user]);

        $viewVars = $this->UsersMailer->viewBuilder()->getVars();
        $this->assertSame('12345', $viewVars['token']);
        $this->assertArrayNotHasKey('password', $viewVars);
        $this->assertArrayNotHasKey('additional_data', $viewVars);
        $this->assertArrayNotHasKey('secret', $viewVars);
        $this->assertArrayNotHasKey('login_token', $viewVars);
        $this->assertArrayNotHasKey('login_token_date', $viewVars);
        $this->assertArrayNotHasKey('app_secret', $viewVars);
        $this->assertSame($hidden, $user->getHidden());
        $this->assertArrayNotHasKey('login_token', $user->toArray());
    }

    /**
     * The secrets stay out of the email when the User entity of the app does not hide them.
     *
     * @param string $action Mailer action.
     * @return void
     */
    #[TestWith(['validation'])]
    #[TestWith(['resetPassword'])]
    public function testSecretsStayHiddenWhenEntityHidesNothing(string $action)
    {
        $secrets = [
            'additional_data' => ['key' => 'value'],
            'api_token' => 'the-api-token',
            'login_token' => 'magic-link-token',
            'login_token_date' => '2026-01-01 00:00:00',
            'password' => 'the-password',
            'secret' => 'two-factor-secret',
            'token_expires' => '2026-01-01 00:00:00',
        ];
        $user = new User(['email' => 'test@example.com', 'token' => '12345'] + $secrets);
        $user->setHidden([]);

        $this->invokeMethod($this->UsersMailer, $action, [$user]);

        $viewVars = $this->UsersMailer->viewBuilder()->getVars();
        $this->assertSame('12345', $viewVars['token']);
        $this->assertSame([], array_intersect_key($viewVars, $secrets));
    }

    /**
     * test sendValidationEmail including 'template'
     *
     * @return void
     */
    public function testResetPassword()
    {
        $table = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $user = $table->newEntity([
            'first_name' => 'FirstName',
            'email' => 'test@example.com',
            'token' => '12345',
        ]);
        $expectedViewVars = [
            'activationUrl' => [
                'prefix' => false,
                'plugin' => 'CakeDC/Users',
                'controller' => 'Users',
                'action' => 'resetPassword',
                '_full' => true,
                '12345',
            ],
            'first_name' => 'FirstName',
            'email' => 'test@example.com',
            'token' => '12345',
        ];

        $this->invokeMethod($this->UsersMailer, 'resetPassword', [$user]);
        $this->assertSame(['test@example.com' => 'test@example.com'], $this->UsersMailer->getTo());
        $this->assertSame('FirstName, Your reset password link', $this->UsersMailer->getSubject());
        $this->assertSame(Message::MESSAGE_BOTH, $this->UsersMailer->getEmailFormat());
        $this->assertSame($expectedViewVars, $this->UsersMailer->viewBuilder()->getVars());
        $this->assertSame('CakeDC/Users.resetPassword', $this->UsersMailer->viewBuilder()->getTemplate());
    }

    /**
     * The first name is user input (register form, social profile), so the HTML
     * part of every mail must print it as text.
     *
     * @return void
     */
    public function testHtmlEmailsEscapeFirstName()
    {
        $builder = Router::createRouteBuilder('/');
        $builder->plugin('CakeDC/Users', function ($routes) {
            $routes->fallbacks();
        }, ['path' => '/users']);
        $firstName = '<a href="https://example.com">Name</a>';
        $escaped = '&lt;a href=&quot;https://example.com&quot;&gt;Name&lt;/a&gt;';
        $table = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $social = TableRegistry::getTableLocator()->get('CakeDC/Users.SocialAccounts')
            ->get('00000000-0000-0000-0000-000000000001', contain: ['Users']);
        $social->user->first_name = $firstName;
        $cases = [
            'validation' => [$table->newEntity([
                'first_name' => $firstName, 'email' => 'test@example.com', 'token' => '12345678',
            ])],
            'resetPassword' => [$table->newEntity([
                'first_name' => $firstName, 'email' => 'test@example.com', 'token' => '12345',
            ])],
            'socialAccountValidation' => [$social->user, $social],
            'sendToken' => [$social->user, '123456'],
        ];
        foreach ($cases as $action => $args) {
            $mailer = new UsersMailer();
            $this->invokeMethod($mailer, $action, $args);
            $mailer->render();
            $html = $mailer->getMessage()->getBodyHtml();
            $this->assertStringContainsString('Hi ' . $escaped, $html, $action);
            $this->assertStringNotContainsString($firstName, $html, $action);
        }
    }

    /**
     * Call protected/private method of a class.
     *
     * @param object &$object    Instantiated object that we will run method on.
     * @param string $methodName Method name to call
     * @param array  $parameters Array of parameters to pass into method.
     * @return mixed Method return.
     */
    public function invokeMethod(&$object, $methodName, $parameters = [])
    {
        $reflection = new ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }
}
