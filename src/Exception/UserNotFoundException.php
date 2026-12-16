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

use Cake\Datasource\Exception\RecordNotFoundException;
use Throwable;

class UserNotFoundException extends RecordNotFoundException
{
    /**
     * UserNotFoundException constructor.
     *
     * @param string $message message
     * @param int $code code
     * @param \Throwable|null $previous previous
     */
    public function __construct(string $message, int $code = 500, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
