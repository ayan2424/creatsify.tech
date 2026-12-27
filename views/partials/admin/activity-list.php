<section class="desk-block">
    <header>
        <h2><?= e($heading) ?></h2>
        <a href="<?= url($path) ?>">View all ↗</a>
    </header>
    <?php if ($items): ?>
        <ul class="desk-list">
            <?php foreach ($items as $item): ?>
                <li>
                    <a href="<?= url($path . '/' . (int)$item['id']) ?>">
                        <span>
                            <strong><?= e($item[$primary] ?? 'Untitled') ?></strong>
                            <small><?= e($item[$secondary] ?? '') ?></small>
                        </span>
                        <span><?= e(ucfirst(str_replace('_', ' ', $item['status'] ?? ''))) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="desk-empty"><?= e($empty) ?></p>
    <?php endif; ?>
</section>
