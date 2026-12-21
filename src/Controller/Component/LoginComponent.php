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

use Authentication\Authenticator\ResultInterface;
use Authentication\Identifier\IdentifierCollection;
use Cake\Controller\Component;
use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use Cake\Http\ServerRequest;
use Cake\Log\Log;
use CakeDC\Auth\Authentication\AuthenticationService;
use CakeDC\Auth\Traits\IsAuthorizedTrait;
use CakeDC\Users\UsersPlugin;
use CakeDC\Users\Utility\UsersUrl;
use Laminas\Diactoros\Uri;

/**
 * LoginFailure component
 */
class LoginComponent extends Component
{
    use IsAuthorizedTrait;

    /**
     * @inheritDoc
     */
    protected array $_defaultConfig = [
        'defaultMessage' => null,
        'messages' => [],
        'targetAuthenticator' => null,
    ];

    /**
     * Gets the request instance.
     *
     * @return \Cake\Http\ServerRequest
     */
    public function getRequest(): ServerRequest
    {
        return $this->getController()->getRequest();
    }

    /**
     * Handle login, if success redirect to 'AuthenticationComponent.loginRedirect' or show error
     *
     * @param bool $errorOnlyPost should handle failure only on post request
     * @param bool $redirectFailure should redirect on failure?
     * @return \Cake\Http\Response|null
     */
    public function handleLogin($errorOnlyPost, $redirectFailure)
    {
        $request = $this->getController()->getRequest();
        $service = $request->getAttribute('authentication');
        if (!$service) {
            throw new \UnexpectedValueException('Authentication service not found in this request');
        }
        $eventBefore = $this->getController()->dispatchEvent(UsersPlugin::EVENT_BEFORE_LOGIN, []);
        if (is_array($eventBefore->getResult())) {
            return $this->getController()->redirect($eventBefore->getResult());
        }

        $result = $service->getResult();
        if ($result->isValid()) {
            $user = $request->getAttribute('identity')->getOriginalData();
            $this->handlePasswordRehash($service, $user, $request);
            $this->updateLastLogin($user);
            $this->addFlashMessage($user);

            return $this->afterIdentifyUser($user);
        }
        if ($request->is('post') || $errorOnlyPost === false) {
            $this->getController()->dispatchEvent(UsersPlugin::EVENT_AFTER_LOGIN_FAILURE, ['result' => $result]);

            return $this->handleFailure($redirectFailure);
        }

        return null;
    }

    /**
     * Handle login failure
     *
     * @param bool $redirect should redirect?
     * @return \Cake\Http\Response|null
     */
    public function handleFailure($redirect = true)
    {
        $controller = $this->getController();
        $request = $controller->getRequest();

        $service = $request->getAttribute('authentication');
        $result = $this->getTargetAuthenticatorResult($service);
        $controller->Flash->error($this->getErrorMessage($result), ['element' => 'default', 'key' => 'auth']);

        if (!$redirect) {
            return null;
        }

        return $controller->redirect(UsersUrl::actionUrl('login'));
    }

    /**
     * Get the target authenticator result for current login action
     *
     * @param \CakeDC\Auth\Authentication\AuthenticationService $service authentication service.
     * @return \Authentication\Authenticator\ResultInterface|null
     */
    public function getTargetAuthenticatorResult(AuthenticationService $service)
    {
        $target = $this->getConfig('targetAuthenticator');
        $failures = $service->getFailures();
        foreach ($failures as $failure) {
            if ($failure->getAuthenticator() instanceof $target) {
                return $failure->getResult();
            }
        }

        return null;
    }

    /**
     * Get the error message for result status
     *
     * @param \Authentication\Authenticator\ResultInterface|null $result Result object;
     * @return string
     */
    public function getErrorMessage(?ResultInterface $result = null)
    {
        $messagesMap = $this->getConfig('messages');

        if ($result === null || !isset($messagesMap[$result->getStatus()])) {
            return $this->getConfig('defaultMessage');
        }

        return $messagesMap[$result->getStatus()];
    }

    /**
     * Determine redirect url after user identified
     *
     * @param array $user user data after identified
     * @return \Cake\Http\Response|null
     */
    protected function afterIdentifyUser($user)
    {
        $event = $this->getController()->dispatchEvent(UsersPlugin::EVENT_AFTER_LOGIN, ['user' => $user]);
        if (is_array($event->getResult())) {
            // in this case we don't checkSafeHost the url as the url params are generated by an event
            return $this->getController()->redirect($event->getResult());
        }

        $queryRedirect = $this->getController()->getRequest()->getQuery('redirect');
        $redirectUrl = $this->getController()->Authentication->getConfig('loginRedirect');
        if (!$this->checkSafeHost($queryRedirect)) {
            $userId = $user['id'] ?? null;
            Log::info(
                "Unsafe redirect `$queryRedirect` ignored, user id `{$userId}` " .
                "redirected to `$redirectUrl` after successful login",
            );
            $queryRedirect = $redirectUrl;
        }
        // even if the host is safe, we need to check if the url is authorized for the given user
        // this check ignores the host
        if ($this->isAuthorized($queryRedirect ?? null)) {
            $redirectUrl = $queryRedirect;
        }

        return $this->getController()->redirect($redirectUrl);
    }

    /**
     * Handle password rehash logic
     *
     * @param \CakeDC\Auth\Authentication\AuthenticationService $service Authentication service
     * @param \CakeDC\Users\Model\Entity\User $user User entity.
     * @param \Cake\Http\ServerRequest $request The http request.
     * @return void
     */
    protected function handlePasswordRehash($service, $user, \Cake\Http\ServerRequest $request)
    {
        // deprecated way to define identifiers
        $identifiersNames = (array)Configure::read('Auth.PasswordRehash.identifiers');
        foreach ($identifiersNames as $identifierName) {
            if (!$service->identifiers()->has($identifierName)) {
                Log::warning("Error saving user id $user->id password after rehashing: identifier $identifierName not found. Check your Auth.PasswordRehash.identifiers configuration.");
                continue;
            }
            /**
             * @var \Authentication\Identifier\AbstractIdentifier|null $checker
             */
            $checker = $service->identifiers()->get($identifierName);
            $this->saveRehashedPassword($checker, $request, $user, $service->getAuthenticationProvider());
        }

        // new way to define identifiers, inside the authenticators
        $authenticatorNames = (array)Configure::read('Auth.PasswordRehash.authenticators');
        if ($authenticatorNames === []) {
            return;
        }

        $authenticationProvider = $service->getAuthenticationProvider();
        if (!$authenticationProvider) {
            return;
        }

        $identifierCollection = $this->getIdentifierCollection($authenticationProvider);
        if ($identifierCollection === null) {
            return;
        }

        $authenticators = $service->authenticators();
        foreach ($authenticatorNames as $authenticatorName => $identifierName) {
            if ($authenticators->has($authenticatorName) && $authenticators->get($authenticatorName) !== $authenticationProvider) {
                continue;
            }

            $identifierKey = $this->resolveIdentifierName($identifierCollection, (string)$identifierName);
            if ($identifierKey === null) {
                Log::warning("Error saving user id $user->id password after rehashing: identifier $identifierName not found for authenticator $authenticatorName. Check your Auth.PasswordRehash.authenticators configuration.");
                continue;
            }

            $checker = $identifierCollection->get($identifierKey);
            $this->saveRehashedPassword($checker, $request, $user, $authenticationProvider);
        }
    }

    /**
     * Get the identifier collection of the authenticator that authenticated the user.
     *
     * Wrapping authenticators like CakeDC\Auth\Authenticator\FormAuthenticator expose the real
     * authenticator via getBaseAuthenticator() and only proxy getIdentifier() through __call().
     * The wrapper is unwrapped explicitly instead of relying on is_callable(), which is true for
     * any method name on a class with __call(). An authenticator that declares getIdentifier()
     * itself is used as is.
     *
     * @param object $authenticator Authenticator that authenticated the user.
     * @return \Authentication\Identifier\IdentifierCollection|null
     */
    protected function getIdentifierCollection(object $authenticator): ?IdentifierCollection
    {
        if (!method_exists($authenticator, 'getIdentifier') && method_exists($authenticator, 'getBaseAuthenticator')) {
            $authenticator = $authenticator->getBaseAuthenticator();
        }
        if (!method_exists($authenticator, 'getIdentifier')) {
            return null;
        }

        $identifier = $authenticator->getIdentifier();

        return $identifier instanceof IdentifierCollection ? $identifier : null;
    }

    /**
     * Find the configured identifier in the collection.
     *
     * An identifier is registered without plugin prefix ('Authentication.Password' is loaded as 'Password'),
     * unless it is declared with another className, then the full name is kept. The names are compared
     * without the plugin prefix when there is no exact match, so both forms are found.
     *
     * @param \Authentication\Identifier\IdentifierCollection $collection Identifier collection.
     * @param string $identifierName Configured identifier name.
     * @return string|null Name of the identifier inside the collection, null if not found.
     */
    protected function resolveIdentifierName(IdentifierCollection $collection, string $identifierName): ?string
    {
        if ($collection->has($identifierName)) {
            return $identifierName;
        }
        [, $alias] = pluginSplit($identifierName);
        foreach ($collection->loaded() as $loadedName) {
            [, $loadedAlias] = pluginSplit($loadedName);
            if ($loadedAlias === $alias) {
                return $loadedName;
            }
        }

        return null;
    }

    /**
     * Get the name of the request field with the password.
     *
     * The authenticator reads the request, so its field name is used. It can be different from the
     * field name of the identifier, which is the one of the users table.
     *
     * @param object|null $authenticator Authenticator that authenticated the user.
     * @param string $default Field name used when the authenticator does not define one.
     * @return string
     */
    protected function getRequestPasswordField(?object $authenticator, string $default): string
    {
        if ($authenticator !== null && method_exists($authenticator, 'getBaseAuthenticator')) {
            $authenticator = $authenticator->getBaseAuthenticator();
        }
        if ($authenticator === null || !method_exists($authenticator, 'getConfig')) {
            return $default;
        }

        return (string)$authenticator->getConfig('fields.password', $default);
    }

    /**
     * @param mixed $checker
     * @param \Cake\Http\ServerRequest $request
     * @param \Cake\Datasource\EntityInterface $user
     * @param object|null $authenticator Authenticator that authenticated the user.
     * @return void
     */
    protected function saveRehashedPassword(
        $checker,
        ServerRequest $request,
        EntityInterface $user,
        ?object $authenticator = null,
    ): void {
        if (!$checker || method_exists($checker, 'needsPasswordRehash') && !$checker->needsPasswordRehash()) {
            return;
        }
        $passwordField = $checker->getConfig('fields.password', 'password');
        $password = $request->getData($this->getRequestPasswordField($authenticator, $passwordField));
        $userId = $user->get('id');
        if (!is_string($password) || $password === '') {
            Log::warning("Password rehash skipped for user id $userId: password not found in request data");

            return;
        }
        $user->set($passwordField, $password);
        $user->setDirty('modified');
        if (!method_exists($this->getController(), 'getUsersTable')) {
            Log::warning("Error saving user id $userId password after rehashing: getUsersTable method not found");

            return;
        }
        if (!$this->getController()->getUsersTable()->save($user)) {
            Log::warning("Error saving user id $userId password after rehashing: " . implode(', ', $user->getErrors()));
        }
    }

    /**
     * Check if there is a host defined in the $queryRedirect and it's in the allowed list of hosts
     *
     * @param string|null $queryRedirect redirect url
     * @return bool
     */
    protected function checkSafeHost(?string $queryRedirect = null): bool
    {
        if ($queryRedirect === null) {
            return true;
        }

        $uri = new Uri($queryRedirect);
        $host = $uri->getHost();
        if (!$host) {
            return true;
        }

        return in_array($host, Configure::read('Users.AllowedRedirectHosts'));
    }

    /**
     * Update last loging date
     *
     * @param \CakeDC\Users\Model\Entity\User $user User entity.
     * @return void
     */
    protected function updateLastLogin($user)
    {
        if (!Configure::read('Users.Login.updateLastLogin', true)) {
            return;
        }
        $field = Configure::read('Users.Login.lastLoginField', 'last_login');
        $now = \Cake\I18n\DateTime::now();
        $user->set($field, $now);
        $this->getController()->getUsersTable()->updateAll(
            [$field => $now->format('Y-m-d H:i:s')],
            ['id' => $user->id],
        );
    }

    /**
     * Add a flash message informing user is logged in
     *
     * @param array $user user data
     * @return void
     */
    protected function addFlashMessage($user)
    {
        if (!Configure::read('Users.Login.flashMessage')) {
            return;
        }

        $this->getController()->Flash->success(__d('cake_d_c/users', 'Welcome, {0}', $user['username']));
    }
}
