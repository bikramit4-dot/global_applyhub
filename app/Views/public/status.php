<?php

declare(strict_types=1);
?>
<section class="section status-page">
    <div class="container narrow status-inner">
        <p class="status-code"><?= e($statusCode ?? '') ?></p>
        <h1 class="section-title"><?= e($heading ?? 'Something went wrong') ?></h1>
        <p class="section-lead"><?= e($message ?? '') ?></p>
        <div class="status-actions">
            <a class="btn btn-primary" href="<?= e(url('/')) ?>">Back to home</a>
            <a class="btn btn-outline" href="<?= e(url('/contact')) ?>">Contact us</a>
        </div>
    </div>
</section>
