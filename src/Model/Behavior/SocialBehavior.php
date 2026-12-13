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
use Cake\Event\EventDispatcherTrait;
use Cake\ORM\Query\SelectQuery;
use Cake\Utility\Hash;
use CakeDC\Users\Exception\AccountNotActiveException;
use CakeDC\Users\Exception\MissingEmailException;
use CakeDC\Users\Exception\UserNotActiveException;
use CakeDC\Users\Traits\RandomStringTrait;
use CakeDC\Users\UsersPlugin;
use DateTime;
use InvalidArgumentException;

/**
 * Covers social features
 */
class SocialBehavior extends BaseTokenBehavior
{
    use EventDispatcherTrait;
    use RandomStringTrait;

    /**
     * Enables social account validation
     *
     * @var bool
     */
    protected bool $validateSocialAccount = true;

    /**
     * Username field it can be modified via config
     *
     * @var string
     */
    protected string $username = 'username';

    /**
     * Initialize an action instance
     *
     * @param array $config Configuration options passed to the constructor
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->validateSocialAccount = (bool)Configure::read('Users.Social.validateSocialAccount');
        if (isset($config['username'])) {
            $this->username = (string)$config['username'];
        }

        parent::initialize($config);
    }

    /**
     * Performs social login
     *
     * @param array $data Array social login.
     * @param array $options Array option data.
     * @throws \InvalidArgumentException
     * @throws \CakeDC\Users\Exception\UserNotActiveException
     * @throws \CakeDC\Users\Exception\AccountNotActiveException
     * @return \Cake\Datasource\EntityInterface|mixed|bool
     */
    public function socialLogin(array $data, array $options): mixed
    {
        $reference = $data['id'] ?? null;
        $existingAccount = $this->table->SocialAccounts->find()
                ->where([
                    'SocialAccounts.reference' => $reference,
                    'SocialAccounts.provider' => $data['provider'] ?? null,
                ])
                ->contain(['Users'])
                ->first();
        if (empty($existingAccount->user)) {
            $user = $this->createSocialUser($data, $options);
            if (!empty($user->social_accounts[0])) {
                $existingAccount = $user->social_accounts[0];
            } else {
                //@todo: what if we don't have a social account after createSocialUser?
                throw new InvalidArgumentException(
                    __d('cake_d_c/users', 'Unable to login user with reference {0}', $reference),
                );
            }
        } else {
            $user = $existingAccount->user;
            $accountData = $this->extractAccountData($data);
            $this->table->SocialAccounts->patchEntity($existingAccount, $accountData);
            $this->table->SocialAccounts->save($existingAccount);
            /** @var \Cake\Event\Event<\CakeDC\Users\Model\Behavior\SocialBehavior> $event */
            $event = $this->dispatchEvent(UsersPlugin::EVENT_SOCIAL_LOGIN_EXISTING_ACCOUNT, [
                'userEntity' => $user,
                'data' => $data,
            ]);

            if ($event->getResult() instanceof EntityInterface) {
                $user = $this->table->save($event->getResult());
            }
        }
        if (!empty($existingAccount)) {
            if (!$existingAccount->active) {
                throw new AccountNotActiveException([
                    $existingAccount->provider,
                    $existingAccount->reference,
                ]);
            }
            if (!$user->active) {
                throw new UserNotActiveException([
                    $existingAccount->provider,
                    $existingAccount->user,
                ]);
            }
        }

        return $user;
    }

    /**
     * Creates social user, populate the user data based on the social login data first and save it
     *
     * @param array $data Array social user.
     * @param array $options Array option data.
     * @throws \CakeDC\Users\Exception\MissingEmailException
     * @return \Cake\Datasource\EntityInterface|mixed|bool result of the save operation
     */
    protected function createSocialUser(array $data, array $options = []): mixed
    {
        $useEmail = $options['use_email'] ?? null;
        if (is_int($useEmail)) {
            $useEmail = (bool)$useEmail;
        }
        $validateEmail = (bool)($options['validate_email'] ?? null);
        $tokenExpiration = $options['token_expiration'] ?? null;
        $email = $data['email'] ?? null;
        if ($useEmail && empty($email)) {
            throw new MissingEmailException(__d('cake_d_c/users', 'Email not present'));
        } else {
            $existingUser = $this->table->find('existingForSocialLogin', email: $email)->first();
        }

        $user = $this->populateUser($data, $existingUser, $useEmail, $validateEmail, $tokenExpiration);

        /** @var \Cake\Event\Event<\CakeDC\Users\Model\Behavior\SocialBehavior> $event */
        $event = $this->dispatchEvent(UsersPlugin::EVENT_BEFORE_SOCIAL_LOGIN_USER_CREATE, [
            'userEntity' => $user,
            'data' => $data,
        ]);
        $result = $event->getResult();
        if ($result instanceof EntityInterface) {
            $user = $result;
        }

        $this->table->isValidateEmail = $validateEmail;

        return $this->table->save($user);
    }

    /**
     * Build new user entity either by using an existing user or extracting the data from the social login
     * data to create a new one
     *
     * @param array $data Array social login.
     * @param \Cake\Datasource\EntityInterface|null $existingUser user data.
     * @param string|bool|null $useEmail email to use.
     * @param bool $validateEmail email to validate.
     * @param string|int|null $tokenExpiration token_expires data.
     * @return \Cake\Datasource\EntityInterface
     * @todo refactor
     */
    protected function populateUser(array $data, ?EntityInterface $existingUser, bool|string|null $useEmail, bool $validateEmail, int|string|null $tokenExpiration): EntityInterface
    {
        $userData = [];
        $accountData = $this->extractAccountData($data);
        $accountData['active'] = true;

        $dataValidated = $data['validated'] ?? null;

        if (empty($existingUser)) {
            $firstName = $data['first_name'] ?? null;
            $lastName = $data['last_name'] ?? null;
            if (!empty($firstName) && !empty($lastName)) {
                $userData['first_name'] = $firstName;
                $userData['last_name'] = $lastName;
            } else {
                $name = explode(' ', $data['full_name'] ?? '');
                $userData['first_name'] = Hash::get($name, 0);
                array_shift($name);
                $userData['last_name'] = implode(' ', $name);
            }
            $userData['username'] = $data['username'] ?? null;
            $username = $userData['username'] ?? null;
            if (empty($username)) {
                $dataEmail = $data['email'] ?? null;
                if (!empty($dataEmail)) {
                    $email = explode('@', $dataEmail);
                    $userData['username'] = Hash::get($email, 0);
                } else {
                    $firstName = $userData['first_name'];
                    $lastName = $userData['last_name'];
                    $userData['username'] = strtolower($firstName . $lastName);
                    $userData['username'] = preg_replace('/[^A-Za-z0-9]/i', '', $userData['username']);
                }
            }

            $userData['username'] = $this->generateAllowedUsername($userData['username']);
            if ($useEmail) {
                $userData['email'] = $data['email'] ?? null;
                if (empty($dataValidated)) {
                    $accountData['active'] = false;
                }
            }

            $userData['password'] = $this->randomString();
            $userData['avatar'] = $data['avatar'] ?? null;
            $userData['validated'] = !empty($dataValidated);
            $userData['tos_date'] = date('Y-m-d H:i:s');
            $userData['gender'] = $data['gender'] ?? null;
            $userData['social_accounts'][] = $accountData;

            $user = $this->table->newEntity($userData);
            $user = $this->updateActive($user, false, (int)$tokenExpiration);
            $user['role'] = Configure::read('Users.Registration.defaultRole') ?: 'user';
        } else {
            if (
                $useEmail &&
                empty($dataValidated) ||
                (
                    $this->validateSocialAccount &&
                    !Configure::read('OAuth.providers.' . $data['provider'] . '.skipSocialAccountValidation')
                )
            ) {
                $accountData['active'] = 0;
            }
            $user = $existingUser;
        }
        $socialAccount = $this->table->SocialAccounts->newEntity($accountData);
        //ensure provider is present in Entity
        $socialAccount['provider'] = $data['provider'] ?? null;
        $user['social_accounts'] = [$socialAccount];

        return $user;
    }

    /**
     * Generates a unique username that is not reserved, adding a numeric suffix when needed
     *
     * @param string $username username data.
     * @return string
     */
    protected function generateAllowedUsername(string $username): string
    {
        $candidate = $username;
        $suffix = 0;
        while (true) {
            if (!$this->isReservedUsername($candidate)) {
                $unique = $this->generateUniqueUsername($candidate);
                // the suffix added to make it unique could turn it into a reserved one
                if (!$this->isReservedUsername($unique)) {
                    return $unique;
                }
            }
            $candidate = $username . ++$suffix;
        }
    }

    /**
     * Checks the reserved usernames, when the Register behavior is loaded
     *
     * @param string $username username data.
     * @return bool
     */
    protected function isReservedUsername(string $username): bool
    {
        if (!$this->table->hasBehavior('Register')) {
            return false;
        }

        /** @var \CakeDC\Users\Model\Behavior\RegisterBehavior $register */
        $register = $this->table->getBehavior('Register');

        return $register->isReservedUsername($username);
    }

    /**
     * Checks if username exists and generate a new one
     *
     * @param string $username username data.
     * @return string
     */
    public function generateUniqueUsername(string $username): string
    {
        $i = 0;
        while (true) {
            $existingUsername = $this->table->find()
                ->where([$this->table->aliasField($this->username) => $username])
                ->count();
            if ($existingUsername > 0) {
                $username .= $i;
                $i++;
                continue;
            }
            break;
        }

        return $username;
    }

    /**
     * Prepare a query to retrieve existing entity for social login
     *
     * @param \Cake\ORM\Query\SelectQuery $query The base query.
     * @param string|null $email Find options with email key.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function findExistingForSocialLogin(SelectQuery $query, ?string $email = null): SelectQuery
    {
        if (!$email) {
            return $query->where('1 != 1');
        }

        return $query->where([
            $this->table->aliasField('email') => $email,
        ]);
    }

    /**
     * Extract the account data to insert/update
     *
     * @param array $data Social data.
     * @throws \Exception
     * @return array
     */
    protected function extractAccountData(array $data): array
    {
        $accountData = [];
        $accountData['username'] = $data['username'] ?? null;
        $accountData['reference'] = $data['id'] ?? null;
        $accountData['avatar'] = $data['avatar'] ?? null;
        $accountData['link'] = $data['link'] ?? null;
        $accountData['provider'] = $data['provider'] ?? null;

        if ($accountData['avatar'] ?? null) {
            $accountData['avatar'] = str_replace('normal', 'square', $accountData['avatar']);
        }
        $accountData['description'] = $data['bio'] ?? null;
        $accountData['token'] = $data['credentials']['token'] ?? null;
        $accountData['token_secret'] = $data['credentials']['secret'] ?? null;
        $expires = $data['credentials']['expires'] ?? null;
        if (!empty($expires)) {
            $expiresTime = new DateTime();
            $accountData['token_expires'] = $expiresTime->setTimestamp($expires)->format('Y-m-d H:i:s');
        } else {
            $accountData['token_expires'] = null;
        }
        $accountData['data'] = serialize($data['raw'] ?? null);

        return $accountData;
    }
}
