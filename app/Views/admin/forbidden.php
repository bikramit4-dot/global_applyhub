<?php

declare(strict_types=1);
?>
<section class="panel">
    <div class="empty-state">
        <?= icon('shield', 'icon', 40) ?>
        <h2>You do not have access to this page</h2>
        <p>Your account role does not include the permission required for this section. Ask a super administrator if you need access.</p>
        <a class="btn btn-primary" href="<?= e(url('/admin')) ?>">Back to dashboard</a>
    </div>
</section>
