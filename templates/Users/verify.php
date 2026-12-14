<?php // Wraps the form in the #ajax-login-container swap target, except when the
      // response is swapped *into* the container the page already has. ?>
<?php if (($ajaxEnabled ?? false) && !($ajaxFragment ?? false)) : ?>
<div id="ajax-login-container">
<?php endif; ?>
<div class="container">
    <div class="row">
        <div class="col-xs-offset-1 col-xs-10 col-sm-offset-2 col-sm-8 col-md-6 col-md-offset-3">
            <div class="users form well well-lg">
                <?= $this->Form->create(null, ($ajaxEnabled ?? false) ? [
                    // Same url as the form action, the FormProtection token is bound to it.
                    // Not escaped here because the form helper escapes the attributes.
                    'hx-post' => $this->Url->build($this->getRequest()->getRequestTarget(), ['escape' => false]),
                    'hx-target' => '#ajax-login-container',
                    'hx-swap' => 'innerHTML',
                ] : []) ?>

                <?= $this->Flash->render('auth') ?>
                <?= $this->Flash->render() ?>
                <fieldset>
                    <?php if (!empty($secretDataUri)): ?>
                        <p class='text-center'><img src="<?php echo $secretDataUri; ?>"/></p>
                    <?php endif; ?>
                    <?= $this->Form->control('code', ['required' => true, 'label' => __d('cake_d_c/users', 'Verification Code')]) ?>
                </fieldset>
                <?= $this->Form->button(__d('cake_d_c/users', '<span class="glyphicon glyphicon-log-in" aria-hidden="true"></span> Verify'), ['class' => 'btn btn-primary', 'escapeTitle' => false]); ?>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>
</div>
<?php if (($ajaxEnabled ?? false) && !($ajaxFragment ?? false)) : ?>
</div>
<?php endif; ?>
