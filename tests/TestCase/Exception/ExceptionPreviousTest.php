<?php
declare(strict_types=1);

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
use PHPUnit\Framework\Attributes\DataProvider;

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
     */
    #[DataProvider('exceptionProvider')]
    public function testConstructForwardsCodeAndPrevious(string $class): void
    {
        $previous = new LogicException('root');

        $exception = new $class('message', 404, $previous);

        $this->assertSame(404, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }
}
