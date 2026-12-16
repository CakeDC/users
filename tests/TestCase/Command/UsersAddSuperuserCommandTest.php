<?php
declare(strict_types=1);

namespace CakeDC\Users\Test\TestCase\Command;

use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Model\Table\UsersTable;

/**
 * CakeDC\Users\Command\UsersAddSuperuserCommand Test Case
 *
 * @uses \CakeDC\Users\Command\UsersAddSuperuserCommand
 */
class UsersAddSuperuserCommandTest extends TestCase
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
        $username = 'yeliparra.admin';
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $this->assertFalse($UsersTable->exists(['username' => $username]));
        $this->exec('cake_d_c/users.users add_superuser --username=yeliparra.admin --password=123456 --email=yeli.parra.testing01@testing.com --role=admin-tester');
        $this->out->messages();
        $this->assertOutputRegExp('/Superuser added:/');
        $this->assertOutputRegExp('/Username: yeliparra.admin/');
        $this->assertOutputRegExp('/Email: yeli.parra.testing01@testing.com/');
        $this->assertOutputRegExp('/Role: admin-tester/');
        $this->assertOutputRegExp('/Password: 123456$/');
        /**
         * @var \CakeDC\Users\Model\Entity\User $user
         */
        $user = $UsersTable->find()->where(['username' => $username])->firstOrFail();
        $this->assertSame('yeli.parra.testing01@testing.com', $user->email);
        $this->assertSame('admin-tester', $user->role);
        $this->assertTrue($user->is_superuser);
        //Correct password?
        $passwordHasher = $user->getPasswordHasher();
        $this->assertTrue($passwordHasher->check('123456', $user->get('password')));
    }

    /**
     * Test execute method
     *
     * @return void
     * @uses \CakeDC\Users\Command\UsersAddUserCommand::execute()
     */
    public function testExecuteWithNoParams(): void
    {
        $this->exec('cake_d_c/users.users add_superuser');
        $this->assertOutputRegExp('/^Superuser added:/');
        $this->assertOutputRegExp('/Username: superadmin/');
        $this->assertOutputRegExp('/Email: superadmin@example.com/');
        $this->assertOutputRegExp('/Role: ' . UsersTable::ROLE_ADMIN . '/');
        $this->assertOutputRegExp('/Password: [a-z0-9]{32}$/');
    }

    /**
     * Extra fields passed with --data are saved
     *
     * @return void
     */
    public function testExecuteWithData(): void
    {
        $this->exec('cake_d_c/users.users add_superuser --username=data.admin --data first_name=John --data last_name=Doe');
        $this->assertExitSuccess();
        $this->assertOutputRegExp('/^Superuser added:/');
        /**
         * @var \CakeDC\Users\Model\Entity\User $user
         */
        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')
            ->find()
            ->where(['username' => 'data.admin'])
            ->firstOrFail();
        $this->assertSame('John', $user->first_name);
        $this->assertSame('Doe', $user->last_name);
        $this->assertTrue($user->is_superuser);
        $this->assertSame(UsersTable::ROLE_ADMIN, $user->role);
    }

    /**
     * Fields managed by the command cannot be set with --data
     *
     * @return void
     */
    public function testExecuteWithReservedDataField(): void
    {
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_superuser --data role=admin');
        $this->assertExitError();
        $this->assertErrorContains('Field "role" cannot be set with --data');
        $this->assertSame($count, $UsersTable->find()->count());
    }

    /**
     * A superuser that can not be saved ends with an error code
     *
     * @return void
     */
    public function testExecuteSaveFails(): void
    {
        // The command loads the table with the "Users" alias
        TableRegistry::getTableLocator()
            ->get('Users', ['className' => 'CakeDC/Users.Users'])
            ->rulesChecker()
            ->add(fn() => false, 'alwaysFails');
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $count = $UsersTable->find()->count();

        $this->exec('cake_d_c/users.users add_superuser --username=data.admin');

        $this->assertExitError();
        $this->assertOutputContains('User could not be added:');
        $this->assertSame($count, $UsersTable->find()->count());
    }
}
