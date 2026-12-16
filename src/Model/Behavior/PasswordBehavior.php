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

namespace CakeDC\Users\Model\Behavior;

use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Mailer\MailerAwareTrait;
use CakeDC\Users\Exception\UserAlreadyActiveException;
use CakeDC\Users\Exception\UserNotActiveException;
use CakeDC\Users\Exception\UserNotFoundException;
use CakeDC\Users\Exception\WrongPasswordException;
use InvalidArgumentException;

/**
 * Covers the password management features
 */
class PasswordBehavior extends BaseTokenBehavior
{
    use MailerAwareTrait;

    /**
     * Resets user token
     *
     * @param string|null $reference User username or email
     * @param array $options checkActive, sendEmail, expiration
     * @return \Cake\Datasource\EntityInterface|null
     * @throws \InvalidArgumentException
     * @throws \CakeDC\Users\Exception\UserNotFoundException
     * @throws \CakeDC\Users\Exception\UserAlreadyActiveException
     */
    public function resetToken(?string $reference = null, array $options = []): ?EntityInterface
    {
        if (empty($reference)) {
            throw new InvalidArgumentException(__d('cake_d_c/users', 'Reference cannot be null'));
        }

        $expiration = $options['expiration'] ?? null;
        if (empty($expiration)) {
            throw new InvalidArgumentException(__d('cake_d_c/users', 'Token expiration cannot be empty'));
        }

        /** @var \CakeDC\Users\Model\Entity\User|null $user */
        $user = $this->getUser($reference);
        if (empty($user) || empty($user->id)) {
            throw new UserNotFoundException(__d('cake_d_c/users', 'User not found'));
        }

        if ($options['checkActive'] ?? false) {
            if ($user->active) {
                throw new UserAlreadyActiveException(__d('cake_d_c/users', 'User account already validated'));
            }
            $user->active = false;
            $user->activation_date = null;
        }
        if (($options['ensureActive'] ?? false) && !$user['active']) {
            throw new UserNotActiveException(__d('cake_d_c/users', 'User not active'));
        }

        $user->updateToken($expiration);
        $saveResult = $this->table->save($user);
        if ($saveResult === false) {
            return null;
        }
        if ($options['sendEmail'] ?? false) {
            $emailOptions = [];
            if (isset($options['linkGenerator']) && is_callable($options['linkGenerator'])) {
                $emailOptions['linkGenerator'] = $options['linkGenerator'];
            }
            switch ($options['type'] ?? null) {
                case 'email':
                    $this->sendValidationEmail($user, $emailOptions);
                    break;
                case 'password':
                    $this->sendResetPasswordEmail($user, $emailOptions);
                    break;
            }
        }

        return $saveResult;
    }

    /**
     * Send the reset password related email link
     *
     * @param \Cake\Datasource\EntityInterface $user user
     * @param array $options Options.
     * @return void
     */
    protected function sendResetPasswordEmail(EntityInterface $user, array $options = []): void
    {
        $this
            ->getMailer(Configure::read('Users.Email.mailerClass') ?: 'CakeDC/Users.Users')
            ->send('resetPassword', [$user, $options]);
    }

    /**
     * Wrapper for mailer
     *
     * @param \Cake\Datasource\EntityInterface $user user
     * @param array $options Options.
     * @return void
     */
    protected function sendValidationEmail(EntityInterface $user, array $options = []): void
    {
        $mailer = Configure::read('Users.Email.mailerClass') ?: 'CakeDC/Users.Users';
        $this
            ->getMailer($mailer)
            ->send('validation', [$user, $options]);
    }

    /**
     * Get the user by email or username
     *
     * @param string $reference reference could be either an email or username
     * @return \Cake\Datasource\EntityInterface|null
     */
    protected function getUser(string $reference): ?EntityInterface
    {
        $findWith = (array)Configure::read('Users.PasswordReset.findWith', ['username', 'email']);
        $schema = $this->table->getSchema();
        $orConditions = [];

        foreach ($findWith as $field) {
            if ($schema->hasColumn($field)) {
                $orConditions[$field] = $reference;
            }
        }

        if (empty($orConditions)) {
            return null;
        }

        return $this->table->find()
            ->where(['OR' => $orConditions])
            ->first();
    }

    /**
     * Change password method
     *
     * @param \CakeDC\Users\Model\Entity\User $user user data.
     * @throws \CakeDC\Users\Exception\WrongPasswordException
     * @return mixed
     */
    public function changePassword(EntityInterface $user): mixed
    {
        try {
            $currentUser = $this->table->get($user->id, contain: []);
        } catch (RecordNotFoundException $e) {
            throw new UserNotFoundException(__d('cake_d_c/users', 'User not found'));
        }

        if (!empty($user->current_password)) {
            if (!$user->checkPassword((string)$user->current_password, $currentUser->get('password'))) {
                throw new WrongPasswordException(__d('cake_d_c/users', 'The current password does not match'));
            }
            if ($user->current_password === $user->password_confirm) {
                throw new WrongPasswordException(__d(
                    'cake_d_c/users',
                    'You cannot use the current password as the new one',
                ));
            }
        }
        $user = $this->table->save($user);
        if (!empty($user)) {
            $user = $this->removeValidationToken($user);
        }

        return $user;
    }
}
