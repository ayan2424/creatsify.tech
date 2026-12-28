<?php
$this->layout('layouts/admin', ['meta_title' => 'Dashboard | Creatsify']);
$projects = $deliveryMetrics['counts'];
$hour = (int)date('G');
$greeting = $hour<12?'Good morning':($hour<18?'Good afternoon':'Good evening');
$person = preg_split('/\s+/',trim(auth()['name'] ?? ''))[0];
$metrics = [
    ['inbox','New inquiries', $newInquiries, "$totalInquiries total inquiries", '/admin/inquiries?status=new'],
    ['ticket','Open tickets', $openTicketsCount, 'Support queue', '/admin/crm/tickets?status=unresolved'],
    ['tasks','Open tasks', $deliveryMetrics['open_tasks'], $deliveryMetrics['overdue_tasks'].' overdue', '/admin/agency-projects'],
    ['clients','CRM contacts', $crmStageCounts['all'] ?? 0, ($crmStageCounts['active_client'] ?? 0).' active clients', '/admin/crm/clients'],
    ['project','In delivery',$projects['active'] ?? 0,($projects['planning'] ?? 0).' in planning','/admin/agency-projects?status=active'],
    ['done','Delivered',$projects['delivered'] ?? 0,'Projects completed','/admin/agency-projects?status=delivered'],
    ['discuss','Waiting chats',$waitingChats,'Need a teammate','/admin/chat'],
    ['views','Views today',$stats['today_visits'] ?? '—','Website traffic','/admin/analytics'],
];
$trends['views'] = array_column($dailyTrend,'hits');
$quick = [
    ['/admin/crm/clients/create','Add client','M16 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8m10 4v6m-3-3h6'],
    ['/admin/crm/tickets/create','New ticket','M3 5h18v5a2 2 0 0 0 0 4v5H3v-5a2 2 0 0 0 0-4z M15 5v2m0 4v2m0 4v2'],
    ['/admin/crm/notes','Notes','M4 3h16v13l-5 5H4z M14 21v-6h6M8 8h8M8 12h4'],
    ['/admin/analytics','Analytics','M3 3v18h18M8 16v-5m5 5V6m5 10V9'],
];
?>
<div class="desk-dashboard">
    <header class="content-header desk-welcome desk-card">
        <div>
            <h1 class="page-title"><?= e($greeting.($person?', '.$person:'')) ?></h1>
            <p class="page-subtitle">Studio overview · <?= date('l, j F Y') ?></p>
        </div>
        <a class="btn btn-primary" href="/admin/agency-projects/create">
            <svg class="desk-external" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2v12M2 8h12"/></svg> New project
        </a>
        <nav class="desk-shortcuts" aria-label="Quick actions">
            <?php foreach ($quick as [$href,$text,$icon]): ?>
                <a href="<?= e($href) ?>"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="<?= $icon ?>"/></svg><?= e($text) ?></a>
            <?php endforeach ?>
        </nav>
    </header>
    <?php $this->partial('partials/admin/metrics',['cards'=>$metrics,'trends'=>$trends]); ?>
    <?php if ($priorities !== null): $this->partial('partials/admin/priorities', $priorities); endif ?>
    <div class="desk-panels">
        <?php $this->partial('partials/admin/distribution',[
            'heading'=>'Project status','unit'=>'projects','mode'=>'Ring',
            'segments'=>['Planning'=>$projects['planning'] ?? 0,'Active'=>$projects['active'] ?? 0,
                'On hold'=>$projects['on_hold'] ?? 0,'Delivered'=>$projects['delivered'] ?? 0,'Archived'=>$projects['archived'] ?? 0],
        ]); ?>
        <?php $this->partial('partials/admin/distribution',[
            'heading'=>'Client pipeline','unit'=>'contacts','mode'=>'Bars',
            'segments'=>['Leads'=>$crmStageCounts['lead'] ?? 0,'Discovery'=>$crmStageCounts['discovery'] ?? 0,
                'Proposals'=>$crmStageCounts['proposal_sent'] ?? 0,'Signed'=>$crmStageCounts['contract_signed'] ?? 0,
                'Active or retained'=>($crmStageCounts['active_client'] ?? 0)+($crmStageCounts['retained'] ?? 0),
                'Churned'=>$crmStageCounts['churned'] ?? 0],
        ]); ?>
        <section class="desk-block desk-traffic">
            <header><h2>Website activity</h2><a href="<?= url('/admin/analytics') ?>">Full analytics<svg class="desk-external" aria-hidden="true" viewBox="0 0 16 16"><path d="M3 13 13 3M4 3h9v9"/></svg></a></header>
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
            'primary' => 'name', 'secondary' => 'project_type', 'empty' => 'No inquiries yet.',
        ]); ?>
        <?php $this->partial('partials/admin/activity-list', [
            'heading' => 'Support tickets', 'path' => '/admin/crm/tickets', 'items' => $recentTickets,
            'primary' => 'subject', 'secondary' => 'client_company', 'empty' => 'No support tickets yet.',
        ]); ?>
    </div>
    <section class="desk-block">
        <header><h2>Portfolio</h2><a href="<?= url('/admin/projects/create') ?>">Add work<svg class="desk-external" aria-hidden="true" viewBox="0 0 16 16"><path d="M3 13 13 3M4 3h9v9"/></svg></a></header>
        <div class="desk-actions">
            <a href="<?= url('/admin/projects') ?>"><?= (int)$totalProjects ?> projects</a>
            <a href="<?= url('/admin/projects?category=software') ?>"><?= count($readyMadeProducts) ?> software products</a>
            <a href="<?= url('/admin/audit-logs') ?>">Audit logs<svg class="desk-external" aria-hidden="true" viewBox="0 0 16 16"><path d="M3 13 13 3M4 3h9v9"/></svg></a>
        </div>
    </section>
    <div class="desk-system">
        <span>CRM deal value $<?= number_format($totalPipelineValue) ?></span>
        <span>Database <?= (float)$dbLatencyMs ?> ms</span>
        <span><?= (int)$tableCount ?> tables</span>
        <span>Memory <?= (float)$memoryUsageMb ?> MB</span>
    </div>
</div>
<script defer src="<?= asset_v('js/breakdown.js') ?>"></script>
