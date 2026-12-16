<?php
declare(strict_types=1);

namespace CakeDC\Users\Test\TestCase\Command;

use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Core\Configure;
use Cake\Event\EventManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Model\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * CakeDC\Users\Command\UsersAddUserCommand Test Case
 *
 * @uses \CakeDC\Users\Command\UsersAddUserCommand
 */
class UsersAddUserCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;

    /**
     * @inheritDoc
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
        'plugin.CakeDC/Users.SocialAccounts',
    ];

    /**
     * Test execute method
     *
     * @return void
     * @uses \CakeDC\Users\Command\UsersAddUserCommand::execute()
     */
    public function testExecuteWithArgs(): void
    {
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $this->assertFalse($UsersTable->exists(['username' => 'yeliparra']));
        $this->exec('cake_d_c/users.users add_user --username=yeliparra --password=123 --email=yeli.parra@test.com --role=tester');
        $this->assertOutputRegExp('/^User added:/');
        $this->assertOutputRegExp('/Username: yeliparra/');
        $this->assertOutputRegExp('/Email: yeli.parra@test.com/');
        $this->assertOutputRegExp('/Role: tester/');
        $this->assertOutputRegExp('/Password: 123$/');
        /**
         * @var \CakeDC\Users\Model\Entity\User $user
         */
        $user = $UsersTable->find()->where(['username' => 'yeliparra'])->firstOrFail();
        $this->assertSame('yeli.parra@test.com', $user->email);
        $this->assertSame('tester', $user->role);
        $this->assertFalse($user->is_superuser);
        //Correct password?
        $passwordHasher = $user->getPasswordHasher();
        $this->assertTrue($passwordHasher->check('123', $user->get('password')));
    }

    /**
     * Test execute method
     *
     * @return void
     * @uses \CakeDC\Users\Command\UsersAddUserCommand::execute()
     */
    public function testExecuteWithNoParams(): void
    {
        $this->exec('cake_d_c/users.users add_user');
        $username = '(aayla|admiral|anakin|chewbacca|darthvader|hansolo|luke|obiwan|leia|r2d2)';
        $this->assertOutputRegExp('/^User added:/');
        $this->assertOutputRegExp('/Username: ' . $username . '/');
        $this->assertOutputRegExp('/Email: ' . $username . '@example.com/');
        $this->assertOutputRegExp('/Role: user/');
        $this->assertOutputRegExp('/Password: [a-z0-9]{32}$/');
    }

    /**
     * Test execute method
     *
     * @return void
     */
    public function testExecuteCustomDefaultRole()
    {
        EventManager::instance()->on('Console.buildCommands', function () {
            Configure::write('Users.Registration.defaultRole', 'emperor');
        });
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $username = 'custom.user';
        $this->assertFalse($UsersTable->exists(['username' => $username]));

        $this->exec('cake_d_c/users.users add_user --username=custom.user --password=12345 --email=custom+user@example.com');
        $this->assertOutputRegExp('/^User added:/');
        $this->assertOutputRegExp('/Username: custom.user/');
        $this->assertOutputRegExp('/Email: custom\+user@example.com/');
        $this->assertOutputRegExp('/Role: emperor/');
        $this->assertOutputRegExp('/Password: 12345$/');

        /**
         * @var \CakeDC\Users\Model\Entity\User $user
         */
        $user = $UsersTable->find()->where(['username' => $username])->firstOrFail();
        $this->assertSame('custom+user@example.com', $user->email);
        $this->assertSame('emperor', $user->role);
        $this->assertFalse($user->is_superuser);
        //Correct password?
        $passwordHasher = $user->getPasswordHasher();
        $this->assertTrue($passwordHasher->check('12345', $user->get('password')));
    }

    /**
     * Test execute method
     *
     * @return void
     */
    public function testExecuteDefaultRole()
    {
        EventManager::instance()->on('Console.buildCommands', function () {
            Configure::write('Users.Registration.defaultRole', false);
        });
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $username = 'custom.user';
        $this->assertFalse($UsersTable->exists(['username' => $username]));

        $this->exec('cake_d_c/users.users add_user --username=custom.user --password=12345 --email=custom+user@example.com');
        $this->assertOutputRegExp('/^User added:/');
        $this->assertOutputRegExp('/Username: custom.user/');
        $this->assertOutputRegExp('/Email: custom\+user@example.com/');
        $this->assertOutputRegExp('/Role: user/');
        $this->assertOutputRegExp('/Password: 12345$/');

        /**
         * @var \CakeDC\Users\Model\Entity\User $user
         */
        $user = $UsersTable->find()->where(['username' => $username])->firstOrFail();
        $this->assertSame('custom+user@example.com', $user->email);
        $this->assertSame('user', $user->role);
        $this->assertFalse($user->is_superuser);
        //Correct password?
        $passwordHasher = $user->getPasswordHasher();
        $this->assertTrue($passwordHasher->check('12345', $user->get('password')));
    }

    /**
     * Extra fields passed with --data are saved
     *
     * @return void
     */
    public function testExecuteWithData(): void
    {
        $this->exec('cake_d_c/users.users add_user --username=data.user --data first_name=John --data last_name=Doe');
        $this->assertExitSuccess();
        $this->assertOutputRegExp('/^User added:/');
        /**
         * @var \CakeDC\Users\Model\Entity\User $user
         */
        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')
            ->find()
            ->where(['username' => 'data.user'])
            ->firstOrFail();
        $this->assertSame('John', $user->first_name);
        $this->assertSame('Doe', $user->last_name);
    }

    /**
     * Only the first "=" splits field and value, and the value can be empty
     *
     * @return void
     */
    public function testExecuteWithDataEqualsSignAndEmptyValue(): void
    {
        $this->exec('cake_d_c/users.users add_user --username=data.user --data first_name=a=b= --data last_name=');
        $this->assertExitSuccess();
        /**
         * @var \CakeDC\Users\Model\Entity\User $user
         */
        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')
            ->find()
            ->where(['username' => 'data.user'])
            ->firstOrFail();
        $this->assertSame('a=b=', $user->first_name);
        $this->assertSame('', (string)$user->last_name);
    }

    /**
     * Entries without "=" or without field name abort the command
     *
     * @param string $entry --data value
     * @return void
     */
    #[DataProvider('invalidDataProvider')]
    public function testExecuteWithInvalidData(string $entry): void
    {
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_user --username=data.user --data ' . $entry);
        $this->assertExitError();
        $this->assertErrorContains('Invalid --data value "' . $entry . '", use field=value');
        $this->assertSame($count, $UsersTable->find()->count());
    }

    /**
     * @return array
     */
    public static function invalidDataProvider(): array
    {
        return [
            'no equals sign' => ['foo'],
            'empty field name' => ['=foo'],
        ];
    }

    /**
     * Fields managed by the command cannot be set with --data
     *
     * @param string $field field name
     * @return void
     */
    #[DataProvider('reservedFieldProvider')]
    public function testExecuteWithReservedDataField(string $field): void
    {
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_user --username=data.user --data ' . $field . '=admin');
        $this->assertExitError();
        $this->assertErrorContains('Field "' . $field . '" cannot be set with --data');
        $this->assertSame($count, $UsersTable->find()->count());
    }

    /**
     * @return array
     */
    public static function reservedFieldProvider(): array
    {
        $fields = [
            'id', 'username', 'email', 'password', 'role', 'is_superuser', 'active',
            'api_token', 'token', 'token_expires', 'secret', 'secret_verified', 'activation_date',
            'tos_date', 'login_token', 'login_token_date', 'additional_data', 'lockout_time',
            'last_login', 'token_send_requested',
        ];

        return array_combine($fields, array_map(fn(string $field): array => [$field], $fields));
    }

    /**
     * Fields that are not columns of the users table abort the command
     *
     * @param string $field field name
     * @return void
     */
    #[DataProvider('unknownFieldProvider')]
    public function testExecuteWithUnknownDataField(string $field): void
    {
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_user --username=data.user --data ' . $field . '=John');
        $this->assertExitError();
        $this->assertErrorContains('Unknown field "' . $field . '" in --data');
        $this->assertSame($count, $UsersTable->find()->count());
    }

    /**
     * @return array
     */
    public static function unknownFieldProvider(): array
    {
        return [
            'typo' => ['frist_name'],
            'wrong case' => ['Role'],
            'association' => ['social_accounts'],
            'numeric name' => ['1'],
        ];
    }

    /**
     * A value that fails the validation of the users table is reported and the user is not saved
     *
     * @return void
     */
    public function testExecuteWithDataFailingValidation(): void
    {
        // The command loads the table with the "Users" alias
        TableRegistry::getTableLocator()
            ->get('Users', ['className' => 'CakeDC/Users.Users'])
            ->getValidator()
            ->maxLength('first_name', 3);
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_user --username=data.user --data first_name=John');
        $this->assertExitError();
        $this->assertOutputContains('User could not be added:');
        $this->assertOutputContains('Field: first_name Error:');
        $this->assertSame($count, $UsersTable->find()->count());
    }

    /**
     * A JSON column of the application would store the value as a JSON string, so it aborts the command
     *
     * @return void
     */
    public function testExecuteWithJsonDataField(): void
    {
        // The command loads the table with the "Users" alias
        TableRegistry::getTableLocator()
            ->get('Users', ['className' => 'CakeDC/Users.Users'])
            ->getSchema()
            ->setColumnType('first_name', 'json');
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_user --username=data.user --data first_name={"a":1}');
        $this->assertExitError();
        $this->assertErrorContains('Field "first_name" is a JSON column and cannot be set with --data');
        $this->assertSame($count, $UsersTable->find()->count());
    }

    /**
     * Fields that are not accessible in the user entity abort the command
     *
     * @return void
     */
    public function testExecuteWithInaccessibleDataField(): void
    {
        $entity = new class extends User {
            protected array $patchable = ['*' => true, 'first_name' => false];
        };
        // The command loads the table with the "Users" alias
        TableRegistry::getTableLocator()
            ->get('Users', ['className' => 'CakeDC/Users.Users'])
            ->setEntityClass($entity::class);
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_user --username=data.user --data last_name=Doe --data first_name=John');
        $this->assertExitError();
        $this->assertErrorContains('Field "first_name" is not accessible in the user entity');
        $this->assertSame($count, $UsersTable->find()->count());
    }
}
