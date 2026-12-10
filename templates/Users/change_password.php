<?php // Full page wraps the form in the #ajax-login-container swap target; the HTMX
      // fragment re-render (swapped *into* that container) omits the wrapper. ?>
<?php if (($ajaxEnabled ?? false) && !($ajaxFragment ?? false)) : ?>
<div id="ajax-login-container">
<?php endif; ?>
<div class="users form">
    <?= $this->Flash->render('auth') ?>
    <?= $this->Form->create($user, ($ajaxEnabled ?? false) ? [
        // Keep the pass args so a superuser posts back to /change-password/{id}.
        'hx-post' => $this->Url->build(
            ['action' => 'changePassword'] + (array)$this->getRequest()->getParam('pass'),
        ),
        'hx-target' => '#ajax-login-container',
        'hx-swap' => 'innerHTML',
    ] : []) ?>
    <fieldset>
        <legend><?= __d('cake_d_c/users', 'Please enter the new password') ?></legend>
        <?php if ($validatePassword) : ?>
            <?= $this->Form->control('current_password', [
                'type' => 'password',
                'required' => true,
                'label' => __d('cake_d_c/users', 'Current password')]);
            ?>
        <?php endif; ?>
        <?= $this->Form->control('password', [
            'type' => 'password',
            'required' => true,
            'id' => 'new-password',
            'label' => __d('cake_d_c/users', 'New password')]);
        ?>
        <?php if (\Cake\Core\Configure::read('Users.passwordMeter.enabled')) : ?>
            <?= $this->User->addPasswordMeter() ?>
        <?php endif; ?>
        <?= $this->Form->control('password_confirm', [
            'type' => 'password',
            'required' => true,
            'label' => __d('cake_d_c/users', 'Confirm password')]);
        ?>

    </fieldset>
    <?= $this->Form->button(__d('cake_d_c/users', 'Submit'), ['id' => 'btn-submit']); ?>
    <?= $this->Form->end() ?>
</div>
<?php if (($ajaxEnabled ?? false) && !($ajaxFragment ?? false)) : ?>
</div>
<?php endif; ?>
