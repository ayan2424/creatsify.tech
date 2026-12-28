<?php
$this->layout('layouts/admin');
$health = !$enabled?'Inline alerts':(!$worker?'Waiting for first run':($worker['age']>180?'Worker overdue':'Worker active'));
?>
<link rel="stylesheet" href="<?= asset_v('css/integrations.css') ?>">
<div class="integration-page">
    <header class="content-header">
        <h1 class="page-title">Integrations</h1>
        <a class="btn btn-secondary" href="/admin/settings">Settings</a>
    </header>
    <section class="integration-summary">
        <div><span>Staff notifications</span><strong><?= e($health) ?></strong></div>
        <div><span>Last worker run</span><strong><?= e($worker['heartbeat'] ?? 'No runs yet') ?></strong></div>
        <div><span>Pending</span><strong><?= (int)$pending['jobs'] ?></strong></div>
        <div><span>Oldest pending</span><strong><?= e($pending['oldest'] ?? '—') ?></strong></div>
    </section>
    <?php if ($enabled && (!$worker || $worker['age']>180)): ?>
        <p role="alert">Check the one-minute aaPanel task for tools/staff-alerts.php. Queued alerts are waiting for a worker.</p>
    <?php elseif (!$enabled && $pending['jobs']): ?>
        <p role="alert">Queued jobs remain on hold while the worker is disabled.</p>
    <?php endif ?>
    <h2>Channels</h2>
    <p>Configuration checks use saved settings. No test messages are sent.</p>
    <?php foreach ($channels as $key=>[$label,$state,$tab]): ?>
        <div class="integration-row">
            <strong><?= e($label) ?></strong>
            <div><?= e($state) ?>
                <?php if (!empty($activity[$key])): ?>
                    <small>Latest message · <?= e(\App\Helpers\MessageChannel::label($activity[$key]['status']).' · '.$activity[$key]['created_at']) ?></small>
                <?php endif ?>
                <?php if (isset($accepted[$key])): ?><small>Last worker submission · <?= e($accepted[$key]) ?></small><?php endif ?>
            </div>
            <?php if ($tab): ?><a href="/admin/settings?tab=<?= e($tab) ?>">Configure</a><?php endif ?>
        </div>
    <?php endforeach ?>
    <h2>Staff alert queue</h2>
    <p>Submitted means the provider accepted the request. Check uncertain outcomes in the provider dashboard. Only paused jobs can be resumed.</p>
    <?php if (!$jobs): ?><p>No queued alerts yet.</p><?php endif ?>
    <?php foreach ($jobs as $job): ?>
        <div class="integration-row">
            <strong><?= e(ucfirst($job['event_name']).' #'.$job['record_id']) ?><small><?= e(ucfirst($job['channel'])) ?></small></strong>
            <div><?= e(ucfirst($job['state'])) ?> · <?= (int)$job['attempts'] ?> attempts
                <small><?= $job['next_at']?'Next run · '.e($job['next_at']):'Updated · '.e($job['updated_at']) ?></small>
            </div>
            <?php if ($enabled && $job['state']==='paused'): ?>
                <form method="post" action="/admin/integrations/<?= (int)$job['id'] ?>/resume">
                    <?= csrf_field() ?><button type="submit" class="btn btn-secondary">Resume</button>
                </form>
            <?php endif ?>
        </div>
    <?php endforeach ?>
</div>
