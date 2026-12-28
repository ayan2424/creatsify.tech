<?php
/** @var Core\View $this */
$this->layout('layouts/admin');
$status = $inquiry['status'] ?? 'new';
$badgeStyle = match($status) {
    'new' => 'background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);',
    'in_discussion' => 'background: rgba(245, 158, 11, 0.12); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);',
    'converted' => 'background: color-mix(in srgb,var(--accent) 12%,transparent); color: var(--accent); border: 1px solid color-mix(in srgb,var(--accent) 30%,transparent);',
    'closed' => 'background: rgba(163,178,199,0.12); color: #A3B2C7; border: 1px solid rgba(163,178,199,0.2);',
    default => 'background: var(--surface-hover); color: var(--muted); border: 1px solid var(--line);',
};
$phoneClean = clean_phone_number($inquiry['phone'] ?? '', false);
$waText = urlencode("Hello " . $inquiry['name'] . "! This is the Creatsify Studio leadership team reaching out regarding your project inquiry for " . $inquiry['project_type'] . ".");
?>

<div style="max-width: 900px;">
    <!-- Top Action Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <a href="<?= e(url('/admin/inquiries?'.$context)) ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px; min-height: 38px; padding: 8px 16px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Back to Inquiries</span>
            </a>
            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; <?= $badgeStyle ?>">
                <?= e(str_replace('_', ' ', $status)) ?>
            </span>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            <?php if (!empty($phoneClean)): ?>
                <a href="https://wa.me/<?= $phoneClean ?>?text=<?= $waText ?>" target="_blank" rel="noopener" class="crm-btn-action crm-btn-whatsapp" title="Open WhatsApp Direct">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <span>WhatsApp Client</span>
                </a>
                <a href="<?= url('/admin/whatsapp?phone=' . urlencode($phoneClean)) ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px; min-height: 38px; padding: 8px 14px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                    <span>In-Desk WhatsApp</span>
                </a>
                <a href="<?= url('/admin/sms?phone=' . urlencode($phoneClean)) ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px; min-height: 38px; padding: 8px 14px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <span>Send SMS</span>
                </a>
            <?php endif; ?>
            <a href="mailto:<?= e($inquiry['email']) ?>?subject=<?= urlencode('Regarding your inquiry on Creatsify Studio: ' . $inquiry['project_type']) ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; min-height: 38px; padding: 8px 16px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                <span>Reply via Email</span>
            </a>
            <?php if ($status!=='closed'): ?><form action="<?= url('/admin/inquiries/' . $inquiry['id'] . '/convert-to-client') ?>" method="POST" style="margin: 0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn" style="min-height: 38px; padding: 8px 16px; background: color-mix(in srgb,var(--accent) 18%,transparent); color: var(--adm-accent); border: 1px solid color-mix(in srgb,var(--accent) 45%,transparent); font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Convert to CRM Client</span>
                </button>
            </form><?php endif ?>
            <a href="<?= url('/admin/crm/tickets/create?client_name=' . urlencode($inquiry['name']) . '&client_email=' . urlencode($inquiry['email']) . '&client_phone=' . urlencode($inquiry['phone'] ?? '') . '&subject=' . urlencode($inquiry['project_type'] ?? 'Project Inquiry')) ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px; min-height: 38px; padding: 8px 14px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><line x1="12" y1="11" x2="12" y2="17"/><line x1="9" y1="14" x2="15" y2="14"/></svg>
                <span>Open Ticket</span>
            </a>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header" style="border-bottom: 1px solid var(--line); padding-bottom: 16px;">
            <div>
                <h3 class="card-title" style="font-size: 18px;">Inquiry #<?= $inquiry['id'] ?> &bull; <?= e($inquiry['name']) ?></h3>
                <span style="font-size: 12px; color: var(--muted);">Received on <?= date('F j, Y \a\t H:i', strtotime($inquiry['created_at'])) ?> &bull; Client IP: <?= e($inquiry['ip_address'] ?? 'Unknown') ?></span>
            </div>
        </div>

        <!-- Metadata Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; padding: 20px 0; border-bottom: 1px solid var(--line);">
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--muted); font-weight: 600; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">Client Name</span>
                <span style="font-size: 15px; color: var(--text); font-weight: 600;"><?= e($inquiry['name']) ?></span>
            </div>
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--muted); font-weight: 600; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">Email Address</span>
                <a href="mailto:<?= e($inquiry['email']) ?>" style="font-size: 14px; color: var(--accent); text-decoration: none; font-weight: 500;"><?= e($inquiry['email']) ?></a>
            </div>
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--muted); font-weight: 600; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">Phone / WhatsApp</span>
                <?php if (!empty($phoneClean)): ?>
                    <span style="font-size: 14px; color: #25D366; font-weight: 600;"><?= e(format_phone_display($inquiry['phone'])) ?></span>
                <?php else: ?>
                    <span style="font-size: 13px; color: var(--muted);">Not provided</span>
                <?php endif; ?>
            </div>
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--muted); font-weight: 600; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">Project Scope</span>
                <span style="font-size: 14px; font-weight: 600; color: var(--text);"><?= e($inquiry['project_type']) ?></span>
            </div>
        </div>

        <!-- Project Requirement Narrative -->
        <div style="padding-top: 20px;">
            <span style="font-size: 11px; text-transform: uppercase; color: var(--muted); font-weight: 600; letter-spacing: 0.05em; display: block; margin-bottom: 10px;">Client Requirements & Message</span>
            <div style="font-size: 14.5px; line-height: 1.7; color: var(--text); background: var(--bg); padding: 20px; border-radius: 8px; border: 1px solid var(--line); white-space: pre-wrap;">
                <?= nl2br(e($inquiry['message'])) ?>
            </div>
        </div>
    </div>

    <!-- Status Progression Card -->
    <div class="card" style="padding: 20px 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <h4 style="font-size: 14px; font-weight: 700; color: var(--text); margin: 0;">Lifecycle & Pipeline State</h4>
                <p style="font-size: 12px; color: var(--muted); margin: 4px 0 0 0;">Update the inquiry status to keep your CRM pipeline organized.</p>
            </div>

            <form action="<?= url('/admin/inquiries/' . $inquiry['id'] . '/status?'.e($context)) ?>" method="POST" style="display: flex; align-items: center; gap: 10px;">
                <?= csrf_field() ?>
                <input type="hidden" name="revision" value="<?= (int)$inquiry['revision'] ?>">
                <?php $next = \App\Models\Inquiry::NEXT[$status] ?? []; ?>
                <select aria-label="Next status" name="status" class="form-control" style="width:170px" <?= !$next?'disabled':'' ?>>
                    <?php if (!$next): ?><option>Converted</option><?php endif ?>
                    <?php foreach ($next as $state): ?>
                        <option value="<?= e($state) ?>"><?= e(\App\Models\Inquiry::STATES[$state]) ?></option>
                    <?php endforeach ?>
                </select>
                <button <?= !$next?'disabled':'' ?> type="submit"  class="btn btn-primary btn-sm" style="display: inline-flex; align-items: center; gap: 5px; font-size: 13px; font-weight: 600; min-height: 36px; padding: 6px 14px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Save Status</span>
                </button>
            </form>
        </div>
    </div>
</div>

<?php if ($history): ?>
<section class="card" style="padding:22px;margin-top:18px">
    <h2 class="card-title">Change history</h2>
    <?php foreach ($history as $event): ?>
        <p style="margin-top:12px"><?= e($event['description']) ?> · <?= e($event['name'] ?? 'Former teammate') ?>
            <small><?= e($event['created_at']) ?></small></p>
    <?php endforeach ?>
</section>
<?php endif ?>
