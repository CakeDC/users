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

namespace CakeDC\Users\Test\TestCase\Model\Behavior;

use Cake\Core\Configure;
use Cake\Mailer\Mailer;
use Cake\Mailer\TransportFactory;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Exception\UserAlreadyActiveException;
use CakeDC\Users\Exception\UserNotActiveException;
use CakeDC\Users\Exception\UserNotFoundException;
use CakeDC\Users\Model\Behavior\PasswordBehavior;
use CakeDC\Users\Model\Entity\User;
use InvalidArgumentException;
use ReflectionMethod;
use TestApp\Mailer\OverrideMailer;

/**
 * Test Case
 *
 * @property \CakeDC\Users\Model\Behavior\PasswordBehavior Behavior
 */
class PasswordBehaviorTest extends TestCase
{
    /**
     * Fixtures
     *
     * @var array
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
    ];

    /**
     * Table
     */
    protected $table;

    /**
     * Behavior
     */
    protected $Behavior;

    /**
     * setup
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->table = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $this->Behavior = $this->getMockBuilder('CakeDC\Users\Model\Behavior\PasswordBehavior')
                ->onlyMethods(['sendResetPasswordEmail', 'sendValidationEmail'])
                ->setConstructorArgs([$this->table])
                ->getMock();
        TransportFactory::drop('test');
        TransportFactory::setConfig('test', ['className' => 'Debug']);
        Mailer::drop('default');
        Mailer::setConfig('default', [
            'transport' => 'test',
            'from' => 'cakedc@example.com',
        ]);
    }

    /**
     * tearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        unset($this->table, $this->Behavior);
        Mailer::drop('default');
        TransportFactory::drop('test');
        parent::tearDown();
    }

    /**
     * Test resetToken
     */
    public function testResetToken()
    {
        $user = $this->table->findByUsername('user-1')->first();
        $token = $user->token;
        $this->Behavior->expects($this->never())
                ->method('sendResetPasswordEmail')
                ->with($user);
        $result = $this->Behavior->resetToken('user-1', [
            'expiration' => 3600,
            'checkActive' => true,
        ]);
        $this->assertNotEquals($token, $result->token);
        $this->assertEmpty($result->activation_date);
        $this->assertFalse($result->active);
    }

    /**
     * Test resetToken
     */
    public function testResetTokenSendEmail()
    {
        $user = $this->table->findByUsername('user-1')->first();
        $token = $user->token;
        $tokenExpires = $user->token_expires;
        $this->Behavior->expects($this->once())
                ->method('sendResetPasswordEmail');
        $result = $this->Behavior->resetToken('user-1', [
            'expiration' => 3600,
            'checkActive' => true,
            'sendEmail' => true,
            'type' => 'password',
        ]);
        $this->assertNotEquals($token, $result->token);
        $this->assertNotEquals($tokenExpires, $result->token_expires);
        $this->assertEmpty($result->activation_date);
        $this->assertFalse($result->active);
    }

    /**
     * Test resetToken when the user cannot be saved: no email with a token that was not stored, and null returned
     */
    public function testResetTokenSaveFailsSendsNoEmail()
    {
        $user = $this->table->findByUsername('user-1')->first();
        $token = $user->token;
        $this->table->rulesChecker()->add(fn() => false, 'alwaysFails');
        $this->Behavior->expects($this->never())
                ->method('sendResetPasswordEmail');
        $this->Behavior->expects($this->never())
                ->method('sendValidationEmail');

        foreach (['password', 'email'] as $type) {
            $result = $this->Behavior->resetToken('user-1', [
                'expiration' => 3600,
                'sendEmail' => true,
                'type' => $type,
            ]);
            $this->assertNull($result);
        }
        $this->assertSame($token, $this->table->get($user->id)->token);
    }

    /**
     * Test resetToken
     */
    public function testResetTokenWithNullParams()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $this->Behavior->resetToken(null);
    }

    /**
     * Test resetTokenNoExpiration
     */
    public function testResetTokenNoExpiration()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Token expiration cannot be empty');
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $this->Behavior->resetToken('ref');
    }

    /**
     * Test resetToken
     */
    public function testResetTokenNotExistingUser()
    {
        $this->expectException(UserNotFoundException::class);
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $this->Behavior->resetToken('user-not-found', [
            'expiration' => 3600,
        ]);
    }

    /**
     * Test resetToken
     */
    public function testResetTokenUserAlreadyActive()
    {
        $this->expectException(UserAlreadyActiveException::class);
        $activeUser = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')->findByUsername('user-4')->first();
        $this->assertTrue($activeUser->active);
        $this->table = $this->getMockForModel('CakeDC/Users.Users', ['save']);
        $this->table->expects($this->never())
                ->method('save');
        $this->Behavior->expects($this->never())
                ->method('sendResetPasswordEmail');
        $this->Behavior->resetToken('user-4', [
            'expiration' => 3600,
            'checkActive' => true,
        ]);
    }

    /**
     * Test resetToken
     */
    public function testResetTokenUserNotActive()
    {
        $this->expectException(UserNotActiveException::class);
        $this->table->findByUsername('user-1')->firstOrFail();
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $this->Behavior->resetToken('user-1', [
            'ensureActive' => true,
            'expiration' => 3600,
        ]);
    }

    /**
     * Test resetToken
     */
    public function testResetTokenUserActive()
    {
        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')->findByUsername('user-2')->first();
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $result = $this->Behavior->resetToken('user-2', [
            'ensureActive' => true,
            'expiration' => 3600,
        ]);
        $this->assertEquals($user->id, $result->id);
    }

    /**
     * Test changePassword
     */
    public function testChangePassword()
    {
        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')->findByUsername('user-6')->first();
        $user->current_password = '12345';
        $user->password = 'new';
        $user->password_confirmation = 'new';

        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $result = $this->Behavior->changePassword($user);
        $this->assertInstanceOf(User::class, $result);
        $this->assertEmpty($result->getErrors());
    }

    /**
     * test Email Override
     */
    public function testEmailOverride()
    {
        $overrideMailer = $this->getMockBuilder(OverrideMailer::class)
            ->onlyMethods(['send'])
            ->getMock();
        Configure::write('Users.Email.mailerClass', OverrideMailer::class);
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $this->Behavior = $this->getMockBuilder(PasswordBehavior::class)
            ->setConstructorArgs([$this->table])
            ->onlyMethods(['getMailer'])
            ->getMock();
        $responseEmail = ['headers' => ['A' => 111, 'B' => 33], 'message' => 'My message' . time()];
        $overrideMailer->expects($this->once())
            ->method('send')
            ->with('resetPassword')
            ->willReturn($responseEmail);
        $this->Behavior->expects($this->once())
            ->method('getMailer')
            ->with(OverrideMailer::class)
            ->willReturn($overrideMailer);
        $result = $this->Behavior->resetToken('user-1', [
            'expiration' => 3600,
            'checkActive' => true,
            'sendEmail' => true,
            'type' => 'password',
        ]);
        $this->assertInstanceOf(User::class, $result);
    }

    /**
     * Test getUser finds by email when configured
     */
    public function testGetUserFindsByEmailWhenConfigured()
    {
        Configure::write('Users.PasswordReset.findWith', ['email']);
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $user = $this->executeGetUser('user-1@test.com');
        $this->assertNotNull($user);

        $user = $this->executeGetUser('user-1');
        $this->assertNull($user);
    }

    /**
     * Test getUser finds by username and email by default
     */
    public function testGetUserFindsByUsernameAndEmailByDefault()
    {
        $this->Behavior->expects($this->never())
            ->method('sendResetPasswordEmail');
        $userByEmail = $this->executeGetUser('user-1@test.com');
        $this->assertNotNull($userByEmail);

        $userByUsername = $this->executeGetUser('user-1');
        $this->assertNotNull($userByUsername);

        $this->assertEquals($userByEmail->id, $userByUsername->id);
    }

    /**
     * Execute getUser method
     *
     * @param string $reference Reference to get user by
     * @return \CakeDC\Users\Model\Entity\User|null
     */
    protected function executeGetUser($reference)
    {
        if ($this->table->hasBehavior('Password')) {
            $this->table->removeBehavior('Password');
        }
        $this->table->addBehavior('CakeDC/Users.Password');
        $realBehavior = $this->table->getBehavior('Password');

        $method = new ReflectionMethod(get_class($realBehavior), 'getUser');

        return $method->invoke($realBehavior, $reference);
    }
}
