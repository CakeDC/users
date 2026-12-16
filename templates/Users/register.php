<?php
/**
 * Copyright 2010 - 2026, Cake Development Corporation (https://www.cakedc.com)
 *
 * Licensed under The MIT License
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright 2010 - 2026, Cake Development Corporation (https://www.cakedc.com)
 * @license MIT License (http://www.opensource.org/licenses/mit-license.php)
 */

use Cake\Core\Configure;

?>
<?php // Wraps the form in the #ajax-login-container swap target, except when the
      // response is swapped *into* the container the page already has. ?>
<?php if (($ajaxEnabled ?? false) && !($ajaxFragment ?? false)) : ?>
<div id="ajax-login-container">
<?php endif; ?>
<div class="users form large-10 medium-9 columns">
    <?= $this->Form->create($user, ($ajaxEnabled ?? false) ? [
        // Same url as the form action, the FormProtection token is bound to it.
        // Not escaped here because the form helper escapes the attributes.
        'hx-post' => $this->Url->build($this->getRequest()->getRequestTarget(), ['escape' => false]),
        'hx-target' => '#ajax-login-container',
        'hx-swap' => 'innerHTML',
    ] : []); ?>
    <fieldset>
        <legend><?= __d('cake_d_c/users', 'Add User') ?></legend>
        <?php
        echo $this->Form->control('username', ['label' => __d('cake_d_c/users', 'Username')]);
        echo $this->Form->control('email', ['label' => __d('cake_d_c/users', 'Email')]);
        if (Configure::read('Users.Registration.confirmEmail')) {
            echo $this->Form->control('email_confirm', [
                'required' => (bool)Configure::read('Users.Email.validate'),
                'type' => 'email',
                'label' => __d('cake_d_c/users', 'Confirm email'),
            ]);
        }
        echo $this->Form->control('password', ['label' => __d('cake_d_c/users', 'Password'), 'id' => 'new-password']);
        if (Configure::read('Users.passwordMeter.enabled')) {
            echo $this->User->addPasswordMeter();
        }
        if (Configure::read('Users.Registration.confirmPassword') ?? true) {
            echo $this->Form->control('password_confirm', [
                'required' => true,
                'type' => 'password',
                'label' => __d('cake_d_c/users', 'Confirm password'),
            ]);
        }
        echo $this->Form->control('first_name', ['label' => __d('cake_d_c/users', 'First name')]);
        echo $this->Form->control('last_name', ['label' => __d('cake_d_c/users', 'Last name')]);
        if (Configure::read('Users.Tos.required')) {
            echo $this->Form->control('tos', ['type' => 'checkbox', 'label' => __d('cake_d_c/users', 'Accept TOS conditions?'), 'required' => true]);
        }
        if (Configure::read('Users.reCaptcha.registration')) {
            echo $this->User->addReCaptcha();
        }
        ?>
    </fieldset>
    <?= $this->User->button(__d('cake_d_c/users', 'Submit'), ['id' => 'btn-submit']) ?>
    <?= $this->Form->end() ?>
</div>
<?php if (($ajaxEnabled ?? false) && !($ajaxFragment ?? false)) : ?>
</div>
<?php endif; ?>
