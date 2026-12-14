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

use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class ProfileTraitIntegrationTest extends TestCase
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
     * Test login action with post request
     *
     * @return void
     */
    public function testProfile()
    {
        $user = TableRegistry::getTableLocator()
            ->get('CakeDC/Users.Users')
            ->get('00000000-0000-0000-0000-000000000001');

        $this->session(['Auth' => $user]);
        $this->get('/profile');
        $this->assertResponseOk();
        $this->assertResponseContains('<a href="/users/change-password">Change Password</a>');
        $this->assertResponseContains('<span class="full_name">first1 last1</span>');
        $this->assertResponseContains('user-1');
        $this->assertResponseContains('user-1@test.com');
        $this->assertResponseContains('Connected with Facebook');
        $this->assertResponseNotContains('Connect with Facebook');
        $this->assertResponseNotContains('/link-social/facebook');
        $this->assertResponseContains('Connected with Twitter');
        $this->assertResponseNotContains('Connect with Twitter');
        $this->assertResponseNotContains('/link-social/twitter');
        $this->assertResponseContains('<a href="/link-social/google" class="btn btn-social btn-google"><span class="fa fa-google"></span> Connect with Google</a>');
        $this->assertResponseNotContains('Connected with Google');
        $this->assertResponseContains('Social Accounts');
        $this->assertResponseContains('<td>Facebook</td>');
        $this->assertResponseContains('<td>Twitter</td>');
        $this->assertResponseNotContains('<td>Google</td>');
        $this->assertResponseNotContains('/link-social/amazon');
        $this->assertResponseNotContains('<td>Amazon</td>');
        $this->assertResponseContains('<span class="welcome">Welcome, <a href="/profile">first1</a></span>');

        $this->get('/users/change-password');
        $this->assertResponseOk();

        $this->enableSecurityToken();
        $this->post('/users/change-password', [
            'password' => '98765432102',
            'password_confirm' => '98765432102',
        ]);
        $this->assertRedirect(BASE_TEST_PATH . '/profile');
        $this->assertFlashMessage('Password has been changed successfully');
    }

    /**
     * The full name is escaped on the profile page.
     *
     * CakePHP 6: requesting /profile/<id> hits a pre-existing mixed
     * $id/ControllerFactory issue on this branch, so this exercises the same
     * template sink with the logged-in user. The cross-user path is covered
     * when the 18.x routing integration is fixed.
     *
     * @return void
     */
    public function testProfileEscapesFullName()
    {
        $usersTable = TableRegistry::getTableLocator()->get('CakeDC/Users.Users');
        $user = $usersTable->get('00000000-0000-0000-0000-000000000001');
        $user->first_name = '<b id="marker">first</b>';
        $user->last_name = 'last & <i>2</i>';
        $usersTable->saveOrFail($user);

        $this->session(['Auth' => $user]);
        $this->get('/profile');
        $this->assertResponseOk();
        $this->assertResponseContains(
            '<span class="full_name">&lt;b id=&quot;marker&quot;&gt;first&lt;/b&gt; last &amp; &lt;i&gt;2&lt;/i&gt;</span>',
        );
        $this->assertResponseNotContains('<b id="marker">');
    }

    /**
     * Test only web links of the social accounts are printed, the url may come from the user
     *
     * @return void
     */
    public function testProfileSocialAccountLinks()
    {
        $accountsTable = TableRegistry::getTableLocator()->get('CakeDC/Users.SocialAccounts');
        $userId = '00000000-0000-0000-0000-000000000001';
        $accounts = $accountsTable->find()->where(['user_id' => $userId])->orderBy('id')->all()->toList();
        $this->assertGreaterThanOrEqual(2, count($accounts));
        $accountsTable->updateAll(
            ['link' => 'javascript:alert(1)', 'username' => 'script-link'],
            ['id' => $accounts[0]->id],
        );
        $accountsTable->updateAll(
            ['link' => 'https://example.com/me', 'username' => 'Tom & <b>Co</b>'],
            ['id' => $accounts[1]->id],
        );

        $user = TableRegistry::getTableLocator()->get('CakeDC/Users.Users')->get($userId);
        $this->session(['Auth' => $user]);
        $this->get('/profile');
        $this->assertResponseOk();
        $this->assertResponseNotContains('javascript:alert');
        $this->assertResponseContains(
            '<a href="https://example.com/me" target="_blank">Tom &amp; &lt;b&gt;Co&lt;/b&gt;</a>',
        );
    }
}
