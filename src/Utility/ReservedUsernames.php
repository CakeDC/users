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

namespace CakeDC\Users\Utility;

use Cake\Core\Configure;
use Normalizer;

/**
 * Checks usernames against Users.Registration.reservedUsernames
 */
class ReservedUsernames
{
    /**
     * Spaces, control and format characters, and other invisible characters
     *
     * @var string
     */
    protected const INVISIBLE = '/[\p{Z}\p{Cc}\p{Cf}\p{Cn}\x{2800}\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}' .
        '\x{180B}-\x{180F}\x{FE00}-\x{FE0F}\x{E0100}-\x{E01EF}]+/u';

    /**
     * Checks if a username is reserved, ignoring case, spaces, invisible characters and
     * Unicode compatibility forms. Look-alike letters of other scripts are not detected.
     * When there are reserved usernames, a username that is not valid UTF-8 is reserved too.
     *
     * @param string $username Username to check
     * @return bool
     */
    public static function isReserved(string $username): bool
    {
        $reserved = array_filter(array_map(
            fn(mixed $name): ?string => is_scalar($name) ? static::normalize((string)$name) : null,
            (array)Configure::read('Users.Registration.reservedUsernames'),
        ), fn(?string $name): bool => $name !== null && $name !== '');
        if (!$reserved) {
            return false;
        }
        $username = static::normalize($username);

        return $username === null || in_array($username, $reserved, true);
    }

    /**
     * Normalizes a username to compare it
     *
     * @param string $name Username
     * @return string|null null when the name is not valid UTF-8
     */
    protected static function normalize(string $name): ?string
    {
        $name = Normalizer::normalize($name, Normalizer::FORM_KC);
        if ($name === false) {
            return null;
        }
        // normalize again, removing characters can leave others that compose
        $name = (string)Normalizer::normalize((string)preg_replace(static::INVISIBLE, '', $name), Normalizer::FORM_KC);

        return mb_convert_case($name, MB_CASE_FOLD);
    }
}
