<?php

declare(strict_types=1);
?>
<section class="panel">
    <div class="empty-state">
        <?= icon('search', 'icon', 40) ?>
        <h2>That admin page does not exist</h2>
        <p>The link may be out of date, or the module has not been built yet.</p>
        <a class="btn btn-primary" href="<?= e(url('/admin')) ?>">Back to dashboard</a>
    </div>
</section>
