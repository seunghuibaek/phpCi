<?php if (! empty($flash_ok)): ?><p class="msg ok" role="status"><?= e($flash_ok) ?></p><?php endif; ?>
<?php if (! empty($flash_err)): ?><p class="msg" role="alert"><?= e($flash_err) ?></p><?php endif; ?>
<?php if (! empty($error)): ?><p class="msg" role="alert"><?= e($error) ?></p><?php endif; ?>
