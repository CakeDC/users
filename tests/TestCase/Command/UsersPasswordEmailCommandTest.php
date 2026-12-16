<?php
declare(strict_types=1);

namespace CakeDC\Users\Test\TestCase\Command;

use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Mailer\Mailer;
use Cake\Mailer\TransportFactory;
use Cake\ORM\TableRegistry;
use Cake\Routing\Router;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\TestCase;
use Cake\TestSuite\TestEmailTransport;

/**
 * CakeDC\Users\Command\UsersPasswordEmailCommand Test Case
 *
 * @uses \CakeDC\Users\Command\UsersPasswordEmailCommand
 */
class UsersPasswordEmailCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;
    use EmailTrait;

    /**
     * @inheritDoc
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
        'plugin.CakeDC/Users.SocialAccounts',
    ];

    /**
     * @var string
     */
    protected string $fullBaseBackup;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->fullBaseBackup = Router::fullBaseUrl();
        Router::fullBaseUrl('http://users.test');
        TransportFactory::drop('default');
        TransportFactory::setConfig('default', ['className' => 'Debug']);
        Mailer::drop('default');
        Mailer::setConfig('default', [
            'transport' => 'default',
            'from' => 'cakedc@example.com',
        ]);
        TestEmailTransport::replaceAllTransports();
    }

    /**
     * @inheritDoc
     */
    public function tearDown(): void
    {
        Mailer::drop('default');
        TransportFactory::drop('default');
        Router::fullBaseUrl($this->fullBaseBackup);
        parent::tearDown();
    }

    /**
     * Test execute method
     *
     * @return void
     * @uses \CakeDC\Users\Command\UsersChangeRoleCommand::execute()
     */
    public function testExecute(): void
    {
        /**
         * @var \CakeDC\Users\Model\Table\UsersTable $UsersTable
         */
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $userIdTarget = '00000000-0000-0000-0000-000000000003';
        $user = $UsersTable->get($userIdTarget);
        $this->assertSame('token-3', $user->token);

        $this->exec('cake_d_c/users.users password_email user-3');
        $this->assertExitSuccess();
        $this->assertOutputRegExp('/^Please ask the user to check the email to continue with password reset process$/');
        //Target must have changed
        $userAfter = $UsersTable->get($userIdTarget);
        $this->assertNotEmpty($userAfter->token);
        $this->assertNotEquals($user->token, $userAfter->token);
        $this->assertNotEmpty($userAfter->token_expires);
        $this->assertNotEquals($user->token_expires, $userAfter->token_expires);

        // The reset password email must actually be sent
        $this->assertMailCount(1);
        $this->assertMailSentTo('user-3@test.com');
        $this->assertMailSubjectContains('Your reset password link');
        $this->assertMailContains('http://users.test/users/reset-password/' . $userAfter->token);
    }

    /**
     * Test execute method
     *
     * @return void
     * @uses \CakeDC\Users\Command\UsersChangeRoleCommand::execute()
     */
    public function testExecuteNoUsername(): void
    {
        /**
         * @var \CakeDC\Users\Model\Table\UsersTable $UsersTable
         */
        $UsersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $userIdTarget = '00000000-0000-0000-0000-000000000003';
        $this->exec('cake_d_c/users.users password_email');
        $this->assertExitError();
        $this->assertErrorContains('Please enter a username or email.');
        //Should not change
        $user = $UsersTable->get($userIdTarget);
        $this->assertSame('token-3', $user->token);
    }

    /**
     * An unknown user is a console error, not an exception.
     *
     * @return void
     */
    public function testExecuteUnknownUser(): void
    {
        $this->exec('cake_d_c/users.users password_email nobody');

        $this->assertExitError();
        $this->assertErrorContains('User not found');
        $this->assertNoMailSent();
    }

    /**
     * A token that can not be saved is a console error and no email is sent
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
        $userId = '00000000-0000-0000-0000-000000000003';

        $this->exec('cake_d_c/users.users password_email user-3');

        $this->assertExitError();
        $this->assertErrorContains('The password token could not be generated. Please try again');
        $this->assertNoMailSent();
        $this->assertSame('token-3', $UsersTable->get($userId)->token);
    }
}
