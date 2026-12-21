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

namespace CakeDC\Users\Test\TestCase\Shell;

use Cake\Mailer\Mailer;
use Cake\Mailer\TransportFactory;
use Cake\ORM\TableRegistry;
use Cake\Routing\Router;
use Cake\TestSuite\ConsoleIntegrationTestTrait;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\TestCase;
use Cake\TestSuite\TestEmailTransport;

class UsersShellPasswordEmailTest extends TestCase
{
    use ConsoleIntegrationTestTrait;
    use EmailTrait;

    /**
     * @var array
     */
    public $fixtures = [
        'plugin.CakeDC/Users.Users',
        'plugin.CakeDC/Users.SocialAccounts',
    ];

    /**
     * @var string
     */
    protected $fullBaseBackup;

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
        Mailer::setConfig('default', ['transport' => 'default', 'from' => 'cakedc@example.com']);
        TestEmailTransport::replaceAllTransports();
        $this->useCommandRunner();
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
     * The command must send the reset password email, not only create the token
     *
     * @return void
     */
    public function testPasswordEmailIsSent()
    {
        $this->exec('cake_d_c/users.users password_email user-3');

        $this->assertExitSuccess();
        $this->assertOutputContains('Please ask the user to check the email');
        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')
            ->get('00000000-0000-0000-0000-000000000003');
        $this->assertMailCount(1);
        $this->assertMailSentTo('user-3@test.com');
        $this->assertMailSubjectContains('Your reset password link');
        $this->assertMailContains($user->token);
    }
}
