<?php
declare(strict_types=1);

namespace CakeDC\Users\Command\Logic;

use Cake\Console\ConsoleOptionParser;
use Cake\Console\Exception\StopException;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Table;
use Cake\Utility\Text;

trait CreateUserTrait
{
    use LocatorAwareTrait;

    /**
     * Work as a seed for username generator
     *
     * @var array
     */
    protected array $usernameSeed = [
        'aayla', 'admiral', 'anakin', 'chewbacca',
        'darthvader', 'hansolo', 'luke', 'obiwan', 'leia', 'r2d2',
    ];

    /**
     * Hook method for defining this command's option parser.
     *
     * @see https://book.cakephp.org/4/en/console-commands/commands.html#defining-arguments-and-options
     * @param \Cake\Console\ConsoleOptionParser $parser The parser to be defined
     * @return \Cake\Console\ConsoleOptionParser The built parser.
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser = parent::buildOptionParser($parser);

        return $parser
            ->addOptions([
                'username' => ['short' => 'u', 'help' => 'The username for the new user'],
                'password' => ['short' => 'p', 'help' => 'The password for the new user'],
                'email' => ['short' => 'e', 'help' => 'The email for the new user'],
                'role' => ['short' => 'r', 'help' => 'The role for the new user'],
                'data' => [
                    'multiple' => true,
                    'help' => 'Extra field for the new user as field=value, can be repeated',
                ],
            ]);
    }

    /**
     * Create a new user or superuser
     *
     * @param array $template template with deafault user values
     * @return void
     */
    protected function createUser(array $template): void
    {
        /**
         * @var \CakeDC\Users\Model\Table\UsersTable $UsersTable
         */
        $UsersTable = $this->getTableLocator()->get('Users');
        $username = $this->args->getOption('username');
        $password = $this->args->getOption('password');
        $email = $this->args->getOption('email');
        $role = $this->args->getOption('role');
        if (empty($username)) {
            $username = empty($template['username'])
                ? $this->generateRandomUsername()
                : $template['username'];
        }

        $password = $password ?: $this->generateRandomPassword();
        $email = $email ?: $username . '@example.com';
        $role = $role ?: $template['role'];

        /** @var \CakeDC\Users\Model\Behavior\SocialBehavior $socialBehavior */
        $socialBehavior = $UsersTable->getBehavior('Social');

        $user = [
            'username' => $socialBehavior->generateUniqueUsername($username),
            'email' => $email,
            'password' => $password,
            'active' => 1,
        ];
        $user += $this->parseDataOption($UsersTable);

        $userEntity = $UsersTable->newEntity($user);
        $userEntity->is_superuser = empty($template['is_superuser']) ?
            false : $template['is_superuser'];
        $userEntity->role = $role;
        $savedUser = $UsersTable->save($userEntity);

        if (is_object($savedUser)) {
            if ($savedUser->is_superuser) {
                $this->io->out(__d('cake_d_c/users', 'Superuser added:'));
            } else {
                $this->io->out(__d('cake_d_c/users', 'User added:'));
            }
            $this->io->out(__d('cake_d_c/users', 'Id: {0}', $savedUser->id));
            $this->io->out(__d('cake_d_c/users', 'Username: {0}', $savedUser->username));
            $this->io->out(__d('cake_d_c/users', 'Email: {0}', $savedUser->email));
            $this->io->out(__d('cake_d_c/users', 'Role: {0}', $savedUser->role));
            $this->io->out(__d('cake_d_c/users', 'Password: {0}', $password));
        } else {
            $this->io->out(__d('cake_d_c/users', 'User could not be added:'));

            collection($userEntity->getErrors())->each(function ($error, $field): void {
                $this->io->out(__d('cake_d_c/users', 'Field: {0} Error: {1}', $field, implode(',', $error)));
            });

            throw new StopException('The user was not saved', static::CODE_ERROR);
        }
    }

    /**
     * Parses the `--data field=value` options into extra user fields.
     *
     * Aborts the command on malformed entries, on fields managed by the command and on
     * fields that would be dropped: unknown columns or not accessible in the entity.
     *
     * @param \Cake\ORM\Table $usersTable Users table.
     * @return array<string, string>
     */
    protected function parseDataOption(Table $usersTable): array
    {
        // The fields of the command, and the ones the plugin manages itself
        $reserved = [
            'id', 'username', 'email', 'password', 'role', 'is_superuser', 'active',
            'api_token', 'token', 'token_expires', 'secret', 'secret_verified', 'activation_date',
            'tos_date', 'login_token', 'login_token_date', 'additional_data', 'lockout_time',
            'last_login', 'token_send_requested',
        ];
        $entity = $usersTable->newEmptyEntity();
        $data = [];
        foreach ((array)$this->args->getArrayOption('data') as $entry) {
            [$field, $value] = explode('=', $entry, 2) + [1 => null];
            if ($field === '' || $value === null) {
                $this->io->abort(__d('cake_d_c/users', 'Invalid --data value "{0}", use field=value', $entry));
            }
            if (in_array($field, $reserved, true)) {
                $this->io->abort(__d('cake_d_c/users', 'Field "{0}" cannot be set with --data', $field));
            }
            if (!$usersTable->getSchema()->hasColumn($field)) {
                $this->io->abort(__d('cake_d_c/users', 'Unknown field "{0}" in --data', $field));
            }
            if ($usersTable->getSchema()->getColumnType($field) === 'json') {
                $this->io->abort(__d('cake_d_c/users', 'Field "{0}" is a JSON column and cannot be set with --data', $field));
            }
            if (!$entity->isPatchable($field)) {
                $this->io->abort(__d('cake_d_c/users', 'Field "{0}" is not accessible in the user entity', $field));
            }
            $data[$field] = $value;
        }

        return $data;
    }

    /**
     * Generates a random password.
     *
     * @return string
     */
    protected function generateRandomPassword(): string
    {
        return str_replace('-', '', Text::uuid());
    }

    /**
     * Generates a random username based on a list of preexisting ones.
     *
     * @return string
     */
    protected function generateRandomUsername(): string
    {
        return $this->usernameSeed[array_rand($this->usernameSeed)];
    }
}
