<a class="desk-metric" href="<?= url($path) ?>">
    <span><?= e($label) ?> <span aria-hidden="true">↗</span></span>
    <strong><?= number_format((int)$value) ?></strong>
    <small><?= e($detail) ?></small>
</a>
