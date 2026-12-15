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
use Cake\TestSuite\TestCase;
use CakeDC\Users\Exception\AccountNotActiveException;
use CakeDC\Users\Exception\MissingEmailException;
use CakeDC\Users\Exception\UserNotActiveException;
use CakeDC\Users\Model\Table\UsersTable;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Test Case
 */
#[AllowMockObjectsWithoutExpectations]
class SocialBehaviorTest extends TestCase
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
     * @var \Cake\ORM\Table|\PHPUnit\Framework\MockObject\MockObject
     */
    public $Table;
    /**
     * @var (\CakeDC\Users\Model\Behavior\SocialBehavior&\PHPUnit\Framework\MockObject\MockObject)|\PHPUnit\Framework\MockObject\MockObject
     */
    public $Behavior;

    /**
     * setup
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->Table = $this->getMockForModel('CakeDC/Users.Users', ['save']);
        $this->Behavior = $this->getMockBuilder('CakeDC\Users\Model\Behavior\SocialBehavior')
            ->onlyMethods(['randomString', 'updateActive', 'generateUniqueUsername'])
            ->setConstructorArgs([$this->Table])
            ->getMock();
    }

    /**
     * tearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        unset($this->Table, $this->Behavior, $this->Email);
        parent::tearDown();
    }

    /**
     * Test socialLogin with facebook and not existing user
     */
    #[DataProvider('providerFacebookSocialLogin')]
    public function testSocialLoginFacebookProvider($data, $options, $dataUser)
    {
        $user = $this->Table->newEntity($dataUser, ['associated' => ['SocialAccounts']]);
        $user->password = '$2y$10$0QzszaIEpW1pYpoKJVf4DeqEAHtg9whiLTX/l3TcHAoOLF1bC9U.6';

        $this->Behavior->expects($this->once())
            ->method('generateUniqueUsername')
            ->with('email')
            ->willReturn('username');

        $this->Behavior->expects($this->once())
            ->method('randomString')
            ->willReturn('password');

        $this->Behavior->expects($this->once())
            ->method('updateActive')
            ->willReturn($user);

        $this->Table->expects($this->once())
            ->method('save')
            ->with($user)
            ->willReturn($user);

        $result = $this->Behavior->socialLogin($data, $options);
        $this->assertEquals($result, $user);
    }

    /**
     * Test socialLogin with facebook and not existing user
     */
    #[DataProvider('providerFacebookSocialLogin')]
    public function testSocialLoginFacebookProviderUsingEmail($data, $options, $dataUser)
    {
        $user = $this->Table->newEntity($dataUser, ['associated' => ['SocialAccounts']]);
        $user->password = '$2y$10$0QzszaIEpW1pYpoKJVf4DeqEAHtg9whiLTX/l3TcHAoOLF1bC9U.6';

        $this->Behavior->expects($this->once())
            ->method('generateUniqueUsername')
            ->with('email')
            ->willReturn('username');

        $this->Behavior->expects($this->once())
            ->method('randomString')
            ->willReturn('password');

        $this->Behavior->expects($this->once())
            ->method('updateActive')
            ->willReturn($user);

        $this->Table->expects($this->once())
            ->method('save')
            ->with($user)
            ->willReturn($user);

        $this->Behavior->initialize(['username' => 'email']);
        $result = $this->Behavior->socialLogin($data, $options);
        $this->assertEquals($result, $user);
    }

    /**
     * Provider for socialLogin with facebook and not existing user
     */
    public static function providerFacebookSocialLogin(): array
    {
        return [
            [
                [
                    'id' => 'facebook-id',
                    'username' => null,
                    'full_name' => 'Full name',
                    'first_name' => 'First name',
                    'last_name' => 'Last name',
                    'email' => 'email@example.com',
                    'raw' => [
                        'id' => '10153521527396318',
                        'name' => 'Ful Name.',
                        'first_name' => 'First Name',
                        'last_name' => 'Last name',
                        'email' => 'email@example.com',
                        'picture' => [
                            'data' => [
                                'url' => 'data-url',
                            ],
                        ],
                    ],
                    'credentials' => [
                        'token' => 'token',
                        'secret' => null,
                        'expires' => 1458423682,
                    ],
                    'validated' => true,
                    'link' => 'facebook-link',
                    'provider' => 'Facebook',
                ],
                [
                    'use_email' => true,
                    'validate_email' => true,
                    'token_expiration' => 3600,
                ],
                [
                    'first_name' => 'First name',
                    'last_name' => 'Last name',
                    'username' => 'username',
                    'email' => 'email@example.com',
                    'password' => '$2y$10$oLPxCkKJ1TUCR6xJ1t0Wj.7Fznx49Wn4NZB2aJCmVvRMucaHuNyyO',
                    'avatar' => null,
                    'tos_date' => '2016-01-20 15:45:09',
                    'gender' => null,
                    'social_accounts' => [
                        [
                            'provider' => 'Facebook',
                            'username' => null,
                            'reference' => '10153521527396318',
                            'avatar' => '',
                            'link' => 'facebook-link',
                            'description' => null,
                            'token' => 'token',
                            'token_secret' => null,
                            'token_expires' => '2016-03-19 21:41:22',
                            'data' => '-',
                            'active' => true,
                        ],
                    ],
                    'activation_date' => '2016-01-20 15:45:09',
                    'active' => true,
                ],
            ],
        ];
    }

    /**
     * Test socialLogin with facebook with existing and active user
     */
    #[DataProvider('providerFacebookSocialLoginExistingReference')]
    public function testSocialLoginExistingReferenceOkay($data, $options)
    {
        $this->Behavior->expects($this->never())
            ->method('generateUniqueUsername');

        $this->Behavior->expects($this->never())
            ->method('randomString');

        $this->Behavior->expects($this->never())
            ->method('updateActive');

        $fullData = $data + [
            'credentials' => [
                'token' => 'aT0ken' . time(),
                'secret' => 'AS3crEt' . time(),
                'expires' => 1458423682,
            ],
            'avatar' => 'http://localhost/avatar.jpg' . time(),
            'link' => 'facebook-link' . time(),
            'bio' => 'This is a sample bio' . time(),
            'raw' => [
                'bio' => 'This is a raw bio',
                'extra' => 'value',
                'foo' => 'bar',
            ],
        ];
        $accountBefore = $this->Table->SocialAccounts->find()->where([
            'SocialAccounts.reference' => $data['id'],
            'SocialAccounts.provider' => $data['provider'],
        ])->firstOrFail();
        $result = $this->Behavior->socialLogin($fullData + [], $options);
        $this->assertEquals($result->id, '00000000-0000-0000-0000-000000000002');
        $this->assertTrue($result->active);

        $account = $this->Table->SocialAccounts->find()->where([
            'SocialAccounts.reference' => $data['id'],
            'SocialAccounts.provider' => $data['provider'],
        ])->firstOrFail();

        $this->assertEquals($fullData['avatar'], $account->avatar);
        $this->assertEquals($fullData['link'], $account->link);
        $this->assertEquals($fullData['bio'], $account->description);
        $this->assertEquals($fullData['raw'], unserialize($account->data));
        $this->assertEquals($fullData['credentials']['token'], $account->token);
        $this->assertEquals($fullData['credentials']['secret'], $account->token_secret);
        $this->assertNotEmpty($account->token_expires);
        $this->assertNotEquals($accountBefore->token_expires, $account->token_expires);
        $this->assertSame($accountBefore->id, $account->id);
        $this->assertSame($accountBefore->active, $account->active);
    }

    /**
     * Provider for socialLogin with facebook with existing and active user
     */
    public static function providerFacebookSocialLoginExistingReference(): array
    {
        return [
            [
                [
                    'id' => 'reference-2-1',
                    'provider' => 'Facebook',
                ],
                [
                    'use_email' => true,
                    'validate_email' => true,
                    'token_expiration' => 3600,
                ],
            ],
        ];
    }

    /**
     * Test socialLogin with existing and active user and not active social account
     */
    #[DataProvider('providerSocialLoginExistingAndNotActiveAccount')]
    public function testSocialLoginExistingNotActiveReference($data, $options)
    {
        $this->expectException(AccountNotActiveException::class);
        $this->Behavior->expects($this->never())
            ->method('generateUniqueUsername');

        $this->Behavior->expects($this->never())
            ->method('randomString');

        $this->Behavior->expects($this->never())
            ->method('updateActive');
        $this->Behavior->socialLogin($data, $options);
    }

    /**
     * Provider for socialLogin with existing and active user and not active social account
     */
    public static function providerSocialLoginExistingAndNotActiveAccount(): array
    {
        return [
            'provider' => [
                'data' => [
                    'id' => 'reference-1-1234',
                    'provider' => 'Facebook',
                ],
                'options' => [
                    'use_email' => true,
                    'validate_email' => true,
                    'token_expiration' => 3600,
                ],
            ],

        ];
    }

    /**
     * Test socialLogin with existing and active account but not active user
     */
    #[DataProvider('providerSocialLoginExistingAccountNotActiveUser')]
    public function testSocialLoginExistingReferenceNotActiveUser($data, $options)
    {
        $this->expectException(UserNotActiveException::class);
        $this->Behavior->expects($this->never())
            ->method('generateUniqueUsername');

        $this->Behavior->expects($this->never())
            ->method('randomString');

        $this->Behavior->expects($this->never())
            ->method('updateActive');
        $this->Behavior->socialLogin($data, $options);
    }

    /**
     * Provider for socialLogin with existing and active account but not active user
     */
    public static function providerSocialLoginExistingAccountNotActiveUser(): array
    {
        return [
            'provider' => [
                'data' => [
                    'id' => 'reference-1-1234',
                    'provider' => 'Twitter',
                ],
                'options' => [
                    'use_email' => true,
                    'validate_email' => true,
                    'token_expiration' => 3600,
                ],
            ],

        ];
    }

    /**
     * Test socialLogin with facebook and not existing user
     */
    #[DataProvider('providerFacebookSocialLoginNoEmail')]
    public function testSocialLoginNoEmail($data, $options)
    {
        $this->expectException(MissingEmailException::class);
        $this->Behavior->socialLogin($data, $options);
    }

    /**
     * Provider for socialLogin with facebook and not existing user
     */
    public static function providerFacebookSocialLoginNoEmail(): array
    {
        return [
            'provider' => [
                'data' => [
                    'id' => 'facebook-id',
                    'username' => null,
                    'full_name' => 'Full name',
                    'first_name' => 'First name',
                    'last_name' => 'Last name',
                    'validated' => true,
                    'link' => 'facebook-link',
                    'provider' => 'Facebook',
                ],
                'options' => [
                    'use_email' => true,
                    'validate_email' => true,
                    'token_expiration' => 3600,
                ],
            ],

        ];
    }

    /**
     * Test social login with an existing user matched by email
     *
     * @return void
     */
    public function testSocialLoginExistingUserByEmailKeepsRole()
    {
        // Use a fresh table instance so the entity is saved through the real table
        $this->getTableLocator()->clear();
        $table = $this->getTableLocator()->get('CakeDC/Users.Users');
        $userId = '00000000-0000-0000-0000-000000000001';
        $this->assertSame(UsersTable::ROLE_ADMIN, $table->get($userId)->role);

        $data = [
            'id' => 'reference-new-google',
            'provider' => 'Google',
            'email' => 'user-1@test.com',
            'validated' => false,
            'username' => null,
            'full_name' => 'Full name',
            'link' => 'google-link',
            'credentials' => [
                'token' => 'token',
                'secret' => null,
                'expires' => null,
            ],
            'raw' => [],
        ];
        $options = [
            'use_email' => true,
            'validate_email' => true,
            'token_expiration' => 3600,
        ];

        try {
            $table->getBehavior('Social')->socialLogin($data, $options);
            $this->fail('Expected AccountNotActiveException');
        } catch (AccountNotActiveException $e) {
            // The social account requires validation before it can be used
        }

        $account = $table->SocialAccounts->find()->where([
            'SocialAccounts.reference' => 'reference-new-google',
            'SocialAccounts.provider' => 'Google',
        ])->firstOrFail();
        $this->assertSame($userId, $account->user_id);
        $this->assertFalse($account->active);
        $this->assertSame(UsersTable::ROLE_ADMIN, $table->get($userId)->role);
    }

    /**
     * Social signup never creates a user with a reserved username
     */
    #[DataProvider('providerReservedSocialUsername')]
    public function testSocialLoginReservedUsername(array $reserved, ?string $username, string $expected)
    {
        Configure::write('Users.Registration.reservedUsernames', $reserved);
        $table = $this->getTableLocator()->get('ReservedUsers', [
            'className' => 'CakeDC/Users.Users',
            'table' => 'users',
        ]);
        $data = [
            'id' => 'reference-reserved',
            'provider' => 'Google',
            'email' => 'Admin@example.com',
            'username' => $username,
            'full_name' => 'Full name',
            'link' => 'google-link',
            'validated' => true,
            'credentials' => ['token' => 'token'],
            'raw' => [],
        ];

        try {
            $table->getBehavior('Social')->socialLogin($data, ['use_email' => true]);
        } catch (UserNotActiveException|AccountNotActiveException) {
            // Activation is not relevant here
        }

        $user = $table->find()->where(['email' => 'Admin@example.com'])->firstOrFail();
        $this->assertSame($expected, $user->username);
    }

    /**
     * The list applies to social signups even without the Register behavior
     */
    public function testSocialLoginReservedUsernameWithoutRegisterBehavior()
    {
        Configure::write('Users.Registration.reservedUsernames', ['admin']);
        $table = $this->getTableLocator()->get('ReservedUsers', [
            'className' => 'CakeDC/Users.Users',
            'table' => 'users',
        ]);
        $table->removeBehavior('Register');
        $data = [
            'id' => 'reference-reserved',
            'provider' => 'Google',
            'email' => 'admin@example.com',
            'link' => 'google-link',
            'validated' => true,
            'credentials' => ['token' => 'token'],
            'raw' => [],
        ];

        try {
            $table->getBehavior('Social')->socialLogin($data, ['use_email' => true]);
        } catch (UserNotActiveException|AccountNotActiveException) {
            // Activation is not relevant here
        }

        $user = $table->find()->where(['email' => 'admin@example.com'])->firstOrFail();
        $this->assertSame('admin1', $user->username);
    }

    /**
     * Provider for testSocialLoginReservedUsername
     */
    public static function providerReservedSocialUsername(): array
    {
        return [
            'from email' => [['admin'], null, 'Admin1'],
            'from provider' => [['admin'], 'admin', 'admin1'],
            'suffixed name also reserved' => [['admin', 'admin1'], null, 'Admin2'],
            'nothing reserved' => [[], 'someone', 'someone'],
            'provider name with invisible character' => [['admin'], "admin\u{200B}", "admin\u{200B}1"],
            'provider name with invalid utf-8' => [['admin'], "admin\xff", 'admin?'],
            // user-1 exists, so the unique name would be user-10
            'unique name is reserved' => [['user-10'], 'user-1', 'user-11'],
        ];
    }

    /**
     * Test socialLogin with facebook and not existing user
     */
    #[DataProvider('providerGenerateUsername')]
    public function testGenerateUniqueUsername($param, $expected)
    {
        $this->Behavior = $this->getMockBuilder('CakeDC\Users\Model\Behavior\SocialBehavior')
            ->onlyMethods(['randomString', 'updateActive'])
            ->setConstructorArgs([$this->Table])
            ->getMock();

        $result = $this->Behavior->generateUniqueUsername($param);
        $this->assertEquals($expected, $result);
    }

    /**
     * Provider for socialLogin with facebook and not existing user
     */
    public static function providerGenerateUsername(): array
    {
        return [
            ['username', 'username'],
            ['user-1', 'user-10'],
            ['user-5', 'user-50'],

        ];
    }
}
