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

use Cake\Event\EventInterface;
use Cake\Event\EventManager;
use Cake\Mailer\AbstractTransport;
use Cake\Mailer\Message;
use Cake\Mailer\TransportFactory;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * The password reset and resend validation forms must answer the same when they
 * fail for an existing account, a different answer would tell that it exists
 */
class AccountEnumerationIntegrationTest extends TestCase
{
    use IntegrationTestTrait;

    protected const MESSAGE = 'If the account is valid, the system will send an instructional email to the address on record.';

    /**
     * Fixtures
     *
     * @var array
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
    ];

    public static function forms(): array
    {
        return [
            // url, an account that gets an email from that form
            'password reset' => ['/users/request-reset-password', 'user-4'],
            'resend validation' => ['/users/resend-token-validation', 'user-3'],
        ];
    }

    #[DataProvider('forms')]
    public function testEmailSent(string $url, string $username): void
    {
        $this->submit($url, $username);
        $this->assertNeutralAnswer();
    }

    #[DataProvider('forms')]
    public function testEmailCannotBeSent(string $url, string $username): void
    {
        $transport = new class extends AbstractTransport {
            public function send(Message $message): array
            {
                throw new RuntimeException('SMTP is down');
            }
        };
        $config = TransportFactory::getConfig('default');
        TransportFactory::drop('default');
        TransportFactory::setConfig('default', $transport);
        try {
            $this->submit($url, $username);
        } finally {
            TransportFactory::drop('default');
            TransportFactory::setConfig('default', $config);
        }
        $this->assertNeutralAnswer();
    }

    #[DataProvider('forms')]
    public function testAccountWithoutEmail(string $url, string $username): void
    {
        TableRegistry::getTableLocator()->get('CakeDC/Users.Users')
            ->updateAll(['email' => null], ['username' => $username]);
        $this->submit($url, $username);
        $this->assertNeutralAnswer();
    }

    #[DataProvider('forms')]
    public function testAccountCannotBeSaved(string $url, string $username): void
    {
        $listener = function (EventInterface $event): void {
            $event->setResult(false);
            $event->stopPropagation();
        };
        EventManager::instance()->on('Model.beforeSave', $listener);
        try {
            $this->submit($url, $username);
        } finally {
            EventManager::instance()->off('Model.beforeSave', $listener);
        }
        $this->assertNeutralAnswer();
    }

    #[DataProvider('forms')]
    public function testEmptyReference(string $url, string $username): void
    {
        $this->submit($url, '');
        $this->assertResponseOk();
        $this->assertNoRedirect();
        $this->assertFlashElement('flash/error');
    }

    protected function submit(string $url, string $reference): void
    {
        $this->enableRetainFlashMessages();
        $this->enableSecurityToken();
        $this->post($url, ['reference' => $reference]);
    }

    protected function assertNeutralAnswer(): void
    {
        $this->assertRedirect(BASE_TEST_PATH . '/login');
        $this->assertFlashMessage(static::MESSAGE);
        $this->assertFlashElement('flash/success');
    }
}
