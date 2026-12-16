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

use Cake\Core\Configure;
use Cake\Event\EventManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use TestApp\Application;

class RegisterTraitIntegrationTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
    ];

    /**
     * Test register action
     *
     * @return void
     */
    public function testRegister()
    {
        $this->get('/register');
        $this->assertResponseOk();
        $this->assertResponseContains('<form method="post" accept-charset="utf-8" action="/register">');
        $this->assertResponseContains('<legend>Add User</legend>');
        $this->assertResponseContains('<input type="text" name="username" required="required"');
        $this->assertResponseContains('<input type="email" name="email" required="required"');
        $this->assertResponseContains('<input type="password" name="password" id="new-password" required="required"');
        $this->assertResponseContains('<input type="password" name="password_confirm" required="required"');
        $this->assertResponseContains('<input type="text" name="first_name" id="first-name" maxlength="50"');
        $this->assertResponseContains('<input type="text" name="last_name" id="last-name" maxlength="50"');
        $this->assertResponseContains('<input type="hidden" name="tos" value="0"');
        $this->assertResponseContains('name="tos"');
        $this->assertResponseContains('Accept TOS conditions?');
        $this->assertResponseContains('<button id="btn-submit" type="submit">Submit</button>');
    }

    /**
     * Test register action
     *
     * @return void
     */
    public function testRegisterPostWithErrors()
    {
        $this->enableRetainFlashMessages();
        $this->enableSecurityToken();
        $data = [
            'username' => 'user1',
            'email' => 'use1sample@example.com',
            'password' => '23423423',
            'password_confirm' => '11',
            'first_name' => '',
            'last_name' => '',
            'tos' => '0',
        ];
        $this->post('/register', $data);
        $this->assertResponseOk();
        $this->assertFlashMessage('The user could not be saved');
        $this->assertResponseNotContains('The user could not be saved');
        $this->assertResponseContains('<form method="post" accept-charset="utf-8" action="/register">');
        $this->assertResponseContains('<legend>Add User</legend>');
        $this->assertResponseContains('<input type="text" name="username" required="required"');
        $this->assertResponseContains('<input type="email" name="email" required="required"');
        $this->assertResponseContains('<input type="password" name="password" id="new-password" required="required"');
        $this->assertResponseContains('<input type="password" name="password_confirm" required="required"');
        $this->assertResponseContains('<input type="text" name="first_name" id="first-name" value="" maxlength="50"');
        $this->assertResponseContains('<input type="text" name="last_name" id="last-name" value="" maxlength="50"');
        $this->assertResponseContains('<input type="hidden" name="tos" value="0"');
        $this->assertResponseContains('name="tos"');
        $this->assertResponseContains('Accept TOS conditions?');
        $this->assertResponseContains('<button id="btn-submit" type="submit">Submit</button>');
    }

    /**
     * Test register action
     *
     * @return void
     */
    public function testRegisterPostOkay()
    {
        $Table = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $this->assertFalse($Table->exists(['username' => 'user1']));
        $this->enableRetainFlashMessages();
        $this->enableSecurityToken();
        $data = [
            'username' => 'user1',
            'email' => 'use1sample@example.com',
            'password' => '123456',
            'password_confirm' => '123456',
            'first_name' => '',
            'last_name' => '',
            'tos' => '0',
        ];
        $this->post('/register', $data);
        $this->assertRedirect(BASE_TEST_PATH . '/login');
        $this->assertFlashMessage('Please validate your account before log in');
        $user = $Table->find()->where(['username' => 'user1'])->firstOrFail();
        $this->assertFalse($user->active);

        //Validate email
        $this->assertNotEmpty($user['token']);
        $url = '/users/validate-email/' . $user['token'];
        $this->get($url);
        $this->assertRedirect(BASE_TEST_PATH . '/login');
        $this->assertFlashMessage('User account validated successfully');

        //If access again get error
        $this->get($url);
        $this->assertRedirect(BASE_TEST_PATH . '/login');
        $this->assertFlashMessage('Invalid token or user account already validated');
    }

    /**
     * Test /users/validate-email without token
     *
     * @throws \Throwable
     */
    public function testValidateEmailNoToken()
    {
        $this->get('/users/validate-email');
        $this->assertRedirect(BASE_TEST_PATH . '/login');
        $this->assertFlashMessage('Invalid token or user account already validated');
    }

    /**
     * Email confirmation replaces the password confirmation in the form
     *
     * @return void
     */
    public function testRegisterFormWithConfirmEmailOnly()
    {
        $this->setConfirmationConfig(true, false);

        $this->get('/register');

        $this->assertResponseOk();
        $this->assertResponseRegExp(
            '/name="email".*<input type="email" name="email_confirm" required="required".*name="password"/s',
        );
        $this->assertResponseContains('Confirm email');
        $this->assertResponseNotContains('name="password_confirm"');
    }

    /**
     * The email confirmation field is not shown by default
     *
     * @return void
     */
    public function testRegisterFormDefaultHasNoConfirmEmail()
    {
        $this->get('/register');

        $this->assertResponseOk();
        $this->assertResponseNotContains('name="email_confirm"');
        $this->assertResponseContains('name="password_confirm"');
    }

    /**
     * The controller applies the confirmation settings on post
     *
     * @return void
     */
    public function testRegisterPostWithConfirmEmailOnly()
    {
        $Table = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $this->setConfirmationConfig(true, false);
        $this->enableRetainFlashMessages();
        $this->enableSecurityToken();
        $data = [
            'username' => 'user1',
            'email' => 'use1sample@example.com',
            'email_confirm' => 'other@example.com',
            'password' => '123456',
            'first_name' => '',
            'last_name' => '',
            'tos' => '1',
        ];

        $this->post('/register', $data);
        $this->assertResponseOk();
        $this->assertFlashMessage('The user could not be saved');
        $this->assertResponseContains('Your email does not match your confirm email. Please try again');
        $this->assertFalse($Table->exists(['username' => 'user1']));

        $data['email_confirm'] = $data['email'];
        $this->post('/register', $data);
        $this->assertRedirect(BASE_TEST_PATH . '/login');
        $this->assertTrue($Table->exists(['username' => 'user1']));
    }

    /**
     * Sets the registration confirmation settings once the plugin config is loaded
     *
     * @param bool $confirmEmail ask to confirm the email
     * @param bool $confirmPassword ask to confirm the password
     * @return void
     */
    protected function setConfirmationConfig(bool $confirmEmail, bool $confirmPassword): void
    {
        EventManager::instance()->on(
            Application::EVENT_AFTER_PLUGIN_BOOTSTRAP,
            function () use ($confirmEmail, $confirmPassword): void {
                Configure::write('Users.Registration.confirmEmail', $confirmEmail);
                Configure::write('Users.Registration.confirmPassword', $confirmPassword);
            },
        );
    }
}
