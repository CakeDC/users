<?php // Fragments have no page layout to print the messages of the default flash key. ?>
<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>
