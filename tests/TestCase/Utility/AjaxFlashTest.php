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

namespace CakeDC\Users\Test\TestCase\Utility;

use Cake\Http\Session;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Utility\AjaxFlash;

class AjaxFlashTest extends TestCase
{
    public function testConsumeReturnsNullWithoutMessages(): void
    {
        $this->assertNull(AjaxFlash::consume(new Session()));
    }

    public function testConsumePrefersTheFirstErrorAndClearsTheStack(): void
    {
        $session = new Session();
        $session->write('Flash', [
            'flash' => [['message' => 'Welcome', 'element' => 'flash/success']],
            'auth' => [
                ['message' => 'First error', 'element' => 'flash/error'],
                ['message' => 'Second error', 'element' => 'flash/error'],
            ],
        ]);

        $this->assertSame(['type' => 'error', 'message' => 'First error'], AjaxFlash::consume($session));
        $this->assertNull($session->read('Flash'));
    }

    public function testConsumeReturnsTheFirstMessageWithoutErrors(): void
    {
        $session = new Session();
        $session->write('Flash.flash', [
            ['message' => 'Saved', 'element' => 'flash/success'],
            ['message' => 'Remember to log out', 'element' => 'flash/default'],
        ]);

        $this->assertSame(['type' => 'success', 'message' => 'Saved'], AjaxFlash::consume($session));
    }
}
