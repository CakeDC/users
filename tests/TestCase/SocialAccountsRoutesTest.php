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

namespace CakeDC\Users\Test\TestCase;

use Cake\Http\ServerRequest;
use Cake\Routing\Exception\MissingRouteException;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use CakeDC\Users\UsersPlugin;

/**
 * Tests the plugin routes for social accounts, without any application fallback routes
 */
class SocialAccountsRoutesTest extends TestCase
{
    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        Router::reload();
        $plugin = new UsersPlugin(['path' => ROOT . DS]);
        $plugin->routes(Router::createRouteBuilder('/'));
    }

    /**
     * @return array
     */
    public static function dataProviderRoutes(): array
    {
        return [
            'validate account' => [
                'validateAccount',
                ['Facebook', 'reference-1-1234', 'token-1234'],
                '/accounts/validate/Facebook/reference-1-1234/token-1234',
            ],
        ];
    }

    /**
     * Social account urls can be generated and point to existing controller actions
     *
     * @param string $action Controller action
     * @param array $pass Passed arguments
     * @param string $url Expected url
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderRoutes')]
    public function testRoute(string $action, array $pass, string $url): void
    {
        $route = [
            'prefix' => false,
            'plugin' => 'CakeDC/Users',
            'controller' => 'SocialAccounts',
            'action' => $action,
        ];
        $this->assertSame($url, Router::url($route + $pass));

        $params = Router::parseRequest(new ServerRequest(['url' => $url]));
        $this->assertSame('CakeDC/Users', $params['plugin']);
        $this->assertSame('SocialAccounts', $params['controller']);
        $this->assertSame($action, $params['action']);
        $this->assertSame($pass, $params['pass']);
    }

    /**
     * resendValidation sends an email without authentication or throttling, so the plugin does not route it
     *
     * @return void
     */
    public function testResendValidationIsNotRouted(): void
    {
        $this->expectException(MissingRouteException::class);

        Router::parseRequest(new ServerRequest(['url' => '/social-accounts/resendValidation/Facebook/reference-1-1234']));
    }
}
