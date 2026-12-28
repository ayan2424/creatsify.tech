<?php
/** @var App\Models\DeskPage $pager */
$values = array_filter($filters,fn($v)=>is_scalar($v) && (string)$v !== '');
$go = static fn(int $number)=>url($path.'?'.http_build_query($values+['size'=>$pager->size,'page'=>$number])).($anchor ?? '');
$first = $pager->total ? ($pager->page-1)*$pager->size+1 : 0;
?>
<nav class="desk-paging" aria-label="Results pages">
    <span><?= $first ?>–<?= min($pager->total,$pager->page*$pager->size) ?> of <?= $pager->total ?></span>
    <form method="get" action="<?= e(url($path).($anchor ?? '')) ?>">
        <?php foreach ($values as $key=>$value): ?>
            <input type="hidden" name="<?= e($key) ?>" value="<?= e((string)$value) ?>">
        <?php endforeach ?>
        <label>Rows <select name="size" data-page-size>
            <?php foreach ([10,20,50,100] as $size): ?>
                <option <?= $size === $pager->size?'selected':'' ?>><?= $size ?></option>
            <?php endforeach ?>
        </select></label>
        <noscript><button>Update</button></noscript>
    </form>
    <?php if ($pager->page > 1): ?><a class="btn btn-secondary" href="<?= e($go($pager->page-1)) ?>">Previous</a><?php endif ?>
    <?php if ($pager->page < $pager->pages): ?><a class="btn btn-secondary" href="<?= e($go($pager->page+1)) ?>">Next</a><?php endif ?>
</nav>
