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

namespace CakeDC\Users\Model\Entity;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Core\Configure;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\Utility\Security;

/**
 * User Entity.
 *
 * @property string $id
 * @property string $email
 * @property string $role
 * @property string $username
 * @property string $first_name
 * @property string $last_name
 * @property bool $is_superuser
 * @property \Cake\I18n\Time|\Cake\I18n\DateTime $token_expires
 * @property string $token
 * @property string $api_token
 * @property array|string $additional_data
 * @property \CakeDC\Users\Model\Entity\SocialAccount[] $social_accounts
 * @property string $password
 * @property string $password_confirm
 * @property string $login_token
 * @property \Cake\I18n\DateTime $login_token_date
 * @property \Cake\I18n\DateTime $lockout_time
 * @property bool $active
 * @property \Cake\I18n\DateTime|null $activation_date
 */
class User extends Entity
{
    /**
     * @inheritDoc
     */
    protected array $patchable = [
        '*' => true,
        'id' => false,
        'is_superuser' => false,
        'role' => false,
    ];

    /**
     * @inheritDoc
     */
    protected array $hidden = [
        'additional_data',
        'api_token',
        'login_token',
        'login_token_date',
        'password',
        'secret',
        'token',
        'token_expires',
    ];

    /**
     * A JSON body can send any type, only text and integers can be a password.
     *
     * @param mixed $password password that will be set.
     * @return string|bool|null
     */
    protected function _setPassword(mixed $password): string|bool|null
    {
        return is_string($password) || is_int($password) ? $this->hashPassword((string)$password) : null;
    }

    /**
     * @param mixed $password password that will be confirm.
     * @return string|bool|null
     */
    protected function _setConfirmPassword(mixed $password): string|bool|null
    {
        return is_string($password) || is_int($password) ? $this->hashPassword((string)$password) : null;
    }

    /**
     * @param mixed $tos tos option. It will be set the tos_date
     * @return bool
     */
    protected function _setTos(mixed $tos): bool
    {
        if ((bool)$tos) {
            $this->set('tos_date', DateTime::now());
        }

        return (bool)$tos;
    }

    /**
     * Hash a password using the configured password hasher,
     * use DefaultPasswordHasher if no one was configured
     *
     * @param string $password password to be hashed
     * @return mixed
     */
    public function hashPassword(string $password): mixed
    {
        $PasswordHasher = $this->getPasswordHasher();

        return $PasswordHasher->hash((string)$password);
    }

    /**
     * Return the configured Password Hasher
     *
     * @return mixed
     */
    public function getPasswordHasher(): mixed
    {
        $passwordHasher = Configure::read('Users.passwordHasher');
        if (!class_exists($passwordHasher)) {
            $passwordHasher = DefaultPasswordHasher::class;
        }

        return new $passwordHasher();
    }

    /**
     * Checks if a password is correctly hashed
     *
     * @param string $password password that will be check.
     * @param string $hashedPassword hash used to check password.
     * @return bool
     */
    public function checkPassword(string $password, string $hashedPassword): bool
    {
        $PasswordHasher = $this->getPasswordHasher();

        return $PasswordHasher->check($password, $hashedPassword);
    }

    /**
     * Returns if the token has already expired
     *
     * @return bool
     */
    public function tokenExpired(): bool
    {
        if (empty($this->token_expires)) {
            return true;
        }

        return new DateTime($this->token_expires) < DateTime::now();
    }

    /**
     * Getter for user avatar
     *
     * @return string|null avatar
     */
    protected function _getAvatar(): ?string
    {
        $avatar = null;
        if (isset($this->social_accounts[0])) {
            $avatar = $this->social_accounts[0]['avatar'];
        }

        return $avatar;
    }

    /**
     * Generate token_expires and token in a user
     *
     * @param int $tokenExpiration seconds to expire the token from Now
     * @return void
     */
    public function updateToken(int $tokenExpiration = 0): void
    {
        $expiration = new DateTime('now');
        $this->token_expires = $expiration->addSeconds($tokenExpiration);
        $this->token = bin2hex(Security::randomBytes(16));
    }
}
