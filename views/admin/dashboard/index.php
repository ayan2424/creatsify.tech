<?php
$this->layout('layouts/admin', ['meta_title' => 'Dashboard | Creatsify']);
$metrics = [
    ['New inquiries', $newInquiries, "$totalInquiries total inquiries", '/admin/inquiries'],
    ['Open tickets', $openTicketsCount, 'Support queue', '/admin/crm/tickets'],
    ['Open tasks', $deliveryMetrics['open_tasks'] ?? 0, ($deliveryMetrics['overdue_tasks'] ?? 0) . ' overdue', '/admin/agency-projects'],
    ['CRM contacts', $crmStageCounts['all'] ?? 0, ($crmStageCounts['active_client'] ?? 0) . ' active clients', '/admin/crm/clients'],
];
?>
<div class="desk-dashboard">
    <header class="content-header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle"><?= date('l, j F Y') ?></p>
        </div>
        <div class="desk-actions">
            <a class="btn btn-secondary" href="<?= url('/admin/crm/clients/create') ?>">Add client</a>
            <a class="btn btn-primary" href="<?= url('/admin/agency-projects/create') ?>">New project</a>
        </div>
    </header>
    <div class="desk-metrics">
        <?php foreach ($metrics as [$label, $value, $detail, $path]): ?>
            <?php $this->partial('partials/admin/metric', compact('label', 'value', 'detail', 'path')); ?>
        <?php endforeach; ?>
    </div>
    <?php if ($priorities !== null): $this->partial('partials/admin/priorities', $priorities); endif ?>
    <div class="desk-panels">
        <section class="desk-block desk-traffic">
            <header><h2>Website activity</h2><a href="<?= url('/admin/analytics') ?>">Full analytics ↗</a></header>
            <?php if (isset($stats['today_visits'])): ?>
                <div class="desk-visits">
                    <strong><?= number_format($stats['today_visits']) ?></strong> visits today
                </div>
                <?php
                $peak = max(1, ...array_column($dailyTrend, 'hits'));
                $curve = '';
                foreach ($dailyTrend as $index => $day) {
                    $x = $index * 80;
                    $y = round(92 - $day['hits'] / $peak * 84, 2);
                    if ($index === 0) {
                        $curve = "M0 $y";
                    } else {
                        $mid = $x - 40;
                        $curve .= " C$mid $previous $mid $y $x $y";
                    }
                    $previous = $y;
                }
                ?>
                <svg class="desk-trend" viewBox="0 0 480 105" role="img" aria-label="Visits by day, <?= e(implode(', ', array_column($dailyTrend, 'hits'))) ?>">
                    <defs>
                        <linearGradient id="visit-fill" x2="0" y2="1">
                            <stop stop-color="currentColor" stop-opacity=".33"/>
                            <stop offset="1" stop-color="currentColor" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path d="<?= e($curve) ?> L480 105 H0 Z" fill="url(#visit-fill)"/>
                    <path d="<?= e($curve) ?>" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round"/>
                </svg>
                <div class="desk-days">
                    <?php foreach ($dailyTrend as $day): ?>
                        <span title="<?= e($day['date']) ?>"><?= e($day['day']) ?><b><?= (int)$day['hits'] ?></b></span>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="desk-empty">Visitor data is unavailable.</p>
            <?php endif; ?>
        </section>
        <section class="desk-block">
            <header><h2>Inquiries</h2><span>Last 12 months</span></header>
            <?php if ($monthlyInquiries === null): ?>
                <p class="desk-empty">Inquiry history is unavailable.</p>
            <?php elseif (!array_sum(array_column($monthlyInquiries, 'count'))): ?>
                <div class="desk-zero">
                    <img src="<?= url('/fluffy/poster-wave.webp?v=7.1') ?>" alt="">
                    <p>No inquiries in the last year. New requests will appear here.</p>
                </div>
            <?php else: ?>
                <?php $peak = max(1, ...array_column($monthlyInquiries, 'count')); ?>
                <ol class="desk-chart" aria-label="Monthly inquiry counts">
                    <?php foreach ($monthlyInquiries as $month): ?>
                        <li title="<?= e($month['date']) ?>">
                            <span><?= $month['count'] ?></span>
                            <i style="height:<?= round($month['count'] / $peak * 100, 2) ?>%" aria-hidden="true"></i>
                            <span><?= e($month['label']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
        <?php $this->partial('partials/admin/activity-list', [
            'heading' => 'Recent inquiries', 'path' => '/admin/inquiries', 'items' => $recentInquiries,
            'primary' => 'name', 'secondary' => 'service', 'empty' => 'No inquiries yet.',
        ]); ?>
        <?php $this->partial('partials/admin/activity-list', [
            'heading' => 'Support tickets', 'path' => '/admin/crm/tickets', 'items' => $recentTickets,
            'primary' => 'subject', 'secondary' => 'client_company', 'empty' => 'No support tickets yet.',
        ]); ?>
    </div>
    <section class="desk-block">
        <header><h2>Portfolio</h2><a href="<?= url('/admin/projects/create') ?>">Add work ↗</a></header>
        <div class="desk-actions">
            <a href="<?= url('/admin/projects') ?>"><?= (int)$totalProjects ?> projects</a>
            <a href="<?= url('/admin/projects?category=software') ?>"><?= count($readyMadeProducts) ?> software products</a>
            <a href="<?= url('/admin/crm/tickets/create') ?>">New ticket ↗</a>
            <a href="<?= url('/admin/audit-logs') ?>">Audit logs ↗</a>
        </div>
    </section>
    <div class="desk-system">
        <span>CRM deal value $<?= number_format($totalPipelineValue) ?></span>
        <span>Database <?= (float)$dbLatencyMs ?> ms</span>
        <span><?= (int)$tableCount ?> tables</span>
        <span>Memory <?= (float)$memoryUsageMb ?> MB</span>
    </div>
</div>
