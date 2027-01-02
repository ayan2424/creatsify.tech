<?php
declare(strict_types=1);
namespace App\Models;

use App\Controllers\GumroadWebhookController;
use App\Helpers\{DeskAccess,DeskRows};
use App\Payments\Orders;

/**
 * Operational activity and ledger-backed business performance.
 * A CRM transfer, deal estimate or delivered project is never counted as paid cash.
 */
final class BusinessReport
{
    public static function money(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $abs = abs($minor);
        return sprintf('%s%d.%02d', $sign, intdiv($abs, 100), $abs % 100);
    }

    private static function buckets(string $interval, ?\DateTimeImmutable $today = null): array
    {
        $today ??= new \DateTimeImmutable('today');
        $monthly = $interval === 'month';
        $anchor = $today->modify($monthly ? 'first day of this month' : 'monday this week');
        $unit = $monthly ? 'month' : 'week';
        $start = $anchor->modify("-5 $unit");
        $keys = [];
        for ($i = 0; $i < 6; $i++) {
            $day = $start->modify("+$i $unit");
            $keys[$day->format($monthly ? 'Y-m' : 'o-W')] = [
                'from' => $day->format('Y-m-d'),
                'to' => min($today, $day->modify("+1 $unit -1 day"))->format('Y-m-d'),
            ];
        }
        return [
            'today' => $today,
            'start' => $start,
            'until' => $today->modify('+1 day'),
            'format' => $monthly ? '%Y-%m' : '%x-%v',
            'keys' => $keys,
        ];
    }

    public static function periods(string $interval, ?\DateTimeImmutable $today = null): array
    {
        $meta = self::buckets($interval, $today);
        $keys = [];
        foreach ($meta['keys'] as $k => $range) {
            $keys[$k] = $range + ['leads' => 0, 'transfers' => 0, 'started' => 0, 'delivered' => 0, 'replies' => 0];
        }
        $params = [$meta['start']->format('Y-m-d'), $meta['until']->format('Y-m-d')];
        $format = $meta['format'];
        foreach ([
            'leads' => ['inquiries', 'created_at', 'archived_at IS NULL'],
            'transfers' => ['crm_clients', 'created_at', 'inquiry_id IS NOT NULL'],
            'started' => ['agency_projects', 'created_at', '1=1'],
            'delivered' => ['agency_projects', 'delivered_at', "status='delivered'"],
            'replies' => ['chat_messages m', 'created_at', "sender_type='admin' AND NOT EXISTS
                (SELECT 1 FROM chat_messages earlier WHERE earlier.session_id=m.session_id
                 AND earlier.sender_type='admin' AND earlier.id<m.id)"],
        ] as $metric => [$table, $column, $filter]) {
            $sql = "SELECT DATE_FORMAT($column,'$format') period_key, COUNT(*) hits FROM $table
                WHERE $column>=? AND $column<? AND $filter GROUP BY period_key";
            foreach (db()->fetchAll($sql, $params) as $row) {
                if (isset($keys[$row['period_key']])) {
                    $keys[$row['period_key']][$metric] = (int)$row['hits'];
                }
            }
        }
        return array_reverse(array_values($keys));
    }

    /**
     * Full P1.5 performance report: operational periods plus permission-gated
     * proposal outcomes and P2-ledger financial metrics separated strictly by currency.
     */
    public static function performance(string $interval, ?\DateTimeImmutable $today = null): array
    {
        $meta = self::buckets($interval, $today);
        $periods = self::periods($interval, $meta['today']);
        $proposals = self::proposalSummary($meta);
        $finance = self::financeSummary($meta);
        return [
            'window' => [
                'interval' => $interval,
                'from' => $meta['start']->format('Y-m-d'),
                'to' => $meta['today']->format('Y-m-d'),
            ],
            'periods' => $periods,
            'proposals' => $proposals,
            'finance' => $finance,
            'can_export' => DeskAccess::can('analytics.export') || DeskAccess::can('billing.export'),
        ];
    }

    /** Flatten the performance report into period rows suitable for CSV export. */
    public static function exportRows(string $interval, ?\DateTimeImmutable $today = null): array
    {
        $report = self::performance($interval, $today);
        $columns = ['from', 'to', 'leads', 'transfers', 'started', 'delivered', 'replies'];
        $rows = $report['periods'];
        $includeProposals = $report['proposals'] !== null;
        if ($includeProposals) {
            $columns[] = 'won';
            $columns[] = 'lost';
            $byPeriod = [];
            foreach ($report['proposals']['periods'] as $p) {
                $byPeriod[$p['from']] = $p;
            }
            foreach ($rows as &$row) {
                $match = $byPeriod[$row['from']] ?? ['won' => 0, 'lost' => 0];
                $row['won'] = $match['won'];
                $row['lost'] = $match['lost'];
            }
            unset($row);
        }
        $includeFinance = $report['finance'] !== null && DeskAccess::can('billing.export');
        if ($includeFinance && !empty($report['finance']['currencies'])) {
            $currencies = $report['finance']['currencies'];
            $periodFin = [];
            foreach ($report['finance']['periods'] as $p) {
                $periodFin[$p['from']] = $p['by_currency'];
            }
            foreach ($currencies as $cur) {
                $columns[] = 'received_' . $cur;
                $columns[] = 'expenses_' . $cur;
                $columns[] = 'current_mrr_' . $cur;
                $columns[] = 'next_renewals_30d_' . $cur;
            }
            $snapshot = array_column($report['finance']['summary'],null,'currency');
            // Only the latest row carries current values. We have no historical schedule snapshots.
            foreach ($rows as &$row) {
                $bucket = $periodFin[$row['from']] ?? [];
                foreach ($currencies as $cur) {
                    $row['received_' . $cur] = $bucket[$cur]['received'] ?? '0.00';
                    $row['expenses_' . $cur] = $bucket[$cur]['expenses'] ?? '0.00';
                    $current = $row['to'] === $report['window']['to'];
                    $row['current_mrr_' . $cur] = $current ? $snapshot[$cur]['mrr'] : '';
                    $row['next_renewals_30d_' . $cur] = $current ? $snapshot[$cur]['renewal_forecast'] : '';
                }
            }
            unset($row);
        }
        return ['columns' => $columns, 'rows' => $rows];
    }

    private static function proposalSummary(array $meta): ?array
    {
        if (!DeskAccess::can('proposals.view')) return null;
        $scope = DeskAccess::scope('proposals');
        if ($scope === 'none') return null;
        $uid = (int)auth_id();
        if ($scope === 'assigned' && $uid <= 0) return null;

        Proposal::ensure();
        $fromTs = $meta['start']->setTime(0, 0, 0)->getTimestamp();
        $untilTs = $meta['until']->setTime(0, 0, 0)->getTimestamp();
        $join = $scope === 'assigned'
            ? ' JOIN crm_clients c ON c.id=v.client_id AND c.assigned_to=?'
            : '';
        $baseParams = $scope === 'assigned' ? [$uid, $fromTs, $untilTs] : [$fromTs, $untilTs];

        $counts = db()->fetchAll(
            "SELECT r.state, COUNT(*) AS hits
             FROM proposal_reviews r
             JOIN proposal_versions v ON v.id=r.version_id $join
             WHERE r.verified IS NOT NULL AND r.closed>=? AND r.closed<?
               AND r.state IN ('accepted','declined','changes')
             GROUP BY r.state",
            $baseParams
        );
        $byState = ['accepted' => 0, 'declined' => 0, 'changes' => 0];
        foreach ($counts as $row) {
            if (isset($byState[$row['state']])) $byState[$row['state']] = (int)$row['hits'];
        }
        $won = $byState['accepted'];
        $lost = $byState['declined'];
        $changes = $byState['changes'];
        $decided = $won + $lost;
        $winRate = $decided > 0 ? round((100 * $won) / $decided, 1) : null;

        $avgRows = db()->fetchAll(
            "SELECT CONVERT(v.currency USING utf8mb4) COLLATE utf8mb4_unicode_ci AS currency,
                    COUNT(*) AS deals, SUM(v.total_minor) AS total_minor
             FROM proposal_reviews r
             JOIN proposal_versions v ON v.id=r.version_id $join
             WHERE r.state='accepted' AND r.verified IS NOT NULL AND r.closed>=? AND r.closed<?
             GROUP BY currency ORDER BY currency",
            $baseParams
        );
        $averages = [];
        foreach ($avgRows as $row) {
            $deals = (int)$row['deals'];
            $total = (int)$row['total_minor'];
            $avg = $deals > 0 ? intdiv($total, $deals) : 0;
            $averages[] = [
                'currency' => $row['currency'],
                'deals' => $deals,
                'total_minor' => $total,
                'total' => self::money($total),
                'average_minor' => $avg,
                'average' => self::money($avg),
            ];
        }

        $format = $meta['format'];
        $periodMap = [];
        foreach ($meta['keys'] as $k => $range) {
            $periodMap[$k] = $range + ['won' => 0, 'lost' => 0];
        }
        $periodRows = db()->fetchAll(
            "SELECT DATE_FORMAT(FROM_UNIXTIME(r.closed), '$format') AS period_key,
                    SUM(CASE WHEN r.state='accepted' THEN 1 ELSE 0 END) AS won,
                    SUM(CASE WHEN r.state='declined' THEN 1 ELSE 0 END) AS lost
             FROM proposal_reviews r
             JOIN proposal_versions v ON v.id=r.version_id $join
             WHERE r.verified IS NOT NULL AND r.closed>=? AND r.closed<?
               AND r.state IN ('accepted','declined')
             GROUP BY period_key",
            $baseParams
        );
        foreach ($periodRows as $row) {
            if (isset($periodMap[$row['period_key']])) {
                $periodMap[$row['period_key']]['won'] = (int)$row['won'];
                $periodMap[$row['period_key']]['lost'] = (int)$row['lost'];
            }
        }

        return [
            'won' => $won,
            'lost' => $lost,
            'changes' => $changes,
            'win_rate' => $winRate,
            'averages' => $averages,
            'periods' => array_reverse(array_values($periodMap)),
        ];
    }

    private static function financeSummary(array $meta): ?array
    {
        if (!DeskAccess::can('billing.view')) return null;
        $scope = DeskAccess::scope('billing');
        if ($scope === 'none') return null;
        $uid = (int)auth_id();
        if ($scope === 'assigned' && $uid <= 0) return null;

        Billing::ensure();
        Orders::ensure();
        GumroadWebhookController::ensure();
        ClientHistory::ensure();

        $canCost = DeskAccess::can('delivery-finance.view') && DeskAccess::scope('delivery-finance') !== 'none';
        $costScope = $canCost ? DeskAccess::scope('delivery-finance') : 'none';
        if ($costScope === 'assigned' && $uid <= 0) $canCost = false;
        if ($canCost) {
            AgencyProject::ensureSchema();
            Delivery::ensure();
        }

        $from = $meta['start']->format('Y-m-d 00:00:00');
        $until = $meta['until']->format('Y-m-d 00:00:00');
        $fromDate = $meta['start']->format('Y-m-d');
        $untilDate = $meta['until']->format('Y-m-d');
        $todayDate = $meta['today']->format('Y-m-d');
        $format = $meta['format'];

        $clientJoin = $scope === 'assigned'
            ? ' JOIN crm_clients c ON c.id=i.client_id AND c.assigned_to=?'
            : '';
        $scopeArgs = $scope === 'assigned' ? [$uid] : [];
        $curExpr = "CONVERT(i.currency USING utf8mb4) COLLATE utf8mb4_unicode_ci";
        $gCurExpr = "CONVERT(g.currency USING utf8mb4) COLLATE utf8mb4_unicode_ci";
        $pCurExpr = "CONVERT(p.currency USING utf8mb4) COLLATE utf8mb4_unicode_ci";

        $ledger = [];
        $touch = static function (string $cur) use (&$ledger, $canCost): void {
            if (isset($ledger[$cur])) return;
            $ledger[$cur] = [
                'currency' => $cur,
                'invoice_net_minor' => 0,
                'software_net_minor' => 0,
                'received_minor' => 0,
                'recurring_minor' => 0,
                'recurring_schedules' => 0,
                'mrr_minor' => 0,
                'renewal_forecast_minor' => 0,
                'outstanding_minor' => 0,
                'overdue_minor' => 0,
                'open_invoices' => 0,
                'expenses_minor' => 0,
                'paid_orders' => 0,
                'labor_cost_minor' => $canCost ? 0 : null,
                'unpriced_entries' => $canCost ? 0 : null,
            ];
        };

        // 1. Invoice cash receipts, refunds and recorded ledger expenses inside the window.
        foreach (db()->fetchAll(
            "SELECT $curExpr AS currency,
                    SUM(CASE WHEN e.kind='payment' THEN e.amount_minor WHEN e.kind='refund' THEN -e.amount_minor ELSE 0 END) AS invoice_net_minor,
                    SUM(CASE WHEN e.kind='expense' THEN e.amount_minor ELSE 0 END) AS expenses_minor
             FROM billing_entries e
             JOIN billing_invoices i ON i.id=e.invoice_id $clientJoin
             WHERE i.cancelled=0 AND e.kind IN ('payment','refund','expense')
               AND e.created_at>=? AND e.created_at<?
             GROUP BY currency",
            [...$scopeArgs, $from, $until]
        ) as $row) {
            $cur = $row['currency'];
            $touch($cur);
            $ledger[$cur]['invoice_net_minor'] = (int)$row['invoice_net_minor'];
            $ledger[$cur]['expenses_minor'] = (int)$row['expenses_minor'];
        }
        foreach (db()->fetchAll(
            "SELECT currency, COUNT(*) AS paid_invoices FROM (
                SELECT $curExpr AS currency, i.id
                FROM billing_entries e
                JOIN billing_invoices i ON i.id=e.invoice_id $clientJoin
                WHERE i.cancelled=0 AND e.kind IN ('payment','refund')
                  AND e.created_at>=? AND e.created_at<?
                GROUP BY currency, i.id
                HAVING SUM(CASE WHEN e.kind='payment' THEN e.amount_minor ELSE -e.amount_minor END) > 0
            ) settled GROUP BY currency",
            [...$scopeArgs, $from, $until]
        ) as $row) {
            $cur = $row['currency'];
            $touch($cur);
            $ledger[$cur]['paid_orders'] += (int)$row['paid_invoices'];
        }

        // 2. Verified non-revoked Gumroad software sales inside the window.
        $gumroadJoin = $scope === 'assigned'
            ? ' JOIN client_purchases cp ON cp.sale_id=g.sale_id JOIN crm_clients c ON c.id=cp.client_id AND c.assigned_to=?'
            : '';
        foreach (db()->fetchAll(
            "SELECT $gCurExpr AS currency,
                    COALESCE(SUM(g.amount_minor),0) AS software_net_minor,
                    COUNT(*) AS sales_count
             FROM gumroad_sales g $gumroadJoin
             WHERE g.revoked=0 AND g.created_at>=? AND g.created_at<?
             GROUP BY currency",
            [...$scopeArgs, $from, $until]
        ) as $row) {
            $cur = $row['currency'];
            $touch($cur);
            $ledger[$cur]['software_net_minor'] = (int)$row['software_net_minor'];
            $ledger[$cur]['paid_orders'] += (int)$row['sales_count'];
        }

        // 3. Recurring billing receipts inside the window + active recurring schedules.
        foreach (db()->fetchAll(
            "SELECT $curExpr AS currency,
                    SUM(CASE WHEN e.kind='payment' THEN e.amount_minor WHEN e.kind='refund' THEN -e.amount_minor ELSE 0 END) AS recurring_minor
             FROM billing_entries e
             JOIN billing_invoices i ON i.id=e.invoice_id $clientJoin
             WHERE i.cancelled=0 AND e.kind IN ('payment','refund')
               AND e.created_at>=? AND e.created_at<?
               AND (EXISTS (SELECT 1 FROM payment_cycles pc WHERE pc.invoice_id=i.id)
                    OR EXISTS (SELECT 1 FROM payment_renewals pr WHERE pr.invoice_id=i.id))
             GROUP BY currency",
            [...$scopeArgs, $from, $until]
        ) as $row) {
            $cur = $row['currency'];
            $touch($cur);
            $ledger[$cur]['recurring_minor'] = (int)$row['recurring_minor'];
        }
        foreach (db()->fetchAll(
            "SELECT $curExpr AS currency, COUNT(*) AS schedules,
                    ROUND(SUM((CASE WHEN JSON_VALID(i.snapshot)
                        THEN COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(i.snapshot,'$.subtotal')) AS DECIMAL(20,0)),i.total_minor)
                        ELSE i.total_minor END) * (12 DIV pc.months)) / 12) AS monthly,
                    SUM(CASE WHEN pc.next_due>=? AND pc.next_due<? THEN i.total_minor ELSE 0 END) AS upcoming
             FROM payment_cycles pc
             JOIN billing_invoices i ON i.id=pc.invoice_id $clientJoin
             WHERE pc.enabled=1 AND i.cancelled=0 AND pc.months IN (1,3,12)
             GROUP BY currency",
            [$todayDate, $meta['today']->modify('+30 days')->format('Y-m-d'), ...$scopeArgs]
        ) as $row) {
            $cur = $row['currency'];
            $touch($cur);
            $ledger[$cur]['recurring_schedules'] = (int)$row['schedules'];
            $ledger[$cur]['mrr_minor'] = (int)$row['monthly'];
            $ledger[$cur]['renewal_forecast_minor'] = (int)$row['upcoming'];
        }

        // 4. Current point-in-time outstanding and overdue receivables.
        foreach (db()->fetchAll(
            "SELECT $curExpr AS currency,
                    SUM(i.total_minor - i.paid_minor - i.credit_minor) AS outstanding_minor,
                    SUM(CASE WHEN i.due_date<? THEN i.total_minor - i.paid_minor - i.credit_minor ELSE 0 END) AS overdue_minor,
                    COUNT(*) AS open_invoices
             FROM billing_invoices i $clientJoin
             WHERE i.cancelled=0 AND (i.total_minor - i.paid_minor - i.credit_minor) > 0
             GROUP BY currency",
            [...$scopeArgs, $todayDate]
        ) as $row) {
            $cur = $row['currency'];
            $touch($cur);
            $ledger[$cur]['outstanding_minor'] = (int)$row['outstanding_minor'];
            $ledger[$cur]['overdue_minor'] = (int)$row['overdue_minor'];
            $ledger[$cur]['open_invoices'] = (int)$row['open_invoices'];
        }

        // 5. Delivery labor cost inside the window (requires delivery-finance.view).
        $deliveryScopeSql = '';
        $deliveryScopeArgs = [];
        if ($canCost) {
            if ($costScope === 'assigned') {
                $deliveryScopeSql = ' AND p.id IN (SELECT m.agency_project_id FROM agency_project_members m
                    JOIN team_members tm ON tm.id=m.team_member_id
                    WHERE tm.user_id=? AND tm.is_active=1 AND m.unassigned_at IS NULL)';
                $deliveryScopeArgs[] = $uid;
            }
            if ($scope === 'assigned') {
                $deliveryScopeSql .= ' AND p.client_id IN (SELECT id FROM crm_clients WHERE assigned_to=?)';
                $deliveryScopeArgs[] = $uid;
            }
            foreach (db()->fetchAll(
                "SELECT $pCurExpr AS currency,
                        COALESCE(SUM(t.cost_minor),0) AS labor_cost_minor,
                        SUM(CASE WHEN t.cost_minor IS NULL THEN 1 ELSE 0 END) AS unpriced_entries
                 FROM delivery_time t
                 JOIN agency_projects p ON p.id=t.project_id
                 WHERE t.work_date>=? AND t.work_date<? $deliveryScopeSql
                 GROUP BY currency",
                [$fromDate, $untilDate, ...$deliveryScopeArgs]
            ) as $row) {
                $cur = $row['currency'];
                $touch($cur);
                $ledger[$cur]['labor_cost_minor'] = (int)$row['labor_cost_minor'];
                $ledger[$cur]['unpriced_entries'] = (int)$row['unpriced_entries'];
            }
        }

        ksort($ledger);
        $summary = [];
        foreach ($ledger as $cur => $row) {
            $received = $row['invoice_net_minor'] + $row['software_net_minor'];
            $avgMinor = ($row['paid_orders'] > 0 && $received > 0) ? intdiv($received, $row['paid_orders']) : null;
            $grossMinor = null;
            $marginRate = null;
            if ($canCost && $received > 0 && $row['unpriced_entries'] === 0) {
                $grossMinor = $received - $row['expenses_minor'] - (int)$row['labor_cost_minor'];
                $marginRate = round((100 * $grossMinor) / $received, 1);
            }
            $summary[] = [
                'currency' => $cur,
                'invoice_net_minor' => $row['invoice_net_minor'],
                'invoice_net' => self::money($row['invoice_net_minor']),
                'software_net_minor' => $row['software_net_minor'],
                'software_net' => self::money($row['software_net_minor']),
                'received_minor' => $received,
                'received' => self::money($received),
                'recurring_minor' => $row['recurring_minor'],
                'recurring' => self::money($row['recurring_minor']),
                'recurring_schedules' => $row['recurring_schedules'],
                'mrr' => self::money($row['mrr_minor']),
                'renewal_forecast' => self::money($row['renewal_forecast_minor']),
                'outstanding_minor' => $row['outstanding_minor'],
                'outstanding' => self::money($row['outstanding_minor']),
                'overdue_minor' => $row['overdue_minor'],
                'overdue' => self::money($row['overdue_minor']),
                'open_invoices' => $row['open_invoices'],
                'expenses_minor' => $row['expenses_minor'],
                'expenses' => self::money($row['expenses_minor']),
                'paid_orders' => $row['paid_orders'],
                'average_order_minor' => $avgMinor,
                'average_order' => $avgMinor !== null ? self::money($avgMinor) : null,
                'labor_cost_minor' => $row['labor_cost_minor'],
                'labor_cost' => $row['labor_cost_minor'] !== null ? self::money($row['labor_cost_minor']) : null,
                'unpriced_entries' => $row['unpriced_entries'],
                'gross_margin_minor' => $grossMinor,
                'gross_margin' => $grossMinor !== null ? self::money($grossMinor) : null,
                'margin_rate' => $marginRate,
            ];
        }

        // 6. Revenue breakdowns by client, service/product, and client source/campaign (per currency).
        $byClient = self::formatBreakdown(db()->fetchAll(
            "SELECT label, currency, SUM(net_minor) AS net_minor FROM (
                SELECT CONVERT(c.name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS label,
                       $curExpr AS currency,
                       SUM(CASE WHEN e.kind='payment' THEN e.amount_minor ELSE -e.amount_minor END) AS net_minor
                FROM billing_entries e
                JOIN billing_invoices i ON i.id=e.invoice_id
                JOIN crm_clients c ON c.id=i.client_id" . ($scope === 'assigned' ? ' AND c.assigned_to=?' : '') . "
                WHERE i.cancelled=0 AND e.kind IN ('payment','refund') AND e.created_at>=? AND e.created_at<?
                GROUP BY c.id, c.name, currency
                UNION ALL
                SELECT CONVERT(c.name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS label,
                       $gCurExpr AS currency,
                       SUM(g.amount_minor) AS net_minor
                FROM gumroad_sales g
                JOIN client_purchases cp ON cp.sale_id=g.sale_id
                JOIN crm_clients c ON c.id=cp.client_id" . ($scope === 'assigned' ? ' AND c.assigned_to=?' : '') . "
                WHERE g.revoked=0 AND g.created_at>=? AND g.created_at<?
                GROUP BY c.id, c.name, currency
            ) combined GROUP BY label, currency HAVING net_minor > 0 ORDER BY net_minor DESC, label LIMIT 10",
            [...$scopeArgs, $from, $until, ...$scopeArgs, $from, $until]
        ));

        $byService = self::formatBreakdown(db()->fetchAll(
            "SELECT label, currency, SUM(net_minor) AS net_minor FROM (
                SELECT CONVERT(COALESCE(NULLIF(TRIM(p.project_type),''),'Direct billing') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS label,
                       $curExpr AS currency,
                       SUM(CASE WHEN e.kind='payment' THEN e.amount_minor ELSE -e.amount_minor END) AS net_minor
                FROM billing_entries e
                JOIN billing_invoices i ON i.id=e.invoice_id $clientJoin
                LEFT JOIN agency_projects p ON p.id=i.project_id
                WHERE i.cancelled=0 AND e.kind IN ('payment','refund') AND e.created_at>=? AND e.created_at<?
                GROUP BY label, currency
                UNION ALL
                SELECT CONVERT(COALESCE(NULLIF(TRIM(pr.title),''),'Software licenses') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS label,
                       $gCurExpr AS currency,
                       SUM(g.amount_minor) AS net_minor
                FROM gumroad_sales g $gumroadJoin
                LEFT JOIN projects pr ON pr.id=g.project_id
                WHERE g.revoked=0 AND g.created_at>=? AND g.created_at<?
                GROUP BY label, currency
            ) combined GROUP BY label, currency HAVING net_minor > 0 ORDER BY net_minor DESC, label LIMIT 10",
            [...$scopeArgs, $from, $until, ...$scopeArgs, $from, $until]
        ));

        $bySource = self::formatBreakdown(db()->fetchAll(
            "SELECT label, currency, SUM(net_minor) AS net_minor FROM (
                SELECT CONVERT(COALESCE(NULLIF(TRIM(c.source),''),'Direct') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS label,
                       $curExpr AS currency,
                       SUM(CASE WHEN e.kind='payment' THEN e.amount_minor ELSE -e.amount_minor END) AS net_minor
                FROM billing_entries e
                JOIN billing_invoices i ON i.id=e.invoice_id
                JOIN crm_clients c ON c.id=i.client_id" . ($scope === 'assigned' ? ' AND c.assigned_to=?' : '') . "
                WHERE i.cancelled=0 AND e.kind IN ('payment','refund') AND e.created_at>=? AND e.created_at<?
                GROUP BY label, currency
                UNION ALL
                SELECT CONVERT(COALESCE(NULLIF(TRIM(c.source),''),'Gumroad Direct Store') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS label,
                       $gCurExpr AS currency,
                       SUM(g.amount_minor) AS net_minor
                FROM gumroad_sales g
                " . ($scope === 'assigned'
                    ? 'JOIN client_purchases cp ON cp.sale_id=g.sale_id JOIN crm_clients c ON c.id=cp.client_id AND c.assigned_to=?'
                    : 'LEFT JOIN client_purchases cp ON cp.sale_id=g.sale_id LEFT JOIN crm_clients c ON c.id=cp.client_id') . "
                WHERE g.revoked=0 AND g.created_at>=? AND g.created_at<?
                GROUP BY label, currency
            ) combined GROUP BY label, currency HAVING net_minor > 0 ORDER BY net_minor DESC, label LIMIT 10",
            [...$scopeArgs, $from, $until, ...$scopeArgs, $from, $until]
        ));

        // 7. Project profitability (only when user has billing + delivery-finance + agency-projects).
        $projects = [];
        if ($canCost && DeskAccess::can('agency-projects.view')) {
            $projWhere = DeskRows::where('agency-projects');
            $billByProj = [];
            foreach (db()->fetchAll(
                "SELECT i.project_id,
                        SUM(CASE WHEN e.kind='payment' THEN e.amount_minor WHEN e.kind='refund' THEN -e.amount_minor ELSE 0 END) AS received_minor,
                        SUM(CASE WHEN e.kind='expense' THEN e.amount_minor ELSE 0 END) AS expenses_minor
                 FROM billing_entries e
                 JOIN billing_invoices i ON i.id=e.invoice_id $clientJoin
                 WHERE i.cancelled=0 AND i.project_id IS NOT NULL
                   AND e.kind IN ('payment','refund','expense')
                   AND e.created_at>=? AND e.created_at<?
                 GROUP BY i.project_id",
                [...$scopeArgs, $from, $until]
            ) as $row) {
                $billByProj[(int)$row['project_id']] = [
                    'received_minor' => (int)$row['received_minor'],
                    'expenses_minor' => (int)$row['expenses_minor'],
                ];
            }
            $laborByProj = [];
            foreach (db()->fetchAll(
                "SELECT t.project_id,
                        COALESCE(SUM(t.cost_minor),0) AS labor_cost_minor,
                        SUM(CASE WHEN t.cost_minor IS NULL THEN 1 ELSE 0 END) AS unpriced_entries
                 FROM delivery_time t
                 JOIN agency_projects p ON p.id=t.project_id
                 WHERE t.work_date>=? AND t.work_date<? $deliveryScopeSql
                 GROUP BY t.project_id",
                [$fromDate, $untilDate, ...$deliveryScopeArgs]
            ) as $row) {
                $laborByProj[(int)$row['project_id']] = [
                    'labor_cost_minor' => (int)$row['labor_cost_minor'],
                    'unpriced_entries' => (int)$row['unpriced_entries'],
                ];
            }
            $ids = array_values(array_unique([...array_keys($billByProj), ...array_keys($laborByProj)]));
            if ($ids) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $visibleProjects = db()->fetchAll(
                    "SELECT id, title, CONVERT(currency USING utf8mb4) COLLATE utf8mb4_unicode_ci AS currency
                     FROM agency_projects WHERE id IN ($placeholders) AND $projWhere",
                    $ids
                );
                foreach ($visibleProjects as $p) {
                    $pid = (int)$p['id'];
                    $rec = $billByProj[$pid]['received_minor'] ?? 0;
                    $exp = $billByProj[$pid]['expenses_minor'] ?? 0;
                    $lab = $laborByProj[$pid]['labor_cost_minor'] ?? 0;
                    $unpriced = $laborByProj[$pid]['unpriced_entries'] ?? 0;
                    $margin = ($rec > 0 && $unpriced === 0) ? ($rec - $exp - $lab) : null;
                    $rate = ($margin !== null && $rec > 0) ? round((100 * $margin) / $rec, 1) : null;
                    $projects[] = [
                        'id' => $pid,
                        'title' => $p['title'],
                        'currency' => $p['currency'],
                        'received_minor' => $rec,
                        'received' => self::money($rec),
                        'expenses_minor' => $exp,
                        'expenses' => self::money($exp),
                        'labor_cost_minor' => $lab,
                        'labor_cost' => self::money($lab),
                        'unpriced_entries' => $unpriced,
                        'margin_minor' => $margin,
                        'margin' => $margin !== null ? self::money($margin) : null,
                        'margin_rate' => $rate,
                    ];
                }
                usort($projects, static fn($a, $b) => ($b['received_minor'] <=> $a['received_minor']) ?: ($a['id'] <=> $b['id']));
                $projects = array_slice($projects, 0, 8);
            }
        }

        // 8. Period-by-period cash flow per currency for CSV export & reconciliation.
        $periodBuckets = [];
        foreach ($meta['keys'] as $k => $range) {
            $periodBuckets[$k] = $range + ['by_currency' => []];
        }
        foreach (db()->fetchAll(
            "SELECT DATE_FORMAT(e.created_at,'$format') AS period_key, $curExpr AS currency,
                    SUM(CASE WHEN e.kind='payment' THEN e.amount_minor WHEN e.kind='refund' THEN -e.amount_minor ELSE 0 END) AS received_minor,
                    SUM(CASE WHEN e.kind='expense' THEN e.amount_minor ELSE 0 END) AS expenses_minor
             FROM billing_entries e
             JOIN billing_invoices i ON i.id=e.invoice_id $clientJoin
             WHERE i.cancelled=0 AND e.kind IN ('payment','refund','expense')
               AND e.created_at>=? AND e.created_at<?
             GROUP BY period_key, currency",
            [...$scopeArgs, $from, $until]
        ) as $row) {
            $pk = $row['period_key'];
            $cur = $row['currency'];
            if (!isset($periodBuckets[$pk])) continue;
            $periodBuckets[$pk]['by_currency'][$cur]['received_minor'] =
                ($periodBuckets[$pk]['by_currency'][$cur]['received_minor'] ?? 0) + (int)$row['received_minor'];
            $periodBuckets[$pk]['by_currency'][$cur]['expenses_minor'] =
                ($periodBuckets[$pk]['by_currency'][$cur]['expenses_minor'] ?? 0) + (int)$row['expenses_minor'];
        }
        foreach (db()->fetchAll(
            "SELECT DATE_FORMAT(g.created_at,'$format') AS period_key, $gCurExpr AS currency,
                    SUM(g.amount_minor) AS received_minor
             FROM gumroad_sales g $gumroadJoin
             WHERE g.revoked=0 AND g.created_at>=? AND g.created_at<?
             GROUP BY period_key, currency",
            [...$scopeArgs, $from, $until]
        ) as $row) {
            $pk = $row['period_key'];
            $cur = $row['currency'];
            if (!isset($periodBuckets[$pk])) continue;
            $periodBuckets[$pk]['by_currency'][$cur]['received_minor'] =
                ($periodBuckets[$pk]['by_currency'][$cur]['received_minor'] ?? 0) + (int)$row['received_minor'];
            $periodBuckets[$pk]['by_currency'][$cur]['expenses_minor'] =
                ($periodBuckets[$pk]['by_currency'][$cur]['expenses_minor'] ?? 0);
        }
        foreach ($periodBuckets as &$bucket) {
            foreach ($bucket['by_currency'] as $cur => &$vals) {
                $vals['received'] = self::money((int)$vals['received_minor']);
                $vals['expenses'] = self::money((int)$vals['expenses_minor']);
            }
            unset($vals);
        }
        unset($bucket);

        return [
            'currencies' => array_keys($ledger),
            'summary' => $summary,
            'by_client' => $byClient,
            'by_service' => $byService,
            'by_source' => $bySource,
            'projects' => $projects,
            'can_cost' => $canCost,
            'periods' => array_reverse(array_values($periodBuckets)),
        ];
    }

    private static function formatBreakdown(array $rows): array
    {
        return array_map(static fn(array $row): array => [
            'label' => $row['label'],
            'currency' => $row['currency'],
            'amount_minor' => (int)$row['net_minor'],
            'amount' => self::money((int)$row['net_minor']),
        ], $rows);
    }
}
