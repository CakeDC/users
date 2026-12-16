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

namespace CakeDC\Users\Test\TestCase\Controller;

use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Requests the social account validation url, as the link of the validation email does
 */
class SocialAccountsIntegrationTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array
     */
    protected array $fixtures = [
        'plugin.CakeDC/Users.Users',
        'plugin.CakeDC/Users.SocialAccounts',
    ];

    /**
     * The validation link activates the social account
     *
     * @return void
     */
    public function testValidateAccountFromEmailLink(): void
    {
        $table = TableRegistry::getTableLocator()->get('CakeDC/Users.SocialAccounts');
        $this->assertFalse($table->get('00000000-0000-0000-0000-000000000001')->active);

        $this->get('/accounts/validate/Facebook/reference-1-1234/token-1234');

        $this->assertRedirectContains('/login');
        $this->assertTrue($table->get('00000000-0000-0000-0000-000000000001')->active);
    }
}
