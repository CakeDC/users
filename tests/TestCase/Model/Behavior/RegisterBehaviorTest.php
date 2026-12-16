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
use Cake\Event\Event;
use Cake\Mailer\Mailer;
use Cake\Mailer\TransportFactory;
use Cake\ORM\TableRegistry;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use Cake\Validation\Validator;
use CakeDC\Users\Exception\TokenExpiredException;
use CakeDC\Users\Exception\UserNotFoundException;
use CakeDC\Users\Model\Behavior\RegisterBehavior;
use CakeDC\Users\Utility\ReservedUsernames;
use DateTime;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Test Case
 */
class RegisterBehaviorTest extends TestCase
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
     * The bahavior
     *
     * @var \CakeDC\Users\Model\Behavior\RegisterBehavior
     */
    public $Behavior;
    /**
     * @var \Cake\ORM\Table
     */
    public $Table;

    /**
     * setup
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $table = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $this->Table = $table;
        $this->Behavior = $table->behaviors()->Register;
        TransportFactory::setConfig('test', ['className' => 'Debug']);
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
        unset($this->Table, $this->Behavior);
        Mailer::drop('default');
        TransportFactory::drop('test');
        parent::tearDown();
    }

    /**
     * Test register method
     *
     * @return void
     */
    public function testValidateRegisterNoValidateEmail()
    {
        $user = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'test',
            'last_name' => 'user',
            'tos' => '1',
        ];
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $user, ['token_expiration' => 3600, 'validate_email' => false]);
        $this->assertTrue($result->active);
    }

    /**
     * Test register method
     *
     * @return void
     */
    public function testValidateRegisterEmptyUser()
    {
        $user = [];
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $user, ['token_expiration' => 3600, 'validate_email' => true]);
        $this->assertFalse($result);
    }

    /**
     * Test register method
     *
     * @return void
     */
    public function testValidateRegisterValidateEmailAndTos()
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/users/validate-email/*', [
             'plugin' => 'CakeDC/Users',
             'controller' => 'Users',
             'action' => 'validateEmail',
         ]);

        $user = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'test',
            'last_name' => 'user',
            'tos' => '1',
        ];
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $user, ['token_expiration' => 3600, 'validate_email' => true]);
        $this->assertNotEmpty($result);
        $this->assertFalse($result->active);
        $this->assertNotEmpty($result->tos_date);
    }

    /**
     * Test register method
     *
     * @return void
     */
    public function testValidateRegisterValidatorOption()
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/users/validate-email/*', [
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => 'validateEmail',
        ]);

        $this->Table = $this->getMockForModel('CakeDC/Users.Users', ['patchEntity', 'save']);

        $this->Behavior = $this->getMockBuilder('CakeDC\Users\Model\Behavior\RegisterBehavior')
                ->onlyMethods(['updateActive'])
                ->setConstructorArgs([$this->Table])
                ->getMock();

        $user = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'test',
            'last_name' => 'user',
            'tos' => '1',
        ];

        $entityUser = $this->Table->newEntity($user);

        $this->Behavior->expects($this->once())
                ->method('updateActive')
                ->willReturn($entityUser);

        $this->Table->expects($this->once())
                ->method('patchEntity')
                ->with($this->Table->newEmptyEntity(), $user, ['validate' => 'custom'])
                ->willReturn($entityUser);

        $this->Table->expects($this->once())
                ->method('save')
                ->with($entityUser)
                ->willReturn($entityUser);

        $result = $this->Behavior->register($this->Table->newEmptyEntity(), $user, ['validator' => 'custom', 'validate_email' => true]);
        $this->assertNotEmpty($result->tos_date);
    }

    /**
     * Test register method
     */
    public function testValidateRegisterTosRequired()
    {
        $user = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'test',
            'last_name' => 'user',
        ];
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $user, ['token_expiration' => 3600, 'validate_email' => true, 'use_tos' => 1]);
        $this->assertFalse($result);
    }

    /**
     * Test register method
     *
     * @return void
     */
    public function testValidateRegisterNoTosRequired()
    {
        $builder = Router::createRouteBuilder('/');
        $builder->connect('/users/validate-email/*', [
             'plugin' => 'CakeDC/Users',
             'controller' => 'Users',
             'action' => 'validateEmail',
         ]);

        $user = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'test',
            'last_name' => 'user',
        ];
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $user, ['token_expiration' => 3600, 'validate_email' => true, 'use_tos' => 0]);
        $this->assertNotEmpty($result);
    }

    /**
     * Test ActivateUser method
     *
     * @return void
     */
    public function testActivateUser()
    {
        $user = $this->Table->find()->where(['id' => '00000000-0000-0000-0000-000000000001'])->first();
        $result = $this->Table->getBehavior('Register')->activateUser($user);
        $this->assertTrue($result->active);
    }

    /**
     * Test Validate method
     *
     * @return void
     */
    public function testValidate()
    {
        $result = $this->Table->getBehavior('Register')
            ->validate('ae93ddbe32664ce7927cf0c5c5a5e59d', 'activateUser');
        $this->assertTrue($result->active);
        $this->assertEmpty($result->token_expires);
    }

    /**
     * Test Validate method
     *
     * @return void
     */
    public function testValidateUserWithExpiredToken()
    {
        $this->expectException(TokenExpiredException::class);
        $this->Table->getBehavior('Register')->validate('token-5', 'activateUser');
    }

    /**
     * Test Validate method
     *
     * @return void
     */
    public function testValidateNotExistingUser()
    {
        $this->expectException(UserNotFoundException::class);
        $this->Table->getBehavior('Register')->validate('not-existing-token', 'activateUser');
    }

    /**
     * Test activateUser method
     *
     * @return void
     */
    public function testActiveUserRemoveValidationToken()
    {
        $user = $this->Table->find()->where(['id' => '00000000-0000-0000-0000-000000000001'])->first();
        $this->Behavior = new RegisterBehavior($this->Table);

        $result = $this->Behavior->activateUser($user);
        $this->assertSame($result, $user);
        $this->assertNull($user->token);
        $this->assertNull($user->token_expires);
        $this->assertTrue($user->active);
        $this->assertInstanceOf(DateTime::class, $user->activation_date);
        $this->assertEquals(date('Y-m-d'), $user->activation_date->format('Y-m-d'));
    }

    /**
     * Test register default role
     *
     * @return void
     */
    public function testRegisterUsingDefaultRole()
    {
        $user = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'test',
            'last_name' => 'user',
            'tos' => '1',
        ];
        Configure::write('Users.Registration.defaultRole', false);
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $user, [
                'token_expiration' => 3600,
                'validate_email' => false,
            ]);
        $this->assertSame('user', $result['role']);
    }

    /**
     * Test register not default role
     *
     * @return void
     */
    public function testRegisterUsingCustomRole()
    {
        $user = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
            'first_name' => 'test',
            'last_name' => 'user',
            'tos' => '1',
        ];
        Configure::write('Users.Registration.defaultRole', 'emperor');
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $user, [
                'token_expiration' => 3600,
                'validate_email' => false,
            ]);
        $this->assertSame('emperor', $result['role']);
    }

    /**
     * Test buildValidator method with 'default' validator name
     *
     * @return void
     */
    public function testBuildValidatorDefault()
    {
        $event = new Event('Model.buildValidator');
        $validator = new Validator();
        $this->Behavior->buildValidator($event, $validator, 'default');
        $this->assertSame($validator, $event->getResult());
        $this->assertArrayHasKey('valid_email', $validator->field('email')->rules());
    }

    /**
     * Test buildValidator method with non-default validator name
     *
     * @return void
     */
    public function testBuildValidatorNonDefault()
    {
        $event = new Event('Model.buildValidator');
        $validator = new Validator();
        $this->Behavior->buildValidator($event, $validator, 'custom');
        $this->assertSame($validator, $event->getResult());
        $this->assertArrayNotHasKey('valid_email', $validator->field('email')->rules());
    }

    /**
     * A reserved username can't be registered, ignoring case and surrounding spaces
     *
     * @return void
     */
    #[DataProvider('providerReservedUsernames')]
    public function testRegisterReservedUsername(string $username)
    {
        Configure::write('Users.Registration.reservedUsernames', ['admin', ' Root ', 'ñandú', 'straße']);
        $user = $this->Table->newEmptyEntity();
        $result = $this->Table->getBehavior('Register')->register(
            $user,
            $this->registerData($username),
            ['token_expiration' => 3600, 'validate_email' => 0],
        );

        $this->assertFalse($result);
        $this->assertSame(
            ['reservedUsername' => 'This username is not allowed'],
            $user->getError('username'),
        );
    }

    /**
     * Provider for testRegisterReservedUsername
     *
     * @return array
     */
    public static function providerReservedUsernames(): array
    {
        return [
            ['admin'],
            ['Admin'],
            [' ADMIN '],
            ['root'],
            ['ÑANDÚ'],
            'no-break space' => ["admin\u{00A0}"],
            'ideographic space' => ["\u{3000}admin"],
            'zero width space inside' => ["ad\u{200B}min"],
            'zero width space at the end' => ["admin\u{200B}"],
            'variation selector' => ["admin\u{FE0F}"],
            'combining grapheme joiner' => ["ad\u{034F}min"],
            'hangul filler' => ["admin\u{3164}"],
            'fullwidth' => ["\u{FF41}\u{FF44}\u{FF4D}\u{FF49}\u{FF4E}"],
            'decomposed' => ["n\u{0303}andu\u{0301}"],
            'case folding' => ['STRASSE'],
            'invalid utf-8' => ["admin\xff"],
            'braille blank' => ["admin\u{2800}"],
            'unassigned tag code point' => ["admin\u{E0080}"],
            'unassigned specials code point' => ["admin\u{FFF0}"],
        ];
    }

    /**
     * Null, empty or non scalar entries in the list are ignored
     *
     * @return void
     */
    public function testReservedUsernamesIgnoresInvalidEntries()
    {
        Configure::write('Users.Registration.reservedUsernames', [null, ['root'], '', 1234, 'admin']);

        $this->assertTrue($this->Behavior->isReservedUsername('admin'));
        $this->assertTrue($this->Behavior->isReservedUsername('1234'));
        $this->assertFalse($this->Behavior->isReservedUsername('root'));
        $this->assertFalse($this->Behavior->isReservedUsername(''));
        $this->assertFalse($this->Behavior->isReservedUsername('someone'));

        Configure::write('Users.Registration.reservedUsernames', [0]);
        $this->assertTrue($this->Behavior->isReservedUsername('0'));
    }

    /**
     * A username sent as a number, as in a JSON body, is checked too
     *
     * @return void
     */
    public function testRegisterReservedNumericUsername()
    {
        Configure::write('Users.Registration.reservedUsernames', ['1234']);
        $user = $this->Table->newEmptyEntity();
        $data = ['username' => 1234] + $this->registerData('placeholder');
        $result = $this->Table->getBehavior('Register')->register(
            $user,
            $data,
            ['token_expiration' => 3600, 'validate_email' => 0],
        );

        $this->assertFalse($result);
        $this->assertArrayHasKey('reservedUsername', $user->getError('username'));
    }

    /**
     * A custom validator can apply the list, as documented
     *
     * @return void
     */
    public function testRegisterReservedUsernameWithCustomValidator()
    {
        Configure::write('Users.Registration.reservedUsernames', ['admin']);
        $validator = (new Validator())->add('username', 'reservedUsername', [
            'rule' => fn($value) => !is_scalar($value) || !ReservedUsernames::isReserved((string)$value),
            'message' => 'This username is not allowed',
        ]);
        $user = $this->Table->newEmptyEntity();
        $result = $this->Table->getBehavior('Register')->register(
            $user,
            $this->registerData('Admin'),
            ['validator' => $validator, 'token_expiration' => 3600, 'validate_email' => 0],
        );

        $this->assertFalse($result);
        $this->assertArrayHasKey('reservedUsername', $user->getError('username'));
    }

    /**
     * Usernames not in the reserved list, including partial matches, are accepted
     *
     * @return void
     */
    public function testRegisterNotReservedUsername()
    {
        Configure::write('Users.Registration.reservedUsernames', ['admin']);
        $result = $this->Table->getBehavior('Register')->register(
            $this->Table->newEmptyEntity(),
            $this->registerData('administrator'),
            ['token_expiration' => 3600, 'validate_email' => 0],
        );

        $this->assertNotEmpty($result);
        $this->assertSame('administrator', $result->username);
    }

    /**
     * With no reserved usernames configured nothing is rejected
     *
     * @return void
     */
    public function testRegisterWithoutReservedUsernames()
    {
        Configure::write('Users.Registration.reservedUsernames', []);
        $result = $this->Table->getBehavior('Register')->register(
            $this->Table->newEmptyEntity(),
            $this->registerData('admin'),
            ['token_expiration' => 3600, 'validate_email' => 0],
        );

        $this->assertNotEmpty($result);
        $this->assertSame('admin', $result->username);
    }

    /**
     * The default validation, used by administration and commands, allows reserved usernames
     *
     * @return void
     */
    public function testDefaultValidationAllowsReservedUsername()
    {
        Configure::write('Users.Registration.reservedUsernames', ['admin']);
        $user = $this->Table->newEntity($this->registerData('admin'));

        $this->assertSame([], $user->getError('username'));
    }

    /**
     * Data to register a user
     *
     * @param string $username Username
     * @return array
     */
    protected function registerData(string $username): array
    {
        return [
            'username' => $username,
            'password' => 'password',
            'password_confirm' => 'password',
            'email' => 'reserved@example.com',
            'tos' => 1,
        ];
    }

    /**
     * By default the password confirmation is required and the email one is not
     *
     * @return void
     */
    public function testRegisterValidatorsDefaults()
    {
        $validator = $this->Table->getBehavior('Register')->getRegisterValidators([]);

        $this->assertTrue($validator->hasField('password_confirm'));
        $this->assertFalse($validator->hasField('email_confirm'));
        $errors = $validator->validate([
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
        ]);
        $this->assertSame([], $errors);
    }

    /**
     * The email confirmation must match the email
     *
     * @return void
     */
    public function testRegisterConfirmEmailMismatch()
    {
        $user = $this->Table->newEmptyEntity();
        $data = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'email_confirm' => 'testusr@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
        ];
        $result = $this->Table->getBehavior('Register')
            ->register($user, $data, ['validate_email' => false, 'confirm_email' => true]);

        $this->assertFalse($result);
        $this->assertSame(
            ['email_confirm' => ['compareWith' => 'Your email does not match your confirm email. Please try again']],
            $user->getErrors(),
        );
    }

    /**
     * The email confirmation is required when enabled
     *
     * @return void
     */
    public function testRegisterConfirmEmailMissingOrEmpty()
    {
        $data = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
        ];
        $options = ['validate_email' => true, 'confirm_email' => true];

        $user = $this->Table->newEmptyEntity();
        $this->assertFalse($this->Table->getBehavior('Register')->register($user, $data, $options));
        $this->assertArrayHasKey('_required', $user->getError('email_confirm'));

        $user = $this->Table->newEmptyEntity();
        $data['email_confirm'] = '';
        $this->assertFalse($this->Table->getBehavior('Register')->register($user, $data, $options));
        $this->assertSame('This field is required', current($user->getError('email_confirm')));
    }

    /**
     * With an optional email, the confirmation is only required when an email is sent
     *
     * @return void
     */
    public function testRegisterConfirmEmailWithoutEmail(): void
    {
        $data = [
            'username' => 'testuser',
            'password' => 'password',
            'password_confirm' => 'password',
        ];
        $options = ['validate_email' => false, 'confirm_email' => true];
        $user = $this->Table->newEmptyEntity();

        $result = $this->Table->getBehavior('Register')->register($user, $data, $options);

        $this->assertNotFalse($result, (string)json_encode($user->getErrors()));

        // The form of the plugin posts both fields, empty
        $user = $this->Table->newEmptyEntity();
        $empty = ['username' => 'testuser3', 'email' => '', 'email_confirm' => ''] + $data;
        $result = $this->Table->getBehavior('Register')->register($user, $empty, $options);
        $this->assertNotFalse($result, (string)json_encode($user->getErrors()));

        $user = $this->Table->newEmptyEntity();
        $data = ['username' => 'testuser2', 'email' => 'testuser2@test.com'] + $data;
        $this->assertFalse($this->Table->getBehavior('Register')->register($user, $data, $options));
        $this->assertArrayHasKey('_required', $user->getError('email_confirm'));
    }

    /**
     * A matching email confirmation allows the registration
     *
     * @return void
     */
    public function testRegisterConfirmEmailMatch()
    {
        $data = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
            'email_confirm' => 'testuser@test.com',
            'password' => 'password',
            'password_confirm' => 'password',
        ];
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $data, ['validate_email' => false, 'confirm_email' => true]);

        $this->assertNotEmpty($result);
        $this->assertTrue($this->Table->exists(['username' => 'testuser']));
    }

    /**
     * The password confirmation can be disabled, the password is still required
     *
     * @return void
     */
    public function testRegisterWithoutConfirmPassword()
    {
        $data = [
            'username' => 'testuser',
            'email' => 'testuser@test.com',
        ];
        $options = ['validate_email' => false, 'confirm_password' => false];

        $user = $this->Table->newEmptyEntity();
        $this->assertFalse($this->Table->getBehavior('Register')->register($user, $data, $options));
        $this->assertSame(['password'], array_keys($user->getErrors()));

        $data['password'] = 'password';
        $result = $this->Table->getBehavior('Register')
            ->register($this->Table->newEmptyEntity(), $data, $options);
        $this->assertNotEmpty($result);
    }
}
