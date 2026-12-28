<?php
/** @var array<string,int> $segments */
$total = array_sum($segments);
$offset = 0;
$colors = ['#4786f8','#17b78c','#a77bed','#f69538','#ef5e76','#8197b7'];
?>
<section class="desk-block breakdown" data-breakdown data-mode="<?= e($mode) ?>">
    <header>
        <h2><?= e($heading) ?></h2>
        <?php if ($total): ?>
            <div class="chart-modes" role="group" aria-label="<?= e($heading) ?> display">
                <?php foreach (['Ring'=>'M12 2a10 10 0 1 0 10 10H12z M16 2v6h6a10 10 0 0 0-6-6z',
                    'Bars'=>'M3 5h18M3 12h9M3 19h14','List'=>'M8 5h13M8 12h13M8 19h13M3 5h.1M3 12h.1M3 19h.1'] as $name=>$glyph): ?>
                    <button type="button" data-mode="<?= $name ?>" aria-label="<?= $name ?>" title="<?= $name ?>" aria-pressed="<?= $mode===$name?'true':'false' ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $glyph ?>"/></svg>
                    </button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </header>
    <?php if (!$total): ?><p class="desk-empty">No records for this view yet.</p>
    <?php else: ?>
        <div class="distribution">
            <div class="distribution-ring">
                <svg viewBox="0 0 110 110" aria-hidden="true">
                    <?php $i=0; foreach ($segments as $name=>$count):
                        $share = 100*$count/$total; ?>
                        <circle cx="55" cy="55" r="46" fill="none" stroke-width="13" stroke="<?= $colors[$i++%6] ?>"
                            pathLength="100" stroke-dasharray="<?= $share ?> 100" stroke-dashoffset="<?= -$offset ?>"/>
                    <?php $offset+=$share; endforeach ?>
                </svg>
                <strong><?= number_format($total) ?><small><?= e($unit) ?></small></strong>
            </div>
            <ul>
                <?php $i=0; foreach ($segments as $name=>$count): ?>
                    <li style="--slice:<?= $colors[$i++%6] ?>;--share:<?= round(100*$count/max($segments),2) ?>%">
                        <?php if (isset($links[$name])): ?><a href="<?= e($links[$name]) ?>"><?= e($name) ?></a>
                        <?php else: ?><span><?= e($name) ?></span><?php endif ?>
                        <strong><?= number_format($count) ?></strong>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>
</section>
