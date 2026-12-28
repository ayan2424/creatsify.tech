<?php
use App\Models\Traffic;
$this->layout('layouts/admin');
$options = [
    'days'=>['7'=>'7 days','14'=>'14 days','30'=>'30 days'],
    'source'=>[''=>'All sources'] + array_combine(Traffic::SOURCES, array_map('ucfirst', Traffic::SOURCES)),
    'device'=>[''=>'All devices'] + array_combine(Traffic::DEVICES, array_map('ucfirst', Traffic::DEVICES)),
];
$base = url('/admin/analytics?'.http_build_query($filters));
$rate = static fn($row) => empty($row['sessions']) ? '—' : number_format(100 * (int)$row['inquiries'] / $row['sessions'],1).'%';
$series = ['sessions'=>'Sessions','views'=>'Page views','inquiries'=>'With inquiry','rate'=>'Conversion'];
?>
<link rel="stylesheet" href="<?= asset_v('css/analytics.css') ?>">
<div class="desk-dashboard insights">
    <div class="desk-card desk-welcome">
    <header class="content-header">
        <div>
            <h1 class="page-title">Traffic and inquiries</h1>
            <p class="page-subtitle">Active sessions in the last five minutes · <span data-pulse="<?= e($base.'&format=pulse') ?>"><?= (int)$recent ?></span></p>
        </div>
        <a class="btn btn-secondary" href="<?= e($base.'&format=csv') ?>">Download CSV</a>
    </header>
    <form class="report-filters" method="get">
        <?php foreach ($options as $field=>$choices): ?>
            <label><?= $field==='days'?'Period':e(ucfirst($field)) ?>
                <select name="<?= e($field) ?>" class="form-control">
                    <?php foreach ($choices as $value=>$label): ?>
                        <option value="<?= e((string)$value) ?>" <?= (string)$filters[$field]===(string)$value?'selected':'' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endforeach ?>
        <button class="btn btn-primary">Apply</button>
        <a href="<?= e(url('/admin/analytics')) ?>">Reset</a>
    </form>
    </div>
    <div data-traffic>
        <?php $this->partial('partials/admin/metrics',['cards'=>[
            ['sessions',$series['sessions'],$totals['sessions'],'',null,'sessions'],
            ['views',$series['views'],$totals['views'],'',null,'views'],
            ['inbox',$series['inquiries'],$totals['inquiries'],'',null,'inquiries'],
            ['value',$series['rate'],$rate($totals),'',null,'rate'],
        ]]); ?>
        <section class="desk-block" data-graph>
            <header>
                <h2>Daily activity</h2>
                <output aria-live="polite"></output>
                <select aria-label="Chart style" class="form-control" data-style>
                    <option>Area</option><option>Line</option><option>Bars</option><option selected>Table</option>
                </select>
                <button type="button" class="btn btn-secondary" data-expand hidden>Full view</button>
            </header>
            <div data-plot hidden></div>
            <div class="report-table">
                <table>
                    <thead><tr><th scope="col">Date</th><?php foreach ($series as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach ?></tr></thead>
                    <tbody>
                    <?php foreach ($daysList as $row): ?>
                        <tr>
                            <th scope="row"><?= e(date('j M', strtotime($row['day']))) ?></th>
                            <?php foreach ($series as $key=>$label): ?>
                                <td data-value="<?= e($key) ?>"><?= $key==='rate'?$rate($row):(int)($row[$key] ?? 0) ?></td>
                            <?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p>Sessions are grouped by start date. Conversion counts each session with a saved inquiry once. A dash means there were no sessions.</p>
        </section>
    </div>
    <?php
    $originCounts = $originLinks = $deviceCounts = $deviceLinks = [];
    foreach ($sources as $source) {
        $label = ucfirst($source['source']);
        $originCounts[$label] = (int)$source['sessions'];
        $originLinks[$label] = url('/admin/analytics?'.http_build_query(['source'=>$source['source']] + $filters));
    }
    foreach ($devices as $device) {
        $label = ucfirst($device['device']);
        $deviceCounts[$label] = (int)$device['sessions'];
        $deviceLinks[$label] = url('/admin/analytics?'.http_build_query(['device'=>$device['device']] + $filters));
    }
    ?>
    <div class="desk-panels">
        <?php $this->partial('partials/admin/distribution',['heading'=>'Traffic sources','mode'=>'Bars',
            'unit'=>'sessions','segments'=>$originCounts,'links'=>$originLinks]); ?>
        <?php $this->partial('partials/admin/distribution',['heading'=>'Devices','mode'=>'Ring',
            'unit'=>'sessions','segments'=>$deviceCounts,'links'=>$deviceLinks]); ?>
        <section class="desk-block">
            <header><h2>Guided inquiries</h2></header>
            <p>Sessions that followed these steps in order</p>
            <?php foreach (['service'=>'Selected service','work'=>'Opened work','brief'=>'Started guide','completed'=>'Sent inquiry'] as $key=>$label): ?>
                <div class="report-step">
                    <span><?= e($label) ?></span>
                    <progress max="<?= max(1,$totals['service']) ?>" value="<?= $totals[$key] ?>" aria-label="<?= e($label) ?>"></progress>
                    <strong><?= $totals[$key] ?></strong>
                </div>
            <?php endforeach ?>
        </section>
        <section class="desk-block">
            <header><h2>Conversion by source</h2></header>
            <?php if (!$sources): ?><p>No recorded sessions for these filters.</p><?php endif ?>
            <?php foreach ($sources as $source): ?>
                <a class="report-source" href="<?= e(url('/admin/analytics?'.http_build_query(['source'=>$source['source']] + $filters))) ?>">
                    <strong><?= e(ucfirst($source['source'])) ?></strong>
                    <span><?= (int)$source['sessions'] ?> sessions · <?= $rate($source) ?> conversion</span>
                </a>
            <?php endforeach ?>
            <p><?= $totals['whatsapp'] ?> sessions with a WhatsApp click. Message delivery is tracked separately.</p>
        </section>
    </div>
</div>
<script src="<?= asset_v('js/breakdown.js') ?>" defer></script>
<script src="<?= asset_v('js/analytics.js') ?>" defer></script>
