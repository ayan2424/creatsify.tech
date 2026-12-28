<?php
/** @var array $cards Rows of icon, label, value, context and optional link. */
$icons = [
    'sessions'=>'M20 12a8 8 0 1 1-8-8 M12 1v11h11A11 11 0 0 0 12 1z',
    'views'=>'M2 12Q12-4 22 12Q12 28 2 12z M12 9a3 3 0 1 1 0 6 3 3 0 1 1 0-6',
    'inbox'=>'M3 5h18v14H3z M3 6l9 7 9-7',
    'ticket'=>'M3 5h18v5a2 2 0 0 0 0 4v5H3v-5a2 2 0 0 0 0-4z M15 5v2m0 4v2m0 4v2',
    'tasks'=>'M9 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6 M8 11l4 4L22 4',
    'clients'=>'M15 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2 M8.5 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M16 4a3.5 3.5 0 0 1 0 7m2 4q4 1 4 6',
    'project'=>'M3 7V5a1 1 0 0 1 1-1h5l3 3h8a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z M3 10h18',
    'clock'=>'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18 M12 7v5l3 2',
    'done'=>'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18 M8 12l3 3 5-6',
    'value'=>'M3 18l6-7 4 4 8-10 M14 5h7v7',
    'discuss'=>'M4 4h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H9l-6 4V5a1 1 0 0 1 1-1z M8 9h8m-8 4h5',
];
?>
<div class="desk-metrics">
    <?php foreach ($cards as $entry):
        [$icon,$label,$value,$detail,$path] = $entry + [4=>null];
        $control = $entry[5] ?? '';
        $tag = $control ? 'button' : ($path ? 'a' : 'div');
        $series = $trends[$icon] ?? [];
        $display = is_string($value) ? $value : number_format((int)$value);
    ?>
        <<?= $tag ?> class="desk-metric" <?= $path?'href="'.e(url($path)).'"':'' ?>
            <?php if ($control): ?>type="button" data-metric="<?= e($control) ?>" aria-pressed="<?= $control==='sessions'?'true':'false' ?>"<?php endif ?>>
            <span class="metric-heading">
                <svg class="metric-symbol" aria-hidden="true" viewBox="0 0 24 24"><path d="<?= $icons[$icon] ?>"/></svg>
                <span><?= e($label) ?></span>
                <?php if ($path): ?><svg class="metric-arrow" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 19 19 5M6 5h13v13"/></svg><?php endif ?>
            </span>
            <span class="metric-figure">
                <strong class="<?= strlen($display)>6?'metric-wide':'' ?>"><?= e($display) ?></strong>
                <?php if (count($series)===7):
                    $points = [];
                    $peak = max(1,max($series));
                    foreach ($series as $i=>$hits) $points[] = (3+$i*15).','.round(31-27*$hits/$peak,1);
                    $caption = ($icon==='views'?'Views':'Records created').' per day over the past week, oldest first · '.implode(', ',$series);
                ?>
                    <svg class="metric-spark" viewBox="0 0 96 36" preserveAspectRatio="none" role="img" aria-label="<?= e($caption) ?>">
                        <title><?= e($caption) ?></title>
                        <polygon points="3,36 <?= implode(' ',$points) ?> 93,36" fill="currentColor" opacity=".14"/>
                        <polyline points="<?= implode(' ',$points) ?>" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/>
                        <circle cx="93" cy="<?= explode(',',$points[6])[1] ?>" r="2.8" fill="currentColor"/>
                    </svg>
                <?php endif ?>
            </span>
            <?php if ($detail): ?><small><?= e($detail) ?></small><?php endif ?>
        </<?= $tag ?>>
    <?php endforeach ?>
</div>
