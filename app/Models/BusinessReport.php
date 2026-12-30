<?php
declare(strict_types=1);
namespace App\Models;

/** Operational events. A CRM transfer, deal value or delivered project is not proof of payment. */
final class BusinessReport
{
    public static function periods(string $interval, ?\DateTimeImmutable $today = null): array
    {
        $today ??= new \DateTimeImmutable('today');
        $monthly = $interval === 'month';
        $anchor = $today->modify($monthly ? 'first day of this month' : 'monday this week');
        $unit = $monthly ? 'month' : 'week';
        $start = $anchor->modify("-5 $unit");
        $keys = [];
        for ($i=0; $i<6; $i++) {
            $day = $start->modify("+$i $unit");
            $keys[$day->format($monthly ? 'Y-m' : 'o-W')] = [
                'from'=>$day->format('Y-m-d'),
                'to'=>min($today,$day->modify("+1 $unit -1 day"))->format('Y-m-d'),
                'leads'=>0,'transfers'=>0,'started'=>0,'delivered'=>0,'replies'=>0,
            ];
        }
        $params = [$start->format('Y-m-d'),$today->modify('+1 day')->format('Y-m-d')];
        $format = $monthly ? '%Y-%m' : '%x-%v';
        foreach ([
            'leads'=>['inquiries','created_at','archived_at IS NULL'],
            'transfers'=>['crm_clients','created_at','inquiry_id IS NOT NULL'],
            'started'=>['agency_projects','created_at','1=1'],
            'delivered'=>['agency_projects','delivered_at',"status='delivered'"],
            'replies'=>['chat_messages m','created_at',"sender_type='admin' AND NOT EXISTS
                (SELECT 1 FROM chat_messages earlier WHERE earlier.session_id=m.session_id
                 AND earlier.sender_type='admin' AND earlier.id<m.id)"],
        ] as $metric=>[$table,$column,$filter]) {
            $sql = "SELECT DATE_FORMAT($column,'$format') period_key, COUNT(*) hits FROM $table
                WHERE $column>=? AND $column<? AND $filter GROUP BY period_key";
            foreach (db()->fetchAll($sql,$params) as $row) {
                if (isset($keys[$row['period_key']])) $keys[$row['period_key']][$metric]=(int)$row['hits'];
            }
        }
        return array_reverse(array_values($keys));
    }
}
