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

namespace CakeDC\Users\Test\TestCase\Exception;

use Cake\TestSuite\TestCase;
use CakeDC\Users\Exception\AccountAlreadyActiveException;
use CakeDC\Users\Exception\AccountNotActiveException;
use CakeDC\Users\Exception\MissingEmailException;
use CakeDC\Users\Exception\TokenExpiredException;
use CakeDC\Users\Exception\UserAlreadyActiveException;
use CakeDC\Users\Exception\UserNotActiveException;
use CakeDC\Users\Exception\UserNotFoundException;
use CakeDC\Users\Exception\WrongPasswordException;
use LogicException;

class ExceptionPreviousTest extends TestCase
{
    /**
     * @return array
     */
    public static function exceptionProvider(): array
    {
        $classes = [
            AccountAlreadyActiveException::class,
            AccountNotActiveException::class,
            MissingEmailException::class,
            TokenExpiredException::class,
            UserAlreadyActiveException::class,
            UserNotActiveException::class,
            UserNotFoundException::class,
            WrongPasswordException::class,
        ];

        return array_combine($classes, array_map(fn(string $class): array => [$class], $classes));
    }

    /**
     * The code and the previous exception are passed to the parent
     *
     * @param string $class Exception class
     * @return void
     * @dataProvider exceptionProvider
     */
    public function testConstructForwardsCodeAndPrevious($class)
    {
        $previous = new LogicException('root');

        $exception = new $class('message', 404, $previous);

        $this->assertSame(404, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }
}
