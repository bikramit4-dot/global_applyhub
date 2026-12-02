<?php

declare(strict_types=1);

/**
 * Breadcrumb trail. Expects $breadcrumbs: [['label'=>..,'url'=>..|null], ...]
 */
if (empty($breadcrumbs)) {
    return;
}
?>
<nav class="breadcrumbs" aria-label="Breadcrumb">
    <ol>
        <?php foreach ($breadcrumbs as $crumb): ?>
            <li>
                <?php if (!empty($crumb['url'])): ?>
                    <a href="<?= e(url((string) $crumb['url'])) ?>"><?= e((string) $crumb['label']) ?></a>
                <?php else: ?>
                    <span aria-current="page"><?= e((string) $crumb['label']) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
