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

namespace CakeDC\Users\Exception;

use Cake\Core\Exception\CakeException;
use Throwable;

class AccountNotActiveException extends CakeException
{
    protected string $messageTemplate = '/a/validate/%s/%s';

    /**
     * AccountNotActiveException constructor.
     *
     * @param array|string $message message
     * @param int $code code
     * @param \Throwable|null $previous previous
     */
    public function __construct(array|string $message, int $code = 500, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
