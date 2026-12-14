<?php
use App\Core\Session;

$messages = [];
foreach (['success' => 'check', 'error' => 'alert', 'info' => 'info'] as $type => $ic) {
    $m = Session::getFlash($type);
    if ($m) {
        $messages[] = [$type, $ic, $m];
    }
}
?>
<div class="flash-stack" role="status" aria-live="polite">
    <?php foreach ($messages as [$type, $ic, $message]): ?>
        <div class="alert alert-<?= e($type) ?>">
            <?= icon($ic) ?>
            <p><?= e($message) ?></p>
            <button type="button" aria-label="Fermer le message"><?= icon('x', 'icon-sm') ?></button>
        </div>
    <?php endforeach; ?>
</div>
