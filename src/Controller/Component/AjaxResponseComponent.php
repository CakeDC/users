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

namespace CakeDC\Users\Controller\Component;

use Cake\Controller\Component;
use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use CakeDC\Users\UsersPlugin;
use CakeDC\Users\Utility\AjaxFlash;

/**
 * Adds render-time JSON and HTMX behavior to the Users plugin controllers.
 *
 * Loaded only when `Users.Ajax.enabled` is true (see AppController::initialize()),
 * so it never runs for installations that have not opted in.
 */
class AjaxResponseComponent extends Component
{
    /**
     * Id of the element the plugin forms are swapped into.
     *
     * @var string
     */
    protected const CONTAINER_ID = 'ajax-login-container';

    /**
     * Set in afterLoginFailure() so beforeRender() can render a 401 auth-error body.
     *
     * @var bool
     */
    protected bool $loginFailed = false;

    /**
     * @inheritDoc
     */
    public function implementedEvents(): array
    {
        return [
            'Controller.beforeRender' => 'beforeRender',
            UsersPlugin::EVENT_AFTER_LOGIN_FAILURE => 'afterLoginFailure',
        ];
    }

    /**
     * Are the plugin forms submitted with HTMX? Applications using only JSON can disable it.
     *
     * @return bool
     */
    protected function isHtmxEnabled(): bool
    {
        return Configure::read('Users.Ajax.htmx') !== false;
    }

    /**
     * Does the current request expect an HTML fragment?
     *
     * HTMX also sends `HX-Request` for boosted navigation and when it restores a page
     * missing from its history cache, but both need the full page.
     *
     * @return bool
     */
    protected function isHtmx(): bool
    {
        $request = $this->getController()->getRequest();

        return $this->isHtmxEnabled()
            && $request->hasHeader('HX-Request')
            && !$request->hasHeader('HX-Boosted')
            && !$request->hasHeader('HX-History-Restore-Request');
    }

    /**
     * Is the response swapped into the container the page already has?
     *
     * @return bool
     */
    protected function isContainerSwap(): bool
    {
        return $this->isHtmx()
            && $this->getController()->getRequest()->getHeaderLine('HX-Target') === self::CONTAINER_ID;
    }

    /**
     * Does the current request negotiate JSON?
     *
     * @return bool
     */
    protected function isJson(): bool
    {
        return $this->getController()->getRequest()->is('json');
    }

    /**
     * Flag a JSON login failure so beforeRender() can shape a 401 response.
     * (HTMX login failures re-render the form fragment, so they are not flagged here.)
     *
     * @param \Cake\Event\EventInterface $event The afterLoginFailure event.
     * @return void
     */
    public function afterLoginFailure(EventInterface $event): void
    {
        if (!$this->isJson()) {
            return;
        }
        $this->loginFailed = true;
        $controller = $this->getController();
        $controller->setResponse($controller->getResponse()->withStatus(401));
    }

    /**
     * Apply HTMX layout / JSON view negotiation just before rendering.
     *
     * @param \Cake\Event\EventInterface $event The beforeRender event.
     * @return void
     */
    public function beforeRender(EventInterface $event): void
    {
        $controller = $this->getController();
        // `ajaxEnabled` makes the plugin's forms HTMX-enhanced. `ajaxFragment` is true when the response is
        // swapped *into* the #ajax-login-container of the page, so it omits it. A full
        // page, or a form loaded into any other target (a modal), must bring its own.
        $controller->set('ajaxEnabled', $this->isHtmxEnabled());
        $controller->set('ajaxFragment', $this->isContainerSwap());

        if ($this->isHtmx()) {
            $controller->viewBuilder()->setLayout('ajax');

            return;
        }

        if ($this->isJson()) {
            $this->renderJson($controller);
        }
    }

    /**
     * Switch the view to JSON and assemble the response envelope.
     *
     * @param \Cake\Controller\Controller $controller The controller being rendered.
     * @return void
     */
    protected function renderJson(Controller $controller): void
    {
        $builder = $controller->viewBuilder();
        $builder->setClassName('Json');

        $flash = AjaxFlash::consume($controller->getRequest()->getSession());
        $controller->set('flash', $flash);

        if ($this->loginFailed) {
            $controller->set('success', false);
            $controller->set('error', $flash['message'] ?? __d('cake_d_c/users', 'Authentication failed'));
            $builder->setOption('serialize', ['success', 'error', 'flash']);

            return;
        }

        $errorEntity = $this->findEntityWithErrors($builder->getVars());
        if ($errorEntity !== null) {
            $controller->set('success', false);
            $controller->set('errors', $errorEntity->getErrors());
            $controller->setResponse($controller->getResponse()->withStatus(422));
            $builder->setOption('serialize', ['success', 'errors', 'flash']);

            return;
        }

        // The action failed without validation errors (wrong current password, invalid
        // reCaptcha...). Only for writes, a GET may find an error left by another page.
        if (($flash['type'] ?? null) === 'error' && !$controller->getRequest()->is(['get', 'head'])) {
            $controller->set('success', false);
            $controller->set('error', $flash['message']);
            $controller->setResponse($controller->getResponse()->withStatus(422));
            $builder->setOption('serialize', ['success', 'error', 'flash']);

            return;
        }

        $user = $builder->getVar('user');
        if ($user instanceof EntityInterface) {
            $controller->set('user', $this->extractUser($user));
        }
        $controller->set('success', true);
        $existing = (array)$builder->getOption('serialize');
        $builder->setOption('serialize', array_values(array_unique(array_merge($existing, ['success', 'flash']))));
    }

    /**
     * Get the user fields that can be returned in a JSON response.
     *
     * @param \Cake\Datasource\EntityInterface $user The user set by the action.
     * @return array<string, mixed>
     */
    protected function extractUser(EntityInterface $user): array
    {
        $fields = (array)Configure::read('Users.Ajax.userFields');

        return $user->extract(array_values(array_diff($fields, $user->getHidden())));
    }

    /**
     * Find the first view var that is an entity carrying validation errors.
     *
     * Keyed off "has errors" rather than a fixed var name so any action's entity
     * (register's `user`, a profile form, etc.) drives the 422 response.
     *
     * @param array $vars The view vars set on the controller.
     * @return \Cake\Datasource\EntityInterface|null The entity with errors, or null.
     */
    protected function findEntityWithErrors(array $vars): ?EntityInterface
    {
        foreach ($vars as $value) {
            if ($value instanceof EntityInterface && $value->hasErrors()) {
                return $value;
            }
        }

        return null;
    }
}
