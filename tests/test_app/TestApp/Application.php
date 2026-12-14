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

namespace TestApp;

use Cake\Core\Configure;
use Cake\Http\BaseApplication;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\Mailer\Mailer;
use Cake\Mailer\Transport\DebugTransport;
use Cake\Mailer\TransportFactory;
use Cake\Routing\Middleware\AssetMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use CakeDC\Users\UsersPlugin;

class Application extends BaseApplication
{
    public const EVENT_AFTER_PLUGIN_BOOTSTRAP = 'TestApp.afterPluginBootstrap';

    /**
     * @inheritDoc
     */
    public function bootstrap(): void
    {
        parent::bootstrap();
        if (!TransportFactory::getConfig('default')) {
            TransportFactory::setConfig([
                'default' => [
                    'className' => DebugTransport::class,
                ],
            ]);
        }
        if (!Mailer::getConfig('default')) {
            Mailer::setConfig([
                'default' => [
                    'transport' => 'default',
                    'from' => 'you@localhost',
                ],
            ]);
        }
        $this->addPlugin(UsersPlugin::class);
    }

    /**
     * @inheritDoc
     */
    public function pluginBootstrap(): void
    {
        Configure::write('Users.config', ['users']);
        parent::pluginBootstrap();
        $this->dispatchEvent(static::EVENT_AFTER_PLUGIN_BOOTSTRAP);
    }

    /**
     * Setup the middleware queue your application will use.
     *
     * @param \Cake\Http\MiddlewareQueue $middlewareQueue The middleware queue to setup.
     * @return \Cake\Http\MiddlewareQueue The updated middleware queue.
     */
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue
            ->add(new AssetMiddleware([
                'cacheTime' => Configure::read('Asset.cacheTime'),
            ]))
            ->add(new RoutingMiddleware($this))
            ->add(new BodyParserMiddleware());

        return $middlewareQueue;
    }
}
